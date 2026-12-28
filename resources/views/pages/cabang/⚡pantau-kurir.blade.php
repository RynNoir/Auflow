<?php

use App\Enums\Kanal;
use App\Enums\Role;
use App\Enums\StatusTransaksi;
use App\Models\RiwayatStatus;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Pantau Kurir')]
class extends Component {
    public function mount(): void
    {
        $this->adminCabang();
    }

    public function hydrate(): void
    {
        $this->adminCabang();
    }

    #[Computed]
    public function cabangAktif(): bool
    {
        return (bool) $this->adminCabang()->cabang?->is_active;
    }

    #[Computed]
    public function batasDiantarMenit(): int
    {
        return (int) config('auflow.pantau_kurir.batas_diantar_menit', 60);
    }

    /**
     * Ringkasan pantauan harian seluruh kurir aktif di cabang Admin yang login.
     *
     * @return Collection<int, array{
     *     kurir: User,
     *     status_label: string,
     *     sedang_bertugas: bool,
     *     tugas_aktif: list<array{
     *         id: int,
     *         status: StatusTransaksi,
     *         nama_pemesan: string,
     *         alamat_antar: string,
     *         jumlah_galon: int,
     *         durasi_diantar_menit: int|null,
     *         peringatan_lama: bool
     *     }>,
     *     aktivitas_terakhir: array{
     *         transaksi_id: int,
     *         status_baru: StatusTransaksi,
     *         waktu: CarbonImmutable
     *     }|null,
     *     jumlah_peringatan: int
     * }>
     */
    #[Computed]
    public function daftarKurir(): Collection
    {
        $admin = $this->adminCabang();
        $batasMenit = $this->batasDiantarMenit;
        $sekarang = CarbonImmutable::now();

        $kurirList = User::query()
            ->where('cabang_id', $admin->cabang_id)
            ->where('role', Role::Kurir)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'cabang_id', 'is_active']);

        if ($kurirList->isEmpty()) {
            return collect();
        }

        $kurirIds = $kurirList->pluck('id')->all();

        $statusAktif = [
            StatusTransaksi::Diproses,
            StatusTransaksi::Dijemput,
            StatusTransaksi::Diantar,
        ];

        $tugasAktifByKurir = Transaksi::query()
            ->with(['riwayatStatus' => fn ($query) => $query->orderByDesc('id')])
            ->where('cabang_id', $admin->cabang_id)
            ->where('jenis_kanal', Kanal::Cod)
            ->whereIn('kurir_id', $kurirIds)
            ->whereIn('status', $statusAktif)
            ->orderByDesc('id')
            ->get()
            ->groupBy('kurir_id');

        $aktivitasByKurir = RiwayatStatus::query()
            ->whereIn('diubah_oleh_staff', $kurirIds)
            ->orderByDesc('id')
            ->get()
            ->groupBy('diubah_oleh_staff');

        return $kurirList->map(function (User $kurir) use ($tugasAktifByKurir, $aktivitasByKurir, $batasMenit, $sekarang): array {
            /** @var Collection<int, Transaksi> $tugasKurir */
            $tugasKurir = $tugasAktifByKurir->get($kurir->id, collect());

            $rincianTugas = [];
            $jumlahPeringatan = 0;

            foreach ($tugasKurir as $tugas) {
                $durasiDiantar = null;
                $peringatanLama = false;

                if ($tugas->status === StatusTransaksi::Diantar) {
                    $riwayatDiantar = $tugas->riwayatStatus
                        ->first(fn (RiwayatStatus $r): bool => $r->status_baru === StatusTransaksi::Diantar);

                    $mulaiDiantar = $riwayatDiantar?->created_at ?? $tugas->updated_at ?? $tugas->created_at;

                    if ($mulaiDiantar !== null) {
                        $durasiDiantar = max(0, (int) $mulaiDiantar->diffInMinutes($sekarang));
                        $peringatanLama = $durasiDiantar > $batasMenit;
                    }
                }

                if ($peringatanLama) {
                    $jumlahPeringatan++;
                }

                $rincianTugas[] = [
                    'id' => $tugas->id,
                    'status' => $tugas->status,
                    'nama_pemesan' => (string) ($tugas->nama_pemesan ?? '-'),
                    'alamat_antar' => (string) ($tugas->alamat_antar ?? '-'),
                    'jumlah_galon' => $tugas->jumlah_galon,
                    'durasi_diantar_menit' => $durasiDiantar,
                    'peringatan_lama' => $peringatanLama,
                ];
            }

            /** @var RiwayatStatus|null $riwayatTerakhir */
            $riwayatTerakhir = $aktivitasByKurir->get($kurir->id, collect())->first();

            $sedangBertugas = $rincianTugas !== [];

            return [
                'kurir' => $kurir,
                'status_label' => $sedangBertugas ? __('Sedang bertugas') : __('Bebas'),
                'sedang_bertugas' => $sedangBertugas,
                'tugas_aktif' => $rincianTugas,
                'aktivitas_terakhir' => $riwayatTerakhir !== null ? [
                    'transaksi_id' => $riwayatTerakhir->transaksi_id,
                    'status_baru' => $riwayatTerakhir->status_baru,
                    'waktu' => $riwayatTerakhir->created_at,
                ] : null,
                'jumlah_peringatan' => $jumlahPeringatan,
            ];
        });
    }

    /**
     * @return array{total_kurir: int, sedang_bertugas: int, bebas: int, total_peringatan: int}
     */
    #[Computed]
    public function ringkasanStat(): array
    {
        $daftar = $this->daftarKurir;

        return [
            'total_kurir' => $daftar->count(),
            'sedang_bertugas' => $daftar->where('sedang_bertugas', true)->count(),
            'bebas' => $daftar->where('sedang_bertugas', false)->count(),
            'total_peringatan' => (int) $daftar->sum('jumlah_peringatan'),
        ];
    }

    /**
     * Hanya Admin Cabang aktif; diperiksa ulang di setiap request Livewire.
     */
    private function adminCabang(): User
    {
        $user = Auth::user();

        abort_unless(
            $user instanceof User
            && $user->role === Role::AdminCabang
            && $user->is_active
            && $user->cabang_id !== null,
            403
        );

        return $user;
    }
}; ?>

