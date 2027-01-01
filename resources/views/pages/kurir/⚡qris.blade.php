<?php

use App\Enums\Role;
use App\Models\User;
use App\Services\QrCodeService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Kode QRIS cabang kurir, siap ditunjukkan kepada pelanggan saat membayar dengan QR.
 */
new #[Title('QRIS')]
class extends Component {
    public function mount(): void
    {
        $this->kurir();
    }

    public function hydrate(): void
    {
        $this->kurir();
    }

    #[Computed]
    public function namaCabang(): string
    {
        return $this->kurir()->cabang->nama ?? '-';
    }

    #[Computed]
    public function urlQr(): ?string
    {
        $cabang = $this->kurir()->cabang;

        return $cabang === null ? null : app(QrCodeService::class)->getQrCodeUrl($cabang);
    }

    private function kurir(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $user->role === Role::Kurir, 403);

        return $user;
    }
}; ?>

<section class="mx-auto flex w-full max-w-md flex-col gap-4">
    <div class="flex flex-col gap-1 rounded-2xl bg-white p-5 shadow-card">
        <span class="text-xs font-semibold uppercase tracking-wider text-primary">{{ __('Pembayaran QR') }}</span>
        <flux:heading size="xl" level="1" class="text-deep!">{{ __('QRIS') }}</flux:heading>
        <flux:text class="text-muted!">{{ __('Tunjukkan kode ini kepada pelanggan, lalu periksa bukti pembayaran di ponselnya.') }}</flux:text>
    </div>

    <div class="flex flex-col items-center gap-4 rounded-2xl bg-white p-6 text-center shadow-card" data-test="halaman-qris">
        <span class="text-sm font-bold text-ink" data-test="qris-cabang">{{ $this->namaCabang }}</span>
        @include('partials.qr-cabang', ['urlQr' => $this->urlQr])
    </div>
</section>
