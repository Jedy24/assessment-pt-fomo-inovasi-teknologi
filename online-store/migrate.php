<?php
$host = 'localhost';
$user = 'root';
$password = '';

try{
    $pdo = new PDO("mysql:host=$host", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $sql = file_get_contents(__DIR__ . '/schema.sql');
    $pdo->exec($sql);

    echo "Database migrated successfully.";
}catch(PDOException $e){
    echo "Error: " . $e->getMessage();
}
