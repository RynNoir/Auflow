<?php

namespace App\Services;

use App\Enums\Kanal;
use App\Models\Transaksi;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Menyusun data grafik aktual dari transaksi sah (selesai / tervalidasi) untuk
 * Dasbor Super Admin dan Dasbor Admin Cabang.
 */
class DashboardChartService
{
    /**
     * Warna konsisten dengan palet Aqua Professional (`resources/css/app.css`).
     *
     * @var array<string, string>
     */
    private const WARNA_KANAL = [
        'walk_in' => '#0E7490',     // Primary Cyan
        'cod' => '#1D4ED8',         // Info Blue
        'canvassing' => '#15803D',  // Success Green
    ];

    /**
     * Tren harian pendapatan dan jumlah transaksi selesai dalam rentang tanggal.
     * Semua tanggal dalam rentang diisi nilai 0 bila tidak ada transaksi agar grafik kontinu.
     *
     * @return array{
     *     labels: list<string>,
     *     pendapatan: list<int>,
     *     jumlahTransaksi: list<int>,
     *     adaData: bool
     * }
     */
    public function trenHarian(CarbonInterface $dari, CarbonInterface $sampai, ?int $cabangId = null): array
    {
        $awal = CarbonImmutable::instance($dari)->startOfDay();
        $akhir = CarbonImmutable::instance($sampai)->startOfDay();

        $baris = Transaksi::query()
            ->sah()
            ->antaraTanggal($awal, $akhir)
            ->when($cabangId !== null, fn (Builder $query) => $query->where('cabang_id', $cabangId))
            ->toBase()
            ->selectRaw('DATE(tanggal) as hari, COUNT(*) as jumlah_transaksi, COALESCE(SUM(total_harga), 0) as pendapatan')
            ->groupByRaw('DATE(tanggal)')
            ->orderByRaw('DATE(tanggal)')
            ->get()
            ->keyBy(fn (object $row): string => (string) $row->hari);

        $labels = [];
        $pendapatan = [];
        $jumlahTransaksi = [];
        $adaData = false;
        $satuHari = $awal->equalTo($akhir);

        $cursor = $awal;
        while ($cursor->lessThanOrEqualTo($akhir)) {
            $kunci = $cursor->toDateString();
            /** @var object{jumlah_transaksi: int|string, pendapatan: int|string}|null $sel */
            $sel = $baris->get($kunci);

            $nominal = $sel !== null ? (int) $sel->pendapatan : 0;
            $jumlah = $sel !== null ? (int) $sel->jumlah_transaksi : 0;

            if ($jumlah > 0 || $nominal > 0) {
                $adaData = true;
            }

            $labels[] = $satuHari
                ? $cursor->translatedFormat('j M Y')
                : $cursor->translatedFormat('j M');
            $pendapatan[] = $nominal;
            $jumlahTransaksi[] = $jumlah;

            $cursor = $cursor->addDay();
        }

        return [
            'labels' => $labels,
            'pendapatan' => $pendapatan,
            'jumlahTransaksi' => $jumlahTransaksi,
            'adaData' => $adaData,
        ];
    }

    /**
     * Distribusi jumlah transaksi selesai berdasarkan kanal (tanpa query database tambahan).
     *
     * @param  list<array{kanal: Kanal, jumlah: int, isiUlang: int, galonBaru: int, pendapatan: int, persen: int}>  $perKanal
     * @return array{
     *     labels: list<string>,
     *     jumlah: list<int>,
     *     pendapatan: list<int>,
     *     persen: list<int>,
     *     warna: list<string>,
     *     totalTransaksi: int,
     *     items: list<array{label: string, jumlah: int, pendapatan: int, persen: int, warna: string}>,
     *     adaData: bool
     * }
     */
    public function distribusiKanal(array $perKanal): array
    {
        $total = 0;
        foreach ($perKanal as $item) {
            $total += $item['jumlah'];
        }

        $labels = [];
        $jumlah = [];
        $pendapatan = [];
        $persen = [];
        $warna = [];
        $items = [];

        foreach ($perKanal as $item) {
            $label = $item['kanal']->label();
            $nilaiJumlah = $item['jumlah'];
            $nilaiPendapatan = $item['pendapatan'];
            $nilaiPersen = $total > 0 ? (int) round($nilaiJumlah / $total * 100) : 0;
            $hex = self::WARNA_KANAL[$item['kanal']->value];

            $labels[] = $label;
            $jumlah[] = $nilaiJumlah;
            $pendapatan[] = $nilaiPendapatan;
            $persen[] = $nilaiPersen;
            $warna[] = $hex;
            $items[] = [
                'label' => $label,
                'jumlah' => $nilaiJumlah,
                'pendapatan' => $nilaiPendapatan,
                'persen' => $nilaiPersen,
                'warna' => $hex,
            ];
        }

        return [
            'labels' => $labels,
            'jumlah' => $jumlah,
            'pendapatan' => $pendapatan,
            'persen' => $persen,
            'warna' => $warna,
            'totalTransaksi' => $total,
            'items' => $items,
            'adaData' => $total > 0,
        ];
    }

    /**
     * Perbandingan pendapatan antar cabang dari transaksi selesai (tanpa query database tambahan).
     *
     * @param  list<array{id: int, nama: string, aktif: bool, kanal: array<string, array{jumlah: int, pendapatan: int}>, jumlah: int, pendapatan: int}>  $perCabang
     * @return array{
     *     labels: list<string>,
     *     pendapatan: list<int>,
     *     jumlah: list<int>,
     *     adaData: bool
     * }
     */
    public function perbandinganCabang(array $perCabang): array
    {
        $labels = [];
        $pendapatan = [];
        $jumlah = [];
        $adaData = false;

        foreach ($perCabang as $cabang) {
            $labels[] = $cabang['nama'];
            $pendapatan[] = $cabang['pendapatan'];
            $jumlah[] = $cabang['jumlah'];

            if ($cabang['pendapatan'] > 0 || $cabang['jumlah'] > 0) {
                $adaData = true;
            }
        }

        return [
            'labels' => $labels,
            'pendapatan' => $pendapatan,
            'jumlah' => $jumlah,
            'adaData' => $adaData,
        ];
    }
}
