<?php

namespace Tests\Feature\Api;

use App\Enums\JenisItem;
use App\Enums\Kanal;
use App\Enums\MetodePembayaran;
use App\Enums\StatusTransaksi;
use App\Models\Cabang;
use App\Models\Pelanggan;
use App\Models\RiwayatStatus;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TransaksiApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-01 10:00:00'));
        config([
            'auflow.harga.walk_in' => 6000,
            'auflow.harga.cod' => 7000,
        ]);
    }

    // ─── 1. Walk-in & Galon Baru (Kasir) ──────────────────────────────────────

    public function test_kasir_berhasil_menyimpan_walkin_isi_ulang_dan_galon_baru(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $token = $kasir->createToken('flutter-kasir')->plainTextToken;

        $resIsiUlang = $this->withToken($token)->postJson('/api/v1/transaksi/walk-in', [
            'jenis_item' => JenisItem::IsiUlang->value,
            'jumlah_galon' => 4,
            'metode_bayar' => MetodePembayaran::Tunai->value,
        ]);

        $resIsiUlang->assertCreated()
            ->assertJsonPath('data.cabang_id', $cabang->id)
            ->assertJsonPath('data.jenis_kanal', Kanal::WalkIn->value)
            ->assertJsonPath('data.jenis_item', JenisItem::IsiUlang->value)
            ->assertJsonPath('data.jumlah_galon', 4)
            ->assertJsonPath('data.total_harga', 24000)
            ->assertJsonPath('data.metode_bayar', MetodePembayaran::Tunai->value)
            ->assertJsonPath('data.status', StatusTransaksi::Selesai->value)
            ->assertJsonPath('data.dicatat_oleh', $kasir->id)
            ->assertJsonPath('data.pelanggan_id', null);

        $resGalonBaru = $this->withToken($token)->postJson('/api/v1/transaksi/walk-in', [
            'items' => [['produk' => 'galon_tanpa_keran_air', 'jumlah' => 2]],
            'metode_bayar' => MetodePembayaran::Qr->value,
        ]);

        $resGalonBaru->assertCreated()
            ->assertJsonPath('data.jenis_item', JenisItem::GalonBaru->value)
            ->assertJsonPath('data.total_harga', 300000)
            ->assertJsonPath('data.metode_bayar', MetodePembayaran::Qr->value);
    }

    public function test_walkin_mengabaikan_cabang_id_dan_total_harga_palsu_dari_klien(): void
    {
        $cabangAsli = Cabang::factory()->create(['is_active' => true]);
        $cabangLain = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabangAsli)->create();
        $token = $kasir->createToken('flutter-kasir')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/transaksi/walk-in', [
            'cabang_id' => $cabangLain->id,
            'total_harga' => 100,
            'status' => StatusTransaksi::Dibatalkan->value,
            'dicatat_oleh' => 9999,
            'jenis_item' => JenisItem::IsiUlang->value,
            'jumlah_galon' => 3,
            'metode_bayar' => MetodePembayaran::Tunai->value,
        ]);

        $response->assertCreated();

        $transaksi = Transaksi::firstOrFail();
        $this->assertSame($cabangAsli->id, $transaksi->cabang_id);
        $this->assertSame(18000, $transaksi->total_harga);
        $this->assertSame(StatusTransaksi::Selesai, $transaksi->status);
        $this->assertSame($kasir->id, $transaksi->dicatat_oleh);
    }

    public function test_keranjang_campuran_disimpan_dengan_rincian_dan_harga_sesuai_kanal(): void
    {
        $kasir = User::factory()->kasir()->create();
        $token = $kasir->createToken('flutter-kasir')->plainTextToken;
        $items = [['produk' => 'isi_ulang', 'jumlah' => 2], ['produk' => 'galon_keran_air', 'jumlah' => 1]];

        $this->withToken($token)->postJson('/api/v1/transaksi/walk-in', ['items' => $items, 'metode_bayar' => 'tunai'])
            ->assertCreated()
            ->assertJsonPath('data.jenis_item', 'campuran')
            ->assertJsonPath('data.jumlah_galon', 3)
            ->assertJsonPath('data.total_harga', 167000)
            ->assertJsonPath('data.items.1', ['produk' => 'galon_keran_air', 'nama' => 'Galon baru dengan keran + air', 'jumlah' => 1, 'harga_satuan' => 155000, 'subtotal' => 155000]);

        $this->withToken($token)->postJson('/api/v1/transaksi/cod', [
            'nama_pemesan' => 'Bu Siti', 'no_hp_pemesan' => '081234567890', 'alamat_antar' => 'Jl. Merpati 12',
            'items' => $items, 'metode_bayar' => 'tunai',
        ])
            ->assertCreated()
            ->assertJsonPath('data.total_harga', 169000)
            ->assertJsonPath('data.status', 'diproses');
    }

    /**
     * @return array<string, array{0: mixed, 1: string}>
     */
    public static function itemsTidakSah(): array
    {
        return [
            'kosong' => [[], 'items'],
            'bukan daftar' => ['isi_ulang', 'items'],
            'produk tidak ada' => [[['produk' => 'kopi', 'jumlah' => 1]], 'items'],
            'jumlah nol' => [[['produk' => 'isi_ulang', 'jumlah' => 0]], 'items.0.jumlah'],
            'tanpa jumlah' => [[['produk' => 'isi_ulang']], 'items.0.jumlah'],
            'produk ganda' => [[['produk' => 'isi_ulang', 'jumlah' => 1], ['produk' => 'isi_ulang', 'jumlah' => 1]], 'items.0.produk'],
            'total di atas 500' => [[['produk' => 'isi_ulang', 'jumlah' => 500], ['produk' => 'galon_keran', 'jumlah' => 1]], 'items'],
        ];
    }

    #[DataProvider('itemsTidakSah')]
    public function test_items_tidak_sah_ditolak(mixed $items, string $kolom): void
    {
        $token = User::factory()->kasir()->create()->createToken('flutter-kasir')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/transaksi/walk-in', ['items' => $items, 'metode_bayar' => 'tunai'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$kolom]);

        $this->assertDatabaseCount('transaksi', 0);
        $this->assertDatabaseCount('detail_transaksi', 0);
    }

    public function test_katalog_api_berisi_harga_walk_in_dan_cod(): void
    {
        $this->getJson('/api/v1/katalog')->assertUnauthorized();

        $token = User::factory()->kasir()->create()->createToken('flutter-kasir')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/katalog')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0', ['produk' => 'isi_ulang', 'nama' => 'Air isi ulang', 'jenis_item' => 'isi_ulang', 'harga_walk_in' => 6000, 'harga_cod' => 7000])
            ->assertJsonPath('data.4.harga_walk_in', 155000)
            ->assertJsonPath('data.4.harga_cod', 155000);
    }

    public function test_format_lama_galon_baru_ditolak_karena_jenisnya_tidak_jelas(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $token = $kasir->createToken('flutter-kasir')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/transaksi/walk-in', [
            'jenis_item' => JenisItem::GalonBaru->value,
            'jumlah_galon' => 1,
            'metode_bayar' => MetodePembayaran::Tunai->value,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['jenis_item']);

        $this->assertSame(0, Transaksi::count());
    }

    public function test_kurir_ditolak_menyimpan_walkin_dan_cabang_nonaktif_ditolak(): void
    {
        $cabangAktif = Cabang::factory()->create(['is_active' => true]);
        $cabangNonaktif = Cabang::factory()->create(['is_active' => false]);

        $kurir = User::factory()->kurir()->for($cabangAktif)->create();
        $kasirCabangMati = User::factory()->kasir()->for($cabangNonaktif)->create();

        $this->withToken($kurir->createToken('app')->plainTextToken)
            ->postJson('/api/v1/transaksi/walk-in', [
                'jenis_item' => JenisItem::IsiUlang->value,
                'jumlah_galon' => 2,
                'metode_bayar' => MetodePembayaran::Tunai->value,
            ])->assertForbidden();

        $this->app['auth']->forgetGuards();

        $this->withToken($kasirCabangMati->createToken('app')->plainTextToken)
            ->postJson('/api/v1/transaksi/walk-in', [
                'jenis_item' => JenisItem::IsiUlang->value,
                'jumlah_galon' => 2,
                'metode_bayar' => MetodePembayaran::Tunai->value,
            ])->assertForbidden();

        $this->assertSame(0, Transaksi::count());
    }

    public function test_validasi_input_walkin_menolak_payload_tidak_sah(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $token = $kasir->createToken('flutter-kasir')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/transaksi/walk-in', [
            'jenis_item' => 'item_palsu',
            'jumlah_galon' => 501,
            'metode_bayar' => 'crypto',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['jenis_item', 'jumlah_galon', 'metode_bayar']);

        $this->withToken($token)->postJson('/api/v1/transaksi/walk-in', [
            'jenis_item' => JenisItem::IsiUlang->value,
            'jumlah_galon' => 0,
            'metode_bayar' => MetodePembayaran::Tunai->value,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['jumlah_galon']);
    }

    // ─── 2. COD Manual (Kasir) ────────────────────────────────────────────────

    public function test_kasir_berhasil_menyimpan_pesanan_cod_manual_dan_mencatat_riwayat_status(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $token = $kasir->createToken('flutter-kasir')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/transaksi/cod', [
            'nama_pemesan' => '  Budi Santoso  ',
            'no_hp_pemesan' => '081234567890',
            'alamat_antar' => 'Jl. Dadok Tunggul Hitam No. 10',
            'jumlah_galon' => 3,
            'metode_bayar' => MetodePembayaran::Tunai->value,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.cabang_id', $cabang->id)
            ->assertJsonPath('data.jenis_kanal', Kanal::Cod->value)
            ->assertJsonPath('data.jenis_item', JenisItem::IsiUlang->value)
            ->assertJsonPath('data.jumlah_galon', 3)
            ->assertJsonPath('data.total_harga', 21000)
            ->assertJsonPath('data.status', StatusTransaksi::Diproses->value)
            ->assertJsonPath('data.nama_pemesan', 'Budi Santoso')
            ->assertJsonPath('data.dicatat_oleh', $kasir->id)
            ->assertJsonPath('data.pelanggan_id', Pelanggan::where('no_hp', '6281234567890')->sole()->id)
            ->assertJsonPath('data.kurir_id', null);

        $pesanan = Transaksi::firstOrFail();
        $this->assertDatabaseHas('riwayat_status', [
            'transaksi_id' => $pesanan->id,
            'status_lama' => null,
            'status_baru' => StatusTransaksi::Diproses->value,
            'diubah_oleh_staff' => $kasir->id,
        ]);
    }

    public function test_cod_manual_mengabaikan_cabang_id_dan_total_harga_palsu(): void
    {
        $cabangAsli = Cabang::factory()->create(['is_active' => true]);
        $cabangLain = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabangAsli)->create();
        $token = $kasir->createToken('flutter-kasir')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/transaksi/cod', [
            'cabang_id' => $cabangLain->id,
            'total_harga' => 500,
            'pelanggan_id' => 99,
            'nama_pemesan' => 'Siti Aminah',
            'no_hp_pemesan' => '081298765432',
            'alamat_antar' => 'Jl. Siteba Raya No. 8',
            'jumlah_galon' => 5,
            'metode_bayar' => MetodePembayaran::Qr->value,
        ])->assertCreated();

        $pesanan = Transaksi::firstOrFail();
        $this->assertSame($cabangAsli->id, $pesanan->cabang_id);
        $this->assertSame(35000, $pesanan->total_harga);
        $this->assertSame(Pelanggan::where('no_hp', '6281298765432')->sole()->id, $pesanan->pelanggan_id);
        $this->assertSame(StatusTransaksi::Diproses, $pesanan->status);
    }

    public function test_kurir_ditolak_menyimpan_cod_manual_dan_cabang_nonaktif_ditolak(): void
    {
        $cabangAktif = Cabang::factory()->create(['is_active' => true]);
        $cabangNonaktif = Cabang::factory()->create(['is_active' => false]);

        $kurir = User::factory()->kurir()->for($cabangAktif)->create();
        $kasirCabangMati = User::factory()->kasir()->for($cabangNonaktif)->create();

        $payload = [
            'nama_pemesan' => 'Andi',
            'no_hp_pemesan' => '081234567890',
            'alamat_antar' => 'Jl. Mawar No. 5',
            'jumlah_galon' => 2,
            'metode_bayar' => MetodePembayaran::Tunai->value,
        ];

        $this->withToken($kurir->createToken('app')->plainTextToken)
            ->postJson('/api/v1/transaksi/cod', $payload)
            ->assertForbidden();

        $this->app['auth']->forgetGuards();

        $this->withToken($kasirCabangMati->createToken('app')->plainTextToken)
            ->postJson('/api/v1/transaksi/cod', $payload)
            ->assertForbidden();
    }

    public function test_validasi_input_cod_manual_menolak_payload_tidak_sah(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kasir = User::factory()->kasir()->for($cabang)->create();
        $token = $kasir->createToken('flutter-kasir')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/transaksi/cod', [
            'nama_pemesan' => 'A',
            'no_hp_pemesan' => 'abc',
            'alamat_antar' => 'Jl',
            'jumlah_galon' => 501,
            'metode_bayar' => 'transfer',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nama_pemesan',
                'no_hp_pemesan',
                'alamat_antar',
                'jumlah_galon',
                'metode_bayar',
            ]);
    }

    // ─── 3. Canvassing (Kurir) ────────────────────────────────────────────────

    public function test_kurir_berhasil_menyimpan_canvassing_tunai_dan_qr_serta_riwayat_status_awal(): void
    {
        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kurir = User::factory()->kurir()->for($cabang)->create();
        $token = $kurir->createToken('flutter-kurir')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/transaksi/canvassing', [
            'jumlah_galon' => 6,
            'metode_bayar' => MetodePembayaran::Qr->value,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.cabang_id', $cabang->id)
            ->assertJsonPath('data.jenis_kanal', Kanal::Canvassing->value)
            ->assertJsonPath('data.jenis_item', JenisItem::IsiUlang->value)
            ->assertJsonPath('data.jumlah_galon', 6)
            ->assertJsonPath('data.total_harga', 42000)
            ->assertJsonPath('data.metode_bayar', MetodePembayaran::Qr->value)
            ->assertJsonPath('data.status', StatusTransaksi::MenungguVerifikasi->value)
            ->assertJsonPath('data.kurir_id', $kurir->id)
            ->assertJsonPath('data.dicatat_oleh', $kurir->id)
            ->assertJsonPath('data.pelanggan_id', null)
            ->assertJsonPath('data.nama_pemesan', null)
            ->assertJsonPath('data.no_hp_pemesan', null)
            ->assertJsonPath('data.alamat_antar', null)
            ->assertJsonPath('data.diverifikasi_oleh', null);

        $catatan = Transaksi::firstOrFail();
        $riwayat = RiwayatStatus::where('transaksi_id', $catatan->id)->firstOrFail();
        $this->assertNull($riwayat->status_lama);
        $this->assertSame(StatusTransaksi::MenungguVerifikasi, $riwayat->status_baru);
        $this->assertSame($kurir->id, $riwayat->diubah_oleh_staff);
    }

    public function test_canvassing_mengabaikan_data_pelanggan_cabang_id_dan_total_harga_palsu(): void
    {
        $cabangAsli = Cabang::factory()->create(['is_active' => true]);
        $cabangLain = Cabang::factory()->create(['is_active' => true]);
        $kurir = User::factory()->kurir()->for($cabangAsli)->create();
        $token = $kurir->createToken('flutter-kurir')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/transaksi/canvassing', [
            'cabang_id' => $cabangLain->id,
            'total_harga' => 1,
            'status' => StatusTransaksi::Tervalidasi->value,
            'pelanggan_id' => 12,
            'nama_pemesan' => 'Pelanggan Fiktif',
            'no_hp_pemesan' => '081234567890',
            'alamat_antar' => 'Alamat Fiktif',
            'jumlah_galon' => 4,
            'metode_bayar' => MetodePembayaran::Tunai->value,
        ])->assertCreated();

        $catatan = Transaksi::firstOrFail();
        $this->assertSame($cabangAsli->id, $catatan->cabang_id);
        $this->assertSame(28000, $catatan->total_harga);
        $this->assertSame(StatusTransaksi::MenungguVerifikasi, $catatan->status);
        $this->assertNull($catatan->pelanggan_id);
        $this->assertNull($catatan->nama_pemesan);
        $this->assertNull($catatan->no_hp_pemesan);
        $this->assertNull($catatan->alamat_antar);
    }

    public function test_kasir_ditolak_menyimpan_canvassing_dan_cabang_nonaktif_ditolak(): void
    {
        $cabangAktif = Cabang::factory()->create(['is_active' => true]);
        $cabangNonaktif = Cabang::factory()->create(['is_active' => false]);

        $kasir = User::factory()->kasir()->for($cabangAktif)->create();
        $kurirCabangMati = User::factory()->kurir()->for($cabangNonaktif)->create();

        $this->withToken($kasir->createToken('app')->plainTextToken)
            ->postJson('/api/v1/transaksi/canvassing', [
                'jumlah_galon' => 2,
                'metode_bayar' => MetodePembayaran::Tunai->value,
            ])->assertForbidden();

        $this->app['auth']->forgetGuards();

        $this->withToken($kurirCabangMati->createToken('app')->plainTextToken)
            ->postJson('/api/v1/transaksi/canvassing', [
                'jumlah_galon' => 2,
                'metode_bayar' => MetodePembayaran::Tunai->value,
            ])->assertForbidden();
    }

    public function test_validasi_input_canvassing_dan_autentikasi_wajib(): void
    {
        $this->postJson('/api/v1/transaksi/walk-in', [])->assertUnauthorized();
        $this->postJson('/api/v1/transaksi/cod', [])->assertUnauthorized();
        $this->postJson('/api/v1/transaksi/canvassing', [])->assertUnauthorized();

        $cabang = Cabang::factory()->create(['is_active' => true]);
        $kurir = User::factory()->kurir()->for($cabang)->create();
        $token = $kurir->createToken('flutter-kurir')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/transaksi/canvassing', [
            'jumlah_galon' => 501,
            'metode_bayar' => 'hutang',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['jumlah_galon', 'metode_bayar']);
    }

    public function test_walkin_dari_api_tampil_di_dashboard_dan_daftar_transaksi_cabang(): void
    {
        $cabangA = Cabang::factory()->create(['nama' => 'Cabang Pilot A', 'is_active' => true]);
        $cabangB = Cabang::factory()->create(['nama' => 'Cabang Pilot B', 'is_active' => true]);
        $kasirA = User::factory()->kasir()->for($cabangA)->create(['name' => 'Kasir Android A']);
        $adminA = User::factory()->adminCabang()->for($cabangA)->create();
        $adminB = User::factory()->adminCabang()->for($cabangB)->create();

        $token = $kasirA->createToken('flutter-kasir')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/transaksi/walk-in', [
            'items' => [
                ['produk' => 'isi_ulang', 'jumlah' => 2],
                ['produk' => 'galon_tanpa_keran', 'jumlah' => 1],
            ],
            'metode_bayar' => MetodePembayaran::Tunai->value,
        ])->assertCreated()
            ->assertJsonPath('data.total_harga', 157000);

        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');

        $this->actingAs($adminA, 'web')
            ->get(route('dashboard.cabang', $cabangA))
            ->assertOk()
            ->assertSee('Rp157.000');

        $this->actingAs($kasirA, 'web')
            ->get(route('cabang.transaksi'))
            ->assertOk()
            ->assertSee('Rp157.000')
            ->assertSee('Kasir Android A');

        // Isolasi cabang: Admin Cabang B tidak melihat pendapatan Cabang A
        $this->actingAs($adminB, 'web')
            ->get(route('dashboard.cabang', $cabangB))
            ->assertOk()
            ->assertDontSee('Rp157.000');
    }

    public function test_cod_manual_dari_api_tampil_di_daftar_pesanan_web_dan_terisolasi_per_cabang(): void
    {
        $cabangA = Cabang::factory()->create(['nama' => 'Cabang Pilot A', 'is_active' => true]);
        $cabangB = Cabang::factory()->create(['nama' => 'Cabang Pilot B', 'is_active' => true]);
        $kasirA = User::factory()->kasir()->for($cabangA)->create();
        $adminB = User::factory()->adminCabang()->for($cabangB)->create();

        $token = $kasirA->createToken('flutter-kasir')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/transaksi/cod', [
            'nama_pemesan' => 'Ibu Rahma',
            'no_hp_pemesan' => '081234567890',
            'alamat_antar' => 'Jl. Adinegoro No. 25',
            'items' => [
                ['produk' => 'isi_ulang', 'jumlah' => 2],
                ['produk' => 'galon_tanpa_keran', 'jumlah' => 1],
            ],
            'metode_bayar' => MetodePembayaran::Qr->value,
        ])->assertCreated()
            ->assertJsonPath('data.status', StatusTransaksi::Diproses->value)
            ->assertJsonPath('data.total_harga', 159000);

        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');

        $this->actingAs($kasirA, 'web')
            ->get(route('cabang.pesanan'))
            ->assertOk()
            ->assertSee('Ibu Rahma')
            ->assertSee('Jl. Adinegoro No. 25')
            ->assertSee('Rp159.000')
            ->assertSee('Diproses');

        // Isolasi cabang: Admin Cabang B tidak melihat pesanan COD Cabang A
        $this->actingAs($adminB, 'web')
            ->get(route('cabang.pesanan'))
            ->assertOk()
            ->assertDontSee('Ibu Rahma')
            ->assertDontSee('Jl. Adinegoro No. 25');
    }
}
