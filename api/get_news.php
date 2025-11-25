<?php
// ========================================
// GET_NEWS.PHP
// ========================================

require_once __DIR__ . '/config.php';

$conn = getConnection();

$sql = "SELECT 
            id, 
            title, 
            content, 
            DATE_FORMAT(date, '%Y-%m-%d') as date,
            icon
        FROM news 
        ORDER BY date DESC 
        LIMIT 10";

$result = $conn->query($sql);

$news = [];

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $news[] = $row;
    }
}

$conn->close();

echo json_encode($news);
?>