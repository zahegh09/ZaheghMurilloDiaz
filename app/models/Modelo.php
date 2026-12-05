<?php
// Modelo base. Todos los modelos heredan de aquí para tener la conexión PDO
// y la función consulta(), que hace las consultas preparadas.
class Modelo
{
    protected $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    // Prepara la consulta y la ejecuta con los valores aparte.
    // Los valores nunca se pegan directo en el SQL, así se evita la inyección SQL.
    protected function consulta($sql, $params = [])
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
}
