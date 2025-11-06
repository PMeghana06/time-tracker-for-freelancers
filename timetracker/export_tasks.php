<?php
session_start();
if(!isset($_SESSION['userid'])) { header('Location: pro-signin.html'); exit; }
include "db.php";

$user_id = (int)$_SESSION['userid'];

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="tasks_export.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['id','project','task_name','start_time','end_time','total_seconds','hourly_rate']);

$stmt = $conn->prepare("SELECT id, project, task_name, start_time, end_time, total_seconds, hourly_rate FROM tasks WHERE user_id = ? ORDER BY id DESC");
$stmt->bind_param('i',$user_id);
$stmt->execute();
$res = $stmt->get_result();
while($row = $res->fetch_assoc()){
    fputcsv($out, [$row['id'],$row['project'],$row['task_name'],$row['start_time'],$row['end_time'],$row['total_seconds'],$row['hourly_rate']]);
}
fclose($out);
$stmt->close();
$conn->close();
exit;
?>
