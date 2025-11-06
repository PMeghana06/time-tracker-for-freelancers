<?php
session_start();
if (!isset($_SESSION['userid'])) {
    header('Content-Type: application/json');
    echo json_encode(['status'=>'noauth']);
    exit;
}
include "db.php";

$user_id = (int)$_SESSION['userid'];

$stmt = $conn->prepare("DELETE FROM tasks WHERE user_id = ?");
$stmt->bind_param('i', $user_id);
$ok = $stmt->execute();
$stmt->close();
$conn->close();

header('Content-Type: application/json');
echo json_encode(['status' => $ok ? 'ok' : 'error']);
?>
