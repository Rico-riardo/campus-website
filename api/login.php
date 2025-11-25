<?php
// ========================================
// LOGIN.PHP
// API untuk login admin
// ========================================

require_once __DIR__ . '/config.php';

// Hanya terima method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Method tidak diizinkan. Gunakan POST');
}

// Ambil data dari form
$username = cleanInput($_POST['username'] ?? '');
$password = cleanInput($_POST['password'] ?? '');

// Validasi input
if (empty($username) || empty($password)) {
    sendResponse(false, 'Username dan password harus diisi');
}

// ========================================
// DEMO ACCOUNTS (UNTUK UJI COBA)
// ========================================
// Dalam production, gunakan database dengan password terenkripsi
$validAccounts = [
    [
        'username' => 'admin',
        'password' => 'admin123', // Dalam production, gunakan password_hash()
        'role' => 'admin'
    ],
    [
        'username' => 'staff',
        'password' => 'staff123',
        'role' => 'staff'
    ]
];

// Cek kredensial
$loginSuccess = false;
$userRole = '';

foreach ($validAccounts as $account) {
    if ($username === $account['username'] && $password === $account['password']) {
        $loginSuccess = true;
        $userRole = $account['role'];
        break;
    }
}

// Response
if ($loginSuccess) {
    sendResponse(true, 'Login berhasil', [
        'username' => $username,
        'role' => $userRole
    ]);
} else {
    sendResponse(false, 'Username atau password salah');
}

// ========================================
// CATATAN UNTUK PRODUCTION:
// ========================================
// Untuk aplikasi real, gunakan code seperti ini:
/*
$conn = getConnection();

$stmt = $conn->prepare("SELECT id, username, password, role FROM admins WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    sendResponse(false, 'Username atau password salah');
}

$user = $result->fetch_assoc();
$stmt->close();
$conn->close();

// Verifikasi password (gunakan password_hash dan password_verify)
if (password_verify($password, $user['password'])) {
    // Start session
    session_start();
    $_SESSION['admin_id'] = $user['id'];
    $_SESSION['admin_username'] = $user['username'];
    $_SESSION['admin_role'] = $user['role'];
    
    sendResponse(true, 'Login berhasil', [
        'username' => $user['username'],
        'role' => $user['role']
    ]);
} else {
    sendResponse(false, 'Username atau password salah');
}
*/
?>