<?php
// Tembak url localhost
$orderUrl = 'http://localhost:8000/online-store/api/order';

// Format input pada terminal: total request(int) quantity(int) product_id(int)
$totalRequests = isset($argv[1]) ? (int)$argv[1] : 50;
$quantity = isset($argv[2]) ? (int)$argv[2] : 1;
$productId = isset($argv[3]) ? (int)$argv[3] : 1;

$requestBody = json_encode([
    'product_id' => $productId,
    'quantity' => $quantity
]);

$productUrl = 'http://localhost:8000/online-store/api/products/' . $productId;

$productRequest = curl_init($productUrl);
curl_setopt($productRequest, CURLOPT_RETURNTRANSFER, true);

$productResponse = curl_exec($productRequest);
curl_close($productRequest);

$productData = json_decode($productResponse, true);

$initialStock = isset($productData['data']['inventory'])
    ? (int)$productData['data']['inventory']
    : 0;

// Multiple requests.
$multiHandle = curl_multi_init();
$requestHandles = [];

echo "Direct $totalRequests request consecutive untuk produk ID $productId (Stok Awal: $initialStock, Quantity/req: $quantity)...\n";

for ($i = 0; $i < $totalRequests; $i++) {
    $requestHandle = curl_init($orderUrl);

    curl_setopt($requestHandle, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($requestHandle, CURLOPT_POST, true);
    curl_setopt($requestHandle, CURLOPT_POSTFIELDS, $requestBody);
    curl_setopt($requestHandle, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);

    curl_multi_add_handle($multiHandle, $requestHandle);
    $requestHandles[] = $requestHandle;
}

// Inisialisasi eksekusi request
$activeRequests = null;

do{
    curl_multi_exec($multiHandle, $activeRequests);
}while ($activeRequests);

// Hitung hasil berapa yang berhasil (201) dan berapa yang gagal (409)
$successfulOrders = 0;
$failedOrders = 0;

foreach($requestHandles as $requestHandle){
    $httpCode = curl_getinfo($requestHandle, CURLINFO_HTTP_CODE);

    if($httpCode == 201){
        $successfulOrders++;
    }elseif ($httpCode == 409){
        $failedOrders++;
    }

    curl_multi_remove_handle($multiHandle, $requestHandle);
    curl_close($requestHandle);
}

curl_multi_close($multiHandle);

// Hitung ekspektasi hasil berdasarkan stok awal dan quantity per request untuk pengujian Race Condition
$expectedSuccessfulOrders = $quantity > 0
    ? (int) floor($initialStock / $quantity)
    : 0;

if($expectedSuccessfulOrders > $totalRequests){
    $expectedSuccessfulOrders = $totalRequests;
}

$expectedFailedOrders = $totalRequests - $expectedSuccessfulOrders;

if($expectedFailedOrders < 0){
    $expectedFailedOrders = 0;
}

echo "\n--- HASIL UJI RACE CONDITION ---\n";
echo "Order Berhasil (Ekspektasi: $expectedSuccessfulOrders) : $successfulOrders\n";
echo "Order Gagal / Habis (Ekspektasi: $expectedFailedOrders) : $failedOrders\n";

if($successfulOrders === $expectedSuccessfulOrders){
    echo "Test successful\n";
}else{
    echo "There's a race condition!\n";
}