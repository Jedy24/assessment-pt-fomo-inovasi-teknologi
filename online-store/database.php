<?php
$host = 'localhost';
$dbname = 'online_store';
$user = 'root';
$password = '';

try{
    $transaction = new PDO(
        "mysql:host=$host;
        dbname=$dbname;",
        $user,
        $password
    );

    $transaction->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

}catch (PDOException $e){
    echo "Error: " . $e->getMessage();
    exit();
}