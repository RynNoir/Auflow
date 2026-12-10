{{-- Gambar QR statis cabang untuk ditunjukkan kurir kepada pembeli. --}}
@if ($urlQr)
    <img src="{{ $urlQr }}" alt="{{ __('QR pembayaran cabang') }}" class="mx-auto w-full max-w-56 rounded-xl border border-line bg-white p-2" data-test="qr-cabang">
@else
    <div class="rounded-xl bg-warning-soft p-4 text-sm text-warning" data-test="qr-kosong">
        {{ __('Gambar QR cabang belum tersedia. Hubungi Super Admin.') }}
    </div>
@endif
