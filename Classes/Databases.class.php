<?php
class Databases
{
    public static function db()
    {
        // The callers check return values, so mysqli must not throw (default since PHP 8.1)
        mysqli_report(MYSQLI_REPORT_OFF);
        $db = mysqli_connect($_ENV["DB_Host"], $_ENV["DB_User"], $_ENV["DB_Password"], $_ENV["DB_Name"]);
        if (!$db) {
            throw new Exception("Connection Error: ".mysqli_connect_error());
        }
        $db->set_charset("utf8mb4");
        return $db;
    }

    /** Use this with prepared statements for everything new. DB_DSN overrides the MySQL settings. */
    public static function pdo(): PDO
    {
        static $pdo = null;
        if ($pdo === null) {
            $dsn = $_ENV["DB_DSN"] ?? "mysql:host=".$_ENV["DB_Host"].";dbname=".$_ENV["DB_Name"].";charset=utf8mb4";
            $pdo = new PDO($dsn, $_ENV["DB_User"] ?? null, $_ENV["DB_Password"] ?? null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }
        return $pdo;
    }
}
