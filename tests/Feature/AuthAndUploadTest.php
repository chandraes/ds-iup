<?php

namespace Tests\Feature;

use App\Http\Middleware\PreventRequestForgery;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class AuthAndUploadTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        // Tes tidak boleh menyentuh database aplikasi.
        $this->assertSame('iup_sparepart_test', DB::connection()->getDatabaseName());
    }

    private function user(string $role): User
    {
        return User::create(['username' => 'uji-'.$role, 'name' => 'Uji', 'role' => $role, 'email' => $role.'@example.test', 'password' => 'rahasia-uji']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/billing')->assertRedirect('/login');
        $this->get('/login')->assertOk();
    }

    public function test_user_can_log_in_and_log_out(): void
    {
        $user = $this->user('admin');

        $this->post('/login', ['username' => $user->username, 'password' => 'salah'])->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->post('/login', ['username' => $user->username, 'password' => 'rahasia-uji'])->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');
        $this->assertGuest();
    }

    public function test_role_middleware_blocks_other_roles(): void
    {
        $this->actingAs($this->user('user'))->get('/pengaturan')->assertForbidden();
        $this->actingAs($this->user('admin'))->get('/pengaturan')->assertOk();
    }

    public function test_web_routes_use_csrf_protection(): void
    {
        $this->assertContains(PreventRequestForgery::class, app('router')->getMiddlewareGroups()['web']);
    }

    public function test_svg_logo_is_still_accepted(): void
    {
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"/>');

        // Sama dengan aturan di PengaturanController::aplikasi_update.
        $this->assertTrue(Validator::make(['logo' => $svg], ['logo' => 'nullable|image:allow_svg|mimes:jpeg,png,jpg,gif,svg|max:2048'])->passes());
    }
}
