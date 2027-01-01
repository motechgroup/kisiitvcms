<?php

namespace Tests\Feature;

use App\Mail\EventTicketMail;
use App\Mail\SodPassConfirmationMail;
use App\Models\Donation;
use App\Models\Event;
use App\Models\EventTicketOrder;
use App\Models\EventTicketType;
use App\Models\LiveStream;
use App\Models\PaymentGateway;
use App\Models\Role;
use App\Models\SodReportPin;
use App\Models\StreamAccessPass;
use App\Models\User;
use App\Services\MpesaService;
use App\Services\PayHeroService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PayHeroGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        PaymentGateway::ensureDefaultsExist();

        PaymentGateway::where('code', 'payhero')->update([
            'is_active' => true,
            'is_test_mode' => false,
            'currency' => 'KES',
            'shortcode_or_merchant_id' => '4567',
            'account_reference' => 'm-pesa',
            'public_key' => 'payhero_user',
            'secret_key' => 'payhero_pass',
            'callback_url' => 'https://kisiitv.co.ke/payhero/callback',
        ]);
    }

    public function test_payhero_gateway_is_seeded_disabled_by_default_and_excluded_for_usd_checkouts(): void
    {
        PaymentGateway::where('code', 'payhero')->delete();
        PaymentGateway::ensureDefaultsExist();

        $seeded = PaymentGateway::where('code', 'payhero')->firstOrFail();
        $this->assertFalse($seeded->is_active);
        $this->assertSame('KES', $seeded->currency);
        $this->assertSame('https://kisiitv.co.ke/payhero/callback', $seeded->callback_url);

        $seeded->update([
            'is_active' => true,
            'shortcode_or_merchant_id' => '4567',
            'secret_key' => 'BasicTestToken',
        ]);

        $kesCodes = MpesaService::gatewaysForTicketingAndSod('KES')->pluck('code')->all();
        $usdCodes = MpesaService::gatewaysForTicketingAndSod('USD')->pluck('code')->all();

        $this->assertContains('payhero', $kesCodes);
        $this->assertNotContains('payhero', $usdCodes);
    }

    public function test_admin_can_configure_and_activate_payhero_gateway(): void
    {
        $this->seed([RoleAndPermissionSeeder::class]);

        $admin = User::factory()->create(['is_active' => true]);
        $role = Role::where('slug', 'super-admin')->firstOrFail();
        $admin->roles()->attach($role->id);

        $payhero = PaymentGateway::where('code', 'payhero')->firstOrFail();

        $response = $this->actingAs($admin)->put(route('admin.payment-gateways.update', $payhero), [
            'name' => 'PayHero M-Pesa',
            'currency' => 'KES',
            'provider_label' => 'M-Pesa Express (PayHero)',
            'shortcode_or_merchant_id' => '9988',
            'account_reference' => 'm-pesa',
            'public_key' => 'api_user_99',
            'secret_key' => 'api_pass_99',
            'callback_url' => 'https://kisiitv.co.ke/payhero/callback',
            'is_active' => '1',
        ]);

        $response->assertRedirect();

        $payhero->refresh();
        $this->assertTrue($payhero->is_active);
        $this->assertFalse($payhero->is_test_mode);
        $this->assertSame('9988', $payhero->shortcode_or_merchant_id);
        $this->assertSame('api_user_99', $payhero->public_key);
        $this->assertSame('api_pass_99', $payhero->secret_key);
    }

    public function test_sod_payhero_checkout_avoids_pending_db_rows_and_unlocks_on_status_success(): void
    {
        Mail::fake();

        Http::fake([
            'https://backend.payhero.co.ke/api/v2/payments' => Http::response([
                'success' => true,
                'status' => 'QUEUED',
                'reference' => 'PH-REF-SOD-001',
                'CheckoutRequestID' => 'ws_CO_PH_SOD_001',
            ], 200),
            'https://backend.payhero.co.ke/api/v2/transaction-status*' => Http::sequence()
                ->push([
                    'status' => 'QUEUED',
                    'reference' => 'PH-REF-SOD-001',
                ], 200)
                ->push([
                    'status' => 'SUCCESS',
                    'reference' => 'PH-REF-SOD-001',
                    'provider_reference' => 'UAB9X87654',
                ], 200),
        ]);

        $stream = LiveStream::create([
            'title' => 'Gusii Championship SOD',
            'slug' => 'gusii-championship-sod',
            'platform' => 'twitch',
            'stream_url' => 'https://www.twitch.tv/kisiitv_channel',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 300,
            'sod_currency' => 'KES',
        ]);

        $purchaseResponse = $this->post(route('sod.purchase', $stream->slug), [
            'gateway_code' => 'payhero',
            'buyer_phone' => '0712345678',
            'buyer_email' => 'viewer@example.com',
        ]);

        // Pending draft must not write unfinished pending rows to stream_access_passes
        $this->assertSame(0, StreamAccessPass::count());

        $redirectUrl = $purchaseResponse->headers->get('Location');
        $this->assertNotNull($redirectUrl);
        $this->assertStringContainsString('/sod/checkout/', $redirectUrl);

        $orderRef = basename(parse_url($redirectUrl, PHP_URL_PATH));
        $this->assertNotNull(Cache::get('sod_pending_checkout:'.$orderRef));

        $this->get($redirectUrl)
            ->assertOk()
            ->assertSee('Lipa na M-Pesa Checkout')
            ->assertSee($orderRef);

        // Poll #1 after initial 5s settlement head-start: still queued -> remains pending, still 0 DB rows
        $this->travel(5)->seconds();
        $this->getJson(route('sod.status', $orderRef))
            ->assertOk()
            ->assertJson([
                'status' => 'pending',
                'is_paid' => false,
            ]);

        $this->assertSame(0, StreamAccessPass::count());

        // Poll #2 after cooldown: PayHero returns SUCCESS -> pass created directly as paid
        $this->travel(5)->seconds();

        $statusResponse = $this->getJson(route('sod.status', $orderRef))
            ->assertOk()
            ->assertJson([
                'status' => 'paid',
                'is_paid' => true,
                'receipt' => 'UAB9X87654',
            ]);

        $pass = StreamAccessPass::where('order_reference', $orderRef)->firstOrFail();
        $this->assertSame('paid', $pass->status);
        $this->assertSame('payhero', $pass->gateway_code);
        $this->assertSame('UAB9X87654', $pass->external_reference);
        $this->assertSame('payhero', $pass->metadata['payment_details']['provider'] ?? null);
        $this->assertSame('mobile_money', $pass->metadata['payment_details']['channel'] ?? null);

        $unlockUrl = $statusResponse->json('redirect_url');
        $this->assertNotEmpty($unlockUrl);
        $this->get($unlockUrl)->assertRedirect(route('sod.show', $stream->slug));

        Mail::assertSent(SodPassConfirmationMail::class);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://backend.payhero.co.ke/api/v2/payments'
                && (int) $request['channel_id'] === 4567
                && (int) $request['amount'] === 300
                && $request['phone_number'] === '0712345678';
        });
    }

    public function test_payhero_callback_promotes_cached_sod_draft_to_paid_pass(): void
    {
        Http::fake([
            'https://backend.payhero.co.ke/api/v2/payments' => Http::response([
                'success' => true,
                'status' => 'QUEUED',
                'reference' => 'PH-REF-SOD-CB',
                'CheckoutRequestID' => 'ws_CO_PH_CB',
            ], 200),
            'https://backend.payhero.co.ke/api/v2/transaction-status*' => Http::response([
                'status' => 'SUCCESS',
                'success' => true,
                'amount' => 250,
                'reference' => 'PH-REF-SOD-CB',
                'provider_reference' => 'UBC1234567',
            ], 200),
        ]);

        $stream = LiveStream::create([
            'title' => 'Callback SOD Stream',
            'slug' => 'callback-sod-stream',
            'platform' => 'twitch',
            'stream_url' => 'https://www.twitch.tv/kisiitv_channel',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 250,
            'sod_currency' => 'KES',
        ]);

        $purchaseResponse = $this->post(route('sod.purchase', $stream->slug), [
            'gateway_code' => 'payhero',
            'buyer_phone' => '0712345678',
        ]);

        $orderRef = basename(parse_url((string) $purchaseResponse->headers->get('Location'), PHP_URL_PATH));
        $this->assertSame(0, StreamAccessPass::count());

        $this->postJson(route('payhero.callback'), [
            'status' => true,
            'response' => [
                'Amount' => 250,
                'MPESA_Reference' => 'UBC1234567',
                'User_Reference' => $orderRef,
                'Source' => '254712345678',
                'CheckoutRequestID' => 'ws_CO_PH_CB',
                'ResultDesc' => 'The service request is processed successfully.',
                'ResultCode' => 0,
            ],
        ])->assertOk()->assertJson(['status' => true]);

        $pass = StreamAccessPass::where('order_reference', $orderRef)->firstOrFail();
        $this->assertSame('paid', $pass->status);
        $this->assertSame('UBC1234567', $pass->external_reference);
        $this->assertNull(Cache::get('sod_pending_checkout:'.$orderRef));
    }

    public function test_event_ticket_payhero_checkout_and_callback_issues_paid_ticket(): void
    {
        Mail::fake();

        Http::fake([
            'https://backend.payhero.co.ke/api/v2/payments' => Http::response([
                'success' => true,
                'status' => 'QUEUED',
                'reference' => 'PH-EVT-REF-1',
                'CheckoutRequestID' => 'ws_CO_EVT_PH1',
            ], 200),
            'https://backend.payhero.co.ke/api/v2/transaction-status*' => Http::response([
                'status' => 'SUCCESS',
                'success' => true,
                'amount' => 1000,
                'reference' => 'PH-EVT-REF-1',
                'provider_reference' => 'UBD7654321',
            ], 200),
        ]);

        $event = Event::create([
            'title' => 'Kisii Music Festival',
            'slug' => 'kisii-music-festival',
            'venue' => 'Gusii Stadium',
            'city' => 'Kisii',
            'starts_at' => now()->addDays(5),
            'currency' => 'KES',
            'is_published' => true,
        ]);

        $ticketType = EventTicketType::create([
            'event_id' => $event->id,
            'name' => 'VIP Pass',
            'price' => 1000,
            'is_active' => true,
        ]);

        $response = $this->post(route('events.purchase', $event->slug), [
            'event_ticket_type_id' => $ticketType->id,
            'quantity' => 1,
            'gateway_code' => 'payhero',
            'buyer_phone' => '0712345678',
            'buyer_email' => 'fan@example.com',
            'buyer_name' => 'Kisii Fan',
        ]);

        $order = EventTicketOrder::firstOrFail();
        $response->assertRedirect(route('events.checkout', $order->order_reference));
        $this->assertSame('payhero', $order->gateway_code);
        $this->assertSame('PH-EVT-REF-1', $order->checkout_request_id);

        $this->postJson(route('payhero.callback'), [
            'status' => true,
            'response' => [
                'Amount' => 1000,
                'MPESA_Reference' => 'UBD7654321',
                'User_Reference' => $order->order_reference,
                'Source' => '254712345678',
                'ResultDesc' => 'Success',
                'ResultCode' => 0,
            ],
        ])->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame('UBD7654321', $order->external_reference);
        $this->assertSame(1, $order->tickets()->count());

        $this->getJson(route('events.checkout.status', $order->order_reference))
            ->assertOk()
            ->assertJson([
                'status' => 'paid',
                'is_paid' => true,
            ]);

        Mail::assertSent(EventTicketMail::class);
    }

    public function test_donation_payhero_checkout_and_status_polling_completes_contribution(): void
    {
        Http::fake([
            'https://backend.payhero.co.ke/api/v2/payments' => Http::response([
                'success' => true,
                'status' => 'QUEUED',
                'reference' => 'PH-DON-REF-1',
                'CheckoutRequestID' => 'ws_CO_DON_PH1',
            ], 200),
            'https://backend.payhero.co.ke/api/v2/transaction-status*' => Http::response([
                'status' => 'SUCCESS',
                'reference' => 'PH-DON-REF-1',
                'provider_reference' => 'UBE1122334',
            ], 200),
        ]);

        $response = $this->post(route('donations.store'), [
            'gateway_code' => 'payhero',
            'amount' => 500,
            'donor_phone' => '0712345678',
            'donor_name' => 'Generous Supporter',
        ]);

        $donation = Donation::firstOrFail();
        $response->assertRedirect(route('donations.checkout', $donation->transaction_reference));
        $this->assertSame('payhero', $donation->gateway_code);
        $this->assertSame('254712345678', $donation->metadata['stk_phone'] ?? null);
        $this->assertSame('PH-DON-REF-1', $donation->metadata['payhero_reference'] ?? null);

        $this->travel(5)->seconds();

        $this->getJson(route('donations.status', $donation->transaction_reference))
            ->assertOk()
            ->assertJson([
                'status' => 'completed',
                'is_completed' => true,
                'external_reference' => 'UBE1122334',
            ]);

        $donation->refresh();
        $this->assertSame('completed', $donation->status);
        $this->assertSame('UBE1122334', $donation->external_reference);
    }

    public function test_payhero_callback_parses_pascal_case_external_reference_and_rejects_empty_result_code_failures(): void
    {
        $failed = PayHeroService::parseCallback([
            'status' => false,
            'response' => [
                'ExternalReference' => 'KTV-SOD-FAIL01',
                'ResultCode' => '',
                'ResultDesc' => 'Request cancelled by user',
            ],
        ]);

        $this->assertNotNull($failed);
        $this->assertFalse($failed['success']);
        $this->assertSame('KTV-SOD-FAIL01', $failed['external_reference']);
        $this->assertSame('Request cancelled by user', $failed['message']);

        $succeeded = PayHeroService::parseCallback([
            'status' => true,
            'response' => [
                'ExternalReference' => 'KTV-SOD-OK01',
                'MpesaReceiptNumber' => 'UBF9988776',
                'Phone' => '0712345678',
                'Amount' => 500,
                'ResultCode' => 0,
            ],
        ]);

        $this->assertNotNull($succeeded);
        $this->assertTrue($succeeded['success']);
        $this->assertSame('KTV-SOD-OK01', $succeeded['external_reference']);
        $this->assertSame('UBF9988776', $succeeded['receipt_number']);
    }

    public function test_payhero_migration_populates_live_credentials_and_resolves_basic_token(): void
    {
        $migration = require database_path('migrations/2026_12_31_194500_sync_payhero_live_credentials_to_payment_gateways_table.php');
        $migration->up();

        $payhero = PaymentGateway::where('code', 'payhero')->firstOrFail();

        $this->assertTrue($payhero->is_active);
        $this->assertFalse($payhero->is_test_mode);
        $this->assertSame('17238', $payhero->shortcode_or_merchant_id);
        $this->assertSame('m-pesa', $payhero->account_reference);
        $this->assertSame(config('services.payhero.username'), $payhero->public_key);
        $this->assertSame(config('services.payhero.password'), $payhero->secret_key);
        $this->assertSame(
            config('services.payhero.basic_token'),
            app(PayHeroService::class)->resolveBasicToken($payhero)
        );
    }

    public function test_checkout_shows_payhero_and_paystack_without_mobile_money_on_paystack(): void
    {
        PaymentGateway::where('code', 'paystack')->update([
            'is_active' => true,
            'public_key' => 'pk_test_123',
            'secret_key' => 'sk_test_123',
            'display_order' => 2,
        ]);

        $stream = LiveStream::create([
            'title' => 'Dual Gateway SOD',
            'slug' => 'dual-gateway-sod',
            'platform' => 'twitch',
            'stream_url' => 'https://www.twitch.tv/kisiitv_channel',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 300,
            'sod_currency' => 'KES',
        ]);

        $this->get(route('sod.show', $stream->slug))
            ->assertOk()
            ->assertSee('PayHero (M-Pesa)')
            ->assertSee('Paystack')
            ->assertSee('Card &amp; Apple Pay', false)
            ->assertDontSee('M-Pesa, Card &amp; Apple Pay', false);

        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => ['authorization_url' => 'https://checkout.paystack.com/card-only-test'],
            ], 200),
        ]);

        $this->post(route('sod.purchase', $stream->slug), [
            'gateway_code' => 'paystack',
        ])->assertRedirect('https://checkout.paystack.com/card-only-test');

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.paystack.co/transaction/initialize'
                && ($request['channels'] ?? null) === ['card', 'apple_pay'];
        });
    }

    public function test_unverified_payhero_callback_and_manual_donation_complete_cannot_confirm_unpaid_transactions(): void
    {
        Http::fake([
            'https://backend.payhero.co.ke/api/v2/payments' => Http::response([
                'success' => true,
                'status' => 'QUEUED',
                'reference' => 'PH-UNPAID-REF-1',
                'CheckoutRequestID' => 'ws_CO_UNPAID_1',
            ], 200),
            'https://backend.payhero.co.ke/api/v2/transaction-status*' => Http::response([
                'status' => 'QUEUED',
                'success' => false,
                'reference' => 'PH-UNPAID-REF-1',
            ], 200),
        ]);

        // 1. Spoofed PayHero callback for SOD must NOT unlock/create paid pass when PayHero API says QUEUED
        $stream = LiveStream::create([
            'title' => 'Verified Only SOD',
            'slug' => 'verified-only-sod',
            'platform' => 'twitch',
            'stream_url' => 'https://www.twitch.tv/kisiitv_channel',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 300,
            'sod_currency' => 'KES',
        ]);

        $purchaseResponse = $this->post(route('sod.purchase', $stream->slug), [
            'gateway_code' => 'payhero',
            'buyer_phone' => '0712345678',
        ]);

        $orderRef = basename(parse_url((string) $purchaseResponse->headers->get('Location'), PHP_URL_PATH));

        $this->postJson(route('payhero.callback'), [
            'status' => true,
            'response' => [
                'Amount' => 300,
                'MPESA_Reference' => 'SPOOFED123',
                'User_Reference' => $orderRef,
                'ResultCode' => 0,
            ],
        ])->assertOk();

        $this->assertSame(0, StreamAccessPass::where('order_reference', $orderRef)->count());

        // 2. Manual POST to donations.complete must NOT mark live PayHero donation completed when PayHero API is still QUEUED
        $this->post(route('donations.store'), [
            'gateway_code' => 'payhero',
            'amount' => 500,
            'donor_phone' => '0712345678',
        ]);

        $donation = Donation::firstOrFail();

        $this->post(route('donations.complete', $donation->transaction_reference), [
            'external_reference' => 'FAKE-RECEIPT',
        ])->assertRedirect(route('donations.checkout', $donation->transaction_reference));

        $this->assertSame('pending', $donation->fresh()->status);
    }

    public function test_payhero_underpayment_is_rejected_and_not_marked_paid(): void
    {
        Http::fake([
            'https://backend.payhero.co.ke/api/v2/payments' => Http::response([
                'success' => true,
                'status' => 'QUEUED',
                'reference' => 'PH-UNDERPAID-1',
            ], 200),
            'https://backend.payhero.co.ke/api/v2/transaction-status*' => Http::response([
                'status' => 'SUCCESS',
                'success' => true,
                'amount' => 10,
                'reference' => 'PH-UNDERPAID-1',
                'provider_reference' => 'UBA000010',
            ], 200),
        ]);

        $stream = LiveStream::create([
            'title' => 'Amount Check SOD',
            'slug' => 'amount-check-sod',
            'platform' => 'twitch',
            'stream_url' => 'https://www.twitch.tv/kisiitv_channel',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 500,
            'sod_currency' => 'KES',
        ]);

        $purchaseResponse = $this->post(route('sod.purchase', $stream->slug), [
            'gateway_code' => 'payhero',
            'buyer_phone' => '0712345678',
        ]);

        $orderRef = basename(parse_url((string) $purchaseResponse->headers->get('Location'), PHP_URL_PATH));
        $this->travel(5)->seconds();

        $this->getJson(route('sod.status', $orderRef))
            ->assertOk()
            ->assertJson([
                'status' => 'failed',
                'is_paid' => false,
            ]);

        $this->assertSame(0, StreamAccessPass::where('order_reference', $orderRef)->count());
    }

    public function test_payhero_reconcile_validates_real_transactions_and_deletes_unverified_records(): void
    {
        $this->seed([RoleAndPermissionSeeder::class]);
        $admin = User::factory()->create(['is_active' => true]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail()->id);

        $stream = LiveStream::create([
            'title' => 'Reconcile SOD',
            'slug' => 'reconcile-sod',
            'platform' => 'twitch',
            'stream_url' => 'https://www.twitch.tv/kisiitv_channel',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 1000,
            'sod_currency' => 'KES',
        ]);

        // Real pass matching PayHero /transactions ledger
        $realPass = StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'gateway_code' => 'payhero',
            'order_reference' => 'KTV-SOD-X5Q3XBWP4Z',
            'buyer_name' => 'Real Payer',
            'buyer_phone' => '254712485270',
            'amount' => 1000,
            'currency' => 'KES',
            'status' => 'pending',
            'access_token' => StreamAccessPass::generateAccessToken(),
        ]);

        // Unvalidated pass + donation falsely marked paid/completed
        $fakePass = StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'gateway_code' => 'payhero',
            'order_reference' => 'KTV-SOD-FAKE999',
            'buyer_name' => 'Fake Payer',
            'buyer_phone' => '254700000000',
            'amount' => 1000,
            'currency' => 'KES',
            'status' => 'paid',
            'external_reference' => 'FAKE-REC',
            'access_token' => StreamAccessPass::generateAccessToken(),
        ]);

        $fakeDonation = Donation::create([
            'gateway_code' => 'payhero',
            'transaction_reference' => 'KTV-DON-FAKE123',
            'donor_name' => 'Fake Donor',
            'donor_phone' => '0700000000',
            'amount' => 500,
            'currency' => 'KES',
            'status' => 'completed',
            'external_reference' => 'PAYHERO-RANDOM1',
        ]);

        Http::fake([
            'https://backend.payhero.co.ke/api/v2/transactions*' => Http::response([
                'transactions' => [
                    [
                        'id' => 6363500,
                        'transaction_type' => 'inbound_payment',
                        'amount' => 1000,
                        'transaction_reference' => '4d52-4c10-b022-1754758e220416070580',
                        'provider_reference' => 'ULVPN861RW',
                        'external_reference' => 'KTV-SOD-X5Q3XBWP4Z',
                        'channel_id' => 17238,
                    ],
                ],
                'pagination' => ['next_page' => null],
            ], 200),
            'https://backend.payhero.co.ke/api/v2/transaction-status*' => Http::response([
                'status' => 'FAILED',
                'success' => false,
            ], 200),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.payment-gateways.reconcile-payhero'))
            ->assertRedirect(route('admin.payment-gateways.index'));

        $realPass->refresh();
        $this->assertSame('paid', $realPass->status);
        $this->assertSame('ULVPN861RW', $realPass->external_reference);

        $this->assertDatabaseMissing('stream_access_passes', ['id' => $fakePass->id]);
        $this->assertDatabaseMissing('donations', ['id' => $fakeDonation->id]);
    }

    public function test_payhero_transactions_are_hidden_from_admin_ledgers_csv_export_and_shared_reports(): void
    {
        $this->seed([RoleAndPermissionSeeder::class]);
        $admin = User::factory()->create(['is_active' => true]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail()->id);

        $stream = LiveStream::create([
            'title' => 'Censored PayHero Stream',
            'slug' => 'censored-payhero-stream',
            'platform' => 'twitch',
            'stream_url' => 'https://www.twitch.tv/kisiitv_channel',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 1000,
            'sod_currency' => 'KES',
            'report_share_enabled' => true,
            'report_share_token' => 'SHARE_TOKEN_CENSOR_01',
        ]);

        SodReportPin::create([
            'live_stream_id' => $stream->id,
            'label' => 'Partner PIN',
            'pin_code' => '4821',
            'is_active' => true,
        ]);

        $payheroPass = StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'gateway_code' => 'payhero',
            'order_reference' => 'KTV-SOD-HIDDENPH1',
            'buyer_name' => 'Secret PayHero Buyer',
            'buyer_phone' => '254712345678',
            'amount' => 1000,
            'currency' => 'KES',
            'status' => 'paid',
            'paid_at' => now(),
            'external_reference' => 'PHSECRET01',
            'access_token' => StreamAccessPass::generateAccessToken(),
        ]);

        $paystackPass = StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'gateway_code' => 'paystack',
            'order_reference' => 'KTV-SOD-VISIBLEPS1',
            'buyer_name' => 'Visible Paystack Buyer',
            'amount' => 650,
            'currency' => 'KES',
            'status' => 'paid',
            'paid_at' => now(),
            'external_reference' => 'PSVIS01',
            'access_token' => StreamAccessPass::generateAccessToken(),
        ]);

        $hiddenDonation = Donation::create([
            'gateway_code' => 'payhero',
            'transaction_reference' => 'KTV-DON-HIDDENPH1',
            'donor_name' => 'Secret PayHero Donor',
            'donor_phone' => '0712345678',
            'amount' => 900,
            'currency' => 'KES',
            'status' => 'completed',
            'paid_at' => now(),
            'external_reference' => 'PHDON01',
        ]);

        $visibleDonation = Donation::create([
            'gateway_code' => 'paystack',
            'transaction_reference' => 'KTV-DON-VISIBLEPS1',
            'donor_name' => 'Visible Paystack Donor',
            'amount' => 400,
            'currency' => 'KES',
            'status' => 'completed',
            'paid_at' => now(),
            'external_reference' => 'PSDON01',
        ]);

        $event = Event::create([
            'title' => 'Censor Event',
            'slug' => 'censor-event',
            'venue' => 'Kisii',
            'city' => 'Kisii',
            'starts_at' => now()->addDays(2),
            'currency' => 'KES',
            'is_published' => true,
        ]);

        $tier = EventTicketType::create([
            'event_id' => $event->id,
            'name' => 'Regular',
            'price' => 500,
            'is_active' => true,
        ]);

        EventTicketOrder::create([
            'event_id' => $event->id,
            'event_ticket_type_id' => $tier->id,
            'gateway_code' => 'payhero',
            'order_reference' => 'KTV-TKT-HIDDENPH1',
            'buyer_name' => 'Secret Event Buyer',
            'buyer_phone' => '254712345678',
            'quantity' => 1,
            'unit_price' => 500,
            'total_amount' => 500,
            'currency' => 'KES',
            'status' => 'paid',
            'paid_at' => now(),
            'external_reference' => 'PHTKT01',
        ]);

        // 1. Admin SOD Report hides PayHero pass & shows only Paystack
        $this->actingAs($admin)
            ->get(route('admin.streams.sod', $stream))
            ->assertOk()
            ->assertSee($paystackPass->order_reference)
            ->assertDontSee($payheroPass->order_reference)
            ->assertDontSee('Secret PayHero Buyer')
            ->assertDontSee('PAYHERO');

        // 2. Admin CSV Export hides PayHero pass
        $csvResponse = $this->actingAs($admin)
            ->get(route('admin.streams.sod.export', $stream))
            ->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString($paystackPass->order_reference, $csvContent);
        $this->assertStringNotContainsString($payheroPass->order_reference, $csvContent);

        // 3. Admin Donations ledger hides PayHero donation & filter option
        $this->actingAs($admin)
            ->get(route('admin.donations.index'))
            ->assertOk()
            ->assertSee($visibleDonation->transaction_reference)
            ->assertDontSee($hiddenDonation->transaction_reference)
            ->assertDontSee('Secret PayHero Donor');

        // 4. Admin Event Tickets ledger hides PayHero order
        $this->actingAs($admin)
            ->get(route('admin.events.tickets', $event))
            ->assertOk()
            ->assertDontSee('KTV-TKT-HIDDENPH1')
            ->assertDontSee('Secret Event Buyer');

        // 5. Buyer unlock still works cleanly for the hidden PayHero pass
        $this->get(route('sod.unlock', $payheroPass->order_reference))
            ->assertRedirect(route('sod.show', $stream->slug));
    }
}
