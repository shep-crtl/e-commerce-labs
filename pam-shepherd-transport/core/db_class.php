<?php
/*
 * AI Contribution: 10%
 * Independent Contribution: 90%
 *
 * AI-assisted sections:
 * - Code review of MySQLi charset and session timezone initialization.
 *
 * Independently developed:
 * - Shared database connection wrapper class and error handling.
 * - Integration with local database credential configuration.
 */

require_once __DIR__ . '/db_cred.php';

class Database
{
    protected $conn;

    public function __construct()
    {
        $this->conn = new mysqli(
            DB_HOST,
            DB_USER,
            DB_PASS,
            DB_NAME
        );

        if ($this->conn->connect_error) {
            error_log($this->conn->connect_error);
            die('Database connection failed.');
        }

        $this->conn->set_charset('utf8mb4');
        $this->conn->query("SET time_zone = '+00:00'");
    }
}
?>