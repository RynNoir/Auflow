<?php

use App\Enums\Role;
use App\Models\Pelanggan;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\CustomerPhoneService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Reset Password Pelanggan')]
class extends Component {
    /**
     * Input pencarian nomor HP pelanggan.
     */
    public string $cari_no_hp = '';

    /**
     * Penanda bahwa pencarian sudah dijalankan.
     */
    public bool $sudahMencari = false;

    /**
     * ID pelanggan hasil pencarian (dikunci di sisi server).
     */
    #[Locked]
    public ?int $pelangganId = null;

    /**
     * Kata sandi sementara yang dibuat staf untuk pelanggan.
     */
    public string $password_sementara = '';

    /**
     * Konfirmasi bahwa staf sudah memverifikasi identitas pelanggan.
     */
    public bool $konfirmasi_verifikasi = false;

    /**
     * Ringkasan hasil reset password sementara (ditampilkan sekali setelah simpan).
     *
     * @var array{nama: string, no_hp: string, password_sementara: string, wa_url: string}|null
     */
    public ?array $hasilReset = null;

    public function mount(): void
    {
        $this->staf();
    }

    public function hydrate(): void
    {
        $this->staf();
    }

    /**
     * Memastikan hanya Kasir dan Admin Cabang yang berhak mengakses halaman ini.
     */
    private function staf(): User
    {
        /** @var User|null $user */
        $user = Auth::user();

        abort_unless($user instanceof User && in_array($user->role, [Role::Kasir, Role::AdminCabang], true), 403);

        return $user;
    }

    /**
     * Memeriksa apakah staf terikat pada cabang yang aktif.
     */
    #[Computed]
    public function cabangAktif(): bool
    {
        $staf = $this->staf();

        return $staf->cabang_id !== null && (bool) $staf->cabang?->is_active;
    }

    /**
     * Model pelanggan terpilih hasil pencarian.
     */
    #[Computed]
    public function pelangganTerpilih(): ?Pelanggan
    {
        if ($this->pelangganId === null) {
            return null;
        }

        return Pelanggan::query()->find($this->pelangganId);
    }

    /**
     * Ringkasan jumlah pesanan untuk membantu staf memverifikasi identitas pelanggan.
     */
    #[Computed]
    public function jumlahPesananPelanggan(): int
    {
        if ($this->pelangganId === null) {
            return 0;
        }

        return Transaksi::query()->where('pelanggan_id', $this->pelangganId)->count();
    }

    /**
     * Cari akun pelanggan berdasarkan nomor HP (dinormalisasi ke format 62...).
     */
    public function cariPelanggan(): void
    {
        $this->staf();
        abort_unless($this->cabangAktif, 403);

        $this->hasilReset = null;
        $this->resetErrorBag();

        $this->validate([
            'cari_no_hp' => ['required', 'string', 'max:30'],
        ], [
            'cari_no_hp.required' => __('Masukkan nomor WhatsApp / HP pelanggan terlebih dahulu.'),
            'cari_no_hp.max' => __('Nomor HP terlalu panjang.'),
        ]);

        $normalized = app(CustomerPhoneService::class)->normalize($this->cari_no_hp);

        if (strlen($normalized) < 8) {
            $this->addError('cari_no_hp', __('Format nomor HP tidak sah. Masukkan minimal 8 digit angka.'));
            $this->pelangganId = null;
            $this->sudahMencari = false;

            return;
        }

        $pelanggan = Pelanggan::query()->where('no_hp', $normalized)->first();

        $this->pelangganId = $pelanggan?->id;
        $this->sudahMencari = true;
        $this->password_sementara = '';
        $this->konfirmasi_verifikasi = false;
        unset($this->pelangganTerpilih, $this->jumlahPesananPelanggan);
    }

    /**
     * Mengisi kata sandi sementara acak 10 karakter agar mudah dibacakan/dikirim ke pelanggan.
     */
    public function buatPasswordAcak(): void
    {
        $this->staf();
        abort_unless($this->cabangAktif, 403);

        $this->password_sementara = Str::password(10, letters: true, numbers: true, symbols: false, spaces: false);
        $this->resetErrorBag('password_sementara');
    }

