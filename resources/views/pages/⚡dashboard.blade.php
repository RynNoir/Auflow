<?php

use App\Enums\Kanal;
use App\Models\Cabang;
use App\Models\Transaksi;
use App\Services\DashboardChartService;
use App\Services\PenjualanProdukService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Dasbor')] class extends Component {
    /**
     * Periode ringkasan: `hari_ini` atau `bulan_ini`.
     */
    #[Url]
    public string $periode = 'hari_ini';

    public function mount(): void
    {
        $this->normalizePeriode();
    }

    public function updatedPeriode(): void
    {
        $this->normalizePeriode();
    }

    #[Computed]
    public function isSuperAdmin(): bool
    {
        return (bool) Auth::user()?->isSuperAdmin();
    }

    /**
     * Ringkasan lintas cabang (US-04). Hanya dihitung untuk Super Admin; peran lain tidak pernah menerima angka cabang lain.
     *
     * @return array{
     *     periodeLabel: string,
     *     totalPendapatan: int,
     *     totalTransaksi: int,
     *     perKanal: list<array{kanal: Kanal, jumlah: int, isiUlang: int, galonBaru: int, pendapatan: int, persen: int}>,
     *     perProduk: list<array{produk: string, nama: string, jumlah: int, pendapatan: int}>,
     *     perCabang: list<array{id: int, nama: string, aktif: bool, kanal: array<string, array{jumlah: int, pendapatan: int}>, jumlah: int, pendapatan: int}>,
     *     grafik: array{
     *         trenHarian: array{labels: list<string>, pendapatan: list<int>, jumlahTransaksi: list<int>, adaData: bool},
     *         distribusiKanal: array{labels: list<string>, jumlah: list<int>, pendapatan: list<int>, persen: list<int>, warna: list<string>, totalTransaksi: int, items: list<array{label: string, jumlah: int, pendapatan: int, persen: int, warna: string}>, adaData: bool},
     *         perbandinganCabang: array{labels: list<string>, pendapatan: list<int>, jumlah: list<int>, adaData: bool}
     *     }
     * }|null
     */
    #[Computed]
    public function ringkasan(): ?array
    {
        if (! $this->isSuperAdmin) {
            return null;
        }

        [$dari, $sampai] = $this->rentangTanggal();
        $baris = Transaksi::ringkasanPerCabangDanKanal($dari, $sampai);

        $penjualanProduk = app(PenjualanProdukService::class);
        $perProduk = $penjualanProduk->perProduk($dari, $sampai);

        $totalPendapatan = (int) $baris->sum('pendapatan');

        $perKanal = [];
        foreach (Kanal::cases() as $kanal) {
            $milikKanal = $baris->where('jenis_kanal', $kanal);
            $pendapatan = (int) $milikKanal->sum('pendapatan');

            $perKanal[] = [
                'kanal' => $kanal,
                'jumlah' => (int) $milikKanal->sum('jumlah_transaksi'),
                ...$penjualanProduk->pisahGalon($perProduk->where('kanal', $kanal)),
                'pendapatan' => $pendapatan,
                'persen' => $totalPendapatan > 0 ? (int) round($pendapatan / $totalPendapatan * 100) : 0,
            ];
        }

        $perCabang = Cabang::query()
            ->orderBy('nama')
            ->get(['id', 'nama', 'is_active'])
            ->map(function (Cabang $cabang) use ($baris): array {
                $milikCabang = $baris->where('cabang_id', $cabang->id);
                $kanal = [];

                foreach (Kanal::cases() as $item) {
                    $sel = $milikCabang->firstWhere('jenis_kanal', $item);
                    $kanal[$item->value] = [
                        'jumlah' => $sel['jumlah_transaksi'] ?? 0,
                        'pendapatan' => $sel['pendapatan'] ?? 0,
                    ];
                }

                return [
                    'id' => $cabang->id,
                    'nama' => $cabang->nama,
                    'aktif' => $cabang->is_active,
                    'kanal' => $kanal,
                    'jumlah' => (int) $milikCabang->sum('jumlah_transaksi'),
                    'pendapatan' => (int) $milikCabang->sum('pendapatan'),
                ];
            })
            ->values()
            ->all();

        $chartService = app(DashboardChartService::class);

        return [
            'periodeLabel' => $this->labelPeriode($dari, $sampai),
            'totalPendapatan' => $totalPendapatan,
            'totalTransaksi' => (int) $baris->sum('jumlah_transaksi'),
            'perKanal' => $perKanal,
            'perProduk' => $penjualanProduk->daftarProduk($perProduk),
            'perCabang' => $perCabang,
            'grafik' => [
                'trenHarian' => $chartService->trenHarian($dari, $sampai),
                'distribusiKanal' => $chartService->distribusiKanal($perKanal),
                'perbandinganCabang' => $chartService->perbandinganCabang($perCabang),
            ],
        ];
    }

    public function rupiah(int $nilai): string
    {
        return 'Rp'.number_format($nilai, 0, ',', '.');
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function rentangTanggal(): array
    {
        $hariIni = CarbonImmutable::today();

        return $this->periode === 'bulan_ini'
            ? [$hariIni->startOfMonth(), $hariIni]
            : [$hariIni, $hariIni];
    }

    private function labelPeriode(CarbonImmutable $dari, CarbonImmutable $sampai): string
    {
        return $dari->equalTo($sampai)
            ? __('Hari ini, :tanggal', ['tanggal' => $sampai->translatedFormat('j F Y')])
            : __(':dari – :sampai', ['dari' => $dari->translatedFormat('j F'), 'sampai' => $sampai->translatedFormat('j F Y')]);
    }

    private function normalizePeriode(): void
    {
        if (! in_array($this->periode, ['hari_ini', 'bulan_ini'], true)) {
            $this->periode = 'hari_ini';
        }
    }
}; ?>

