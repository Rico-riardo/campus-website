<?php
require_once __DIR__ . '/config.php';

$conn = getConnection();

$sql = "SELECT 
            id, 
            nama, 
            email, 
            telepon, 
            prodi, 
            alamat, 
            DATE_FORMAT(tanggal_daftar, '%Y-%m-%d') as tanggal_daftar
        FROM registrations 
        ORDER BY tanggal_daftar DESC";

$result = $conn->query($sql);

$registrations = [];

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $registrations[] = $row;
    }
}

$conn->close();

echo json_encode($registrations);
?>