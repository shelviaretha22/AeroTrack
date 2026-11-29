@extends('layouts.app')

@section('page-title', 'Kerja Sama')

@section('content')

<div class="py-2">
    <div class="max-w-7xl mx-auto">

        {{-- HEADER --}}
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">

            <div>
                <h1 class="text-2xl font-bold text-[#365F65]">
                    Kerja Sama
                </h1>

                <p class="mt-1 text-sm text-[#8BA5A2]">
                    Kelola data kerja sama dengan mitra usaha.
                </p>
            </div>

            <a
                href="{{ route('kerja-sama.create') }}"
                class="inline-flex items-center justify-center gap-2
                       px-5 py-3 rounded-xl
                       bg-[#365F65] text-white
                       text-sm font-semibold
                       hover:bg-[#2D5055]
                       shadow-sm transition"
            >
                <svg
                    class="w-5 h-5"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M12 4v16m8-8H4"
                    />
                </svg>

                Tambah Kerja Sama
            </a>

        </div>


        {{-- SUCCESS MESSAGE --}}
        @if (session('success'))
            <div
                class="mb-6 flex items-center gap-3
                       rounded-xl border border-[#C9DDD9]
                       bg-[#EDF6F4]
                       px-4 py-3"
            >
                <div class="flex-shrink-0">
                    <svg
                        class="w-5 h-5 text-[#365F65]"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M5 13l4 4L19 7"
                        />
                    </svg>
                </div>

                <p class="text-sm font-medium text-[#365F65]">
                    {{ session('success') }}
                </p>
            </div>
        @endif


        {{-- SUMMARY CARDS --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">

            {{-- TOTAL --}}
            <div class="bg-white rounded-2xl border border-[#DCE6E4] p-5 shadow-sm">

                <div class="flex items-center justify-between">

                    <div>
                        <p class="text-sm text-[#8BA5A2]">
                            Total Kerja Sama
                        </p>

                        <p class="mt-1 text-2xl font-bold text-[#365F65]">
                            {{ $kerjaSamas->count() }}
                        </p>
                    </div>

                    <div class="w-11 h-11 rounded-xl bg-[#E8F0EF] flex items-center justify-center">

                        <svg
                            class="w-5 h-5 text-[#365F65]"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h6l4 4v12a2 2 0 01-2 2z"
                            />
                        </svg>

                    </div>

                </div>

            </div>


            {{-- DRAFT --}}
            <div class="bg-white rounded-2xl border border-[#DCE6E4] p-5 shadow-sm">

                <div class="flex items-center justify-between">

                    <div>
                        <p class="text-sm text-[#8BA5A2]">
                            Draft
                        </p>

                        <p class="mt-1 text-2xl font-bold text-[#365F65]">
                            {{ $kerjaSamas->where('status', 'Draft')->count() }}
                        </p>
                    </div>

                    <div class="w-11 h-11 rounded-xl bg-[#F3F6F5] flex items-center justify-center">
                        <span class="w-3 h-3 rounded-full bg-[#8BA5A2]"></span>
                    </div>

                </div>

            </div>


            {{-- PROSES --}}
            <div class="bg-white rounded-2xl border border-[#DCE6E4] p-5 shadow-sm">

                <div class="flex items-center justify-between">

                    <div>
                        <p class="text-sm text-[#8BA5A2]">
                            Dalam Proses
                        </p>

                        <p class="mt-1 text-2xl font-bold text-[#365F65]">
                            {{ $kerjaSamas->where('status', 'Proses')->count() }}
                        </p>
                    </div>

                    <div class="w-11 h-11 rounded-xl bg-[#FFF8E7] flex items-center justify-center">
                        <span class="w-3 h-3 rounded-full bg-[#D5A93A]"></span>
                    </div>

                </div>

            </div>


            {{-- DISETUJUI --}}
            <div class="bg-white rounded-2xl border border-[#DCE6E4] p-5 shadow-sm">

                <div class="flex items-center justify-between">

                    <div>
                        <p class="text-sm text-[#8BA5A2]">
                            Disetujui
                        </p>

                        <p class="mt-1 text-2xl font-bold text-[#365F65]">
                            {{ $kerjaSamas->where('status', 'Disetujui')->count() }}
                        </p>
                    </div>

                    <div class="w-11 h-11 rounded-xl bg-[#EDF6F4] flex items-center justify-center">

                        <svg
                            class="w-5 h-5 text-[#365F65]"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M5 13l4 4L19 7"
                            />
                        </svg>

                    </div>

                </div>

            </div>

        </div>


        
{{-- TABLE --}}
<div class="bg-white rounded-2xl border border-[#DCE6E4] shadow-sm overflow-hidden">
    <div class="px-6 py-5 border-b border-[#DCE6E4]">
        <h2 class="text-base font-bold text-[#365F65]">Daftar Kerja Sama</h2>
        <p class="mt-1 text-xs text-[#8BA5A2]">Kelola kerja sama induk beserta brand dan tenant yang terdaftar di dalamnya.</p>
    </div>

    @if (session('error'))
        <div class="m-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    @if ($kerjaSamas->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1450px] text-sm">                <thead class="bg-[#F3F6F5] text-[#365F65]">
                    <tr class="text-left">
                        <th class="px-4 py-4">No.</th>
                        <th class="px-4 py-4">Mitra Usaha<br><span class="text-xs font-normal">(No. Kerja Sama)</span></th>
                        <th class="px-4 py-4">Brand &amp; Tenant</th>
                        <th class="px-4 py-4">Total Tenant</th>
                        <th class="px-4 py-4">Progress</th>
                        <th class="px-4 py-4">Status</th>
                        <th class="px-4 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DCE6E4]">
                    @foreach ($kerjaSamas as $index => $ks)
                        @php
                            $brands = $ks->brands;
                            $tenants = $ks->tenants;
                            $totalTenant = $tenants->count();
                            $tenantWithLocation = $tenants->filter(fn($t) => $t->lokasi)->count();
                            $tenantWithFinalBa = $tenants->filter(fn($t) => $t->baFinalTersedia() || $t->kontrakTerbaru?->ba_path || $ks->berita_acara_final_path)->count();
                            $status = $ks->status ?: 'Draft';
                        @endphp
                        <tr class="align-top hover:bg-[#FAFCFB]">
                            <td class="px-4 py-4 font-semibold text-[#365F65]">{{ $index + 1 }}</td>
                            <td class="px-4 py-4 min-w-[190px]">
                                <div class="font-semibold text-[#365F65]">{{ $ks->mitra_usaha }}</div>
                                <div class="mt-1 text-xs text-[#78918E]">{{ $ks->nomor_kerja_sama ?: 'KS-' . str_pad($ks->id, 3, '0', STR_PAD_LEFT) }}</div>
                                <div class="mt-1 text-xs text-[#8BA5A2]">Diajukan {{ optional($ks->tanggal_pengajuan)->format('d M Y') ?: '-' }}</div>
                            </td>
                                
<td class="px-4 py-3 min-w-[680px]">
    <div class="space-y-3">

        @forelse ($brands as $brand)

            <div class="overflow-hidden rounded-xl border border-[#DCE6E4]">

                {{-- HEADER BRAND --}}
                <div class="flex items-center justify-between px-3 py-3">
                    <span class="font-semibold text-[#365F65]">
                        {{ $brand->nama_brand }}
                    </span>

                    <span class="text-xs text-[#78918E]">
                        {{ $brand->tenants->count() }} Tenant
                    </span>
                </div>

                <div class="overflow-x-auto px-3 pb-3">
                    <div style="min-width: 640px;">

                        {{-- HEADER KOLOM --}}
                        <div
                            class="grid items-center gap-2 border-t border-[#EDF1F0] bg-[#F7FAF9] px-2 py-3 text-xs font-semibold text-[#78918E]"
                            style="grid-template-columns: 1.3fr 1fr 1fr 1.2fr;"
                        >
                            <div>Nama Tenant</div>
                            <div>Data Tenant</div>
                            <div>Data Lokasi</div>
                            <div>Berita Acara</div>
                        </div>

                        @forelse ($brand->tenants as $tenant)

                            @php
                                $hasTenantData =
                                    filled($tenant->nama_tenant) &&
                                    filled($tenant->mitra_usaha) &&
                                    filled($tenant->jenis_usaha) &&
                                    filled($tenant->bentuk_kerja_sama) &&
                                    filled($tenant->nama_pic) &&
                                    filled($tenant->no_hp_pic);

                                $hasLocation = $tenant->lokasi !== null;
                                $hasFinalBa = $ks->baFinalTersedia();
                            @endphp

                            {{-- BARIS DATA TENANT --}}
                            <div
                                class="grid items-center gap-2 border-b border-[#EDF1F0] px-2 py-3 last:border-0"
                                style="grid-template-columns: 1.3fr 1fr 1fr 1.2fr;"
                            >

                                {{-- NAMA TENANT --}}
                                <div class="font-medium text-sm text-[#365F65]">
                                    {{ $tenant->nama_tenant }}
                                </div>

                                {{-- DATA TENANT --}}
                                <div>
                                    @if ($hasTenantData)
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                            Lengkap
                                        </span>
                                    @else
                                        <a
                                            href="{{ route('tenant.edit', $tenant->id) }}"
                                            class="inline-flex whitespace-nowrap rounded-lg border border-[#DCE6E4] px-3 py-2 text-xs font-semibold text-[#365F65]"
                                        >
                                            Isi Data Tenant
                                        </a>
                                    @endif
                                </div>

                                {{-- DATA LOKASI --}}
                                <div>
                                    @if ($hasLocation)
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                            Lengkap
                                        </span>
                                    @else
                                        <a
                                            href="{{ route('tenant.lokasi.pilih', $tenant->id) }}"
                                            class="inline-flex whitespace-nowrap rounded-lg border border-[#DCE6E4] px-3 py-2 text-xs font-semibold text-[#365F65]"
                                        >
                                            Isi Data Lokasi
                                        </a>
                                    @endif
                                </div>

                                {{-- BERITA ACARA --}}
                                <div>
                                    @if ($hasFinalBa)
                                        <a
                                            href="{{ route('kerja-sama.berita-acara.final', $ks->id) }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="inline-flex items-center justify-center whitespace-nowrap rounded-xl bg-[#365F65] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[#2D5055]"
                                        >
                                            Lihat Berita Acara
                                        </a>
                                    @else
                                        <a
                                            href="{{ route('kerja-sama.berita-acara', $ks->id) }}"
                                            class="inline-flex items-center justify-center whitespace-nowrap rounded-xl border border-[#DCE6E4] px-4 py-2.5 text-xs font-semibold text-[#365F65] transition hover:bg-[#F0F6F4]"
                                        >
                                            Buat Berita Acara
                                        </a>
                                    @endif
                                </div>
                            </div>

                        @empty

                            {{-- BELUM ADA TENANT --}}
                            <div
                                class="grid items-center gap-2 border-b border-[#EDF1F0] px-2 py-3"
                                style="grid-template-columns: 1.3fr 1fr 1fr 1.2fr;"
                            >
                                <div class="text-sm text-[#9AAEAB]">
                                    Belum diisi
                                </div>

                                <div>
                                    <a
                                        href="{{ route('tenant.create', ['kerja_sama_id' => $ks->id, 'brand_id' => $brand->id]) }}"
                                        class="inline-flex whitespace-nowrap rounded-lg border border-[#DCE6E4] px-3 py-2 text-xs font-semibold text-[#365F65]"
                                    >
                                        Isi Data Tenant
                                    </a>
                                </div>

                                <div class="text-xs text-[#9AAEAB]">
                                    Menunggu tenant
                                </div>

                                <div class="text-xs text-[#9AAEAB]">
                                    Menunggu tenant
                                </div>
                            </div>

                        @endforelse

                    </div>
                </div>

            </div>

        @empty

            <div class="rounded-xl border border-dashed border-[#DCE6E4] px-3 py-4 text-xs text-[#8BA5A2]">
                Belum ada brand.

                <a
                    href="{{ route('tenant.create', ['kerja_sama_id' => $ks->id]) }}"
                    class="font-semibold text-[#365F65] underline"
                >
                    Isi Tenant
                </a>
            </div>

        @endforelse

    </div>
</td>
                            <td class="px-4 py-4">
                                <div class="font-semibold text-[#365F65]">{{ $totalTenant }}</div>
                                <div class="mt-1 text-xs text-[#8BA5A2]">{{ $brands->count() }} brand</div>
                            </td>
                            <td class="px-4 py-4 min-w-[180px] text-xs text-[#527D82]">
                                <div>Tenant: {{ $totalTenant }}/{{ $totalTenant }}</div>
                                <div class="mt-1">Lokasi: {{ $tenantWithLocation }}/{{ $totalTenant }}</div>
                                <div class="mt-1">BA final: {{ $tenantWithFinalBa }}/{{ $totalTenant }}</div>
                            </td>
                            <td class="px-4 py-4"><span class="rounded-full bg-[#F1F5F4] px-3 py-1.5 text-xs font-semibold text-[#527D82]">{{ $status }}</span></td>
                            <td class="px-4 py-4">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('kerja-sama.show', $ks->id) }}" title="Detail" class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#F3F6F5] text-[#527D82]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12z"/><circle cx="12" cy="12" r="2.5"/></svg></a>
                                    <a href="{{ route('kerja-sama.edit', $ks->id) }}" title="Edit" class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20h9M16.5 3.5a2.12 2.12 0 013 3L8 18l-4 1 1-4L16.5 3.5z"/></svg></a>
                                    <form action="{{ route('kerja-sama.destroy', $ks->id) }}" method="POST" onsubmit="return confirm('Hapus Kerja Sama Induk beserta seluruh Brand dan Tenant? Penghapusan ditolak jika ada BA final atau Kontrak.')">@csrf @method('DELETE')<button title="Hapus" class="flex h-9 w-9 items-center justify-center rounded-lg bg-red-50 text-red-600"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 6h18M8 6V4a1 1 0 011-1h6a1 1 0 011 1v2M19 6l-1 15H6L5 6M10 11v6M14 11v6"/></svg></button></form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="px-6 py-16 text-center">
            <h3 class="text-base font-bold text-[#365F65]">Belum Ada Data Kerja Sama</h3>
            <p class="mt-2 text-sm text-[#8BA5A2]">Tambahkan data kerja sama untuk mulai mengisi brand dan tenant.</p>
            <a href="{{ route('kerja-sama.create') }}" class="mt-5 inline-flex rounded-xl bg-[#365F65] px-5 py-3 text-sm font-semibold text-white">+ Tambah Kerja Sama</a>
        </div>
    @endif
</div>

@endsection