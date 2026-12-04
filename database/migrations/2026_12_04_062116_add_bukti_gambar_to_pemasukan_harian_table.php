<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('pemasukan_harian', 'bukti_gambar')) {
            Schema::table('pemasukan_harian', function (Blueprint $table) {
                $table->string('bukti_gambar')->nullable()->after('catatan');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('pemasukan_harian', 'bukti_gambar')) {
            Schema::table('pemasukan_harian', function (Blueprint $table) {
                $table->dropColumn('bukti_gambar');
            });
        }
    }
};
