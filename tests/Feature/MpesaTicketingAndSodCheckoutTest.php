<?php

namespace Tests\Feature;

use App\Mail\EventTicketMail;
use App\Mail\SodPassConfirmationMail;
use App\Models\Event;
use App\Models\EventTicketOrder;
use App\Models\EventTicketType;
use App\Models\LiveStream;
use App\Models\PaymentGateway;
use App\Models\StreamAccessPass;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MpesaTicketingAndSodCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        // Keep only Paystack active in PaymentGateway (simulating M-Pesa disabled for Donations)
        PaymentGateway::query()->update(['is_active' => false]);

        PaymentGateway::updateOrCreate(
            ['code' => 'paystack'],
            [
                'name' => 'Paystack',
                'provider_label' => 'Paystack',
                'is_active' => true,
                'is_test_mode' => true,
                'currency' => 'KES',
                'display_order' => 1,
            ]
        );

        PaymentGateway::updateOrCreate(
            ['code' => 'mpesa'],
            [
                'name' => 'M-Pesa',
                'provider_label' => 'M-Pesa',
                'is_active' => true,
                'is_test_mode' => false,
                'currency' => 'KES',
                'display_order' => 2,
            ]
        );
    }

    public function test_disabling_mpesa_in_admin_hides_it_from_sod_ticketing_and_donation_checkouts(): void
    {
        $event = Event::create([
            'title' => 'Kisii Music Night',
            'slug' => 'kisii-music-night',
            'venue' => 'Kisii Stadium',
            'city' => 'Kisii',
            'starts_at' => now()->addDays(5),
            'currency' => 'KES',
            'is_published' => true,
        ]);

        EventTicketType::create([
            'event_id' => $event->id,
            'name' => 'Regular',
            'price' => 500,
            'is_active' => true,
        ]);

        $stream = LiveStream::create([
            'title' => 'Exclusive Concert SOD',
            'slug' => 'exclusive-concert-sod',
            'platform' => 'twitch',
            'stream_url' => 'https://www.twitch.tv/kisiitv_channel',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 300,
            'sod_currency' => 'KES',
        ]);

        // When enabled in Admin, M-Pesa shows on Events, SOD (KES), and Donations
        $this->get(route('events.show', $event->slug))
            ->assertOk()
            ->assertSee('value="mpesa"', false);

        $this->get(route('sod.show', $stream->slug))
            ->assertOk()
            ->assertSee('value="mpesa" x-model="gateway"', false);

        $this->get(route('donations.index'))
            ->assertOk()
            ->assertSee('value="mpesa"', false);

        // When Admin disables M-Pesa in Payment Gateways, it must NOT show on any checkout page
        PaymentGateway::where('code', 'mpesa')->firstOrFail()->update(['is_active' => false]);

        $this->get(route('events.show', $event->slug))
            ->assertOk()
            ->assertDontSee('value="mpesa"', false);

        $this->get(route('sod.show', $stream->slug))
            ->assertOk()
            ->assertDontSee('value="mpesa" x-model="gateway"', false);

        $this->get(route('donations.index'))
            ->assertOk()
            ->assertDontSee('value="mpesa"', false);

        // Forcing gateway_code=mpesa server-side while disabled falls back to active Paystack
        $paystack = PaymentGateway::where('code', 'paystack')->firstOrFail();
        $paystack->update(['secret_key' => 'sk_test_no_mpesa_fallback_123']);

        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => ['authorization_url' => 'https://checkout.paystack.com/no-mpesa-fallback'],
            ], 200),
        ]);

        $this->post(route('sod.purchase', $stream->slug), [
            'buyer_name' => 'Fallback Tester',
            'buyer_email' => 'fallback@example.com',
            'gateway_code' => 'mpesa',
        ])->assertRedirect('https://checkout.paystack.com/no-mpesa-fallback');

        $this->assertDatabaseCount('stream_access_passes', 0);

        Http::assertSent(function ($request) use ($stream): bool {
            return $request->url() === 'https://api.paystack.co/transaction/initialize'
                && ($request['email'] ?? null) === 'fallback@example.com'
                && (int) ($request['metadata']['live_stream_id'] ?? 0) === $stream->id;
        });
    }

    public function test_ticketing_mpesa_stk_push_and_daraja_callback_fulfill_order(): void
    {
        Mail::fake();

        Http::fake([
            'https://api.safaricom.co.ke/oauth/v1/generate*' => Http::response([
                'access_token' => 'test_daraja_token_123',
                'expires_in' => '3599',
            ], 200),
            'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest' => Http::response([
                'MerchantRequestID' => 'MR-TICKET-001',
                'CheckoutRequestID' => 'ws_CO_TICKET_123456',
                'ResponseCode' => '0',
                'ResponseDescription' => 'Success. Request accepted for processing',
                'CustomerMessage' => 'Success. Request accepted for processing',
            ], 200),
        ]);

        $event = Event::create([
            'title' => 'Omogusii Cultural Gala',
            'slug' => 'omogusii-cultural-gala',
            'venue' => 'Kisii Sports Club',
            'city' => 'Kisii',
            'starts_at' => now()->addDays(4),
            'currency' => 'KES',
            'is_published' => true,
        ]);

        $tier = EventTicketType::create([
            'event_id' => $event->id,
            'name' => 'VIP',
            'price' => 1500,
            'is_active' => true,
        ]);

        $response = $this->post(route('events.purchase', $event->slug), [
            'event_ticket_type_id' => $tier->id,
            'quantity' => 2,
            'buyer_name' => 'Grace Moraa',
            'buyer_phone' => '0712345678',
            'buyer_email' => 'grace@example.com',
            'gateway_code' => 'mpesa',
        ]);

        $order = EventTicketOrder::firstOrFail();
        $response->assertRedirect(route('events.checkout', $order->order_reference));

        $this->assertSame('mpesa', $order->gateway_code);
        $this->assertSame('pending', $order->status);
        $this->assertSame('ws_CO_TICKET_123456', $order->checkout_request_id);

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), '/mpesa/stkpush/v1/processrequest')
                && (string) $request['BusinessShortCode'] === '3573723'
                && (int) $request['Amount'] === 3000
                && $request['PhoneNumber'] === '254712345678';
        });

        // Checkout page renders live M-Pesa waiting state (no manual bypass button)
        $this->get(route('events.checkout', $order->order_reference))
            ->assertOk()
            ->assertSee('Lipa na M-Pesa Checkout')
            ->assertDontSee('Confirm Payment &amp; Issue Ticket', false);

        // Safaricom Daraja callback arrives
        $this->postJson(route('mpesa.checkout.callback'), [
            'Body' => [
                'stkCallback' => [
                    'MerchantRequestID' => 'MR-TICKET-001',
                    'CheckoutRequestID' => 'ws_CO_TICKET_123456',
                    'ResultCode' => 0,
                    'ResultDesc' => 'The service request is processed successfully.',
                    'CallbackMetadata' => [
                        'Item' => [
                            ['Name' => 'Amount', 'Value' => 3000],
                            ['Name' => 'MpesaReceiptNumber', 'Value' => 'UBC98K21M4'],
                            ['Name' => 'PhoneNumber', 'Value' => 254712345678],
                        ],
                    ],
                ],
            ],
        ])->assertOk()->assertJson(['ResultCode' => 0]);

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame('UBC98K21M4', $order->external_reference);
        $this->assertCount(2, $order->tickets);

        Mail::assertSent(EventTicketMail::class, 1);

        // Status polling returns paid + redirect to ticket
        $firstTicket = $order->tickets->first();
        $this->getJson(route('events.checkout.status', $order->order_reference))
            ->assertOk()
            ->assertJson([
                'status' => 'paid',
                'is_paid' => true,
                'receipt' => 'UBC98K21M4',
                'redirect_url' => route('tickets.show', $firstTicket->access_token),
            ]);
    }

    public function test_sod_mpesa_stk_push_callback_and_device_bound_unlock(): void
    {
        Mail::fake();

        Http::fake([
            'https://api.safaricom.co.ke/oauth/v1/generate*' => Http::response([
                'access_token' => 'test_daraja_token_sod',
            ], 200),
            'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest' => Http::response([
                'MerchantRequestID' => 'MR-SOD-001',
                'CheckoutRequestID' => 'ws_CO_SOD_987654',
                'ResponseCode' => '0',
                'ResponseDescription' => 'Success. Request accepted for processing',
            ], 200),
        ]);

        $stream = LiveStream::create([
            'title' => 'Omogetutu Fest Live',
            'slug' => 'omogetutu-fest-live',
            'platform' => 'twitch',
            'stream_url' => 'https://www.twitch.tv/kisiitv_channel',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 500,
            'sod_currency' => 'KES',
        ]);

        $response = $this->post(route('sod.purchase', $stream->slug), [
            'buyer_name' => 'Brian Omondi',
            'buyer_phone' => '0722111222',
            'buyer_email' => 'brian@example.com',
            'gateway_code' => 'mpesa',
        ]);

        $pass = StreamAccessPass::firstOrFail();
        $response->assertRedirect(route('sod.checkout', $pass->order_reference));
        $this->assertSame('ws_CO_SOD_987654', $pass->checkout_request_id);

        // Cannot unlock before payment is confirmed
        $this->get(route('sod.unlock', $pass->order_reference))
            ->assertRedirect(route('sod.checkout', $pass->order_reference));

        // Safaricom Daraja callback confirms payment
        $this->postJson(route('mpesa.checkout.callback'), [
            'Body' => [
                'stkCallback' => [
                    'MerchantRequestID' => 'MR-SOD-001',
                    'CheckoutRequestID' => 'ws_CO_SOD_987654',
                    'ResultCode' => 0,
                    'ResultDesc' => 'The service request is processed successfully.',
                    'CallbackMetadata' => [
                        'Item' => [
                            ['Name' => 'Amount', 'Value' => 500],
                            ['Name' => 'MpesaReceiptNumber', 'Value' => 'UBS77P10Q2'],
                            ['Name' => 'PhoneNumber', 'Value' => 254722111222],
                        ],
                    ],
                ],
            ],
        ])->assertOk();

        $pass->refresh();
        $this->assertSame('paid', $pass->status);
        $this->assertSame('UBS77P10Q2', $pass->external_reference);
        Mail::assertSent(SodPassConfirmationMail::class, 1);

        // Status polling points to device unlock route
        $this->getJson(route('sod.status', $pass->order_reference))
            ->assertOk()
            ->assertJson([
                'status' => 'paid',
                'is_paid' => true,
                'receipt' => 'UBS77P10Q2',
                'redirect_url' => route('sod.unlock', $pass->order_reference),
            ]);

        // Buyer's browser visits unlock route -> binds device cookie and unlocks stream
        $unlockResponse = $this->get(route('sod.unlock', $pass->order_reference));
        $unlockResponse->assertRedirect(route('sod.show', $stream->slug));
        $unlockResponse->assertCookie(StreamAccessPass::deviceCookieName($stream->id));

        $pass->refresh();
        $this->assertNotNull($pass->device_fingerprint_hash);

        // A second device cannot hijack the unlock link once bound
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];
        $this->get(route('sod.unlock', $pass->order_reference))
            ->assertRedirect(route('sod.show', $stream->slug))
            ->assertSessionHas('error');
    }

    public function test_stk_query_fallback_confirms_and_handles_cancellation(): void
    {
        Http::fake([
            'https://api.safaricom.co.ke/oauth/v1/generate*' => Http::response([
                'access_token' => 'test_daraja_token_query',
            ], 200),
            'https://api.safaricom.co.ke/mpesa/stkpushquery/v1/query' => Http::response([
                'ResultCode' => '1032',
                'ResultDesc' => 'Request cancelled by user',
            ], 200),
        ]);

        $stream = LiveStream::create([
            'title' => 'Query Test SOD',
            'slug' => 'query-test-sod',
            'platform' => 'twitch',
            'stream_url' => 'https://www.twitch.tv/kisiitv_channel',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 200,
            'sod_currency' => 'KES',
        ]);

        $pass = StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'gateway_code' => 'mpesa',
            'order_reference' => StreamAccessPass::generateOrderReference(),
            'checkout_request_id' => 'ws_CO_CANCEL_111',
            'buyer_name' => 'Test Viewer',
            'buyer_phone' => '254712345678',
            'amount' => 200,
            'currency' => 'KES',
            'status' => 'pending',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'metadata' => ['stk_status' => 'sent'],
        ]);

        $this->getJson(route('sod.status', $pass->order_reference))
            ->assertOk()
            ->assertJson([
                'status' => 'failed',
                'is_paid' => false,
                'error' => 'Request cancelled by user',
            ]);
    }

    public function test_stk_query_keeps_polling_when_safaricom_returns_4999_still_under_processing(): void
    {
        Http::fake([
            'https://api.safaricom.co.ke/oauth/v1/generate*' => Http::response([
                'access_token' => 'test_daraja_token_4999',
            ], 200),
            'https://api.safaricom.co.ke/mpesa/stkpushquery/v1/query' => Http::response([
                'ResultCode' => '4999',
                'ResultDesc' => 'The transaction is still under processing',
            ], 200),
        ]);

        $stream = LiveStream::create([
            'title' => 'Processing Test SOD',
            'slug' => 'processing-test-sod',
            'platform' => 'twitch',
            'stream_url' => 'https://www.twitch.tv/kisiitv_channel',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 200,
            'sod_currency' => 'KES',
        ]);

        $pass = StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'gateway_code' => 'mpesa',
            'order_reference' => StreamAccessPass::generateOrderReference(),
            'checkout_request_id' => 'ws_CO_PROCESSING_4999',
            'buyer_name' => 'Test Viewer',
            'buyer_phone' => '254712345678',
            'amount' => 200,
            'currency' => 'KES',
            'status' => 'pending',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'metadata' => ['stk_status' => 'sent'],
        ]);

        $this->getJson(route('sod.status', $pass->order_reference))
            ->assertOk()
            ->assertJson([
                'status' => 'pending',
                'is_paid' => false,
                'error' => null,
            ]);
    }

    public function test_admin_payment_gateway_is_populated_with_live_mpesa_credentials(): void
    {
        $mpesa = PaymentGateway::where('code', 'mpesa')->firstOrFail();

        $this->assertFalse($mpesa->is_test_mode);
        $this->assertSame('3573723', $mpesa->shortcode_or_merchant_id);
        $this->assertSame(config('services.mpesa_checkout.consumer_key'), $mpesa->public_key);
        $this->assertSame(config('services.mpesa_checkout.consumer_secret'), $mpesa->secret_key);
        $this->assertSame(config('services.mpesa_checkout.passkey'), $mpesa->passkey_or_webhook_secret);
        $this->assertSame('https://kisiitv.co.ke/mpesa/checkout/callback', $mpesa->callback_url);
    }
}
