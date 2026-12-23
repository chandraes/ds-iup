<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StarSenderFailureTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('iup_sparepart_test', DB::connection()->getDatabaseName());
        // Port tertutup: curl langsung gagal dan tidak ada pesan yang keluar.
        putenv('https_proxy=http://127.0.0.1:9');
    }

    protected function tearDown(): void
    {
        putenv('https_proxy');
        parent::tearDown();
    }

    public function test_saved_transaction_reports_success_when_starsender_is_down(): void
    {
        DB::table('rekenings')->insert(['untuk' => 'kas-besar-ppn', 'bank' => 'Uji', 'no_rek' => '1', 'nama_rek' => 'Uji']);
        DB::table('group_was')->insert(['untuk' => 'kas-besar-ppn', 'nama_group' => 'Uji']);
        $user = User::create(['username' => 'uji', 'name' => 'Uji', 'role' => 'admin', 'email' => 'uji@example.test', 'password' => 'rahasia-uji']);

        $this->actingAs($user)
            ->post(route('form-lain.masuk.store'), ['uraian' => 'uji', 'nominal' => '10.000', 'ppn_kas' => '1'])
            ->assertSessionHas('success')
            ->assertSessionMissing('error');

        $this->assertDatabaseCount('kas_besars', 1);
        $this->assertDatabaseHas('pesan_was', ['tujuan' => 'Uji', 'status' => 0]);
    }
}
