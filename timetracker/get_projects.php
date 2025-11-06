<?php
session_start();
$user_id = $_SESSION['user_id'] ?? $_SESSION['userid'] ?? null;
if (!$user_id) { http_response_code(401); echo json_encode([]); exit; }
require 'db.php';

$stmt = $conn->prepare("SELECT DISTINCT project FROM tasks WHERE user_id = ? AND project IS NOT NULL AND project <> ''");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$res = $stmt->get_result();
$projects = [];
while ($row = $res->fetch_assoc()) {
    $projects[] = $row['project'];
}
header('Content-Type: application/json');
echo json_encode($projects);
$stmt->close();
$conn->close();
