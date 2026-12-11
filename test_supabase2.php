<?php
// Minimal Laravel bootstrap to test DB connection
require __DIR__.'/vendor/autoload.php';

// Bootstrap Laravel
$app = new Illuminate\Foundation\Application(
    __DIR__, 
    new Illuminate\Http\Request({})
);
$app->singleton(
    Illuminate\Contracts\Console\Kernel::class,
    Illuminate\Foundation\Console\Kernel::class
);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Bootstrap OK\n";

try {
    // Test DB connection
    $connection = \Illuminate\Support\Facades\DB::connection();
    echo "Connection type: " . $connection->getDriverName() . "\n";
    
    // Test query
    $result = \Illuminate\Support\Facades\DB::select('SELECT current_database()');
    echo "Database: " . $result[0]->current_database . "\n";
    
    $result = \Illuminate\Support\Facades\DB::select('SELECT current_user');
    echo "User: " . $result[0]->current_user . "\n";
    
    $result = \Illuminate\Support\Facades\DB::select('SELECT version()');
    echo "Version: " . $result[0]->version . "\n";
    
    // Test users table
    try {
        $count = \Illuminate\Support\Facades\DB::table('users')->count();
        echo "Users table - count: $count\n";
    } catch (\Exception $e) {
        echo "Users table error: " . substr($e->getMessage(), 0, 100) . "\n";
    }
    
    echo "\n=== SUCCESS ===\n";
} catch (\PDOException $e) {
    echo "\n=== PDO ERROR ===\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "SQLSTATE: " . $e->getCode() . "\n";
} catch (\Exception $e) {
    echo "\n=== ERROR ===\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
}