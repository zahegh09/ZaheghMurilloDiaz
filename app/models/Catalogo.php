<?php
require_once __DIR__ . '/Modelo.php';

// Trae las listas de las tablas pequeñas (roles, tipos, estados...) para llenar los <select> de los formularios
class Catalogo extends Modelo
{
    public function roles()
    {
        return $this->consulta('SELECT id_rol, nombre_rol FROM rol ORDER BY id_rol')->fetchAll();
    }

    public function tiposDocumento()
    {
        return $this->consulta('SELECT id_tipo_doc, nombre_tipo FROM tipo_documento ORDER BY id_tipo_doc')->fetchAll();
    }

    public function estadosAprendiz()
    {
        return $this->consulta('SELECT id_estado_aprendiz, nombre_estado FROM estado_aprendiz ORDER BY id_estado_aprendiz')->fetchAll();
    }

    public function tiposBeneficio()
    {
        return $this->consulta('SELECT id_tip_beneficio, nombre_tipo FROM tipo_beneficio ORDER BY nombre_tipo')->fetchAll();
    }

    public function estadosBeneficio()
    {
        return $this->consulta('SELECT id_estado_benef, nombre_estado FROM estado_beneficio ORDER BY id_estado_benef')->fetchAll();
    }

    // Fichas con el nombre del programa, para escoger la ficha del aprendiz
    public function fichas()
    {
        return $this->consulta(
            'SELECT f.numero_ficha, p.nombre_programa
               FROM ficha f JOIN programa p ON p.id_programa = f.id_programa
              ORDER BY f.numero_ficha'
        )->fetchAll();
    }
}
