<?php

use App\Enums\Kanal;
use App\Enums\MetodePembayaran;
use App\Enums\Role;
use App\Enums\StatusTransaksi;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\QrCodeService;
use App\Services\StatusPesananService;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Tugas Saya')]
class extends Component {
    use WithPagination;

    #[Url]
    public string $tab = 'aktif';

    public bool $modalSelesai = false;

    public ?int $selesaiId = null;

    public bool $pembayaranDikonfirmasi = false;

    public function mount(): void
    {
        $this->kurir();
        $this->normalkanTab();
    }

    public function hydrate(): void
    {
        $this->kurir();
    }

    public function updatedTab(): void
    {
        $this->normalkanTab();
        $this->resetPage();
    }

    /**
     * @return array<string, array{label: string, status: list<StatusTransaksi>}>
     */
    #[Computed]
    public function daftarTab(): array
    {
        return [
            'aktif' => ['label' => __('Tugas aktif'), 'status' => [StatusTransaksi::Diproses, StatusTransaksi::Dijemput, StatusTransaksi::Diantar]],
            'riwayat' => ['label' => __('Riwayat'), 'status' => [StatusTransaksi::Selesai, StatusTransaksi::Dibatalkan]],
        ];
    }

    #[Computed]
    public function jumlahAktif(): int
    {
        return $this->queryTugas()->whereIn('status', $this->daftarTab['aktif']['status'])->count();
    }

    /**
     * Tugas aktif urut dari yang terlama; riwayat dari yang terbaru.
     *
     * @return LengthAwarePaginator<int, Transaksi>
     */
    #[Computed]
    public function tugasList(): LengthAwarePaginator
    {
        $query = $this->queryTugas()
            ->with('detail')
            ->whereIn('status', $this->daftarTab[$this->tab]['status'])
            ->orderByDesc('id');

        $hasil = $query->paginate(10);

        if ($hasil->isEmpty() && $hasil->currentPage() > 1) {
            $this->setPage($hasil->lastPage());
            $hasil = $query->paginate(10);
        }

        return $hasil;
    }

    #[Computed]
    public function cabangAktif(): bool
    {
        return (bool) $this->kurir()->cabang?->is_active;
    }

    /**
     * Tugas yang sedang dikonfirmasi selesai di modal.
     */
    #[Computed]
    public function tugasSelesai(): ?Transaksi
    {
        return $this->selesaiId === null ? null : $this->queryTugas()->find($this->selesaiId);
    }

    #[Computed]
    public function urlQr(): ?string
    {
        $cabang = $this->kurir()->cabang;

        return $cabang === null ? null : app(QrCodeService::class)->getQrCodeUrl($cabang);
    }

    public function tandai(int $pesananId, string $statusBaru): void
    {
        $this->resetValidation();

        $tugas = $this->tugasSaya($pesananId);

        if ($tugas === null) {
            return;
        }

        $status = StatusTransaksi::tryFrom($statusBaru);

        // Selesai wajib lewat selesaikan() karena harus disertai konfirmasi pembayaran.
        if (! in_array($status, [StatusTransaksi::Dijemput, StatusTransaksi::Diantar], true)) {
            $this->addError('status', __('Status tujuan tidak dikenal.'));

            return;
        }

        $hasil = app(StatusPesananService::class)->ubahStatus($tugas, $status, $this->kurir());

        Flux::toast(variant: 'success', text: __('Pesanan #COD-:id kini berstatus :status.', ['id' => $hasil->id, 'status' => $hasil->status->label()]));
    }

    public function bukaSelesai(int $pesananId): void
    {
        $this->resetValidation();

        $tugas = $this->tugasSaya($pesananId);

        if ($tugas === null) {
            return;
        }

        $this->selesaiId = $tugas->id;
        $this->pembayaranDikonfirmasi = false;
        $this->modalSelesai = true;
    }

