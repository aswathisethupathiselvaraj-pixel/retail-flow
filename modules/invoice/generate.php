<?php
header("Content-Type: application/json");

require __DIR__ . '/../../config/db.php';
require __DIR__ . '/../../middleware/auth.php';
require __DIR__ . '/../../vendor/autoload.php';

use Dompdf\Dompdf;

$user = authenticate();

// ================= INPUT =================
$sale_id = $_GET['sale_id'] ?? '';

if(!$sale_id || !is_numeric($sale_id)){
    echo json_encode([
        "status"=>"error",
        "message"=>"Valid sale_id required"
    ]);
    exit;
}

// ================= FETCH SALE =================
$query = "
SELECT 
    s.id,
    s.total,
    s.paid,
    s.balance,
    s.status,
    s.created_at,
    c.name AS customer_name
FROM sales s
LEFT JOIN customers c ON s.customer_id = c.id
WHERE s.id = $sale_id
";

$res = mysqli_query($conn, $query);
$sale = mysqli_fetch_assoc($res);

if(!$sale){
    echo json_encode([
        "status"=>"error",
        "message"=>"Sale not found"
    ]);
    exit;
}

// ================= FETCH ITEMS =================
$itemQuery = "
SELECT 
    p.name AS product_name,
    si.quantity,
    si.price,
    si.gst_percent,
    si.gst_amount,
    si.total
FROM sales_items si
LEFT JOIN product p ON si.product_id = p.id
WHERE si.sale_id = $sale_id
";

$itemRes = mysqli_query($conn, $itemQuery);

$rows = "";
$gst_total = 0;

while($item = mysqli_fetch_assoc($itemRes)){
    $gst_total += (float)$item['gst_amount'];

    $rows .= "
    <tr>
        <td>{$item['product_name']}</td>
        <td>{$item['quantity']}</td>
        <td>{$item['price']}</td>
        <td>{$item['gst_percent']}%</td>
        <td>{$item['gst_amount']}</td>
        <td>{$item['total']}</td>
    </tr>
    ";
}

// ================= HTML =================
$html = "
<h2 style='text-align:center;'>INVOICE</h2>

<p><strong>Invoice ID:</strong> {$sale['id']}</p>
<p><strong>Customer:</strong> {$sale['customer_name']}</p>
<p><strong>Date:</strong> {$sale['created_at']}</p>

<table border='1' width='100%' cellspacing='0' cellpadding='5'>
    <tr>
        <th>Product</th>
        <th>Qty</th>
        <th>Price</th>
        <th>GST %</th>
        <th>GST Amt</th>
        <th>Total</th>
    </tr>
    $rows
</table>

<br>

<p><strong>GST Total:</strong> $gst_total</p>
<p><strong>Grand Total:</strong> {$sale['total']}</p>
<p><strong>Paid:</strong> {$sale['paid']}</p>
<p><strong>Balance:</strong> {$sale['balance']}</p>
";

// ================= PDF =================
$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// ================= SAVE =================
$file_name = "invoice_".$sale_id."_".time().".pdf";
$file_path = __DIR__ . '/../../uploads/'.$file_name;

file_put_contents($file_path, $dompdf->output());

// ================= RESPONSE =================
echo json_encode([
    "status"=>"success",
    "pdf_url"=>"http://localhost:8080/retailflow-engine/uploads/".$file_name
]);