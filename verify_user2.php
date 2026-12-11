<?php
// Test user verification via Laravel tinker
echo "=== User Verification ===\n";

$user = null;
try {
    \$user = \App\Models\User::where('email', 'test@bestlink.edu.ph')->first();
    echo "User found: " . (\$user ? 'yes' : 'no') . "\n";
} catch (\Exception \$e) {
    echo "Error accessing user: " . substr(\$e->getMessage(), 0, 100) . "\n";
}

if (\$user) {
    \$pwValid = \Hash::check('password123', \$user->password);
    echo "Password valid: " . (\$pwValid ? 'yes' : 'no') . "\n";
    echo "Role: " . \$user->role . "\n";
    echo "Is active: " . (\$user->is_active ? 'yes' : 'no') . "\n";
}