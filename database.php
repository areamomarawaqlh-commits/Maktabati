<?php

$dbHost = "127.0.0.1";
$dbPort = 3306;
$dbName = "maktabati_test";
$dbUsername = "root";
$dbPassword = "";

$dsn = "mysql:host=$dbHost;port=$dbPort;dbname=$dbName;charset=utf8mb4";

$pdo = new PDO($dsn, $dbUsername, $dbPassword, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false
]);