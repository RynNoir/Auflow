@props(['katalog', 'keranjang', 'layout' => 'list'])

{{-- Pilihan produk dengan jumlah per produk. Dipakai di halaman Livewire yang memakai trait MengelolaKeranjang. --}}
@php
    $isGrid = $layout === 'grid';
@endphp
<div
    @class([
        'grid grid-cols-1 gap-4 sm:grid-cols-2' => $isGrid,
        'flex flex-col gap-3' => ! $isGrid,
    ])
    data-test="katalog-produk"
>
    @foreach ($katalog as $kode => $produk)
        @php
            $nilai = $keranjang[$kode] ?? 0;
            $dipilih = is_numeric($nilai) && (int) $nilai > 0;
        @endphp
        <div
            wire:key="produk-{{ $kode }}"
            data-test="produk-{{ $kode }}"
            @class([
                'flex h-full flex-col justify-between gap-4 rounded-2xl border p-4 shadow-2xs transition' => $isGrid,
                'flex flex-col gap-3 rounded-xl border p-4 transition sm:flex-row sm:items-center sm:justify-between' => ! $isGrid,
                'border-primary bg-primary-soft/30' => $dipilih && ! $isGrid,
                'border-primary bg-primary-soft/35 ring-1 ring-primary/15' => $dipilih && $isGrid,
                'border-line bg-white hover:border-primary/40' => ! $dipilih && $isGrid,
                'border-line bg-white' => ! $dipilih && ! $isGrid,
            ])
        >
            <div @class(['min-w-0 flex flex-col gap-1.5' => $isGrid, 'min-w-0' => ! $isGrid])>
                @if ($isGrid)
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-sm font-bold leading-snug text-ink">{{ $produk['nama'] }}</span>
                        @if ($dipilih)
                            <span
                                class="inline-flex shrink-0 items-center gap-1 rounded-full bg-primary px-2 py-0.5 text-[10px] font-bold text-white"
                                data-test="badge-dipilih-{{ $kode }}"
                            >
                                <flux:icon.check variant="micro" class="size-3" />
                                {{ __('Dipilih') }}
                            </span>
                        @endif
                    </div>
                    <div class="flex items-baseline gap-1">
                        <span class="text-base font-extrabold text-primary" data-test="harga-{{ $kode }}">Rp{{ number_format($produk['harga'], 0, ',', '.') }}</span>
                        <span class="text-xs text-muted">/ {{ __('galon') }}</span>
                    </div>
                @else
                    <span class="block text-sm font-bold text-ink">{{ $produk['nama'] }}</span>
                    <span class="text-sm font-semibold text-primary" data-test="harga-{{ $kode }}">Rp{{ number_format($produk['harga'], 0, ',', '.') }}</span>
                    <span class="text-xs text-muted">/ {{ __('galon') }}</span>
                @endif
            </div>

            <div @class([
                'flex w-full items-center justify-between gap-1 rounded-xl border p-1 transition' => $isGrid,
                'border-primary/25 bg-white' => $isGrid && $dipilih,
                'border-line bg-surface' => $isGrid && ! $dipilih,
                'flex shrink-0 items-center gap-1 self-end rounded-xl border border-line bg-surface p-1 sm:self-center' => ! $isGrid,
            ])>
                <button
                    type="button"
                    wire:click="ubahJumlah('{{ $kode }}', -1)"
                    @class([
                        'flex cursor-pointer items-center justify-center rounded-lg text-ink transition' => true,
                        'size-10 bg-surface hover:bg-surface-low' => $isGrid && $dipilih,
                        'size-10 bg-white shadow-2xs hover:bg-surface-low' => $isGrid && ! $dipilih,
                        'size-11 bg-white hover:bg-surface-low' => ! $isGrid,
                    ])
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
                    @class([
                        'flex cursor-pointer items-center justify-center rounded-lg text-ink transition' => true,
                        'size-10 bg-primary text-white hover:bg-primary-strong' => $isGrid,
                        'size-11 bg-white hover:bg-surface-low' => ! $isGrid,
                    ])
                    aria-label="{{ __('Tambah :produk', ['produk' => $produk['nama']]) }}"
                    data-test="tambah-{{ $kode }}"
                >
                    <flux:icon.plus variant="mini" class="size-4" />
                </button>
            </div>
        </div>
    @endforeach

    @error('keranjang')
        <span @class(['text-xs font-semibold text-danger', 'sm:col-span-2' => $isGrid]) role="alert" data-test="error-keranjang">{{ $message }}</span>
    @enderror
</div>
