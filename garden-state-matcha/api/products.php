<?php
// catalog API
header('Content-Type: application/json'); // JSON output not HTML
require_once '../db.php'; //loading in db.php file 

try {
    $stmt = $pdo->query("SELECT id, name, description, category, price, stock_quantity, image_url FROM products ORDER BY id ASC"); // SQL command calling columns from the product db table in asceding order
    $products = $stmt->fetchAll(); // matching products rows in php array
    echo json_encode(['status' => 'success', 'data' => $products]); // converting php array into JSON, will load through index.html
	} 

catch (PDOException $e) { // if db query fails display error message 
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
	}
?>
