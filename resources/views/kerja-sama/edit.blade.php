@extends('layouts.app')

@section('page-title', 'Edit Data Kerja Sama')

@section('content')
<div class="py-2">
    <div class="max-w-6xl mx-auto">

        {{-- HEADER --}}
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-[#365F65]">
                Edit Data Kerja Sama
            </h1>
            <p class="mt-1 text-sm text-[#8BA5A2]">
                Tambahkan data kerja sama dengan mitra usaha.
            </p>
        </div>

        {{-- ERROR VALIDATION --}}
        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4">
                <p class="font-semibold text-red-700 mb-2">
                    Terdapat kesalahan:
                </p>
                <ul class="list-disc list-inside text-sm text-red-600 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- FORM --}}
        <form action="{{ route('kerja-sama.update', $kerjaSama->id) }}" method="POST">
            @csrf
            @method('PUT')

            {{-- INFORMASI NOMOR --}}
            <div class="bg-[#E8F0EF] rounded-2xl border border-[#DCE6E4] p-5 mb-6">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-white flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-[#365F65]"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  stroke-width="2"
                                  d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="font-bold text-[#365F65]">
                            Nomor Kerja Sama
                        </h2>
                        <p class="text-sm text-[#607D79] mt-1">
                            Nomor dibuat otomatis oleh sistem setelah data berhasil disimpan.
                        </p>
                        <p class="text-sm font-semibold text-[#365F65] mt-2">
                            {{ $kerjaSama->nomor_kerja_sama ?? ($nomorKerjaSamaBerikutnya ?? 'Dibuat otomatis') }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- INFORMASI MITRA --}}
            <div class="bg-white rounded-2xl border border-[#DCE6E4] shadow-sm p-6 mb-6">

                <div class="flex items-center gap-3 mb-6">
                    <div class="w-10 h-10 rounded-xl bg-[#E8F0EF] flex items-center justify-center">
                        <svg class="w-5 h-5 text-[#365F65]"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  stroke-width="2"
                                  d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0H5m14 0h2m-2 0h-4m-6 0H3m3 0h4M9 7h6m-6 4h6m-6 4h6"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-[#365F65]">
                            Informasi Mitra
                        </h2>
                        <p class="text-xs text-[#8BA5A2]">
                            Informasi dasar mengenai mitra usaha.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5">

                    {{-- MITRA USAHA --}}
                    <div>
                        <label for="mitra_usaha"
                               class="block text-sm font-semibold text-[#365F65] mb-2">
                            Mitra Usaha <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="mitra_usaha" name="mitra_usaha"
                               value="{{ old('mitra_usaha', $kerjaSama->mitra_usaha) }}"
                               placeholder="Contoh: PT ABC Indonesia"
                               required
                               class="w-full rounded-xl border border-[#DCE6E4] bg-[#F9FBFA] px-4 py-3 text-sm text-[#365F65] placeholder:text-[#A7B9B7] focus:border-[#365F65] focus:ring-2 focus:ring-[#B8CECA]/50 outline-none transition">
                    </div>

            </div>

            {{-- INFORMASI TANGGAL PENGAJUAN --}}
            <div class="bg-white rounded-2xl border border-[#DCE6E4] shadow-sm p-6 mb-6">
                <div class="flex items-center gap-3 mb-6">
                    <div class="w-10 h-10 rounded-xl bg-[#E8F0EF] flex items-center justify-center">
                        <svg class="w-5 h-5 text-[#365F65]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                    <div><h2 class="text-base font-bold text-[#365F65]">Informasi Periode Kerja Sama</h2><p class="text-xs text-[#8BA5A2]">Tanggal pengajuan kerja sama induk.</p></div>
                </div>
                <div class="max-w-xl">
                    <label for="tanggal_pengajuan" class="block text-sm font-semibold text-[#365F65] mb-2">Tanggal Pengajuan <span class="text-red-500">*</span></label>
                    <input type="date" id="tanggal_pengajuan" name="tanggal_pengajuan" value="{{ old('tanggal_pengajuan', optional($kerjaSama->tanggal_pengajuan)->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required class="w-full rounded-xl border border-[#DCE6E4] bg-[#F9FBFA] px-4 py-3 text-sm text-[#365F65] focus:border-[#365F65] focus:ring-2 focus:ring-[#B8CECA]/50 outline-none transition">
                    <p class="mt-1 text-xs text-[#8BA5A2]">Tanggal maksimal mengikuti hari ini dan diperbarui otomatis.</p>
                </div>
            </div>

            {{-- INFORMASI PIC --}}
            <div class="bg-white rounded-2xl border border-[#DCE6E4] shadow-sm p-6 mb-6">

                <div class="flex items-center gap-3 mb-6">
                    <div class="w-10 h-10 rounded-xl bg-[#E8F0EF] flex items-center justify-center">
                        <svg class="w-5 h-5 text-[#365F65]"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  stroke-width="2"
                                  d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-[#365F65]">
                            Informasi PIC Commercial
                        </h2>
                        <p class="text-xs text-[#8BA5A2]">
                            Penanggung jawab dan keterangan kerja sama.
                        </p>
                    </div>
                </div>

                <div class="space-y-5">

                    {{-- PIC COMMERCIAL --}}
                    <div>
                        <label for="pic_commercial"
                               class="block text-sm font-semibold text-[#365F65] mb-2">
                            PIC dari Pihak Commercial <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="pic_commercial" name="pic_commercial"
                               value="{{ old('pic_commercial', $kerjaSama->pic_commercial) }}"
                               placeholder="Contoh: Andi Pratama"
                               required
                               class="w-full rounded-xl border border-[#DCE6E4] bg-[#F9FBFA] px-4 py-3 text-sm text-[#365F65] placeholder:text-[#A7B9B7] focus:border-[#365F65] focus:ring-2 focus:ring-[#B8CECA]/50 outline-none transition">
                    </div>

                    {{-- JABATAN PIC COMMERCIAL --}}
                    <div>
                        <label for="jabatan_pic_commercial"
                               class="block text-sm font-semibold text-[#365F65] mb-2">
                            Jabatan PIC Commercial
                        </label>
                        <input type="text"
                               id="jabatan_pic_commercial"
                               name="jabatan_pic_commercial"
                               value="{{ old('jabatan_pic_commercial', $kerjaSama->jabatan_pic_commercial) }}"
                               placeholder="Contoh: Manager Commercial"
                               class="w-full rounded-xl border border-[#DCE6E4] bg-[#F9FBFA] px-4 py-3 text-sm text-[#365F65] placeholder:text-[#A7B9B7] focus:border-[#365F65] focus:ring-2 focus:ring-[#B8CECA]/50 outline-none transition">
                    </div>

                    {{-- CATATAN --}}
                    <div>
                        <label for="catatan"
                               class="block text-sm font-semibold text-[#365F65] mb-2">
                            Catatan / Keterangan
                        </label>
                        <textarea id="catatan" name="catatan" rows="4"
                                  placeholder="Tambahkan catatan terkait kerja sama..."
                                  class="w-full rounded-xl border border-[#DCE6E4] bg-[#F9FBFA] px-4 py-3 text-sm text-[#365F65] placeholder:text-[#A7B9B7] focus:border-[#365F65] focus:ring-2 focus:ring-[#B8CECA]/50 outline-none transition">{{ old('catatan', $kerjaSama->catatan) }}</textarea>
                    </div>

                </div>
            </div>

            {{-- BUTTON --}}
            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('kerja-sama') }}"
                   class="px-5 py-3 rounded-xl border border-[#DCE6E4] bg-white text-[#365F65] text-sm font-semibold hover:bg-[#F3F6F5] transition">
                    Batal
                </a>

                <button type="submit"
                        class="px-6 py-3 rounded-xl bg-[#365F65] text-white text-sm font-semibold hover:bg-[#2D5055] shadow-sm transition">
                    Simpan Data
                </button>
            </div>

        </form>
    </div>
</div>

<script>
(function () {
    const input = document.getElementById('tanggal_pengajuan');
    if (!input) return;
    const today = new Date();
    const localToday = new Date(today.getTime() - today.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
    input.max = localToday;
    if (input.value && input.value > localToday) input.value = localToday;
})();
</script>

@endsection