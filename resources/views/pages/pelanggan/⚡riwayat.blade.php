<?php

use App\Enums\MetodePembayaran;
use App\Enums\StatusTransaksi;
use App\Models\Pelanggan;
use App\Models\RiwayatStatus;
use App\Models\Transaksi;
use App\Services\DataPelangganService;
use App\Services\StatusPesananService;
use Carbon\CarbonInterface;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Pesanan Saya')]
#[Layout('layouts.pelanggan')]
class extends Component {
    /**
     * Tab aktif: 'aktif' untuk pesanan berjalan, 'riwayat' untuk pesanan selesai/batal.
     */
    #[Url]
    public string $tab = 'aktif';

    /**
     * Status modal pembatalan pesanan.
     */
    public bool $modalBatal = false;

    /**
     * ID pesanan yang akan dibatalkan.
     */
    public ?int $pesananBatalId = null;

    /**
     * Alasan pembatalan yang diisi pelanggan.
     */
    public string $alasanBatal = '';

    public function mount(): void
    {
        $this->authorizePelanggan();
        $this->normalkanTab();
    }

    public function hydrate(): void
    {
        $this->authorizePelanggan();
    }

    public function updatedTab(): void
    {
        $this->normalkanTab();
    }

    private function normalkanTab(): void
    {
        if (! in_array($this->tab, ['aktif', 'riwayat'], true)) {
            $this->tab = 'aktif';
        }
    }

    /**
     * Memastikan hanya akun pelanggan terautentikasi (guard 'pelanggan') yang dapat mengakses.
     */
    private function authorizePelanggan(): Pelanggan
    {
        /** @var Pelanggan|null $pelanggan */
        $pelanggan = Auth::guard('pelanggan')->user();

        abort_unless($pelanggan instanceof Pelanggan, 403);

        return $pelanggan;
    }

    /**
     * Mengambil pesanan aktif milik pelanggan (diproses, dijemput, diantar).
     *
     * @return Collection<int, Transaksi>
     */
    #[Computed]
    public function pesananAktif(): Collection
    {
        $pelanggan = $this->authorizePelanggan();

        return Transaksi::query()
            ->with(['cabang', 'kurir', 'riwayatStatus', 'detail'])
            ->terlihatOleh($pelanggan)
            ->whereIn('status', [
                StatusTransaksi::Diproses,
                StatusTransaksi::Dijemput,
                StatusTransaksi::Diantar,
            ])
            ->latest('id')
            ->get();
    }

    /**
     * Mengambil riwayat pesanan milik pelanggan (selesai, dibatalkan).
     *
     * @return Collection<int, Transaksi>
     */
    #[Computed]
    public function riwayatPesanan(): Collection
    {
        $pelanggan = $this->authorizePelanggan();

        return Transaksi::query()
            ->with(['cabang', 'kurir', 'riwayatStatus', 'detail'])
            ->terlihatOleh($pelanggan)
            ->whereIn('status', [
                StatusTransaksi::Selesai,
                StatusTransaksi::Dibatalkan,
            ])
            ->latest('id')
            ->get();
    }

    /**
     * Membuka modal konfirmasi pembatalan pesanan.
     */
    public function bukaModalBatal(int $pesananId): void
    {
        $pesanan = $this->pesananPelanggan($pesananId);

        if ($pesanan->status !== StatusTransaksi::Diproses) {
            Flux::toast(variant: 'danger', text: __('Pesanan hanya dapat dibatalkan saat masih berstatus Diproses.'));

            return;
        }

        $this->resetValidation();
        $this->pesananBatalId = $pesanan->id;
        $this->alasanBatal = '';
        $this->modalBatal = true;
    }

