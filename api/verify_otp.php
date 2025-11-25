<?php
// ========================================
// VERIFY_OTP.PHP (VERSI DEBUGGING KUAT)
// ========================================

require_once __DIR__ . '/config.php';

// 1. Terima Input JSON
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Method tidak diizinkan. Gunakan POST');
}

$input = json_decode(file_get_contents('php://input'), true);
$email = cleanInput($input['email'] ?? $_POST['email'] ?? '');
$otp   = cleanInput($input['otp'] ?? $_POST['otp'] ?? '');

// 2. Validasi Dasar
if (empty($email) || empty($otp)) {
    sendResponse(false, 'Email dan OTP tidak boleh kosong.');
}

// 3. Cek Database
$conn = getConnection();

// Kita ambil dulu datanya TANPA mengecek waktu expired di SQL
// Agar kita tahu apakah kodenya BENAR tapi EXPIRED, atau memang SALAH.
$stmt = $conn->prepare("SELECT id, otp, expired_at, verified FROM otp_codes WHERE email = ? AND verified = 0");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    // Artinya email tidak ada di tabel OTP, atau sudah diverifikasi sebelumnya
    sendResponse(false, 'Data OTP tidak ditemukan. Silakan daftar ulang.');
}

$row = $result->fetch_assoc();
$stmt->close();

// 4. Logika Pengecekan Manual (Lebih Akurat)

// A. Cek Kesamaan Kode
// Pastikan tipe datanya sama-sama string agar '08123' tidak dianggap beda dengan '8123'
if ((string)$row['otp'] !== (string)$otp) {
    $conn->close();
    sendResponse(false, '❌ Kode OTP SALAH. Cek email terbaru Anda.');
}

// B. Cek Waktu Kadaluarsa (Menggunakan Waktu PHP)
$currentTime = time();
$expiredTime = strtotime($row['expired_at']);

if ($currentTime > $expiredTime) {
    $conn->close();
    sendResponse(false, '⏳ Kode OTP sudah KADALUARSA. Silakan klik Kirim Ulang.');
}

// 5. Jika Lolos Semua Cek -> Sukses!
$updateStmt = $conn->prepare("UPDATE otp_codes SET verified = 1 WHERE id = ?");
$updateStmt->bind_param("i", $row['id']);

if ($updateStmt->execute()) {
    $updateStmt->close();
    $conn->close();
    sendResponse(true, 'Verifikasi Berhasil!', [
        'email' => $email
    ]);
} else {
    $updateStmt->close();
    $conn->close();
    sendResponse(false, 'Terjadi kesalahan database saat update status.');
}
?>