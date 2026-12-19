<?php

namespace App\Services;

use App\Enums\Kanal;
use App\Enums\MetodePembayaran;
use App\Enums\Role;
use App\Enums\StatusTransaksi;
use App\Models\Cabang;
use App\Models\Pengeluaran;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Agregasi laporan penjualan, pengeluaran, selisih, dan rekap kinerja kurir (US-20).
 * Hanya menghitung transaksi yang sah menurut PRD §6 (`walk_in` selesai, `cod` selesai, `canvassing` tervalidasi).
 */
class LaporanPenjualanService
{
    public function __construct(
        private readonly PenjualanProdukService $penjualanProduk,
    ) {}

    public const PERIODE_HARIAN = 'harian';

    public const PERIODE_MINGGUAN = 'mingguan';

    public const PERIODE_BULANAN = 'bulanan';

    /**
     * Menghitung rentang tanggal awal dan akhir untuk periode terpilih.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function rentangPeriode(string $periode, CarbonImmutable $acuan): array
    {
        return match ($periode) {
            self::PERIODE_MINGGUAN => [
                $acuan->startOfWeek(CarbonInterface::MONDAY)->startOfDay(),
                $acuan->endOfWeek(CarbonInterface::SUNDAY)->endOfDay(),
            ],
            self::PERIODE_BULANAN => [
                $acuan->startOfMonth()->startOfDay(),
                $acuan->endOfMonth()->endOfDay(),
            ],
            default => [
                $acuan->startOfDay(),
                $acuan->endOfDay(),
            ],
        };
    }

    /**
     * Label periode yang mudah dibaca pada header laporan.
     */
    public function labelPeriode(string $periode, CarbonImmutable $dari, CarbonImmutable $sampai): string
    {
        return match ($periode) {
            self::PERIODE_MINGGUAN => $dari->month === $sampai->month && $dari->year === $sampai->year
                ? __(':awal – :akhir', ['awal' => $dari->translatedFormat('j'), 'akhir' => $sampai->translatedFormat('j F Y')])
                : __(':awal – :akhir', ['awal' => $dari->translatedFormat('j M Y'), 'akhir' => $sampai->translatedFormat('j M Y')]),
            self::PERIODE_BULANAN => $dari->translatedFormat('F Y'),
            default => $dari->isToday()
                ? __('Hari ini, :tanggal', ['tanggal' => $dari->translatedFormat('j F Y')])
                : $dari->translatedFormat('j F Y'),
        };
    }

