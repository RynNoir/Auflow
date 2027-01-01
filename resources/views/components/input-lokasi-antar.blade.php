@props([
    'model' => 'lokasi_antar',
    'geolokasi' => false,
])

{{-- Tautan lokasi Google Maps (opsional) untuk kurir. Dengan `geolokasi`, tombol "Gunakan lokasi saya" mengisi tautan
     dari GPS perangkat; server tetap memvalidasi tautan (LokasiAntarService). --}}
<flux:field
    x-data="{
        memuat: false,
        galat: '',
        ambilLokasi() {
            if (! navigator.geolocation) {
                this.galat = @js(__('Browser ini tidak mendukung lokasi. Tempel tautan Google Maps saja.'));
                return;
            }

            this.memuat = true;
            this.galat = '';

            navigator.geolocation.getCurrentPosition(
                (posisi) => {
                    const lat = posisi.coords.latitude.toFixed(6);
                    const lng = posisi.coords.longitude.toFixed(6);
                    $wire.set(@js($model), `https://www.google.com/maps?q=${lat},${lng}`);
                    this.memuat = false;
                },
                (kesalahan) => {
                    this.memuat = false;
                    this.galat = kesalahan.code === 1
                        ? @js(__('Izin lokasi ditolak. Aktifkan izin lokasi di browser, atau tempel tautan Google Maps.'))
                        : @js(__('Lokasi tidak dapat diambil. Coba lagi, atau tempel tautan Google Maps.'));
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 },
            );
        },
    }"
    data-test="field-lokasi-antar"
>
    <flux:label for="{{ $model }}">
        {{ __('Lokasi di Google Maps') }} <span class="font-normal text-muted">({{ __('opsional') }})</span>
    </flux:label>
    <flux:description>{{ __('Membantu kurir menemukan alamat. Tempel tautan dari Google Maps atau pesan "Bagikan Lokasi" WhatsApp.') }}</flux:description>

    @if ($geolokasi)
        <div class="flex">
            <flux:button type="button" size="sm" icon="map-pin" x-on:click="ambilLokasi()" x-bind:disabled="memuat" data-test="btn-lokasi-saya">
                <span x-show="! memuat">{{ __('Gunakan lokasi saya') }}</span>
                <span x-show="memuat" x-cloak>{{ __('Mengambil lokasi…') }}</span>
            </flux:button>
        </div>
    @endif

    <flux:input
        id="{{ $model }}"
        wire:model="{{ $model }}"
        type="text"
        inputmode="url"
        placeholder="https://maps.app.goo.gl/..."
        data-test="input-lokasi-antar"
    />

    <p x-show="galat" x-text="galat" x-cloak class="text-sm text-danger" role="alert"></p>
    <flux:error name="{{ $model }}" />
</flux:field>
