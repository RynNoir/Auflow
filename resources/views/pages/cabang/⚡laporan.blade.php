<?php

use App\Enums\Kanal;
use App\Enums\Role;
use App\Models\Cabang;
use App\Models\User;
use App\Services\LaporanPenjualanService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Laporan Penjualan')] class extends Component {
    /**
     * Periode laporan: `harian`, `mingguan`, atau `bulanan`.
     */
    #[Url]
    public string $periode = LaporanPenjualanService::PERIODE_HARIAN;

    /**
     * Tanggal acuan laporan dalam format `Y-m-d`.
     */
    #[Url]
    public string $tanggal = '';

    /**
     * Filter cabang khusus Super Admin; string kosong berarti gabungan seluruh cabang.
     */
    #[Url(as: 'cabang')]
    public string $cabangFilter = '';

    public function mount(): void
    {
        $this->authorizeAkses();
        $this->normalkanInput();
    }

    public function hydrate(): void
    {
        $this->authorizeAkses();
        $this->normalkanInput();
    }

    public function updatedPeriode(): void
    {
        $this->normalkanInput();
        $this->resetCacheLaporan();
    }

    public function updatedTanggal(): void
    {
        $this->normalkanInput();
        $this->resetCacheLaporan();
    }

    public function updatedCabangFilter(): void
    {
        $this->normalkanInput();
        $this->resetCacheLaporan();
    }

    public function periodeSebelumnya(): void
    {
        $acuan = $this->tanggalAcuan();

        $berikut = match ($this->periode) {
            LaporanPenjualanService::PERIODE_MINGGUAN => $acuan->subWeek(),
            LaporanPenjualanService::PERIODE_BULANAN => $acuan->subMonthNoOverflow(),
            default => $acuan->subDay(),
        };

        $this->tanggal = $berikut->toDateString();
        $this->resetCacheLaporan();
    }

    public function periodeBerikutnya(): void
    {
        if (! $this->bisaKePeriodeBerikutnya) {
            return;
        }

        $acuan = $this->tanggalAcuan();
        $hariIni = CarbonImmutable::today();

        $berikut = match ($this->periode) {
            LaporanPenjualanService::PERIODE_MINGGUAN => $acuan->addWeek(),
            LaporanPenjualanService::PERIODE_BULANAN => $acuan->addMonthNoOverflow(),
            default => $acuan->addDay(),
        };

        $this->tanggal = $berikut->greaterThan($hariIni) ? $hariIni->toDateString() : $berikut->toDateString();
        $this->resetCacheLaporan();
    }

    #[Computed]
    public function isSuperAdmin(): bool
    {
        return $this->penggunaAktif()->isSuperAdmin();
    }

    #[Computed]
    public function cabangAktif(): bool
    {
        $user = $this->penggunaAktif();

        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->cabang_id !== null && (bool) $user->cabang?->is_active;
    }

    /**
     * @return Collection<int, Cabang>
     */
    #[Computed]
    public function daftarCabang(): Collection
    {
        if (! $this->isSuperAdmin) {
            return new Collection;
        }

        return Cabang::query()->orderBy('nama')->get(['id', 'nama', 'is_active']);
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    #[Computed]
    public function rentang(): array
    {
        return app(LaporanPenjualanService::class)->rentangPeriode($this->periode, $this->tanggalAcuan());
    }

    #[Computed]
    public function labelPeriode(): string
    {
        [$dari, $sampai] = $this->rentang;

        return app(LaporanPenjualanService::class)->labelPeriode($this->periode, $dari, $sampai);
    }

    #[Computed]
    public function bisaKePeriodeBerikutnya(): bool
    {
        [$dari] = $this->rentang;
        $hariIni = CarbonImmutable::today();

        return match ($this->periode) {
            LaporanPenjualanService::PERIODE_MINGGUAN => $dari->addWeek()->lessThanOrEqualTo($hariIni),
            LaporanPenjualanService::PERIODE_BULANAN => $dari->startOfMonth()->lessThan($hariIni->startOfMonth()),
            default => $dari->lessThan($hariIni),
        };
    }

    /**
     * @return array{
     *     ringkasan: array{totalPendapatan: int, totalTransaksi: int, totalGalon: int, totalGalonBaru: int, totalPengeluaran: int, selisih: int},
     *     perKanal: list<array{kanal: Kanal, jumlahTransaksi: int, jumlahGalon: int, jumlahGalonBaru: int, pendapatan: int, persenPendapatan: int}>,
     *     perProduk: list<array{produk: string, nama: string, jumlah: int, pendapatan: int}>,
     *     pengeluaranPerKategori: list<array{kode: string, label: string, jumlahCatatan: int, total: int}>,
     *     perCabang: list<array{id: int, nama: string, aktif: bool, jumlahTransaksi: int, jumlahGalon: int, pendapatan: int, pengeluaran: int, selisih: int, kanal: array<string, array{jumlah: int, pendapatan: int}>}>,
     *     rekapHarian: list<array{tanggal: CarbonImmutable, jumlahTransaksi: int, jumlahGalon: int, jumlahGalonBaru: int, pendapatan: int, pengeluaran: int, selisih: int}>,
     *     rekapKurir: list<array{kurirId: int, nama: string, cabangNama: string, aktif: bool, antaranSelesai: int, antaranDibatalkan: int, galonTerantar: int, galonBaruTerantar: int, setoranTunaiCod: int}>
     * }|null
     */
    #[Computed]
    public function laporan(): ?array
    {
        if (! $this->cabangAktif) {
            return null;
        }

        [$dari, $sampai] = $this->rentang;

        return app(LaporanPenjualanService::class)->buatLaporan($dari, $sampai, $this->cabangEfektifId());
    }

    public function rupiah(int $nilai): string
    {
        return 'Rp'.number_format($nilai, 0, ',', '.');
    }

    public function rupiahSelisih(int $nilai): string
    {
        if ($nilai < 0) {
            return '-Rp'.number_format(abs($nilai), 0, ',', '.');
        }

        return 'Rp'.number_format($nilai, 0, ',', '.');
    }

    /**
     * Hanya Super Admin aktif dan Admin Cabang aktif yang boleh mengakses laporan.
     */
    private function authorizeAkses(): void
    {
        $user = Auth::user();

        abort_unless(
            $user instanceof User
            && $user->is_active
            && ($user->role === Role::SuperAdmin || $user->role === Role::AdminCabang),
            403,
        );
    }

    private function penggunaAktif(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    /**
     * Admin Cabang selalu terkunci ke `cabang_id` miliknya; parameter browser diabaikan.
     */
    private function cabangEfektifId(): ?int
    {
        $user = $this->penggunaAktif();

        if (! $user->isSuperAdmin()) {
            return $user->cabang_id;
        }

        return $this->cabangFilter !== '' ? (int) $this->cabangFilter : null;
    }

    private function tanggalAcuan(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->tanggal) ?: CarbonImmutable::today();
    }

    private function normalkanInput(): void
    {
        $periodeSah = [
            LaporanPenjualanService::PERIODE_HARIAN,
            LaporanPenjualanService::PERIODE_MINGGUAN,
            LaporanPenjualanService::PERIODE_BULANAN,
        ];

        if (! in_array($this->periode, $periodeSah, true)) {
            $this->periode = LaporanPenjualanService::PERIODE_HARIAN;
        }

        $hariIni = CarbonImmutable::today();
        $validTanggal = preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->tanggal) === 1
            ? CarbonImmutable::createFromFormat('!Y-m-d', $this->tanggal)
            : false;

        if ($validTanggal === false || $validTanggal->toDateString() !== $this->tanggal || $validTanggal->greaterThan($hariIni)) {
            $this->tanggal = $hariIni->toDateString();
        }

        if (! $this->isSuperAdmin) {
            $this->cabangFilter = '';

            return;
        }

        if ($this->cabangFilter !== '') {
            $idSah = ctype_digit($this->cabangFilter)
                && $this->daftarCabang->contains('id', (int) $this->cabangFilter);

            if (! $idSah) {
                $this->cabangFilter = '';
            }
        }
    }

    private function resetCacheLaporan(): void
    {
        unset($this->rentang, $this->labelPeriode, $this->bisaKePeriodeBerikutnya, $this->laporan);
    }
}; ?>

