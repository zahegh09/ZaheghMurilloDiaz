<?php
require_once __DIR__ . '/Modelo.php';

// Modelo de FICHAS. Las fichas solo se crean subiendo un archivo plano (.csv o .txt).
// El archivo debe tener estas columnas en este orden:
// numero_ficha ; programa ; nivel_formacion ; jornada ; ambiente ; ubicacion_ambiente
class Ficha extends Modelo
{
    // Encabezado que debe traer la primera línea del archivo
    const COLUMNAS = ['numero_ficha', 'programa', 'nivel_formacion', 'jornada', 'ambiente', 'ubicacion_ambiente'];
    // Niveles de formación que se aceptan
    const NIVELES = ['Auxiliar', 'Operario', 'Técnico', 'Tecnólogo', 'Especialización tecnológica'];

    // Lista de fichas con su programa, jornada, ambiente y cuántos aprendices tiene
    public function listar($q = '')
    {
        $sql = 'SELECT f.numero_ficha, p.nombre_programa, fo.nom_forma, fo.nivel_forma,
                       j.nombre_jornada, am.nombre_ambiente, am.ubicacion,
                       (SELECT COUNT(*) FROM usuario u WHERE u.numero_ficha = f.numero_ficha AND u.id_rol = 1) AS aprendices
                  FROM ficha f
                  JOIN programa p        ON p.id_programa = f.id_programa
                  LEFT JOIN formacion fo ON fo.ficha_forma = f.numero_ficha
                  LEFT JOIN jornada j    ON j.id_jornada = fo.id_jorn_forma
                  LEFT JOIN ambiente am  ON am.id_ambiente = fo.id_ambiente';
        $params = [];
        // Si escribieron algo en el buscador, filtramos por número de ficha o por programa
        if ($q != '') {
            $sql .= ' WHERE CAST(f.numero_ficha AS CHAR) LIKE ? OR p.nombre_programa LIKE ?';
            $params = [$q . '%', '%' . $q . '%'];
        }
        $sql .= ' ORDER BY f.numero_ficha DESC';
        return $this->consulta($sql, $params)->fetchAll();
    }

    // Dice si la ficha ya está guardada en la base de datos
    public function existe($numero)
    {
        $total = $this->consulta('SELECT COUNT(*) FROM ficha WHERE numero_ficha = ?', [$numero])->fetchColumn();
        return $total > 0;
    }

    // Lee el archivo línea por línea y guarda cada ficha que esté bien.
    // Devuelve un resumen: cuántas se guardaron, cuántas no y por qué (con el número de línea).
    public function cargarArchivo($ruta)
    {
        $resumen = ['guardados' => 0, 'rechazados' => 0, 'errores' => []];

        $archivo = fopen($ruta, 'r');
        if ($archivo === false) {
            throw new Exception('No se pudo abrir el archivo.');
        }

        // Leemos la primera línea (el encabezado)
        $primera = (string)fgets($archivo);
        // Si la línea tiene más ; que , el separador es ; (así lo guarda Excel en español)
        if (substr_count($primera, ';') >= substr_count($primera, ',')) {
            $separador = ';';
        } else {
            $separador = ',';
        }
        // Excel a veces pone unos caracteres invisibles al inicio (BOM). Los quitamos.
        $primera = str_replace("\xEF\xBB\xBF", '', $primera);

        // Pasamos el encabezado a minúsculas y sin espacios para compararlo
        $encabezado = [];
        foreach (str_getcsv(trim($primera), $separador) as $columna) {
            $encabezado[] = strtolower(trim($columna));
        }
        if ($encabezado != self::COLUMNAS) {
            fclose($archivo);
            throw new Exception('El encabezado debe ser exactamente: ' . implode($separador, self::COLUMNAS));
        }

        // Jornadas que existen en la base de datos, ej: ['mañana' => 1, 'tarde' => 2, ...]
        $jornadas = [];
        $filasJornada = $this->consulta('SELECT id_jornada, nombre_jornada FROM jornada')->fetchAll();
        foreach ($filasJornada as $j) {
            $jornadas[mb_strtolower($j['nombre_jornada'])] = $j['id_jornada'];
        }

        // Aquí anotamos las fichas que ya leímos en este archivo, para detectar repetidas
        $leidas = [];
        $linea = 1;

        while (($fila = fgetcsv($archivo, 0, $separador)) !== false) {
            $linea++;

            // Si la línea está vacía la saltamos
            if (implode('', $fila) == '') {
                continue;
            }

            // Limpiamos cada valor (espacios y tildes si el archivo viene de Excel en Windows)
            for ($i = 0; $i < count($fila); $i++) {
                $fila[$i] = trim($this->aUtf8((string)$fila[$i]));
            }

            // Revisamos que la línea esté bien. Si no, la contamos como rechazada y seguimos con la otra.
            $error = $this->validarFila($fila, $jornadas, $leidas);
            if ($error != null) {
                $resumen['rechazados']++;
                $resumen['errores'][] = 'Línea ' . $linea . ': ' . $error;
                continue;
            }

            $numero = (int)$fila[0];
            $programa = $fila[1];
            $nivel = $fila[2];
            $jornada = $fila[3];
            $ambiente = $fila[4];
            $ubicacion = isset($fila[5]) ? $fila[5] : '';

            // Guardamos todo de la ficha junto: si algo falla no queda guardado a medias (transacción)
            try {
                $this->db->beginTransaction();
                $idPrograma = $this->buscarOCrearPrograma($programa);
                $idAmbiente = $this->buscarOCrearAmbiente($ambiente, $ubicacion);
                $this->consulta('INSERT INTO ficha (numero_ficha, id_programa) VALUES (?, ?)', [$numero, $idPrograma]);
                $this->consulta(
                    'INSERT INTO formacion (ficha_forma, nom_forma, nivel_forma, id_jorn_forma, id_ambiente) VALUES (?, ?, ?, ?, ?)',
                    [$numero, $programa, $this->nivelCorrecto($nivel), $jornadas[mb_strtolower($jornada)], $idAmbiente]
                );
                $this->db->commit();
                $leidas[$numero] = true;
                $resumen['guardados']++;
            } catch (PDOException $e) {
                $this->db->rollBack();
                $resumen['rechazados']++;
                $resumen['errores'][] = 'Línea ' . $linea . ': no se pudo guardar la ficha ' . $numero . '.';
            }
        }
        fclose($archivo);
        return $resumen;
    }