    /**
     * Memproses pembatalan pesanan oleh pelanggan.
     */
    public function simpanBatal(): void
    {
        $this->resetValidation();

        $pesanan = $this->pesananPelanggan((int) $this->pesananBatalId);

        $this->validate([
            'alasanBatal' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'alasanBatal.required' => __('Alasan pembatalan wajib diisi.'),
            'alasanBatal.min' => __('Alasan pembatalan minimal 3 karakter.'),
            'alasanBatal.max' => __('Alasan pembatalan maksimal 500 karakter.'),
        ]);

        try {
            app(StatusPesananService::class)->batalkan(
                $pesanan,
                $this->authorizePelanggan(),
                $this->alasanBatal
            );

            $idDibatalkan = $pesanan->id;
            $this->reset('modalBatal', 'pesananBatalId', 'alasanBatal');
            Flux::toast(variant: 'success', text: __('Pesanan #:id berhasil dibatalkan.', ['id' => $idDibatalkan]));
        } catch (ValidationException $e) {
            $this->addError('alasanBatal', $e->getMessage());
        }
    }

    /**
     * Mengambil model pesanan terisolasi pada pelanggan saat ini.
     */
    private function pesananPelanggan(int $pesananId): Transaksi
    {
        return Transaksi::query()
            ->terlihatOleh($this->authorizePelanggan())
            ->findOrFail($pesananId);
    }

    /**
     * Kode dan tautan WhatsApp untuk membuka pesanan yang dicatat depot; null bila tidak ada yang tersembunyi (US-33).
     *
     * @return array{kode: string, url: string}|null
     */
    #[Computed]
    public function konfirmasiNomor(): ?array
    {
        $pelanggan = $this->authorizePelanggan();
        $dataPelanggan = app(DataPelangganService::class);

        if (! $dataPelanggan->adaDataTersembunyi($pelanggan)) {
            return null;
        }

        $kode = $dataPelanggan->kodeKonfirmasi($pelanggan);
        $nomorDepot = preg_replace('/\D+/', '', (string) config('services.admin_whatsapp_number'));

        return [
            'kode' => $kode,
            'url' => 'https://wa.me/'.$nomorDepot.'?text='.rawurlencode("Halo Auflow, saya ingin mengonfirmasi nomor HP akun saya. Kode: {$kode}"),
        ];
    }

    /**
     * Format nilai nominal uang Rupiah.
     */
    public function rupiah(int $nominal): string
    {
        return 'Rp'.number_format($nominal, 0, ',', '.');
    }

    /**
     * Tautan WhatsApp manual (wa.me) untuk menghubungi depot terkait detail pesanan ini.
     */
    public function whatsappPesananUrl(Transaksi $pesanan): string
    {
        $cleanPhone = preg_replace('/\D+/', '', (string) config('services.admin_whatsapp_number', '6281200000000')) ?: '6281200000000';
        $cabangNama = $pesanan->cabang?->nama ?? __('Depot Auflow');
        $message = "Halo Admin Auflow ({$cabangNama}), saya ingin menanyakan Pesanan #{$pesanan->id} ({$pesanan->ringkasanGalon()} - {$pesanan->status->label()}).";

        return 'https://wa.me/'.$cleanPhone.'?text='.rawurlencode($message);
    }

