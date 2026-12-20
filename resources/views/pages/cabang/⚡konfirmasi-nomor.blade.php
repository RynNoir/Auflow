<?php

use App\Enums\Role;
use App\Models\User;
use App\Services\CustomerPhoneService;
use App\Services\DataPelangganService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * [US-33] Kasir/Admin Cabang memastikan pemilik nomor HP lewat kode yang dikirim pelanggan dari WhatsApp.
 */
new #[Title('Konfirmasi Nomor Pelanggan')]
class extends Component {
    private const MAKSIMAL_PERCOBAAN = 5;

    public string $noHp = '';

    public string $kode = '';

    public bool $pengirimSama = false;

    public function mount(): void
    {
        $this->staf();
    }

    public function hydrate(): void
    {
        $this->staf();
    }

    #[Computed]
    public function cabangAktif(): bool
    {
        return (bool) $this->staf()->cabang?->is_active;
    }

    public function konfirmasi(): void
    {
        $staf = $this->staf();
        abort_unless($this->cabangAktif, 403);

        $this->validate([
            'noHp' => app(CustomerPhoneService::class)->rules(),
            'kode' => ['required', 'string', 'max:20'],
            'pengirimSama' => ['accepted'],
        ], [
            'noHp.required' => __('Nomor HP pengirim wajib diisi.'),
            'noHp.regex' => __(CustomerPhoneService::INVALID_FORMAT_MESSAGE),
            'kode.required' => __('Kode dari pelanggan wajib diisi.'),
            'pengirimSama.accepted' => __('Pastikan dulu nomor pengirim WhatsApp sama dengan nomor di atas.'),
        ]);

        $kunci = 'konfirmasi-nomor|'.$staf->id;

        if (RateLimiter::tooManyAttempts($kunci, self::MAKSIMAL_PERCOBAAN)) {
            $this->addError('kode', __('Terlalu banyak percobaan. Coba lagi dalam :detik detik.', ['detik' => RateLimiter::availableIn($kunci)]));

            return;
        }

        RateLimiter::hit($kunci);
        $pelanggan = app(DataPelangganService::class)->konfirmasiNomor($this->noHp, $this->kode);
        RateLimiter::clear($kunci);

        $this->reset('noHp', 'kode', 'pengirimSama');
        Flux::toast(variant: 'success', text: __('Nomor :nama sudah dikonfirmasi. Pesanan yang dicatat depot kini terlihat di akunnya.', ['nama' => $pelanggan->nama]));
    }

    /**
     * Hanya Kasir dan Admin Cabang; diperiksa ulang di setiap request Livewire.
     */
    private function staf(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User && in_array($user->role, [Role::Kasir, Role::AdminCabang], true), 403);

        return $user;
    }
}; ?>

<section class="mx-auto flex w-full max-w-2xl flex-col gap-6">
    <div class="flex flex-col gap-1 rounded-2xl bg-white p-6 shadow-card">
        <span class="text-xs font-semibold uppercase tracking-wider text-primary">{{ __('Data Pelanggan') }}</span>
        <flux:heading size="xl" level="1" class="text-deep!">{{ __('Konfirmasi Nomor Pelanggan') }}</flux:heading>
        <flux:text class="text-muted!">{{ __('Pelanggan yang baru mendaftar mengirim kode lewat WhatsApp. Setelah dikonfirmasi, pesanan yang pernah dicatat depot muncul di akunnya.') }}</flux:text>
    </div>

    @if (! $this->cabangAktif)
        <div class="rounded-2xl border border-danger/20 bg-danger-soft p-5 text-sm text-danger" role="alert" data-test="alert-cabang-nonaktif">
            {{ __('Cabang Anda sedang tidak aktif. Konfirmasi nomor belum bisa dilakukan.') }}
        </div>
    @else
        <form wire:submit="konfirmasi" class="flex flex-col gap-5 rounded-2xl bg-white p-6 shadow-card">
            <flux:field>
                <flux:label>{{ __('Nomor HP pengirim pesan') }}</flux:label>
                <flux:description>{{ __('Salin dari nomor yang mengirim WhatsApp, bukan dari isi pesannya.') }}</flux:description>
                <flux:input wire:model="noHp" type="tel" placeholder="{{ __('Contoh: 081234567890') }}" data-test="input-no-hp" />
                <flux:error name="noHp" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Kode dari pelanggan') }}</flux:label>
                <flux:input wire:model="kode" placeholder="AUF-123456" maxlength="20" autocomplete="off" data-test="input-kode" />
                <flux:error name="kode" />
            </flux:field>

            <flux:field>
                <flux:checkbox wire:model="pengirimSama" :label="__('Pesan ini dikirim dari nomor HP di atas')" data-test="pengirim-sama" />
            </flux:field>

            <flux:button type="submit" variant="primary" class="min-h-12 w-full" data-test="btn-konfirmasi">{{ __('Konfirmasi Nomor') }}</flux:button>
        </form>
    @endif
</section>
