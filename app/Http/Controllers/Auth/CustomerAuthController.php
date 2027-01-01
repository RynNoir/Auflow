<?php

namespace App\Http\Controllers\Auth;

use App\Concerns\MengarahkanSetelahMasuk;
use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Services\CustomerPhoneService;
use App\Services\DataPelangganService;
use App\Services\KontakAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerAuthController extends Controller
{
    use MengarahkanSetelahMasuk;

    public function __construct(
        protected CustomerPhoneService $phoneService,
        protected DataPelangganService $dataPelanggan,
    ) {}

    /**
     * Tampilkan formulir masuk dan daftar pelanggan.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::guard('pelanggan')->check()) {
            return redirect()->route('pelanggan.pesan');
        }

        $whatsappUrl = app(KontakAdminService::class)->tautan(
            'Halo Admin Auflow, saya lupa kata sandi akun pelanggan saya dan mohon bantuan reset kata sandi.'
        );

        return view('pages.auth.customer-login', [
            'whatsappUrl' => $whatsappUrl,
        ]);
    }

    /**
     * Proses masuk pelanggan dengan nomor HP dan kata sandi.
     */
    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'phone' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'phone.required' => __('Nomor WhatsApp / HP wajib diisi.'),
            'password.required' => __('Kata sandi wajib diisi.'),
        ]);

        $normalizedPhone = $this->phoneService->normalize($request->string('phone')->toString());
        $throttleKey = Str::transliterate('customer_login|'.$normalizedPhone.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'phone' => [__('Terlalu banyak percobaan masuk. Silakan coba lagi dalam :seconds detik.', [
                    'seconds' => RateLimiter::availableIn($throttleKey),
                ])],
            ]);
        }

        $pelanggan = Pelanggan::where('no_hp', $normalizedPhone)->first();

        if (! $pelanggan || ! Hash::check($request->string('password')->toString(), (string) $pelanggan->password)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'phone' => [__('Nomor HP atau kata sandi salah.')],
            ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::guard('pelanggan')->login($pelanggan, $request->boolean('remember'));
        $request->session()->regenerate();

        if ($pelanggan->wajib_ganti_password) {
            return redirect()
                ->route('pelanggan.password.edit')
                ->with('status', __('Anda menggunakan kata sandi sementara. Silakan buat kata sandi baru terlebih dahulu.'));
        }

        $this->buangTujuanAreaLain($request, untukPelanggan: true);

        return redirect()->intended(route('pelanggan.pesan'));
    }

    /**
     * Pendaftaran akun pelanggan baru melalui nomor HP.
     */
    public function register(Request $request): RedirectResponse
    {
        // Batasi pendaftaran per alamat IP agar bot tidak bisa membuat akun palsu secara massal.
        $throttleKey = 'customer_register|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'phone' => [__('Terlalu banyak percobaan pendaftaran. Silakan coba lagi dalam :seconds detik.', [
                    'seconds' => RateLimiter::availableIn($throttleKey),
                ])],
            ]);
        }

        RateLimiter::hit($throttleKey, 60);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => $this->phoneService->rules(),
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => __('Nama lengkap wajib diisi.'),
            'phone.required' => __('Nomor WhatsApp / HP wajib diisi.'),
            'phone.max' => __(CustomerPhoneService::INVALID_FORMAT_MESSAGE),
            'phone.regex' => __(CustomerPhoneService::INVALID_FORMAT_MESSAGE),
            'password.required' => __('Kata sandi wajib diisi.'),
            'password.min' => __('Kata sandi minimal 8 karakter.'),
            'password.confirmed' => __('Konfirmasi kata sandi tidak cocok.'),
        ]);

        $pelanggan = $this->dataPelanggan->daftarkan(
            $request->string('name')->toString(),
            $request->string('phone')->toString(),
            $request->string('password')->toString(),
        );

        Auth::guard('pelanggan')->login($pelanggan);
        $request->session()->regenerate();

        return redirect()->route('home')->with('status', __('Pendaftaran berhasil. Selamat datang di Auflow!'));
    }

    /**
     * Tampilkan formulir lengkapi nomor HP untuk akun pelanggan (misalnya akun Google).
     */
    public function showCompletePhoneForm(): View|RedirectResponse
    {
        /** @var Pelanggan $pelanggan */
        $pelanggan = Auth::guard('pelanggan')->user();

        return view('pages.auth.customer-complete-phone', [
            'pelanggan' => $pelanggan,
        ]);
    }

    /**
     * Simpan nomor HP pelanggan yang belum dilengkapi (Task 3 US-08).
     */
    public function updatePhone(Request $request): RedirectResponse
    {
        /** @var Pelanggan $pelanggan */
        $pelanggan = Auth::guard('pelanggan')->user();

        $request->validate([
            'phone' => $this->phoneService->rules(),
        ], [
            'phone.required' => __('Nomor WhatsApp / HP wajib diisi.'),
            'phone.max' => __(CustomerPhoneService::INVALID_FORMAT_MESSAGE),
            'phone.regex' => __(CustomerPhoneService::INVALID_FORMAT_MESSAGE),
        ]);

        $this->dataPelanggan->pasangNomor($pelanggan, $request->string('phone')->toString());

        return redirect()->route('home')->with('status', __('Nomor WhatsApp berhasil disimpan!'));
    }

    /**
     * Keluar dari sesi pelanggan.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('pelanggan')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