    public function selesaikan(): void
    {
        $this->resetValidation();

        $tugas = $this->tugasSaya((int) $this->selesaiId);

        if ($tugas === null) {
            return;
        }

        $this->validate(
            ['pembayaranDikonfirmasi' => ['accepted']],
            ['pembayaranDikonfirmasi.accepted' => __('Konfirmasi pembayaran dulu sebelum menyelesaikan pesanan.')],
        );

        $catatan = $tugas->metode_bayar === MetodePembayaran::Qr
            ? __('Bukti pembayaran QR dikonfirmasi kurir.')
            : __('Pembayaran tunai diterima kurir.');

        $hasil = app(StatusPesananService::class)->ubahStatus($tugas, StatusTransaksi::Selesai, $this->kurir(), $catatan);

        $this->reset('modalSelesai', 'selesaiId', 'pembayaranDikonfirmasi');
        Flux::toast(variant: 'success', text: __('Pesanan #COD-:id selesai.', ['id' => $hasil->id]));
    }

    /**
     * Hanya Kurir; diperiksa ulang di setiap request Livewire.
     */
    private function kurir(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $user->role === Role::Kurir, 403);

        return $user;
    }

    /**
     * @return Builder<Transaksi>
     */
    private function queryTugas(): Builder
    {
        $kurir = $this->kurir();

        return Transaksi::query()
            ->where('jenis_kanal', Kanal::Cod)
            ->where('cabang_id', $kurir->cabang_id)
            ->where('kurir_id', $kurir->id);
    }

    /**
     * ID dari browser selalu dicari di dalam tugas milik kurir ini. Null bila tugas sudah dialihkan ke kurir lain.
     */
    private function tugasSaya(int $pesananId): ?Transaksi
    {
        abort_unless($this->cabangAktif, 403);

        $tugas = $this->queryTugas()->find($pesananId);

        if ($tugas === null) {
            $this->modalSelesai = false;
            $this->addError('status', __('Pesanan ini tidak ada di daftar tugas Anda.'));
        }

        return $tugas;
    }

    private function normalkanTab(): void
    {
        if (! array_key_exists($this->tab, $this->daftarTab)) {
            $this->tab = 'aktif';
        }
    }
}; ?>

