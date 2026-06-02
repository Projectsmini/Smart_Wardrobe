<?php
/**
 * SmartWardrobe AI - Database Class
 * Singleton PDO Database Connection with prepared statements
 * 
 * @package SmartWardrobe
 * @version 1.0.0
 */

class Database {
    private static $instance = null;
    private $pdo;
    private $statement;
    private $error;
    
    /**
     * Private constructor - Singleton pattern
     */
    private function __construct() {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET . ";port=" . DB_PORT;
        
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ];

        // Note: Charset is already set in DSN string, so MYSQL_ATTR_INIT_COMMAND is no longer needed
        // This removes the deprecation warning in PHP 8.5+
        
        try {
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            if (APP_DEBUG) {
                die("Database Connection Error: " . $e->getMessage());
            } else {
                die("A database error occurred. Please try again later.");
            }
        }
    }
    
    /**
     * Get singleton instance
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Get PDO connection directly
     */
    public function getConnection() {
        return $this->pdo;
    }
    
    /**
     * Prepare and execute query
     */
    public function query($sql, $params = []) {
        $this->statement = $this->pdo->prepare($sql);
        
        try {
            $this->statement->execute($params);
            return $this;
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            if (APP_DEBUG) {
                error_log("SQL Error: " . $e->getMessage() . " | Query: " . $sql);
            }
            return false;
        }
    }
    
    /**
     * Fetch single row
     */
    public function fetch() {
        return $this->statement ? $this->statement->fetch() : false;
    }
    
    /**
     * Fetch all rows
     */
    public function fetchAll() {
        return $this->statement ? $this->statement->fetchAll() : [];
    }
    
    /**
     * Fetch single column
     */
    public function fetchColumn() {
        return $this->statement ? $this->statement->fetchColumn() : false;
    }
    
    /**
     * Get row count
     */
    public function rowCount() {
        return $this->statement ? $this->statement->rowCount() : 0;
    }
    
    /**
     * Get last insert ID
     */
    public function lastInsertId() {
        return $this->pdo->lastInsertId();
    }
    
    /**
     * Begin transaction
     */
    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }
    
    /**
     * Commit transaction
     */
    public function commit() {
        return $this->pdo->commit();
    }
    
    /**
     * Rollback transaction
     */
    public function rollBack() {
        return $this->pdo->rollBack();
    }
    
    /**
     * Execute within transaction
     */
    public function transaction($callback) {
        try {
            $this->beginTransaction();
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (Exception $e) {
            $this->rollBack();
            throw $e;
        }
    }
    
    /**
     * Insert record
     */
    public function insert($table, $data) {
        $fields = array_keys($data);
        $placeholders = array_fill(0, count($fields), '?');
        
        $sql = "INSERT INTO `{$table}` (`" . implode('`, `', $fields) . "`) VALUES (" . implode(', ', $placeholders) . ")";
        
        if ($this->query($sql, array_values($data))) {
            return $this->lastInsertId();
        }
        return false;
    }
    
    /**
     * Update record
     */
    public function update($table, $data, $where, $whereParams = []) {
        $setClauses = [];
        foreach (array_keys($data) as $field) {
            $setClauses[] = "`{$field}` = ?";
        }
        
        $sql = "UPDATE `{$table}` SET " . implode(', ', $setClauses) . " WHERE {$where}";
        
        $params = array_merge(array_values($data), $whereParams);
        
        return $this->query($sql, $params);
    }
    
    /**
     * Delete record
     */
    public function delete($table, $where, $params = []) {
        $sql = "DELETE FROM `{$table}` WHERE {$where}";
        return $this->query($sql, $params);
    }
    
    /**
     * Select records
     */
    public function select($table, $columns = '*', $where = null, $params = [], $orderBy = null, $limit = null) {
        $sql = "SELECT {$columns} FROM `{$table}`";
        
        if ($where) {
            $sql .= " WHERE {$where}";
        }
        
        if ($orderBy) {
            $sql .= " ORDER BY {$orderBy}";
        }
        
        if ($limit) {
            $sql .= " LIMIT {$limit}";
        }
        
        return $this->query($sql, $params);
    }
    
    /**
     * Find by ID
     */
    public function findById($table, $id, $idColumn = 'id') {
        return $this->query("SELECT * FROM `{$table}` WHERE `{$idColumn}` = ?", [$id])->fetch();
    }
    
    /**
     * Count records
     */
    public function count($table, $where = null, $params = []) {
        $sql = "SELECT COUNT(*) FROM `{$table}`";
        
        if ($where) {
            $sql .= " WHERE {$where}";
        }
        
        return (int) $this->query($sql, $params)->fetchColumn();
    }
    
    /**
     * Check if record exists
     */
    public function exists($table, $where, $params = []) {
        return $this->count($table, $where, $params) > 0;
    }
    
    /**
     * Get error message
     */
    public function getError() {
        return $this->error;
    }
    
    /**
     * Prevent cloning
     */
    private function __clone() {}
    
    /**
     * Prevent unserialization
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}