<section class="flex w-full flex-col gap-6">
    @if ($this->ringkasan === null)
        @php
            $currentUser = auth()->user();
            $cabang = $currentUser?->cabang;
            $canOpen = $currentUser?->role === \App\Enums\Role::AdminCabang && $cabang !== null && $cabang->is_active;
        @endphp
        @if ($canOpen)
            <livewire:pages::dashboard-cabang :cabang="$cabang" />
        @else
            <div class="flex flex-col gap-2 rounded-2xl bg-white p-6 shadow-card" data-test="dashboard-cabang-placeholder">
                <span class="text-xs font-semibold uppercase tracking-wider text-primary">{{ __('Dasbor') }}</span>
                <flux:heading size="xl" level="1" class="text-deep!">{{ __('Ringkasan cabang Anda') }}</flux:heading>
                <flux:text class="text-muted!" data-test="pesan-cabang-tidak-aktif">
                    {{ __('Akun belum terhubung ke cabang aktif atau tidak memiliki akses ringkasan dasbor.') }}
                </flux:text>
            </div>
        @endif
    @else
        @php
            $ringkasan = $this->ringkasan;
        @endphp

        {{-- Header halaman --}}
        <div class="flex flex-col gap-4 rounded-2xl bg-white p-6 shadow-card md:flex-row md:items-end md:justify-between">
            <div class="flex flex-col gap-1">
                <span class="text-xs font-semibold uppercase tracking-wider text-primary">{{ __('Monitoring seluruh cabang') }}</span>
                <flux:heading size="xl" level="1" class="text-deep!">{{ __('Dasbor Super Admin') }}</flux:heading>
                <flux:text class="text-muted!">
                    {{ __('Pendapatan dan transaksi selesai (walk-in, COD yang sudah diantar dan dibayar, canvassing yang pembayarannya sudah dipastikan sesuai oleh Kasir).') }}
                    <span class="font-medium text-ink" data-test="periode-label">{{ $ringkasan['periodeLabel'] }}</span>
                </flux:text>
            </div>

            <flux:radio.group wire:model.live="periode" variant="segmented" :label="__('Periode')" class="md:w-64">
                <flux:radio value="hari_ini" :label="__('Hari ini')" />
                <flux:radio value="bulan_ini" :label="__('Bulan ini')" />
            </flux:radio.group>
        </div>

        <div class="flex items-center gap-2 text-sm text-muted" wire:loading.flex wire:target="periode" role="status">
            <flux:icon.arrow-path variant="mini" class="animate-spin" />
            {{ __('Memuat ringkasan…') }}
        </div>

        <div class="flex flex-col gap-6" wire:loading.class="opacity-50" wire:target="periode">
            {{-- Stat card --}}
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="flex items-start justify-between gap-3 rounded-2xl bg-white p-5 shadow-card">
                    <div class="flex flex-col gap-1">
                        <span class="text-sm text-muted">{{ __('Total pendapatan') }}</span>
                        <span class="text-2xl font-bold text-primary" data-test="total-pendapatan">{{ $this->rupiah($ringkasan['totalPendapatan']) }}</span>
                    </div>
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary"><flux:icon.banknotes variant="mini" /></span>
                </div>
                <div class="flex items-start justify-between gap-3 rounded-2xl bg-white p-5 shadow-card">
                    <div class="flex flex-col gap-1">
                        <span class="text-sm text-muted">{{ __('Transaksi selesai') }}</span>
                        <span class="text-2xl font-bold text-ink" data-test="total-transaksi">{{ number_format($ringkasan['totalTransaksi'], 0, ',', '.') }}</span>
                        <span class="text-xs text-muted">{{ __('Pesanan yang masih berjalan atau dibatalkan tidak dihitung') }}</span>
                    </div>
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary"><flux:icon.receipt-percent variant="mini" /></span>
                </div>
                <div class="flex items-start justify-between gap-3 rounded-2xl bg-white p-5 shadow-card">
                    <div class="flex flex-col gap-1">
                        <span class="text-sm text-muted">{{ __('Cabang terpantau') }}</span>
                        <span class="text-2xl font-bold text-ink" data-test="jumlah-cabang">{{ count($ringkasan['perCabang']) }}</span>
                    </div>
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary"><flux:icon.building-storefront variant="mini" /></span>
                </div>
            </div>

            @if ($ringkasan['totalTransaksi'] === 0)
                <div class="flex flex-col gap-1 rounded-2xl bg-white p-6 text-center shadow-card" data-test="dashboard-empty">
                    <flux:heading>{{ __('Belum ada transaksi selesai pada periode ini') }}</flux:heading>
                    <flux:text class="text-muted!">{{ __('Data muncul setelah transaksi walk-in, COD, dan canvassing mulai dicatat dan diselesaikan.') }}</flux:text>
                </div>
            @endif

            {{-- Visualisasi Grafik (Super Admin) --}}
            @php
                $grafik = $ringkasan['grafik'];
                $kunciGrafik = $periode.'-'.$ringkasan['totalTransaksi'].'-'.$ringkasan['totalPendapatan'];
            @endphp
            <div class="grid gap-6 lg:grid-cols-3" data-test="bagian-grafik-super-admin">
                <x-dashboard-chart-card
                    class="lg:col-span-2"
                    :judul="__('Tren Pendapatan')"
                    :deskripsi="$periode === 'bulan_ini' ? __('Perkembangan pendapatan harian dari transaksi selesai bulan ini.') : __('Pendapatan transaksi selesai untuk hari ini.')"
                    :ada-data="$grafik['trenHarian']['adaData']"
                    test-id="grafik-tren-pendapatan"
                >
                    <div
                        wire:key="sa-tren-pendapatan-{{ $kunciGrafik }}"
                        x-data="auflowChart(@js([
                            'kind' => 'revenue-trend',
                            'labels' => $grafik['trenHarian']['labels'],
                            'values' => $grafik['trenHarian']['pendapatan'],
                        ]))"
                        class="h-full w-full"
                    >
                        <canvas x-ref="canvas" aria-label="{{ __('Grafik tren pendapatan') }}"></canvas>
                    </div>
                </x-dashboard-chart-card>

                <x-dashboard-chart-card
                    class="lg:col-span-1"
                    :judul="__('Transaksi per Jenis Layanan')"
                    :deskripsi="__('Perbandingan jumlah dan persentase transaksi selesai tiap kanal.')"
                    :ada-data="$grafik['distribusiKanal']['adaData']"
                    height-class="h-48"
                    test-id="grafik-jenis-layanan"
                >
                    <div
                        wire:key="sa-jenis-layanan-{{ $kunciGrafik }}"
                        x-data="auflowChart(@js([
                            'kind' => 'service-doughnut',
                            'labels' => $grafik['distribusiKanal']['labels'],
                            'values' => $grafik['distribusiKanal']['jumlah'],
                            'revenues' => $grafik['distribusiKanal']['pendapatan'],
                            'percentages' => $grafik['distribusiKanal']['persen'],
                            'colors' => $grafik['distribusiKanal']['warna'],
                        ]))"
                        class="h-full w-full"
                    >
                        <canvas x-ref="canvas" aria-label="{{ __('Grafik transaksi berdasarkan jenis layanan') }}"></canvas>
                    </div>

                    <x-slot:footer>
                        <ul class="flex flex-col gap-2 text-xs">
                            @foreach ($grafik['distribusiKanal']['items'] as $layanan)
                                <li class="flex items-center justify-between gap-2">
                                    <span class="flex items-center gap-2 text-ink">
                                        <span class="size-2.5 shrink-0 rounded-full" style="background-color: {{ $layanan['warna'] }}"></span>
                                        <span class="font-medium">{{ $layanan['label'] }}</span>
                                    </span>
                                    <span class="font-semibold text-muted">
                                        {{ __(':count trx', ['count' => number_format($layanan['jumlah'], 0, ',', '.')]) }} · {{ $layanan['persen'] }}%
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </x-slot:footer>
                </x-dashboard-chart-card>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <x-dashboard-chart-card
                    :judul="__('Perbandingan Pendapatan Antar Cabang')"
                    :deskripsi="__('Total pendapatan dari transaksi selesai di setiap cabang pada periode terpilih.')"
                    :ada-data="$grafik['perbandinganCabang']['adaData']"
                    test-id="grafik-perbandingan-cabang"
                >
                    <div
                        wire:key="sa-perbandingan-cabang-{{ $kunciGrafik }}"
                        x-data="auflowChart(@js([
                            'kind' => 'branch-comparison',
                            'labels' => $grafik['perbandinganCabang']['labels'],
                            'values' => $grafik['perbandinganCabang']['pendapatan'],
                            'counts' => $grafik['perbandinganCabang']['jumlah'],
                        ]))"
                        class="h-full w-full"
                    >
                        <canvas x-ref="canvas" aria-label="{{ __('Grafik perbandingan pendapatan antar cabang') }}"></canvas>
                    </div>
                </x-dashboard-chart-card>

                <x-dashboard-chart-card
                    :judul="__('Jumlah Transaksi Harian')"
                    :deskripsi="$periode === 'bulan_ini' ? __('Jumlah transaksi selesai per hari sepanjang bulan berjalan.') : __('Total transaksi selesai pada hari ini.')"
                    :ada-data="$grafik['trenHarian']['adaData']"
                    test-id="grafik-jumlah-transaksi"
                >
                    <div
                        wire:key="sa-jumlah-transaksi-{{ $kunciGrafik }}"
                        x-data="auflowChart(@js([
                            'kind' => 'transaction-count',
                            'labels' => $grafik['trenHarian']['labels'],
                            'values' => $grafik['trenHarian']['jumlahTransaksi'],
                        ]))"
                        class="h-full w-full"
                    >
                        <canvas x-ref="canvas" aria-label="{{ __('Grafik jumlah transaksi harian') }}"></canvas>
                    </div>
                </x-dashboard-chart-card>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                {{-- Komposisi per kanal --}}
                <div class="flex flex-col gap-4 rounded-2xl bg-white p-5 shadow-card lg:col-span-1">
                    <flux:heading>{{ __('Per kanal') }}</flux:heading>
                    <ul class="flex flex-col gap-4">
                        @foreach ($ringkasan['perKanal'] as $item)
                            <li wire:key="kanal-{{ $item['kanal']->value }}" class="flex flex-col gap-1.5" data-test="kanal-{{ $item['kanal']->value }}">
                                <div class="flex items-baseline justify-between gap-2 text-sm">
                                    <span class="font-medium text-ink">{{ $item['kanal']->label() }}</span>
                                    <span class="font-semibold text-ink">{{ $this->rupiah($item['pendapatan']) }}</span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-surface-low" aria-hidden="true">
                                    <div class="h-full rounded-full bg-brand" style="width: {{ $item['persen'] }}%"></div>
                                </div>
                                <span class="text-xs text-muted">
                                    {{ __(':count transaksi', ['count' => number_format($item['jumlah'], 0, ',', '.')]) }}
                                    · <x-jumlah-galon :isi-ulang="$item['isiUlang']" :galon-baru="$item['galonBaru']" />
                                    · {{ $item['persen'] }}% {{ __('dari pendapatan') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Rincian per cabang --}}
                <div class="flex flex-col gap-4 rounded-2xl bg-white p-5 shadow-card lg:col-span-2">
                    <flux:heading>{{ __('Per cabang') }}</flux:heading>

                    @if (count($ringkasan['perCabang']) === 0)
                        <flux:text class="text-muted!">{{ __('Belum ada data cabang. Tambahkan cabang terlebih dahulu.') }}</flux:text>
                    @else
                        {{-- Desktop: tabel --}}
                        <div class="hidden overflow-x-auto md:block">
                            <table class="w-full text-sm" data-test="tabel-cabang">
                                <thead>
                                    <tr class="bg-surface-low text-left text-xs font-semibold uppercase tracking-wider text-muted">
                                        <th scope="col" class="rounded-l-lg px-3 py-2">{{ __('Cabang') }}</th>
                                        @foreach (\App\Enums\Kanal::cases() as $kanal)
                                            <th scope="col" class="px-3 py-2 text-right">{{ $kanal->label() }}</th>
                                        @endforeach
                                        <th scope="col" class="rounded-r-lg px-3 py-2 text-right">{{ __('Total') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach ($ringkasan['perCabang'] as $cabang)
                                        <tr wire:key="cabang-{{ $cabang['id'] }}">
                                            <th scope="row" class="px-3 py-3 text-left font-semibold text-ink">
                                                {{ $cabang['nama'] }}
                                                @unless ($cabang['aktif'])
                                                    <span class="ms-1 rounded-full bg-surface-low px-2 py-0.5 text-xs font-medium text-muted">{{ __('Nonaktif') }}</span>
                                                @endunless
                                            </th>
                                            @foreach ($cabang['kanal'] as $nilai)
                                                <td class="px-3 py-3 text-right">
                                                    <span class="block text-ink">{{ $this->rupiah($nilai['pendapatan']) }}</span>
                                                    <span class="block text-xs text-muted">{{ __(':count transaksi', ['count' => $nilai['jumlah']]) }}</span>
                                                </td>
                                            @endforeach
                                            <td class="px-3 py-3 text-right">
                                                <span class="block font-semibold text-primary">{{ $this->rupiah($cabang['pendapatan']) }}</span>
                                                <span class="block text-xs text-muted">{{ __(':count transaksi', ['count' => $cabang['jumlah']]) }}</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Ponsel: kartu --}}
                        <ul class="flex flex-col gap-3 md:hidden">
                            @foreach ($ringkasan['perCabang'] as $cabang)
                                <li wire:key="cabang-kartu-{{ $cabang['id'] }}" class="flex flex-col gap-2 rounded-xl bg-surface p-4">
                                    <div class="flex items-baseline justify-between gap-2">
                                        <span class="font-semibold text-ink">{{ $cabang['nama'] }}</span>
                                        <span class="font-semibold text-primary">{{ $this->rupiah($cabang['pendapatan']) }}</span>
                                    </div>
                                    <dl class="grid grid-cols-3 gap-2 text-xs">
                                        @foreach (\App\Enums\Kanal::cases() as $kanal)
                                            <div>
                                                <dt class="text-muted">{{ $kanal->label() }}</dt>
                                                <dd class="font-medium text-ink">{{ $cabang['kanal'][$kanal->value]['jumlah'] }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <x-produk-terjual :produk="$ringkasan['perProduk']" />
        </div>
    @endif
</section>
