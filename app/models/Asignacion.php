<?php
require_once __DIR__ . '/Modelo.php';
require_once __DIR__ . '/Beneficio.php';
require_once __DIR__ . '/Postulacion.php';
require_once __DIR__ . '/Usuario.php';

// Modelo de ASIGNACIONES: el beneficio que de verdad le entregan al aprendiz.
// Se crea solo cuando Bienestar aprueba una postulación (no tiene vista propia).
// Estados: 1 Activa, 2 Finalizada. Nunca se borran porque son el historial.
class Asignacion extends Modelo
{
    const ACTIVA = 1;
    const FINALIZADA = 2;

    // Trae el beneficio que el aprendiz tiene activo ahora (o null si no tiene ninguno)
    public function activaDe($documento)
    {
        $fila = $this->consulta(
            'SELECT a.*, b.nombre AS beneficio
               FROM asignacion a
               JOIN beneficio b ON b.codigo = a.codigo_beneficio
              WHERE a.documento = ? AND a.id_estado_asig = ?',
            [$documento, self::ACTIVA]
        )->fetch();
        if (!$fila) {
            return null;
        }
        return $fila;
    }

    // LÓGICA DE ASIGNACIÓN: es lo que pasa cuando Bienestar le da "Aprobar" a una postulación.
    // Todo se hace en una transacción: o se guarda todo o no se guarda nada.
    // Devuelve '' si salió bien, o el texto del error si alguna validación falló.
    //
    // Pasos:
    // 1. La postulación debe seguir Pendiente.
    // 2. El beneficio debe existir y no estar Inactivo.
    // 3. El aprendiz debe existir y estar "En formación".
    // 4. Deben quedar cupos en la convocatoria actual.
    // 5. La fecha final (si la ponen) no puede ser antes de hoy.
    // 6. Si el aprendiz ya tenía un beneficio activo, ese se finaliza (solo puede tener uno).
    // 7. Se guarda la asignación como Activa y la postulación queda Aprobada.
    // 8. Si se acabaron los cupos, el beneficio pasa a Agotado.
    public function asignar($documento, $codigo, $asignador, $idPostulacion, $fechaFin, $observacion)
    {
        $beneficios = new Beneficio();
        $postulaciones = new Postulacion();
        $usuarios = new Usuario();

        $this->db->beginTransaction();
        try {
            // 1. La postulación debe seguir Pendiente (por si otra persona ya la revisó)
            $p = $postulaciones->bloquear($idPostulacion);
            if (!$p || $p['id_estado_postulacion'] != Postulacion::PENDIENTE) {
                $this->db->rollBack();
                return 'La postulación ya no está pendiente.';
            }

            // 2. El beneficio debe existir y no estar Inactivo
            $b = $beneficios->cuposDisponiblesBloqueando($codigo);
            if (!$b) {
                $this->db->rollBack();
                return 'El beneficio no existe.';
            }
            if ($b['id_estado_benef'] == Beneficio::INACTIVO) {
                $this->db->rollBack();
                return 'El beneficio está inactivo.';
            }

            // 3. El aprendiz debe existir y estar En formación
            $aprendiz = $usuarios->buscarAprendiz($documento);
            if (!$aprendiz) {
                $this->db->rollBack();
                return 'El documento no pertenece a un aprendiz registrado.';
            }
            if ($aprendiz['id_estado_aprendiz'] != Usuario::EN_FORMACION) {
                $this->db->rollBack();
                return 'Solo los aprendices En formación pueden recibir beneficios (estado actual: ' . $aprendiz['estado_aprendiz'] . ').';
            }

            // 4. Deben quedar cupos
            if ($b['disponibles'] <= 0) {
                $this->db->rollBack();
                return 'No quedan cupos disponibles en ' . $b['nombre'] . '.';
            }

            // 5. La fecha final es opcional, pero no puede ser antes de hoy
            if ($fechaFin != null && $fechaFin < date('Y-m-d')) {
                $this->db->rollBack();
                return 'La fecha de fin no puede ser anterior a hoy.';
            }

            // 6. Solo un beneficio activo a la vez: si tenía otro, se finaliza hoy y queda en el historial
            $this->consulta(
                'UPDATE asignacion SET id_estado_asig = ?, fecha_fin = CURDATE(),
                        observacion = CONCAT(COALESCE(observacion, ""), " | Finalizada por reemplazo")
                  WHERE documento = ? AND id_estado_asig = ?',
                [self::FINALIZADA, $documento, self::ACTIVA]
            );

            // 7. Guardamos el beneficio entregado (Activo desde hoy) y marcamos la postulación Aprobada
            $guardarObservacion = $observacion;
            if ($guardarObservacion == '') {
                $guardarObservacion = null;
            }
            $this->consulta(
                'INSERT INTO asignacion (id_postulacion, documento, codigo_beneficio, id_estado_asig, fecha_inicio, fecha_fin, documento_asignador, observacion)
                 VALUES (?, ?, ?, ?, CURDATE(), ?, ?, ?)',
                [$idPostulacion, $documento, $codigo, self::ACTIVA, $fechaFin, $asignador, $guardarObservacion]
            );
            $postulaciones->registrarDecision($idPostulacion, Postulacion::APROBADA, $asignador, $observacion);

            // 8. Si ya no quedan cupos el beneficio pasa a Agotado
            $beneficios->actualizarEstado($codigo);

            $this->db->commit();
            return '';
        } catch (PDOException $e) {
            // Si la base de datos falla, deshacemos todo lo que alcanzó a hacer
            $this->db->rollBack();
            throw $e;
        }
    }

    // Los beneficios cuya fecha final ya pasó se cierran solos (pasan a Finalizada).
    // Se llama cada vez que se abre una página, así no hace falta hacerlo a mano.
    public function finalizarVencidas()
    {
        $this->consulta(
            'UPDATE asignacion SET id_estado_asig = ? WHERE id_estado_asig = ? AND fecha_fin IS NOT NULL AND fecha_fin < CURDATE()',
            [self::FINALIZADA, self::ACTIVA]
        );
    }
}
