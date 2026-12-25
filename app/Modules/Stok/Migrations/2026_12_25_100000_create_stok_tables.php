<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tiga tabel modul Stok.
 *
 *   barang         data barang beserta saldo stok saat ini
 *   mutasi_stok    buku besar: satu baris untuk setiap perubahan saldo
 *   servis_barang  sparepart yang dipakai pada sebuah servis
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 150)->index();
            $table->string('kategori', 40)->index();
            $table->string('kompatibel', 150)->nullable();
            $table->string('satuan', 20)->default('pcs');
            $table->unsignedInteger('harga_beli')->default(0);
            $table->unsignedInteger('harga_jual')->default(0);
            $table->unsignedInteger('stok')->default(0);
            $table->unsignedInteger('stok_minimum')->default(0);
            $table->string('lokasi', 60)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('mutasi_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('servis_id')->nullable()->constrained('servis')->nullOnDelete();
            $table->string('jenis', 20);
            // Bertanda: positif menambah stok, negatif mengurangi.
            $table->integer('jumlah');
            $table->unsignedInteger('stok_sebelum');
            $table->unsignedInteger('stok_sesudah');
            $table->unsignedInteger('harga_satuan')->nullable();
            $table->string('keterangan')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('servis_barang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('servis_id')->constrained('servis')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            // Nama dan harga disalin saat dipakai, supaya nota lama tidak
            // berubah ketika data barangnya diperbarui.
            $table->string('nama_barang', 150);
            $table->unsignedInteger('jumlah');
            $table->unsignedInteger('harga_beli');
            $table->unsignedInteger('harga_jual');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servis_barang');
        Schema::dropIfExists('mutasi_stok');
        Schema::dropIfExists('barang');
    }
};