    /**
     * Membuat data laporan lengkap untuk cabang tertentu atau gabungan semua cabang (`$cabangId = null`).
     *
     * @return array{
     *     ringkasan: array{totalPendapatan: int, totalTransaksi: int, totalGalon: int, totalGalonBaru: int, totalPengeluaran: int, selisih: int},
     *     perKanal: list<array{kanal: Kanal, jumlahTransaksi: int, jumlahGalon: int, jumlahGalonBaru: int, pendapatan: int, persenPendapatan: int}>,
     *     perProduk: list<array{produk: string, nama: string, jumlah: int, pendapatan: int}>,
     *     pengeluaranPerKategori: list<array{kode: string, label: string, jumlahCatatan: int, total: int}>,
     *     perCabang: list<array{id: int, nama: string, aktif: bool, jumlahTransaksi: int, jumlahGalon: int, pendapatan: int, pengeluaran: int, selisih: int, kanal: array<string, array{jumlah: int, pendapatan: int}>}>,
     *     rekapHarian: list<array{tanggal: CarbonImmutable, jumlahTransaksi: int, jumlahGalon: int, jumlahGalonBaru: int, pendapatan: int, pengeluaran: int, selisih: int}>,
     *     rekapKurir: list<array{kurirId: int, nama: string, cabangNama: string, aktif: bool, antaranSelesai: int, antaranDibatalkan: int, galonTerantar: int, galonBaruTerantar: int, setoranTunaiCod: int}>
     * }
     */
    public function buatLaporan(CarbonInterface $dari, CarbonInterface $sampai, ?int $cabangId = null): array
    {
        $barisKanal = Transaksi::ringkasanPerCabangDanKanal($dari, $sampai, $cabangId);
        $perProduk = $this->penjualanProduk->perProduk($dari, $sampai, $cabangId);

        $totalPendapatan = (int) $barisKanal->sum('pendapatan');
        $totalTransaksi = (int) $barisKanal->sum('jumlah_transaksi');
        $totalGalon = $this->penjualanProduk->pisahGalon($perProduk);

        $perKanal = [];
        foreach (Kanal::cases() as $kanal) {
            $milikKanal = $barisKanal->where('jenis_kanal', $kanal);
            $pendapatan = (int) $milikKanal->sum('pendapatan');
            $galon = $this->penjualanProduk->pisahGalon($perProduk->where('kanal', $kanal));

            $perKanal[] = [
                'kanal' => $kanal,
                'jumlahTransaksi' => (int) $milikKanal->sum('jumlah_transaksi'),
                'jumlahGalon' => $galon['isiUlang'] + $galon['galonBaru'],
                'jumlahGalonBaru' => $galon['galonBaru'],
                'pendapatan' => $pendapatan,
                'persenPendapatan' => $totalPendapatan > 0 ? (int) round($pendapatan / $totalPendapatan * 100) : 0,
            ];
        }

        $pengeluaranPerKategori = $this->agregatPengeluaranPerKategori($dari, $sampai, $cabangId);
        $totalPengeluaran = array_sum(array_column($pengeluaranPerKategori, 'total'));

        return [
            'ringkasan' => [
                'totalPendapatan' => $totalPendapatan,
                'totalTransaksi' => $totalTransaksi,
                'totalGalon' => $totalGalon['isiUlang'] + $totalGalon['galonBaru'],
                'totalGalonBaru' => $totalGalon['galonBaru'],
                'totalPengeluaran' => $totalPengeluaran,
                'selisih' => $totalPendapatan - $totalPengeluaran,
            ],
            'perKanal' => $perKanal,
            'perProduk' => $this->penjualanProduk->daftarProduk($perProduk),
            'pengeluaranPerKategori' => $pengeluaranPerKategori,
            'perCabang' => $cabangId === null ? $this->agregatPerCabang($dari, $sampai, $barisKanal) : [],
            'rekapHarian' => $this->agregatHarian($dari, $sampai, $cabangId),
            'rekapKurir' => $this->agregatKinerjaKurir($dari, $sampai, $cabangId),
        ];
    }

    /**
     * @return list<array{kode: string, label: string, jumlahCatatan: int, total: int}>
     */
    private function agregatPengeluaranPerKategori(CarbonInterface $dari, CarbonInterface $sampai, ?int $cabangId): array
    {
        $daftarKategori = Pengeluaran::daftarKategori();

        return array_values(
            $this->queryPengeluaran($dari, $sampai, $cabangId)
                ->toBase()
                ->selectRaw('kategori, COUNT(*) as jumlah_catatan, COALESCE(SUM(jumlah), 0) as total')
                ->groupBy('kategori')
                ->orderByDesc('total')
                ->get()
                ->map(fn (object $baris): array => [
                    'kode' => (string) $baris->kategori,
                    'label' => $daftarKategori[(string) $baris->kategori] ?? (string) $baris->kategori,
                    'jumlahCatatan' => (int) $baris->jumlah_catatan,
                    'total' => (int) $baris->total,
                ])
                ->all(),
        );
    }

