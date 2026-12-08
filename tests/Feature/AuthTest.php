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

    private function buatUser(string $peran, string $email): User
    {
        return User::create([
            'name' => ucfirst($peran),
            'email' => $email,
            'password' => 'rahasia123',
            'role' => $peran,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Registrasi pelanggan
    |--------------------------------------------------------------------------
    */

    public function test_halaman_daftar_bisa_dibuka(): void
    {
        $this->get('/register')->assertOk()->assertSee('Buat akun');
    }

    public function test_pengguna_baru_bisa_mendaftar_sebagai_customer(): void
    {
        $this->post('/register', [
            'name' => 'Hervyi',
            'email' => 'hervyi@contoh.test',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();

        $user = User::where('email', 'hervyi@contoh.test')->first();
        $this->assertSame(User::ROLE_CUSTOMER, $user->role);
        $this->assertNotSame('rahasia123', $user->password, 'Password harus tersimpan dalam bentuk hash.');
    }

    public function test_role_dari_form_daftar_diabaikan(): void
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
        $this->buatUser(User::ROLE_CUSTOMER, 'sama@contoh.test');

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

    /*
    |--------------------------------------------------------------------------
    | Dua pintu masuk terpisah
    |--------------------------------------------------------------------------
    */

    public function test_pelanggan_bisa_masuk_lewat_pintu_pelanggan(): void
    {
        $user = $this->buatUser(User::ROLE_CUSTOMER, 'pelanggan@contoh.test');

        $this->post('/login', ['email' => 'pelanggan@contoh.test', 'password' => 'rahasia123'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_staf_ditolak_di_pintu_pelanggan(): void
    {
        $this->buatUser(User::ROLE_ADMIN, 'admin@contoh.test');

        $this->post('/login', ['email' => 'admin@contoh.test', 'password' => 'rahasia123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_bisa_masuk_lewat_pintu_staf(): void
    {
        $admin = $this->buatUser(User::ROLE_ADMIN, 'admin@contoh.test');

        $this->post('/admin/login', ['email' => 'admin@contoh.test', 'password' => 'rahasia123'])
            ->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_operator_bisa_masuk_lewat_pintu_staf(): void
    {
        $operator = $this->buatUser(User::ROLE_OPERATOR, 'operator@contoh.test');

        $this->post('/admin/login', ['email' => 'operator@contoh.test', 'password' => 'rahasia123'])
            ->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($operator);
    }

    public function test_pelanggan_ditolak_di_pintu_staf(): void
    {
        $this->buatUser(User::ROLE_CUSTOMER, 'pelanggan@contoh.test');

        $this->post('/admin/login', ['email' => 'pelanggan@contoh.test', 'password' => 'rahasia123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_password_salah_ditolak(): void
    {
        $this->buatUser(User::ROLE_CUSTOMER, 'orang@contoh.test');

        $this->post('/login', ['email' => 'orang@contoh.test', 'password' => 'salah'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    /*
    |--------------------------------------------------------------------------
    | Halaman setelah masuk
    |--------------------------------------------------------------------------
    */

    public function test_dashboard_tertutup_untuk_tamu(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_dashboard_pelanggan_menampilkan_label_peran(): void
    {
        $user = $this->buatUser(User::ROLE_CUSTOMER, 'pelanggan@contoh.test');

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Pelanggan');
    }

    public function test_staf_yang_membuka_dashboard_pelanggan_dilempar_ke_dasbor_staf(): void
    {
        $operator = $this->buatUser(User::ROLE_OPERATOR, 'operator@contoh.test');

        $this->actingAs($operator)->get('/dashboard')->assertRedirect('/admin/dashboard');
    }

    public function test_pelanggan_tidak_bisa_membuka_dasbor_staf(): void
    {
        $user = $this->buatUser(User::ROLE_CUSTOMER, 'pelanggan@contoh.test');

        $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_pelanggan_keluar_kembali_ke_pintu_pelanggan(): void
    {
        $user = $this->buatUser(User::ROLE_CUSTOMER, 'keluar@contoh.test');

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_staf_keluar_kembali_ke_pintu_staf(): void
    {
        $operator = $this->buatUser(User::ROLE_OPERATOR, 'operator@contoh.test');

        $this->actingAs($operator)->post('/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_yang_sudah_masuk_tidak_melihat_form_login(): void
    {
        $user = $this->buatUser(User::ROLE_CUSTOMER, 'sudah@contoh.test');

        $this->actingAs($user)->get('/login')->assertRedirect('/dashboard');
    }

    /*
    |--------------------------------------------------------------------------
    | Pembuatan akun staf oleh admin
    |--------------------------------------------------------------------------
    */

    public function test_hanya_admin_yang_bisa_membuka_form_tambah_staf(): void
    {
        $admin = $this->buatUser(User::ROLE_ADMIN, 'admin@contoh.test');
        $operator = $this->buatUser(User::ROLE_OPERATOR, 'operator@contoh.test');
        $pelanggan = $this->buatUser(User::ROLE_CUSTOMER, 'pelanggan@contoh.test');

        $this->actingAs($admin)->get('/admin/pengguna/tambah')->assertOk();
        $this->actingAs($operator)->get('/admin/pengguna/tambah')->assertForbidden();
        $this->actingAs($pelanggan)->get('/admin/pengguna/tambah')->assertForbidden();
    }

    public function test_tamu_tidak_bisa_membuka_form_tambah_staf(): void
    {
        $this->get('/admin/pengguna/tambah')->assertRedirect('/login');
    }

    public function test_admin_bisa_membuat_akun_operator(): void
    {
        $admin = $this->buatUser(User::ROLE_ADMIN, 'admin@contoh.test');

        $this->actingAs($admin)->post('/admin/pengguna/tambah', [
            'name' => 'Operator Baru',
            'email' => 'opbaru@contoh.test',
            'role' => User::ROLE_OPERATOR,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/admin/pengguna/tambah');

        $this->assertSame(
            User::ROLE_OPERATOR,
            User::where('email', 'opbaru@contoh.test')->first()->role,
        );
    }

    public function test_admin_tidak_bisa_membuat_akun_customer_dari_form_staf(): void
    {
        $admin = $this->buatUser(User::ROLE_ADMIN, 'admin@contoh.test');

        $this->actingAs($admin)->post('/admin/pengguna/tambah', [
            'name' => 'Pelanggan Selundupan',
            'email' => 'selundup@contoh.test',
            'role' => User::ROLE_CUSTOMER,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('role');

        $this->assertNull(User::where('email', 'selundup@contoh.test')->first());
    }

    public function test_operator_tidak_bisa_membuat_akun_staf(): void
    {
        $operator = $this->buatUser(User::ROLE_OPERATOR, 'operator@contoh.test');

        $this->actingAs($operator)->post('/admin/pengguna/tambah', [
            'name' => 'Admin Bayangan',
            'email' => 'bayangan@contoh.test',
            'role' => User::ROLE_ADMIN,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertForbidden();

        $this->assertNull(User::where('email', 'bayangan@contoh.test')->first());
    }

    /*
    |--------------------------------------------------------------------------
    | Pendaftaran staf
    |--------------------------------------------------------------------------
    */

    public function test_halaman_daftar_staf_bisa_dibuka(): void
    {
        $this->get('/admin/register')->assertOk()->assertSee('Buat akun staf');
    }

    public function test_staf_baru_bisa_mendaftar_sebagai_operator(): void
    {
        $this->post('/admin/register', [
            'name' => 'Operator Satu',
            'email' => 'op1@contoh.test',
            'role' => User::ROLE_OPERATOR,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/admin/dashboard');

        $this->assertAuthenticated();
        $this->assertSame(User::ROLE_OPERATOR, User::where('email', 'op1@contoh.test')->first()->role);
    }

    public function test_staf_baru_bisa_mendaftar_sebagai_admin(): void
    {
        $this->post('/admin/register', [
            'name' => 'Admin Satu',
            'email' => 'admin1@contoh.test',
            'role' => User::ROLE_ADMIN,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/admin/dashboard');

        $this->assertSame(User::ROLE_ADMIN, User::where('email', 'admin1@contoh.test')->first()->role);
    }

    public function test_daftar_staf_menolak_peran_customer(): void
    {
        $this->post('/admin/register', [
            'name' => 'Nyasar',
            'email' => 'nyasar@contoh.test',
            'role' => User::ROLE_CUSTOMER,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('role');

        $this->assertNull(User::where('email', 'nyasar@contoh.test')->first());
        $this->assertGuest();
    }

    public function test_email_yang_sudah_dipakai_pelanggan_ditolak_di_daftar_staf(): void
    {
        $this->buatUser(User::ROLE_CUSTOMER, 'sama@contoh.test');

        $this->post('/admin/register', [
            'name' => 'Kembar',
            'email' => 'sama@contoh.test',
            'role' => User::ROLE_ADMIN,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('email');
    }
}