    /**
     * Simpan kata sandi sementara dan tandai pelanggan wajib menggantinya saat login.
     */
    public function resetPasswordSementara(): void
    {
        $this->staf();
        abort_unless($this->cabangAktif, 403);

        if ($this->pelangganId === null) {
            $this->addError('cari_no_hp', __('Cari dan pilih akun pelanggan terlebih dahulu.'));

            return;
        }

        $this->validate([
            'password_sementara' => ['required', 'string', 'min:8', 'max:100'],
            'konfirmasi_verifikasi' => ['accepted'],
        ], [
            'password_sementara.required' => __('Kata sandi sementara wajib diisi.'),
            'password_sementara.min' => __('Kata sandi sementara minimal 8 karakter.'),
            'password_sementara.max' => __('Kata sandi sementara maksimal 100 karakter.'),
            'konfirmasi_verifikasi.accepted' => __('Centang konfirmasi bahwa identitas pelanggan sudah diverifikasi.'),
        ]);

        $plainPassword = $this->password_sementara;

        $pelanggan = DB::transaction(function () use ($plainPassword): ?Pelanggan {
            $target = Pelanggan::query()->lockForUpdate()->find($this->pelangganId);

            if (! $target instanceof Pelanggan || $target->no_hp === null || $target->no_hp === '' || ! $target->hasPassword()) {
                return null;
            }

            $target->password = $plainPassword;
            $target->wajib_ganti_password = true;
            $target->setRememberToken(Str::random(60));
            $target->save();

            return $target;
        });

        if (! $pelanggan instanceof Pelanggan) {
            $this->addError('password_sementara', __('Akun pelanggan ini tidak dapat direset kata sandinya (akun Google tanpa kata sandi atau tidak ditemukan).'));

            return;
        }

        $cleanPhone = preg_replace('/\D+/', '', (string) $pelanggan->no_hp);
        $pesanWa = "Halo {$pelanggan->nama}, kata sandi sementara akun Auflow Anda adalah: {$plainPassword}. Silakan masuk dan segera buat kata sandi baru Anda.";

        $this->hasilReset = [
            'nama' => $pelanggan->nama,
            'no_hp' => (string) $pelanggan->no_hp,
            'password_sementara' => $plainPassword,
            'wa_url' => 'https://wa.me/'.$cleanPhone.'?text='.rawurlencode($pesanWa),
        ];

        $this->password_sementara = '';
        $this->konfirmasi_verifikasi = false;
        unset($this->pelangganTerpilih);

        Flux::toast(
            variant: 'success',
            heading: __('Password Sementara Dibuat'),
            text: __('Pelanggan akan diminta mengganti kata sandi saat masuk berikutnya.'),
        );
    }

    /**
     * Reset pencarian untuk memproses pelanggan lain.
     */
    public function resetPencarian(): void
    {
        $this->reset(['cari_no_hp', 'sudahMencari', 'pelangganId', 'password_sementara', 'konfirmasi_verifikasi', 'hasilReset']);
        $this->resetErrorBag();
        unset($this->pelangganTerpilih, $this->jumlahPesananPelanggan);
    }
}; ?>

