<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.database' => 'sinar_mart',
            'database.connections.mysql.host' => '127.0.0.1',
            'database.connections.mysql.username' => 'root',
            'database.connections.mysql.password' => '',
        ]);
    }

    public function test_halaman_utama_dapat_dirender(): void
    {
        $kasus = [
            'pemilik' => ['/dashboard', '/barang', '/barang/create', '/stok', '/pemasok', '/purchase-order', '/purchase-order/create', '/penerimaan', '/penerimaan/create', '/shift', '/shift/buka', '/laporan', '/jejak', '/retur', '/retur/create', '/transaksi'],
            'rina' => ['/dashboard', '/shift', '/shift/buka', '/pos', '/transaksi', '/retur', '/retur/create'],
            'admin_gudang' => ['/dashboard', '/barang', '/barang/create', '/stok', '/pemasok', '/purchase-order', '/purchase-order/create', '/penerimaan', '/penerimaan/create'],
            'pemasok' => ['/dashboard', '/portal-pemasok/purchase-order', '/portal-pemasok/penerimaan', '/portal-pemasok/penerimaan/create', '/portal-pemasok/retur'],
        ];

        foreach ($kasus as $username => $daftar) {
            $pengguna = Pengguna::where('username', $username)->firstOrFail();

            foreach ($daftar as $url) {
                $respons = $this->actingAs($pengguna)->get($url);
                $this->assertTrue(
                    in_array($respons->status(), [200, 302], true),
                    "{$username} GET {$url} -> {$respons->status()}"
                );
            }
        }
    }

    public function test_login_menggunakan_akun_uji(): void
    {
        foreach (['pemilik' => 'pemilik', 'rina' => 'kasir', 'admin_gudang' => 'admin_gudang', 'pemasok' => 'pemasok'] as $username => $peran) {
            $pengguna = Pengguna::where('username', $username)->firstOrFail();

            $this->post('/login', [
                'username' => $username,
                'password' => 'uji12345',
            ])->assertRedirect('/dashboard');

            $this->assertAuthenticatedAs($pengguna);
            $this->post('/logout');
        }
    }

    public function test_penolakan_akses_sesuai_peran(): void
    {
        $kasir = Pengguna::where('username', 'rina')->firstOrFail();
        $this->actingAs($kasir)->get('/laporan')->assertStatus(403)->assertSee('Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini');

        $gudang = Pengguna::where('username', 'admin_gudang')->firstOrFail();
        $this->actingAs($gudang)->get('/pos')->assertStatus(403)->assertSee('Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini');

        $pemasok = Pengguna::where('username', 'pemasok')->firstOrFail();
        $this->actingAs($pemasok)->get('/barang')->assertStatus(403)->assertSee('Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini');
        $this->actingAs($pemasok)->get('/portal-pemasok/penerimaan')->assertOk();
    }
}
