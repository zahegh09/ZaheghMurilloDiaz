<?php
/**
 * Conexión a MySQL con PDO.
 * Si cambian las credenciales de XAMPP, solo se editan las constantes de abajo.
 */

define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'Zahegh_PruebaFinal');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

class Database
{
    private static ?PDO $conexion = null;

    /**
     * Devuelve una única conexión PDO para toda la petición (patrón Singleton).
     * Los errores se lanzan como PDOException para manejarlos con try/catch.
     */
    public static function conectar(): PDO
    {
        if (self::$conexion === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            try {
                self::$conexion = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
                self::$conexion->exec("SET time_zone = '-05:00'");
            } catch (PDOException $e) {
                error_log('Error de conexión: ' . $e->getMessage());
                http_response_code(500);
                exit('<h1>No se pudo conectar a la base de datos</h1>'
                    . '<p>Verifique que MySQL esté encendido en XAMPP y que las credenciales de '
                    . '<code>app/config/database.php</code> sean correctas.</p>');
            }
        }
        return self::$conexion;
    }
}
