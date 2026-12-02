<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aktivasi dan nomor kerja sama berjalan per tenant.
 *
 * - tenants.nomor_kerja_sama : mis. KS-001-01, KS-001-02 (awalan sama dengan
 *   nomor mitra, akhiran berbeda per tenant).
 * - Data aktivasi lama (yang dulu satu per mitra) dipindahkan ke tenant.
 *   Bila satu mitra punya beberapa tenant, pengajuan lama disalin ke setiap
 *   tenant agar status "aktif/menunggu/ditolak" tidak hilang.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('tenants', 'nomor_kerja_sama')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->string('nomor_kerja_sama')->nullable()->unique()->after('kerja_sama_id');
            });
        }

        // 1. Nomor kerja sama per tenant.
        $mitras = DB::table('kerja_samas')->orderBy('id')->get(['id', 'nomor_kerja_sama']);
        foreach ($mitras as $mitra) {
            $awalan = $mitra->nomor_kerja_sama ?: sprintf('KS-%03d', $mitra->id);
            $urut = 0;

            $tenants = DB::table('tenants')
                ->where('kerja_sama_id', $mitra->id)
                ->orderBy('id')
                ->get(['id', 'nomor_kerja_sama']);

            foreach ($tenants as $tenant) {
                if (filled($tenant->nomor_kerja_sama)) {
                    $urut++;
                    continue;
                }

                // Lewati nomor yang sudah dipakai tenant lain (mis. dua mitra
                // dengan nomor yang sama) sampai ketemu nomor yang bebas.
                do {
                    $urut++;
                    $nomor = $awalan . '-' . str_pad((string) $urut, 2, '0', STR_PAD_LEFT);
                    $terpakai = DB::table('tenants')
                        ->where('nomor_kerja_sama', $nomor)
                        ->where('id', '!=', $tenant->id)
                        ->exists();
                } while ($terpakai);

                DB::table('tenants')->where('id', $tenant->id)->update([
                    'nomor_kerja_sama' => $nomor,
                ]);
            }
        }

        // 2. Pindahkan data aktivasi lama ke tenant.
        $tenantPerMitra = DB::table('tenants')->orderBy('id')->get(['id', 'kerja_sama_id'])
            ->groupBy('kerja_sama_id');

        foreach ($tenantPerMitra as $kerjaSamaId => $daftarTenant) {
            $idTenant = $daftarTenant->pluck('id')->all();
            $pertama = array_shift($idTenant);

            // Riwayat pengajuan. Aman dijalankan ulang: baris asli = yang belum
            // bertanda salinan ("-T{id}"); salinan hanya dibuat bila belum ada.
            $aktivasiLama = DB::table('aktivasis')
                ->where('kerja_sama_id', $kerjaSamaId)
                ->where(function ($q) use ($pertama) {
                    $q->whereNull('tenant_id')->orWhere('tenant_id', $pertama);
                })
                ->where(function ($q) {
                    $q->whereNull('nomor_pengajuan')->orWhere('nomor_pengajuan', 'not like', '%-T%');
                })
                ->get();

            foreach ($aktivasiLama as $row) {
                if ($row->tenant_id === null) {
                    DB::table('aktivasis')->where('id', $row->id)->update(['tenant_id' => $pertama]);
                }

                foreach ($idTenant as $tenantId) {
                    $nomorSalinan = filled($row->nomor_pengajuan)
                        ? $row->nomor_pengajuan . '-T' . $tenantId
                        : null;

                    $sudahAda = DB::table('aktivasis')
                        ->where('tenant_id', $tenantId)
                        ->when($nomorSalinan, fn ($q) => $q->where('nomor_pengajuan', $nomorSalinan))
                        ->exists();

                    if ($sudahAda) {
                        continue;
                    }

                    $salinan = (array) $row;
                    unset($salinan['id']);
                    $salinan['tenant_id'] = $tenantId;
                    $salinan['nomor_pengajuan'] = $nomorSalinan;
                    DB::table('aktivasis')->insert($salinan);
                }
            }

            // Progres (nomor konsumen) harus unik per tenant.
            $progresLama = DB::table('aktivasi_progres')
                ->where('kerja_sama_id', $kerjaSamaId)
                ->whereNull('tenant_id')
                ->first();

            if ($progresLama) {
                DB::table('aktivasi_progres')->where('id', $progresLama->id)->update(['tenant_id' => $pertama]);
                // Nomor konsumen tenant lain diterbitkan ulang saat dibuka / disetujui.
            }

            // Riwayat perubahan.
            DB::table('aktivasi_riwayats')
                ->where('kerja_sama_id', $kerjaSamaId)
                ->whereNull('tenant_id')
                ->update(['tenant_id' => $pertama]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenants', 'nomor_kerja_sama')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->dropUnique(['nomor_kerja_sama']);
                $table->dropColumn('nomor_kerja_sama');
            });
        }
    }
};
