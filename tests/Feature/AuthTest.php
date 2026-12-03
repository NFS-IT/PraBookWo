<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_halaman_daftar_bisa_dibuka(): void
    {
        $this->get('/register')->assertOk()->assertSee('Buat akun');
    }

    public function test_pengguna_baru_bisa_mendaftar_sebagai_customer(): void
    {
        $response = $this->post('/register', [
            'name' => 'Hervyi',
            'email' => 'hervyi@contoh.test',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $user = User::where('email', 'hervyi@contoh.test')->first();
        $this->assertSame(User::ROLE_CUSTOMER, $user->role);
        $this->assertNotSame('rahasia123', $user->password, 'Password harus tersimpan dalam bentuk hash.');
    }

    public function test_role_dari_form_diabaikan(): void
    {
        $this->post('/register', [
            'name' => 'Penyusup',
            'email' => 'penyusup@contoh.test',
            'role' => 'admin',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $this->assertSame(User::ROLE_CUSTOMER, User::where('email', 'penyusup@contoh.test')->first()->role);
    }

    public function test_email_ganda_ditolak(): void
    {
        User::create([
            'name' => 'Lama', 'email' => 'sama@contoh.test',
            'password' => 'rahasia123', 'role' => User::ROLE_CUSTOMER,
        ]);

        $this->post('/register', [
            'name' => 'Baru',
            'email' => 'sama@contoh.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_konfirmasi_password_harus_cocok(): void
    {
        $this->post('/register', [
            'name' => 'Salah Ketik',
            'email' => 'ketik@contoh.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia124',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_bisa_masuk_dengan_kredensial_benar(): void
    {
        $user = User::create([
            'name' => 'Operator', 'email' => 'op@contoh.test',
            'password' => 'rahasia123', 'role' => User::ROLE_OPERATOR,
        ]);

        $this->post('/login', ['email' => 'op@contoh.test', 'password' => 'rahasia123'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_password_salah_ditolak(): void
    {
        User::create([
            'name' => 'Orang', 'email' => 'orang@contoh.test',
            'password' => 'rahasia123', 'role' => User::ROLE_CUSTOMER,
        ]);

        $this->post('/login', ['email' => 'orang@contoh.test', 'password' => 'salah'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_dashboard_tertutup_untuk_tamu(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_dashboard_menampilkan_label_peran(): void
    {
        $admin = User::create([
            'name' => 'Admin', 'email' => 'admin@contoh.test',
            'password' => 'rahasia123', 'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Administrator');
    }

    public function test_bisa_keluar(): void
    {
        $user = User::create([
            'name' => 'Keluar', 'email' => 'keluar@contoh.test',
            'password' => 'rahasia123', 'role' => User::ROLE_CUSTOMER,
        ]);

        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_yang_sudah_masuk_tidak_melihat_form_login(): void
    {
        $user = User::create([
            'name' => 'Sudah', 'email' => 'sudah@contoh.test',
            'password' => 'rahasia123', 'role' => User::ROLE_CUSTOMER,
        ]);

        $this->actingAs($user)->get('/login')->assertRedirect('/dashboard');
    }
}
