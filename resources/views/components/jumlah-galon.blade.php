@props(['isiUlang', 'galonBaru'])

{{-- Galon baru hanya disebut bila ada, misalnya "5 isi ulang + 1 galon baru". --}}
@php
    $angka = ['isiUlang' => number_format($isiUlang, 0, ',', '.'), 'galonBaru' => number_format($galonBaru, 0, ',', '.')];
    $teks = $galonBaru > 0 ? __(':isiUlang isi ulang + :galonBaru galon baru', $angka) : __(':isiUlang isi ulang', $angka);
@endphp
<span {{ $attributes }}>{{ $teks }}</span>
