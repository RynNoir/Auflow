@props([
    'judul',
    'deskripsi' => null,
    'heightClass' => 'h-64',
    'testId' => null,
    'adaData' => true,
    'pesanKosong' => __('Belum ada transaksi selesai pada periode ini.'),
])

<div
    {{ $attributes->merge(['class' => 'flex flex-col gap-4 rounded-2xl border border-line/60 bg-white p-5 shadow-card']) }}
    @if ($testId) data-test="{{ $testId }}" @endif
>
    <div class="flex flex-col gap-1">
        <flux:heading class="text-deep!">{{ $judul }}</flux:heading>
        @if ($deskripsi)
            <p class="text-xs text-muted">{{ $deskripsi }}</p>
        @endif
    </div>

    @if ($adaData)
        <div class="relative w-full {{ $heightClass }}">
            {{ $slot }}
        </div>
    @else
        <div class="flex w-full items-center justify-center rounded-xl border border-dashed border-line bg-surface/60 px-4 text-center {{ $heightClass }}">
            <p class="max-w-xs text-xs text-muted">{{ $pesanKosong }}</p>
        </div>
    @endif

    @isset($footer)
        <div class="border-t border-line/70 pt-3">
            {{ $footer }}
        </div>
    @endisset
</div>
