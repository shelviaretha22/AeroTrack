<?php

namespace App\Http\Controllers;

use App\Models\Aktivasi;
use App\Models\AktivasiRiwayat;
use App\Models\KerjaSama;
use App\Models\Tenant;
use App\Models\Kontrak;
use App\Models\PendapatanTagihan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\XlsxSederhana;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
            // Validasi seluruh parameter filter laporan.
            $request->validate([
                'tahun' => [
                    'sometimes',
                    'nullable',
                    'integer',
                    'between:2000,2100',
                ],

                'jenis_usaha' => [
                    'sometimes',
                    'nullable',
                    'string',
                    'max:100',
                    \Illuminate\Validation\Rule::in([
                        'Duty Free',
                        'F&B',
                        'Lounge',
                        'Retail',
                        'UMKM',
                    ]),
                ],

                'terminal' => [
                    'sometimes',
                    'nullable',
                    'string',
                    \Illuminate\Validation\Rule::in([
                        'T1',
                        'T2',
                    ]),
                ],

                'status' => [
                    'sometimes',
                    'nullable',
                    'string',
                    \Illuminate\Validation\Rule::in([
                        'Belum Dibuat',
                        'Draft',
                        'Aktif',
                        'Nonaktif',
                    ]),
                ],

                'dokumen' => [
                    'sometimes',
                    'nullable',
                    'string',
                    \Illuminate\Validation\Rule::in([
                        'Lengkap',
                        'Belum Lengkap',
                    ]),
                ],

                'urutan' => [
                    'sometimes',
                    'string',
                    \Illuminate\Validation\Rule::in([
                        'status',
                        'terbaru',
                        'terlama',
                        'az',
                        'za',
                    ]),
                ],
            ]);
        $tahun = (int) $request->input('tahun', now()->year);

        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = now()->year;
        }

        $jenisUsaha = $request->input('jenis_usaha');
        $terminal = $request->input('terminal');
        $statusFilter = $request->input('status');
        $dokumenFilter = $request->input('dokumen');
        $urutan = $request->input('urutan', 'status');

        /*
        |--------------------------------------------------------------------------
        | DATA KERJA SAMA
        |--------------------------------------------------------------------------
        */

        // Laporan dihitung per TENANT (satu tenant = satu baris), karena
        // periode, kontrak, dan aktivasi berjalan sendiri-sendiri.
        $kerjaSamas = Tenant::with([
            'kerjaSama',
            'brand',
            'lokasi',
            'kontraks',
            'kontrakTerbaru',
            'aktivasi',
            'progres',
        ])
            ->where(function ($q) use ($tahun) {
                $q->where(function ($q2) use ($tahun) {
                    $q2->whereDate('tanggal_mulai', '<=', $tahun . '-12-31')
                        ->whereDate('tanggal_berakhir', '>=', $tahun . '-01-01');
                });

                // Tenant yang belum punya periode tetap tampil di tahun berjalan.
                if ($tahun === (int) now()->year) {
                    $q->orWhere(function ($q2) {
                        $q2->whereNull('tanggal_mulai')->orWhereNull('tanggal_berakhir');
                    });
                }
            })
            ->get();

        /*
        |--------------------------------------------------------------------------
        | PEMBENTUKAN DATA LAPORAN
        |--------------------------------------------------------------------------
        */

        $laporan = $kerjaSamas->map(function ($ks) {

        $kontrak = $ks->kontrakTerbaru;

        if (!$kontrak) {
            $statusLaporan = 'Belum Dibuat';
        } else {
            $adaPdfFinal = filled($kontrak->final_pdf_path)
                && \Illuminate\Support\Facades\Storage::disk('local')
                    ->exists($kontrak->final_pdf_path);

            if (!$adaPdfFinal) {
                $statusLaporan = 'Draft';
            } else {
                $tanggalAkhir = $ks->tanggal_berakhir;

                $isExpired = $tanggalAkhir
                    && Carbon::parse($tanggalAkhir)
                        ->startOfDay()
                        ->lt(now()->startOfDay());

                $statusLaporan = $isExpired ? 'Nonaktif' : 'Aktif';
            }
        }

        $nomorKontrakMitra = $kontrak->nomor_kontrak_mitra ?? null;

        $baLengkap = $ks->baFinalTersedia();

        $kontrakLengkap = filled($nomorKontrakMitra);

        $dokumenLengkap = $baLengkap && $kontrakLengkap;

        return [
            'kerja_sama' => $ks,
            'tenant' => $ks,
            'lokasi' => $ks->lokasi,
            'kontrak' => $kontrak,
            'status_laporan' => $statusLaporan,
            'dokumen_lengkap' => $dokumenLengkap,
        ];
    });

        /*
        |--------------------------------------------------------------------------
        | FILTER JENIS USAHA
        |--------------------------------------------------------------------------
        */

        if ($jenisUsaha) {
            $laporan = $laporan->filter(function ($item) use ($jenisUsaha) {
                return ($item['kerja_sama']->jenis_usaha ?? null) === $jenisUsaha;
            });
        }

        /*
        |--------------------------------------------------------------------------
        | FILTER TERMINAL
        |--------------------------------------------------------------------------
        */

        if ($terminal) {
            $laporan = $laporan->filter(function ($item) use ($terminal) {
                return ($item['lokasi']->terminal ?? null) === $terminal;
            });
        }

        /*
        |--------------------------------------------------------------------------
        | FILTER STATUS KONTRAK
        |--------------------------------------------------------------------------
        */

        if ($statusFilter) {
            $laporan = $laporan->filter(function ($item) use ($statusFilter) {
                return $item['status_laporan'] === $statusFilter;
            });
        }

        /*
        |--------------------------------------------------------------------------
        | FILTER KELENGKAPAN DOKUMEN
        |--------------------------------------------------------------------------
        */

        if ($dokumenFilter === 'Lengkap') {
            $laporan = $laporan->where('dokumen_lengkap', true);
        } elseif ($dokumenFilter === 'Belum Lengkap') {
            $laporan = $laporan->where('dokumen_lengkap', false);
        }

        /*
        |--------------------------------------------------------------------------
        | PENGURUTAN DATA
        |--------------------------------------------------------------------------
        */

        $prioritasStatus = [
            'Belum Dibuat' => 1,
            'Draft' => 2,
            'Aktif' => 3,
            'Nonaktif' => 4,
        ];

        if ($urutan === 'terbaru') {
            $laporan = $laporan->sortByDesc(function ($item) {
                return $item['kerja_sama']->tanggal_pengajuan;
            });
        } elseif ($urutan === 'terlama') {
            $laporan = $laporan->sortBy(function ($item) {
                return $item['kerja_sama']->tanggal_pengajuan;
            });
        } elseif ($urutan === 'az') {
            $laporan = $laporan->sortBy(function ($item) {
                return strtolower($item['kerja_sama']->mitra_usaha ?? '');
            });
        } elseif ($urutan === 'za') {
            $laporan = $laporan->sortByDesc(function ($item) {
                return strtolower($item['kerja_sama']->mitra_usaha ?? '');
            });
        } else {
            $laporan = $laporan->sortBy(function ($item) use ($prioritasStatus) {
                return $prioritasStatus[$item['status_laporan']] ?? 99;
            });
        }

        $laporan = $laporan->values();

        /*
|--------------------------------------------------------------------------
| RINGKASAN KONTRAK BERDASARKAN TAHUN
|--------------------------------------------------------------------------
*/

