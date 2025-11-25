<?php
// ========================================
// SEND_OTP.PHP (LIVE MODE - PHPMailer)
// ========================================

// Pastikan path config benar
require_once __DIR__ . '/config.php';

// Load Library PHPMailer secara Manual
// (Pastikan folder PHPMailer ada di folder utama project, satu tingkat di atas folder 'api')
require_once __DIR__ . '/../PHPMailer/Exception.php';
require_once __DIR__ . '/../PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Hanya terima method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Method tidak diizinkan. Gunakan POST');
}

// Ambil data JSON (karena fetch JS mengirim JSON, bukan Form Data biasa)
// Jika script.js Anda mengirim JSON:
$input = json_decode(file_get_contents('php://input'), true);
$email = cleanInput($input['email'] ?? $_POST['email'] ?? ''); 
$nama  = cleanInput($input['nama'] ?? $_POST['nama'] ?? '');

// Validasi
if (empty($email) || empty($nama)) {
    sendResponse(false, 'Email dan nama harus diisi');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendResponse(false, 'Format email tidak valid');
}

// Generate OTP 6 digit
$otp = sprintf("%06d", mt_rand(1, 999999));

// Set expired time (5 menit dari sekarang)
$expired_at = date('Y-m-d H:i:s', strtotime('+5 minutes'));

// Koneksi database
$conn = getConnection();

// Cek apakah email sudah punya OTP yang masih aktif
$checkStmt = $conn->prepare("SELECT id FROM otp_codes WHERE email = ?");
$checkStmt->bind_param("s", $email);
$checkStmt->execute();
$result = $checkStmt->get_result();

if ($result->num_rows > 0) {
    // Update OTP yang ada
    $updateStmt = $conn->prepare("UPDATE otp_codes SET otp = ?, expired_at = ? WHERE email = ?");
    $updateStmt->bind_param("sss", $otp, $expired_at, $email);
    $updateStmt->execute();
    $updateStmt->close();
} else {
    // Insert OTP baru
    $insertStmt = $conn->prepare("INSERT INTO otp_codes (email, otp, expired_at) VALUES (?, ?, ?)");
    $insertStmt->bind_param("sss", $email, $otp, $expired_at);
    $insertStmt->execute();
    $insertStmt->close();
}

$checkStmt->close();

// ========================================
// KIRIM EMAIL DENGAN PHPMAILER (SMTP GMAIL)
// ========================================

$mail = new PHPMailer(true);

try {
    // 1. Konfigurasi Server SMTP
    // $mail->SMTPDebug = SMTP::DEBUG_SERVER; // Aktifkan baris ini jika ingin lihat error log lengkap
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    
    // ----------------------------------------------------------------
    // ⚠️ ISI KREDENSIAL ANDA DI SINI ⚠️
    // ----------------------------------------------------------------
    $mail->Username   = 'ricoriardo28032003@gmail.com';      // Ganti dengan EMAIL GMAIL ASLI Anda
    $mail->Password   = 'szks dpam vpyw szvo';       // Ganti dengan APP PASSWORD 16 digit
    // ----------------------------------------------------------------
    
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    // 2. Pengirim dan Penerima
    $mail->setFrom($mail->Username, 'Universitas Digital Admin');
    $mail->addAddress($email, $nama);

    // 3. Konten Email (HTML)
    $mail->isHTML(true);
    $mail->Subject = 'Kode Verifikasi Pendaftaran - UDI';
    
    // Desain Email yang Rapi
    $mail->Body    = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; border-radius: 10px;'>
        <h2 style='color: #1e40af; text-align: center;'>Verifikasi Email</h2>
        <p>Halo <b>$nama</b>,</p>
        <p>Terima kasih telah mendaftar. Gunakan kode berikut untuk menyelesaikan pendaftaran Anda:</p>
        
        <div style='background-color: #f1f5f9; padding: 15px; text-align: center; border-radius: 8px; margin: 20px 0;'>
            <span style='font-size: 32px; font-weight: bold; letter-spacing: 5px; color: #2563eb;'>$otp</span>
        </div>
        
        <p style='color: #64748b; font-size: 14px; text-align: center;'>Kode ini berlaku selama 5 menit.</p>
        <hr style='border: none; border-top: 1px solid #e0e0e0; margin: 20px 0;'>
        <p style='font-size: 12px; color: #999; text-align: center;'>Jika Anda tidak merasa mendaftar, abaikan email ini.</p>
    </div>
    ";
    
    // Versi teks biasa untuk email client lama
    $mail->AltBody = "Halo $nama. Kode OTP Anda adalah: $otp. Berlaku 5 menit.";

    $mail->send();
    
    // Tutup koneksi DB
    $conn->close();
    
    // Kirim Response Sukses ke Javascript
    // Kita tidak mengirimkan kode OTP lagi di response demi keamanan
    sendResponse(true, 'Kode OTP telah dikirim ke email Anda.');

} catch (Exception $e) {
    $conn->close();
    // Kirim error jika gagal kirim email
    sendResponse(false, 'Gagal mengirim email. Pastikan koneksi internet lancar. Error: ' . $mail->ErrorInfo);
}
?>