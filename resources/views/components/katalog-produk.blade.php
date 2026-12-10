@props(['katalog', 'keranjang'])

{{-- Pilihan produk dengan jumlah per produk. Dipakai di halaman Livewire yang memakai trait MengelolaKeranjang. --}}
<div class="flex flex-col gap-3" data-test="katalog-produk">
    @foreach ($katalog as $kode => $produk)
        @php
            $nilai = $keranjang[$kode] ?? 0;
            $dipilih = is_numeric($nilai) && (int) $nilai > 0;
        @endphp
        <div
            wire:key="produk-{{ $kode }}"
            data-test="produk-{{ $kode }}"
            @class([
                'flex flex-col gap-3 rounded-xl border p-4 transition sm:flex-row sm:items-center sm:justify-between',
                'border-primary bg-primary-soft/30' => $dipilih,
                'border-line bg-white' => ! $dipilih,
            ])
        >
            <div class="min-w-0">
                <span class="block text-sm font-bold text-ink">{{ $produk['nama'] }}</span>
                <span class="text-sm font-semibold text-primary" data-test="harga-{{ $kode }}">Rp{{ number_format($produk['harga'], 0, ',', '.') }}</span>
                <span class="text-xs text-muted">/ {{ __('galon') }}</span>
            </div>

            <div class="flex shrink-0 items-center gap-1 self-end rounded-xl border border-line bg-surface p-1 sm:self-center">
                <button
                    type="button"
                    wire:click="ubahJumlah('{{ $kode }}', -1)"
                    class="flex size-11 cursor-pointer items-center justify-center rounded-lg bg-white text-ink transition hover:bg-surface-low"
                    aria-label="{{ __('Kurangi :produk', ['produk' => $produk['nama']]) }}"
                    data-test="kurang-{{ $kode }}"
                >
                    <flux:icon.minus variant="mini" class="size-4" />
                </button>

                <input
                    type="number"
                    min="0"
                    inputmode="numeric"
                    wire:model.live.debounce.400ms="keranjang.{{ $kode }}"
                    aria-label="{{ __('Jumlah :produk', ['produk' => $produk['nama']]) }}"
                    class="w-14 border-0 bg-transparent text-center text-lg font-bold text-ink focus:outline-none focus:ring-2 focus:ring-primary"
                    data-test="jumlah-{{ $kode }}"
                >

                <button
                    type="button"
                    wire:click="ubahJumlah('{{ $kode }}', 1)"
                    class="flex size-11 cursor-pointer items-center justify-center rounded-lg bg-white text-ink transition hover:bg-surface-low"
                    aria-label="{{ __('Tambah :produk', ['produk' => $produk['nama']]) }}"
                    data-test="tambah-{{ $kode }}"
                >
                    <flux:icon.plus variant="mini" class="size-4" />
                </button>
            </div>
        </div>
    @endforeach

    @error('keranjang')
        <span class="text-xs font-semibold text-danger" role="alert" data-test="error-keranjang">{{ $message }}</span>
    @enderror
</div>