$idTenantLaporan = $kerjaSamas->pluck('id');

$kontrakPeriode = Kontrak::with([
    'tenant.lokasi',
])
->whereIn('tenant_id', $idTenantLaporan)
->get();

$totalKontrak = $kontrakPeriode->count();

$kontrakAktif = $kontrakPeriode
    ->where('status', 'Aktif')
    ->count();

$kontrakNonaktif = $kontrakPeriode
    ->where('status', 'Nonaktif')
    ->count();

/*
|--------------------------------------------------------------------------
| REKAPITULASI PERIODE KONTRAK
|--------------------------------------------------------------------------
*/

// Kontrak dengan keputusan tidak memperpanjang (Lintas).
$kontrakLintas = $kontrakPeriode
    ->where('status_perpanjangan', 'Tidak Memperpanjang')
    ->count();

// Kontrak dengan keputusan ingin memperpanjang.
$kontrakPerpanjangan = $kontrakPeriode
    ->where('status_perpanjangan', 'Ingin Memperpanjang')
    ->count();

        /*
        |--------------------------------------------------------------------------
        | RINGKASAN TAGIHAN
        |--------------------------------------------------------------------------
        */

        $tagihan = PendapatanTagihan::where('tahun', $tahun);

        $totalTagihan = (clone $tagihan)->sum('jumlah_tagihan');

        $invoiceDiberikan = (clone $tagihan)
            ->where('status_invoice', true)
            ->sum('jumlah_tagihan');

        $pendingInvoice = (clone $tagihan)
            ->where('status_invoice', false)
            ->sum('jumlah_tagihan');

        /*
        |--------------------------------------------------------------------------
        | PROGRESS AKTIVASI
        |--------------------------------------------------------------------------
        */

        $semuaKerjaSama = $kerjaSamas;

        $totalKerjaSama = $semuaKerjaSama->count();

        $totalSistemAktif = $semuaKerjaSama->filter(function ($ks) {
            return $ks->aktivasi?->status === 'Disetujui';
        })->count();

        $progressAktivasi = $totalKerjaSama > 0
            ? round(($totalSistemAktif / $totalKerjaSama) * 100, 1)
            : 0;

        /*
        |--------------------------------------------------------------------------
        | PROGRESS AKTIVASI PER TERMINAL
        |--------------------------------------------------------------------------
        */

        $progressTerminal = [];

        foreach (['T1', 'T2'] as $namaTerminal) {
            $dataTerminal = $semuaKerjaSama->filter(function ($ks) use ($namaTerminal) {
                return $ks->lokasi?->terminal === $namaTerminal;
            });

            $totalTerminal = $dataTerminal->count();

            $aktifTerminal = $dataTerminal->filter(function ($ks) {
                return $ks->aktivasi?->status === 'Disetujui';
            })->count();

            $progressTerminal[$namaTerminal] = [
                'total' => $totalTerminal,
                'aktif' => $aktifTerminal,
                'persentase' => $totalTerminal > 0
                    ? round(($aktifTerminal / $totalTerminal) * 100, 1)
                    : 0,
            ];
        }

        $totalKontrak = $kontrakPeriode->count();

