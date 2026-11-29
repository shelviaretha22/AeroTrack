
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel aktivasis
        // tenant_id mungkin sudah ditambahkan pada percobaan sebelumnya.
        if (!Schema::hasColumn('aktivasis', 'tenant_id')) {
            Schema::table('aktivasis', function (Blueprint $table) {
                $table->foreignId('tenant_id')
                    ->nullable()
                    ->after('kerja_sama_id')
                    ->constrained('tenants')
                    ->nullOnDelete();
            });
        }

        // 2. Tabel aktivasi_progres
        // Lepaskan foreign key sebelum menghapus unique index.
        Schema::table('aktivasi_progres', function (Blueprint $table) {
            $table->dropForeign(['kerja_sama_id']);
            $table->dropUnique('aktivasi_progres_kerja_sama_id_unique');

            // Pasang kembali foreign key tanpa unique constraint.
            $table->foreign('kerja_sama_id')
                ->references('id')
                ->on('kerja_samas')
                ->cascadeOnDelete();
        });

        if (!Schema::hasColumn('aktivasi_progres', 'tenant_id')) {
            Schema::table('aktivasi_progres', function (Blueprint $table) {
                $table->foreignId('tenant_id')
                    ->nullable()
                    ->after('kerja_sama_id')
                    ->constrained('tenants')
                    ->nullOnDelete();

                $table->unique('tenant_id');
            });
        }

        // 3. Tabel aktivasi_riwayats
        if (!Schema::hasColumn('aktivasi_riwayats', 'tenant_id')) {
            Schema::table('aktivasi_riwayats', function (Blueprint $table) {
                $table->foreignId('tenant_id')
                    ->nullable()
                    ->after('kerja_sama_id')
                    ->constrained('tenants')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('aktivasi_riwayats', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropColumn('tenant_id');
        });

        Schema::table('aktivasi_progres', function (Blueprint $table) {
            $table->dropUnique(['tenant_id']);
            $table->dropForeign(['tenant_id']);
            $table->dropColumn('tenant_id');

            $table->dropForeign(['kerja_sama_id']);

            $table->unique('kerja_sama_id');

            $table->foreign('kerja_sama_id')
                ->references('id')
                ->on('kerja_samas')
                ->cascadeOnDelete();
        });

        Schema::table('aktivasis', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropColumn('tenant_id');
        });
    }
};
