<?php
/**
 * RoyalTouch Beauty Salon - Database Configuration
 * 
 * This file handles database connection using PDO
 * Update the credentials below to match your MySQL server
 */

// Database credentials
define('DB_HOST', 'sql101.infinityfree.com');
define('DB_NAME', 'royaltouch_salon');
define('DB_USER', 'if0_41367404');        // Change to your MySQL username
define('DB_PASS', 'royaltouch2024');            // Change to your MySQL password

// Try to connect to database, create if not exists
try {
    // First connect without database to create it if needed
    $pdo = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    
    // Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME);
    $pdo->exec("USE " . DB_NAME);
    
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Include SQL schema if tables don't exist
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
if (empty($tables)) {
    // Read and execute SQL file
    $sql = file_get_contents(__DIR__ . '/database.sql');
    $pdo->exec($sql);
}

/**
 * Helper function to execute queries
 */
function query($sql, $params = []) {
    global $pdo;
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log("Query failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Fetch single row
 */
function fetchOne($sql, $params = []) {
    $stmt = query($sql, $params);
    return $stmt ? $stmt->fetch() : null;
}

/**
 * Fetch all rows
 */
function fetchAll($sql, $params = []) {
    $stmt = query($sql, $params);
    return $stmt ? $stmt->fetchAll() : [];
}

/**
 * Insert and get last insert ID
 */
function insert($table, $data) {
    global $pdo;
    $keys = array_keys($data);
    $fields = implode(', ', $keys);
    $placeholders = ':' . implode(', :', $keys);
    
    $sql = "INSERT INTO {$table} ({$fields}) VALUES ({$placeholders})";
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($data);
        return $pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log("Insert failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Update record
 */
function update($table, $data, $where, $whereParams = []) {
    $sets = [];
    foreach (array_keys($data) as $key) {
        $sets[] = "{$key} = :{$key}";
    }
    $setClause = implode(', ', $sets);
    
    $sql = "UPDATE {$table} SET {$setClause} WHERE {$where}";
    $params = array_merge($data, $whereParams);
    
    try {
        $stmt = query($sql, $params);
        return $stmt ? $stmt->rowCount() : 0;
    } catch (PDOException $e) {
        error_log("Update failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Delete record
 */
function delete($table, $where, $params = []) {
    $sql = "DELETE FROM {$table} WHERE {$where}";
    try {
        $stmt = query($sql, $params);
        return $stmt ? $stmt->rowCount() : 0;
    } catch (PDOException $e) {
        error_log("Delete failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Hash password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

/**
 * Verify password
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Get current user session
 */
function getCurrentUser() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return getCurrentUser() !== null;
}

/**
 * Check if user is admin
 */
function isAdmin() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

/**
 * Redirect to URL
 */
function redirect($url) {
    header("Location: {$url}");
    exit();
}

/**
 * Sanitize input
 */
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

