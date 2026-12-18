<?php

class BaseDao
{
    private static ?PDO $connection = null;

    protected function db(): PDO
    {
        if (self::$connection === null) {
            $c = Flight::get('config');
            self::$connection = new PDO(
                "mysql:host={$c['db_host']};port={$c['db_port']};dbname={$c['db_name']};charset=utf8mb4",
                $c['db_user'],
                $c['db_password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        }
        return self::$connection;
    }

    protected function query(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->db()->prepare($sql);
        $statement->execute($params);
        return $statement;
    }
}
