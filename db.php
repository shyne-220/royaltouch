<?php
/**
 * RoyalTouch Beauty Salon - Database Helper Functions
 * 
 * Simple and clean database operations
 * 
 * @author RoyalTouch Salon
 * @version 1.0
 */

// Database configuration
$db_config = [
    'host' => 'localhost',
    'dbname' => 'royaltouch_salon',
    'username' => 'root',
    'password' => ''
];

try {
    $pdo = new PDO(
        "mysql:host={$db_config['host']};dbname={$db_config['dbname']};charset=utf8mb4",
        $db_config['username'],
        $db_config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// =====================================================
// USER FUNCTIONS
// =====================================================

/**
 * Register a new user
 */
function registerUser($name, $email, $phone, $password, $userType = 'client') {
    global $pdo;
    
    $stmt = $pdo->prepare("
        INSERT INTO users (name, email, phone, password, user_type) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
    
    try {
        $stmt->execute([$name, $email, $phone, $hashedPassword, $userType]);
        return $pdo->lastInsertId();
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Login user
 */
function loginUser($email, $password) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        return $user;
    }
    
    return false;
}

/**
 * Get user by ID
 */
function getUserById($id) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT id, name, email, phone, user_type, created_at FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Get all clients
 */
function getAllClients() {
    global $pdo;
    
    $stmt = $pdo->query("SELECT id, name, email, phone, created_at FROM users WHERE user_type = 'client' ORDER BY created_at DESC");
    return $stmt->fetchAll();
}

// =====================================================
// SERVICE FUNCTIONS
// =====================================================

/**
 * Get all services
 */
function getAllServices() {
    global $pdo;
    
    $stmt = $pdo->query("SELECT * FROM services WHERE available = TRUE ORDER BY category, name");
    return $stmt->fetchAll();
}

/**
 * Get service by ID
 */
function getServiceById($id) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Add new service
 */
function addService($data) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        INSERT INTO services (name, description, price, duration, category, icon, image, available) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    return $stmt->execute([
        $data['name'],
        $data['description'],
        $data['price'],
        $data['duration'],
        $data['category'],
        $data['icon'] ?? 'fa-spa',
        $data['image'] ?? null,
        $data['available'] ?? true
    ]);
}

/**
 * Update service
 */
function updateService($id, $data) {
    global $pdo;
    
    $fields = [];
    $values = [];
    
    foreach ($data as $key => $value) {
        $fields[] = "{$key} = ?";
        $values[] = $value;
    }
    $values[] = $id;
    
    $sql = "UPDATE services SET " . implode(', ', $fields) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    
    return $stmt->execute($values);
}

/**
 * Delete service
 */
function deleteService($id) {
    global $pdo;
    
    $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
    return $stmt->execute([$id]);
}

// =====================================================
// BOOKING FUNCTIONS
// =====================================================

/**
 * Create new booking
 */
function createBooking($clientId, $serviceType, $address, $city, $state, $date, $time, $totalPrice, $services) {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        
        // Insert booking
        $stmt = $pdo->prepare("
            INSERT INTO bookings (client_id, service_type, address, city, state, appointment_date, appointment_time, total_price, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending')
        ");
        
        $stmt->execute([$clientId, $serviceType, $address, $city, $state, $date, $time, $totalPrice]);
        $bookingId = $pdo->lastInsertId();
        
        // Insert booking services
        $stmt = $pdo->prepare("INSERT INTO booking_services (booking_id, service_id, price) VALUES (?, ?, ?)");
        
        foreach ($services as $serviceId => $price) {
            $stmt->execute([$bookingId, $serviceId, $price]);
        }
        
        $pdo->commit();
        return $bookingId;
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        return false;
    }
}

/**
 * Get all bookings (for admin)
 */
function getAllBookings($status = null) {
    global $pdo;
    
    if ($status) {
        $stmt = $pdo->prepare("
            SELECT b.*, u.name as client_name, u.email as client_email, u.phone as client_phone 
            FROM bookings b 
            JOIN users u ON b.client_id = u.id 
            WHERE b.status = ? 
            ORDER BY b.appointment_date DESC, b.appointment_time DESC
        ");
        $stmt->execute([$status]);
    } else {
        $stmt = $pdo->query("
            SELECT b.*, u.name as client_name, u.email as client_email, u.phone as client_phone 
            FROM bookings b 
            JOIN users u ON b.client_id = u.id 
            ORDER BY b.appointment_date DESC, b.appointment_time DESC
        ");
    }
    
    return $stmt->fetchAll();
}

/**
 * Get bookings by client
 */
function getClientBookings($clientId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT * FROM bookings 
        WHERE client_id = ? 
        ORDER BY appointment_date DESC, appointment_time DESC
    ");
    $stmt->execute([$clientId]);
    return $stmt->fetchAll();
}

/**
 * Get booking by ID with services
 */
function getBookingById($id) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT b.*, u.name as client_name, u.email as client_email, u.phone as client_phone 
        FROM bookings b 
        JOIN users u ON b.client_id = u.id 
        WHERE b.id = ?
    ");
    $stmt->execute([$id]);
    $booking = $stmt->fetch();
    
    if ($booking) {
        // Get services
        $stmt = $pdo->prepare("
            SELECT s.*, bs.price as booking_price 
            FROM booking_services bs 
            JOIN services s ON bs.service_id = s.id 
            WHERE bs.booking_id = ?
        ");
        $stmt->execute([$id]);
        $booking['services'] = $stmt->fetchAll();
    }
    
    return $booking;
}

/**
 * Update booking status
 */
function updateBookingStatus($id, $status) {
    global $pdo;
    
    $field = $status === 'Approved' ? 'approved_at' : ($status === 'Declined' ? 'declined_at' : 'completed_at');
    
    $stmt = $pdo->prepare("UPDATE bookings SET status = ?, {$field} = NOW() WHERE id = ?");
    return $stmt->execute([$status, $id]);
}

/**
 * Get booking statistics
 */
function getBookingStats() {
    global $pdo;
    
    $stats = [];
    
    // Total bookings
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM bookings");
    $stats['total'] = $stmt->fetch()['total'];
    
    // By status
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM bookings GROUP BY status");
    foreach ($stmt->fetchAll() as $row) {
        $stats['by_status'][$row['status']] = $row['count'];
    }
    
    // Revenue
    $stmt = $pdo->query("SELECT SUM(total_price) as total FROM bookings WHERE status = 'Approved'");
    $stats['revenue'] = $stmt->fetch()['total'] ?? 0;
    
    // Pending revenue
    $stmt = $pdo->query("SELECT SUM(total_price) as total FROM bookings WHERE status = 'Pending'");
    $stats['pending_revenue'] = $stmt->fetch()['total'] ?? 0;
    
    return $stats;
}

// =====================================================
// HAIR STYLES FUNCTIONS
// =====================================================

/**
 * Get all hair styles
 */
function getAllHairStyles() {
    global $pdo;
    
    $stmt = $pdo->query("SELECT * FROM hair_styles ORDER BY length, name");
    return $stmt->fetchAll();
}

/**
 * Add hair style
 */
function addHairStyle($data) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        INSERT INTO hair_styles (name, length, category, features, description, price, icon, difficulty, maintenance) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    return $stmt->execute([
        $data['name'],
        $data['length'],
        json_encode($data['category'] ?? []),
        json_encode($data['features'] ?? []),
        $data['description'],
        $data['price'],
        $data['icon'] ?? '✂️',
        $data['difficulty'] ?? 'Medium',
        $data['maintenance'] ?? 'Medium'
    ]);
}

// =====================================================
// INVENTORY FUNCTIONS
// =====================================================

/**
 * Get all inventory items
 */
function getAllInventory() {
    global $pdo;
    
    $stmt = $pdo->query("SELECT * FROM inventory ORDER BY category, name");
    return $stmt->fetchAll();
}

/**
 * Get low stock items
 */
function getLowStockItems() {
    global $pdo;
    
    $stmt = $pdo->query("SELECT * FROM inventory WHERE quantity <= reorder_level ORDER BY quantity");
    return $stmt->fetchAll();
}

/**
 * Add inventory item
 */
function addInventoryItem($data) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        INSERT INTO inventory (name, category, quantity, reorder_level, cost, supplier) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    return $stmt->execute([
        $data['name'],
        $data['category'],
        $data['quantity'],
        $data['reorder_level'] ?? 10,
        $data['cost'],
        $data['supplier'] ?? ''
    ]);
}

/**
 * Update inventory quantity
 */
function updateInventoryQuantity($id, $quantity) {
    global $pdo;
    
    $stmt = $pdo->prepare("UPDATE inventory SET quantity = ?, last_restocked = NOW() WHERE id = ?");
    return $stmt->execute([$quantity, $id]);
}

// =====================================================
// STAFF FUNCTIONS
// =====================================================

/**
 * Get all staff
 */
function getAllStaff() {
    global $pdo;
    
    $stmt = $pdo->query("SELECT * FROM staff WHERE active = TRUE ORDER BY position, name");
    return $stmt->fetchAll();
}

/**
 * Get staff by ID
 */
function getStaffById($id) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM staff WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// =====================================================
// SALON INFO FUNCTIONS
// =====================================================

/**
 * Get salon information
 */
function getSalonInfo() {
    global $pdo;
    
    $stmt = $pdo->query("SELECT * FROM salon_info LIMIT 1");
    $info = $stmt->fetch();
    
    if ($info && isset($info['opening_hours'])) {
        $info['opening_hours'] = json_decode($info['opening_hours'], true);
    }
    
    return $info;
}

// =====================================================
// REVIEWS FUNCTIONS
// =====================================================

/**
 * Add review
 */
function addReview($clientId, $rating, $comment, $serviceId = null, $staffId = null) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        INSERT INTO reviews (client_id, service_id, staff_id, rating, comment) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    return $stmt->execute([$clientId, $serviceId, $staffId, $rating, $comment]);
}

/**
 * Get service reviews
 */
function getServiceReviews($serviceId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT r.*, u.name as client_name 
        FROM reviews r 
        JOIN users u ON r.client_id = u.id 
        WHERE r.service_id = ? 
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$serviceId]);
    return $stmt->fetchAll();
}

// =====================================================
// SESSION FUNCTIONS
// =====================================================

/**
 * Start session and set user
 */
function setUserSession($user) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_type'] = $user['user_type'];
}

/**
 * Get current user
 */
function getCurrentUser() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (isset($_SESSION['user_id'])) {
        return [
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'],
            'email' => $_SESSION['user_email'],
            'user_type' => $_SESSION['user_type']
        ];
    }
    
    return null;
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    return isset($_SESSION['user_id']);
}

/**
 * Check if user is admin
 */
function isAdmin() {
    return isLoggedIn() && $_SESSION['user_type'] === 'admin';
}

/**
 * Logout user
 */
function logoutUser() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    session_destroy();
}

/**
 * Require login
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.html');
        exit;
    }
}

/**
 * Require admin
 */
function requireAdmin() {
    requireLogin();
    
    if (!isAdmin()) {
        header('Location: clientDashboard.html');
        exit;
    }
}

