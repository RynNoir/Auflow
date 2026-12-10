@props(['transaksi'])

{{-- Isi sebuah transaksi, misalnya "2× Air isi ulang". Muat relasi `detail` lebih dulu agar tidak terjadi N+1. --}}
<ul {{ $attributes }} data-test="rincian-item">
    @foreach ($transaksi->rincianItem() as $item)
        <li>{{ $item['jumlah'] }}× {{ $item['nama'] }}</li>
    @endforeach
</ul>
