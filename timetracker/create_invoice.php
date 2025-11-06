<?php
session_start();
if(!isset($_SESSION['userid'])) { echo json_encode(['status'=>'noauth']); exit; }
include "db.php";

$user_id = (int)$_SESSION['userid'];
$client_name = isset($_POST['client_name']) ? $conn->real_escape_string($_POST['client_name']) : '';
$items_json = isset($_POST['items']) ? $_POST['items'] : '[]';
$items = json_decode($items_json, true);
if(!$items || !is_array($items)){ echo json_encode(['status'=>'error','msg'=>'Invalid items']); exit; }

$total = 0;
foreach($items as $it){
  $qty = (float)($it['qty'] ?? 0);
  $rate = (float)($it['rate'] ?? 0);
  $total += $qty*$rate;
}

$stmt = $conn->prepare("INSERT INTO invoices (user_id, total_amount, created_at) VALUES (?, ?, NOW())");
$stmt->bind_param('id', $user_id, $total);
if($stmt->execute()){
  $invoice_id = $stmt->insert_id;
  $stmt->close();
  echo json_encode(['status'=>'ok','invoice_id'=>$invoice_id,'total'=>$total]);
} else {
  echo json_encode(['status'=>'error','msg'=>'DB error']);
}
$conn->close();
?>
