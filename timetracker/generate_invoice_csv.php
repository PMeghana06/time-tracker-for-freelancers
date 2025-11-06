<?php
session_start();
$user_id = $_SESSION['user_id'] ?? $_SESSION['userid'] ?? null;
if (!$user_id) { header('Location: pro-signin.html'); exit; }
require 'db.php';

$from = isset($_GET['from']) && $_GET['from'] !== '' ? $_GET['from'] . ' 00:00:00' : null;
$to = isset($_GET['to']) && $_GET['to'] !== '' ? $_GET['to'] . ' 23:59:59' : null;
$project = isset($_GET['project']) && $_GET['project'] !== '' ? $_GET['project'] : null;

$query = "SELECT start_time, end_time, project, task_name, total_seconds, hourly_rate FROM tasks WHERE user_id = ?";
$types = "i";
$params = [$user_id];

if ($from && $to) {
    $query .= " AND start_time >= ? AND end_time <= ?";
    $types .= "ss";
    $params[] = $from;
    $params[] = $to;
} elseif ($from) {
    $query .= " AND start_time >= ?";
    $types .= "s";
    $params[] = $from;
} elseif ($to) {
    $query .= " AND end_time <= ?";
    $types .= "s";
    $params[] = $to;
}

if ($project) {
    $query .= " AND project = ?";
    $types .= "s";
    $params[] = $project;
}

$query .= " ORDER BY start_time ASC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=invoice_rows.csv');
$out = fopen('php://output', 'w');
fputcsv($out, ['Date','Project','Task','Hours','Rate','Amount']);

$totalHours = 0; $totalAmount = 0;
while ($row = $res->fetch_assoc()) {
    $hrs = ($row['total_seconds'] ?? 0) / 3600;
    $amt = $hrs * (float)$row['hourly_rate'];
    $date = substr($row['start_time'],0,10);
    fputcsv($out, [$date, $row['project'], $row['task_name'], number_format($hrs, 2), number_format($row['hourly_rate'], 2), number_format($amt, 2)]);
    $totalHours += $hrs;
    $totalAmount += $amt;
}
fputcsv($out, []);
fputcsv($out, ['Totals', '', '', number_format($totalHours,2), '', number_format($totalAmount,2)]);
fclose($out);
$stmt->close();
$conn->close();
exit;
