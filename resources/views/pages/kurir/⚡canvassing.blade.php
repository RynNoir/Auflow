<?php

use App\Enums\Kanal;
use App\Enums\MetodePembayaran;
use App\Enums\Role;
use App\Enums\StatusTransaksi;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\CanvassingService;
use App\Services\QrCodeService;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Canvassing')]
class extends Component {
    use WithPagination;

    public string $jumlah = '1';

    public string $metode = 'tunai';

    public bool $qrDikonfirmasi = false;

    public bool $modalPerbaiki = false;

    public ?int $perbaikiId = null;

    public string $jumlahPerbaikan = '';

    public string $metodePerbaikan = 'tunai';

    public bool $qrPerbaikanDikonfirmasi = false;

    public function mount(): void
    {
        $this->kurir();
    }

    public function hydrate(): void
    {
        $this->kurir();
    }

    #[Computed]
    public function cabangAktif(): bool
    {
        return (bool) $this->kurir()->cabang?->is_active;
    }

    #[Computed]
    public function urlQr(): ?string
    {
        $cabang = $this->kurir()->cabang;

        return $cabang === null ? null : app(QrCodeService::class)->getQrCodeUrl($cabang);
    }

    /**
     * Perkiraan di layar; total yang disimpan dihitung ulang oleh CanvassingService.
     */
    #[Computed]
    public function perkiraanTotal(): int
    {
        return max(0, min((int) $this->jumlah, CanvassingService::JUMLAH_MAKSIMAL)) * (int) config('auflow.harga.cod');
    }

    /**
     * Catatan milik kurir; yang ditolak selalu di atas agar segera diperbaiki.
     *
     * @return LengthAwarePaginator<int, Transaksi>
     */
    #[Computed]
    public function catatanList(): LengthAwarePaginator
    {
        return $this->queryCatatan()
            ->with('riwayatStatus')
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [StatusTransaksi::Ditolak->value])
            ->orderByDesc('id')
            ->paginate(10);
    }

    public function updatedMetode(): void
    {
        $this->qrDikonfirmasi = false;
    }

    public function updatedMetodePerbaikan(): void
    {
        $this->qrPerbaikanDikonfirmasi = false;
    }

    public function simpan(): void
    {
        abort_unless($this->cabangAktif, 403);

        $this->validasi('jumlah', 'metode', 'qrDikonfirmasi');

        $catatan = app(CanvassingService::class)->catat($this->kurir(), (int) $this->jumlah, MetodePembayaran::from($this->metode));

        $this->reset('jumlah', 'metode', 'qrDikonfirmasi');
        $this->resetPage();
        Flux::toast(variant: 'success', text: __('Catatan #CV-:id tersimpan dan menunggu verifikasi pembayaran oleh Kasir.', ['id' => $catatan->id]));
    }

    public function bukaPerbaiki(int $catatanId): void
    {
        abort_unless($this->cabangAktif, 403);

        $catatan = $this->queryCatatan()->findOrFail($catatanId);

        $this->resetValidation();
        $this->perbaikiId = $catatan->id;
        $this->jumlahPerbaikan = (string) $catatan->jumlah_galon;
        $this->metodePerbaikan = $catatan->metode_bayar->value;
        $this->qrPerbaikanDikonfirmasi = false;
        $this->modalPerbaiki = true;
    }

    public function simpanPerbaikan(): void
    {
        abort_unless($this->cabangAktif, 403);

        $catatan = $this->queryCatatan()->findOrFail((int) $this->perbaikiId);

        $this->validasi('jumlahPerbaikan', 'metodePerbaikan', 'qrPerbaikanDikonfirmasi');

        app(CanvassingService::class)->perbaiki($catatan, $this->kurir(), (int) $this->jumlahPerbaikan, MetodePembayaran::from($this->metodePerbaikan));

        $this->reset('modalPerbaiki', 'perbaikiId', 'jumlahPerbaikan', 'metodePerbaikan', 'qrPerbaikanDikonfirmasi');
        Flux::toast(variant: 'success', text: __('Catatan #CV-:id diperbaiki dan dikirim lagi ke Kasir.', ['id' => $catatan->id]));
    }

    /**
     * Pembayaran QR wajib dikonfirmasi kurir (PRD §6).
     */
    private function validasi(string $kolomJumlah, string $kolomMetode, string $kolomQr): void
    {
        $this->validate([
            $kolomJumlah => ['required', 'integer', 'min:1', 'max:'.CanvassingService::JUMLAH_MAKSIMAL],
            $kolomMetode => ['required', Rule::enum(MetodePembayaran::class)],
            $kolomQr => [Rule::when($this->{$kolomMetode} === MetodePembayaran::Qr->value, ['accepted'])],
        ], [
            $kolomJumlah.'.required' => __('Jumlah galon wajib diisi.'),
            $kolomJumlah.'.integer' => __('Jumlah galon harus berupa bilangan bulat.'),
            $kolomJumlah.'.min' => __('Jumlah galon minimal 1.'),
            $kolomJumlah.'.max' => __('Jumlah galon maksimal :max per catatan.'),
            $kolomMetode => __('Pilih metode pembayaran yang tersedia.'),
            $kolomQr.'.accepted' => __('Konfirmasi bukti pembayaran QR dulu.'),
        ]);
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
    private function queryCatatan(): Builder
    {
        $kurir = $this->kurir();

        return Transaksi::query()
            ->where('jenis_kanal', Kanal::Canvassing)
            ->where('cabang_id', $kurir->cabang_id)
            ->where('kurir_id', $kurir->id);
    }
}; ?>

