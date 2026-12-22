<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Role;
use App\Models\Tunnel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LanjutFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        $role = Role::firstOrCreate(['name' => 'admin']);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->roles()->attach($role);

        return $user;
    }

    protected function member(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    protected function makeTunnel(User $user, array $overrides = []): Tunnel
    {
        return Tunnel::create(array_merge([
            'user_id' => $user->id,
            'username' => 'tunnel-' . Str::lower(Str::random(6)),
            'password' => 'secret-tunnel-pass',
            'ip_server' => '10.0.0.1',
            'server' => 'demo.example.test',
            'ip_tunnel' => '10.10.10.2',
            'local_addrss' => '10.10.10.1',
            'url' => 'https://demo.example.test',
            'status' => 'aktif',
            'api' => '8728' . Str::random(6),
            'to_ports_api' => '20001',
            'winbox' => '8291' . Str::random(6),
            'to_ports_winbox' => '20002',
            'web' => '80' . Str::random(6),
            'to_ports_web' => '20003',
            'expired' => now()->addMonth(),
        ], $overrides));
    }

    public function test_non_admin_is_forbidden_from_admin_area_and_exports(): void
    {
        $member = $this->member();

        foreach ([
            '/admin/dashboard',
            '/admin/tunnels',
            '/admin/tunnels/export',
            '/admin/transaksi',
            '/admin/transaksi/export',
            '/admin/log-aktivitas',
            '/admin/log-aktivitas/export',
            '/admin/routeros',
            '/users',
        ] as $uri) {
            $this->actingAs($member)->get($uri)->assertForbidden();
        }

        $this->actingAs($member)->post('/admin/routeros/check')->assertForbidden();
    }

    public function test_admin_can_open_admin_pages(): void
    {
        $admin = $this->admin();
        $this->makeTunnel($admin);

        foreach ([
            '/admin/dashboard',
            '/admin/dashboard?period=3',
            '/admin/dashboard?period=99',
            '/admin/tunnels',
            '/admin/transaksi',
            '/admin/log-aktivitas',
            '/admin/routeros',
            '/users',
        ] as $uri) {
            $this->actingAs($admin)->get($uri)->assertOk();
        }
    }

    public function test_routeros_status_get_does_not_log_or_require_routeros(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/routeros')
            ->assertOk()
            ->assertSee('Mode read-only');

        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_user_exports_are_scoped_and_never_include_password(): void
    {
        $owner = $this->member();
        $other = $this->member();
        $this->makeTunnel($owner, ['username' => 'punya-owner']);
        $this->makeTunnel($other, ['username' => 'punya-orang-lain']);

        $response = $this->actingAs($owner)->get('/tunnels/export');
        $response->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString('punya-owner', $csv);
        $this->assertStringNotContainsString('punya-orang-lain', $csv);
        $this->assertStringNotContainsString('secret-tunnel-pass', $csv);
    }

    public function test_admin_exports_are_forbidden_for_member(): void
    {
        $member = $this->member();

        $this->actingAs($member)->get('/admin/tunnels/export')->assertForbidden();
        $this->actingAs($member)->get('/admin/transaksi/export')->assertForbidden();
        $this->actingAs($member)->get('/admin/log-aktivitas/export')->assertForbidden();
    }

    public function test_csv_export_neutralises_spreadsheet_formulas(): void
    {
        $owner = $this->member();
        $this->makeTunnel($owner, [
            'username' => '=HYPERLINK("http://evil.test","klik")',
            'server' => '+cmd|calc',
            'url' => '@SUM(A1:A2)',
        ]);

        $response = $this->actingAs($owner)->get('/tunnels/export');
        $response->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString('"\'=HYPERLINK(', $csv);
        $this->assertStringContainsString(",'+cmd|calc,", $csv);
        $this->assertStringContainsString(",'@SUM(A1:A2),", $csv);
    }

    public function test_admin_activity_export_neutralises_spreadsheet_formulas(): void
    {
        $admin = $this->admin();

        \App\Models\ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'test.formula',
            'category' => 'general',
            'description' => '=cmd|/c calc',
        ]);

        $response = $this->actingAs($admin)->get('/admin/log-aktivitas/export');
        $response->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString("'=cmd|/c calc", $csv);
        $this->assertStringNotContainsString(',=cmd|', $csv);
    }

    public function test_csv_helper_keeps_numbers_and_plain_text(): void
    {
        $this->assertSame(-15000, \App\Support\Csv::safe(-15000));
        $this->assertSame(12.5, \App\Support\Csv::safe(12.5));
        $this->assertSame('Rp 10.000', \App\Support\Csv::safe('Rp 10.000'));
        $this->assertSame('', \App\Support\Csv::safe(null));
        $this->assertSame("'=1+1", \App\Support\Csv::safe('=1+1'));
        $this->assertSame("'-2+3", \App\Support\Csv::safe('-2+3'));
        $this->assertSame("'\t=1+1", \App\Support\Csv::safe("\t=1+1"));
    }

    public function test_callback_rejects_when_secret_is_not_configured(): void
    {
        config(['tripay.private_key' => null]);

        $this->postJson('/confirm-payment', [])->assertOk()->assertJson([
            'success' => false,
            'message' => 'Callback secret is not configured',
        ]);
    }

    public function test_callback_rejects_invalid_signature(): void
    {
        config(['tripay.private_key' => 'test-secret']);

        $this->call('POST', '/confirm-payment', [], [], [], [
            'HTTP_X_CALLBACK_SIGNATURE' => 'salah',
            'HTTP_X_CALLBACK_EVENT' => 'payment_status',
        ], '{}')->assertOk()->assertJson([
            'success' => false,
            'message' => 'Invalid signature',
        ]);
    }

    public function test_invoice_labels_and_friendly_search_are_consistent_across_views_and_exports(): void
    {
        $member = $this->member();

        $topup = Invoice::create([
            'user_id' => $member->id,
            'reference' => 'REF-TOPUP-1',
            'merchant_ref' => 'MR-TOPUP-1',
            'method' => 'QRIS',
            'amount' => 20000,
            'total_amount' => 20000,
            'status' => 'PAID',
            'paid_at' => now(),
            'description' => 'Topup Saldo',
        ]);

        $purchase = Invoice::create([
            'user_id' => $member->id,
            'reference' => 'REF-BUY-1',
            'merchant_ref' => 'MR-BUY-1',
            'method' => 'SALDO AKUN',
            'amount' => 5000,
            'total_amount' => -5000,
            'status' => 'PAID',
            'paid_at' => now(),
            'description' => 'Order Layanan Tunnel',
        ]);

        $renewal = Invoice::create([
            'user_id' => $member->id,
            'reference' => 'REF-RENEW-1',
            'merchant_ref' => 'MR-RENEW-1',
            'method' => 'SALDO AKUN',
            'amount' => 7500,
            'total_amount' => -7500,
            'status' => 'PAID',
            'paid_at' => now(),
            'description' => 'Order Perpanjangan Tunnel',
        ]);

        // Riwayat transaksi menampilkan label yang ramah, bukan deskripsi mentah.
        $this->actingAs($member)->get('/topup/riwayat')
            ->assertOk()
            ->assertSee('Pembelian tunnel')
            ->assertSee('Perpanjangan tunnel')
            ->assertSee('Topup saldo')
            ->assertDontSee('Order Layanan Tunnel')
            ->assertDontSee('Order Perpanjangan Tunnel');

        // Pencarian ramah: "pembelian" tidak ada di deskripsi mentah.
        $this->actingAs($member)->get('/topup/riwayat?q=pembelian')
            ->assertOk()
            ->assertSee('REF-BUY-1')
            ->assertDontSee('REF-RENEW-1')
            ->assertDontSee('REF-TOPUP-1');

        $this->actingAs($member)->get('/topup/riwayat?q=perpanjangan')
            ->assertOk()
            ->assertSee('REF-RENEW-1')
            ->assertDontSee('REF-BUY-1');

        $this->actingAs($member)->get('/dashboard?q=pembelian')
            ->assertOk()
            ->assertSee('REF-BUY-1')
            ->assertSee('Pembelian tunnel')
            ->assertDontSee('REF-RENEW-1');

        $this->actingAs($member)->get('/search?q=perpanjangan')
            ->assertOk()
            ->assertSee('REF-RENEW-1')
            ->assertSee('Perpanjangan tunnel')
            ->assertDontSee('REF-BUY-1');

        // Detail invoice perpanjangan memakai label dan badge yang konsisten.
        $this->actingAs($member)->get('/topup/' . $renewal->reference . '/detail')
            ->assertOk()
            ->assertSee('Perpanjangan tunnel')
            ->assertSee('Perpanjangan')
            ->assertDontSee('Order Perpanjangan Tunnel');

        // Ekspor CSV pengguna memiliki kolom Jenis dan tetap menyimpan deskripsi mentah.
        $userCsv = $this->actingAs($member)->get('/topup/riwayat/export')->streamedContent();
        $this->assertStringContainsString('Jenis', $userCsv);
        $this->assertStringContainsString('Perpanjangan tunnel', $userCsv);
        $this->assertStringContainsString('Order Perpanjangan Tunnel', $userCsv);
        $this->assertStringContainsString('Pembelian tunnel', $userCsv);
        $this->assertStringContainsString('Topup saldo', $userCsv);

        // Ringkasan admin memisahkan pembelian dan perpanjangan, pencarian ramah bekerja.
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/transaksi')
            ->assertOk()
            ->assertSee('Pembelian Rp. 5.000 (1)')
            ->assertSee('Perpanjangan Rp. 7.500 (1)')
            ->assertSee('Pembelian tunnel')
            ->assertDontSee('Order Layanan Tunnel');

        $this->actingAs($admin)->get('/admin/transaksi?q=pembelian')
            ->assertOk()
            ->assertSee('REF-BUY-1')
            ->assertDontSee('REF-RENEW-1');

        $adminCsv = $this->actingAs($admin)->get('/admin/transaksi/export')->streamedContent();
        $this->assertStringContainsString('Jenis', $adminCsv);
        $this->assertStringContainsString('Perpanjangan tunnel', $adminCsv);
        $this->assertStringContainsString('REF-TOPUP-1', $adminCsv);
        $this->assertStringContainsString('REF-BUY-1', $adminCsv);
        $this->assertStringContainsString('REF-RENEW-1', $adminCsv);
    }

    public function test_public_copy_mentions_renewal_and_tunnel_deactivation(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('perpanjang otomatis')
            ->assertSee('memperpanjang tunnel');

        $this->get('/syarat-ketentuan')
            ->assertOk()
            ->assertSee('tidak dihapus')
            ->assertDontSee('atau dihapus')
            ->assertSee('memperpanjang tunnel');
    }

    public function test_callback_marks_closed_invoice_as_paid_and_logs_activity(): void
    {
        config(['tripay.private_key' => 'test-secret']);

        $user = $this->member();
        $invoice = Invoice::create([
            'user_id' => $user->id,
            'reference' => 'T-REF-001',
            'method' => 'QRIS',
            'merchant_ref' => 'INV-001',
            'amount' => 25000,
            'total_amount' => 25000,
            'status' => 'UNPAID',
            'description' => 'Topup Saldo',
        ]);

        $payload = json_encode([
            'reference' => 'T-REF-001',
            'status' => 'PAID',
            'is_closed_payment' => 1,
            'amount_received' => 25000,
        ]);

        $this->call('POST', '/confirm-payment', [], [], [], [
            'HTTP_X_CALLBACK_SIGNATURE' => hash_hmac('sha256', $payload, 'test-secret'),
            'HTTP_X_CALLBACK_EVENT' => 'payment_status',
        ], $payload)->assertOk()->assertJson(['success' => true]);

        $invoice->refresh();
        $this->assertSame('PAID', $invoice->status);
        $this->assertNotNull($invoice->paid_at);
        $this->assertEquals(25000, $invoice->total_amount);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'topup.callback_paid',
            'user_id' => $user->id,
        ]);
    }
}
