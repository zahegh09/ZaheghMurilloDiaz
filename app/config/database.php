<?php
// Aquí van los datos para conectarnos a la base de datos de XAMPP.
// Si en otro computador el usuario o la clave de MySQL son distintos, solo se cambian estas líneas.
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'Zahegh_PruebaFinal');
define('DB_USER', 'root');
define('DB_PASS', '');

class Database
{
    // Guardamos la conexión aquí para no abrir una nueva cada vez que un modelo la pida
    private static $conexion = null;

    public static function conectar()
    {
        // Si todavía no nos hemos conectado, nos conectamos con PDO
        if (self::$conexion == null) {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            try {
                self::$conexion = new PDO($dsn, DB_USER, DB_PASS);
                // Que PDO avise con un error (excepción) cuando algo sale mal en una consulta
                self::$conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                // Que los resultados lleguen como arreglo con el nombre de la columna, ej: $fila['nombre']
                self::$conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                // Que las consultas preparadas las haga MySQL de verdad (más seguro contra inyección SQL)
                self::$conexion->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
                // Hora de Colombia para que las fechas de MySQL coincidan con las de PHP
                self::$conexion->exec("SET time_zone = '-05:00'");
            } catch (PDOException $e) {
                // Si no se pudo conectar mostramos un mensaje entendible en vez del error feo
                http_response_code(500);
                echo '<h1>No se pudo conectar a la base de datos</h1>';
                echo '<p>Revisa que MySQL esté prendido en XAMPP y que los datos de app/config/database.php estén bien.</p>';
                exit;
            }
        }
        return self::$conexion;
    }
}
