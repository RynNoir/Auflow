<?php

use App\Models\Pelanggan;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Ubah Kata Sandi')]
#[Layout('layouts.pelanggan')]
class extends Component {
    /**
     * Kata sandi saat ini (diisi saat ubah password mandiri).
     */
    public string $current_password = '';

    /**
     * Kata sandi baru.
     */
    public string $password = '';

    /**
     * Konfirmasi kata sandi baru.
     */
    public string $password_confirmation = '';

    /**
     * Penanda sukses untuk ubah password mandiri.
     */
    public bool $berhasil = false;

    public function mount(): void
    {
        $this->authorizePelanggan();
    }

    public function hydrate(): void
    {
        $this->authorizePelanggan();
    }

    /**
     * Pastikan hanya pelanggan terautentikasi (guard `pelanggan`) yang mengakses halaman ini.
     */
    private function authorizePelanggan(): Pelanggan
    {
        /** @var Pelanggan|null $pelanggan */
        $pelanggan = Auth::guard('pelanggan')->user();

        abort_unless($pelanggan instanceof Pelanggan, 403);

        return $pelanggan;
    }

    /**
     * Apakah pelanggan memiliki kata sandi nomor HP (bukan akun Google murni).
     */
    #[Computed]
    public function hasPassword(): bool
    {
        return $this->authorizePelanggan()->hasPassword();
    }

    /**
     * Apakah pelanggan wajib segera mengganti kata sandi sementara.
     */
    #[Computed]
    public function wajibGantiPassword(): bool
    {
        return (bool) $this->authorizePelanggan()->wajib_ganti_password;
    }

    /**
     * Simpan kata sandi baru pelanggan.
     */
    public function simpanPassword(): mixed
    {
        $pelanggan = $this->authorizePelanggan();
        abort_unless($pelanggan->hasPassword(), 403);

        $this->berhasil = false;
        $this->resetErrorBag();

        $wajibGanti = (bool) $pelanggan->wajib_ganti_password;

        $rules = [
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ];

        if (! $wajibGanti) {
            $rules['current_password'] = ['required', 'string'];
        }

        $this->validate($rules, [
            'current_password.required' => __('Kata sandi saat ini wajib diisi.'),
            'password.required' => __('Kata sandi baru wajib diisi.'),
            'password.min' => __('Kata sandi baru minimal 8 karakter.'),
            'password.max' => __('Kata sandi baru maksimal 100 karakter.'),
            'password.confirmed' => __('Konfirmasi kata sandi baru tidak cocok.'),
        ]);

        if (! $wajibGanti && ! Hash::check($this->current_password, (string) $pelanggan->password)) {
            $this->addError('current_password', __('Kata sandi saat ini tidak sesuai.'));

            return null;
        }

        if (Hash::check($this->password, (string) $pelanggan->password)) {
            $this->addError('password', __('Kata sandi baru harus berbeda dari kata sandi sebelumnya.'));

            return null;
        }

        $newPassword = $this->password;

        DB::transaction(function () use ($pelanggan, $newPassword): void {
            /** @var Pelanggan $target */
            $target = Pelanggan::query()->lockForUpdate()->findOrFail($pelanggan->id);
            $target->password = $newPassword;
            $target->wajib_ganti_password = false;
            $target->save();
        });

        $freshPelanggan = $pelanggan->fresh();
        if ($freshPelanggan instanceof Pelanggan) {
            Auth::guard('pelanggan')->setUser($freshPelanggan);
        }

        $this->reset(['current_password', 'password', 'password_confirmation']);
        unset($this->wajibGantiPassword);

        if ($wajibGanti) {
            session()->flash('status', __('Kata sandi baru berhasil disimpan. Akun Anda siap digunakan.'));

            return $this->redirectRoute('pelanggan.pesan', navigate: false);
        }

        $this->berhasil = true;

        Flux::toast(
            variant: 'success',
            heading: __('Kata Sandi Diperbarui'),
            text: __('Kata sandi akun Anda berhasil diubah.'),
        );

        return null;
    }
}; ?>

