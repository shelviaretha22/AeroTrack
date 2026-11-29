<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kontraks', function (Blueprint $table) {
            if (!Schema::hasColumn('kontraks', 'tanggal_pengajuan_pengakhiran')) {
                $table->date('tanggal_pengajuan_pengakhiran')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('kontraks', function (Blueprint $table) {
            if (Schema::hasColumn('kontraks', 'tanggal_pengajuan_pengakhiran')) {
                $table->dropColumn('tanggal_pengajuan_pengakhiran');
            }
        });
    }
};