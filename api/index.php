<?php

/**
 * Serverless entry point for Vercel (vercel-php runtime).
 * All routes are forwarded here by vercel.json.
 * Ensures writable directories exist on cold start for read-only filesystem compatibility.
 */

// Ensure /tmp directories exist for Vercel's read-only filesystem compatibility
@mkdir('/tmp/views', 0755, true);
@mkdir('/tmp/storage', 0755, true);
@mkdir('/tmp/storage/framework', 0755, true);
@mkdir('/tmp/storage/framework/views', 0755, true);
@mkdir('/tmp/storage/framework/cache', 0755, true);
@mkdir('/tmp/storage/framework/sessions', 0755, true);
@mkdir('/tmp/storage/logs', 0755, true);

// Ensure the Laravel application uses /tmp/storage path so emergency
// logging or storage writes never fail on a read-only filesystem
$app = require __DIR__.'/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$app->useStoragePath('/tmp/storage');

$response = (new Illuminate\\Http\Request::capture())
    ->server->get('REQUEST_URI', '/');

$kernel->handle($request)->send();