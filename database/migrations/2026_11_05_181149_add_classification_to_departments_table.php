<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->string('classification', 30)->default('Academic')->after('code');
        });

        // Backfill: treat colleges/schools as Academic; others as Non-Academic by name heuristic.
        $rows = DB::table('departments')->get();
        foreach ($rows as $row) {
            $name = mb_strtolower((string) $row->name);
            $classification = (str_contains($name, 'college') || str_contains($name, 'school') || str_contains($name, 'academic')) ? 'Academic' : 'Non-Academic';
            DB::table('departments')->where('id', $row->id)->update(['classification' => $classification]);
        }
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropColumn('classification');
        });
    }
};
