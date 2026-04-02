<?php
/**
 * WEBMUSTER — api.php
 * Central PHP backend. Place this file in your webmuster/ folder.
 * Requires XAMPP (Apache + MySQL running).
 *
 * Endpoints:
 *   POST /api.php?action=save_order       — save new order from checkout
 *   POST /api.php?action=save_contact     — save contact form message
 *   GET  /api.php?action=get_orders       — admin: fetch all orders
 *   POST /api.php?action=update_status    — admin: update order status
 *   GET  /api.php?action=get_stats        — admin: dashboard stats
 *   POST /api.php?action=admin_login      — admin login
 *   POST /api.php?action=update_bank      — save bank account details
 *   GET  /api.php?action=get_bank         — get bank account details
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

// ── DATABASE CONFIG ──────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // default XAMPP user
define('DB_PASS', '');           // default XAMPP password (empty)
define('DB_NAME', 'webmuster');
// ─────────────────────────────────────────────────────────

// ══════════════════════════════════════════════════════════
// PAYSTACK SECRET KEY — PASTE YOUR sk_test_ or sk_live_ KEY HERE
// ⚠️  NEVER put this in checkout.html or any JS file!
// ══════════════════════════════════════════════════════════
define('PAYSTACK_SECRET', 'sk_test_1cabd166593677c2af58ec1a9c1edd7cf8c41959');

// ── ADMIN CREDENTIALS (change these!) ───────────────────
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'webmuster2026');   // change this!
define('ADMIN_SECRET', 'wm_secret_2026'); // session token secret
// ─────────────────────────────────────────────────────────

session_start();

function getDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        http_response_code(500);
        echo json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]);
        exit();
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}

function setupDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
    $conn->set_charset('utf8mb4');

    // Create DB if not exists
    $conn->query("CREATE DATABASE IF NOT EXISTS `webmuster` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->select_db('webmuster');

    // Orders table
    $conn->query("CREATE TABLE IF NOT EXISTS `orders` (
        `id`            INT AUTO_INCREMENT PRIMARY KEY,
        `order_ref`     VARCHAR(20) NOT NULL UNIQUE,
        `customer_name` VARCHAR(120) NOT NULL,
        `customer_email`VARCHAR(180) NOT NULL,
        `customer_phone`VARCHAR(30)  NOT NULL,
        `customer_address` VARCHAR(255),
        `payment_method`VARCHAR(40)  NOT NULL DEFAULT 'onsite',
        `items`         TEXT         NOT NULL,
        `total_amount`  DECIMAL(12,2) NOT NULL,
        `status`        ENUM('pending','confirmed','in_progress','completed','cancelled') DEFAULT 'pending',
        `payment_status`ENUM('unpaid','paid','partial') DEFAULT 'unpaid',
        `notes`         TEXT,
        `project_start` DATE,
        `created_at`    DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at`    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    // Contacts table
    $conn->query("CREATE TABLE IF NOT EXISTS `contacts` (
        `id`         INT AUTO_INCREMENT PRIMARY KEY,
        `name`       VARCHAR(120) NOT NULL,
        `email`      VARCHAR(180) NOT NULL,
        `subject`    VARCHAR(255),
        `message`    TEXT NOT NULL,
        `status`     ENUM('new','read','replied') DEFAULT 'new',
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    // Service bookings table (from homepage booking form)
    $conn->query("CREATE TABLE IF NOT EXISTS `bookings` (
        `id`           INT AUTO_INCREMENT PRIMARY KEY,
        `name`         VARCHAR(120) NOT NULL,
        `email`        VARCHAR(180) NOT NULL,
        `phone`        VARCHAR(30)  NOT NULL,
        `service`      VARCHAR(120) NOT NULL,
        `start_date`   DATE,
        `budget`       VARCHAR(60),
        `notes`        TEXT,
        `status`       ENUM('new','confirmed','in_progress','completed','cancelled') DEFAULT 'new',
        `created_at`   DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at`   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    // Settings table (bank details, etc.)
    $conn->query("CREATE TABLE IF NOT EXISTS `settings` (
        `key_name`   VARCHAR(80) PRIMARY KEY,
        `key_value`  TEXT,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    // Academy enrolments table
    $conn->query("CREATE TABLE IF NOT EXISTS `enrolments` (
        `id`             INT AUTO_INCREMENT PRIMARY KEY,
        `ref`            VARCHAR(20) NOT NULL UNIQUE,
        `student_name`   VARCHAR(120) NOT NULL,
        `student_email`  VARCHAR(180) NOT NULL,
        `student_phone`  VARCHAR(30)  NOT NULL,
        `course`         VARCHAR(200) NOT NULL,
        `fee`            DECIMAL(12,2) NOT NULL DEFAULT 0,
        `mode`           VARCHAR(60),
        `level`          VARCHAR(60),
        `source`         VARCHAR(80),
        `payment_method` VARCHAR(40)  DEFAULT 'unpaid',
        `payment_status` ENUM('unpaid','paid','partial') DEFAULT 'unpaid',
        `status`         ENUM('enquiry','confirmed','active','completed','cancelled') DEFAULT 'enquiry',
        `paystack_ref`   VARCHAR(100),
        `notes`          TEXT,
        `created_at`     DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at`     DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    // Products table
    $conn->query("CREATE TABLE IF NOT EXISTS `products` (
        `id`         VARCHAR(20) PRIMARY KEY,
        `category`   VARCHAR(50) NOT NULL,
        `icon`       VARCHAR(10),
        `image`      VARCHAR(255),
        `badge`      VARCHAR(20),
        `name`       VARCHAR(200) NOT NULL,
        `spec`       TEXT,
        `price`      DECIMAL(12,2) NOT NULL,
        `extra`      BOOLEAN DEFAULT FALSE,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    // Insert default bank settings if not exist
    $defaults = [
        'bank_name'       => 'United Bank for Africa (UBA)',
        'account_name'    => 'Webmuster Limited',
        'account_number'  => '2120894415',
        'bank_name_2'     => '',
        'account_name_2'  => '',
        'account_number_2'=> '',
        'paystack_public' => '',  // for card payments online
        'paystack_secret' => '',
        'flutterwave_key' => '',
    ];
    foreach ($defaults as $k => $v) {
        $k = $conn->real_escape_string($k);
        $v = $conn->real_escape_string($v);
        $conn->query("INSERT IGNORE INTO `settings` (`key_name`,`key_value`) VALUES ('$k','$v')");
    }

    $conn->close();
}

// Run setup on every request (cheap, idempotent)
setupDB();

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$body   = json_decode(file_get_contents('php://input'), true) ?? [];

// ── ROUTER ──────────────────────────────────────────────
switch ($action) {
    case 'save_order':       saveOrder($body);   break;
    case 'save_contact':     saveContact($body); break;
    case 'save_booking':     saveBooking($body); break;
    case 'save_enrolment':   saveEnrolment($body); break;
    case 'get_orders':       requireAdmin(); getOrders();   break;
    case 'get_bookings':     requireAdmin(); getBookings(); break;
    case 'update_booking':   requireAdmin(); updateBooking($body); break;
    case 'update_status':    requireAdmin(); updateStatus($body); break;
    case 'get_enrolments':   requireAdmin(); getEnrolments(); break;
    case 'update_enrolment': requireAdmin(); updateEnrolment($body); break;
    case 'get_stats':        requireAdmin(); getStats();    break;
    case 'admin_login':      adminLogin($body);  break;
    case 'admin_logout':     adminLogout();      break;
    case 'update_bank':      requireAdmin(); updateBank($body); break;
    case 'get_bank':         getBank();          break;
    case 'get_products':     requireAdmin(); getProducts(); break;
    case 'save_product':     requireAdmin(); saveProduct($body); break;
    case 'update_product':   requireAdmin(); updateProduct($body); break;
    case 'delete_product':   requireAdmin(); deleteProduct($body); break;
    case 'upload_image':     requireAdmin(); uploadImage(); break;
    case 'setup':            echo json_encode(['success'=>true,'message'=>'DB ready']); break;
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Unknown action: ' . $action]);
}

// ═══════════════════════════════════
// SAVE ORDER
// ═══════════════════════════════════
function saveOrder($data) {
    $conn = getDB();
    $ref  = 'WM-' . strtoupper(substr(md5(uniqid()), 0, 8));

    $name    = $conn->real_escape_string(trim($data['customer']['name'] ?? ''));
    $email   = $conn->real_escape_string(trim($data['customer']['email'] ?? ''));
    $phone   = $conn->real_escape_string(trim($data['customer']['phone'] ?? ''));
    $address = $conn->real_escape_string(trim($data['customer']['address'] ?? ''));
    $payment = $conn->real_escape_string(trim($data['customer']['payment'] ?? 'onsite'));
    $items   = $conn->real_escape_string(json_encode($data['items'] ?? []));
    $total   = floatval($data['total'] ?? 0);

    // Extract project start date from booking item if present
    $projectStart = null;
    foreach (($data['items'] ?? []) as $item) {
        if (!empty($item['startDate'])) {
            $projectStart = $conn->real_escape_string($item['startDate']);
            break;
        }
    }
    $startSQL = $projectStart ? "'$projectStart'" : 'NULL';

    $sql = "INSERT INTO `orders`
        (`order_ref`,`customer_name`,`customer_email`,`customer_phone`,
         `customer_address`,`payment_method`,`items`,`total_amount`,`project_start`)
        VALUES
        ('$ref','$name','$email','$phone',
         '$address','$payment','$items',$total,$startSQL)";

    if ($conn->query($sql)) {
        $orderId = $conn->insert_id;
        $conn->close();
        echo json_encode([
            'success'   => true,
            'order_ref' => $ref,
            'order_id'  => $orderId,
            'message'   => 'Order saved successfully'
        ]);
    } else {
        $conn->close();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to save order: ' . $conn->error]);
    }
}

// ═══════════════════════════════════
// SAVE CONTACT MESSAGE
// ═══════════════════════════════════
function saveContact($data) {
    $conn    = getDB();
    $name    = $conn->real_escape_string(trim($data['name']    ?? ''));
    $email   = $conn->real_escape_string(trim($data['email']   ?? ''));
    $subject = $conn->real_escape_string(trim($data['subject'] ?? ''));
    $message = $conn->real_escape_string(trim($data['message'] ?? ''));

    $sql = "INSERT INTO `contacts` (`name`,`email`,`subject`,`message`) VALUES ('$name','$email','$subject','$message')";
    if ($conn->query($sql)) {
        $conn->close();
        echo json_encode(['success' => true, 'message' => 'Message received']);
    } else {
        $conn->close();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to save message']);
    }
}

// ═══════════════════════════════════
// SAVE SERVICE BOOKING (homepage form)
// ═══════════════════════════════════
function saveBooking($data) {
    $conn    = getDB();
    $name    = $conn->real_escape_string(trim($data['name']      ?? ''));
    $email   = $conn->real_escape_string(trim($data['email']     ?? ''));
    $phone   = $conn->real_escape_string(trim($data['phone']     ?? ''));
    $service = $conn->real_escape_string(trim($data['service']   ?? ''));
    $budget  = $conn->real_escape_string(trim($data['budget']    ?? ''));
    $notes   = $conn->real_escape_string(trim($data['notes']     ?? ''));
    $start   = $conn->real_escape_string(trim($data['startDate'] ?? ''));
    $startSQL = $start ? "'$start'" : 'NULL';

    $sql = "INSERT INTO `bookings` (`name`,`email`,`phone`,`service`,`start_date`,`budget`,`notes`)
            VALUES ('$name','$email','$phone','$service',$startSQL,'$budget','$notes')";
    if ($conn->query($sql)) {
        $conn->close();
        echo json_encode(['success' => true, 'id' => $conn->insert_id ?? 0]);
    } else {
        $conn->close();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to save booking']);
    }
}

// ═══════════════════════════════════
// GET ALL SERVICE BOOKINGS (admin)
// ═══════════════════════════════════
// GET ALL SERVICE BOOKINGS (admin)
// ═══════════════════════════════════
function getBookings() {
    $conn   = getDB();
    $search = $conn->real_escape_string($_GET['search'] ?? '');
    $where  = $search ? "WHERE (name LIKE '%$search%' OR email LIKE '%$search%' OR service LIKE '%$search%')" : '';
    $result = $conn->query("SELECT * FROM `bookings` $where ORDER BY created_at DESC");
    $bookings = [];
    while ($row = $result->fetch_assoc()) $bookings[] = $row;
    $conn->close();
    echo json_encode(['success' => true, 'bookings' => $bookings]);
}

// ═══════════════════════════════════
// UPDATE BOOKING STATUS (admin)
// ═══════════════════════════════════
function updateBooking($data) {
    $conn   = getDB();
    $id     = intval($data['id'] ?? 0);
    $status = $conn->real_escape_string($data['status'] ?? 'new');
    $notes  = $conn->real_escape_string($data['notes']  ?? '');
    $conn->query("UPDATE `bookings` SET `status`='$status', `notes`='$notes' WHERE `id`=$id");
    $conn->close();
    echo json_encode(['success' => true]);
}

// ═══════════════════════════════════
// SAVE ACADEMY ENROLMENT
// ═══════════════════════════════════
function saveEnrolment($data) {
    $conn   = getDB();
    $ref    = $conn->real_escape_string(trim($data['ref'] ?? ('WMA-' . strtoupper(substr(md5(uniqid()),0,6)))));
    $name   = $conn->real_escape_string(trim($data['name']   ?? ''));
    $email  = $conn->real_escape_string(trim($data['email']  ?? ''));
    $phone  = $conn->real_escape_string(trim($data['phone']  ?? ''));
    $course = $conn->real_escape_string(trim($data['course'] ?? ''));
    $fee    = floatval($data['fee'] ?? 0);
    $mode   = $conn->real_escape_string(trim($data['mode']   ?? ''));
    $level  = $conn->real_escape_string(trim($data['level']  ?? ''));
    $source = $conn->real_escape_string(trim($data['source'] ?? ''));
    $pstatus= $conn->real_escape_string(trim($data['payment_status'] ?? 'unpaid'));
    $status = $conn->real_escape_string(trim($data['status'] ?? 'enquiry'));

    $sql = "INSERT INTO `enrolments`
        (`ref`,`student_name`,`student_email`,`student_phone`,`course`,`fee`,`mode`,`level`,`source`,`payment_status`,`status`)
        VALUES ('$ref','$name','$email','$phone','$course',$fee,'$mode','$level','$source','$pstatus','$status')
        ON DUPLICATE KEY UPDATE `student_name`='$name',`student_email`='$email',`updated_at`=NOW()";

    if ($conn->query($sql)) {
        $conn->close();
        echo json_encode(['success' => true, 'ref' => $ref, 'message' => 'Enrolment saved']);
    } else {
        $conn->close();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to save enrolment: ' . $conn->error]);
    }
}

// ═══════════════════════════════════
// GET ALL ENROLMENTS (admin)
// ═══════════════════════════════════
function getEnrolments() {
    $conn   = getDB();
    $filter = $_GET['status'] ?? 'all';
    $search = $conn->real_escape_string($_GET['search'] ?? '');

    $where = [];
    if ($filter !== 'all') $where[] = "status = '$filter'";
    if ($search) $where[] = "(student_name LIKE '%$search%' OR student_email LIKE '%$search%' OR course LIKE '%$search%' OR ref LIKE '%$search%')";
    $whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $result = $conn->query("SELECT * FROM `enrolments` $whereSQL ORDER BY created_at DESC");
    $enrolments = [];
    while ($row = $result->fetch_assoc()) $enrolments[] = $row;

    // Stats
    $total   = $conn->query("SELECT COUNT(*) as c FROM enrolments")->fetch_assoc()['c'];
    $unpaid  = $conn->query("SELECT COUNT(*) as c FROM enrolments WHERE payment_status='unpaid'")->fetch_assoc()['c'];
    $paid    = $conn->query("SELECT COUNT(*) as c FROM enrolments WHERE payment_status='paid'")->fetch_assoc()['c'];
    $revenue = floatval($conn->query("SELECT SUM(fee) as s FROM enrolments WHERE payment_status='paid'")->fetch_assoc()['s'] ?? 0);

    $conn->close();
    echo json_encode([
        'success' => true,
        'enrolments' => $enrolments,
        'stats' => ['total'=>$total,'unpaid'=>$unpaid,'paid'=>$paid,'revenue'=>$revenue]
    ]);
}

// ═══════════════════════════════════
// UPDATE ENROLMENT STATUS (admin)
// ═══════════════════════════════════
function updateEnrolment($data) {
    $conn   = getDB();
    $id     = intval($data['id'] ?? 0);
    $status = $conn->real_escape_string($data['status'] ?? 'enquiry');
    $pstatus= $conn->real_escape_string($data['payment_status'] ?? 'unpaid');
    $pmethod= $conn->real_escape_string($data['payment_method'] ?? '');
    $notes  = $conn->real_escape_string($data['notes'] ?? '');

    $conn->query("UPDATE `enrolments` SET `status`='$status', `payment_status`='$pstatus', `payment_method`='$pmethod', `notes`='$notes' WHERE `id`=$id");
    $conn->close();
    echo json_encode(['success' => true]);
}

// ═══════════════════════════════════
// GET ALL ORDERS (admin)
// ═══════════════════════════════════
function getOrders() {
    $conn   = getDB();
    $filter = $_GET['status'] ?? 'all';
    $search = $conn->real_escape_string($_GET['search'] ?? '');

    $where = [];
    if ($filter !== 'all') $where[] = "status = '$filter'";
    if ($search) $where[] = "(customer_name LIKE '%$search%' OR customer_email LIKE '%$search%' OR order_ref LIKE '%$search%')";
    $whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $result = $conn->query("SELECT * FROM `orders` $whereSQL ORDER BY created_at DESC");
    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $row['items'] = json_decode($row['items'], true);
        $orders[] = $row;
    }

    // Also get contacts
    $cResult  = $conn->query("SELECT * FROM `contacts` ORDER BY created_at DESC LIMIT 50");
    $contacts = [];
    while ($row = $cResult->fetch_assoc()) $contacts[] = $row;

    $conn->close();
    echo json_encode(['success' => true, 'orders' => $orders, 'contacts' => $contacts]);
}

// ═══════════════════════════════════
// UPDATE ORDER STATUS (admin)
// ═══════════════════════════════════
function updateStatus($data) {
    $conn   = getDB();
    $id     = intval($data['id'] ?? 0);
    $status = $conn->real_escape_string($data['status'] ?? 'pending');
    $payStatus = $conn->real_escape_string($data['payment_status'] ?? 'unpaid');
    $notes  = $conn->real_escape_string($data['notes'] ?? '');

    $conn->query("UPDATE `orders` SET `status`='$status', `payment_status`='$payStatus', `notes`='$notes' WHERE `id`=$id");
    $conn->close();
    echo json_encode(['success' => true]);
}

// ═══════════════════════════════════
// GET DASHBOARD STATS
// ═══════════════════════════════════
function getStats() {
    $conn = getDB();
    $stats = [];

    $r = $conn->query("SELECT COUNT(*) as c FROM orders"); $stats['total_orders'] = $r->fetch_assoc()['c'];
    $r = $conn->query("SELECT COUNT(*) as c FROM orders WHERE status='pending'"); $stats['pending'] = $r->fetch_assoc()['c'];
    $r = $conn->query("SELECT COUNT(*) as c FROM orders WHERE status='completed'"); $stats['completed'] = $r->fetch_assoc()['c'];
    $r = $conn->query("SELECT SUM(total_amount) as s FROM orders WHERE payment_status='paid'"); $stats['total_revenue'] = floatval($r->fetch_assoc()['s'] ?? 0);
    $r = $conn->query("SELECT COUNT(*) as c FROM contacts WHERE status='new'"); $stats['new_messages'] = $r->fetch_assoc()['c'];
    $r = $conn->query("SELECT COUNT(*) as c FROM orders WHERE DATE(created_at)=CURDATE()"); $stats['today_orders'] = $r->fetch_assoc()['c'];
    // Bookings stats
    $r = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE status='new'"); $stats['new_bookings'] = $r ? $r->fetch_assoc()['c'] : 0;
    // Academy stats
    $r = $conn->query("SELECT COUNT(*) as c FROM enrolments"); $stats['total_enrolments'] = $r ? $r->fetch_assoc()['c'] : 0;
    $r = $conn->query("SELECT COUNT(*) as c FROM enrolments WHERE payment_status='unpaid'"); $stats['unpaid_enrolments'] = $r ? $r->fetch_assoc()['c'] : 0;
    $r = $conn->query("SELECT SUM(fee) as s FROM enrolments WHERE payment_status='paid'"); $stats['academy_revenue'] = floatval($r ? $r->fetch_assoc()['s'] : 0);

    $conn->close();
    echo json_encode(['success' => true, 'stats' => $stats]);
}

// ═══════════════════════════════════
// BANK SETTINGS
// ═══════════════════════════════════
function getBank() {
    $conn = getDB();
    $result = $conn->query("SELECT * FROM `settings`");
    $settings = [];
    while ($row = $result->fetch_assoc()) $settings[$row['key_name']] = $row['key_value'];
    $conn->close();
    // Never expose secret keys to non-admin
    unset($settings['paystack_secret']);
    echo json_encode(['success' => true, 'settings' => $settings]);
}

function updateBank($data) {
    $conn = getDB();
    $fields = ['bank_name','account_name','account_number','bank_name_2','account_name_2','account_number_2','paystack_public','paystack_secret','flutterwave_key'];
    foreach ($fields as $field) {
        if (isset($data[$field])) {
            $k = $conn->real_escape_string($field);
            $v = $conn->real_escape_string($data[$field]);
            $conn->query("INSERT INTO `settings`(`key_name`,`key_value`) VALUES('$k','$v') ON DUPLICATE KEY UPDATE `key_value`='$v'");
        }
    }
    $conn->close();
    echo json_encode(['success' => true, 'message' => 'Settings saved']);
}

// ═══════════════════════════════════
// ADMIN AUTH
// ═══════════════════════════════════
function adminLogin($data) {
    $user = trim($data['username'] ?? '');
    $pass = trim($data['password'] ?? '');
    if ($user === ADMIN_USER && $pass === ADMIN_PASS) {
        $_SESSION['wm_admin'] = true;
        $_SESSION['wm_token'] = hash('sha256', ADMIN_SECRET . session_id());
        echo json_encode(['success' => true, 'token' => $_SESSION['wm_token'], 'message' => 'Logged in']);
    } else {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid username or password']);
    }
}

function adminLogout() {
    session_destroy();
    echo json_encode(['success' => true]);
}

function requireAdmin() {
    // Accept session OR Bearer token
    $headers = getallheaders();
    $token   = str_replace('Bearer ', '', $headers['Authorization'] ?? '');
    $valid   = (!empty($_SESSION['wm_admin'])) ||
               (!empty($token) && $token === ($_SESSION['wm_token'] ?? ''));
    if (!$valid) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorised. Please login.']);
        exit();
    }
}

// ═══════════════════════════════════
// PRODUCTS MANAGEMENT
// ═══════════════════════════════════
function getProducts() {
    $conn = getDB();
    $result = $conn->query("SELECT * FROM `products` ORDER BY `category`, `name`");
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    $conn->close();
    echo json_encode(['success' => true, 'products' => $products]);
}

function saveProduct($data) {
    $conn = getDB();
    $id = $conn->real_escape_string($data['id']);
    $category = $conn->real_escape_string($data['category']);
    $icon = $conn->real_escape_string($data['icon'] ?? '');
    $image = $conn->real_escape_string($data['image'] ?? '');
    $badge = $conn->real_escape_string($data['badge'] ?? '');
    $name = $conn->real_escape_string($data['name']);
    $spec = $conn->real_escape_string($data['spec'] ?? '');
    $price = floatval($data['price']);
    $extra = intval($data['extra'] ?? 0);

    $sql = "INSERT INTO `products` (`id`,`category`,`icon`,`image`,`badge`,`name`,`spec`,`price`,`extra`)
            VALUES ('$id','$category','$icon','$image','$badge','$name','$spec',$price,$extra)
            ON DUPLICATE KEY UPDATE
            `category`='$category', `icon`='$icon', `image`='$image', `badge`='$badge',
            `name`='$name', `spec`='$spec', `price`=$price, `extra`=$extra";

    if ($conn->query($sql)) {
        $conn->close();
        echo json_encode(['success' => true, 'message' => 'Product saved']);
    } else {
        $conn->close();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to save product: ' . $conn->error]);
    }
}

function updateProduct($data) {
    saveProduct($data); // Same logic
}

function deleteProduct($data) {
    $conn = getDB();
    $id = $conn->real_escape_string($data['id']);
    if ($conn->query("DELETE FROM `products` WHERE `id`='$id'")) {
        $conn->close();
        echo json_encode(['success' => true, 'message' => 'Product deleted']);
    } else {
        $conn->close();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to delete product: ' . $conn->error]);
    }
}

function uploadImage() {
    if (!isset($_FILES['image'])) {
        http_response_code(400);
        echo json_encode(['error' => 'No image file provided']);
        return;
    }

    $file = $_FILES['image'];
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid file type. Allowed: ' . implode(', ', $allowed)]);
        return;
    }

    if ($file['size'] > 5 * 1024 * 1024) { // 5MB limit
        http_response_code(400);
        echo json_encode(['error' => 'File too large. Max 5MB']);
        return;
    }

    $uploadDir = __DIR__ . '/images/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = uniqid() . '.' . $ext;
    $path = $uploadDir . $filename;

    if (move_uploaded_file($file['tmp_name'], $path)) {
        echo json_encode(['success' => true, 'path' => 'images/' . $filename]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to upload image']);
    }
}
?>
