<?php
session_start();
if (!isset($_SESSION['userid'])) { echo "noauth"; exit; }

include "db.php";
$user_id = $_SESSION['userid'];

$result = mysqli_query($conn, "SELECT * FROM tasks WHERE user_id='$user_id' ORDER BY id DESC");

$tasks = [];
while($row = mysqli_fetch_assoc($result)) {
    $tasks[] = $row;
}
echo json_encode($tasks);
?>