    /**
     * @param  Collection<int, array{cabang_id: int, jenis_kanal: Kanal, jumlah_transaksi: int, pendapatan: int}>  $barisKanal
     * @return list<array{id: int, nama: string, aktif: bool, jumlahTransaksi: int, jumlahGalon: int, pendapatan: int, pengeluaran: int, selisih: int, kanal: array<string, array{jumlah: int, pendapatan: int}>}>
     */
    private function agregatPerCabang(CarbonInterface $dari, CarbonInterface $sampai, Collection $barisKanal): array
    {
        $galonPerCabang = $this->queryTransaksiSah($dari, $sampai, null)
            ->toBase()
            ->selectRaw('cabang_id, COALESCE(SUM(jumlah_galon), 0) as total_galon')
            ->groupBy('cabang_id')
            ->get()
            ->mapWithKeys(fn (object $baris): array => [(int) $baris->cabang_id => (int) $baris->total_galon]);

        $pengeluaranPerCabang = $this->queryPengeluaran($dari, $sampai, null)
            ->toBase()
            ->selectRaw('cabang_id, COALESCE(SUM(jumlah), 0) as total_pengeluaran')
            ->groupBy('cabang_id')
            ->get()
            ->mapWithKeys(fn (object $baris): array => [(int) $baris->cabang_id => (int) $baris->total_pengeluaran]);

        return array_values(
            Cabang::query()
                ->orderBy('nama')
                ->get(['id', 'nama', 'is_active'])
                ->map(function (Cabang $cabang) use ($barisKanal, $galonPerCabang, $pengeluaranPerCabang): array {
                    $milikCabang = $barisKanal->where('cabang_id', $cabang->id);
                    $kanal = [];

                    foreach (Kanal::cases() as $item) {
                        $sel = $milikCabang->firstWhere('jenis_kanal', $item);
                        $kanal[$item->value] = [
                            'jumlah' => $sel['jumlah_transaksi'] ?? 0,
                            'pendapatan' => $sel['pendapatan'] ?? 0,
                        ];
                    }

                    $pendapatan = (int) $milikCabang->sum('pendapatan');
                    $pengeluaran = (int) $pengeluaranPerCabang->get($cabang->id, 0);

                    return [
                        'id' => $cabang->id,
                        'nama' => $cabang->nama,
                        'aktif' => $cabang->is_active,
                        'jumlahTransaksi' => (int) $milikCabang->sum('jumlah_transaksi'),
                        'jumlahGalon' => (int) $galonPerCabang->get($cabang->id, 0),
                        'pendapatan' => $pendapatan,
                        'pengeluaran' => $pengeluaran,
                        'selisih' => $pendapatan - $pengeluaran,
                        'kanal' => $kanal,
                    ];
                })
                ->all(),
        );
    }

    /**
     * @return list<array{tanggal: CarbonImmutable, jumlahTransaksi: int, jumlahGalon: int, jumlahGalonBaru: int, pendapatan: int, pengeluaran: int, selisih: int}>
     */
    private function agregatHarian(CarbonInterface $dari, CarbonInterface $sampai, ?int $cabangId): array
    {
        $transaksiHarian = $this->queryTransaksiSah($dari, $sampai, $cabangId)
            ->toBase()
            ->selectRaw('DATE(tanggal) as hari, COUNT(*) as jumlah_transaksi, COALESCE(SUM(jumlah_galon), 0) as total_galon, COALESCE(SUM(total_harga), 0) as pendapatan')
            ->groupByRaw('DATE(tanggal)')
            ->get()
            ->keyBy('hari');
        $galonBaruHarian = $this->penjualanProduk->galonBaruPer($this->queryTransaksiSah($dari, $sampai, $cabangId), 'DATE(tanggal)');

        $pengeluaranHarian = $this->queryPengeluaran($dari, $sampai, $cabangId)
            ->toBase()
            ->selectRaw('DATE(tanggal) as hari, COALESCE(SUM(jumlah), 0) as total_pengeluaran')
            ->groupByRaw('DATE(tanggal)')
            ->get()
            ->mapWithKeys(fn (object $baris): array => [(string) $baris->hari => (int) $baris->total_pengeluaran]);

        $daftarHari = $transaksiHarian->keys()
            ->merge($pengeluaranHarian->keys())
            ->unique()
            ->sortDesc()
            ->values();

        return array_values(
            $daftarHari->map(function (int|string $hari) use ($transaksiHarian, $pengeluaranHarian, $galonBaruHarian): array {
                $hariString = (string) $hari;
                $trx = $transaksiHarian->get($hariString);
                $pendapatan = $trx !== null ? (int) $trx->pendapatan : 0;
                $pengeluaran = (int) $pengeluaranHarian->get($hariString, 0);

                return [
                    'tanggal' => CarbonImmutable::parse($hariString),
                    'jumlahTransaksi' => $trx !== null ? (int) $trx->jumlah_transaksi : 0,
                    'jumlahGalon' => $trx !== null ? (int) $trx->total_galon : 0,
                    'jumlahGalonBaru' => (int) $galonBaruHarian->get($hariString, 0),
                    'pendapatan' => $pendapatan,
                    'pengeluaran' => $pengeluaran,
                    'selisih' => $pendapatan - $pengeluaran,
                ];
            })->all(),
        );
    }

