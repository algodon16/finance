<?php
require 'vendor/autoload.php';

echo "=== Testing User Model ===\n";

try {
    $users = App\Models\User::all();
    echo "Users count: " . $users->count() . "\n";
    foreach ($users as $u) {
        echo "Email: " . $u->email . " Role: " . $u->role . " Active: " . ($u->is_active ? 'yes' : 'no') . "\n";
    }
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
}