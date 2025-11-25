<?php
// ========================================
// CONFIGURATION FILE
// File ini berisi konfigurasi database
// ========================================

// Enable error reporting (untuk development)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// CORS Headers - Izinkan akses dari frontend
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

// ========================================
// DATABASE CONFIGURATION
// ========================================
// GANTI nilai ini sesuai dengan konfigurasi MySQL Anda
define('DB_HOST', 'localhost');      // Host database (biasanya localhost)
define('DB_USER', 'root');           // Username MySQL (default: root)
define('DB_PASS', '');               // Password MySQL (default: kosong)
define('DB_NAME', 'campus_db');      // Nama database

// ========================================
// FUNGSI KONEKSI DATABASE
// ========================================
function getConnection() {
    // Membuat koneksi ke database
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Set charset ke utf8 untuk support bahasa Indonesia
    $conn->set_charset("utf8");
    
    // Cek koneksi
    if ($conn->connect_error) {
        // Jika gagal, kirim error JSON
        http_response_code(500);
        die(json_encode([
            'success' => false, 
            'message' => 'Koneksi database gagal: ' . $conn->connect_error
        ]));
    }
    
    return $conn;
}

// ========================================
// FUNGSI HELPER
// ========================================

// Fungsi untuk mengirim response JSON
function sendResponse($success, $message, $data = null) {
    $response = [
        'success' => $success,
        'message' => $message
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    echo json_encode($response);
    exit;
}

// Fungsi untuk validasi input
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}
?>