<section class="mx-auto flex w-full max-w-3xl flex-col gap-4" wire:poll.30s.visible>
    <div class="flex flex-col gap-1 rounded-2xl bg-white p-5 shadow-card">
        <span class="text-xs font-semibold uppercase tracking-wider text-primary">{{ __('Pengantaran') }}</span>
        <flux:heading size="xl" level="1" class="text-deep!">{{ __('Tugas Saya') }}</flux:heading>
        <flux:text class="text-muted!">{{ __('Pesanan yang ditugaskan kepada Anda di :cabang.', ['cabang' => auth()->user()?->cabang?->nama ?? '-']) }}</flux:text>
    </div>

    @if (! $this->cabangAktif)
        <div class="flex items-start gap-3 rounded-2xl border border-danger/20 bg-danger-soft p-5 text-danger" role="alert" data-test="alert-cabang-nonaktif">
            <flux:icon.exclamation-triangle variant="mini" class="mt-0.5 size-5 shrink-0" />
            <div class="text-sm">
                <span class="block font-bold">{{ __('Cabang tidak aktif') }}</span>
                <span>{{ __('Tugas tidak bisa dikelola sampai cabang diaktifkan kembali oleh Super Admin.') }}</span>
            </div>
        </div>
    @else
        @if (! $modalSelesai)
            @error('status')
                <div class="flex items-start gap-3 rounded-2xl border border-danger/20 bg-danger-soft p-4 text-sm text-danger" role="alert" data-test="error-status">
                    <flux:icon.exclamation-circle variant="mini" class="size-5 shrink-0" />
                    <span>{{ $message }}</span>
                </div>
            @enderror
        @endif

        <div class="flex gap-2 rounded-2xl bg-white p-3 shadow-card" role="group" aria-label="{{ __('Filter tugas') }}">
            @foreach ($this->daftarTab as $kunci => $item)
                <button
                    type="button"
                    wire:key="tab-{{ $kunci }}"
                    wire:click="$set('tab', '{{ $kunci }}')"
                    aria-pressed="{{ $tab === $kunci ? 'true' : 'false' }}"
                    data-test="tab-{{ $kunci }}"
                    @class([
                        'inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl px-4 text-sm font-semibold transition',
                        'bg-primary-strong text-white' => $tab === $kunci,
                        'bg-surface-low text-ink hover:bg-primary-soft' => $tab !== $kunci,
                    ])
                >
                    <span>{{ $item['label'] }}</span>
                    @if ($kunci === 'aktif')
                        <span class="rounded-full bg-white px-2 py-0.5 text-xs font-bold text-ink" data-test="jumlah-aktif">{{ $this->jumlahAktif }}</span>
                    @endif
                </button>
            @endforeach
        </div>

        @if ($this->tugasList->isEmpty())
            <div class="flex flex-col items-center rounded-2xl bg-white px-6 py-12 text-center shadow-card" data-test="tugas-kosong">
                <span class="flex size-12 items-center justify-center rounded-2xl bg-surface-low text-muted">
                    <flux:icon.truck />
                </span>
                <flux:heading class="mt-4">{{ $tab === 'aktif' ? __('Belum ada tugas') : __('Belum ada riwayat tugas') }}</flux:heading>
                <flux:text class="mt-1 text-muted!">{{ __('Tugas muncul di sini setelah Kasir atau Admin Cabang menugaskan Anda.') }}</flux:text>
            </div>
        @else
            <div class="flex flex-col gap-4">
                @foreach ($this->tugasList as $tugas)
                    @php
                        $berikutnya = $tugas->status->statusBerikutnyaCod();
                        $warnaStatus = match ($tugas->status) {
                            StatusTransaksi::Diproses, StatusTransaksi::Dijemput => 'bg-info-soft text-info',
                            StatusTransaksi::Diantar => 'bg-primary-soft text-primary',
                            StatusTransaksi::Selesai => 'bg-success-soft text-success',
                            default => 'bg-danger-soft text-danger',
                        };
                        $telepon = preg_replace('/^62/', '+62', preg_replace('/[^0-9]/', '', (string) $tugas->no_hp_pemesan));
                    @endphp
                    <article class="flex flex-col gap-4 rounded-2xl bg-white p-5 shadow-card" wire:key="tugas-{{ $tugas->id }}" data-test="tugas-{{ $tugas->id }}">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="font-bold text-primary">#COD-{{ $tugas->id }}</div>
                                <div class="text-xs text-muted">{{ $tugas->tanggal->translatedFormat('d M Y') }}, {{ $tugas->created_at?->format('H:i') }}</div>
                            </div>
                            <span class="inline-flex shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $warnaStatus }}">{{ $tugas->status->label() }}</span>
                        </div>

                        <div class="flex flex-col gap-1 text-sm">
                            <span class="font-semibold text-ink">{{ $tugas->nama_pemesan }}</span>
                            <span class="flex items-start gap-2 text-ink">
                                <flux:icon.map-pin variant="mini" class="mt-0.5 size-4 shrink-0 text-primary" />
                                <span class="min-w-0 break-words">{{ $tugas->alamat_antar }}</span>
                            </span>
                            <x-tautan-lokasi :url="$tugas->lokasi_antar" class="mt-1 self-start" />
                        </div>

                        <x-rincian-item :transaksi="$tugas" class="text-sm font-semibold text-ink" />

                        <div class="grid grid-cols-2 gap-2.5 rounded-xl bg-surface-low p-3 text-sm sm:grid-cols-3">
                            <div class="min-w-0">
                                <span class="block text-xs text-muted">{{ __('Jumlah') }}</span>
                                <span class="font-bold text-ink">{{ __(':jumlah galon', ['jumlah' => $tugas->jumlah_galon]) }}</span>
                            </div>
                            <div class="min-w-0">
                                <span class="block text-xs text-muted">{{ __('Bayar') }}</span>
                                <span class="font-bold text-ink">{{ $tugas->metode_bayar->label() }}</span>
                            </div>
                            <div class="col-span-2 min-w-0 border-t border-line/70 pt-2 sm:col-span-1 sm:border-t-0 sm:pt-0">
                                <span class="block text-xs text-muted">{{ __('Total') }}</span>
                                <span class="font-bold text-primary">Rp{{ number_format($tugas->total_harga, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        @if ($berikutnya !== null)
                            <div class="flex flex-col gap-2 sm:flex-row">
                                @if ($berikutnya === StatusTransaksi::Selesai)
                                    <flux:button variant="primary" class="min-h-12 flex-1" wire:click="bukaSelesai({{ $tugas->id }})" wire:loading.attr="disabled" data-test="selesai-{{ $tugas->id }}">
                                        {{ __('Tandai Selesai') }}
                                    </flux:button>
                                @else
                                    <flux:button variant="primary" class="min-h-12 flex-1" wire:click="tandai({{ $tugas->id }}, '{{ $berikutnya->value }}')" wire:loading.attr="disabled" data-test="maju-{{ $tugas->id }}">
                                        {{ __('Tandai :status', ['status' => $berikutnya->label()]) }}
                                    </flux:button>
                                @endif

                                @if ($telepon !== '')
                                    <flux:button class="min-h-12" icon="phone" href="tel:{{ $telepon }}" data-test="telepon-{{ $tugas->id }}">
                                        {{ __('Telepon') }}
                                    </flux:button>
                                @endif
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>

            @if ($this->tugasList->hasPages())
                <div>{{ $this->tugasList->links() }}</div>
            @endif
        @endif

        <flux:modal wire:model.self="modalSelesai" class="w-full md:w-96">
            @if ($this->tugasSelesai)
                @php
                    $bayarQr = $this->tugasSelesai->metode_bayar === MetodePembayaran::Qr;
                @endphp
                <form wire:submit="selesaikan" class="flex flex-col gap-5">
                    <div>
                        <flux:heading size="lg">{{ __('Selesaikan Pesanan #COD-:id', ['id' => $this->tugasSelesai->id]) }}</flux:heading>
                        <flux:text class="mt-1">{{ __('Status selesai tidak bisa diubah lagi.') }}</flux:text>
                    </div>

                    <flux:error name="status" />

                    <div class="rounded-xl bg-surface-low p-4 text-center">
                        <span class="block text-xs text-muted">{{ __('Total tagihan · :metode', ['metode' => $this->tugasSelesai->metode_bayar->label()]) }}</span>
                        <span class="text-2xl font-bold text-primary">Rp{{ number_format($this->tugasSelesai->total_harga, 0, ',', '.') }}</span>
                    </div>

                    @if ($bayarQr)
                        @include('partials.qr-cabang', ['urlQr' => $this->urlQr])
                    @endif

                    <flux:field>
                        <flux:checkbox
                            wire:model="pembayaranDikonfirmasi"
                            :label="$bayarQr ? __('Saya sudah melihat bukti pembayaran QR di ponsel pelanggan') : __('Saya sudah menerima pembayaran tunai')"
                            data-test="konfirmasi-bayar"
                        />
                    </flux:field>

                    <div class="flex justify-end gap-2">
                        <flux:modal.close>
                            <flux:button type="button" variant="ghost">{{ __('Tutup') }}</flux:button>
                        </flux:modal.close>
                        <flux:button type="submit" variant="primary" data-test="simpan-selesai">{{ __('Selesaikan') }}</flux:button>
                    </div>
                </form>
            @endif
        </flux:modal>
    @endif
</section>
