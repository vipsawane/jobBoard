<?php
try {
    $pdo = new PDO("mysql:host=localhost;dbname=jobBoard_db;charset=utf8", "root", "1234", [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $stmt = $pdo->query("DESCRIBE candidature");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    echo "ERR: " . $e->getMessage();
}
