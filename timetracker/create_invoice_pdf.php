<?php
session_start();
if(!isset($_SESSION['userid'])) {
    http_response_code(401);
    echo json_encode(['status'=>'noauth']);
    exit;
}
require_once 'db.php';

$client_name = isset($_POST['client_name']) ? $_POST['client_name'] : '';
$items_json = isset($_POST['items']) ? $_POST['items'] : '[]';
$items = json_decode($items_json, true);
if(!$items || !is_array($items)){
    http_response_code(400);
    echo json_encode(['status'=>'error','msg'=>'Invalid items']);
    exit;
}

// compute total
$total = 0;
foreach($items as $it){
    $qty = (float)($it['qty'] ?? 0);
    $rate = (float)($it['rate'] ?? 0);
    $total += $qty * $rate;
}

// store invoice (optional: you should have create_invoice.php to insert into invoices table)
// We'll insert a record here as well:
$stmt = $conn->prepare("INSERT INTO invoices (user_id, total_amount, created_at) VALUES (?, ?, NOW())");
$stmt->bind_param('id', $_SESSION['userid'], $total);
$stmt->execute();
$invoice_id = $stmt->insert_id;
$stmt->close();

// ensure invoices folder exists
$invoiceDir = __DIR__ . '/invoices';
if(!is_dir($invoiceDir)) mkdir($invoiceDir, 0755, true);

// Build invoice HTML
$items_html = '';
foreach($items as $it){
    $desc = htmlspecialchars($it['description'] ?? '');
    $qty = (float)$it['qty'];
    $rate = (float)$it['rate'];
    $amt = number_format($qty * $rate, 2);
    $items_html .= "<tr>
        <td style='padding:6px;border:1px solid #ddd'>{$desc}</td>
        <td style='padding:6px;border:1px solid #ddd;text-align:right'>{$qty}</td>
        <td style='padding:6px;border:1px solid #ddd;text-align:right'>{$rate}</td>
        <td style='padding:6px;border:1px solid #ddd;text-align:right'>{$amt}</td>
    </tr>";
}
$html = "
<html><head><meta charset='utf-8'><style>
body{font-family: DejaVu Sans, Arial, sans-serif;}
h2{margin:0 0 8px}
table{border-collapse:collapse;width:100%}
th,td{border:1px solid #ddd;padding:8px}
th{background:#f3f3f3}
.header{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
</style></head><body>
<div class='header'>
  <div><h2>Invoice</h2><div>Invoice #: INV-{$invoice_id}</div></div>
  <div><strong>Client:</strong> " . htmlspecialchars($client_name) . "</div>
</div>
<table>
  <thead><tr><th>Description</th><th style='width:70px'>Qty</th><th style='width:120px'>Rate</th><th style='width:120px'>Amount</th></tr></thead>
  <tbody>
    $items_html
    <tr><td colspan='3' style='text-align:right;padding:8px;border:1px solid #ddd'><strong>Total</strong></td><td style='text-align:right;padding:8px;border:1px solid #ddd'><strong>" . number_format($total,2) . "</strong></td></tr>
  </tbody>
</table>
</body></html>
";

// Try to use Dompdf if available
$vendorAutoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($vendorAutoload)) {
    require $vendorAutoload;
    try {
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4','portrait');
        $dompdf->render();
        $pdfOutput = $dompdf->output();
        $filename = "invoices/invoice_{$invoice_id}.pdf";
        file_put_contents(__DIR__ . '/' . $filename, $pdfOutput);
        // return relative path for browser
        echo json_encode(['status'=>'ok','file'=>$filename,'invoice_id'=>$invoice_id]);
        exit;
    } catch(Exception $e) {
        echo json_encode(['status'=>'error','msg'=>'PDF generation failed: '.$e->getMessage()]);
        exit;
    }
} else {
    // dompdf not installed: return HTML download fallback
    echo json_encode(['status'=>'error','msg'=>'Dompdf not installed. Install via Composer: composer require dompdf/dompdf OR run inside Docker where composer is available.']);
    exit;
}
