
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kontraks', function (Blueprint $table) {
            if (!Schema::hasColumn('kontraks', 'status_pengakhiran')) {
                $table->string('status_pengakhiran')
                    ->default('Belum Diajukan');
            }

            if (!Schema::hasColumn('kontraks', 'ttd_pengakhiran_path')) {
                $table->string('ttd_pengakhiran_path')->nullable();
            }

            if (!Schema::hasColumn('kontraks', 'dokumen_pengakhiran_path')) {
                $table->string('dokumen_pengakhiran_path')->nullable();
            }

            if (!Schema::hasColumn('kontraks', 'tanggal_keputusan_pengakhiran')) {
                $table->date('tanggal_keputusan_pengakhiran')->nullable();
            }

            if (!Schema::hasColumn('kontraks', 'dokumen_keputusan_pengakhiran_path')) {
                $table->string('dokumen_keputusan_pengakhiran_path')->nullable();
            }

            if (!Schema::hasColumn('kontraks', 'catatan_keputusan_pengakhiran')) {
                $table->text('catatan_keputusan_pengakhiran')->nullable();
            }

            if (!Schema::hasColumn('kontraks', 'diputuskan_oleh')) {
                $table->string('diputuskan_oleh')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('kontraks', function (Blueprint $table) {
            $columns = [
                'status_pengakhiran',
                'ttd_pengakhiran_path',
                'dokumen_pengakhiran_path',
                'tanggal_keputusan_pengakhiran',
                'dokumen_keputusan_pengakhiran_path',
                'catatan_keputusan_pengakhiran',
                'diputuskan_oleh',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('kontraks', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
