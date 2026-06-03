<?php
require 'db.php';

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? 0;
$type = $data['type'] ?? '';

if ($type === 'like') {
    $pdo->prepare("UPDATE feedback SET likes = likes + 1 WHERE id = ?")->execute([$id]);
} elseif ($type === 'dislike') {
    $pdo->prepare("UPDATE feedback SET dislikes = dislikes + 1 WHERE id = ?")->execute([$id]);
}

$stmt = $pdo->prepare("SELECT likes, dislikes FROM feedback WHERE id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();

header('Content-Type: application/json');
echo json_encode($row);
?>