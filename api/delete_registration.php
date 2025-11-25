<?php
require_once __DIR__ . '/config.php';

// Hanya terima method DELETE
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    sendResponse(false, 'Method tidak diizinkan. Gunakan DELETE');
}

// Ambil ID dari query parameter
$id = $_GET['id'] ?? null;

// Validasi ID
if (empty($id) || !is_numeric($id)) {
    sendResponse(false, 'ID tidak valid');
}

// Koneksi database
$conn = getConnection();

// Cek apakah data dengan ID tersebut ada
$checkStmt = $conn->prepare("SELECT id FROM registrations WHERE id = ?");
$checkStmt->bind_param("i", $id);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows === 0) {
    $checkStmt->close();
    $conn->close();
    sendResponse(false, 'Data tidak ditemukan');
}
$checkStmt->close();

// Hapus data dari database
$stmt = $conn->prepare("DELETE FROM registrations WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();
    sendResponse(true, 'Data berhasil dihapus');
} else {
    $error = $stmt->error;
    $stmt->close();
    $conn->close();
    sendResponse(false, 'Gagal menghapus data: ' . $error);
}
?>
```

---

## 🧪 **TEST SETELAH PERBAIKAN:**

### **1. Test API Register:**
```
http://localhost/campus-website/api/register.php