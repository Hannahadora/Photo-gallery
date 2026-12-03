<?php

require_once __DIR__ . '/config.php';

class Database {
    public ?mysqli $connection = null;

    public function __construct() {
        $this->open_db_connection();
    }

    public function open_db_connection(): void {
        if (!extension_loaded('mysqli')) {
            throw new RuntimeException('The PHP mysqli extension is not loaded.');
        }

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {
            $this->connection = new mysqli(
                DB_HOST,
                DB_USER,
                DB_PASS,
                DB_NAME,
                DB_PORT
            );
            $this->connection->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $exception) {
            error_log('Database connection failed: ' . $exception->getMessage());
            throw new RuntimeException(
                'Unable to connect to the database. Check the server and database configuration.',
                0,
                $exception
            );
        }
    }

    public function get_connection(): mysqli {
        if ($this->connection === null) {
            throw new RuntimeException('Database connection is not available.');
        }
        return $this->connection;
    }

    public function query(string $query): mysqli_result|bool {
        try {
            $result = $this->get_connection()->query($query);
            return $result;
        } catch (mysqli_sql_exception $exception) {
            error_log('Database query failed: ' . $exception->getMessage());
            throw new RuntimeException('The database request failed.', 0, $exception);
        }
    }

    public function escape_string(string $string): string {
        return $this->get_connection()->real_escape_string($string);
    }

    public function the_insert_id(): int|string {
        return $this->get_connection()->insert_id;
    }
}

try {
    $database = new Database();
} catch (RuntimeException $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    exit('Database service unavailable. Please try again later.');
}