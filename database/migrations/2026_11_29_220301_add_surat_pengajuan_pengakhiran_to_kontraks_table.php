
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

            if (!Schema::hasColumn('kontraks', 'surat_pengajuan_pengakhiran_path')) {
                $table->string('surat_pengajuan_pengakhiran_path')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('kontraks', function (Blueprint $table) {
            $columns = [
                'tanggal_pengajuan_pengakhiran',
                'surat_pengajuan_pengakhiran_path',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('kontraks', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