    /**
     * Hitung status tahapan linimasa 4-langkah: 'done', 'current', atau 'pending'.
     *
     * @return array{key: string, label: string, deskripsi: string, state: 'done'|'current'|'pending', waktu: string|null}
     */
    public function statusLangkah(Transaksi $pesanan, string $langkah): array
    {
        $tahapan = ['diproses', 'dijemput', 'diantar', 'selesai'];
        $urutanStatus = array_flip($tahapan);

        $statusSekarang = $pesanan->status->value;
        $indexSekarang = $urutanStatus[$statusSekarang] ?? -1;
        $indexLangkah = $urutanStatus[$langkah] ?? 0;

        // Ambil riwayat status untuk langkah ini jika pernah tercatat
        $riwayat = $pesanan->riwayatStatus->firstWhere('status_baru.value', $langkah);
        $waktu = $riwayat instanceof RiwayatStatus ? $riwayat->created_at->translatedFormat('d M Y, H:i') : null;

        $deskripsi = match ($langkah) {
            'diproses' => __('Pesanan diterima depot'),
            'dijemput' => __('Kurir mengambil galon di depot'),
            'diantar' => __('Dalam perjalanan ke alamat Anda'),
            'selesai' => __('Galon tiba & transaksi selesai'),
            default => '',
        };

        $label = match ($langkah) {
            'diproses' => StatusTransaksi::Diproses->label(),
            'dijemput' => StatusTransaksi::Dijemput->label(),
            'diantar' => StatusTransaksi::Diantar->label(),
            'selesai' => StatusTransaksi::Selesai->label(),
            default => ucfirst($langkah),
        };

        if ($pesanan->status === StatusTransaksi::Dibatalkan) {
            $state = $riwayat instanceof RiwayatStatus ? 'done' : 'pending';
        } elseif ($indexSekarang > $indexLangkah) {
            $state = 'done';
        } elseif ($indexSekarang === $indexLangkah) {
            $state = 'current';
        } else {
            $state = 'pending';
        }

        return [
            'key' => $langkah,
            'label' => $label,
            'deskripsi' => $deskripsi,
            'state' => $state,
            'waktu' => $waktu,
        ];
    }
}; ?>

