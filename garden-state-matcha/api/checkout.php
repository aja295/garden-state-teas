<?php
header('Content-Type: application/json'); //JSON data not html
require_once '../db.php'; //load database php  content

// setup and reading of orders
$input = json_decode(file_get_contents('php://input'), true); #reads in shopping cart data and coverts to array

if (!$input || empty($input['customer_name']) || empty($input['customer_email']) || empty($input['items'])) // checking empty fields
{
    http_response_code(400); // bad request error if any fields empty
    echo json_encode(['status' => 'error', 'message' => 'Missing required order fields.']);
    exit;
}

// trimming empty characters from fields 
$customerName = trim($input['customer_name']);
$customerEmail = trim($input['customer_email']);

// list of items in one variable
$items = $input['items'];

// sales tax in NJ
$NJ_TAX_RATE = 0.06625;

//stock verification
try {
    $pdo->beginTransaction();

    $subtotal = 0; // empty cart starts at $0
    $verifiedItems = []; // verified items added change subtotal

    $checkStmt = $pdo->prepare("SELECT id, name, price, stock_quantity FROM products WHERE id = ? FOR UPDATE"); // SQL query for real time product data
    $updateStockStmt = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?"); // SQL query to deduct purchased items from stock

    foreach ($items as $item) { // loop through cart items
        $id = intval($item['id']); 
        $qty = intval($item['quantity']); 
        
		if ($qty <= 0) continue; // skip sold out items 
        $checkStmt->execute([$id]); // look up prod id in SQL
        $product = $checkStmt->fetch();

        if (!$product) {
            throw new Exception("Product ID $id no longer exists."); // stops order of deleted product
        }
        if ($product['stock_quantity'] < $qty) {
            throw new Exception("Insufficient stock for " . $product['name'] . " (Only " . $product['stock_quantity'] . " left)."); 
        } // stops order if not enough stock

        $lineTotal = floatval($product['price']) * $qty; # offical item db price multiplied by quanity
        $subtotal += $lineTotal; #caluclate subtotal of cart

        $verifiedItems[] = [ // recipt list
            'id' => $product['id'],
            'name' => $product['name'],
            'price' => floatval($product['price']),
            'quantity' => $qty
        ];

        $updateStockStmt->execute([$qty, $id]); // subtracts purchased quanity from product table in db
    } 
	
    if (empty($verifiedItems)) {
        throw new Exception("Cart contains no valid items."); // safety check only valid items
    }

	// saving order
    $tax = round($subtotal * $NJ_TAX_RATE, 2); // sales tax rounded 2 decimal places
    $total = round($subtotal + $tax, 2); // add subtotal and tax
	
	// record order in db
    $insertOrder = $pdo->prepare("
		INSERT INTO orders (customer_name, customer_email, subtotal, tax, total_amount, order_items_json)VALUES (?, ?, ?, ?, ?, ?) RETURNING id");
    
	$insertOrder->execute([
        $customerName,
        $customerEmail,
        round($subtotal, 2),
        $tax,
        $total,
        json_encode($verifiedItems)
    ]); // order info recorded in db

    $orderId = $insertOrder->fetchColumn(); // generate order id number
    $pdo->commit(); // save changes in db

    echo json_encode([ // order confirmation / info sent to index.html
        'status' => 'success',
        'order_id' => $orderId,
        'subtotal' => number_format($subtotal, 2),
        'tax' => number_format($tax, 2),
        'total' => number_format($total, 2),
        'items' => $verifiedItems
    ]);
	} 
// error management 
catch (Exception $e) { //  catch errors in try block
    if ($pdo->inTransaction()) {
        $pdo->rollBack(); // undo any changes in db
    }
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]); // reason for error message 
	}
?>
