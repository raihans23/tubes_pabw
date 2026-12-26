<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Uji REST API modul Admin:
 *   - Products, Categories, Suppliers (master data)
 *   - Incoming / Outgoing / Distributions (persediaan)
 *   - Purchases + inspect (pemesanan & pemeriksaan)
 *   - Stocks + movements + adjust
 */
class AdminApiTest extends TestCase
{
    private const ADMIN_ID = 1;
    private const MANAGER_ID = 2;
    private const KASIR_ID = 3;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSchema();
        $this->seedData();
    }

    private function createSchema(): void
    {
        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id_user');
            $table->string('nama', 100);
            $table->string('email', 150)->unique();
            $table->string('password', 255);
            $table->string('role', 20);
        });

        Schema::create('kategori', function (Blueprint $table) {
            $table->increments('id_kategori');
            $table->string('nama_kategori', 100);
            $table->text('deskripsi')->nullable();
            $table->string('status', 20)->default('AKTIF');
            $table->string('foto', 255)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('supplier', function (Blueprint $table) {
            $table->increments('id_supplier');
            $table->string('nama_supplier', 100);
            $table->text('alamat')->nullable();
            $table->string('no_telp', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('status', 20)->default('AKTIF');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('barang', function (Blueprint $table) {
            $table->increments('id_barang');
            $table->string('nama_barang', 100);
            $table->string('sku', 50)->unique();
            $table->integer('id_kategori');
            $table->integer('id_supplier');
            $table->decimal('harga_modal', 12, 2)->default(0);
            $table->decimal('harga_jual', 12, 2);
            $table->string('foto', 255)->nullable();
            $table->string('status', 20)->default('AKTIF');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('stok_barang', function (Blueprint $table) {
            $table->increments('id_stok');
            $table->integer('id_barang');
            $table->string('lokasi_stok', 20);
            $table->integer('jumlah_stok')->default(0);
        });

        Schema::create('riwayat_stok', function (Blueprint $table) {
            $table->increments('id_riwayat');
            $table->integer('id_barang');
            $table->integer('id_user');
            $table->string('jenis', 30);
            $table->string('lokasi', 20);
            $table->integer('jumlah');
            $table->integer('stok_sebelum');
            $table->integer('stok_sesudah');
            $table->string('referensi_tabel', 50)->nullable();
            $table->integer('referensi_id')->nullable();
            $table->text('keterangan')->nullable();
            $table->dateTime('tanggal')->nullable();
        });

        Schema::create('barang_masuk', function (Blueprint $table) {
            $table->increments('id_masuk');
            $table->string('kode_masuk', 50)->unique();
            $table->dateTime('tanggal_masuk')->nullable();
            $table->integer('id_supplier');
            $table->integer('id_user');
            $table->text('catatan')->nullable();
            $table->integer('id_pemeriksaan')->nullable();
        });

        Schema::create('detail_barang_masuk', function (Blueprint $table) {
            $table->increments('id_detail_masuk');
            $table->integer('id_masuk');
            $table->integer('id_barang');
            $table->integer('jumlah');
            $table->decimal('harga_beli', 12, 2);
            $table->integer('id_detail_pemesanan')->nullable();
        });

        Schema::create('barang_keluar', function (Blueprint $table) {
            $table->increments('id_keluar');
            $table->string('kode_keluar', 50)->unique();
            $table->dateTime('tanggal_keluar')->nullable();
            $table->integer('id_user');
            $table->string('lokasi_stok', 20);
            $table->text('alasan')->nullable();
        });

        Schema::create('detail_barang_keluar', function (Blueprint $table) {
            $table->increments('id_detail_keluar');
            $table->integer('id_keluar');
            $table->integer('id_barang');
            $table->integer('jumlah');
        });

        Schema::create('distribusi_stok', function (Blueprint $table) {
            $table->increments('id_distribusi');
            $table->string('kode_distribusi', 50)->unique();
            $table->dateTime('tanggal_distribusi')->nullable();
            $table->integer('id_user');
            $table->text('catatan')->nullable();
        });

        Schema::create('detail_distribusi', function (Blueprint $table) {
            $table->increments('id_detail_distribusi');
            $table->integer('id_distribusi');
            $table->integer('id_barang');
            $table->integer('jumlah');
        });

        Schema::create('pemesanan', function (Blueprint $table) {
            $table->increments('id_pemesanan');
            $table->string('kode_pemesanan', 50)->unique();
            $table->dateTime('tanggal_pesan')->nullable();
            $table->integer('id_supplier');
            $table->integer('id_user');
            $table->string('status', 20)->default('DRAFT');
            $table->text('catatan')->nullable();
        });

        Schema::create('detail_pemesanan', function (Blueprint $table) {
            $table->increments('id_detail_pemesanan');
            $table->integer('id_pemesanan');
            $table->integer('id_barang');
            $table->integer('jumlah_pesan');
            $table->decimal('harga_pesan', 12, 2);
            $table->integer('jumlah_diperiksa')->default(0);
            $table->integer('jumlah_layak')->default(0);
            $table->integer('jumlah_tidak_layak')->default(0);
            $table->text('catatan_pemeriksaan')->nullable();
        });

        Schema::create('pemeriksaan_barang', function (Blueprint $table) {
            $table->increments('id_pemeriksaan');
            $table->integer('id_pemesanan');
            $table->integer('id_user');
            $table->dateTime('tanggal_pemeriksaan')->nullable();
            $table->text('catatan')->nullable();
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->increments('id_notifikasi');
            $table->integer('id_user')->nullable();
            $table->string('judul', 150);
            $table->text('pesan');
            $table->string('kategori', 50)->nullable();
            $table->dateTime('tanggal')->nullable();
            $table->string('status', 30)->default('BELUM_DIBACA');
        });

        // Tabel transaksi dipakai untuk menguji FK: barang yang sudah dipakai
        // transaksi tidak boleh dihapus permanen.
        Schema::create('transaksi', function (Blueprint $table) {
            $table->increments('id_transaksi');
            $table->string('kode_transaksi', 50)->unique();
            $table->integer('id_user');
            $table->dateTime('tanggal')->nullable();
            $table->decimal('total', 12, 2)->default(0);
            $table->string('status', 20)->default('SELESAI');
        });

        Schema::create('detail_transaksi', function (Blueprint $table) {
            $table->increments('id_detail');
            $table->integer('id_transaksi');
            $table->integer('id_barang');
            $table->integer('qty');
            $table->decimal('harga', 12, 2);
            $table->decimal('harga_modal', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2);

            $table->foreign('id_barang')->references('id_barang')->on('barang');
        });
    }

    private function seedData(): void
    {
        DB::table('users')->insert([
            ['id_user' => self::ADMIN_ID, 'nama' => 'Administrator', 'email' => 'admin@transistock.com', 'password' => 'x', 'role' => 'admin'],
            ['id_user' => self::MANAGER_ID, 'nama' => 'Manager', 'email' => 'manager@transistock.com', 'password' => 'x', 'role' => 'manager'],
            ['id_user' => self::KASIR_ID, 'nama' => 'Kasir', 'email' => 'kasir@transistock.com', 'password' => 'x', 'role' => 'kasir'],
        ]);

        DB::table('kategori')->insert([
            ['id_kategori' => 1, 'nama_kategori' => 'Snack', 'deskripsi' => '-', 'status' => 'AKTIF'],
        ]);

        DB::table('supplier')->insert([
            ['id_supplier' => 1, 'nama_supplier' => 'PT Contoh', 'alamat' => '-', 'no_telp' => '-', 'email' => 'a@b.c', 'status' => 'AKTIF'],
        ]);

        DB::table('barang')->insert([
            ['id_barang' => 1, 'nama_barang' => 'Silverqueen', 'sku' => 'SQ001', 'id_kategori' => 1, 'id_supplier' => 1, 'harga_modal' => 21300, 'harga_jual' => 24000, 'status' => 'AKTIF'],
            ['id_barang' => 2, 'nama_barang' => 'Pocari Sweet', 'sku' => 'PS001', 'id_kategori' => 1, 'id_supplier' => 1, 'harga_modal' => 6000, 'harga_jual' => 7500, 'status' => 'AKTIF'],
        ]);

        DB::table('stok_barang')->insert([
            ['id_stok' => 1, 'id_barang' => 1, 'lokasi_stok' => 'GUDANG', 'jumlah_stok' => 10],
            ['id_stok' => 2, 'id_barang' => 2, 'lokasi_stok' => 'GUDANG', 'jumlah_stok' => 20],
            ['id_stok' => 3, 'id_barang' => 1, 'lokasi_stok' => 'KASIR', 'jumlah_stok' => 5],
            ['id_stok' => 4, 'id_barang' => 2, 'lokasi_stok' => 'KASIR', 'jumlah_stok' => 8],
        ]);
    }

    private function admin(): static
    {
        return $this->withSession(['auth_user' => [
            'id_user' => self::ADMIN_ID, 'nama' => 'Administrator',
            'email' => 'admin@transistock.com', 'role' => 'admin',
        ]]);
    }

    private function kasir(): static
    {
        return $this->withSession(['auth_user' => [
            'id_user' => self::KASIR_ID, 'nama' => 'Kasir',
            'email' => 'kasir@transistock.com', 'role' => 'kasir',
        ]]);
    }

    private function manager(): static
    {
        return $this->withSession(['auth_user' => [
            'id_user' => self::MANAGER_ID, 'nama' => 'Manager',
            'email' => 'manager@transistock.com', 'role' => 'manager',
        ]]);
    }

    // -------------------------------------------------------------- akses

    public function test_admin_api_butuh_login(): void
    {
        $this->getJson('/api/v1/admin/products')->assertStatus(401);
    }

    public function test_hanya_admin_yang_boleh_akses_modul_admin(): void
    {
        $this->kasir()->getJson('/api/v1/admin/products')->assertStatus(403);
        $this->manager()->getJson('/api/v1/admin/products')->assertStatus(403);
        $this->kasir()->postJson('/api/v1/admin/categories', [])->assertStatus(403);
        $this->manager()->postJson('/api/v1/admin/suppliers', [])->assertStatus(403);
        $this->kasir()->getJson('/api/v1/admin/stocks')->assertStatus(403);
    }

    // ------------------------------------------------------- products CRUD

    public function test_products_crud(): void
    {
        // CREATE
        $create = $this->admin()->postJson('/api/v1/admin/products', [
            'nama_barang' => 'Teh Botol',
            'sku' => 'TB001',
            'id_kategori' => 1,
            'id_supplier' => 1,
            'harga_modal' => 4000,
            'harga_jual' => 5000,
            'stok_gudang' => 30,
        ])->assertStatus(201);

        $id = $create->json('data.id_barang');
        $this->assertSame('Teh Botol', $create->json('data.nama_barang'));
        $this->assertSame(30, $create->json('data.stok.gudang'));

        // READ list + detail
        $this->admin()->getJson('/api/v1/admin/products')->assertOk()->assertJsonPath('meta.total', 3);
        $this->admin()->getJson("/api/v1/admin/products/{$id}")->assertOk()->assertJsonPath('data.sku', 'TB001');

        // filter & search
        $this->admin()->getJson('/api/v1/admin/products?q=Teh')->assertOk()->assertJsonPath('meta.total', 1);
        $this->admin()->getJson('/api/v1/admin/products?id_kategori=1')->assertOk()->assertJsonPath('meta.total', 3);

        // UPDATE
        $this->admin()->patchJson("/api/v1/admin/products/{$id}", ['harga_jual' => 6000, 'status' => 'NONAKTIF'])
            ->assertOk()
            ->assertJsonPath('data.harga_jual', 6000)
            ->assertJsonPath('data.status', 'NONAKTIF');

        // validasi: SKU duplikat
        $this->admin()->postJson('/api/v1/admin/products', [
            'nama_barang' => 'Duplikat', 'sku' => 'TB001', 'id_kategori' => 1, 'id_supplier' => 1,
            'harga_modal' => 1000, 'harga_jual' => 2000,
        ])->assertStatus(422);

        // validasi: harga jual < harga modal
        $this->admin()->postJson('/api/v1/admin/products', [
            'nama_barang' => 'Rugi', 'sku' => 'RG001', 'id_kategori' => 1, 'id_supplier' => 1,
            'harga_modal' => 5000, 'harga_jual' => 1000,
        ])->assertStatus(422);

        // DELETE (barang tanpa riwayat → terhapus)
        $this->admin()->deleteJson("/api/v1/admin/products/{$id}")->assertOk();
        $this->assertDatabaseMissing('barang', ['id_barang' => $id]);
    }

    public function test_delete_produk_terpakai_dinonaktifkan_bukan_dihapus(): void
    {
        // Barang #1 dipakai detail_transaksi -> FK menolak delete, sistem
        // menonaktifkan barang supaya histori transaksi tetap utuh.
        DB::table('detail_transaksi')->insert([
            'id_detail' => 1, 'id_transaksi' => 1, 'id_barang' => 1,
            'qty' => 1, 'harga' => 24000, 'harga_modal' => 21300, 'subtotal' => 24000,
        ]);

        $this->admin()->deleteJson('/api/v1/admin/products/1')->assertOk();

        $this->assertDatabaseHas('barang', ['id_barang' => 1, 'status' => 'NONAKTIF']);
    }

    // ---------------------------------------------------- categories & suppliers

    public function test_categories_crud(): void
    {
        $create = $this->admin()->postJson('/api/v1/admin/categories', [
            'nama_kategori' => 'Minuman', 'deskripsi' => 'Minuman segar',
        ])->assertStatus(201);
        $id = $create->json('data.id_kategori');
        $this->assertSame('AKTIF', $create->json('data.status'));

        $this->admin()->getJson('/api/v1/admin/categories')->assertOk()->assertJsonPath('meta.total', 2);
        $this->admin()->getJson("/api/v1/admin/categories/{$id}")->assertOk();

        $this->admin()->patchJson("/api/v1/admin/categories/{$id}", ['nama_kategori' => 'Minuman Dingin'])
            ->assertOk()->assertJsonPath('data.nama_kategori', 'Minuman Dingin');

        // duplikat nama kategori ditolak
        $this->admin()->postJson('/api/v1/admin/categories', ['nama_kategori' => 'Snack'])->assertStatus(422);

        $this->admin()->deleteJson("/api/v1/admin/categories/{$id}")->assertOk();
        $this->assertDatabaseMissing('kategori', ['id_kategori' => $id]);
    }

    public function test_suppliers_crud(): void
    {
        $create = $this->admin()->postJson('/api/v1/admin/suppliers', [
            'nama_supplier' => 'CV Baru', 'alamat' => 'Bandung', 'no_telp' => '08123', 'email' => 'cv@baru.id',
        ])->assertStatus(201);
        $id = $create->json('data.id_supplier');

        $this->admin()->getJson('/api/v1/admin/suppliers')->assertOk()->assertJsonPath('meta.total', 2);
        $this->admin()->getJson("/api/v1/admin/suppliers/{$id}")->assertOk()->assertJsonPath('data.nama_supplier', 'CV Baru');

        $this->admin()->patchJson("/api/v1/admin/suppliers/{$id}", ['no_telp' => '08999'])
            ->assertOk()->assertJsonPath('data.no_telp', '08999');

        $this->admin()->deleteJson("/api/v1/admin/suppliers/{$id}")->assertOk();
        $this->assertDatabaseMissing('supplier', ['id_supplier' => $id]);
    }

    // ---------------------------------------------------- incoming stocks CRUD

    public function test_incoming_stock_crud_menambah_dan_menyesuaikan_stok_gudang(): void
    {
        $stokAwal = (int) DB::table('stok_barang')->where('id_barang', 1)->where('lokasi_stok', 'GUDANG')->value('jumlah_stok');

        // CREATE
        $create = $this->admin()->postJson('/api/v1/admin/incoming-stocks', [
            'id_supplier' => 1,
            'catatan' => 'Kiriman pertama',
            'items' => [
                ['id_barang' => 1, 'jumlah' => 15, 'harga_beli' => 21000],
                ['id_barang' => 2, 'jumlah' => 10, 'harga_beli' => 5900],
            ],
        ])->assertStatus(201);

        $id = $create->json('data.id_masuk');
        $this->assertSame(25, $create->json('data.total_unit'));
        $this->assertSame($stokAwal + 15, (int) DB::table('stok_barang')->where('id_barang', 1)->where('lokasi_stok', 'GUDANG')->value('jumlah_stok'));
        $this->assertDatabaseHas('riwayat_stok', ['jenis' => 'BARANG_MASUK', 'referensi_tabel' => 'barang_masuk', 'referensi_id' => $id]);

        // READ
        $this->admin()->getJson('/api/v1/admin/incoming-stocks')->assertOk()->assertJsonPath('meta.total', 1);
        $this->admin()->getJson("/api/v1/admin/incoming-stocks/{$id}")->assertOk()->assertJsonPath('data.kode_masuk', $create->json('data.kode_masuk'));

        // UPDATE (ganti jumlah → stok disesuaikan: 15 dibalik lalu 25 ditambah)
        $this->admin()->patchJson("/api/v1/admin/incoming-stocks/{$id}", [
            'items' => [['id_barang' => 1, 'jumlah' => 25, 'harga_beli' => 21000]],
        ])->assertOk();

        $this->assertSame($stokAwal + 25, (int) DB::table('stok_barang')->where('id_barang', 1)->where('lokasi_stok', 'GUDANG')->value('jumlah_stok'));
        // barang 2 dikembalikan ke stok awal (20)
        $this->assertSame(20, (int) DB::table('stok_barang')->where('id_barang', 2)->where('lokasi_stok', 'GUDANG')->value('jumlah_stok'));

        // DELETE (stok dikembalikan ke semula)
        $this->admin()->deleteJson("/api/v1/admin/incoming-stocks/{$id}")->assertOk();
        $this->assertDatabaseMissing('barang_masuk', ['id_masuk' => $id]);
        $this->assertSame($stokAwal, (int) DB::table('stok_barang')->where('id_barang', 1)->where('lokasi_stok', 'GUDANG')->value('jumlah_stok'));
    }

    // ---------------------------------------------------- outgoing stocks CRUD

    public function test_outgoing_stock_crud_mengurangi_dan_mengembalikan_stok(): void
    {
        $stokAwal = (int) DB::table('stok_barang')->where('id_barang', 1)->where('lokasi_stok', 'GUDANG')->value('jumlah_stok');

        $create = $this->admin()->postJson('/api/v1/admin/outgoing-stocks', [
            'lokasi_stok' => 'GUDANG',
            'alasan' => 'RUSAK',
            'items' => [['id_barang' => 1, 'jumlah' => 4]],
        ])->assertStatus(201);

        $id = $create->json('data.id_keluar');
        $this->assertSame($stokAwal - 4, (int) DB::table('stok_barang')->where('id_barang', 1)->where('lokasi_stok', 'GUDANG')->value('jumlah_stok'));
        $this->assertDatabaseHas('riwayat_stok', ['jenis' => 'BARANG_KELUAR', 'referensi_tabel' => 'barang_keluar', 'referensi_id' => $id]);

        // READ
        $this->admin()->getJson('/api/v1/admin/outgoing-stocks')->assertOk()->assertJsonPath('meta.total', 1);
        $this->admin()->getJson("/api/v1/admin/outgoing-stocks/{$id}")->assertOk();

        // stok tidak cukup → 422
        $this->admin()->postJson('/api/v1/admin/outgoing-stocks', [
            'lokasi_stok' => 'GUDANG',
            'items' => [['id_barang' => 1, 'jumlah' => 9999]],
        ])->assertStatus(422);

        // UPDATE jumlah → 2 (stok naik 2 dari posisi sekarang)
        $this->admin()->patchJson("/api/v1/admin/outgoing-stocks/{$id}", [
            'items' => [['id_barang' => 1, 'jumlah' => 2]],
        ])->assertOk();
        $this->assertSame($stokAwal - 2, (int) DB::table('stok_barang')->where('id_barang', 1)->where('lokasi_stok', 'GUDANG')->value('jumlah_stok'));

        // DELETE → stok kembali semula
        $this->admin()->deleteJson("/api/v1/admin/outgoing-stocks/{$id}")->assertOk();
        $this->assertSame($stokAwal, (int) DB::table('stok_barang')->where('id_barang', 1)->where('lokasi_stok', 'GUDANG')->value('jumlah_stok'));
    }

    // ------------------------------------------------------ distributions CRUD

    public function test_distribution_crud_memindahkan_stok_gudang_ke_kasir(): void
    {
        $gudangAwal = (int) DB::table('stok_barang')->where('id_barang', 1)->where('lokasi_stok', 'GUDANG')->value('jumlah_stok');
        $kasirAwal = (int) DB::table('stok_barang')->where('id_barang', 1)->where('lokasi_stok', 'KASIR')->value('jumlah_stok');

        $create = $this->admin()->postJson('/api/v1/admin/distributions', [
            'catatan' => 'Isi rak',
            'items' => [['id_barang' => 1, 'jumlah' => 6]],
        ])->assertStatus(201);

        $id = $create->json('data.id_distribusi');
        $this->assertSame($gudangAwal - 6, (int) DB::table('stok_barang')->where('id_barang', 1)->where('lokasi_stok', 'GUDANG')->value('jumlah_stok'));
        $this->assertSame($kasirAwal + 6, (int) DB::table('stok_barang')->where('id_barang', 1)->where('lokasi_stok', 'KASIR')->value('jumlah_stok'));

        // READ
        $this->admin()->getJson('/api/v1/admin/distributions')->assertOk()->assertJsonPath('meta.total', 1);
        $this->admin()->getJson("/api/v1/admin/distributions/{$id}")->assertOk()->assertJsonPath('data.total_unit', 6);

        // UPDATE jumlah → 3
        $this->admin()->patchJson("/api/v1/admin/distributions/{$id}", [
            'items' => [['id_barang' => 1, 'jumlah' => 3]],
        ])->assertOk();
        $this->assertSame($gudangAwal - 3, (int) DB::table('stok_barang')->where('id_barang', 1)->where('lokasi_stok', 'GUDANG')->value('jumlah_stok'));
        $this->assertSame($kasirAwal + 3, (int) DB::table('stok_barang')->where('id_barang', 1)->where('lokasi_stok', 'KASIR')->value('jumlah_stok'));

        // DELETE → stok kembali semula
        $this->admin()->deleteJson("/api/v1/admin/distributions/{$id}")->assertOk();
        $this->assertSame($gudangAwal, (int) DB::table('stok_barang')->where('id_barang', 1)->where('lokasi_stok', 'GUDANG')->value('jumlah_stok'));
        $this->assertSame($kasirAwal, (int) DB::table('stok_barang')->where('id_barang', 1)->where('lokasi_stok', 'KASIR')->value('jumlah_stok'));
    }

    // --------------------------------------------------------- purchases CRUD

    public function test_purchases_crud_dan_inspect_menambah_stok_gudang(): void
    {
        $stokAwal = (int) DB::table('stok_barang')->where('id_barang', 1)->where('lokasi_stok', 'GUDANG')->value('jumlah_stok');

        // CREATE
        $create = $this->admin()->postJson('/api/v1/admin/purchases', [
            'id_supplier' => 1,
            'catatan' => 'Restok bulanan',
            'items' => [
                ['id_barang' => 1, 'jumlah_pesan' => 20, 'harga_pesan' => 21000],
            ],
        ])->assertStatus(201);

        $id = $create->json('data.id_pemesanan');
        $detailId = $create->json('data.details.0.id_detail_pemesanan');
        $this->assertSame('DIPESAN', $create->json('data.status'));
        $this->assertSame(20, $create->json('data.total_unit'));

        // READ
        $this->admin()->getJson('/api/v1/admin/purchases')->assertOk()->assertJsonPath('meta.total', 1);
        $this->admin()->getJson("/api/v1/admin/purchases/{$id}")->assertOk()->assertJsonPath('data.kode_pemesanan', $create->json('data.kode_pemesanan'));

        // UPDATE
        $update = $this->admin()->patchJson("/api/v1/admin/purchases/{$id}", [
            'catatan' => 'Restok revisi',
            'items' => [['id_barang' => 1, 'jumlah_pesan' => 18, 'harga_pesan' => 21000]],
        ])->assertOk()->assertJsonPath('data.catatan', 'Restok revisi');

        // Detail barang dibuat ulang saat update, jadi ambil id terbaru.
        $detailId = $update->json('data.details.0.id_detail_pemesanan');

        // INSPECT: 18 diperiksa, 15 layak → stok gudang +15
        $inspect = $this->admin()->postJson("/api/v1/admin/purchases/{$id}/inspect", [
            'catatan' => '3 rusak',
            'items' => [
                $detailId => ['jumlah_diperiksa' => 18, 'jumlah_layak' => 15, 'catatan_pemeriksaan' => '3 kemasan bocor'],
            ],
        ])->assertOk();

        $this->assertSame('DITERIMA', $inspect->json('data.status'));
        $this->assertSame(15, $inspect->json('data.details.0.jumlah_layak'));
        $this->assertSame(3, $inspect->json('data.details.0.jumlah_tidak_layak'));
        $this->assertSame($stokAwal + 15, (int) DB::table('stok_barang')->where('id_barang', 1)->where('lokasi_stok', 'GUDANG')->value('jumlah_stok'));
        $this->assertDatabaseHas('pemeriksaan_barang', ['id_pemesanan' => $id]);
        $this->assertDatabaseHas('barang_masuk', ['id_pemeriksaan' => 1]);

        // sudah DITERIMA → tidak boleh diubah / dihapus / diperiksa lagi
        $this->admin()->patchJson("/api/v1/admin/purchases/{$id}", ['catatan' => 'x'])->assertStatus(422);
        $this->admin()->deleteJson("/api/v1/admin/purchases/{$id}")->assertStatus(422);
        $this->admin()->postJson("/api/v1/admin/purchases/{$id}/inspect", [
            'items' => [$detailId => ['jumlah_diperiksa' => 18, 'jumlah_layak' => 18]],
        ])->assertStatus(422);
    }

    public function test_purchase_cancel_dan_delete_draft(): void
    {
        $create = $this->admin()->postJson('/api/v1/admin/purchases', [
            'id_supplier' => 1,
            'items' => [['id_barang' => 2, 'jumlah_pesan' => 5, 'harga_pesan' => 6000]],
        ])->assertStatus(201);
        $id = $create->json('data.id_pemesanan');

        $this->admin()->postJson("/api/v1/admin/purchases/{$id}/cancel")
            ->assertOk()->assertJsonPath('data.status', 'DIBATALKAN');

        $this->admin()->deleteJson("/api/v1/admin/purchases/{$id}")->assertOk();
        $this->assertDatabaseMissing('pemesanan', ['id_pemesanan' => $id]);
    }

    // ------------------------------------------------------------- stocks API

    public function test_stocks_index_movements_dan_adjust(): void
    {
        $this->admin()->getJson('/api/v1/admin/stocks')
            ->assertOk()
            ->assertJsonPath('meta.total_gudang', 30)
            ->assertJsonPath('meta.total_kasir', 13);

        $this->admin()->getJson('/api/v1/admin/stocks?lokasi_stok=KASIR')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        // adjust stok
        $this->admin()->putJson('/api/v1/admin/stocks/1', ['jumlah_stok' => 12, 'keterangan' => 'Stock opname'])
            ->assertOk()
            ->assertJsonPath('data.stok_sebelum', 10)
            ->assertJsonPath('data.jumlah_stok', 12)
            ->assertJsonPath('data.selisih', 2);

        $this->assertSame(12, (int) DB::table('stok_barang')->where('id_stok', 1)->value('jumlah_stok'));
        $this->assertDatabaseHas('riwayat_stok', ['jenis' => 'PENYESUAIAN', 'referensi_tabel' => 'stok_barang', 'referensi_id' => 1]);

        // movements
        $this->admin()->getJson('/api/v1/admin/stocks/movements')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.jenis', 'PENYESUAIAN');
    }

    public function test_transaksi_admin_tetap_bisa_baca_tapi_tidak_bisa_tulis(): void
    {
        $this->admin()->getJson('/api/v1/transactions')->assertOk();
        $this->admin()->postJson('/api/v1/transactions', [])->assertStatus(403);
    }
}
