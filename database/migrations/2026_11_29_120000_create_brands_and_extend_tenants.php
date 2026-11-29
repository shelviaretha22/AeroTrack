
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | 1. Membuat tabel brands jika belum tersedia
        |--------------------------------------------------------------------------
        */
        if (!Schema::hasTable('brands')) {
            Schema::create('brands', function (Blueprint $table) {
                $table->id();

                $table->foreignId('kerja_sama_id')
                    ->constrained('kerja_samas')
                    ->cascadeOnDelete();

                $table->string('nama_brand');
                $table->string('jenis_usaha')->nullable();
                $table->text('keterangan')->nullable();

                $table->timestamps();

                $table->unique(
                    ['kerja_sama_id', 'nama_brand'],
                    'brands_kerja_sama_id_nama_brand_unique'
                );
            });
        } else {
            Schema::table('brands', function (Blueprint $table) {
                if (!Schema::hasColumn('brands', 'jenis_usaha')) {
                    $table->string('jenis_usaha')->nullable();
                }

                if (!Schema::hasColumn('brands', 'keterangan')) {
                    $table->text('keterangan')->nullable();
                }
            });
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Menghubungkan tenants dengan brands
        |--------------------------------------------------------------------------
        */
        if (!Schema::hasColumn('tenants', 'brand_id')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->foreignId('brand_id')
                    ->nullable()
                    ->constrained('brands')
                    ->nullOnDelete();
            });
        }

        /*
        |--------------------------------------------------------------------------
        | 3. Menambahkan informasi tanggal dan berita acara ke tenants
        |--------------------------------------------------------------------------
        */
        Schema::table('tenants', function (Blueprint $table) {
            if (!Schema::hasColumn('tenants', 'tanggal_pengajuan')) {
                $table->date('tanggal_pengajuan')->nullable();
            }

            if (!Schema::hasColumn('tenants', 'tanggal_mulai')) {
                $table->date('tanggal_mulai')->nullable();
            }

            if (!Schema::hasColumn('tenants', 'tanggal_berakhir')) {
                $table->date('tanggal_berakhir')->nullable();
            }

            if (!Schema::hasColumn('tenants', 'berita_acara_path')) {
                $table->string('berita_acara_path')->nullable();
            }

            if (!Schema::hasColumn('tenants', 'berita_acara_final_path')) {
                $table->string('berita_acara_final_path')->nullable();
            }

            if (!Schema::hasColumn('tenants', 'berita_acara_final_uploaded_at')) {
                $table->timestamp('berita_acara_final_uploaded_at')->nullable();
            }

            if (!Schema::hasColumn('tenants', 'berita_acara_content')) {
                $table->longText('berita_acara_content')->nullable();
            }
        });

        /*
        |--------------------------------------------------------------------------
        | 4. Memindahkan jenis usaha dari kerja_samas ke brands
        |--------------------------------------------------------------------------
        */
        $sourceColumns = ['id'];

        foreach (['brand', 'jenis_usaha'] as $column) {
            if (Schema::hasColumn('kerja_samas', $column)) {
                $sourceColumns[] = $column;
            }
        }

        $columnsTanggal = [
            'tanggal_pengajuan',
            'tanggal_mulai',
            'tanggal_berakhir',
            'berita_acara_path',
            'berita_acara_final_path',
            'berita_acara_final_uploaded_at',
            'berita_acara_content',
        ];

        foreach ($columnsTanggal as $column) {
            if (Schema::hasColumn('kerja_samas', $column)) {
                $sourceColumns[] = $column;
            }
        }

        $kerjaSamas = DB::table('kerja_samas')
            ->select($sourceColumns)
            ->orderBy('id')
            ->get();

        foreach ($kerjaSamas as $ks) {
            /*
             * Mencocokkan brand berdasarkan kerja sama dan nama brand.
             */
            if (
                in_array('brand', $sourceColumns) &&
                $ks->brand !== null
            ) {
                $brand = DB::table('brands')
    ->where('kerja_sama_id', $ks->id)
    ->where('nama_brand', $ks->brand)
    ->first();

if (!$brand) {
    $brandId = DB::table('brands')->insertGetId([
        'kerja_sama_id' => $ks->id,
        'nama_brand' => $ks->brand,
        'jenis_usaha' => $ks->jenis_usaha ?? null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $brand = DB::table('brands')
        ->where('id', $brandId)
        ->first();
}

if ($brand) {
                    if (
                        in_array('jenis_usaha', $sourceColumns) &&
                        $ks->jenis_usaha !== null
                    ) {
                        DB::table('brands')
                            ->where('id', $brand->id)
                            ->whereNull('jenis_usaha')
                            ->update([
                                'jenis_usaha' => $ks->jenis_usaha,
                            ]);
                    }

                    /*
                     * Menghubungkan tenant dengan brand.
                     */
                    if (Schema::hasColumn('tenants', 'brand_id')) {
                        DB::table('tenants')
                            ->where('kerja_sama_id', $ks->id)
                            ->whereNull('brand_id')
                            ->update([
                                'brand_id' => $brand->id,
                            ]);
                    }
                }
            }

            /*
             * Memindahkan tanggal dan dokumen ke tenants.
             */
            foreach ($columnsTanggal as $column) {
                if (
                    in_array($column, $sourceColumns) &&
                    Schema::hasColumn('tenants', $column) &&
                    $ks->$column !== null
                ) {
                    DB::table('tenants')
                        ->where('kerja_sama_id', $ks->id)
                        ->whereNull($column)
                        ->update([
                            $column => $ks->$column,
                        ]);
                }
            }
        }
    }

    public function down(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Mengembalikan struktur migration
        |--------------------------------------------------------------------------
        */

        if (Schema::hasColumn('tenants', 'brand_id')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->dropForeign(['brand_id']);
                $table->dropColumn('brand_id');
            });
        }

        $columnsToDrop = [
            'tanggal_pengajuan',
            'tanggal_mulai',
            'tanggal_berakhir',
            'berita_acara_path',
            'berita_acara_final_path',
            'berita_acara_final_uploaded_at',
            'berita_acara_content',
        ];

        $existingColumns = array_filter(
            $columnsToDrop,
            fn ($column) => Schema::hasColumn('tenants', $column)
        );

        if (!empty($existingColumns)) {
            Schema::table('tenants', function (Blueprint $table) use ($existingColumns) {
                $table->dropColumn(array_values($existingColumns));
            });
        }

        Schema::dropIfExists('brands');
    }
};
