<?php
// Safe test of Supabase connection
// This will not print passwords or secrets

echo "=== Supabase PostgreSQL Connection Test ===\n\n";

try {
    // Get the PDO connection
    $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
    echo "PDO Connection: OK\n";
    echo "Driver: " . $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) . "\n";
    
    // Test basic query
    $result = \Illuminate\Support\Facades\DB::select('SELECT current_database()');
    echo "Current database: " . $result[0]->current_database . "\n";
    
    $result = \Illuminate\Support\Facades\DB::select('SELECT current_user');
    echo "Current user: " . $result[0]->current_user . "\n";
    
    $result = \Illuminate\Support\Facades\DB::select('SELECT version()');
    echo "PostgreSQL version: " . $result[0]->version . "\n";
    
    // Test users table accessibility
    try {
        $result = \Illuminate\Support\Facades\DB::table('users')->count();
        echo "Users table accessible. Count: $result\n";
    } catch (\Exception $e) {
        echo "Users table error: " . $e->getMessage() . "\n";
    }
    
    echo "\n=== Connection Test: SUCCESS ===\n";
} catch (\PDOException $e) {
    echo "=== Connection FAILED ===\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "SQLSTATE: " . $e->getCode() . "\n";
} catch (\Exception $e) {
    echo "=== Unexpected Error ===\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
}