<?php
/**
 * SmartWardrobe AI - Database Setup Script
 * This script creates the database and imports the schema
 * Handles both PDO and mysqli for better compatibility
 */

// Load configuration
require_once __DIR__ . '/includes/config.php';

echo "===================================\n";
echo "SmartWardrobe Database Setup\n";
echo "===================================\n\n";

// Try using mysqli first (better for complex queries)
if (extension_loaded('mysqli')) {
    echo "[1/4] Using MySQLi extension for database setup\n\n";
    setupWithMysqli();
} else {
    echo "[1/4] Using PDO extension for database setup\n\n";
    setupWithPDO();
}

/**
 * Setup using MySQLi
 */
function setupWithMysqli() {
    $mysqli = @new mysqli(DB_HOST, DB_USER, DB_PASS, "", DB_PORT);
    
    if ($mysqli->connect_error) {
        die("❌ Failed to connect to MySQL: " . $mysqli->connect_error . "\n");
    }
    
    echo "[2/4] Connected to MySQL server... ✓\n";
    
    // Create database if it doesn't exist
    if (!$mysqli->query("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET " . DB_CHARSET . " COLLATE utf8mb4_unicode_ci")) {
        die("❌ Failed to create database: " . $mysqli->error . "\n");
    }
    echo "[3/4] Creating database '" . DB_NAME . "'... ✓\n";
    
    // Switch to database
    if (!$mysqli->select_db(DB_NAME)) {
        die("❌ Failed to select database: " . $mysqli->error . "\n");
    }
    
    // Read schema file
    $schema_file = __DIR__ . '/database/schema.sql';
    if (!file_exists($schema_file)) {
        die("❌ Schema file not found: " . $schema_file . "\n");
    }
    
    $schema = file_get_contents($schema_file);
    
    echo "[4/4] Executing database schema...\n";
    echo "================================\n";
    
    // Parse and execute queries, handling DELIMITER specially
    $queries = parseSQL($schema);
    
    $executed = 0;
    foreach ($queries as $query) {
        if (!empty(trim($query))) {
            if (!$mysqli->query($query)) {
                echo "Warning: " . substr($mysqli->error, 0, 100) . "\n";
            } else {
                $executed++;
            }
        }
    }
    
    echo "\n✓ Successfully executed database schema\n";
    
    $mysqli->close();
    
    // Test final connection with PDO
    testConnection();
}

/**
 * Parse SQL file respecting DELIMITER statements
 */
function parseSQL($content) {
    $queries = array();
    $current_query = '';
    $delimiter = ';';
    $lines = explode("\n", $content);
    
    foreach ($lines as $line) {
        $trimmed = trim($line);
        
        // Handle DELIMITER statements
        if (preg_match('/^DELIMITER\s+(.+)$/', $trimmed, $matches)) {
            $delimiter = trim($matches[1]);
            continue;
        }
        
        // Skip empty lines and comments
        if (empty($trimmed) || substr($trimmed, 0, 2) === '--') {
            continue;
        }
        
        $current_query .= $line . "\n";
        
        // Check if query ends with current delimiter
        if (substr(rtrim($trimmed), -strlen($delimiter)) === $delimiter) {
            // Remove the delimiter from the end
            $current_query = substr(rtrim($current_query), 0, -strlen($delimiter));
            if (!empty(trim($current_query))) {
                $queries[] = trim($current_query);
            }
            $current_query = '';
        }
    }
    
    // Handle any remaining query
    if (!empty(trim($current_query))) {
        $queries[] = trim($current_query);
    }
    
    return $queries;
}

/**
 * Setup using PDO
 */
function setupWithPDO() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=" . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        echo "[2/4] Connected to MySQL server... ✓\n";
    } catch (PDOException $e) {
        die("❌ Failed to connect to MySQL: " . $e->getMessage() . "\n");
    }
    
    // Create database if it doesn't exist
    try {
        $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET " . DB_CHARSET . " COLLATE utf8mb4_unicode_ci");
        echo "[3/4] Creating database '" . DB_NAME . "'... ✓\n";
    } catch (PDOException $e) {
        die("❌ Failed to create database: " . $e->getMessage() . "\n");
    }
    
    // Read schema and split into base queries and procedures
    $schema_file = __DIR__ . '/database/schema.sql';
    if (!file_exists($schema_file)) {
        die("❌ Schema file not found: " . $schema_file . "\n");
    }
    
    $schema = file_get_contents($schema_file);
    
    // Switch to database
    try {
        $pdo->exec("USE " . DB_NAME);
    } catch (PDOException $e) {
        die("❌ Failed to select database: " . $e->getMessage() . "\n");
    }
    
    echo "[4/4] Executing database schema...\n";
    echo "================================\n";
    
    $queries = parseSQL($schema);
    
    $executed = 0;
    foreach ($queries as $query) {
        if (!empty(trim($query))) {
            try {
                $pdo->exec($query);
                $executed++;
            } catch (PDOException $e) {
                echo "Warning: " . substr($e->getMessage(), 0, 100) . "\n";
            }
        }
    }
    
    echo "✓ Successfully executed database schema\n";
    
    testConnection();
}

/**
 * Test database connection
 */
function testConnection() {
    echo "\n===================================\n";
    echo "✓ Database Setup Complete!\n";
    echo "===================================\n\n";
    
    try {
        $test_dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";port=" . DB_PORT . ";charset=" . DB_CHARSET;
        $test_pdo = new PDO($test_dsn, DB_USER, DB_PASS);
        $test_pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $result = $test_pdo->query("SELECT COUNT(*) as count FROM users");
        $row = $result->fetch();
        
        echo "Database Connection Test:\n";
        echo "- Host: " . DB_HOST . "\n";
        echo "- Database: " . DB_NAME . "\n";
        echo "- User: " . DB_USER . "\n";
        echo "- Users table: " . $row['count'] . " user(s)\n";
        echo "\n✓ Connection successful!\n";
        
    } catch (PDOException $e) {
        echo "❌ Connection test failed: " . $e->getMessage() . "\n";
    }
    
    echo "\nDefault Demo User Login:\n";
    echo "- Username: demo_user\n";
    echo "- Password: password123\n";
    echo "- Email: demo@smartwardrobe.ai\n\n";
}
?>