$kontrakAktif = $kontrakPeriode
    ->where('status', 'Aktif')
    ->count();

$kontrakNonaktif = $kontrakPeriode
    ->where('status', 'Nonaktif')
    ->count();

$kontrakProses = max(
    0,
    $totalKontrak - $kontrakAktif - $kontrakNonaktif
);
        /*
        |--------------------------------------------------------------------------
        | KOMPOSISI STATUS KONTRAK
        |--------------------------------------------------------------------------
        */

        $komposisiStatus = [
            'Aktif' => $kontrakAktif,
            'Nonaktif' => $kontrakNonaktif,
            'Proses' => $kontrakProses,
        ];

        /*
|--------------------------------------------------------------------------
| ANALISIS JENIS USAHA BERDASARKAN KONTRAK
|--------------------------------------------------------------------------
*/

$komposisiJenisUsaha = $kontrakPeriode
    ->groupBy(function ($kontrak) {
        return $kontrak->tenant?->jenis_usaha ?: 'Lainnya';
    })
    ->map(function ($items) {
        return $items->count();
    })
    ->sortDesc();

        /*
|--------------------------------------------------------------------------
| ANALISIS KONTRAK PER TERMINAL
|--------------------------------------------------------------------------
*/

$kontrakPerTerminal = $kontrakPeriode
    ->groupBy(function ($kontrak) {
        return $kontrak->tenant?->lokasi?->terminal
            ?: 'Tidak Diketahui';
    })
    ->map(function ($items) {
        return $items->count();
    })
    ->sortKeys();

        /*
        |--------------------------------------------------------------------------
        | KELENGKAPAN DOKUMEN
        |--------------------------------------------------------------------------
        */

        /*
|--------------------------------------------------------------------------
| KELENGKAPAN DOKUMEN KONTRAK
|--------------------------------------------------------------------------
*/

