<?php

namespace App\Services;

use App\Models\Pelanggan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu data pelanggan per nomor HP, baik disimpan staf lewat COD manual maupun didaftarkan sendiri (US-33).
 *
 * Pendaftaran tidak memakai OTP, jadi siapa pun bisa mendaftar dengan nomor orang lain. Karena itu pesanan dan alamat
 * yang dicatat staf baru terlihat oleh akun setelah staf mengonfirmasi pemilik nomornya.
 */
class DataPelangganService
{
    public function __construct(
        private readonly CustomerPhoneService $phoneService,
    ) {}

    /**
     * Cari dengan nomor HP lengkap. Tidak ada pencarian sebagian agar data pelanggan tidak bisa ditelusuri.
     */
    public function cari(string $noHp): ?Pelanggan
    {
        return Pelanggan::query()->where('no_hp', $this->phoneService->normalize($noHp))->first();
    }

    /**
     * Nama dan alamat untuk mengisi form COD manual. Selama nomor belum dikonfirmasi, catatan staf lebih dipercaya
     * daripada isian akun, karena akun itu mungkin bukan milik pemilik nomor.
     *
     * @return array{nama: string, alamat: string}
     */
    public function isianPesanan(Pelanggan $pelanggan): array
    {
        $terakhir = $this->pesananDicatatStaf($pelanggan)->latest('id')->first();

        if ($terakhir !== null && ! $pelanggan->nomorDikonfirmasi()) {
            return ['nama' => (string) $terakhir->nama_pemesan, 'alamat' => (string) $terakhir->alamat_antar];
        }

        return ['nama' => $pelanggan->nama, 'alamat' => (string) ($pelanggan->alamat ?? $terakhir?->alamat_antar)];
    }

    /**
     * Simpan data dari COD manual. Data yang sudah menjadi akun tidak diubah; hanya pemiliknya yang boleh mengubahnya.
     */
    public function simpanDariStaf(User $staf, string $nama, string $noHp, string $alamat): Pelanggan
    {
        return DB::transaction(function () use ($staf, $nama, $noHp, $alamat): Pelanggan {
            $nomor = $this->phoneService->normalize($noHp);
            $pelanggan = Pelanggan::query()->createOrFirst(['no_hp' => $nomor], ['nama' => $nama, 'alamat' => $alamat]);

            if ($pelanggan->wasRecentlyCreated) {
                $pelanggan->disimpan_oleh = $staf->id;
                $pelanggan->save();

                return $pelanggan;
            }

            $terkunci = Pelanggan::query()->lockForUpdate()->findOrFail($pelanggan->id);

            if (! $terkunci->punyaAkun()) {
                $terkunci->nama = $nama;
                $terkunci->alamat = $alamat;
                $terkunci->save();
            }

            return $terkunci;
        });
    }

    /**
     * Daftarkan akun nomor HP. Data yang disimpan staf dilanjutkan; nomor yang sudah punya akun ditolak.
     *
     * @throws ValidationException
     */
    public function daftarkan(string $nama, string $noHp, string $password): Pelanggan
    {
        return DB::transaction(function () use ($nama, $noHp, $password): Pelanggan {
            $nomor = $this->phoneService->normalize($noHp);
            $pelanggan = Pelanggan::query()->where('no_hp', $nomor)->lockForUpdate()->first() ?? new Pelanggan;

            if ($pelanggan->punyaAkun()) {
                throw $this->nomorTerdaftar();
            }

            $pelanggan->nama = $nama;
            $pelanggan->no_hp = $nomor;
            $pelanggan->password = $password;
            // Alamat dari staf tetap ada di pesanannya, dan diisi kembali saat nomor dikonfirmasi.
            $pelanggan->alamat = null;
            $pelanggan->save();

            return $pelanggan;
        });
    }

    /**
     * Pasang nomor HP pada akun (misalnya akun Google). Data yang disimpan staf dengan nomor itu digabung ke akun ini.
     *
     * @throws ValidationException
     */
    public function pasangNomor(Pelanggan $akun, string $noHp): void
    {
        $nomor = $this->phoneService->normalize($noHp);

        if ($akun->no_hp === $nomor) {
            return;
        }

        DB::transaction(function () use ($akun, $nomor): void {
            $dataStaf = Pelanggan::query()->where('no_hp', $nomor)->lockForUpdate()->first();

            if ($dataStaf?->punyaAkun()) {
                throw $this->nomorTerdaftar();
            }

            if ($dataStaf !== null) {
                Transaksi::query()->where('pelanggan_id', $dataStaf->id)->update(['pelanggan_id' => $akun->id]);
                $akun->disimpan_oleh = $dataStaf->disimpan_oleh;
                $dataStaf->delete();
            }

            // Konfirmasi berlaku untuk satu nomor, jadi nomor baru harus dikonfirmasi lagi.
            $akun->no_hp = $nomor;
            $akun->nomor_dikonfirmasi_pada = null;
            $akun->kode_konfirmasi = null;
            $akun->save();
        });
    }

    /**
     * Apakah ada pesanan dari staf yang belum boleh dilihat akun ini.
     */
    public function adaDataTersembunyi(Pelanggan $akun): bool
    {
        return ! $akun->nomorDikonfirmasi() && $this->pesananDicatatStaf($akun)->exists();
    }

    /**
     * Kode yang dikirim pelanggan dari WhatsApp-nya sendiri ke depot.
     */
    public function kodeKonfirmasi(Pelanggan $akun): string
    {
        if ($akun->kode_konfirmasi === null) {
            $akun->kode_konfirmasi = 'AUF-'.str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $akun->save();
        }

        return $akun->kode_konfirmasi;
    }

    /**
     * Konfirmasi pemilik nomor. Nomor yang tidak ada dan kode yang salah mendapat pesan yang sama.
     *
     * @throws ValidationException
     */
    public function konfirmasiNomor(string $noHp, string $kode): Pelanggan
    {
        return DB::transaction(function () use ($noHp, $kode): Pelanggan {
            $akun = Pelanggan::query()->where('no_hp', $this->phoneService->normalize($noHp))->lockForUpdate()->first();
            $angka = preg_replace('/\D/', '', $kode) ?? '';

            if ($akun?->kode_konfirmasi === null || ! hash_equals(substr($akun->kode_konfirmasi, 4), $angka)) {
                throw ValidationException::withMessages([
                    'kode' => __('Kode tidak cocok dengan nomor HP ini. Periksa lagi pesan dari pelanggan.'),
                ]);
            }

            $akun->nomor_dikonfirmasi_pada = now();
            $akun->kode_konfirmasi = null;
            $akun->alamat ??= $this->pesananDicatatStaf($akun)->latest('id')->value('alamat_antar');
            $akun->save();

            return $akun;
        });
    }

    /**
     * @return Builder<Transaksi>
     */
    private function pesananDicatatStaf(Pelanggan $pelanggan): Builder
    {
        return Transaksi::query()->where('pelanggan_id', $pelanggan->id)->whereNotNull('dicatat_oleh');
    }

    private function nomorTerdaftar(): ValidationException
    {
        return ValidationException::withMessages(['phone' => [__(CustomerPhoneService::DUPLICATE_PHONE_MESSAGE)]]);
    }
}
