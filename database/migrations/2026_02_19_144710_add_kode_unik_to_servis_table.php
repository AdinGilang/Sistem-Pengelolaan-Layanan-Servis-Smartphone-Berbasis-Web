<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    Schema::table('servis', function (Blueprint $table) {
        $table->string('kode_unik')->unique()->after('id');
    });
}

public function down(): void
{
    Schema::table('servis', function (Blueprint $table) {
        // SQLite menolak menghapus kolom yang masih dipakai indeks.
        $table->dropUnique(['kode_unik']);
        $table->dropColumn('kode_unik');
    });
}

};