<div class="py-8 sm:py-12">
    <div class="mx-auto max-w-xl px-4 sm:px-6 lg:px-8">
        {{-- Header Halaman --}}
        <div class="mb-6">
            <span class="text-xs font-semibold uppercase tracking-wider text-primary">{{ __('Keamanan Akun') }}</span>
            <h1 class="mt-1 text-2xl font-extrabold text-deep sm:text-3xl">
                {{ $this->wajibGantiPassword ? __('Buat Kata Sandi Baru') : __('Ubah Kata Sandi') }}
            </h1>
            <p class="mt-1 text-sm text-muted">
                {{ $this->wajibGantiPassword
                    ? __('Anda masuk memakai kata sandi sementara dari depot. Ganti kata sandi Anda sekarang agar akun tetap aman.')
                    : __('Perbarui kata sandi akun nomor HP Anda secara berkala untuk menjaga keamanan akun.') }}
            </p>
        </div>

        @if (! $this->hasPassword)
            <div class="rounded-2xl border border-info/20 bg-white p-6 shadow-card" data-test="info-akun-google">
                <div class="flex items-start gap-3">
                    <flux:icon.information-circle variant="mini" class="mt-0.5 size-5 shrink-0 text-info" />
                    <div class="space-y-2">
                        <h2 class="text-sm font-bold text-ink">{{ __('Akun Login Google') }}</h2>
                        <p class="text-xs leading-relaxed text-muted">
                            {{ __('Akun Anda terhubung melalui Google sehingga tidak menggunakan kata sandi nomor HP. Untuk masuk kembali, cukup gunakan tombol Masuk dengan Google.') }}
                        </p>
                        <a
                            href="{{ route('home') }}"
                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:underline"
                        >
                            &larr; {{ __('Kembali ke Beranda') }}
                        </a>
                    </div>
                </div>
            </div>
        @else
            <div class="rounded-2xl bg-white p-6 shadow-card sm:p-8">
                @if ($this->wajibGantiPassword)
                    <div class="mb-5 flex items-start gap-3 rounded-xl border border-warning/30 bg-warning-soft/50 p-4" data-test="banner-wajib-ganti">
                        <flux:icon.exclamation-triangle variant="mini" class="mt-0.5 size-5 shrink-0 text-warning" />
                        <div class="text-xs leading-relaxed text-ink">
                            <strong class="font-bold">{{ __('Wajib Ganti Kata Sandi Sementara') }}</strong>
                            <p class="mt-0.5 text-muted">
                                {{ __('Sebelum memesan air galon atau melihat riwayat pesanan, buat kata sandi baru pribadi Anda (minimal 8 karakter).') }}
                            </p>
                        </div>
                    </div>
                @endif

                @if ($berhasil)
                    <div class="mb-5 flex items-start gap-3 rounded-xl border border-success/30 bg-success-soft/50 p-4" data-test="alert-ubah-password-sukses">
                        <flux:icon.check-circle variant="mini" class="mt-0.5 size-5 shrink-0 text-success" />
                        <div class="text-xs leading-relaxed text-ink">
                            <strong class="font-bold">{{ __('Kata sandi berhasil diperbarui.') }}</strong>
                            <p class="mt-0.5 text-muted">{{ __('Gunakan kata sandi baru tersebut saat Anda masuk kembali nanti.') }}</p>
                        </div>
                    </div>
                @endif

                <form wire:submit="simpanPassword" class="flex flex-col gap-5">
                    @if (! $this->wajibGantiPassword)
                        <flux:field>
                            <flux:label>{{ __('Kata Sandi Saat Ini') }}</flux:label>
                            <flux:input
                                wire:model="current_password"
                                type="password"
                                viewable
                                required
                                placeholder="{{ __('Masukkan kata sandi saat ini') }}"
                                data-test="input-current-password"
                            />
                            <flux:error name="current_password" />
                        </flux:field>
                    @endif

                    <flux:field>
                        <flux:label>{{ __('Kata Sandi Baru') }}</flux:label>
                        <flux:input
                            wire:model="password"
                            type="password"
                            viewable
                            required
                            placeholder="{{ __('Minimal 8 karakter') }}"
                            data-test="input-new-password"
                        />
                        <flux:error name="password" />
                    </flux:field>

                    <flux:field>
                        <flux:label>{{ __('Konfirmasi Kata Sandi Baru') }}</flux:label>
                        <flux:input
                            wire:model="password_confirmation"
                            type="password"
                            viewable
                            required
                            placeholder="{{ __('Ulangi kata sandi baru') }}"
                            data-test="input-confirm-password"
                        />
                        <flux:error name="password_confirmation" />
                    </flux:field>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <flux:button
                            type="submit"
                            variant="primary"
                            wire:loading.attr="disabled"
                            wire:target="simpanPassword"
                            data-test="btn-simpan-password"
                        >
                            <span wire:loading.remove wire:target="simpanPassword">{{ __('Simpan Kata Sandi Baru') }}</span>
                            <span wire:loading wire:target="simpanPassword">{{ __('Menyimpan…') }}</span>
                        </flux:button>

                        @if (! $this->wajibGantiPassword)
                            <a
                                href="{{ route('home') }}"
                                class="rounded-lg px-4 py-2 text-sm font-medium text-muted transition hover:bg-surface-low hover:text-ink"
                            >
                                {{ __('Kembali') }}
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        @endif
    </div>
</div>
