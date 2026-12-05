<?php
require_once __DIR__ . '/Modelo.php';

// Modelo de BENEFICIOS que da el SENA (transporte, alimentación, kit tecnológico...).
// Estados: 1 Disponible, 2 Agotado (ya no hay cupos), 3 Inactivo (Bienestar lo cerró).
// Los cupos disponibles no se guardan en la tabla: se calculan restando los cupos menos
// los aprendices que ya recibieron el beneficio desde que empezó la convocatoria.
class Beneficio extends Modelo
{
    const DISPONIBLE = 1;
    const AGOTADO = 2;
    const INACTIVO = 3;

    // Consulta que se repite. Además de los datos del beneficio cuenta:
    // - seleccionados: aprendices que ya lo recibieron en esta convocatoria
    // - postulados: aprendices que se postularon en esta convocatoria
    // - pendientes: postulaciones que Bienestar no ha revisado
    // - convocatoria_abierta: 1 si hoy está entre la fecha de inicio y la de fin
    const SELECT = "
        SELECT b.*, tb.nombre_tipo, eb.nombre_estado,
               (SELECT COUNT(*) FROM asignacion a
                 WHERE a.codigo_beneficio = b.codigo AND a.fecha_inicio >= b.fecha_inicio_conv) AS seleccionados,
               (SELECT COUNT(*) FROM postulacion p
                 WHERE p.codigo_beneficio = b.codigo AND p.id_estado_postulacion <> 4
                   AND p.fecha_inicio >= b.fecha_inicio_conv) AS postulados,
               (SELECT COUNT(*) FROM postulacion p
                 WHERE p.codigo_beneficio = b.codigo AND p.id_estado_postulacion = 1) AS pendientes,
               (CURDATE() BETWEEN b.fecha_inicio_conv AND b.fecha_fin_conv) AS convocatoria_abierta
          FROM beneficio b
          LEFT JOIN tipo_beneficio tb ON tb.id_tip_beneficio = b.id_tip_beneficio
          JOIN estado_beneficio eb    ON eb.id_estado_benef = b.id_estado_benef";

    // Todos los beneficios
    public function listar()
    {
        $filas = $this->consulta(self::SELECT . ' ORDER BY b.codigo')->fetchAll();
        return $this->agregarDisponibles($filas);
    }

    // Beneficios a los que el aprendiz se puede postular hoy (los que salen en el index):
    // que no estén inactivos y que la convocatoria esté abierta
    public function abiertos()
    {
        $sql = self::SELECT . ' WHERE b.id_estado_benef <> ? AND CURDATE() BETWEEN b.fecha_inicio_conv AND b.fecha_fin_conv ORDER BY b.codigo';
        $filas = $this->consulta($sql, [self::INACTIVO])->fetchAll();
        return $this->agregarDisponibles($filas);
    }

    // Busca un beneficio por su código (ej: BEN001). Si no existe devuelve null.
    public function buscar($codigo)
    {
        $fila = $this->consulta(self::SELECT . ' WHERE b.codigo = ?', [$codigo])->fetch();
        if (!$fila) {
            return null;
        }
        $lista = $this->agregarDisponibles([$fila]);
        return $lista[0];
    }

    // A cada beneficio le agrega cuántos cupos le quedan (cupos - seleccionados, nunca menos de 0)
    private function agregarDisponibles($filas)
    {
        for ($i = 0; $i < count($filas); $i++) {
            $disponibles = (int)$filas[$i]['cupos'] - (int)$filas[$i]['seleccionados'];
            if ($disponibles < 0) {
                $disponibles = 0;
            }
            $filas[$i]['disponibles'] = $disponibles;
        }
        return $filas;
    }

