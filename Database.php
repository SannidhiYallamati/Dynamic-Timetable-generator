<?php
// Database.php - Database connection and operations

require_once 'config.php';

class Database {
    private $conn;
    
    public function __construct() {
        $this->connect();
    }
    
    private function connect() {
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        if ($this->conn->connect_error) {
            die("DB connection failed: " . $this->conn->connect_error);
        }
        return $this->conn;
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    public function fetchAll($query) {
        $result = $this->conn->query($query);
        $data = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $result->free();
        }
        return $data;
    }
    
    public function fetchOne($query) {
        $result = $this->conn->query($query);
        if ($result && $row = $result->fetch_assoc()) {
            $result->free();
            return $row;
        }
        return null;
    }
    
    public function escape($value) {
        return $this->conn->real_escape_string(trim($value));
    }
    
    public function query($sql) {
        return $this->conn->query($sql);
    }
    
    public function prepare($sql) {
        return $this->conn->prepare($sql);
    }
    
    public function close() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
    
    public function beginTransaction() {
        $this->conn->begin_transaction();
    }
    
    public function commit() {
        $this->conn->commit();
    }
    
    public function rollback() {
        $this->conn->rollback();
    }
}
?>