<section class="flex w-full flex-col gap-6" wire:poll.30s.visible data-test="halaman-pantau-kurir">
    {{-- Header Halaman --}}
    <div class="flex flex-col gap-4 rounded-2xl bg-white p-6 shadow-card md:flex-row md:items-end md:justify-between">
        <div class="flex flex-col gap-1">
            <span class="text-xs font-semibold uppercase tracking-wider text-primary">{{ __('Pengantaran · Operasional Cabang') }}</span>
            <flux:heading size="xl" level="1" class="text-deep!">{{ __('Pantau Kurir') }}</flux:heading>
            <flux:text class="text-muted!">
                {{ __('Pantau status kurir, tugas aktif, aktivitas terakhir, dan peringatan pesanan Diantar lebih dari :menit menit di :cabang.', ['menit' => $this->batasDiantarMenit, 'cabang' => auth()->user()?->cabang?->nama ?? '-']) }}
            </flux:text>
        </div>

        <div class="flex items-center gap-2 rounded-xl bg-surface-low px-3 py-2 text-xs font-medium text-ink">
            <flux:icon.building-storefront variant="mini" class="size-4 text-primary" />
            <span>{{ auth()->user()?->cabang?->nama ?? '-' }}</span>
        </div>
    </div>

    @if (! $this->cabangAktif)
        <div class="flex items-start gap-3 rounded-2xl border border-danger/20 bg-danger-soft p-5 text-danger" role="alert" data-test="alert-cabang-nonaktif">
            <flux:icon.exclamation-triangle variant="mini" class="mt-0.5 size-5 shrink-0" />
            <div class="text-sm">
                <span class="block font-bold">{{ __('Cabang tidak aktif') }}</span>
                <span>{{ __('Pantauan kurir tidak tersedia sampai cabang diaktifkan kembali oleh Super Admin.') }}</span>
            </div>
        </div>
    @else
        {{-- Stat Cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="flex items-center justify-between rounded-2xl bg-white p-5 shadow-card" data-test="stat-total-kurir">
                <div class="flex flex-col gap-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Total Kurir Aktif') }}</span>
                    <span class="text-3xl font-bold text-deep">{{ $this->ringkasanStat['total_kurir'] }}</span>
                    <span class="text-xs text-muted">{{ __('Kurir terdaftar di cabang') }}</span>
                </div>
                <span class="flex size-11 items-center justify-center rounded-xl bg-primary-soft text-primary">
                    <flux:icon.users variant="mini" class="size-5" />
                </span>
            </div>

            <div class="flex items-center justify-between rounded-2xl bg-white p-5 shadow-card" data-test="stat-sedang-bertugas">
                <div class="flex flex-col gap-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Sedang Bertugas') }}</span>
                    <span class="text-3xl font-bold text-info">{{ $this->ringkasanStat['sedang_bertugas'] }}</span>
                    <span class="text-xs text-muted">{{ __('Memegang tugas COD aktif') }}</span>
                </div>
                <span class="flex size-11 items-center justify-center rounded-xl bg-info-soft text-info">
                    <flux:icon.truck variant="mini" class="size-5" />
                </span>
            </div>

            <div class="flex items-center justify-between rounded-2xl bg-white p-5 shadow-card" data-test="stat-bebas">
                <div class="flex flex-col gap-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Bebas') }}</span>
                    <span class="text-3xl font-bold text-success">{{ $this->ringkasanStat['bebas'] }}</span>
                    <span class="text-xs text-muted">{{ __('Siap menerima tugas baru') }}</span>
                </div>
                <span class="flex size-11 items-center justify-center rounded-xl bg-success-soft text-success">
                    <flux:icon.check-circle variant="mini" class="size-5" />
                </span>
            </div>

            <div class="flex items-center justify-between rounded-2xl bg-white p-5 shadow-card" data-test="stat-peringatan">
                <div class="flex flex-col gap-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Peringatan > :menit mnt', ['menit' => $this->batasDiantarMenit]) }}</span>
                    <span class="text-3xl font-bold {{ $this->ringkasanStat['total_peringatan'] > 0 ? 'text-danger' : 'text-ink' }}">
                        {{ $this->ringkasanStat['total_peringatan'] }}
                    </span>
                    <span class="text-xs text-muted">{{ __('Pesanan Diantar terlalu lama') }}</span>
                </div>
                <span class="flex size-11 items-center justify-center rounded-xl {{ $this->ringkasanStat['total_peringatan'] > 0 ? 'bg-danger-soft text-danger' : 'bg-surface-low text-muted' }}">
                    <flux:icon.exclamation-triangle variant="mini" class="size-5" />
                </span>
            </div>
        </div>

        {{-- Daftar Kurir --}}
        @if ($this->daftarKurir->isEmpty())
            <div class="flex flex-col items-center rounded-2xl bg-white px-6 py-12 text-center shadow-card" data-test="empty-kurir">
                <span class="flex size-12 items-center justify-center rounded-2xl bg-surface-low text-muted">
                    <flux:icon.users />
                </span>
                <flux:heading class="mt-4">{{ __('Belum ada kurir aktif di cabang ini') }}</flux:heading>
                <flux:text class="mt-1 text-muted!">{{ __('Tambahkan akun kurir melalui menu Kelola Staf untuk mulai memantau pengantaran.') }}</flux:text>
            </div>
        @else
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                @foreach ($this->daftarKurir as $item)
                    @php
                        $kurir = $item['kurir'];
                    @endphp
                    <article class="flex flex-col gap-4 rounded-2xl bg-white p-5 shadow-card" wire:key="pantau-kurir-{{ $kurir->id }}" data-test="kurir-card-{{ $kurir->id }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="truncate text-base font-bold text-deep">{{ $kurir->name }}</h2>
                                <p class="truncate text-xs text-muted">{{ $kurir->email }}</p>
                            </div>
                            <span class="inline-flex shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item['sedang_bertugas'] ? 'bg-info-soft text-info' : 'bg-success-soft text-success' }}" data-test="kurir-status-{{ $kurir->id }}">
                                {{ $item['status_label'] }}
                            </span>
                        </div>

                        <div class="rounded-xl bg-surface-low p-3 text-xs">
                            <span class="block font-semibold uppercase tracking-wider text-muted">{{ __('Aktivitas terakhir') }}</span>
                            @if ($item['aktivitas_terakhir'])
                                <span class="mt-1 block font-semibold text-ink" data-test="aktivitas-terakhir-{{ $kurir->id }}">
                                    {{ __('#COD-:id · :status · :waktu', [
                                        'id' => $item['aktivitas_terakhir']['transaksi_id'],
                                        'status' => $item['aktivitas_terakhir']['status_baru']->label(),
                                        'waktu' => $item['aktivitas_terakhir']['waktu']->translatedFormat('d M Y, H:i'),
                                    ]) }}
                                </span>
                            @else
                                <span class="mt-1 block text-muted">{{ __('Belum ada aktivitas tercatat.') }}</span>
                            @endif
                        </div>

                        <div class="flex flex-col gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-muted">
                                {{ __('Tugas aktif (:jumlah)', ['jumlah' => count($item['tugas_aktif'])]) }}
                            </span>

                            @if ($item['tugas_aktif'] === [])
                                <p class="rounded-xl border border-line px-3 py-2.5 text-xs text-muted">
                                    {{ __('Tidak ada tugas pengantaran yang sedang berjalan.') }}
                                </p>
                            @else
                                @foreach ($item['tugas_aktif'] as $tugas)
                                    @php
                                        $badgeTugas = match ($tugas['status']) {
                                            StatusTransaksi::Diproses, StatusTransaksi::Dijemput => 'bg-info-soft text-info',
                                            StatusTransaksi::Diantar => 'bg-primary-soft text-primary',
                                            default => 'bg-surface-low text-muted',
                                        };
                                    @endphp
                                    <div class="flex flex-col gap-1.5 rounded-xl border {{ $tugas['peringatan_lama'] ? 'border-danger/40 bg-danger-soft/40' : 'border-line bg-white' }} p-3 text-xs" data-test="tugas-aktif-{{ $tugas['id'] }}">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-primary">#COD-{{ $tugas['id'] }}</span>
                                            <span class="inline-flex rounded-full px-2 py-0.5 font-semibold {{ $badgeTugas }}">{{ $tugas['status']->label() }}</span>
                                        </div>
                                        <div class="font-semibold text-ink">{{ $tugas['nama_pemesan'] }} · {{ __(':jumlah galon', ['jumlah' => $tugas['jumlah_galon']]) }}</div>
                                        <div class="break-words text-muted">{{ $tugas['alamat_antar'] }}</div>

                                        @if ($tugas['durasi_diantar_menit'] !== null)
                                            <div class="mt-0.5 flex flex-wrap items-center gap-2">
                                                <span class="{{ $tugas['peringatan_lama'] ? 'font-bold text-danger' : 'text-muted' }}">
                                                    {{ __('Sedang diantar selama :menit menit', ['menit' => $tugas['durasi_diantar_menit']]) }}
                                                </span>
                                                @if ($tugas['peringatan_lama'])
                                                    <span class="inline-flex items-center gap-1 rounded-full bg-danger-soft px-2 py-0.5 font-bold text-danger" data-test="peringatan-lama-{{ $tugas['id'] }}">
                                                        <flux:icon.exclamation-triangle variant="mini" class="size-3" />
                                                        {{ __('Lebih dari :menit menit', ['menit' => $this->batasDiantarMenit]) }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    @endif
</section>