    // Cupos que le quedan al beneficio, pero "bloqueando" la fila con FOR UPDATE.
    // Esto es por si dos personas de Bienestar aprueban al mismo tiempo: la segunda espera
    // a que la primera termine, y así nunca se entregan más cupos de los que hay.
    // Solo se usa dentro de una transacción (cuando se aprueba una postulación).
    public function cuposDisponiblesBloqueando($codigo)
    {
        $b = $this->consulta(
            'SELECT codigo, nombre, cupos, id_estado_benef, fecha_inicio_conv FROM beneficio WHERE codigo = ? FOR UPDATE',
            [$codigo]
        )->fetch();
        if (!$b) {
            return null;
        }
        $usados = (int)$this->consulta(
            'SELECT COUNT(*) FROM asignacion WHERE codigo_beneficio = ? AND fecha_inicio >= ?',
            [$codigo, $b['fecha_inicio_conv']]
        )->fetchColumn();
        $b['disponibles'] = (int)$b['cupos'] - $usados;
        if ($b['disponibles'] < 0) {
            $b['disponibles'] = 0;
        }
        return $b;
    }

    // Cambia el estado solo: si no quedan cupos pasa a Agotado y si vuelven a haber cupos pasa a Disponible.
    // Si Bienestar lo puso Inactivo no se toca.
    public function actualizarEstado($codigo)
    {
        $b = $this->buscar($codigo);
        if (!$b || $b['id_estado_benef'] == self::INACTIVO) {
            return;
        }
        if ($b['disponibles'] == 0) {
            $nuevo = self::AGOTADO;
        } else {
            $nuevo = self::DISPONIBLE;
        }
        if ($nuevo != $b['id_estado_benef']) {
            $this->consulta('UPDATE beneficio SET id_estado_benef = ? WHERE codigo = ?', [$nuevo, $codigo]);
        }
    }

    // Dice si ya hay un beneficio con ese código
    public function existe($codigo)
    {
        $total = $this->consulta('SELECT COUNT(*) FROM beneficio WHERE codigo = ?', [$codigo])->fetchColumn();
        return $total > 0;
    }

    public function crear($d)
    {
        $this->consulta(
            'INSERT INTO beneficio (codigo, nombre, descripcion, id_tip_beneficio, id_estado_benef, cupos, valor_estimado, condiciones, fecha_inicio_conv, fecha_fin_conv)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['codigo'], $d['nombre'], $d['descripcion'], $d['id_tip_beneficio'], $d['id_estado_benef'],
             $d['cupos'], $d['valor_estimado'], $d['condiciones'], $d['fecha_inicio_conv'], $d['fecha_fin_conv']]
        );
        $this->actualizarEstado($d['codigo']);
    }

    public function actualizar($codigo, $d)
    {
        $this->consulta(
            'UPDATE beneficio SET nombre = ?, descripcion = ?, id_tip_beneficio = ?, id_estado_benef = ?, cupos = ?,
                    valor_estimado = ?, condiciones = ?, fecha_inicio_conv = ?, fecha_fin_conv = ?
              WHERE codigo = ?',
            [$d['nombre'], $d['descripcion'], $d['id_tip_beneficio'], $d['id_estado_benef'], $d['cupos'],
             $d['valor_estimado'], $d['condiciones'], $d['fecha_inicio_conv'], $d['fecha_fin_conv'], $codigo]
        );
        $this->actualizarEstado($codigo);
    }

    // Dice si el beneficio ya tiene postulaciones o entregas (en ese caso no se deja borrar)
    public function tieneMovimientos($codigo)
    {
        $postulaciones = $this->consulta('SELECT COUNT(*) FROM postulacion WHERE codigo_beneficio = ?', [$codigo])->fetchColumn();
        $asignaciones = $this->consulta('SELECT COUNT(*) FROM asignacion WHERE codigo_beneficio = ?', [$codigo])->fetchColumn();
        return ($postulaciones + $asignaciones) > 0;
    }

    public function eliminar($codigo)
    {
        $this->consulta('DELETE FROM beneficio WHERE codigo = ?', [$codigo]);
    }
}
