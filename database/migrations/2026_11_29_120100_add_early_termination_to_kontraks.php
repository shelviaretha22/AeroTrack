<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kontraks', function (Blueprint $table) {
            $table->date('tanggal_pengakhiran')->nullable()->after('tanggal_konfirmasi');
            $table->text('alasan_pengakhiran')->nullable()->after('tanggal_pengakhiran');
            $table->string('diakhiri_oleh')->nullable()->after('alasan_pengakhiran');
        });
    }

    public function down(): void
    {
        Schema::table('kontraks', function (Blueprint $table) {
            $table->dropColumn(['tanggal_pengakhiran', 'alasan_pengakhiran', 'diakhiri_oleh']);
        });
    }
};
