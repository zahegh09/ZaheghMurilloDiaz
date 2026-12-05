<?php
require_once APP_PATH . '/models/Ficha.php';

// FICHAS: se consultan y solo se crean subiendo el archivo plano o CSV.
// No hay botones para crear, editar, eliminar ni exportar fichas.
class FichaController extends Controlador
{
    // El archivo puede pesar máximo 2 MB
    const TAMANO_MAXIMO = 2097152;

    public function listar()
    {
        $this->soloBienestar();
        $q = isset($_GET['q']) ? trim($_GET['q']) : '';

        // Si se acaba de subir un archivo, mostramos su resumen una sola vez
        $resumen = null;
        if (isset($_SESSION['resumen_carga'])) {
            $resumen = $_SESSION['resumen_carga'];
            unset($_SESSION['resumen_carga']);
        }

        $modelo = new Ficha();
        $this->vista('fichas/listar', [
            'fichas'  => $modelo->listar($q),
            'q'       => $q,
            'resumen' => $resumen,
            'activo'  => 'fichas',
        ]);
    }

    // Recibe el archivo que suben y guarda las fichas
    public function cargar()
    {
        $this->soloBienestar();
        if (!$this->esPost()) {
            $this->redirigir('ficha');
        }
        $this->validarToken();

        // Revisamos que sí hayan subido un archivo y que haya llegado bien
        if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] != UPLOAD_ERR_OK) {
            $this->flash('error', 'Selecciona el archivo .csv o .txt con las fichas.');
            $this->redirigir('ficha');
        }
        $archivo = $_FILES['archivo'];

        // Solo se aceptan archivos .csv o .txt
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        if ($extension != 'csv' && $extension != 'txt') {
            $this->flash('error', 'El archivo debe ser .csv o .txt (archivo plano).');
            $this->redirigir('ficha');
        }
        // Que no pese más de 2 MB
        if ($archivo['size'] > self::TAMANO_MAXIMO) {
            $this->flash('error', 'El archivo supera 2 MB.');
            $this->redirigir('ficha');
        }

        // El modelo lee el archivo. Si el encabezado está mal nos avisa con un error.
        $modelo = new Ficha();
        try {
            $resumen = $modelo->cargarArchivo($archivo['tmp_name']);
        } catch (Exception $e) {
            $this->flash('error', $e->getMessage());
            $this->redirigir('ficha');
        }

        // Guardamos el resumen para mostrarlo en la lista (cuántas se guardaron y cuáles no)
        $resumen['archivo'] = $archivo['name'];
        $_SESSION['resumen_carga'] = $resumen;

        // Color del aviso: verde si todo bien, rojo si no se guardó nada, amarillo si fue a medias
        if ($resumen['rechazados'] == 0) {
            $tipo = 'exito';
        } elseif ($resumen['guardados'] == 0) {
            $tipo = 'error';
        } else {
            $tipo = 'aviso';
        }
        $this->flash($tipo, 'Carga terminada: ' . $resumen['guardados'] . ' fichas guardadas y ' . $resumen['rechazados'] . ' rechazadas.');
        $this->redirigir('ficha');
    }
}
