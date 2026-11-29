<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('kontraks', 'tanggal_pengajuan_pengakhiran')) {
            Schema::table('kontraks', function (Blueprint $table) {
                $table->date('tanggal_pengajuan_pengakhiran')
                    ->nullable()
                    ->after('tanggal_pengakhiran');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('kontraks', 'tanggal_pengajuan_pengakhiran')) {
            Schema::table('kontraks', function (Blueprint $table) {
                $table->dropColumn('tanggal_pengajuan_pengakhiran');
            });
        }
    }
};