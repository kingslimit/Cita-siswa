<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tanggal berakhir beasiswa dan lomba.
 * Kosong = tampil terus (dibuka sepanjang tahun atau belum pasti).
 * Data lama tidak punya tanggal, jadi semuanya tetap tampil sampai admin mengisinya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            $table->date('ends_on')->nullable()->index()->after('deadline');
        });

        Schema::table('competitions', function (Blueprint $table) {
            $table->date('ends_on')->nullable()->index()->after('biaya');
        });
    }

    public function down(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            $table->dropIndex(['ends_on']);
            $table->dropColumn('ends_on');
        });

        Schema::table('competitions', function (Blueprint $table) {
            $table->dropIndex(['ends_on']);
            $table->dropColumn('ends_on');
        });
    }
};