$totalDokumenKontrak = $kontrakPeriode->count();

$dokumenKontrakLengkap = $kontrakPeriode
    ->filter(function ($kontrak) {
        return filled($kontrak->nomor_kontrak_mitra);
    })
    ->count();

$dokumenKontrakBelumLengkap = max(
    0,
    $totalDokumenKontrak - $dokumenKontrakLengkap
);


/*
|--------------------------------------------------------------------------
| KELENGKAPAN BERITA ACARA FINAL
|--------------------------------------------------------------------------
*/

$kerjaSamaDisetujui = $kerjaSamas
    ->filter(fn ($t) => $t->baTersedia());

$totalBA = $kerjaSamaDisetujui->count();

$baLengkap = $kerjaSamaDisetujui
    ->filter(function ($ks) {
        return $ks->baFinalTersedia();
    })
    ->count();

$baBelumLengkap = max(
    0,
    $totalBA - $baLengkap
);
        /*
        |--------------------------------------------------------------------------
        | DATA UNTUK VIEW
        |--------------------------------------------------------------------------
        */

        return view('laporan.index', compact(
            'tahun',
            'laporan',
            'totalKontrak',
            'kontrakAktif',
            'kontrakNonaktif',
            'kontrakProses',
            'totalTagihan',
            'invoiceDiberikan',
            'pendingInvoice',
            'totalKerjaSama',
            'totalSistemAktif',
            'progressAktivasi',
            'progressTerminal',
            'komposisiStatus',
            'komposisiJenisUsaha',
            'kontrakPerTerminal',
            'kontrakLintas',
            'kontrakPerpanjangan',
            'totalDokumenKontrak',
            'dokumenKontrakLengkap',
            'dokumenKontrakBelumLengkap',
            'totalBA',
            'baLengkap',
            'baBelumLengkap',
            'jenisUsaha',
            'terminal',
            'statusFilter',
            'dokumenFilter',
            'urutan'
        ));
    }

    public function show(Tenant $tenant)
    {
        $tenant->load([
            'kerjaSama',
            'brand',
            'lokasi',
            'kontraks',
            'aktivasis',
            'progres',
            'aktivasiRiwayats.user',
        ]);

        $kerjaSama = $tenant->kerjaSama;

        $tagihan = PendapatanTagihan::with('tenant')
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get();

        return view('laporan.detail', compact(
            'tenant',
            'kerjaSama',
            'tagihan'
        ));
    }

    public function drilldown(Request $request)
{
        // Daftar nilai yang diperbolehkan untuk setiap jenis drill-down.
        $nilaiDrilldown = [
            'status' => [
                'Aktif',
                'Nonaktif',
                'Proses',
            ],

            'terminal' => [
                'T1',
                'T2',
            ],

            'aktivasi' => [
                'aktif',
                'belum_aktif',
            ],

            'aktivasi_terminal' => [
                'T1',
                'T2',
            ],

            'kategori' => [
                'F&B',
                'Food & Beverage',
                'Services',
                'Service',
                'Retail',
                'Lounge',
                'Duty Free',
                'UMKM',
            ],

            'perpanjangan' => [
                'lintas',
                'perpanjangan',
            ],

            'dokumen_kontrak' => [
                'lengkap',
                'belum_lengkap',
            ],

            'berita_acara' => [
                'lengkap',
                'belum_lengkap',
            ],
        ];

        $type = $request->query('type');

        // Aturan dasar validasi parameter value.
        $aturanValue = [
            'nullable',
            'string',
            'max:100',
        ];

        // Jenis drill-down tertentu wajib memiliki value.
        if (
            is_string($type)
            && array_key_exists($type, $nilaiDrilldown)
        ) {
            $aturanValue[] = 'required';

            $aturanValue[] = \Illuminate\Validation\Rule::in(
                $nilaiDrilldown[$type]
            );
        }

        // Validasi parameter drill-down.
        $request->validate([
            'tahun' => [
                'sometimes',
                'nullable',
                'integer',
                'between:2000,2100',
            ],

            'type' => [
                'required',
                'string',
                \Illuminate\Validation\Rule::in([
                    'kontrak',
                    'status',
                    'terminal',
                    'aktivasi',
                    'aktivasi_terminal',
                    'kategori',
                    'perpanjangan',
                    'dokumen_kontrak',
                    'berita_acara',
                ]),
            ],

            'value' => $aturanValue,
        ]);
    $tahun = (int) $request->query('tahun', now()->year);

    if ($tahun < 2000 || $tahun > 2100) {
        $tahun = now()->year;
    }

    $type = $request->query('type');
    $value = $request->query('value');

    $judul = '';
    $deskripsi = '';
    $data = collect();

    // Periode ada di tenant, jadi seluruh drill-down dihitung per TENANT.
    $dalamPeriode = function ($q) use ($tahun) {
        $q->where(function ($q2) use ($tahun) {
            $q2->whereDate('tanggal_mulai', '<=', $tahun . '-12-31')
                ->whereDate('tanggal_berakhir', '>=', $tahun . '-01-01');
        });

        // Tenant tanpa periode tetap tampil di tahun berjalan (sama seperti halaman utama).
        if ($tahun === (int) now()->year) {
            $q->orWhere(function ($q2) {
                $q2->whereNull('tanggal_mulai')->orWhereNull('tanggal_berakhir');
            });
        }
    };

    $kerjaSamas = Tenant::with([
        'kerjaSama',
        'brand',
        'lokasi',
        'kontrakTerbaru',
        'aktivasi',
    ])
        ->where($dalamPeriode)
        ->get();

    // Data kontrak pada periode yang dipilih.
    $kontrakPeriode = Kontrak::with([
        'tenant.kerjaSama',
        'tenant.brand',
        'tenant.lokasi',
    ])
        ->whereHas('tenant', $dalamPeriode)
        ->get();

    /*
    |--------------------------------------------------------------------------
    | FORMAT DATA UNTUK TABEL
    |--------------------------------------------------------------------------
    */

    $buatBaris = function ($tenant, $kontrak = null, $status = null, $keterangan = null) {
        $lokasi = $tenant->lokasi;

        return [
            'id' => $tenant->id,
            'nomor_kerja_sama' => $tenant->nomor_kerja_sama_tampil,
            'mitra_usaha' => $tenant->kerjaSama?->mitra_usaha ?? $tenant->mitra_usaha ?? '-',
            // Nama brand untuk ditampilkan (bukan objek/kode relasi).
            'brand' => $tenant->nama_tampilan ?: '-',
            'mulai' => $tenant->tanggal_mulai?->format('d M Y') ?? '-',
            'berakhir' => $tenant->tanggal_berakhir?->format('d M Y') ?? '-',
            'terminal' => $lokasi?->terminal ?: '-',
            'kode_ruang' => $lokasi?->kode_tampilan ?: ($lokasi?->kode_ruang ?: '-'),
            'nomor_kontrak' => $kontrak?->nomor_kontrak_mitra ?: '-',
            'status' => $status ?? $kontrak?->status ?? '-',
            'keterangan' => $keterangan ?? '-',
            'url' => route('laporan.detail', $tenant->id),
        ];
    };

    /*
    |--------------------------------------------------------------------------
    | JENIS DRILL-DOWN
    |--------------------------------------------------------------------------
    */

    switch ($type) {

        case 'kontrak':
            $judul = 'Seluruh Kontrak';
            $deskripsi = 'Daftar kontrak kerja sama pada tahun ' . $tahun . '.';

            $data = $kontrakPeriode->map(function ($kontrak) use ($buatBaris) {
                return $buatBaris(
                    $kontrak->tenant,
                    $kontrak,
                    $kontrak->status
                );
            });
            break;

        case 'status':
            $judul = 'Kontrak ' . $value;
            $deskripsi = 'Daftar kontrak berdasarkan status ' . $value . ' pada tahun ' . $tahun . '.';

            if (!in_array($value, ['Aktif', 'Nonaktif', 'Proses'], true)) {
                abort(404);
            }

            $filtered = $kontrakPeriode->filter(function ($kontrak) use ($value) {
                if ($value === 'Proses') {
                    return !in_array($kontrak->status, ['Aktif', 'Nonaktif'], true);
                }

                return $kontrak->status === $value;
            });

            $data = $filtered->map(function ($kontrak) use ($buatBaris) {
                return $buatBaris(
                    $kontrak->tenant,
                    $kontrak,
                    $kontrak->status
                );
            });
            break;

        case 'terminal':
            if (!in_array($value, ['T1', 'T2'], true)) {
                abort(404);
            }

            $judul = 'Kontrak Terminal ' . $value;
            $deskripsi = 'Daftar kontrak yang berada di Terminal ' . $value . '.';

            $data = $kontrakPeriode
                ->filter(function ($kontrak) use ($value) {
                    return $kontrak->tenant?->lokasi?->terminal === $value;
                })
                ->map(function ($kontrak) use ($buatBaris) {
                    return $buatBaris(
                        $kontrak->tenant,
                        $kontrak,
                        $kontrak->status
                    );
                });
            break;

        case 'aktivasi':
            if (!in_array($value, ['aktif', 'belum_aktif'], true)) {
                abort(404);
            }

            $judul = $value === 'aktif'
                ? 'Kerja Sama Sudah Aktif'
                : 'Kerja Sama Belum Aktif';

            $deskripsi = 'Daftar tenant berdasarkan status aktivasi sistem pada tahun ' . $tahun . '.';

            $filtered = $kerjaSamas->filter(function ($ks) use ($value) {
                $sudahAktif = $ks->statusKontrakSistem() === 'Aktif';

                return $value === 'aktif'
                    ? $sudahAktif
                    : !$sudahAktif;
            });

            $data = $filtered->map(function ($ks) use ($buatBaris) {
                return $buatBaris(
                    $ks,
                    $ks->kontrakTerbaru,
                    $ks->statusAktivasi()
                );
            });
            break;

        case 'aktivasi_terminal':
            if (!in_array($value, ['T1', 'T2'], true)) {
                abort(404);
            }

            $judul = 'Aktivasi Terminal ' . $value;
            $deskripsi = 'Daftar kerja sama pada Terminal ' . $value . ' beserta status aktivasi sistemnya.';

            $data = $kerjaSamas
                ->filter(function ($ks) use ($value) {
                    return $ks->lokasi?->terminal === $value;
                })
                ->map(function ($ks) use ($buatBaris) {
                    return $buatBaris(
                        $ks,
                        $ks->kontrakTerbaru,
                        $ks->statusAktivasi()
                    );
                });
            break;

        case 'kategori':
            $kategori = [
                'F&B' => ['F&B', 'Food & Beverage'],
                'Food & Beverage' => ['F&B', 'Food & Beverage'],

                'Services' => ['Service', 'Services'],
                'Service' => ['Service', 'Services'],

                'Retail' => ['Retail'],
                'Lounge' => ['Lounge'],
                'Duty Free' => ['Duty Free'],
                'UMKM' => ['UMKM'],
            ];

            if (!isset($kategori[$value])) {
                abort(404);
            }

            $judul = 'Kategori Tenant ' . $value;
            $deskripsi = 'Daftar kerja sama dalam kategori tenant ' . $value . '.';

            $data = $kerjaSamas
                ->filter(function ($ks) use ($kategori, $value) {
                    return in_array($ks->jenis_usaha, $kategori[$value], true);
                })
                ->map(function ($ks) use ($buatBaris) {
                    return $buatBaris(
                        $ks,
                        $ks->kontrakTerbaru,
                        $ks->kontrakTerbaru?->status
                    );
                });
            break;

        case 'perpanjangan':
            if (!in_array($value, ['lintas', 'perpanjangan'], true)) {
                abort(404);
            }

            $statusPerpanjangan = $value === 'lintas'
                ? 'Tidak Memperpanjang'
                : 'Ingin Memperpanjang';

            $judul = $value === 'lintas'
                ? 'Kontrak Tidak Memperpanjang'
                : 'Kontrak Ingin Memperpanjang';

            $deskripsi = 'Daftar kontrak berdasarkan keputusan perpanjangan.';

            $data = $kontrakPeriode
                ->where('status_perpanjangan', $statusPerpanjangan)
                ->map(function ($kontrak) use ($buatBaris) {
                    return $buatBaris(
                        $kontrak->tenant,
                        $kontrak,
                        $kontrak->status,
                        $kontrak->status_perpanjangan
                    );
                });
            break;

        case 'dokumen_kontrak':
            if (!in_array($value, ['lengkap', 'belum_lengkap'], true)) {
                abort(404);
            }

            $judul = $value === 'lengkap'
                ? 'Dokumen Kontrak Lengkap'
                : 'Dokumen Kontrak Belum Lengkap';

            $deskripsi = 'Daftar kontrak berdasarkan kelengkapan nomor kontrak mitra.';

            $data = $kontrakPeriode
                ->filter(function ($kontrak) use ($value) {
                    $lengkap = filled($kontrak->nomor_kontrak_mitra);

                    return $value === 'lengkap'
                        ? $lengkap
                        : !$lengkap;
                })
                ->map(function ($kontrak) use ($buatBaris) {
                    return $buatBaris(
                        $kontrak->tenant,
                        $kontrak,
                        $kontrak->status,
                        filled($kontrak->nomor_kontrak_mitra)
                            ? 'Lengkap'
                            : 'Belum Lengkap'
                    );
                });
            break;

        case 'berita_acara':
            if (!in_array($value, ['lengkap', 'belum_lengkap'], true)) {
                abort(404);
            }

            $judul = $value === 'lengkap'
                ? 'Berita Acara Final Lengkap'
                : 'Berita Acara Final Belum Lengkap';

            $deskripsi = 'Daftar kerja sama yang telah disetujui berdasarkan kelengkapan berita acara final.';

            $data = $kerjaSamas
                ->filter(fn ($ks) => $ks->statusAktivasi() === 'Disetujui')
                ->filter(function ($ks) use ($value) {
                    $lengkap = $ks->baFinalTersedia();

                    return $value === 'lengkap'
                        ? $lengkap
                        : !$lengkap;
                })
                ->map(function ($ks) use ($buatBaris) {
                    return $buatBaris(
                        $ks,
                        $ks->kontrakTerbaru,
                        $ks->statusAktivasi(),
                        $ks->baFinalTersedia()
                            ? 'Lengkap'
                            : 'Belum Lengkap'
                    );
                });
            break;

        default:
            abort(404);
    }

    return view('laporan.drilldown', [
        'tahun' => $tahun,
        'judul' => $judul,
        'deskripsi' => $deskripsi,
        'data' => $data->values(),
    ]);
}

