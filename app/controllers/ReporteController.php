<?php
require_once APP_PATH . '/models/Beneficio.php';
require_once APP_PATH . '/models/Postulacion.php';
require_once APP_PATH . '/models/Asignacion.php';

// REPORTES por beneficio: cuántos se postularon, cuántos fueron beneficiados y cuántos no.
// Solo cuentan las postulaciones de la convocatoria actual de cada beneficio.
class ReporteController extends Controlador
{
    // Tarjetas con el resumen de todos los beneficios
    public function listar()
    {
        $this->soloBienestar();
        $asignaciones = new Asignacion();
        $asignaciones->finalizarVencidas();

        $modeloBeneficio = new Beneficio();
        $modeloPostulacion = new Postulacion();
        $beneficios = $modeloBeneficio->listar();

        // A cada beneficio le sacamos su resumen
        for ($i = 0; $i < count($beneficios); $i++) {
            $filas = $modeloPostulacion->delBeneficio($beneficios[$i]['codigo'], $beneficios[$i]['fecha_inicio_conv']);
            $beneficios[$i]['resumen'] = $this->contar($filas);
        }

        $this->vista('reportes/listar', ['beneficios' => $beneficios, 'activo' => 'reportes']);
    }

    // Reporte de un beneficio: la lista de aprendices que se postularon y su resultado
    public function detalle()
    {
        $this->soloBienestar();
        $datos = $this->buscarDatos();

        $modeloBeneficio = new Beneficio();
        $this->vista('reportes/detalle', [
            'beneficio'  => $datos['beneficio'],
            'beneficios' => $modeloBeneficio->listar(),
            'filas'      => $datos['filas'],
            'resumen'    => $this->contar($datos['todas']),
            'resultado'  => $datos['resultado'],
            'q'          => $datos['q'],
            'activo'     => 'reportes',
        ]);
    }

    // Descarga el mismo reporte en un archivo CSV que se abre en Excel
    public function descargar()
    {
        $this->soloBienestar();
        $datos = $this->buscarDatos();
        $beneficio = $datos['beneficio'];

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="reporte_' . $beneficio['codigo'] . '_' . date('Ymd') . '.csv"');

        $salida = fopen('php://output', 'w');
        // Esto es para que Excel lea bien las tildes
        fwrite($salida, "\xEF\xBB\xBF");
        fputcsv($salida, ['Documento', 'Nombre', 'Programa', 'Ficha', 'Fecha postulación', 'Resultado'], ';');
        foreach ($datos['filas'] as $f) {
            fputcsv($salida, [$f['documento'], $f['aprendiz'], $f['nombre_programa'], $f['numero_ficha'], $f['fecha_inicio'], $f['resultado']], ';');
        }
        fclose($salida);
        exit;
    }

    /* ---------------- funciones de apoyo ---------------- */

    // Busca el beneficio de la URL y sus postulaciones, aplicando los filtros de resultado y búsqueda
    private function buscarDatos()
    {
        $codigo = isset($_GET['codigo']) ? $_GET['codigo'] : '';
        $modeloBeneficio = new Beneficio();
        $beneficio = $modeloBeneficio->buscar($codigo);
        if (!$beneficio) {
            $this->flash('error', 'El beneficio no existe.');
            $this->redirigir('reporte');
        }

        // Filtro de resultado: '', 'beneficiado', 'no' o 'pendiente'
        $resultado = isset($_GET['resultado']) ? $_GET['resultado'] : '';
        if ($resultado != 'beneficiado' && $resultado != 'no' && $resultado != 'pendiente') {
            $resultado = '';
        }
        // Búsqueda por documento o nombre (en minúsculas para comparar)
        $q = isset($_GET['q']) ? mb_strtolower(trim($_GET['q'])) : '';

        $modeloPostulacion = new Postulacion();
        $todas = $modeloPostulacion->delBeneficio($beneficio['codigo'], $beneficio['fecha_inicio_conv']);

        $filas = [];
        foreach ($todas as $f) {
            // Resultado en palabras: Beneficiado, No beneficiado o Pendiente
            $f['resultado'] = $this->resultado($f);

            // Filtro por resultado
            if ($resultado == 'beneficiado' && $f['resultado'] != 'Beneficiado') {
                continue;
            }
            if ($resultado == 'no' && $f['resultado'] != 'No beneficiado') {
                continue;
            }
            if ($resultado == 'pendiente' && $f['resultado'] != 'Pendiente') {
                continue;
            }
            // Filtro por búsqueda: que el documento empiece así o que el nombre lo contenga
            if ($q != '') {
                $empiezaDocumento = (strpos((string)$f['documento'], $q) === 0);
                $contieneNombre = (strpos(mb_strtolower($f['aprendiz']), $q) !== false);
                if (!$empiezaDocumento && !$contieneNombre) {
                    continue;
                }
            }
            $filas[] = $f;
        }

        return ['beneficio' => $beneficio, 'todas' => $todas, 'filas' => $filas, 'resultado' => $resultado, 'q' => $q];
    }

    // Aprobada = Beneficiado, Negada = No beneficiado, lo demás = Pendiente
    private function resultado($f)
    {
        if ($f['id_estado_postulacion'] == Postulacion::APROBADA) {
            return 'Beneficiado';
        }
        if ($f['id_estado_postulacion'] == Postulacion::NEGADA) {
            return 'No beneficiado';
        }
        return 'Pendiente';
    }

    // Cuenta cuántos postulados, beneficiados, no beneficiados y pendientes hay
    private function contar($filas)
    {
        $r = ['postulados' => count($filas), 'beneficiados' => 0, 'no' => 0, 'pendientes' => 0];
        foreach ($filas as $f) {
            if ($f['id_estado_postulacion'] == Postulacion::APROBADA) {
                $r['beneficiados']++;
            } elseif ($f['id_estado_postulacion'] == Postulacion::NEGADA) {
                $r['no']++;
            } else {
                $r['pendientes']++;
            }
        }
        return $r;
    }
}
