<?php

namespace Tests\Feature;

use App\Models\GroupWa;
use App\Models\PesanWa;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use DatabaseTransactions;

    private GroupWa $group;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('iup_sparepart_test', DB::connection()->getDatabaseName());
        Http::preventStrayRequests();
        config(['ds-notification.queue' => false, 'ds-notification.starsender.key' => 'fake', 'ds-notification.telegram.token' => '123:fake']);

        DB::table('rekenings')->insert(['untuk' => 'kas-besar-ppn', 'bank' => 'Uji', 'no_rek' => '1', 'nama_rek' => 'Uji']);
        $this->group = GroupWa::create(['untuk' => 'kas-besar-ppn', 'nama_group' => 'kas@g.us', 'group_id' => 'KAS', 'telegram_chat_id' => -42, 'telegram_title' => 'Kas Telegram']);
        $this->actingAs($this->user('admin'));
    }

    private function user(string $role): User
    {
        return User::create(['username' => 'uji-'.$role, 'name' => 'Uji', 'role' => $role, 'email' => $role.'@example.test', 'password' => 'rahasia-uji']);
    }

    private function storeCash(): void
    {
        $this->post(route('form-lain.masuk.store'), ['uraian' => 'uji', 'nominal' => '10.000', 'ppn_kas' => '1'])
            ->assertSessionHas('success')
            ->assertSessionMissing('error');
        $this->assertDatabaseCount('kas_besars', 1);
    }

    public function test_group_uses_whatsapp_until_telegram_is_chosen(): void
    {
        Http::fake(['api.starsender.online/api/send' => Http::response(['success' => true])]);

        $this->storeCash();

        $message = PesanWa::sole();
        $this->assertSame(['sent', null, 1], [$message->whatsapp_state, $message->telegram_state, (int) $message->status]);
        Http::assertSentCount(1);
    }

    public function test_group_can_use_both_channels(): void
    {
        $this->group->update(['notification_mode' => 'both']);
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 7, 'chat' => ['id' => -42]]]),
            'api.starsender.online/api/send' => Http::response(['success' => true]),
        ]);

        $this->storeCash();

        $message = PesanWa::sole();
        $this->assertSame(['sent', 'sent'], [$message->whatsapp_state, $message->telegram_state]);
        Http::assertSentCount(2);
    }

    public function test_customer_number_stays_on_whatsapp_when_groups_use_telegram(): void
    {
        $this->group->update(['notification_mode' => 'telegram']);
        Http::fake(['api.starsender.online/api/send' => Http::response(['success' => true])]);

        (new GroupWa)->sendWa('081200000000', 'Terima kasih');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request['to'] === '081200000000');
    }

    public function test_saved_transaction_reports_success_when_every_provider_is_down(): void
    {
        $this->group->update(['notification_mode' => 'both']);
        Http::fake(fn () => Http::failedConnection());

        $this->storeCash();

        $this->assertSame(0, (int) PesanWa::sole()->status);
    }

    public function test_saved_transaction_reports_success_when_starsender_returns_garbage(): void
    {
        Http::fake(['api.starsender.online/api/send' => Http::response('<html>', 502)]);

        $this->storeCash();

        $this->assertSame(0, (int) PesanWa::sole()->status);
    }

    public function test_documents_are_sent_as_media_to_personal_whatsapp(): void
    {
        Http::fake(['api.starsender.online/api/send' => Http::response(['success' => true])]);
        $id = DB::table('dokumen_data')->insertGetId(['jenis_dokumen' => 1, 'nama' => 'Kontrak Uji', 'file' => 'files/uji.pdf']);

        foreach (['dokumen.kontrak-tambang', 'dokumen.kontrak-vendor', 'dokumen.sph', 'company-profile'] as $menu) {
            $this->post(route($menu.'.kirim-wa', $id), ['tujuan' => '0812-0000-0000'])->assertSessionHas('success');
        }

        Http::assertSentCount(4);
        Http::assertSent(fn (Request $request): bool => $request['to'] === '081200000000' && $request['messageType'] === 'media' && $request['file'] === url('files/uji.pdf'));
    }

    public function test_settings_and_history_are_for_administrators_only(): void
    {
        Http::fake(['api.starsender.online/api/whatsapp/groups' => Http::response(['success' => true, 'data' => ['groups' => []]])]);

        $this->get(route('pengaturan'))->assertOk()->assertSee(route('pengaturan.wa'))->assertSee(route('pengaturan.histori-pesan'));
        $this->get(route('pengaturan.wa'))->assertOk()->assertSee('Kas Besar Ppn');
        $this->get(route('pengaturan.wa.edit', $this->group->id))->assertOk();
        $this->get(route('pengaturan.histori-pesan'))->assertOk();

        $this->actingAs($this->user('user'));
        $this->get(route('pengaturan.wa'))->assertForbidden();
        $this->get(route('pengaturan.histori-pesan'))->assertForbidden();
        $this->patchJson(route('pengaturan.wa.mode', $this->group->id), ['mode' => 'off', 'previous' => 'whatsapp'])->assertForbidden();
    }
}
