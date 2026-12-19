@props(['produk'])

{{-- Daftar produk terjual dari PenjualanProdukService::daftarProduk(), untuk dasbor dan laporan. --}}
<div {{ $attributes->class('flex flex-col gap-4 rounded-2xl bg-white p-6 shadow-card') }} data-test="produk-terjual">
    <div class="flex flex-col gap-1">
        <flux:heading>{{ __('Produk terjual') }}</flux:heading>
        <span class="text-xs text-muted">{{ __('Jumlah dan pendapatan per produk dari transaksi selesai') }}</span>
    </div>

    @if ($produk === [])
        <flux:text class="text-muted!" data-test="produk-terjual-kosong">{{ __('Belum ada produk terjual pada periode ini.') }}</flux:text>
    @else
        <ul class="divide-y divide-line">
            @foreach ($produk as $item)
                <li wire:key="produk-terjual-{{ $item['produk'] }}" class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0" data-test="produk-terjual-{{ $item['produk'] }}">
                    <div class="min-w-0">
                        <span class="block text-sm font-medium text-ink">{{ $item['nama'] }}</span>
                        <span class="text-xs text-muted">{{ __(':jumlah galon', ['jumlah' => number_format($item['jumlah'], 0, ',', '.')]) }}</span>
                    </div>
                    <span class="shrink-0 text-sm font-semibold text-ink">Rp{{ number_format($item['pendapatan'], 0, ',', '.') }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</div>
