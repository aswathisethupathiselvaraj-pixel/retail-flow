<?php
require 'config/db.php';

$res = mysqli_query($conn, "SELECT * FROM stock");

while($row = mysqli_fetch_assoc($res)){

    $product_id = $row['product_id'];
    $quantity   = $row['quantity'];

    for($i=0; $i<$quantity; $i++){

        $barcode = uniqid('BC');

        mysqli_query($conn, "
        INSERT INTO stock_items (product_id, barcode)
        VALUES ($product_id, '$barcode')
        ");
    }
}

echo "Migration done";