<section class="flex w-full flex-col gap-6">
    {{-- Header Halaman --}}
    <div class="flex flex-col gap-1 rounded-2xl bg-white p-6 shadow-card">
        <span class="text-xs font-semibold uppercase tracking-wider text-primary">{{ __('Bantuan Akun Pelanggan') }}</span>
        <flux:heading size="xl" level="1" class="text-deep!">{{ __('Reset Password Pelanggan') }}</flux:heading>
        <flux:text class="text-muted!">
            {{ __('Verifikasi identitas pelanggan akun nomor HP, lalu buat kata sandi sementara yang wajib diganti saat pelanggan masuk.') }}
        </flux:text>
    </div>

    @if (! $this->cabangAktif)
        <div class="flex items-start gap-3 rounded-2xl border border-warning/30 bg-warning-soft/50 p-5" data-test="pesan-cabang-tidak-aktif">
            <flux:icon.exclamation-triangle variant="mini" class="mt-0.5 size-5 shrink-0 text-warning" />
            <div class="space-y-1">
                <p class="text-sm font-bold text-ink">{{ __('Cabang Tidak Aktif atau Belum Terhubung') }}</p>
                <p class="text-xs text-muted">
                    {{ __('Akun Anda belum terhubung ke cabang yang aktif sehingga fitur reset password pelanggan tidak tersedia. Hubungi Super Admin untuk bantuan.') }}
                </p>
            </div>
        </div>
    @else
        {{-- Kartu Pencarian Nomor HP Pelanggan --}}
        <div class="rounded-2xl bg-white p-6 shadow-card">
            <form wire:submit="cariPelanggan" class="flex flex-col gap-4">
                <div>
                    <flux:heading size="lg">{{ __('1. Cari Akun Nomor HP') }}</flux:heading>
                    <flux:text class="mt-0.5 text-muted!">
                        {{ __('Masukkan nomor WhatsApp / HP pelanggan (contoh: 081234567890 atau +6281234567890).') }}
                    </flux:text>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                    <div class="flex-1">
                        <flux:input
                            wire:model="cari_no_hp"
                            :label="__('Nomor WhatsApp / HP Pelanggan')"
                            type="tel"
                            placeholder="081234567890"
                            data-test="input-cari-hp"
                        />
                        <flux:error name="cari_no_hp" />
                    </div>

                    <div class="flex gap-2 sm:pt-6">
                        <flux:button
                            type="submit"
                            variant="primary"
                            icon="magnifying-glass"
                            wire:loading.attr="disabled"
                            wire:target="cariPelanggan"
                            data-test="btn-cari-pelanggan"
                        >
                            <span wire:loading.remove wire:target="cariPelanggan">{{ __('Cari Akun') }}</span>
                            <span wire:loading wire:target="cariPelanggan">{{ __('Mencari…') }}</span>
                        </flux:button>

                        @if ($sudahMencari)
                            <flux:button
                                type="button"
                                variant="ghost"
                                wire:click="resetPencarian"
                                data-test="btn-reset-pencarian"
                            >
                                {{ __('Bersihkan') }}
                            </flux:button>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        {{-- Hasil Pencarian --}}
        @if ($sudahMencari && $this->pelangganTerpilih === null)
            <div class="flex flex-col items-center justify-center rounded-2xl bg-white py-10 px-6 text-center shadow-card" data-test="empty-pelanggan">
                <div class="mb-3 flex size-12 items-center justify-center rounded-2xl bg-surface-low text-muted">
                    <flux:icon.user class="size-6" />
                </div>
                <flux:heading>{{ __('Akun Pelanggan Tidak Ditemukan') }}</flux:heading>
                <flux:text class="mt-1 max-w-md text-muted!">
                    {{ __('Tidak ada akun pelanggan yang terdaftar dengan nomor HP tersebut. Periksa kembali angka nomor yang dimasukkan.') }}
                </flux:text>
            </div>
        @elseif ($this->pelangganTerpilih !== null)
            @php($pelanggan = $this->pelangganTerpilih)

            <div class="grid gap-6 lg:grid-cols-2">
                {{-- Kartu Verifikasi Identitas --}}
                <div class="flex flex-col gap-4 rounded-2xl bg-white p-6 shadow-card" data-test="kartu-identitas-pelanggan">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wider text-primary">{{ __('2. Verifikasi Identitas') }}</span>
                            <flux:heading size="lg" class="mt-0.5">{{ $pelanggan->nama }}</flux:heading>
                        </div>

                        @if (! $pelanggan->punyaAkun())
                            <span class="rounded-full bg-surface-low px-3 py-1 text-xs font-semibold text-muted">
                                {{ __('Belum punya akun') }}
                            </span>
                        @elseif (! $pelanggan->hasPassword())
                            <span class="rounded-full bg-surface-low px-3 py-1 text-xs font-semibold text-muted">
                                {{ __('Akun Google') }}
                            </span>
                        @elseif ($pelanggan->wajib_ganti_password)
                            <span class="rounded-full bg-warning-soft px-3 py-1 text-xs font-semibold text-warning" data-test="badge-wajib-ganti">
                                {{ __('Wajib Ganti Password') }}
                            </span>
                        @else
                            <span class="rounded-full bg-success-soft px-3 py-1 text-xs font-semibold text-success">
                                {{ __('Akun Nomor HP') }}
                            </span>
                        @endif
                    </div>

                    <dl class="grid gap-3 rounded-xl border border-line bg-surface-low/50 p-4 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-muted">{{ __('Nomor HP') }}</dt>
                            <dd class="font-semibold text-ink" data-test="detail-no-hp">{{ $pelanggan->no_hp }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-muted">{{ __('Total Riwayat Pesanan') }}</dt>
                            <dd class="font-semibold text-ink">{{ $this->jumlahPesananPelanggan }} {{ __('pesanan') }}</dd>
                        </div>
                        @if ($pelanggan->alamat)
                            <div class="border-t border-line pt-2">
                                <dt class="text-xs text-muted">{{ __('Alamat Terakhir') }}</dt>
                                <dd class="mt-0.5 text-xs font-medium text-ink">{{ $pelanggan->alamat }}</dd>
                            </div>
                        @endif
                    </dl>

                    <div class="rounded-xl border border-info/20 bg-info-soft/40 p-3.5 text-xs text-muted">
                        <strong class="font-semibold text-ink">{{ __('Panduan Verifikasi:') }}</strong>
                        {{ __('Pastikan nama, nomor HP, atau detail alamat/pesanan terakhir sesuai dengan pengakuan pelanggan sebelum membuat kata sandi sementara.') }}
                    </div>
                </div>

                {{-- Form Pembuatan Password Sementara --}}
                <div class="rounded-2xl bg-white p-6 shadow-card">
                    @if (! $pelanggan->punyaAkun())
                        <div class="flex flex-col gap-1 rounded-xl border border-info/20 bg-info-soft/40 p-4" data-test="peringatan-belum-punya-akun">
                            <p class="text-sm font-bold text-ink">{{ __('Pelanggan ini belum mendaftar') }}</p>
                            <p class="text-xs text-muted">{{ __('Datanya baru disimpan depot dari pesanan COD. Arahkan pelanggan untuk mendaftar di website memakai nomor HP ini.') }}</p>
                        </div>
                    @elseif (! $pelanggan->hasPassword())
                        <div class="flex items-start gap-3 rounded-xl border border-warning/30 bg-warning-soft/50 p-4" data-test="peringatan-akun-google">
                            <flux:icon.exclamation-triangle variant="mini" class="mt-0.5 size-5 shrink-0 text-warning" />
                            <div class="space-y-1">
                                <p class="text-sm font-bold text-ink">{{ __('Akun Login Google Tidak Memakai Kata Sandi') }}</p>
                                <p class="text-xs text-muted leading-relaxed">
                                    {{ __('Pelanggan ini masuk menggunakan akun Google dan tidak memiliki kata sandi nomor HP. Arahkan pelanggan untuk menekan tombol "Masuk dengan Google" di halaman login.') }}
                                </p>
                            </div>
                        </div>
                    @else
                        <form wire:submit="resetPasswordSementara" class="flex flex-col gap-5">
                            <div>
                                <span class="text-xs font-semibold uppercase tracking-wider text-primary">{{ __('3. Buat Kata Sandi Sementara') }}</span>
                                <flux:heading size="lg" class="mt-0.5">{{ __('Atur Kata Sandi Sementara') }}</flux:heading>
                            </div>

                            <flux:field>
                                <div class="flex items-center justify-between gap-2">
                                    <flux:label>{{ __('Kata Sandi Sementara') }}</flux:label>
                                    <button
                                        type="button"
                                        wire:click="buatPasswordAcak"
                                        class="text-xs font-semibold text-primary hover:underline cursor-pointer"
                                        data-test="btn-generate-password"
                                    >
                                        {{ __('Buat Acak') }}
                                    </button>
                                </div>
                                <flux:input
                                    wire:model="password_sementara"
                                    type="text"
                                    autocomplete="off"
                                    placeholder="{{ __('Minimal 8 karakter') }}"
                                    data-test="input-password-sementara"
                                />
                                <flux:description>{{ __('Berikan kata sandi ini kepada pelanggan yang sudah terverifikasi. Saat login, pelanggan wajib langsung menggantinya.') }}</flux:description>
                                <flux:error name="password_sementara" />
                            </flux:field>

                            <flux:field>
                                <flux:checkbox
                                    wire:model="konfirmasi_verifikasi"
                                    :label="__('Saya sudah memverifikasi identitas pelanggan ini secara langsung atau melalui WhatsApp.')"
                                    data-test="checkbox-verifikasi"
                                />
                                <flux:error name="konfirmasi_verifikasi" />
                            </flux:field>

                            <flux:button
                                type="submit"
                                variant="primary"
                                icon="key"
                                wire:loading.attr="disabled"
                                wire:target="resetPasswordSementara"
                                data-test="btn-simpan-reset"
                            >
                                <span wire:loading.remove wire:target="resetPasswordSementara">{{ __('Simpan Kata Sandi Sementara') }}</span>
                                <span wire:loading wire:target="resetPasswordSementara">{{ __('Menyimpan…') }}</span>
                            </flux:button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        {{-- Ringkasan Setelah Berhasil Reset --}}
        @if ($hasilReset !== null)
            <div class="rounded-2xl border border-success/30 bg-success-soft/40 p-6 shadow-card" data-test="kartu-hasil-reset">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="space-y-1.5">
                        <div class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-success">
                            <flux:icon.check-circle variant="mini" class="size-4" />
                            <span>{{ __('Kata Sandi Sementara Berhasil Disimpan') }}</span>
                        </div>
                        <p class="text-sm text-ink">
                            {{ __('Pelanggan :nama (:hp) kini wajib mengganti kata sandi pada login berikutnya.', ['nama' => $hasilReset['nama'], 'hp' => $hasilReset['no_hp']]) }}
                        </p>
                        <div class="inline-flex items-center gap-2 rounded-xl border border-line bg-white px-3.5 py-2 text-sm">
                            <span class="text-xs text-muted">{{ __('Password sementara:') }}</span>
                            <code class="font-mono font-bold text-primary" data-test="hasil-password-sementara">{{ $hasilReset['password_sementara'] }}</code>
                        </div>
                    </div>

                    <div class="shrink-0">
                        <a
                            href="{{ $hasilReset['wa_url'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-primary-strong"
                            data-test="link-wa-kirim-password"
                        >
                            <flux:icon.chat-bubble-left-right variant="mini" class="size-4" />
                            <span>{{ __('Kirim via WhatsApp') }}</span>
                        </a>
                    </div>
                </div>
            </div>
        @endif
    @endif
</section>
