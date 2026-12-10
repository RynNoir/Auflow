<?php

use App\Enums\Role;
use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * [US-30] Lonceng notifikasi dalam aplikasi untuk staf (guard `web`) dan pelanggan (guard `pelanggan`).
 *
 * Penerima selalu diambil dari guard yang sedang login, sehingga notifikasi akun lain tidak bisa dibaca atau diubah.
 */
new class extends Component {
    private const JUMLAH_DITAMPILKAN = 10;

    #[Locked]
    public string $guard = 'web';

    public function mount(string $guard = 'web'): void
    {
        abort_unless(in_array($guard, ['web', 'pelanggan'], true), 403);

        $this->guard = $guard;
        $this->penerima();
    }

    /**
     * Akun yang sedang login di guard komponen ini.
     */
    private function penerima(): User|Pelanggan
    {
        $akun = Auth::guard($this->guard)->user();

        abort_unless($akun instanceof User || $akun instanceof Pelanggan, 403);

        return $akun;
    }

    #[Computed]
    public function jumlahBelumDibaca(): int
    {
        return $this->penerima()->unreadNotifications()->count();
    }

    /**
     * @return Collection<int, DatabaseNotification>
     */
    #[Computed]
    public function daftar(): Collection
    {
        return $this->penerima()->notifications()->limit(self::JUMLAH_DITAMPILKAN)->get();
    }

    /**
     * Tandai satu notifikasi milik sendiri sebagai dibaca, lalu buka halaman pesanan yang relevan.
     */
    public function buka(string $id): void
    {
        $notifikasi = $this->penerima()->notifications()->whereKey($id)->first();

        if ($notifikasi === null) {
            return;
        }

        $notifikasi->markAsRead();

        if ($this->guard === 'pelanggan') {
            $this->redirectRoute('pelanggan.riwayat');

            return;
        }

        $akun = $this->penerima();
        $tujuan = $akun instanceof User && $akun->role === Role::Kurir ? 'kurir.tugas' : 'cabang.pesanan';

        $this->redirectRoute($tujuan, navigate: true);
    }

    public function tandaiSemuaDibaca(): void
    {
        $this->penerima()->unreadNotifications()->update(['read_at' => now()]);

        unset($this->jumlahBelumDibaca, $this->daftar);
    }
}; ?>

<div class="relative" x-data="{ terbuka: false }" x-on:click.outside="terbuka = false"
    x-on:keydown.escape.window="terbuka = false" wire:poll.30s.visible data-test="notifikasi">
    <button type="button" x-on:click="terbuka = ! terbuka" x-bind:aria-expanded="terbuka" aria-haspopup="true"
        aria-label="{{ $this->jumlahBelumDibaca > 0 ? __('Notifikasi, :jumlah belum dibaca', ['jumlah' => $this->jumlahBelumDibaca]) : __('Notifikasi') }}"
        class="relative flex size-9 items-center justify-center rounded-xl border border-line bg-white text-muted shadow-xs transition hover:bg-surface hover:text-ink focus-visible:outline-2 focus-visible:outline-brand"
        data-test="notifikasi-tombol">
        <flux:icon.bell variant="mini" class="size-4" />

        @if ($this->jumlahBelumDibaca > 0)
            <span
                class="absolute -end-1.5 -top-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-danger px-1 text-[10px] font-bold text-white ring-2 ring-white"
                data-test="notifikasi-badge">
                {{ $this->jumlahBelumDibaca > 9 ? '9+' : $this->jumlahBelumDibaca }}
            </span>
        @endif
    </button>

    <div x-show="terbuka" x-cloak x-transition.origin.top.right
        class="absolute end-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-line bg-white text-start shadow-lg"
        role="dialog" aria-label="{{ __('Daftar notifikasi') }}">
        <div class="flex items-center justify-between gap-2 border-b border-line px-4 py-3">
            <span class="text-sm font-bold text-deep">{{ __('Notifikasi') }}</span>

            @if ($this->jumlahBelumDibaca > 0)
                <button type="button" wire:click="tandaiSemuaDibaca"
                    class="rounded-md px-2 py-1 text-xs font-semibold text-primary transition hover:bg-primary-soft"
                    data-test="notifikasi-tandai-semua">
                    {{ __('Tandai semua dibaca') }}
                </button>
            @endif
        </div>

        @if ($this->daftar->isEmpty())
            <div class="flex flex-col items-center gap-2 px-4 py-8 text-center" data-test="notifikasi-kosong">
                <flux:icon.bell-slash class="size-6 text-muted" />
                <p class="text-sm text-muted">{{ __('Belum ada notifikasi.') }}</p>
            </div>
        @else
            <ul class="max-h-96 divide-y divide-line overflow-y-auto">
                @foreach ($this->daftar as $notifikasi)
                    <li wire:key="notifikasi-{{ $notifikasi->id }}">
                        <button type="button" wire:click="buka('{{ $notifikasi->id }}')"
                            class="flex w-full gap-3 px-4 py-3 text-start transition hover:bg-surface {{ $notifikasi->read_at === null ? 'bg-surface/60' : '' }}"
                            data-test="notifikasi-item">
                            <span
                                class="mt-1.5 size-2 shrink-0 rounded-full {{ $notifikasi->read_at === null ? 'bg-primary' : 'bg-transparent' }}"
                                aria-hidden="true"></span>
                            <span class="grid min-w-0 gap-0.5">
                                <span
                                    class="text-sm {{ $notifikasi->read_at === null ? 'font-bold text-ink' : 'font-semibold text-muted' }}">
                                    {{ $notifikasi->data['judul'] ?? __('Notifikasi') }}
                                    @if ($notifikasi->read_at === null)
                                        <span class="sr-only">({{ __('belum dibaca') }})</span>
                                    @endif
                                </span>
                                <span class="text-xs text-muted">{{ $notifikasi->data['pesan'] ?? '' }}</span>
                                <span class="text-[11px] text-muted">{{ $notifikasi->created_at?->diffForHumans() }}</span>
                            </span>
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
