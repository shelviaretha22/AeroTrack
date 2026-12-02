@props(['status' => '-', 'lebar' => true])

@php
    $status = trim((string) $status) !== '' ? (string) $status : '-';

    // Satu sumber warna untuk SEMUA label status agar tampilannya seragam.
    $warna = match (mb_strtolower($status)) {
        'disetujui', 'aktif', 'lengkap', 'kontrak selesai', 'selesai', 'sudah final', 'sudah diberikan', 'lunas'
            => 'bg-green-50 text-green-700 ring-green-200',
        'ba selesai'
            => 'bg-teal-50 text-teal-700 ring-teal-200',
        'ditolak', 'nonaktif', 'dibatalkan'
            => 'bg-red-50 text-red-700 ring-red-200',
        'menunggu keputusan', 'ba belum ttd', 'draft', 'pengajuan ba', 'proses pusat', 'belum diberikan'
            => 'bg-amber-50 text-amber-700 ring-amber-200',
        'kontrak dalam proses', 'proses', 'proses cabang', 'dalam proses'
            => 'bg-blue-50 text-blue-700 ring-blue-200',
        default
            => 'bg-gray-100 text-gray-600 ring-gray-200',
    };
@endphp

<span {{ $attributes->class([
    'inline-flex shrink-0 items-center justify-center whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold leading-5 ring-1 ring-inset',
    'min-w-[8.5rem]' => $lebar,
    $warna,
]) }}>{{ $status }}</span>