<div class="py-8 sm:py-12">
    <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">

        {{-- Header Halaman --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between mb-8">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full bg-primary-soft px-3 py-1 text-xs font-semibold text-primary mb-2">
                    <span class="size-2 rounded-full bg-primary"></span>
                    <span>{{ __('Pesanan Saya') }}</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight">
                    {{ __('Status & Riwayat Pesanan') }}
                </h1>
                <p class="mt-1 text-sm text-muted">
                    {{ __('Pantau proses pengantaran air galon Anda secara langsung tanpa perlu muat ulang.') }}
                </p>
            </div>

            <div class="shrink-0">
                <a
                    href="{{ route('pelanggan.pesan') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-primary-strong"
                    data-test="btn-pesan-baru"
                >
                    <flux:icon.plus variant="mini" class="size-4" />
                    <span>{{ __('Pesan Air Galon') }}</span>
                </a>
            </div>
        </div>

        @if ($this->konfirmasiNomor)
            <div class="mb-8 flex flex-col gap-4 rounded-2xl border border-info/20 bg-info-soft p-5 sm:flex-row sm:items-center sm:justify-between" data-test="konfirmasi-nomor">
                <div class="flex flex-col gap-1 text-sm text-ink">
                    <span class="font-bold">{{ __('Ada pesanan lama yang dicatat depot dengan nomor HP ini') }}</span>
                    <span>{{ __('Untuk menampilkannya, kirim kode berikut dari WhatsApp nomor ini. Kasir akan memeriksanya.') }}</span>
                    <span class="text-lg font-bold tracking-wider text-primary" data-test="kode-konfirmasi">{{ $this->konfirmasiNomor['kode'] }}</span>
                </div>
                <a href="{{ $this->konfirmasiNomor['url'] }}" target="_blank" rel="noopener noreferrer" data-test="tautan-konfirmasi"
                    class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl bg-primary px-4 text-sm font-semibold text-white transition hover:bg-primary-strong">
                    {{ __('Kirim Kode lewat WhatsApp') }}
                </a>
            </div>
        @endif

        {{-- Navigasi Tab: Pesanan Aktif vs Riwayat Selesai/Batal --}}
        <div class="glass-nav-group inline-flex flex-wrap items-center gap-1.5 rounded-full p-1.5 mb-8">
            <button
                type="button"
                wire:click="$set('tab', 'aktif')"
                class="inline-flex items-center gap-2 rounded-full py-2 px-4 text-sm font-semibold transition-all duration-200 cursor-pointer {{ $tab === 'aktif' ? 'glass-nav-pill-active' : 'text-muted hover:text-primary' }}"
                data-test="tab-aktif"
            >
                <flux:icon.arrow-path variant="mini" class="size-4 {{ $tab === 'aktif' && $this->pesananAktif->isNotEmpty() ? 'animate-spin text-primary' : '' }}" />
                <span>{{ __('Pesanan Aktif') }}</span>
                @if ($this->pesananAktif->isNotEmpty())
                    <span class="rounded-full bg-primary-soft px-2 py-0.5 text-xs font-bold text-primary">
                        {{ $this->pesananAktif->count() }}
                    </span>
                @endif
            </button>

            <button
                type="button"
                wire:click="$set('tab', 'riwayat')"
                class="inline-flex items-center gap-2 rounded-full py-2 px-4 text-sm font-semibold transition-all duration-200 cursor-pointer {{ $tab === 'riwayat' ? 'glass-nav-pill-active' : 'text-muted hover:text-primary' }}"
                data-test="tab-riwayat"
            >
                <flux:icon.clock variant="mini" class="size-4" />
                <span>{{ __('Riwayat Selesai') }}</span>
                @if ($this->riwayatPesanan->isNotEmpty())
                    <span class="rounded-full bg-surface-low px-2 py-0.5 text-xs font-medium text-muted">
                        {{ $this->riwayatPesanan->count() }}
                    </span>
                @endif
            </button>
        </div>

        {{-- ==================== TAB 1: PESANAN AKTIF ==================== --}}
        @if ($tab === 'aktif')
            {{-- Polling aktif selama ada pesanan berjalan (update otomatis tanpa reload) --}}
            <div
                @if ($this->pesananAktif->isNotEmpty()) wire:poll.5s @endif
                class="space-y-6"
                data-test="container-pesanan-aktif"
            >
                @forelse ($this->pesananAktif as $pesanan)
                    <div
                        wire:key="pesanan-aktif-{{ $pesanan->id }}"
                        class="glass-card rounded-[2rem] p-6 sm:p-8 transition duration-200 hover:shadow-xl"
                        data-test="kartu-pesanan-{{ $pesanan->id }}"
                    >
                        {{-- Baris Atas: Info Pesanan & Badge Status --}}
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between pb-6 border-b border-line/60">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-xs font-bold text-muted uppercase tracking-wider">
                                        {{ __('Pesanan') }} #{{ $pesanan->id }}
                                    </span>
                                    <span class="text-line">•</span>
                                    <span class="text-xs text-muted">
                                        {{ $pesanan->created_at->translatedFormat('d F Y, H:i') }}
                                    </span>
                                </div>
                                <h3 class="mt-1 text-lg font-bold text-ink flex items-center gap-2">
                                    <flux:icon.building-storefront variant="mini" class="size-5 text-primary shrink-0" />
                                    <span>{{ $pesanan->cabang->nama }}</span>
                                </h3>
                            </div>

                            <div class="flex items-center gap-2 self-start sm:self-center">
                                @php
                                    $badgeStyle = match ($pesanan->status) {
                                        StatusTransaksi::Diproses => 'bg-warning-soft text-warning border-warning/20',
                                        StatusTransaksi::Dijemput => 'bg-accent-soft text-accent border-accent/20',
                                        StatusTransaksi::Diantar => 'bg-primary-soft text-primary border-primary/20',
                                        default => 'bg-surface-low text-muted border-line',
                                    };
                                @endphp
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold border {{ $badgeStyle }}" data-test="badge-status-{{ $pesanan->id }}">
                                    <span class="size-2 rounded-full bg-current animate-pulse"></span>
                                    <span>{{ $pesanan->status->label() }}</span>
                                </span>
                            </div>
                        </div>

                        {{-- ==================== LINIMASA 4 TAHAP ==================== --}}
                        <div class="py-6 sm:py-8" data-test="linimasa-pesanan-{{ $pesanan->id }}">
                            <p class="text-xs font-bold uppercase tracking-wider text-muted mb-4">
                                {{ __('Tahapan Pengantaran') }}
                            </p>

                            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 relative">
                                @php
                                    $langkahList = ['diproses', 'dijemput', 'diantar', 'selesai'];
                                @endphp

                                @foreach ($langkahList as $idx => $langkahKey)
                                    @php
                                        $info = $this->statusLangkah($pesanan, $langkahKey);
                                    @endphp
                                    <div
                                        class="flex md:flex-col items-start gap-3 relative"
                                        data-test="langkah-{{ $langkahKey }}-{{ $pesanan->id }}"
                                    >
                                        {{-- Indikator Ikon Bulat --}}
                                        <div class="flex items-center gap-2">
                                            @if ($info['state'] === 'done')
                                                <div class="flex size-9 items-center justify-center rounded-full bg-primary text-white shadow-xs shrink-0">
                                                    <flux:icon.check variant="mini" class="size-5" />
                                                </div>
                                            @elseif ($info['state'] === 'current')
                                                <div class="flex size-9 items-center justify-center rounded-full bg-primary text-white ring-4 ring-primary-soft shadow-xs shrink-0">
                                                    <flux:icon.arrow-path variant="mini" class="size-5 animate-spin" />
                                                </div>
                                            @else
                                                <div class="flex size-9 items-center justify-center rounded-full border-2 border-line bg-surface-low text-muted/60 shrink-0">
                                                    <span class="text-xs font-bold">{{ $idx + 1 }}</span>
                                                </div>
                                            @endif
                                        </div>

                                        {{-- Teks Tahapan --}}
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-bold {{ $info['state'] === 'pending' ? 'text-muted' : ($info['state'] === 'current' ? 'text-primary' : 'text-ink') }}">
                                                {{ $info['label'] }}
                                            </p>
                                            <p class="text-[11px] text-muted leading-tight mt-0.5">
                                                {{ $info['deskripsi'] }}
                                            </p>
                                            @if ($info['waktu'])
                                                <p class="text-[10px] font-semibold text-primary mt-1.5 inline-flex items-center gap-1">
                                                    <flux:icon.clock variant="mini" class="size-3 shrink-0" />
                                                    <span>{{ $info['waktu'] }}</span>
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Rincian Informasi Kurir, Alamat, dan Pembayaran --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-6 border-t border-line/60 bg-surface/50 -mx-6 -mb-6 sm:-mx-8 sm:-mb-8 p-6 sm:p-8 rounded-b-3xl">
                            {{-- Info Kurir & Alamat --}}
                            <div class="space-y-3 text-xs">
                                <div class="flex items-start gap-2.5">
                                    <flux:icon.truck variant="mini" class="size-4 text-primary shrink-0 mt-0.5" />
                                    <div>
                                        <span class="text-muted block text-[11px]">{{ __('Kurir Pengantar') }}</span>
                                        @if ($pesanan->kurir)
                                            <span class="font-bold text-ink text-sm" data-test="nama-kurir-{{ $pesanan->id }}">
                                                {{ $pesanan->kurir->name }}
                                            </span>
                                        @else
                                            <span class="text-muted italic" data-test="kurir-menunggu-{{ $pesanan->id }}">
                                                {{ __('Menunggu penugasan kurir depot') }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-start gap-2.5">
                                    <flux:icon.map-pin variant="mini" class="size-4 text-primary shrink-0 mt-0.5" />
                                    <div>
                                        <span class="text-muted block text-[11px]">{{ __('Alamat Pengantaran') }}</span>
                                        <p class="font-medium text-ink leading-relaxed">
                                            {{ $pesanan->alamat_antar }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            {{-- Info Pesanan, Pembayaran, dan Tombol Aksi --}}
                            <div class="flex flex-col justify-between gap-4 text-xs">
                                <div class="space-y-2">
                                    <div class="flex justify-between items-center">
                                        <span class="text-muted">{{ __('Rincian Pesanan') }}</span>
                                        <x-rincian-item :transaksi="$pesanan" class="text-right font-bold text-ink" />
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <span class="text-muted">{{ __('Metode Pembayaran') }}</span>
                                        <span class="font-semibold text-ink inline-flex items-center gap-1">
                                            @if ($pesanan->metode_bayar === MetodePembayaran::Qr)
                                                <flux:icon.qr-code variant="mini" class="size-3.5 text-primary" />
                                            @else
                                                <flux:icon.banknotes variant="mini" class="size-3.5 text-success" />
                                            @endif
                                            <span>{{ $pesanan->metode_bayar->label() }}</span>
                                        </span>
                                    </div>
                                    <div class="flex justify-between items-center pt-2 border-t border-line/60">
                                        <span class="font-bold text-ink text-sm">{{ __('Total Tagihan') }}</span>
                                        <span class="text-base font-extrabold text-primary" data-test="total-harga-{{ $pesanan->id }}">
                                            {{ $this->rupiah($pesanan->total_harga) }}
                                        </span>
                                    </div>
                                </div>

                                {{-- Tombol Aksi Detail Pesanan --}}
                                <div class="pt-2 flex flex-wrap items-center justify-end gap-2">
                                    <a
                                        href="{{ $this->whatsappPesananUrl($pesanan) }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-primary/30 bg-white px-3.5 py-2 text-xs font-semibold text-primary shadow-2xs transition hover:bg-primary-soft/50"
                                        data-test="btn-wa-pesanan-{{ $pesanan->id }}"
                                    >
                                        <flux:icon.chat-bubble-left-right variant="mini" class="size-4" />
                                        <span>{{ __('Hubungi Depot via WhatsApp') }}</span>
                                    </a>

                                    @if ($pesanan->status === StatusTransaksi::Diproses)
                                        <button
                                            type="button"
                                            wire:click="bukaModalBatal({{ $pesanan->id }})"
                                            class="inline-flex items-center gap-1.5 rounded-xl border border-danger/30 bg-white px-3.5 py-2 text-xs font-semibold text-danger shadow-2xs transition hover:bg-danger-soft focus:outline-hidden focus:ring-2 focus:ring-danger focus:ring-offset-1 cursor-pointer"
                                            data-test="btn-buka-batal-{{ $pesanan->id }}"
                                        >
                                            <flux:icon.x-mark variant="mini" class="size-4" />
                                            <span>{{ __('Batalkan Pesanan') }}</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    {{-- Empty State jika tidak ada pesanan aktif --}}
                    <div class="rounded-3xl border border-line bg-white p-10 text-center shadow-xs" data-test="empty-pesanan-aktif">
                        <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-surface-low text-muted mb-4">
                            <flux:icon.inbox variant="mini" class="size-7" />
                        </div>
                        <h3 class="text-lg font-bold text-ink">
                            {{ __('Tidak Ada Pesanan Aktif') }}
                        </h3>
                        <p class="mt-1.5 text-xs text-muted max-w-md mx-auto">
                            {{ __('Saat ini Anda tidak memiliki pesanan yang sedang diproses atau diantar. Butuh pasokan air minum galon sekarang?') }}
                        </p>
                        <div class="mt-6">
                            <a
                                href="{{ route('pelanggan.pesan') }}"
                                class="inline-flex items-center gap-2 rounded-xl bg-primary px-5 py-3 text-sm font-bold text-white shadow-xs transition hover:bg-primary-strong"
                            >
                                <flux:icon.shopping-cart variant="mini" class="size-4" />
                                <span>{{ __('Pesan Air Galon Sekarang') }}</span>
                            </a>
                        </div>
                    </div>
                @endforelse
            </div>

        {{-- ==================== TAB 2: RIWAYAT SELESAI / DIBATALKAN ==================== --}}
        @else
            <div class="space-y-4" data-test="container-riwayat-pesanan">
                @forelse ($this->riwayatPesanan as $pesanan)
                    <div
                        wire:key="riwayat-pesanan-{{ $pesanan->id }}"
                        class="glass-card rounded-[2rem] p-5 sm:p-6 transition duration-200 hover:shadow-xl"
                        data-test="kartu-riwayat-{{ $pesanan->id }}"
                    >
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-line/60">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold text-ink">
                                        {{ __('Pesanan') }} #{{ $pesanan->id }}
                                    </span>
                                    <span class="text-line">•</span>
                                    <span class="text-xs text-muted">
                                        {{ $pesanan->created_at?->translatedFormat('d F Y, H:i') ?? $pesanan->tanggal->translatedFormat('d F Y') }}
                                    </span>
                                </div>
                                <p class="text-sm font-semibold text-ink mt-0.5">
                                    {{ $pesanan->cabang->nama }}
                                </p>
                            </div>

                            <div>
                                @if ($pesanan->status === StatusTransaksi::Selesai)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-success-soft px-3 py-1 text-xs font-bold text-success border border-success/20">
                                        <flux:icon.check variant="mini" class="size-3.5" />
                                        <span>{{ __('Selesai') }}</span>
                                    </span>
                                @elseif ($pesanan->status === StatusTransaksi::Dibatalkan)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-danger-soft px-3 py-1 text-xs font-bold text-danger border border-danger/20">
                                        <flux:icon.x-mark variant="mini" class="size-3.5" />
                                        <span>{{ __('Dibatalkan') }}</span>
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Rincian Singkat --}}
                        <div class="py-4 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                            <div>
                                <span class="text-muted block text-[11px]">{{ __('Jumlah & Total') }}</span>
                                <x-rincian-item :transaksi="$pesanan" class="font-bold text-ink" />
                                <span class="text-primary font-bold">({{ $this->rupiah($pesanan->total_harga) }})</span>
                            </div>

                            <div>
                                <span class="text-muted block text-[11px]">{{ __('Metode Pembayaran') }}</span>
                                <span class="font-medium text-ink">{{ $pesanan->metode_bayar->label() }}</span>
                            </div>

                            <div>
                                <span class="text-muted block text-[11px]">{{ __('Kurir') }}</span>
                                <span class="font-medium text-ink">
                                    {{ $pesanan->kurir?->name ?? '-' }}
                                </span>
                            </div>
                        </div>

                        {{-- Banner Alasan jika Dibatalkan --}}
                        @if ($pesanan->status === StatusTransaksi::Dibatalkan)
                            @php
                                $riwayatBatal = $pesanan->riwayatStatus->firstWhere('status_baru', StatusTransaksi::Dibatalkan);
                            @endphp
                            <div class="mt-2 rounded-xl bg-danger-soft p-3.5 border border-danger/20 text-xs text-danger space-y-1">
                                <div class="flex items-center gap-1.5 font-bold">
                                    <flux:icon.information-circle variant="mini" class="size-4 shrink-0" />
                                    <span>{{ __('Informasi Pembatalan') }}</span>
                                </div>
                                @if ($riwayatBatal)
                                    <p class="text-ink text-[11px]">
                                        <span class="text-muted">{{ __('Waktu:') }}</span>
                                        {{ $riwayatBatal->created_at->translatedFormat('d M Y, H:i') }}
                                        @if ($riwayatBatal->diubah_oleh_pelanggan)
                                            <span class="text-muted">({{ __('oleh Pelanggan') }})</span>
                                        @elseif ($riwayatBatal->diubah_oleh_staff)
                                            <span class="text-muted">({{ __('oleh Depot/Kasir') }})</span>
                                        @endif
                                    </p>
                                    @if ($riwayatBatal->catatan)
                                        <p class="text-ink text-[11px]">
                                            <span class="text-muted">{{ __('Alasan:') }}</span>
                                            <span class="font-medium italic">"{{ e($riwayatBatal->catatan) }}"</span>
                                        </p>
                                    @endif
                                @endif
                            </div>
                        @endif

                        {{-- Linimasa Audit Trail Lengkap & Tautan WhatsApp --}}
                        <div class="mt-4 pt-3 border-t border-line/60 flex flex-col gap-3">
                            <details class="group text-xs">
                                <summary class="flex items-center justify-between font-semibold text-muted hover:text-ink cursor-pointer list-none py-1">
                                    <span class="inline-flex items-center gap-1.5">
                                        <flux:icon.clock variant="mini" class="size-3.5 text-primary" />
                                        <span>{{ __('Lihat Linimasa Riwayat Perubahan Status') }}</span>
                                    </span>
                                    <flux:icon.chevron-down variant="mini" class="size-4 transition-transform group-open:rotate-180" />
                                </summary>
                                <div class="mt-3 pl-2 border-l-2 border-line space-y-2.5 py-1">
                                    @foreach ($pesanan->riwayatStatus as $riwayat)
                                        <div class="text-[11px]">
                                            <div class="flex items-center gap-2">
                                                <span class="font-bold text-ink">
                                                    {{ $riwayat->status_baru->label() }}
                                                </span>
                                                <span class="text-muted">
                                                    {{ $riwayat->created_at->translatedFormat('d M Y, H:i') }}
                                                </span>
                                            </div>
                                            @if ($riwayat->catatan)
                                                <p class="text-muted italic mt-0.5">
                                                    {{ e($riwayat->catatan) }}
                                                </p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </details>

                            <div class="flex justify-end">
                                <a
                                    href="{{ $this->whatsappPesananUrl($pesanan) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-primary/30 bg-white px-3 py-1.5 text-xs font-semibold text-primary shadow-2xs transition hover:bg-primary-soft/50"
                                    data-test="btn-wa-riwayat-{{ $pesanan->id }}"
                                >
                                    <flux:icon.chat-bubble-left-right variant="mini" class="size-3.5" />
                                    <span>{{ __('Hubungi Depot via WhatsApp') }}</span>
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="rounded-3xl border border-line bg-white p-10 text-center shadow-xs" data-test="empty-riwayat-pesanan">
                        <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-surface-low text-muted mb-4">
                            <flux:icon.archive-box variant="mini" class="size-7" />
                        </div>
                        <h3 class="text-lg font-bold text-ink">
                            {{ __('Belum Ada Riwayat Pesanan') }}
                        </h3>
                        <p class="mt-1.5 text-xs text-muted max-w-md mx-auto">
                            {{ __('Pesanan yang telah selesai diantar atau dibatalkan akan tercatat rapi di sini.') }}
                        </p>
                    </div>
                @endforelse
            </div>
        @endif

    </div>

    {{-- ==================== MODAL BATALKAN PESANAN ==================== --}}
    <flux:modal wire:model.self="modalBatal" class="w-full md:w-96">
        <form wire:submit="simpanBatal" class="flex flex-col gap-5">
            <div>
                <flux:heading size="lg">{{ __('Batalkan Pesanan') }}</flux:heading>
                <flux:text class="mt-1">
                    {{ __('Pesanan #:id akan dibatalkan. Berikan alasan pembatalan untuk depot kami.', ['id' => $pesananBatalId]) }}
                </flux:text>
            </div>

            <flux:field>
                <flux:label>{{ __('Alasan Pembatalan') }} <span class="text-danger">*</span></flux:label>
                <flux:textarea
                    wire:model="alasanBatal"
                    rows="3"
                    maxlength="500"
                    placeholder="{{ __('Contoh: Salah jumlah galon, ingin pesan ulang.') }}"
                    data-test="input-alasan-batal"
                />
                <flux:error name="alasanBatal" />
            </flux:field>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button type="button" variant="ghost">{{ __('Tutup') }}</flux:button>
                </flux:modal.close>
                <flux:button
                    type="submit"
                    variant="danger"
                    wire:loading.attr="disabled"
                    data-test="btn-konfirmasi-batal"
                >
                    <span wire:loading.remove>{{ __('Ya, Batalkan Pesanan') }}</span>
                    <span wire:loading>{{ __('Membatalkan...') }}</span>
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
