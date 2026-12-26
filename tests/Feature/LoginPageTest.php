<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Uji tampilan halaman login, termasuk tombol lihat/sembunyikan password.
 */
class LoginPageTest extends TestCase
{
    public function test_halaman_login_menampilkan_input_password_dan_tombol_lihat_password(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('name="password"', false);
        $response->assertSee('type="password"', false);
        $response->assertSee('data-password-toggle', false);
        $response->assertSee('aria-label="Tampilkan password"', false);
        $response->assertSee('aria-pressed="false"', false);
        $response->assertSee('class="icon-eye"', false);
        $response->assertSee('class="icon-eye-off"', false);
        $response->assertSee('assets/js/app.js', false);
    }

    public function test_tombol_lihat_password_terhubung_dengan_input_password(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('class="password-field"', false);
        $response->assertSee('aria-controls="password"', false);
        $response->assertSee('id="password"', false);
    }

    public function test_user_yang_sudah_login_diarahkan_ke_dashboard(): void
    {
        $this->withSession(['auth_user' => [
            'id_user' => 1, 'nama' => 'Administrator',
            'email' => 'admin@transistock.com', 'role' => 'admin',
        ]])->get('/login')->assertRedirect(route('dashboard'));
    }
}
