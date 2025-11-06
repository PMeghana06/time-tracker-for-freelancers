<?php
session_start();
if (!isset($_SESSION['userid'])) { echo "noauth"; exit; }

include "db.php";

$user_id = $_SESSION['userid'];
$task_name = $_POST['task_name'];
$hourly_rate = $_POST['hourly_rate'];
$start_time = $_POST['start_time'];
$end_time = $_POST['end_time'];
$total_seconds = $_POST['total_seconds'];

$sql = "INSERT INTO tasks(user_id, task_name, hourly_rate, start_time, end_time, total_seconds)
        VALUES('$user_id', '$task_name', '$hourly_rate', '$start_time', '$end_time', '$total_seconds')";

if(mysqli_query($conn, $sql)) echo "success";
else echo "error";
?>