<section class="flex w-full flex-col gap-6">
    @php($laporan = $this->laporan)

    {{-- Header Halaman --}}
    <div class="flex flex-col gap-4 rounded-2xl bg-white p-6 shadow-card lg:flex-row lg:items-end lg:justify-between">
        <div class="flex flex-col gap-1">
            <span class="text-xs font-semibold uppercase tracking-wider text-primary">{{ __('Laporan & rekap') }}</span>
            <flux:heading size="xl" level="1" class="text-deep!">
                {{ $this->isSuperAdmin ? __('Laporan Penjualan Gabungan') : __('Laporan Penjualan Cabang') }}
            </flux:heading>
            <flux:text class="text-muted!">
                @if ($this->isSuperAdmin)
                    {{ __('Pendapatan transaksi selesai (walk-in, COD selesai, canvassing yang pembayarannya sesuai), pengeluaran, selisih, dan rekap kurir lintas cabang.') }}
                @else
                    {{ __('Rekap pendapatan, pengeluaran depot, selisih, dan kinerja kurir :cabang.', ['cabang' => auth()->user()?->cabang?->nama ?? '-']) }}
                @endif
            </flux:text>
        </div>

        @if ($this->cabangAktif)
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @if ($this->isSuperAdmin)
                    <div class="min-w-48">
                        <flux:select wire:model.live="cabangFilter" :label="__('Cabang')" data-test="filter-cabang">
                            <flux:select.option value="">{{ __('Semua cabang') }}</flux:select.option>
                            @foreach ($this->daftarCabang as $cabang)
                                <flux:select.option wire:key="opsi-cabang-{{ $cabang->id }}" :value="(string) $cabang->id">
                                    {{ $cabang->nama }}
                                </flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                @endif

                <flux:radio.group wire:model.live="periode" variant="segmented" :label="__('Periode')" data-test="filter-periode">
                    <flux:radio value="harian" :label="__('Harian')" />
                    <flux:radio value="mingguan" :label="__('Mingguan')" />
                    <flux:radio value="bulanan" :label="__('Bulanan')" />
                </flux:radio.group>
            </div>
        @endif
    </div>

    @if (! $this->cabangAktif || $laporan === null)
        <div class="flex items-start gap-3 rounded-2xl border border-danger/20 bg-danger-soft p-5 text-danger" role="alert" data-test="alert-cabang-nonaktif">
            <flux:icon.exclamation-triangle variant="mini" class="mt-0.5 size-5 shrink-0" />
            <div class="text-sm">
                <span class="block font-bold">{{ __('Cabang tidak aktif') }}</span>
                <span>{{ __('Laporan penjualan cabang belum tersedia sampai cabang Anda terhubung dan diaktifkan kembali oleh Super Admin.') }}</span>
            </div>
        </div>
    @else
        @php($ringkasan = $laporan['ringkasan'])

        {{-- Navigasi rentang tanggal --}}
        <div class="flex flex-col gap-4 rounded-2xl bg-white p-5 shadow-card sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2">
                <flux:button variant="ghost" icon="chevron-left" wire:click="periodeSebelumnya" wire:loading.attr="disabled" :aria-label="__('Periode sebelumnya')" data-test="periode-sebelumnya" />
                <span class="min-w-44 text-center font-semibold text-ink" data-test="periode-label">{{ $this->labelPeriode }}</span>
                <flux:button variant="ghost" icon="chevron-right" wire:click="periodeBerikutnya" wire:loading.attr="disabled" :disabled="! $this->bisaKePeriodeBerikutnya" :aria-label="__('Periode berikutnya')" data-test="periode-berikutnya" />
            </div>

            <div class="flex items-center gap-3">
                <label for="laporan-tanggal-acuan" class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Tanggal acuan') }}</label>
                <flux:input id="laporan-tanggal-acuan" type="date" :max="now()->toDateString()" wire:model.live="tanggal" class="w-44" data-test="input-tanggal-acuan" />
            </div>
        </div>

        <div class="flex items-center gap-2 text-sm text-muted" wire:loading.flex wire:target="periode,tanggal,cabangFilter,periodeSebelumnya,periodeBerikutnya" role="status">
            <flux:icon.arrow-path variant="mini" class="animate-spin" />
            {{ __('Memuat laporan…') }}
        </div>

        <div class="flex flex-col gap-6" wire:loading.class="opacity-50" wire:target="periode,tanggal,cabangFilter,periodeSebelumnya,periodeBerikutnya">
            {{-- Stat Cards Utama --}}
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="flex items-start justify-between gap-3 rounded-2xl bg-white p-5 shadow-card">
                    <div class="flex flex-col gap-1">
                        <span class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Total pendapatan') }}</span>
                        <span class="text-2xl font-bold text-primary" data-test="total-pendapatan">{{ $this->rupiah($ringkasan['totalPendapatan']) }}</span>
                        <span class="text-xs text-muted">{{ __(':count transaksi selesai', ['count' => number_format($ringkasan['totalTransaksi'], 0, ',', '.')]) }}</span>
                    </div>
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
                        <flux:icon.banknotes variant="mini" />
                    </span>
                </div>

                <div class="flex items-start justify-between gap-3 rounded-2xl bg-white p-5 shadow-card">
                    <div class="flex flex-col gap-1">
                        <span class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Total pengeluaran') }}</span>
                        <span class="text-2xl font-bold text-danger" data-test="total-pengeluaran">{{ $this->rupiah($ringkasan['totalPengeluaran']) }}</span>
                        <span class="text-xs text-muted">{{ __(':count kategori tercatat', ['count' => count($laporan['pengeluaranPerKategori'])]) }}</span>
                    </div>
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-danger-soft text-danger">
                        <flux:icon.wallet variant="mini" />
                    </span>
                </div>

                <div class="flex items-start justify-between gap-3 rounded-2xl bg-white p-5 shadow-card">
                    <div class="flex flex-col gap-1">
                        <span class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Selisih bersih') }}</span>
                        <span @class([
                            'text-2xl font-bold',
                            'text-danger' => $ringkasan['selisih'] < 0,
                            'text-success' => $ringkasan['selisih'] > 0,
                            'text-ink' => $ringkasan['selisih'] === 0,
                        ]) data-test="selisih-bersih">{{ $this->rupiahSelisih($ringkasan['selisih']) }}</span>
                        <span class="text-xs text-muted" data-test="status-selisih">
                            @if ($ringkasan['selisih'] > 0)
                                {{ __('Surplus (pendapatan melebihi pengeluaran)') }}
                            @elseif ($ringkasan['selisih'] < 0)
                                {{ __('Defisit (pengeluaran melebihi pendapatan)') }}
                            @else
                                {{ __('Impas (pendapatan sama dengan pengeluaran)') }}
                            @endif
                        </span>
                    </div>
                    <span @class([
                        'flex size-10 shrink-0 items-center justify-center rounded-xl',
                        'bg-danger-soft text-danger' => $ringkasan['selisih'] < 0,
                        'bg-success-soft text-success' => $ringkasan['selisih'] > 0,
                        'bg-primary-soft text-primary' => $ringkasan['selisih'] === 0,
                    ])>
                        <flux:icon.scale variant="mini" />
                    </span>
                </div>

                <div class="flex items-start justify-between gap-3 rounded-2xl bg-white p-5 shadow-card">
                    <div class="flex flex-col gap-1">
                        <span class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Galon terjual') }}</span>
                        <span class="text-2xl font-bold text-ink" data-test="total-galon">{{ number_format($ringkasan['totalGalon'], 0, ',', '.') }}</span>
                        <x-jumlah-galon :isi-ulang="$ringkasan['totalGalon'] - $ringkasan['totalGalonBaru']" :galon-baru="$ringkasan['totalGalonBaru']" class="text-xs text-muted" data-test="rincian-galon" />
                    </div>
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
                        <flux:icon.chart-bar variant="mini" />
                    </span>
                </div>
            </div>

            {{-- Komposisi Pendapatan per Kanal & Pengeluaran per Kategori --}}
            <div class="grid gap-6 lg:grid-cols-2">
                <div class="flex flex-col gap-4 rounded-2xl bg-white p-6 shadow-card">
                    <div class="flex items-baseline justify-between gap-2">
                        <flux:heading>{{ __('Pendapatan per kanal') }}</flux:heading>
                        <span class="text-xs text-muted">{{ __('Hanya transaksi selesai') }}</span>
                    </div>

                    <ul class="flex flex-col gap-4">
                        @foreach ($laporan['perKanal'] as $item)
                            <li wire:key="kanal-{{ $item['kanal']->value }}" class="flex flex-col gap-1.5" data-test="kanal-{{ $item['kanal']->value }}">
                                <div class="flex items-baseline justify-between gap-2 text-sm">
                                    <span class="font-medium text-ink">{{ $item['kanal']->label() }}</span>
                                    <span class="font-semibold text-ink">{{ $this->rupiah($item['pendapatan']) }}</span>
                                </div>
                                <div class="h-2.5 w-full overflow-hidden rounded-full bg-surface-low" aria-hidden="true">
                                    <div class="h-full rounded-full bg-brand" style="width: {{ $item['persenPendapatan'] }}%"></div>
                                </div>
                                <span class="text-xs text-muted">
                                    {{ __(':transaksi transaksi', ['transaksi' => number_format($item['jumlahTransaksi'], 0, ',', '.')]) }}
                                    · <x-jumlah-galon :isi-ulang="$item['jumlahGalon'] - $item['jumlahGalonBaru']" :galon-baru="$item['jumlahGalonBaru']" />
                                    · {{ __(':persen% dari pendapatan', ['persen' => $item['persenPendapatan']]) }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="flex flex-col gap-4 rounded-2xl bg-white p-6 shadow-card">
                    <div class="flex items-baseline justify-between gap-2">
                        <flux:heading>{{ __('Rincian pengeluaran per kategori') }}</flux:heading>
                        <span class="text-xs font-semibold text-danger">{{ $this->rupiah($ringkasan['totalPengeluaran']) }}</span>
                    </div>

                    @if ($laporan['pengeluaranPerKategori'] === [])
                        <div class="flex flex-col items-center justify-center rounded-xl bg-surface py-10 text-center" data-test="pengeluaran-kategori-kosong">
                            <flux:icon.wallet class="size-7 text-muted" />
                            <flux:text class="mt-2 text-muted!">{{ __('Belum ada pengeluaran tercatat pada periode ini.') }}</flux:text>
                        </div>
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($laporan['pengeluaranPerKategori'] as $kategori)
                                <li wire:key="kategori-{{ $kategori['kode'] }}" class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0" data-test="kategori-pengeluaran-{{ $kategori['kode'] }}">
                                    <div class="flex flex-col">
                                        <span class="text-sm font-medium text-ink">{{ $kategori['label'] }}</span>
                                        <span class="text-xs text-muted">{{ __(':count catatan', ['count' => $kategori['jumlahCatatan']]) }}</span>
                                    </div>
                                    <span class="text-sm font-bold text-danger">{{ $this->rupiah($kategori['total']) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <x-produk-terjual :produk="$laporan['perProduk']" />

            {{-- Ringkasan Gabungan per Cabang (khusus Super Admin saat melihat Semua cabang) --}}
            @if ($this->isSuperAdmin && $cabangFilter === '')
                <div class="flex flex-col gap-4 rounded-2xl bg-white p-6 shadow-card" data-test="seksi-per-cabang">
                    <div class="flex items-baseline justify-between gap-2">
                        <flux:heading>{{ __('Ringkasan per cabang') }}</flux:heading>
                        <span class="text-xs text-muted">{{ __(':count cabang', ['count' => count($laporan['perCabang'])]) }}</span>
                    </div>

                    @if ($laporan['perCabang'] === [])
                        <flux:text class="text-muted!">{{ __('Belum ada data cabang.') }}</flux:text>
                    @else
                        <div class="hidden overflow-x-auto md:block">
                            <table class="w-full text-sm" data-test="tabel-per-cabang">
                                <thead>
                                    <tr class="bg-surface-low text-left text-xs font-semibold uppercase tracking-wider text-muted">
                                        <th scope="col" class="rounded-l-lg px-3 py-2.5">{{ __('Cabang') }}</th>
                                        @foreach (\App\Enums\Kanal::cases() as $kanal)
                                            <th scope="col" class="px-3 py-2.5 text-right">{{ $kanal->label() }}</th>
                                        @endforeach
                                        <th scope="col" class="px-3 py-2.5 text-right">{{ __('Pendapatan') }}</th>
                                        <th scope="col" class="px-3 py-2.5 text-right">{{ __('Pengeluaran') }}</th>
                                        <th scope="col" class="rounded-r-lg px-3 py-2.5 text-right">{{ __('Selisih') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach ($laporan['perCabang'] as $cabang)
                                        <tr wire:key="laporan-cabang-{{ $cabang['id'] }}" data-test="baris-cabang-{{ $cabang['id'] }}">
                                            <th scope="row" class="px-3 py-3 text-left font-semibold text-ink">
                                                {{ $cabang['nama'] }}
                                                @unless ($cabang['aktif'])
                                                    <span class="ms-1 rounded-full bg-surface-low px-2 py-0.5 text-xs font-medium text-muted">{{ __('Nonaktif') }}</span>
                                                @endunless
                                            </th>
                                            @foreach ($cabang['kanal'] as $nilai)
                                                <td class="px-3 py-3 text-right">
                                                    <span class="block text-ink">{{ $this->rupiah($nilai['pendapatan']) }}</span>
                                                    <span class="block text-xs text-muted">{{ __(':count trx', ['count' => $nilai['jumlah']]) }}</span>
                                                </td>
                                            @endforeach
                                            <td class="px-3 py-3 text-right font-semibold text-primary">{{ $this->rupiah($cabang['pendapatan']) }}</td>
                                            <td class="px-3 py-3 text-right font-semibold text-danger">{{ $this->rupiah($cabang['pengeluaran']) }}</td>
                                            <td @class([
                                                'px-3 py-3 text-right font-bold',
                                                'text-danger' => $cabang['selisih'] < 0,
                                                'text-success' => $cabang['selisih'] > 0,
                                                'text-ink' => $cabang['selisih'] === 0,
                                            ])>{{ $this->rupiahSelisih($cabang['selisih']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <ul class="flex flex-col gap-3 md:hidden">
                            @foreach ($laporan['perCabang'] as $cabang)
                                <li wire:key="kartu-cabang-{{ $cabang['id'] }}" class="flex flex-col gap-2 rounded-xl bg-surface p-4">
                                    <div class="flex items-baseline justify-between gap-2">
                                        <span class="font-semibold text-ink">{{ $cabang['nama'] }}</span>
                                        <span @class([
                                            'font-bold',
                                            'text-danger' => $cabang['selisih'] < 0,
                                            'text-success' => $cabang['selisih'] > 0,
                                            'text-ink' => $cabang['selisih'] === 0,
                                        ])>{{ $this->rupiahSelisih($cabang['selisih']) }}</span>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2 text-xs">
                                        <div>
                                            <span class="text-muted">{{ __('Pendapatan') }}</span>
                                            <div class="font-semibold text-primary">{{ $this->rupiah($cabang['pendapatan']) }}</div>
                                        </div>
                                        <div>
                                            <span class="text-muted">{{ __('Pengeluaran') }}</span>
                                            <div class="font-semibold text-danger">{{ $this->rupiah($cabang['pengeluaran']) }}</div>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif

            {{-- Rekap Kinerja Kurir per Periode (Keputusan PO 20 Nov 2026) --}}
            <div class="flex flex-col gap-4 rounded-2xl bg-white p-6 shadow-card" data-test="seksi-rekap-kurir">
                <div class="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between">
                    <flux:heading>{{ __('Rekap kinerja kurir') }}</flux:heading>
                    <span class="text-xs text-muted">{{ __('Antaran COD selesai & dibatalkan, galon terantar, serta setoran tunai COD pada periode ini') }}</span>
                </div>

                @if ($laporan['rekapKurir'] === [])
                    <div class="flex flex-col items-center justify-center rounded-xl bg-surface py-10 text-center" data-test="rekap-kurir-kosong">
                        <flux:icon.truck class="size-7 text-muted" />
                        <flux:text class="mt-2 text-muted!">{{ __('Belum ada data kurir atau aktivitas pengantaran COD pada cakupan ini.') }}</flux:text>
                    </div>
                @else
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full text-sm" data-test="tabel-rekap-kurir">
                            <thead>
                                <tr class="bg-surface-low text-left text-xs font-semibold uppercase tracking-wider text-muted">
                                    <th scope="col" class="rounded-l-lg px-3 py-2.5">{{ __('Kurir') }}</th>
                                    @if ($this->isSuperAdmin && $cabangFilter === '')
                                        <th scope="col" class="px-3 py-2.5">{{ __('Cabang') }}</th>
                                    @endif
                                    <th scope="col" class="px-3 py-2.5 text-right">{{ __('Antaran selesai') }}</th>
                                    <th scope="col" class="px-3 py-2.5 text-right">{{ __('Dibatalkan') }}</th>
                                    <th scope="col" class="px-3 py-2.5 text-right">{{ __('Galon terantar') }}</th>
                                    <th scope="col" class="rounded-r-lg px-3 py-2.5 text-right">{{ __('Setoran tunai COD') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($laporan['rekapKurir'] as $kurir)
                                    <tr wire:key="kurir-{{ $kurir['kurirId'] }}" data-test="baris-kurir-{{ $kurir['kurirId'] }}">
                                        <th scope="row" class="px-3 py-3 text-left font-semibold text-ink">
                                            {{ $kurir['nama'] }}
                                            @unless ($kurir['aktif'])
                                                <span class="ms-1 rounded-full bg-surface-low px-2 py-0.5 text-xs font-medium text-muted">{{ __('Nonaktif') }}</span>
                                            @endunless
                                        </th>
                                        @if ($this->isSuperAdmin && $cabangFilter === '')
                                            <td class="px-3 py-3 text-muted">{{ $kurir['cabangNama'] }}</td>
                                        @endif
                                        <td class="px-3 py-3 text-right font-semibold text-success" data-test="kurir-selesai-{{ $kurir['kurirId'] }}">{{ number_format($kurir['antaranSelesai'], 0, ',', '.') }}</td>
                                        <td class="px-3 py-3 text-right font-medium text-danger" data-test="kurir-batal-{{ $kurir['kurirId'] }}">{{ number_format($kurir['antaranDibatalkan'], 0, ',', '.') }}</td>
                                        <td class="px-3 py-3 text-right text-ink" data-test="kurir-galon-{{ $kurir['kurirId'] }}"><x-jumlah-galon :isi-ulang="$kurir['galonTerantar'] - $kurir['galonBaruTerantar']" :galon-baru="$kurir['galonBaruTerantar']" /></td>
                                        <td class="px-3 py-3 text-right font-bold text-primary" data-test="kurir-setoran-{{ $kurir['kurirId'] }}">{{ $this->rupiah($kurir['setoranTunaiCod']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <ul class="flex flex-col gap-3 md:hidden">
                        @foreach ($laporan['rekapKurir'] as $kurir)
                            <li wire:key="kartu-kurir-{{ $kurir['kurirId'] }}" class="flex flex-col gap-2 rounded-xl bg-surface p-4">
                                <div class="flex items-baseline justify-between gap-2">
                                    <span class="font-semibold text-ink">{{ $kurir['nama'] }}</span>
                                    <span class="font-bold text-primary">{{ $this->rupiah($kurir['setoranTunaiCod']) }}</span>
                                </div>
                                @if ($this->isSuperAdmin && $cabangFilter === '')
                                    <span class="text-xs text-muted">{{ $kurir['cabangNama'] }}</span>
                                @endif
                                <dl class="grid grid-cols-3 gap-2 text-xs">
                                    <div>
                                        <dt class="text-muted">{{ __('Selesai') }}</dt>
                                        <dd class="font-semibold text-success">{{ $kurir['antaranSelesai'] }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-muted">{{ __('Batal') }}</dt>
                                        <dd class="font-semibold text-danger">{{ $kurir['antaranDibatalkan'] }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-muted">{{ __('Galon') }}</dt>
                                        <dd class="font-semibold text-ink"><x-jumlah-galon :isi-ulang="$kurir['galonTerantar'] - $kurir['galonBaruTerantar']" :galon-baru="$kurir['galonBaruTerantar']" /></dd>
                                    </div>
                                </dl>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- Rekap Harian dalam Periode --}}
            <div class="flex flex-col gap-4 rounded-2xl bg-white p-6 shadow-card" data-test="seksi-rekap-harian">
                <div class="flex items-baseline justify-between gap-2">
                    <flux:heading>{{ __('Rekap harian') }}</flux:heading>
                    <span class="text-xs text-muted">{{ __('Tanggal dengan aktivitas transaksi atau pengeluaran') }}</span>
                </div>

                @if ($laporan['rekapHarian'] === [])
                    <div class="flex flex-col items-center justify-center rounded-xl bg-surface py-10 text-center" data-test="rekap-harian-kosong">
                        <flux:icon.document-chart-bar class="size-8 text-muted" />
                        <flux:heading class="mt-3">{{ __('Belum ada data pada periode ini') }}</flux:heading>
                        <flux:text class="mt-1 text-muted!">{{ __('Belum ada transaksi selesai maupun pengeluaran tercatat pada rentang tanggal ini.') }}</flux:text>
                    </div>
                @else
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full text-sm" data-test="tabel-rekap-harian">
                            <thead>
                                <tr class="bg-surface-low text-left text-xs font-semibold uppercase tracking-wider text-muted">
                                    <th scope="col" class="rounded-l-lg px-3 py-2.5">{{ __('Tanggal') }}</th>
                                    <th scope="col" class="px-3 py-2.5 text-right">{{ __('Transaksi selesai') }}</th>
                                    <th scope="col" class="px-3 py-2.5 text-right">{{ __('Galon') }}</th>
                                    <th scope="col" class="px-3 py-2.5 text-right">{{ __('Pendapatan') }}</th>
                                    <th scope="col" class="px-3 py-2.5 text-right">{{ __('Pengeluaran') }}</th>
                                    <th scope="col" class="rounded-r-lg px-3 py-2.5 text-right">{{ __('Selisih') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($laporan['rekapHarian'] as $hari)
                                    <tr wire:key="hari-{{ $hari['tanggal']->toDateString() }}" data-test="baris-hari-{{ $hari['tanggal']->toDateString() }}">
                                        <th scope="row" class="px-3 py-3 text-left font-medium text-ink">
                                            {{ $hari['tanggal']->translatedFormat('D, d M Y') }}
                                        </th>
                                        <td class="px-3 py-3 text-right text-ink">{{ number_format($hari['jumlahTransaksi'], 0, ',', '.') }}</td>
                                        <td class="px-3 py-3 text-right text-ink"><x-jumlah-galon :isi-ulang="$hari['jumlahGalon'] - $hari['jumlahGalonBaru']" :galon-baru="$hari['jumlahGalonBaru']" /></td>
                                        <td class="px-3 py-3 text-right font-semibold text-primary">{{ $this->rupiah($hari['pendapatan']) }}</td>
                                        <td class="px-3 py-3 text-right font-semibold text-danger">{{ $this->rupiah($hari['pengeluaran']) }}</td>
                                        <td @class([
                                            'px-3 py-3 text-right font-bold',
                                            'text-danger' => $hari['selisih'] < 0,
                                            'text-success' => $hari['selisih'] > 0,
                                            'text-ink' => $hari['selisih'] === 0,
                                        ])>{{ $this->rupiahSelisih($hari['selisih']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <ul class="flex flex-col gap-3 md:hidden">
                        @foreach ($laporan['rekapHarian'] as $hari)
                            <li wire:key="kartu-hari-{{ $hari['tanggal']->toDateString() }}" class="flex flex-col gap-2 rounded-xl bg-surface p-4">
                                <div class="flex items-baseline justify-between gap-2">
                                    <span class="font-semibold text-ink">{{ $hari['tanggal']->translatedFormat('D, d M Y') }}</span>
                                    <span @class([
                                        'font-bold',
                                        'text-danger' => $hari['selisih'] < 0,
                                        'text-success' => $hari['selisih'] > 0,
                                        'text-ink' => $hari['selisih'] === 0,
                                    ])>{{ $this->rupiahSelisih($hari['selisih']) }}</span>
                                </div>
                                <div class="grid grid-cols-2 gap-2 text-xs">
                                    <div>
                                        <span class="text-muted">{{ __('Pendapatan (:count trx)', ['count' => $hari['jumlahTransaksi']]) }}</span>
                                        <div class="font-semibold text-primary">{{ $this->rupiah($hari['pendapatan']) }}</div>
                                    </div>
                                    <div>
                                        <span class="text-muted">{{ __('Pengeluaran') }}</span>
                                        <div class="font-semibold text-danger">{{ $this->rupiah($hari['pengeluaran']) }}</div>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    @endif
</section>