<section class="mx-auto flex w-full max-w-3xl flex-col gap-4">
    <div class="flex flex-col gap-1 rounded-2xl bg-white p-5 shadow-card">
        <span class="text-xs font-semibold uppercase tracking-wider text-primary">{{ __('Penjualan Keliling') }}</span>
        <flux:heading size="xl" level="1" class="text-deep!">{{ __('Canvassing') }}</flux:heading>
        <flux:text class="text-muted!">{{ __('Catat satu kali per penjualan. Catatan dihitung setelah Kasir memastikan pembayarannya sesuai.') }}</flux:text>
    </div>

    @if (! $this->cabangAktif)
        <div class="flex items-start gap-3 rounded-2xl border border-danger/20 bg-danger-soft p-5 text-danger" role="alert" data-test="alert-cabang-nonaktif">
            <flux:icon.exclamation-triangle variant="mini" class="mt-0.5 size-5 shrink-0" />
            <div class="text-sm">
                <span class="block font-bold">{{ __('Cabang tidak aktif') }}</span>
                <span>{{ __('Canvassing tidak bisa dicatat sampai cabang diaktifkan kembali oleh Super Admin.') }}</span>
            </div>
        </div>
    @else
        <form wire:submit="simpan" class="flex flex-col gap-5 rounded-2xl bg-white p-5 shadow-card" data-test="form-canvassing">
            <flux:heading size="lg" level="2" class="text-deep!">{{ __('Catat Penjualan') }}</flux:heading>

            <flux:field>
                <flux:label>{{ __('Jumlah galon') }}</flux:label>
                <flux:input wire:model.live.debounce.300ms="jumlah" type="number" inputmode="numeric" min="1" max="500" data-test="input-jumlah" />
                <flux:error name="jumlah" />
            </flux:field>

            <flux:radio.group wire:model.live="metode" variant="segmented" :label="__('Metode pembayaran')" data-test="pilih-metode">
                @foreach (MetodePembayaran::cases() as $pilihan)
                    <flux:radio :value="$pilihan->value" :label="$pilihan->label()" />
                @endforeach
            </flux:radio.group>

            @if ($metode === MetodePembayaran::Qr->value)
                @include('partials.qr-cabang', ['urlQr' => $this->urlQr])

                <flux:field>
                    <flux:checkbox wire:model="qrDikonfirmasi" :label="__('Saya sudah melihat bukti pembayaran QR')" data-test="konfirmasi-qr" />
                </flux:field>
            @endif

            <div class="flex items-center justify-between rounded-xl bg-surface-low p-4">
                <span class="text-sm text-muted">{{ __('Total') }}</span>
                <span class="text-xl font-bold text-primary" data-test="perkiraan-total">Rp{{ number_format($this->perkiraanTotal, 0, ',', '.') }}</span>
            </div>

            <flux:button type="submit" variant="primary" class="min-h-12 w-full" data-test="simpan-canvassing">{{ __('Simpan Catatan') }}</flux:button>
        </form>

        <div class="flex flex-col gap-3 rounded-2xl bg-white p-5 shadow-card">
            <flux:heading size="lg" level="2" class="text-deep!">{{ __('Catatan Saya') }}</flux:heading>

            @forelse ($this->catatanList as $catatan)
                @php
                    $warnaStatus = match ($catatan->status) {
                        StatusTransaksi::Tervalidasi => 'bg-success-soft text-success',
                        StatusTransaksi::Ditolak => 'bg-danger-soft text-danger',
                        default => 'bg-warning-soft text-warning',
                    };
                @endphp
                <article class="flex flex-col gap-3 rounded-xl border border-line p-4" wire:key="catatan-{{ $catatan->id }}" data-test="catatan-{{ $catatan->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="font-bold text-ink">{{ __(':jumlah galon', ['jumlah' => $catatan->jumlah_galon]) }} · Rp{{ number_format($catatan->total_harga, 0, ',', '.') }}</div>
                            <div class="text-xs text-muted">#CV-{{ $catatan->id }} · {{ $catatan->created_at?->translatedFormat('d M Y, H:i') ?? $catatan->tanggal->translatedFormat('d M Y') }} · {{ $catatan->metode_bayar->label() }}</div>
                        </div>
                        <span class="inline-flex shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $warnaStatus }}">{{ $catatan->status->label() }}</span>
                    </div>

                    @if ($catatan->status === StatusTransaksi::Ditolak)
                        <div class="break-words rounded-lg bg-danger-soft p-3 text-sm text-danger" data-test="alasan-tolak">
                            {{ __('Pembayaran tidak sesuai: :alasan', ['alasan' => $catatan->riwayatStatus->last()?->catatan ?? '-']) }}
                        </div>
                        <flux:button class="min-h-11" icon="pencil-square" wire:click="bukaPerbaiki({{ $catatan->id }})" wire:loading.attr="disabled" data-test="perbaiki-{{ $catatan->id }}">
                            {{ __('Perbaiki') }}
                        </flux:button>
                    @endif
                </article>
            @empty
                <div class="flex flex-col items-center py-8 text-center" data-test="catatan-kosong">
                    <flux:icon.banknotes class="size-8 text-muted" />
                    <flux:text class="mt-2 text-muted!">{{ __('Belum ada catatan canvassing.') }}</flux:text>
                </div>
            @endforelse

            @if ($this->catatanList->hasPages())
                <div>{{ $this->catatanList->links() }}</div>
            @endif
        </div>

        <flux:modal wire:model.self="modalPerbaiki" class="w-full md:w-96">
            <form wire:submit="simpanPerbaikan" class="flex flex-col gap-5">
                <div>
                    <flux:heading size="lg">{{ __('Perbaiki Catatan #CV-:id', ['id' => $perbaikiId]) }}</flux:heading>
                    <flux:text class="mt-1">{{ __('Catatan akan dikirim lagi ke Kasir untuk diverifikasi pembayarannya.') }}</flux:text>
                </div>

                <flux:error name="status" />

                <flux:field>
                    <flux:label>{{ __('Jumlah galon') }}</flux:label>
                    <flux:input wire:model="jumlahPerbaikan" type="number" inputmode="numeric" min="1" max="500" />
                    <flux:error name="jumlahPerbaikan" />
                </flux:field>

                <flux:radio.group wire:model.live="metodePerbaikan" variant="segmented" :label="__('Metode pembayaran')">
                    @foreach (MetodePembayaran::cases() as $pilihan)
                        <flux:radio :value="$pilihan->value" :label="$pilihan->label()" />
                    @endforeach
                </flux:radio.group>

                @if ($metodePerbaikan === MetodePembayaran::Qr->value)
                    <flux:field>
                        <flux:checkbox wire:model="qrPerbaikanDikonfirmasi" :label="__('Saya sudah melihat bukti pembayaran QR')" />
                    </flux:field>
                @endif

                <div class="flex justify-end gap-2">
                    <flux:modal.close>
                        <flux:button type="button" variant="ghost">{{ __('Tutup') }}</flux:button>
                    </flux:modal.close>
                    <flux:button type="submit" variant="primary" data-test="simpan-perbaikan">{{ __('Kirim Perbaikan') }}</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</section>
