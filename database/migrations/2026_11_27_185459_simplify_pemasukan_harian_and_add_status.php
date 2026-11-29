<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sederhanakan modul pemasukan: hapus detail_pemasukan & metode_bayar,
     * ubah total_pemasukan menjadi nominal, dan tambah kolom status.
     */
    public function up(): void
    {
        Schema::dropIfExists('detail_pemasukan');

        Schema::table('pemasukan_harian', function (Blueprint $table) {
            if (Schema::hasColumn('pemasukan_harian', 'metode_bayar')) {
                $table->dropColumn('metode_bayar');
            }
        });

        Schema::table('pemasukan_harian', function (Blueprint $table) {
            if (Schema::hasColumn('pemasukan_harian', 'total_pemasukan')) {
                $table->renameColumn('total_pemasukan', 'nominal');
            }
        });

        Schema::table('pemasukan_harian', function (Blueprint $table) {
            if (! Schema::hasColumn('pemasukan_harian', 'status')) {
                $table->string('status', 30)->default('diajukan')->index()->after('nominal');
            }
        });
    }

    /**
     * Kembalikan struktur awal modul pemasukan jika rollback.
     */
    public function down(): void
    {
        Schema::table('pemasukan_harian', function (Blueprint $table) {
            if (Schema::hasColumn('pemasukan_harian', 'status')) {
                $table->dropIndex(['status']);
                $table->dropColumn('status');
            }
        });

        Schema::table('pemasukan_harian', function (Blueprint $table) {
            if (Schema::hasColumn('pemasukan_harian', 'nominal')) {
                $table->renameColumn('nominal', 'total_pemasukan');
            }
        });

        Schema::table('pemasukan_harian', function (Blueprint $table) {
            if (! Schema::hasColumn('pemasukan_harian', 'metode_bayar')) {
                $table->string('metode_bayar', 50)->default('tunai')->after('user_id');
            }
        });

        if (! Schema::hasTable('detail_pemasukan')) {
            Schema::create('detail_pemasukan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pemasukan_harian_id')->constrained('pemasukan_harian')->cascadeOnDelete();
                $table->unsignedBigInteger('barang_id')->nullable()->index();
                $table->string('nama_barang', 255);
                $table->string('satuan', 50);
                $table->decimal('qty', 12, 2);
                $table->decimal('harga_satuan', 15, 2);
                $table->decimal('subtotal', 15, 2);
                $table->timestamps();
            });
        }
    }
};
