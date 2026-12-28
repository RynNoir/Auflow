<?php

namespace App\Services;

use App\Models\Pelanggan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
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
    /**
     * Jumlah baris per halaman pada daftar pelanggan form COD manual (web dan Android).
     */
    public const PER_HALAMAN_DAFTAR = 10;

    public function __construct(
        private readonly CustomerPhoneService $phoneService,
    ) {}

    /**
     * Cari dengan nomor HP lengkap, dipakai untuk isi otomatis saat nomor diketik.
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
        return $this->isianDari($pelanggan, $this->pesananDicatatStaf($pelanggan)->latest('id')->first());
    }

    /**
     * Daftar semua pelanggan bernomor HP dari semua cabang untuk dipilih di form COD manual, dicari lewat nama atau
     * potongan nomor (keputusan Reyhan, disetujui PO Fikri, 27 Des 2026). Nama dan alamat mengikuti {@see isianPesanan()},
     * jadi alamat akun yang nomornya belum dikonfirmasi tetap tidak ditampilkan.
     *
     * @return LengthAwarePaginator<int, array{id: int, nama: string, no_hp: string, alamat: string}>
     */
    public function daftar(string $cari = '', int $halaman = 1, int $perHalaman = self::PER_HALAMAN_DAFTAR): LengthAwarePaginator
    {
        $cari = trim($cari);
        $query = Pelanggan::query()->whereNotNull('no_hp')->orderBy('nama')->orderBy('id');

        if ($cari !== '') {
            $digit = preg_replace('/\D/', '', $cari) ?? '';

            $query->where(function (Builder $kondisi) use ($cari, $digit): void {
                $kondisi->where('nama', 'like', '%'.$cari.'%');

                if (strlen($digit) >= 3) {
                    $kondisi->orWhere('no_hp', 'like', '%'.(str_starts_with($digit, '0') ? '62'.substr($digit, 1) : $digit).'%');
                }
            });
        }

        $hasil = $query->paginate($perHalaman, ['*'], 'halaman', max(1, $halaman));
        $terakhir = $this->pesananStafTerakhir($hasil->getCollection()->map(fn (Pelanggan $pelanggan): int => $pelanggan->id)->all());

        return $hasil->through(function (Pelanggan $pelanggan) use ($terakhir): array {
            $isian = $this->isianDari($pelanggan, $terakhir[$pelanggan->id] ?? null);

            return [
                'id' => $pelanggan->id,
                'nama' => $isian['nama'],
                'no_hp' => $this->nomorLokal((string) $pelanggan->no_hp),
                'alamat' => $isian['alamat'],
            ];
        });
    }

    /**
     * Nomor tersimpan (62812...) dalam bentuk yang biasa diketik staf (0812...).
     */
    public function nomorLokal(string $noHp): string
    {
        return str_starts_with($noHp, '62') ? '0'.substr($noHp, 2) : $noHp;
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
     * Selama nomor belum dikonfirmasi, catatan staf lebih dipercaya daripada isian akun.
     *
     * @return array{nama: string, alamat: string}
     */
    private function isianDari(Pelanggan $pelanggan, ?Transaksi $terakhir): array
    {
        if ($terakhir !== null && ! $pelanggan->nomorDikonfirmasi()) {
            return ['nama' => (string) $terakhir->nama_pemesan, 'alamat' => (string) $terakhir->alamat_antar];
        }

        return ['nama' => $pelanggan->nama, 'alamat' => (string) ($pelanggan->alamat ?? $terakhir?->alamat_antar)];
    }

    /**
     * Pesanan staf terakhir untuk setiap pelanggan pada satu halaman daftar, dalam dua query.
     *
     * @param  array<int, int>  $pelangganIds
     * @return array<int, Transaksi>
     */
    private function pesananStafTerakhir(array $pelangganIds): array
    {
        if ($pelangganIds === []) {
            return [];
        }

        $idTerakhir = Transaksi::query()
            ->whereIn('pelanggan_id', $pelangganIds)
            ->whereNotNull('dicatat_oleh')
            ->groupBy('pelanggan_id')
            ->selectRaw('MAX(id) as id_terakhir')
            ->pluck('id_terakhir');

        /** @var array<int, Transaksi> */
        return Transaksi::query()
            ->whereIn('id', $idTerakhir)
            ->get(['id', 'pelanggan_id', 'nama_pemesan', 'alamat_antar'])
            ->keyBy('pelanggan_id')
            ->all();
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
