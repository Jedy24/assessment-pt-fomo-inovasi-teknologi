<?php
header('content-type: application/json');
require_once 'database.php';

// Helper function untuk format JSON response
function sendResponse($status, $message, $data = null){
    http_response_code($status);
    $response = [
        'status' => $status,
        'message' => $message
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    echo json_encode($response);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$url = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = basename($url) === 'order' ? '/api/order' : $url;

// Search string dengan pola tertentu (e.g., /api/products atau /api/products/{id})
preg_match('/\/api\/products(?:\/(\d+))?$/', $path, $matches);
$productIdParam = $matches[1] ?? null;
$isProductRoute = !empty($matches);

if($method === 'POST' && strpos($path, '/api/order') !== false){
    $input = json_decode(file_get_contents('php://input'), true);
    $productId = $input['product_id'] ?? null;
    $quantity = $input['quantity'] ?? null;

    if(!$productId || !$quantity || !is_int($quantity) || $quantity <= 0){
        sendResponse(400, 'Invalid product id or quantity.');
    }

    try{
        $transaction->beginTransaction();

        // Kurangi stok jika stok saat ini >= quantity yang diminta
        $simulation = $transaction->prepare("UPDATE products SET inventory = inventory - :quantity WHERE id = :id AND inventory >= :quantity");
        $simulation->execute([':quantity' => $quantity, ':id' => $productId]);

        if($simulation->rowCount() > 0){
            // Insert data ke dalam tabel orders
            $simulationOrder = $transaction->prepare("INSERT INTO orders (product_id, quantity, status) VALUES (:id, :qty, 'SUCCESS')");
            $simulationOrder->execute([':id' => $productId, ':qty' => $quantity]);
            $orderId = $transaction->lastInsertId();

            $transaction->commit();
            sendResponse(201, 'Order created successfully.', ['order_id' => $orderId]);
        }else{
            // Jika gagal, throw message error dan lakukan rollback stok
            $transaction->rollBack();
            sendResponse(409, 'Flash sale ended. Insufficient inventory.');
        }
    }catch (Exception $e){
        // Fallback jika error tidak terduga terjadi, lakukan rollback dan return response code 500
        $transaction->rollBack();
        sendResponse(500, 'Internal Server Error.');
    }
}elseif($isProductRoute){
    // Get data product by ID
    if($method === 'GET'){
        if($productIdParam){
            $simulation = $transaction->prepare("SELECT * FROM products WHERE id = ?");
            $simulation->execute([$productIdParam]);
            $product = $simulation->fetch(PDO::FETCH_ASSOC);
            
            if($product){
                sendResponse(200, 'Product retrieved successfully.', $product);
            }else{
                sendResponse(404, 'Product not found.');
            }
        }else{
            $simulation = $transaction->query("SELECT * FROM products");
            $products = $simulation->fetchAll(PDO::FETCH_ASSOC);
            sendResponse(200, 'Products retrieved successfully.', $products);
        }
    }

    // Create new product, insert data ke tabel products
    if($method === 'POST'){
        $input = json_decode(file_get_contents('php://input'), true);
        if(!is_array($input)){
            sendResponse(400, 'Invalid JSON payload.');
        }
        $inventory = $input['inventory'] ?? null;

        if($inventory === null || !is_int($inventory) || $inventory < 0){
            sendResponse(
                400,
                'Inventory must be a non-negative integer.'
            );
        }
        try{
            $simulation = $transaction->prepare(
                "INSERT INTO products (inventory) VALUES (?)"
            );
            $simulation->execute([$inventory]);
            sendResponse(201, 'Product created successfully.', [
                'id' => $transaction->lastInsertId(),
                'inventory' => $inventory
            ]);
        }catch(Exception $e) {
            sendResponse(
                500,
                'Failed to create product.'
            );
        }
    }

    // Update product inventory, update data di tabel products berdasarkan ID
    if($method === 'PUT' && $productIdParam){
        $input = json_decode(file_get_contents('php://input'), true);
        $inventory = $input['inventory'] ?? null;

        if($inventory !== null){
            $simulation = $transaction->prepare("UPDATE products SET inventory = ? WHERE id = ?");
            $simulation->execute([$inventory, $productIdParam]);
            sendResponse(200, 'Product inventory updated successfully.', [
                'id' => $productIdParam,
                'inventory' => $inventory
            ]);
        }else {
            sendResponse(400, 'Inventory value is required.');
        }
    }

    // Delete product, hapus data di tabel products berdasarkan ID
    if($method === 'DELETE' && $productIdParam){
        $simulation = $transaction->prepare(
            "DELETE FROM products WHERE id = ?"
        );
        $simulation->execute([$productIdParam]);
        if($simulation->rowCount() > 0){
            sendResponse(200, 'Product deleted successfully.', [
                'id' => $productIdParam
            ]);
        }else{
            sendResponse(404, 'Product not found, might have already been deleted or does not exist.');
        }
    }
}

sendResponse(404, 'Endpoint not found.');