    /**
     * Rekap kinerja kurir per periode (keputusan PO 20 Nov 2026):
     * antaran COD selesai, dibatalkan, galon terantar, dan setoran tunai COD.
     *
     * @return list<array{kurirId: int, nama: string, cabangNama: string, aktif: bool, antaranSelesai: int, antaranDibatalkan: int, galonTerantar: int, galonBaruTerantar: int, setoranTunaiCod: int}>
     */
    private function agregatKinerjaKurir(CarbonInterface $dari, CarbonInterface $sampai, ?int $cabangId): array
    {
        $agregat = Transaksi::query()
            ->antaraTanggal($dari, $sampai)
            ->where('jenis_kanal', Kanal::Cod)
            ->whereNotNull('kurir_id')
            ->whereIn('status', [StatusTransaksi::Selesai, StatusTransaksi::Dibatalkan])
            ->when($cabangId !== null, fn (Builder $query) => $query->where('cabang_id', $cabangId))
            ->toBase()
            ->selectRaw(
                'kurir_id,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as antaran_selesai,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as antaran_dibatalkan,
                COALESCE(SUM(CASE WHEN status = ? THEN jumlah_galon ELSE 0 END), 0) as galon_terantar,
                COALESCE(SUM(CASE WHEN status = ? AND metode_bayar = ? THEN total_harga ELSE 0 END), 0) as setoran_tunai_cod',
                [
                    StatusTransaksi::Selesai->value,
                    StatusTransaksi::Dibatalkan->value,
                    StatusTransaksi::Selesai->value,
                    StatusTransaksi::Selesai->value,
                    MetodePembayaran::Tunai->value,
                ],
            )
            ->groupBy('kurir_id')
            ->get()
            ->keyBy('kurir_id');

        $galonBaruPerKurir = $this->penjualanProduk->galonBaruPer(
            Transaksi::query()
                ->antaraTanggal($dari, $sampai)
                ->where('jenis_kanal', Kanal::Cod)
                ->whereNotNull('kurir_id')
                ->where('status', StatusTransaksi::Selesai)
                ->when($cabangId !== null, fn (Builder $query) => $query->where('cabang_id', $cabangId)),
            'kurir_id',
        );

        $kurirIdsDariTransaksi = $agregat->keys()
            ->map(fn (int|string $id): int => (int) $id)
            ->all();

        $kurirList = User::query()
            ->with('cabang:id,nama')
            ->where('role', Role::Kurir)
            ->when($cabangId !== null, fn (Builder $query) => $query->where('cabang_id', $cabangId))
            ->where(function (Builder $query) use ($kurirIdsDariTransaksi): void {
                $query->where('is_active', true);

                if ($kurirIdsDariTransaksi !== []) {
                    $query->orWhereIn('id', $kurirIdsDariTransaksi);
                }
            })
            ->get(['id', 'name', 'cabang_id', 'is_active']);

        return array_values(
            $kurirList
                ->map(function (User $kurir) use ($agregat, $galonBaruPerKurir): array {
                    $data = $agregat->get($kurir->id);

                    return [
                        'kurirId' => $kurir->id,
                        'nama' => $kurir->name,
                        'cabangNama' => $kurir->cabang->nama ?? '-',
                        'aktif' => $kurir->is_active,
                        'antaranSelesai' => $data !== null ? (int) $data->antaran_selesai : 0,
                        'antaranDibatalkan' => $data !== null ? (int) $data->antaran_dibatalkan : 0,
                        'galonTerantar' => $data !== null ? (int) $data->galon_terantar : 0,
                        'galonBaruTerantar' => (int) $galonBaruPerKurir->get($kurir->id, 0),
                        'setoranTunaiCod' => $data !== null ? (int) $data->setoran_tunai_cod : 0,
                    ];
                })
                ->sort(function (array $a, array $b): int {
                    return [$b['antaranSelesai'], $b['galonTerantar'], $a['nama']]
                        <=> [$a['antaranSelesai'], $a['galonTerantar'], $b['nama']];
                })
                ->all(),
        );
    }

    /**
     * @return Builder<Transaksi>
     */
    private function queryTransaksiSah(CarbonInterface $dari, CarbonInterface $sampai, ?int $cabangId): Builder
    {
        return Transaksi::query()
            ->sah()
            ->antaraTanggal($dari, $sampai)
            ->when($cabangId !== null, fn (Builder $query) => $query->where('cabang_id', $cabangId));
    }

    /**
     * @return Builder<Pengeluaran>
     */
    private function queryPengeluaran(CarbonInterface $dari, CarbonInterface $sampai, ?int $cabangId): Builder
    {
        return Pengeluaran::query()
            ->whereBetween('tanggal', [
                $dari->copy()->startOfDay()->toDateTimeString(),
                $sampai->copy()->endOfDay()->toDateTimeString(),
            ])
            ->when($cabangId !== null, fn (Builder $query) => $query->where('cabang_id', $cabangId));
    }
}
