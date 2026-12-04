<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_catalogs', function (Blueprint $table) {
            $table->id();
            $table->string('external_item_id')->nullable()->index();
            $table->string('item_code')->unique()->index();
            $table->string('item_name');
            $table->string('category')->index();
            $table->string('unit_of_measurement');
            $table->decimal('reference_unit_price', 15, 2)->nullable();
            $table->integer('available_stock')->nullable();
            $table->string('source_system')->default('LOCAL')->index();
            $table->timestamp('last_synchronized_at')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->timestamps();
        });

        // Seed temporary local reference data only when the catalog is empty.
        if (DB::table('item_catalogs')->count() === 0) {
            $now = now()->toDateTimeString();
            $rows = [
                ['BOND-PAPER-A4', 'Bond Paper A4', 'Office Supplies', 'Ream', 250.00, 100],
                ['PRINTER-INK', 'Printer Ink', 'Office Supplies', 'Bottle', 850.00, 50],
                ['BALLPEN', 'Ballpen', 'Office Supplies', 'Box', 120.00, 200],
                ['FOLDER', 'Folder', 'Office Supplies', 'Pack', 95.00, 150],
                ['WHITEBOARD-MARKER', 'Whiteboard Marker', 'Office Supplies', 'Piece', 45.00, 300],
            ];
            foreach ($rows as [$code, $name, $category, $unit, $price, $stock]) {
                DB::table('item_catalogs')->insert([
                    'item_code' => $code,
                    'item_name' => $name,
                    'category' => $category,
                    'unit_of_measurement' => $unit,
                    'reference_unit_price' => $price,
                    'available_stock' => $stock,
                    'source_system' => 'LOCAL',
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('item_catalogs');
    }
};
