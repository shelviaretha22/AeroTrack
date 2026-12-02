@extends('layouts.app')

@section('page-title', 'Detail Kerja Sama')

@section('content')

<div class="py-2">
    <div class="max-w-6xl mx-auto">

        {{-- HEADER --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-7">

            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.15em] text-[#8BA5A2]">
                    Management
                </p>

                <h2 class="mt-1 text-2xl font-bold text-[#365F65]">
                    Detail Kerja Sama
                </h2>

                <p class="mt-1 text-sm text-[#8BA5A2]">
                    Informasi lengkap data kerja sama mitra usaha.
                </p>
            </div>

            <div class="flex items-center gap-3">

                <a
                    href="{{ route('kerja-sama.edit', $kerjaSama->id) }}"
                    class="inline-flex items-center gap-2
                           px-4 py-2.5
                           rounded-xl
                           bg-[#365F65]
                           text-white
                           text-sm
                           font-semibold
                           hover:bg-[#294F55]
                           transition"
                >
                    ✏️ Edit
                </a>

                <a
                    href="{{ route('kerja-sama') }}"
                    class="inline-flex items-center gap-2
                           px-4 py-2.5
                           rounded-xl
                           bg-white
                           border border-[#DCE6E4]
                           text-[#365F65]
                           text-sm
                           font-semibold
                           hover:bg-[#F3F6F5]
                           transition"
                >
                    ← Kembali
                </a>

            </div>

        </div>


        {{-- STATUS --}}
        <div class="mb-6">

            @if ($kerjaSama->status === 'Disetujui')

                <span class="inline-flex items-center gap-2
                             px-3 py-1.5
                             rounded-full
                             text-xs font-semibold
                             bg-[#E4F2EC]
                             text-[#39745C]">
                    <span class="w-2 h-2 rounded-full bg-[#39745C]"></span>
                    Disetujui
                </span>

            @elseif ($kerjaSama->status === 'Proses')

                <span class="inline-flex items-center gap-2
                             px-3 py-1.5
                             rounded-full
                             text-xs font-semibold
                             bg-[#FFF4D9]
                             text-[#9A7428]">
                    <span class="w-2 h-2 rounded-full bg-[#9A7428]"></span>
                    Proses
                </span>

            @elseif ($kerjaSama->status === 'Ditolak')

                <span class="inline-flex items-center gap-2
                             px-3 py-1.5
                             rounded-full
                             text-xs font-semibold
                             bg-[#FCE7E7]
                             text-[#B54B4B]">
                    <span class="w-2 h-2 rounded-full bg-[#B54B4B]"></span>
                    Ditolak
                </span>

            @else

                <span class="inline-flex items-center gap-2
                             px-3 py-1.5
                             rounded-full
                             text-xs font-semibold
                             bg-[#EEF2F1]
                             text-[#6B8582]">
                    <span class="w-2 h-2 rounded-full bg-[#6B8582]"></span>
                    Draft
                </span>

            @endif

        </div>


        {{-- INFORMASI MITRA --}}
        <div class="bg-white rounded-2xl border border-[#DCE6E4] overflow-hidden mb-6">

            <div class="px-6 py-5 border-b border-[#DCE6E4]">
                <h3 class="text-base font-bold text-[#365F65]">
                    Informasi Mitra
                </h3>

                <p class="mt-1 text-xs text-[#8BA5A2]">
                    Informasi dasar mengenai mitra usaha.
                </p>
            </div>


            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">

                <div>
                    <p class="text-xs font-semibold text-[#8BA5A2]">
                        Mitra Usaha
                    </p>

                    <p class="mt-1 text-sm font-semibold text-[#365F65]">
                        {{ $kerjaSama->mitra_usaha }}
                    </p>
                </div>


                <div>
                    <p class="text-xs font-semibold text-[#8BA5A2]">Nomor Kerja Sama</p>
                    <p class="mt-1 text-sm font-semibold text-[#365F65]">{{ $kerjaSama->nomor_kerja_sama ?: '-' }}</p>
                </div>


                <div>
                    <p class="text-xs font-semibold text-[#8BA5A2]">
                        Bentuk Kerja Sama
                    </p>

                    <p class="mt-1 text-sm font-semibold text-[#365F65]">
                        {{ $kerjaSama->bentuk_kerja_sama }}
                    </p>
                </div>

            </div>

        </div>


        {{-- DAFTAR TENANT (nama tenant = nama brand) --}}
        <div class="bg-white rounded-2xl border border-[#DCE6E4] overflow-hidden mb-6" x-data="{ tambah: false }">
            <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-5 border-b border-[#DCE6E4]">
                <div>
                    <h3 class="text-base font-bold text-[#365F65]">Tenant ({{ $kerjaSama->tenants->count() }})</h3>
                    <p class="mt-1 text-xs text-[#8BA5A2]">Tambah, ubah nama, atau hapus tenant milik PT ini. Data lengkapnya diisi di menu Tenant.</p>
                </div>
                <button type="button" @click="tambah = !tambah" class="rounded-xl bg-[#365F65] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#2D5055]">+ Tambah Tenant</button>
            </div>

            @if (session('success'))<div class="mx-6 mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('success') }}</div>@endif
            @if (session('error'))<div class="mx-6 mt-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">{{ session('error') }}</div>@endif
            @if ($errors->any())<div class="mx-6 mt-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

            <form x-show="tambah" x-cloak method="POST" action="{{ route('kerja-sama.tenant.store', $kerjaSama->id) }}"
                  class="m-6 grid grid-cols-1 gap-4 rounded-xl border border-[#E4ECEA] bg-[#F9FBFA] p-4 md:grid-cols-3">
                @csrf
                <div><label class="mb-1 block text-xs font-semibold text-[#365F65]">Nama Tenant / Brand *</label>
                    <input required name="tenants[0][nama]" class="w-full rounded-xl border border-[#DCE6E4] bg-white px-3 py-2.5 text-sm"></div>
                <div><label class="mb-1 block text-xs font-semibold text-[#365F65]">Jenis Usaha *</label>
                    <select required name="tenants[0][jenis_usaha]" class="w-full rounded-xl border border-[#DCE6E4] bg-white px-3 py-2.5 text-sm">
                        <option value="">Pilih</option>@foreach ($jenisUsaha as $j)<option value="{{ $j }}">{{ $j }}</option>@endforeach
                    </select></div>
                <div class="flex items-end"><button class="w-full rounded-xl bg-[#365F65] px-4 py-2.5 text-sm font-semibold text-white">Simpan Tenant</button></div>
            </form>

            <div class="divide-y divide-[#EDF1F0]">
                @forelse ($kerjaSama->tenants as $tenant)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4" x-data="{ ubah: false }">
                        <div x-show="!ubah">
                            <div class="font-semibold text-[#365F65]">{{ $tenant->nama_tampilan }}</div>
                            <div class="mt-0.5 text-xs font-semibold text-[#527D82]">No. Kerja Sama {{ $tenant->nomor_kerja_sama_tampil }}</div>
                            <div class="mt-0.5 text-xs text-[#8BA5A2]">{{ $tenant->jenis_usaha ?: '-' }} · Lokasi: {{ $tenant->lokasi?->kode_ruang ?? 'belum dipilih' }} · Data tenant: {{ $tenant->dataLengkap() ? 'lengkap' : 'belum lengkap' }}</div>
                        </div>

                        @if ($tenant->brand)
                            <form x-show="ubah" x-cloak method="POST" action="{{ route('kerja-sama.tenant.update', [$kerjaSama->id, $tenant->brand_id]) }}" class="flex flex-1 flex-wrap items-center gap-2">
                                @csrf @method('PUT')
                                <input required name="nama_brand" value="{{ $tenant->brand->nama_brand }}" class="min-w-[180px] flex-1 rounded-xl border border-[#DCE6E4] px-3 py-2 text-sm">
                                <select required name="jenis_usaha" class="rounded-xl border border-[#DCE6E4] px-3 py-2 text-sm">
                                    @foreach ($jenisUsaha as $j)<option value="{{ $j }}" @selected($tenant->brand->jenis_usaha === $j)>{{ $j }}</option>@endforeach
                                </select>
                                <button class="rounded-xl bg-[#365F65] px-4 py-2 text-sm font-semibold text-white">Simpan</button>
                                <button type="button" @click="ubah = false" class="text-sm text-[#527D82]">Batal</button>
                            </form>
                        @endif

                        <div class="flex items-center gap-3 text-sm" x-show="!ubah">
                            <a href="{{ route('tenant.edit', $tenant) }}" class="font-semibold text-[#28747A] hover:underline">Data Tenant</a>
                            @if ($tenant->brand)<button type="button" @click="ubah = true" class="font-semibold text-amber-600 hover:underline">Ubah Nama</button>
                            <form method="POST" action="{{ route('kerja-sama.tenant.destroy', [$kerjaSama->id, $tenant->brand_id]) }}" onsubmit="return confirm('Hapus tenant ini? Ditolak jika sudah ada BA final atau kontrak.')">@csrf @method('DELETE')<button class="font-semibold text-red-500 hover:underline">Hapus</button></form>@endif
                        </div>
                    </div>
                @empty
                    <p class="px-6 py-8 text-center text-sm text-[#8BA5A2]">Belum ada tenant.</p>
                @endforelse
            </div>
        </div>

        {{-- INFORMASI PROSES --}}
        <div class="bg-white rounded-2xl border border-[#DCE6E4] overflow-hidden mb-6">

            <div class="px-6 py-5 border-b border-[#DCE6E4]">
                <h3 class="text-base font-bold text-[#365F65]">
                    Informasi Proses Kerja Sama
                </h3>

                <p class="mt-1 text-xs text-[#8BA5A2]">
                    Informasi mengenai proses dan periode kerja sama.
                </p>
            </div>


            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">

                <div>
                    <p class="text-xs font-semibold text-[#8BA5A2]">
                        Tanggal Pengajuan
                    </p>

                    <p class="mt-1 text-sm font-semibold text-[#365F65]">
                        {{ $kerjaSama->tanggal_pengajuan?->format('d F Y') ?? '-' }}
                    </p>
                </div>


                <div>
                    <p class="text-xs font-semibold text-[#8BA5A2]">
                        Status
                    </p>

                    <p class="mt-1 text-sm font-semibold text-[#365F65]">
                        {{ $kerjaSama->status }}
                    </p>
                </div>


@if ($kerjaSama->tanggal_mulai || $kerjaSama->tanggal_berakhir)
                <div>
                    <p class="text-xs font-semibold text-[#8BA5A2]">
                        Tanggal Mulai
                    </p>

                    <p class="mt-1 text-sm font-semibold text-[#365F65]">
                        {{ $kerjaSama->tanggal_mulai?->format('d F Y') ?? '-' }}
                    </p>
                </div>


                <div>
                    <p class="text-xs font-semibold text-[#8BA5A2]">
                        Tanggal Berakhir
                    </p>

                    <p class="mt-1 text-sm font-semibold text-[#365F65]">
                        {{ $kerjaSama->tanggal_berakhir?->format('d F Y') ?? '-' }}
                    </p>
                </div>
@endif

            </div>

        </div>


        {{-- INFORMASI PENGAJUAN --}}
        <div class="bg-white rounded-2xl border border-[#DCE6E4] overflow-hidden mb-6">

            <div class="px-6 py-5 border-b border-[#DCE6E4]">
                <h3 class="text-base font-bold text-[#365F65]">
                    Informasi Pengajuan
                </h3>
            </div>


            <div class="p-6 space-y-6">

                <div>
                    <p class="text-xs font-semibold text-[#8BA5A2]">
                        PIC Commercial
                    </p>

                    <p class="mt-1 text-sm font-semibold text-[#365F65]">
                        {{ $kerjaSama->pic_commercial }}
                    </p>
                </div>


                <div>
                    <p class="text-xs font-semibold text-[#8BA5A2]">
                        Catatan
                    </p>

                    <div class="mt-2 p-4 rounded-xl bg-[#F3F6F5]">
                        <p class="text-sm leading-6 text-[#527D82]">
                            {{ $kerjaSama->catatan ?: 'Tidak ada catatan.' }}
                        </p>
                    </div>
                </div>

            </div>

        </div>


        {{-- INFORMASI SISTEM --}}
        <div class="bg-white rounded-2xl border border-[#DCE6E4] overflow-hidden">

            <div class="px-6 py-5 border-b border-[#DCE6E4]">
                <h3 class="text-base font-bold text-[#365F65]">
                    Informasi Sistem
                </h3>
            </div>

            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">

                <div>
                    <p class="text-xs font-semibold text-[#8BA5A2]">
                        Dibuat
                    </p>

                    <p class="mt-1 text-sm text-[#527D82]">
                        {{ $kerjaSama->created_at?->format('d F Y, H:i') ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold text-[#8BA5A2]">
                        Terakhir Diperbarui
                    </p>

                    <p class="mt-1 text-sm text-[#527D82]">
                        {{ $kerjaSama->updated_at?->format('d F Y, H:i') ?? '-' }}
                    </p>
                </div>

            </div>

        </div>

    </div>
</div>

<style>[x-cloak]{display:none !important}</style>
@endsection
