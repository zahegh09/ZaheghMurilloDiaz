<?php
require_once __DIR__ . '/Modelo.php';

// Modelo de la tabla usuario (aprendices y personal de Bienestar)
class Usuario extends Modelo
{
    // Números de la base de datos con nombre para no tener que acordarse de ellos
    const ROL_APRENDIZ = 1;
    const ROL_BIENESTAR = 2;
    const EN_FORMACION = 1;

    // Consulta que se repite: trae el usuario con su ficha, programa, estado y el beneficio que tiene activo
    const SELECT = "
        SELECT u.documento, u.id_tipo_doc, u.nombre, u.correo, u.tel_apre, u.id_rol,
               u.id_estado_aprendiz, u.numero_ficha,
               r.nombre_rol, td.nombre_tipo AS tipo_documento,
               ea.nombre_estado AS estado_aprendiz,
               p.nombre_programa, fo.nivel_forma, j.nombre_jornada,
               b.nombre AS beneficio_activo, a.id_asignacion
          FROM usuario u
          JOIN rol r                   ON r.id_rol = u.id_rol
          LEFT JOIN tipo_documento td  ON td.id_tipo_doc = u.id_tipo_doc
          LEFT JOIN estado_aprendiz ea ON ea.id_estado_aprendiz = u.id_estado_aprendiz
          LEFT JOIN ficha f            ON f.numero_ficha = u.numero_ficha
          LEFT JOIN programa p         ON p.id_programa = f.id_programa
          LEFT JOIN formacion fo       ON fo.ficha_forma = f.numero_ficha
          LEFT JOIN jornada j          ON j.id_jornada = fo.id_jorn_forma
          LEFT JOIN asignacion a       ON a.documento = u.documento AND a.id_estado_asig = 1
          LEFT JOIN beneficio b        ON b.codigo = a.codigo_beneficio";

    // Arma el WHERE de la búsqueda de aprendices según los filtros que escogieron.
    // Devuelve el pedazo de SQL y los valores que van en los signos de la consulta.
    private function armarFiltros($f)
    {
        $condiciones = 'u.id_rol = :rol';
        $params = [':rol' => (int)$f['rol']];

        // Buscar por documento (que empiece por) o por nombre (que lo contenga)
        if ($f['q'] != '') {
            $condiciones .= ' AND (CAST(u.documento AS CHAR) LIKE :q1 OR u.nombre LIKE :q2)';
            $params[':q1'] = $f['q'] . '%';
            $params[':q2'] = '%' . $f['q'] . '%';
        }
        // Buscar por número de ficha
        if ($f['ficha'] != '') {
            $condiciones .= ' AND u.numero_ficha = :ficha';
            $params[':ficha'] = (int)$f['ficha'];
        }
        // Con beneficio = tiene una asignación activa. Sin beneficio = no tiene.
        if ($f['beneficio'] == 'con') {
            $condiciones .= ' AND a.id_asignacion IS NOT NULL';
        } elseif ($f['beneficio'] == 'sin') {
            $condiciones .= ' AND a.id_asignacion IS NULL';
        }
        return ['sql' => ' WHERE ' . $condiciones, 'params' => $params];
    }

    // Lista de usuarios por páginas (10 por página)
    public function listar($f, $pagina, $porPagina)
    {
        $filtro = $this->armarFiltros($f);
        $desde = ($pagina - 1) * $porPagina;
        $sql = self::SELECT . $filtro['sql'] . ' ORDER BY u.nombre LIMIT ' . (int)$porPagina . ' OFFSET ' . (int)$desde;
        return $this->consulta($sql, $filtro['params'])->fetchAll();
    }

    // Cuántos usuarios hay con esos filtros (para saber cuántas páginas hay)
    public function contar($f)
    {
        $filtro = $this->armarFiltros($f);
        $sql = 'SELECT COUNT(*) FROM usuario u
                LEFT JOIN asignacion a ON a.documento = u.documento AND a.id_estado_asig = 1' . $filtro['sql'];
        return (int)$this->consulta($sql, $filtro['params'])->fetchColumn();
    }

    // Busca un usuario por documento. Si no existe devuelve null.
    public function buscar($documento)
    {
        $fila = $this->consulta(self::SELECT . ' WHERE u.documento = ?', [$documento])->fetch();
        if (!$fila) {
            return null;
        }
        return $fila;
    }

    // Igual que buscar, pero solo si es aprendiz (se usa cuando escriben la cédula en el index)
    public function buscarAprendiz($documento)
    {
        $fila = $this->consulta(self::SELECT . ' WHERE u.documento = ? AND u.id_rol = ?', [$documento, self::ROL_APRENDIZ])->fetch();
        if (!$fila) {
            return null;
        }
        return $fila;
    }

    // Para el login: trae al usuario de Bienestar con su contraseña encriptada
    public function buscarParaLogin($documento)
    {
        $fila = $this->consulta(
            'SELECT documento, nombre, contrasena, id_rol FROM usuario WHERE documento = ? AND id_rol = ?',
            [$documento, self::ROL_BIENESTAR]
        )->fetch();
        if (!$fila) {
            return null;
        }
        return $fila;
    }

    // Revisa si el correo ya lo tiene OTRO usuario (dos usuarios no pueden tener el mismo correo)
    public function correoEnUso($correo, $documentoPropio)
    {
        $total = $this->consulta(
            'SELECT COUNT(*) FROM usuario WHERE correo = ? AND documento <> ?',
            [$correo, $documentoPropio]
        )->fetchColumn();
        return $total > 0;
    }

    // Guarda los cambios del formulario de editar
    public function actualizar($documento, $d)
    {
        $this->consulta(
            'UPDATE usuario SET id_tipo_doc = :id_tipo_doc, nombre = :nombre, correo = :correo, tel_apre = :tel_apre,
                    id_rol = :id_rol, id_estado_aprendiz = :id_estado_aprendiz, numero_ficha = :numero_ficha
              WHERE documento = :documento',
            [
                ':id_tipo_doc'        => $d['id_tipo_doc'],
                ':nombre'             => $d['nombre'],
                ':correo'             => $d['correo'],
                ':tel_apre'           => $d['tel_apre'],
                ':id_rol'             => $d['id_rol'],
                ':id_estado_aprendiz' => $d['id_estado_aprendiz'],
                ':numero_ficha'       => $d['numero_ficha'],
                ':documento'          => $documento,
            ]
        );
        // La contraseña solo se cambia si escribieron una nueva. Se guarda encriptada con password_hash.
        if ($d['contrasena'] != '') {
            $this->consulta(
                'UPDATE usuario SET contrasena = ? WHERE documento = ?',
                [password_hash($d['contrasena'], PASSWORD_DEFAULT), $documento]
            );
        }
    }

    // Revisa si el usuario tiene postulaciones o beneficios guardados.
    // Si tiene, no se deja borrar para no perder ese historial.
    public function tieneHistorial($documento)
    {
        $postulaciones = $this->consulta(
            'SELECT COUNT(*) FROM postulacion WHERE documento = ? OR documento_evaluador = ?',
            [$documento, $documento]
        )->fetchColumn();
        $asignaciones = $this->consulta(
            'SELECT COUNT(*) FROM asignacion WHERE documento = ? OR documento_asignador = ?',
            [$documento, $documento]
        )->fetchColumn();
        return ($postulaciones + $asignaciones) > 0;
    }

    public function eliminar($documento)
    {
        $this->consulta('DELETE FROM usuario WHERE documento = ?', [$documento]);
    }
}
