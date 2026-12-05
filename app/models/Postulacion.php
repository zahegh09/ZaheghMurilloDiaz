<?php
require_once __DIR__ . '/Modelo.php';

// Modelo de POSTULACIONES (cuando un aprendiz pide un beneficio).
// Estados: 1 Pendiente (recién enviada), 2 Aprobada, 3 Negada, 4 Cancelada.
class Postulacion extends Modelo
{
    const PENDIENTE = 1;
    const APROBADA = 2;
    const NEGADA = 3;
    const CANCELADA = 4;

    // Consulta que se repite: la postulación con los datos del aprendiz, del beneficio,
    // de quién la revisó y, si fue aprobada, del beneficio entregado (asignación)
    const SELECT = "
        SELECT p.*, ep.nombre_estado, b.nombre AS beneficio, b.valor_estimado,
               u.nombre AS aprendiz, u.correo, u.numero_ficha, ea.nombre_estado AS estado_aprendiz,
               u.id_estado_aprendiz, pr.nombre_programa, ev.nombre AS evaluador,
               a.id_asignacion, a.fecha_inicio AS asig_inicio, a.fecha_fin AS asig_fin, a.id_estado_asig
          FROM postulacion p
          JOIN estado_postulacion ep   ON ep.id_estado_postulacion = p.id_estado_postulacion
          JOIN beneficio b             ON b.codigo = p.codigo_beneficio
          JOIN usuario u               ON u.documento = p.documento
          LEFT JOIN estado_aprendiz ea ON ea.id_estado_aprendiz = u.id_estado_aprendiz
          LEFT JOIN ficha f            ON f.numero_ficha = u.numero_ficha
          LEFT JOIN programa pr        ON pr.id_programa = f.id_programa
          LEFT JOIN usuario ev         ON ev.documento = p.documento_evaluador
          LEFT JOIN asignacion a       ON a.id_postulacion = p.id_postulacion";

    // Lista las postulaciones de los estados que se pidan.
    // $estados es una lista, ej: [1] para vigentes o [2, 3] para aprobadas y negadas.
    // $q busca por documento o nombre, $beneficio filtra por código de beneficio.
    public function listar($estados, $q = '', $beneficio = '')
    {
        // Ponemos un ? por cada estado: IN (?, ?)
        $signos = [];
        $params = [];
        foreach ($estados as $estado) {
            $signos[] = '?';
            $params[] = (int)$estado;
        }
        $sql = self::SELECT . ' WHERE p.id_estado_postulacion IN (' . implode(', ', $signos) . ')';

        if ($q != '') {
            $sql .= ' AND (CAST(p.documento AS CHAR) LIKE ? OR u.nombre LIKE ?)';
            $params[] = $q . '%';
            $params[] = '%' . $q . '%';
        }
        if ($beneficio != '') {
            $sql .= ' AND p.codigo_beneficio = ?';
            $params[] = $beneficio;
        }

        // Las pendientes se atienden por orden de llegada (la más vieja primero).
        // Las ya revisadas se muestran de la más reciente a la más vieja.
        if (in_array(self::PENDIENTE, $estados)) {
            $sql .= ' ORDER BY p.fecha_inicio ASC, p.id_postulacion ASC';
        } else {
            $sql .= ' ORDER BY p.fecha_evaluacion DESC';
        }
        return $this->consulta($sql, $params)->fetchAll();
    }

    // Busca una postulación por su id. Si no existe devuelve null.
    public function buscar($id)
    {
        $fila = $this->consulta(self::SELECT . ' WHERE p.id_postulacion = ?', [$id])->fetch();
        if (!$fila) {
            return null;
        }
        return $fila;
    }

    // Postulaciones de un beneficio en la convocatoria actual (se usa en los reportes)
    public function delBeneficio($codigo, $inicioConvocatoria)
    {
        return $this->consulta(
            self::SELECT . ' WHERE p.codigo_beneficio = ? AND p.fecha_inicio >= ? AND p.id_estado_postulacion <> ? ORDER BY u.nombre',
            [$codigo, $inicioConvocatoria, self::CANCELADA]
        )->fetchAll();
    }

    // Revisa si el aprendiz ya se postuló a ese beneficio en esta convocatoria.
    // Cuentan las pendientes, aprobadas y negadas (las canceladas no).
    // Devuelve la postulación que encontró o null si no se ha postulado.
    public function yaPostulado($documento, $codigo, $inicioConvocatoria)
    {
        $fila = $this->consulta(
            'SELECT p.id_postulacion, p.fecha_inicio, ep.nombre_estado
               FROM postulacion p
               JOIN estado_postulacion ep ON ep.id_estado_postulacion = p.id_estado_postulacion
              WHERE p.documento = ? AND p.codigo_beneficio = ? AND p.fecha_inicio >= ? AND p.id_estado_postulacion <> ?
              ORDER BY p.id_postulacion DESC LIMIT 1',
            [$documento, $codigo, $inicioConvocatoria, self::CANCELADA]
        )->fetch();
        if (!$fila) {
            return null;
        }
        return $fila;
    }

    // Guarda la postulación nueva como Pendiente con la fecha de hoy y el nombre del PDF
    public function crear($documento, $codigo, $archivo)
    {
        $this->consulta(
            'INSERT INTO postulacion (documento, codigo_beneficio, id_estado_postulacion, fecha_inicio, archivo_adjunto)
             VALUES (?, ?, ?, CURDATE(), ?)',
            [$documento, $codigo, self::PENDIENTE, $archivo]
        );
        return (int)$this->db->lastInsertId();
    }

    // Guarda lo que decidió Bienestar (aprobada o negada), quién lo decidió y cuándo.
    // Solo cambia si la postulación sigue Pendiente. Devuelve true si sí se actualizó.
    public function registrarDecision($id, $estado, $evaluador, $observacion)
    {
        if ($observacion == '') {
            $observacion = null;
        }
        $stmt = $this->consulta(
            'UPDATE postulacion SET id_estado_postulacion = ?, documento_evaluador = ?, fecha_evaluacion = NOW(),
                    fecha_fin = CURDATE(), observacion = ?
              WHERE id_postulacion = ? AND id_estado_postulacion = ?',
            [$estado, $evaluador, $observacion, $id, self::PENDIENTE]
        );
        return $stmt->rowCount() == 1;
    }

    // Trae la postulación "bloqueándola" (FOR UPDATE) para que nadie más la cambie
    // mientras se aprueba. Solo se usa dentro de la transacción de aprobar.
    public function bloquear($id)
    {
        $fila = $this->consulta('SELECT * FROM postulacion WHERE id_postulacion = ? FOR UPDATE', [$id])->fetch();
        if (!$fila) {
            return null;
        }
        return $fila;
    }
}
