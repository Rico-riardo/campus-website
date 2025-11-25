<?php
// ========================================
// REGISTER.PHP (JSON SUPPORT)
// ========================================

require_once __DIR__ . '/config.php';

// Hanya terima method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Method tidak diizinkan. Gunakan POST');
}

// ---------------------------------------------------------
// PERBAIKAN: Baca Input JSON (karena JS mengirim JSON)
// ---------------------------------------------------------
$input = json_decode(file_get_contents('php://input'), true);

// Ambil data (Prioritaskan JSON, fallback ke POST biasa jika perlu)
$nama    = cleanInput($input['nama'] ?? $_POST['nama'] ?? '');
$email   = cleanInput($input['email'] ?? $_POST['email'] ?? '');
$telepon = cleanInput($input['telepon'] ?? $_POST['telepon'] ?? '');
$prodi   = cleanInput($input['prodi'] ?? $_POST['prodi'] ?? '');
$alamat  = cleanInput($input['alamat'] ?? $_POST['alamat'] ?? '');

// Validasi input dasar
if (empty($nama) || empty($email) || empty($telepon) || empty($prodi) || empty($alamat)) {
    sendResponse(false, 'Semua kolom formulir harus diisi');
}

// Validasi format email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendResponse(false, 'Format email tidak valid');
}

// Koneksi database
$conn = getConnection();

// 1. Cek apakah email sudah terdaftar sebelumnya
$checkStmt = $conn->prepare("SELECT id FROM registrations WHERE email = ?");
$checkStmt->bind_param("s", $email);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows > 0) {
    $checkStmt->close();
    $conn->close();
    sendResponse(false, 'Email ini sudah terdaftar sebagai mahasiswa.');
}
$checkStmt->close();

// 2. (Opsional) Cek apakah email sudah diverifikasi OTP?
// Ini untuk keamanan ganda agar orang tidak bisa 'bypass' OTP dengan menembak API ini langsung via Postman
/* $otpCheck = $conn->prepare("SELECT id FROM otp_codes WHERE email = ? AND verified = 1");
$otpCheck->bind_param("s", $email);
$otpCheck->execute();
if ($otpCheck->get_result()->num_rows === 0) {
    sendResponse(false, 'Email belum diverifikasi OTP.');
}
$otpCheck->close();
*/

// 3. Insert data ke tabel registrations
$stmt = $conn->prepare("INSERT INTO registrations (nama, email, telepon, prodi, alamat, tanggal_daftar) VALUES (?, ?, ?, ?, ?, NOW())");
$stmt->bind_param("sssss", $nama, $email, $telepon, $prodi, $alamat);

if ($stmt->execute()) {
    $lastId = $conn->insert_id;
    
    // 4. BERSIH-BERSIH: Hapus data OTP karena sudah selesai dipakai
    $cleanOtp = $conn->prepare("DELETE FROM otp_codes WHERE email = ?");
    $cleanOtp->bind_param("s", $email);
    $cleanOtp->execute();
    $cleanOtp->close();

    $stmt->close();
    $conn->close();
    
    sendResponse(true, 'Pendaftaran berhasil disimpan', ['id' => $lastId]);
} else {
    $error = $stmt->error;
    $stmt->close();
    $conn->close();
    sendResponse(false, 'Gagal menyimpan ke database: ' . $error);
}
?>