    // Revisa una línea del archivo. Devuelve el error en texto o null si está bien.
    private function validarFila($fila, $jornadas, $leidas)
    {
        // Debe tener las 6 columnas
        if (count($fila) != count(self::COLUMNAS)) {
            return 'tiene ' . count($fila) . ' columnas y se esperan ' . count(self::COLUMNAS) . '.';
        }
        $numero = $fila[0];
        $programa = $fila[1];
        $nivel = $fila[2];
        $jornada = $fila[3];
        $ambiente = $fila[4];

        // Las primeras 5 columnas son obligatorias (la ubicación no)
        if ($numero == '' || $programa == '' || $nivel == '' || $jornada == '' || $ambiente == '') {
            return 'faltan campos obligatorios.';
        }
        // El número de ficha son 7 números exactos
        if (!preg_match('/^[0-9]{7}$/', $numero)) {
            return 'el número de ficha "' . $numero . '" debe tener 7 dígitos.';
        }
        // No puede estar repetida ni en el archivo ni en la base de datos
        if (isset($leidas[(int)$numero]) || $this->existe((int)$numero)) {
            return 'la ficha ' . $numero . ' ya está registrada.';
        }
        // Largo máximo que deja la tabla
        if (mb_strlen($programa) > 100) {
            return 'el nombre del programa supera 100 caracteres.';
        }
        // El nivel debe ser uno de la lista
        if ($this->nivelCorrecto($nivel) == null) {
            return 'el nivel "' . $nivel . '" no es válido (' . implode(', ', self::NIVELES) . ').';
        }
        // La jornada debe existir en la tabla jornada
        if (!isset($jornadas[mb_strtolower($jornada)])) {
            return 'la jornada "' . $jornada . '" no existe (Mañana, Tarde, Noche o Mixta).';
        }
        if (mb_strlen($ambiente) > 60) {
            return 'el nombre del ambiente supera 60 caracteres.';
        }
        return null;
    }

    // Busca el nivel en la lista sin importar mayúsculas y lo devuelve bien escrito.
    // Ej: "tecnólogo" queda "Tecnólogo". Si no está en la lista devuelve null.
    private function nivelCorrecto($nivel)
    {
        foreach (self::NIVELES as $n) {
            if (mb_strtolower($n) == mb_strtolower($nivel)) {
                return $n;
            }
        }
        return null;
    }

    // Si el programa ya existe devuelve su id; si no, lo crea
    private function buscarOCrearPrograma($nombre)
    {
        $id = $this->consulta('SELECT id_programa FROM programa WHERE nombre_programa = ?', [$nombre])->fetchColumn();
        if ($id) {
            return (int)$id;
        }
        $this->consulta('INSERT INTO programa (nombre_programa) VALUES (?)', [$nombre]);
        return (int)$this->db->lastInsertId();
    }

    // Si el ambiente ya existe devuelve su id; si no, lo crea con su ubicación
    private function buscarOCrearAmbiente($nombre, $ubicacion)
    {
        $id = $this->consulta('SELECT id_ambiente FROM ambiente WHERE nombre_ambiente = ?', [$nombre])->fetchColumn();
        if ($id) {
            return (int)$id;
        }
        if ($ubicacion == '') {
            $ubicacion = null;
        }
        $this->consulta('INSERT INTO ambiente (nombre_ambiente, ubicacion) VALUES (?, ?)', [$nombre, $ubicacion]);
        return (int)$this->db->lastInsertId();
    }

    // Excel en Windows guarda las tildes en otro formato (ANSI). Si es así, las pasamos a UTF-8.
    private function aUtf8($texto)
    {
        if (mb_check_encoding($texto, 'UTF-8')) {
            return $texto;
        }
        return mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');
    }
}
