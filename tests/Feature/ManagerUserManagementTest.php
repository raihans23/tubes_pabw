<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Uji fitur Manajemen Pengguna (web) milik role Manager:
 *   - akses halaman hanya manager
 *   - tambah, ubah, dan ubah status pengguna
 *   - pengguna nonaktif tidak bisa login
 */
class ManagerUserManagementTest extends TestCase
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
            $table->string('status', 20)->default('aktif');
            $table->timestamp('created_at')->nullable();
        });
    }

    private function seedData(): void
    {
        DB::table('users')->insert([
            ['id_user' => self::ADMIN_ID, 'nama' => 'Administrator', 'email' => 'admin@transistock.com', 'password' => Hash::make('password123'), 'role' => 'admin', 'status' => 'aktif', 'created_at' => now()],
            ['id_user' => self::MANAGER_ID, 'nama' => 'Manager', 'email' => 'manager@transistock.com', 'password' => Hash::make('password123'), 'role' => 'manager', 'status' => 'aktif', 'created_at' => now()],
            ['id_user' => self::KASIR_ID, 'nama' => 'Kasir', 'email' => 'kasir@transistock.com', 'password' => Hash::make('password123'), 'role' => 'kasir', 'status' => 'aktif', 'created_at' => now()],
        ]);
    }

    private function manager(): static
    {
        return $this->withSession(['auth_user' => [
            'id_user' => self::MANAGER_ID, 'nama' => 'Manager',
            'email' => 'manager@transistock.com', 'role' => 'manager',
        ]]);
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

    public function test_halaman_manajemen_pengguna_hanya_untuk_manager(): void
    {
        $this->get('/manager/users')->assertRedirect(route('login'));
        $this->admin()->get('/manager/users')->assertStatus(403);
        $this->kasir()->get('/manager/users')->assertStatus(403);
        $this->manager()->get('/manager/users')->assertOk()->assertSee('Manajemen Pengguna');
    }

    public function test_manager_bisa_menambah_pengguna(): void
    {
        $response = $this->manager()->post('/manager/users', [
            'nama' => 'Pengguna Baru',
            'email' => 'baru@transistock.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'kasir',
        ]);

        $response->assertRedirect(route('manager.users'));
        $response->assertSessionHas('success');

        $user = DB::table('users')->where('email', 'baru@transistock.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Pengguna Baru', $user->nama);
        $this->assertSame('kasir', $user->role);
        $this->assertSame('aktif', $user->status);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_validasi_tambah_pengguna(): void
    {
        // email duplikat
        $this->manager()->post('/manager/users', [
            'nama' => 'Dup', 'email' => 'manager@transistock.com',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'kasir',
        ])->assertSessionHasErrors('email');

        // konfirmasi password tidak cocok
        $this->manager()->post('/manager/users', [
            'nama' => 'X', 'email' => 'x@transistock.com',
            'password' => 'rahasia123', 'password_confirmation' => 'beda12345', 'role' => 'kasir',
        ])->assertSessionHasErrors('password');

        // role tidak valid
        $this->manager()->post('/manager/users', [
            'nama' => 'X', 'email' => 'x2@transistock.com',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'owner',
        ])->assertSessionHasErrors('role');

        // password terlalu pendek
        $this->manager()->post('/manager/users', [
            'nama' => 'X', 'email' => 'x3@transistock.com',
            'password' => 'pendek', 'password_confirmation' => 'pendek', 'role' => 'kasir',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'x@transistock.com']);
    }

    public function test_manager_bisa_mengubah_pengguna(): void
    {
        // tanpa ganti password -> password lama tetap
        $this->manager()->put('/manager/users/'.self::KASIR_ID, [
            'nama' => 'Kasir Baru',
            'email' => 'kasir.baru@transistock.com',
            'role' => 'admin',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('manager.users'));

        $user = DB::table('users')->where('id_user', self::KASIR_ID)->first();
        $this->assertSame('Kasir Baru', $user->nama);
        $this->assertSame('kasir.baru@transistock.com', $user->email);
        $this->assertSame('admin', $user->role);
        $this->assertTrue(Hash::check('password123', $user->password));

        // dengan ganti password
        $this->manager()->put('/manager/users/'.self::KASIR_ID, [
            'nama' => 'Kasir Baru',
            'email' => 'kasir.baru@transistock.com',
            'role' => 'admin',
            'password' => 'passwordBaru1',
            'password_confirmation' => 'passwordBaru1',
        ])->assertRedirect(route('manager.users'));

        $user = DB::table('users')->where('id_user', self::KASIR_ID)->first();
        $this->assertTrue(Hash::check('passwordBaru1', $user->password));

        // user tidak ada -> 404
        $this->manager()->put('/manager/users/9999', [
            'nama' => 'X', 'email' => 'x@transistock.com', 'role' => 'kasir',
        ])->assertStatus(404);
    }

    public function test_manager_bisa_ubah_status_tapi_tidak_bisa_nonaktifkan_diri_sendiri(): void
    {
        $this->manager()->patch('/manager/users/'.self::KASIR_ID.'/status')
            ->assertRedirect(route('manager.users'));
        $this->assertDatabaseHas('users', ['id_user' => self::KASIR_ID, 'status' => 'nonaktif']);

        $this->manager()->patch('/manager/users/'.self::KASIR_ID.'/status')
            ->assertRedirect(route('manager.users'));
        $this->assertDatabaseHas('users', ['id_user' => self::KASIR_ID, 'status' => 'aktif']);

        // diri sendiri tidak bisa dinonaktifkan
        $this->manager()->patch('/manager/users/'.self::MANAGER_ID.'/status')->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id_user' => self::MANAGER_ID, 'status' => 'aktif']);

        // user tidak ada -> 404
        $this->manager()->patch('/manager/users/9999/status')->assertStatus(404);
    }

    public function test_pengguna_nonaktif_tidak_bisa_login(): void
    {
        DB::table('users')->where('id_user', self::KASIR_ID)->update(['status' => 'nonaktif']);

        $this->post('/login', [
            'email' => 'kasir@transistock.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertNull(session('auth_user'));

        // user aktif tetap bisa login
        $this->post('/login', [
            'email' => 'manager@transistock.com',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame('manager', session('auth_user.role'));
    }
}