public function exportPdf(Request $request)
{
    // Gunakan perhitungan dan filter yang sama dengan halaman utama.
    $view = $this->index($request);
    $data = $view->getData();

    $pdf = Pdf::loadView('laporan.pdf', $data)
        ->setPaper('a4', 'landscape');

    return $pdf->download(
        'Laporan-AeroTrack-' . $data['tahun'] . '.pdf'
    );
}

public function exportExcel(Request $request)
{
    // Gunakan data laporan yang sama dengan halaman utama.
    $view = $this->index($request);
    $data = $view->getData();

    $judul = fn (string $teks) => ['__gaya' => 'judul', 'sel' => [$teks]];
    $seksi = fn (string $teks) => ['__gaya' => 'seksi', 'sel' => [$teks, '', '', '', '', '', '', '', '', '']];
    $kepala = fn (array $kolom) => ['__gaya' => 'kepala', 'sel' => $kolom];
    $isi = fn (array $kolom) => ['__gaya' => 'isi', 'sel' => $kolom];
    $kosong = ['sel' => []];

    // ---------- Sheet 1: Ringkasan ----------
    $ringkasan = [
        $judul('LAPORAN AEROTRACK'),
        ['Periode Tahun', (int) $data['tahun']],
        ['Dicetak', now()->format('d M Y H:i')],
        $kosong,
        $seksi('RINGKASAN KONTRAK'),
        $kepala(['Keterangan', 'Jumlah']),
        $isi(['Total Kontrak', (int) $data['totalKontrak']]),
        $isi(['Kontrak Aktif', (int) $data['kontrakAktif']]),
        $isi(['Kontrak Nonaktif', (int) $data['kontrakNonaktif']]),
        $isi(['Kontrak Proses', (int) $data['kontrakProses']]),
        $kosong,
        $seksi('AKTIVASI TENANT'),
        $kepala(['Keterangan', 'Jumlah']),
        $isi(['Total Tenant', (int) $data['totalKerjaSama']]),
        $isi(['Sistem Aktif', (int) $data['totalSistemAktif']]),
        $isi(['Progress Aktivasi (%)', (float) $data['progressAktivasi']]),
        $kosong,
        $seksi('PROGRESS AKTIVASI PER TERMINAL'),
        $kepala(['Terminal', 'Total Tenant', 'Aktif', 'Persentase (%)']),
    ];

    foreach ($data['progressTerminal'] as $namaTerminal => $d) {
        $ringkasan[] = $isi([
            $namaTerminal,
            (int) $d['total'],
            (int) $d['aktif'],
            (float) $d['persentase'],
        ]);
    }

    $ringkasan[] = $kosong;
    $ringkasan[] = $seksi('KELENGKAPAN DOKUMEN');
    $ringkasan[] = $kepala(['Keterangan', 'Jumlah']);
    $ringkasan[] = $isi(['Dokumen Kontrak Lengkap', (int) $data['dokumenKontrakLengkap']]);
    $ringkasan[] = $isi(['Dokumen Kontrak Belum Lengkap', (int) $data['dokumenKontrakBelumLengkap']]);
    $ringkasan[] = $isi(['Total Berita Acara', (int) $data['totalBA']]);
    $ringkasan[] = $isi(['Berita Acara Final Lengkap', (int) $data['baLengkap']]);
    $ringkasan[] = $isi(['Berita Acara Final Belum Lengkap', (int) $data['baBelumLengkap']]);

    // ---------- Sheet 2: Daftar tenant ----------
    $daftar = [
        $kepala([
            'No.', 'No. Kerja Sama', 'Mitra Usaha', 'Brand', 'Mulai Kontrak', 'Berakhir Kontrak',
            'Terminal', 'Kode Ruang', 'No. Kontrak Mitra', 'Status Kontrak',
            'Status Aktivasi', 'Kelengkapan Dokumen',
        ]),
    ];

    foreach ($data['laporan'] as $i => $item) {
        $ks = $item['kerja_sama'];
        $lokasi = $item['lokasi'];
        $kontrak = $item['kontrak'];

        $daftar[] = $isi([
            $i + 1,
            $ks->nomor_kerja_sama_tampil,
            $ks->kerjaSama?->mitra_usaha ?? $ks->mitra_usaha ?? '-',
            $ks->nama_tampilan ?: '-',
            $ks->tanggal_mulai?->format('d/m/Y') ?? '-',
            $ks->tanggal_berakhir?->format('d/m/Y') ?? '-',
            $lokasi?->terminal ?: '-',
            $lokasi?->kode_tampilan ?: ($lokasi?->kode_ruang ?: '-'),
            $kontrak?->nomor_kontrak_mitra ?: '-',
            $item['status_laporan'],
            $ks->statusAktivasi(),
            $item['dokumen_lengkap'] ? 'Lengkap' : 'Belum Lengkap',
        ]);
    }

    try {
        $path = XlsxSederhana::buat([
            'Ringkasan' => $ringkasan,
            'Daftar Tenant' => $daftar,
        ]);
    } catch (\Throwable $e) {
        report($e);

        return back()->with('error', 'File Excel gagal dibuat: ' . $e->getMessage());
    }

    return response()
        ->download(
            $path,
            'Laporan-AeroTrack-' . $data['tahun'] . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )
        ->deleteFileAfterSend(true);
}
}
