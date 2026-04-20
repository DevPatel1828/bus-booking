<?php
/**
 * Test Database Connection
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    require_once 'includes/connection.php';
    
    echo "<h1>✅ Database Connection Successful!</h1>";
    
    // Test a query
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>Tables in " . DB_NAME . ":</h3>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>$table</li>";
    }
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<h1>❌ Connection Failed</h1>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
?>
