<?php
session_start();
$user_id = $_SESSION['user_id'] ?? $_SESSION['userid'] ?? null;
if (!$user_id) { http_response_code(401); echo json_encode(['status'=>'noauth']); exit; }
require 'db.php';

// filters from POST
$from = isset($_POST['from']) && $_POST['from'] !== '' ? $_POST['from'] . ' 00:00:00' : null;
$to = isset($_POST['to']) && $_POST['to'] !== '' ? $_POST['to'] . ' 23:59:59' : null;
$project = isset($_POST['project']) && $_POST['project'] !== '' ? $_POST['project'] : null;

// Build query similar to CSV
$query = "SELECT start_time, end_time, project, task_name, total_seconds, hourly_rate FROM tasks WHERE user_id = ?";
$types = "i";
$params = [$user_id];

if ($from && $to) {
    $query .= " AND start_time >= ? AND end_time <= ?";
    $types .= "ss"; $params[] = $from; $params[] = $to;
} elseif ($from) {
    $query .= " AND start_time >= ?"; $types .= "s"; $params[] = $from;
} elseif ($to) {
    $query .= " AND end_time <= ?"; $types .= "s"; $params[] = $to;
}
if ($project) { $query .= " AND project = ?"; $types .= "s"; $params[] = $project; }

$query .= " ORDER BY start_time ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
$totalHours = 0; $totalAmount = 0;
while ($r = $res->fetch_assoc()){
    $hrs = ($r['total_seconds'] ?? 0) / 3600;
    $amt = $hrs * (float)$r['hourly_rate'];
    $rows[] = [
        'date' => substr($r['start_time'],0,10),
        'project' => $r['project'],
        'task' => $r['task_name'],
        'hours' => number_format($hrs,2),
        'rate' => number_format((float)$r['hourly_rate'],2),
        'amount' => number_format($amt,2)
    ];
    $totalHours += $hrs;
    $totalAmount += $amt;
}
$stmt->close();

// Insert invoice record (simple invoice number)
$invoice_number = 'INV-' . time() . '-' . rand(100,999);
$stmt2 = $conn->prepare("INSERT INTO invoices (user_id, total_amount, created_at) VALUES (?, ?, NOW())");
$stmt2->bind_param('id', $user_id, $totalAmount);
$stmt2->execute();
$invoice_id = $stmt2->insert_id;
$stmt2->close();

// Build HTML
$rows_html = '';
foreach ($rows as $r) {
    $rows_html .= "<tr>
      <td style='padding:6px;border:1px solid #ddd'>{$r['date']}</td>
      <td style='padding:6px;border:1px solid #ddd'>{htmlspecialchars($r['project'])}</td>
      <td style='padding:6px;border:1px solid #ddd'>{htmlspecialchars($r['task'])}</td>
      <td style='padding:6px;border:1px solid #ddd;text-align:right'>{$r['hours']}</td>
      <td style='padding:6px;border:1px solid #ddd;text-align:right'>{$r['rate']}</td>
      <td style='padding:6px;border:1px solid #ddd;text-align:right'>{$r['amount']}</td>
    </tr>";
}

$html = "<html><head><meta charset='utf-8'><style>
body{font-family: DejaVu Sans, Arial, sans-serif; font-size:12px;}
.header{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;}
table{width:100%;border-collapse:collapse;margin-top:8px;}
th,td{border:1px solid #ddd;padding:6px}
th{background:#f3f3f3}
</style></head><body>
<div class='header'>
  <div><h2>Time Tracker Pro — Invoice</h2><div>Invoice #: {$invoice_number}</div></div>
  <div><strong>Generated:</strong> " . date('Y-m-d H:i') . "</div>
</div>
<div><strong>For:</strong> " . htmlspecialchars($fullname ?? 'User') . "</div>
<div style='margin-top:8px'>
  <table>
    <thead><tr><th>Date</th><th>Project</th><th>Task</th><th style='text-align:right'>Hours</th><th style='text-align:right'>Rate</th><th style='text-align:right'>Amount</th></tr></thead>
    <tbody>
      {$rows_html}
      <tr><td colspan='3' style='text-align:right;padding:8px;border:1px solid #ddd'><strong>Total</strong></td>
      <td style='text-align:right;border:1px solid #ddd'><strong>" . number_format($totalHours,2) . "</strong></td>
      <td></td>
      <td style='text-align:right;border:1px solid #ddd'><strong>" . number_format($totalAmount,2) . "</strong></td>
      </tr>
    </tbody>
  </table>
</div>
</body></html>";

// generate PDF using Dompdf if present
$vendor = __DIR__ . '/vendor/autoload.php';
if (file_exists($vendor)) {
    require $vendor;
    try {
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4','portrait');
        $dompdf->render();
        $pdfOutput = $dompdf->output();
        if (!is_dir(__DIR__ . '/invoices')) mkdir(__DIR__ . '/invoices', 0755, true);
        $file = "invoices/invoice_{$invoice_id}.pdf";
        file_put_contents(__DIR__ . '/' . $file, $pdfOutput);
        echo json_encode(['status'=>'ok','file'=>$file,'invoice_id'=>$invoice_id]);
        $conn->close();
        exit;
    } catch (Exception $e) {
        echo json_encode(['status'=>'error','msg'=>'PDF generation error: '.$e->getMessage()]);
        exit;
    }
} else {
    echo json_encode(['status'=>'error','msg'=>'Dompdf not installed. Install with composer: composer require dompdf/dompdf']);
    exit;
}
