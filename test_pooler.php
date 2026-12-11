<?php
// Test direct PDO connection to Supabase pooler
$host = 'aws-0-ap-southeast-1.pooler.supabase.com';
$port = 5432;
$db = 'postgres';
$user = 'postgres.eecrvvtlwsdhvtupnoqe';
$pass = 'algodonmarkryan081604';
$sni = 'require';

$dsn = "pgsql:host=$host;port=$port;dbname=$db;sslmode=$sni";
try {
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Test simple query
    $stmt = $pdo->query('SELECT 1');
    $result = $stmt->fetchColumn();
    echo "SUCCESS: Connected! Result: $result\n";
    // Try to query users table
    try {
        $stmt = $pdo->query('SELECT count(*) FROM users');
        $count = $stmt->fetchColumn();
        echo "Users table accessible. Count: $count\n";
    } catch (PDOException $e) {
        echo "Users table error: " . $e->getMessage() . "\n";
    }
} catch (PDOException $e) {
    echo "FAILED: " . $e->getMessage() . "\n";
    echo "SQLSTATE: " . $e->getCode() . "\n";
}