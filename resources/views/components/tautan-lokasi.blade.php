@props(['url' => null])

{{-- Tombol membuka lokasi antar di Google Maps. Tautan sudah divalidasi domainnya saat disimpan (LokasiAntarService). --}}
@if (filled($url))
    <a
        href="{{ $url }}"
        target="_blank"
        rel="noopener noreferrer"
        {{ $attributes->class('inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-primary/30 bg-surface px-3 text-xs font-semibold text-primary transition hover:bg-primary hover:text-white') }}
        data-test="tautan-lokasi"
    >
        <flux:icon.map-pin variant="micro" class="size-4" />
        {{ __('Buka di Google Maps') }}
    </a>
@endif
