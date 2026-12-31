<?php

namespace Tests\Feature;

use App\Mail\SodPassConfirmationMail;
use App\Models\Event;
use App\Models\LiveStream;
use App\Models\PaymentGateway;
use App\Models\Role;
use App\Models\StreamAccessPass;
use App\Models\User;
use App\Services\SmsService;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LiveStreamSeeder;
use Database\Seeders\PaymentGatewaySeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SodStreamTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            CategorySeeder::class,
            SiteSettingSeeder::class,
            PaymentGatewaySeeder::class,
        ]);

        $this->superAdmin = User::factory()->create([
            'email' => 'admin@kisiitv.com',
            'name' => 'Broadcast Director',
            'is_active' => true,
        ]);

        $superAdminRole = Role::where('slug', 'super-admin')->first();
        if ($superAdminRole) {
            $this->superAdmin->roles()->attach($superAdminRole->id);
        }
    }

    public function test_admin_can_create_unlisted_sod_stream_without_replacing_main_live_stream(): void
    {
        $mainLive = LiveStream::factory()->create([
            'title' => 'Kisii TV Main Public Broadcast',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=mainLive123',
            'embed_url' => 'https://www.youtube.com/embed/mainLive123',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => false,
            'serve_on_main_live' => true,
            'donations_enabled' => true,
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.streams.store'), [
            'title' => 'Gusii Live Music Concert VIP Stream',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=concertVip9',
            'status' => 'live',
            'is_active' => 1,
            'is_sod' => 1,
            'sod_price' => 350,
            'sod_currency' => 'KES',
            'serve_on_main_live' => 0,
            'donations_enabled' => 1, // Should be forced false for SOD
        ]);

        $response->assertRedirect(route('admin.streams.index'));

        $sodStream = LiveStream::where('title', 'Gusii Live Music Concert VIP Stream')->firstOrFail();
        $this->assertTrue($sodStream->is_sod);
        $this->assertFalse($sodStream->serve_on_main_live);
        $this->assertFalse($sodStream->donations_enabled);
        $this->assertSame(350.0, (float) $sodStream->sod_price);

        // Main public /live broadcast remains active and untouched
        $this->assertTrue($mainLive->fresh()->is_active);

        $livePage = $this->get(route('live.index'));
        $livePage->assertStatus(200);
        $livePage->assertSee('mainLive123');
        $livePage->assertDontSee('concertVip9');

        // Admin index shows SOD badge and direct shareable link
        $adminIndex = $this->actingAs($this->superAdmin)->get(route('admin.streams.index'));
        $adminIndex->assertStatus(200);
        $adminIndex->assertSee('SOD · KES 350');
        $adminIndex->assertSee('Direct Link Only');
        $adminIndex->assertSee($sodStream->sodUrl());
    }

    public function test_sod_stream_on_main_live_redirects_live_page_to_protected_sod_page(): void
    {
        $sodStream = LiveStream::factory()->create([
            'title' => 'Exclusive Boxing Match PPV',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=boxingPpv77',
            'embed_url' => 'https://www.youtube.com/embed/boxingPpv77',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 500,
            'sod_currency' => 'KES',
            'serve_on_main_live' => true,
            'donations_enabled' => false,
        ]);

        $this->get(route('live.index'))->assertRedirect(route('sod.show', $sodStream->slug));
        $this->get(route('live.show', $sodStream->slug))->assertRedirect(route('sod.show', $sodStream->slug));
    }

    public function test_unpaid_viewer_sees_play_paywall_no_donate_button_and_no_embed_url(): void
    {
        $sodStream = LiveStream::factory()->create([
            'title' => 'Kisii Gospel Mega Concert',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=secretConcert1',
            'embed_url' => 'https://www.youtube.com/embed/secretConcert1?autoplay=1',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 300,
            'sod_currency' => 'KES',
            'serve_on_main_live' => false,
            'donations_enabled' => false,
        ]);

        $response = $this->get(route('sod.show', $sodStream->slug));
        $response->assertStatus(200);
        $response->assertSee($sodStream->title);
        $response->assertDontSee('Kisii TV Streaming On Demand');
        $response->assertSee('Play / Stream Now');
        $response->assertSee('KES 300');
        $response->assertSee('Stream Pass:');
        $response->assertDontSee('Streaming On Demand Paywall');
        $response->assertDontSee('Unlocks immediately on this device');
        $response->assertDontSee('Donate / Support Stream');
        $response->assertDontSee('secretConcert1');
        $response->assertDontSee('<iframe', false);
    }

    public function test_paid_sod_pass_unlocks_buyer_device_and_blocks_shared_link_on_another_device(): void
    {
        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/sod-test-session',
                ],
            ], 200),
            'https://api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'success',
                ],
            ], 200),
        ]);

        $paystack = PaymentGateway::where('code', 'paystack')->firstOrFail();
        $paystack->update(['secret_key' => 'sk_test_sod_secret_123', 'is_active' => true]);

        $sodStream = LiveStream::factory()->create([
            'title' => 'Nyamira Festival Live Concert',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=nyamiraLiv9',
            'embed_url' => 'https://www.youtube.com/embed/nyamiraLiv9?autoplay=1',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 250,
            'sod_currency' => 'KES',
            'serve_on_main_live' => false,
            'donations_enabled' => false,
        ]);

        // 1. Buyer submits paywall form
        $purchase = $this->post(route('sod.purchase', $sodStream->slug), [
            'buyer_phone' => '0712345678',
            'buyer_email' => 'viewer@example.com',
            'buyer_name' => 'Bosire Viewer',
            'gateway_code' => 'paystack',
        ]);

        $purchase->assertRedirect('https://checkout.paystack.com/sod-test-session');

        // Unfinished checkout must NOT insert a pending row into stream_access_passes
        $reference = $this->lastPaystackReference();
        $this->assertNotEmpty($reference);
        $this->assertDatabaseMissing('stream_access_passes', ['order_reference' => $reference]);

        // 2. Paystack redirects back to callback -> creates paid pass and binds to buyer's browser via HttpOnly cookie
        $cookieName = StreamAccessPass::deviceCookieName($sodStream->id);
        $callback = $this->get(route('sod.callback', [
            'gateway' => 'paystack',
            'reference' => $reference,
        ]));

        $callback->assertRedirect(route('sod.show', $sodStream->slug));
        $callback->assertCookie($cookieName);

        $pass = StreamAccessPass::where('order_reference', $reference)->firstOrFail();
        $this->assertSame('paid', $pass->status);
        $this->assertSame(250.0, (float) $pass->amount);
        $this->assertNotNull($pass->device_fingerprint_hash);

        // Extract the plain device key from the queued response cookie to simulate buyer's browser
        $deviceCookie = collect($callback->headers->getCookies())
            ->first(fn ($c) => $c->getName() === $cookieName);
        $this->assertNotNull($deviceCookie);
        $this->assertTrue($deviceCookie->isHttpOnly());

        // 3. Buyer's browser (sending the exact encrypted cookie returned by callback) can watch the live stream and passes heartbeat
        $buyerView = $this->withUnencryptedCookie($cookieName, $deviceCookie->getValue())
            ->get(route('sod.show', $sodStream->slug));
        $buyerView->assertStatus(200);
        $buyerView->assertSee('nyamiraLiv9');
        $buyerView->assertSee('Paid Access Active · Locked to This Device');

        $buyerHeartbeat = $this->withCredentials()
            ->withUnencryptedCookie($cookieName, $deviceCookie->getValue())
            ->getJson(route('sod.heartbeat', $sodStream->slug));
        $buyerHeartbeat->assertStatus(200)->assertJson(['authorized' => true]);

        // 4. Friend on a second device (no cookies at all) opens the shared SOD URL -> BLOCKED, sees paywall, no embed URL
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];

        $friendView = $this->get(route('sod.show', $sodStream->slug));
        $friendView->assertStatus(200);
        $friendView->assertSee('Play / Stream Now');
        $friendView->assertDontSee('nyamiraLiv9');
        $friendView->assertDontSee('<iframe', false);

        // 5. Friend's heartbeat is rejected with 403
        $friendHeartbeat = $this->getJson(route('sod.heartbeat', $sodStream->slug));
        $friendHeartbeat->assertStatus(403)->assertJson(['authorized' => false]);

        // 6. Friend tries to replay the Paystack callback URL with the same order_reference -> REJECTED
        $replay = $this->get(route('sod.callback', [
            'gateway' => 'paystack',
            'reference' => $pass->order_reference,
        ]));
        $replay->assertRedirect(route('sod.show', $sodStream->slug));
        $replay->assertSessionHas('error');
    }

    public function test_admin_can_view_sod_finance_report_export_csv_and_revoke_or_enable_subscribers(): void
    {
        $sodStream = LiveStream::factory()->create([
            'title' => 'Kisii Mega Rhumba Concert',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=rhumbaLive1',
            'embed_url' => 'https://www.youtube.com/embed/rhumbaLive1?autoplay=1',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 400,
            'sod_currency' => 'KES',
            'serve_on_main_live' => false,
            'donations_enabled' => false,
        ]);

        $plainDeviceKey = 'test_device_key_for_subscriber_1234567890';
        $paidPass = StreamAccessPass::create([
            'live_stream_id' => $sodStream->id,
            'gateway_code' => 'paystack',
            'order_reference' => 'KTV-SOD-PAID0001',
            'external_reference' => 'PSK-REF-001',
            'buyer_name' => 'Kemunto Subscriber',
            'buyer_phone' => '254712345678',
            'buyer_email' => 'kemunto@example.com',
            'amount' => 400,
            'currency' => 'KES',
            'status' => 'paid',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'device_fingerprint_hash' => hash('sha256', $plainDeviceKey),
            'paid_at' => now(),
            'expires_at' => now()->addHours(24),
        ]);

        StreamAccessPass::create([
            'live_stream_id' => $sodStream->id,
            'gateway_code' => 'mpesa',
            'order_reference' => 'KTV-SOD-PEND0002',
            'buyer_name' => 'Pending Viewer',
            'buyer_phone' => '254799887766',
            'amount' => 400,
            'currency' => 'KES',
            'status' => 'pending',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'expires_at' => now()->addHours(24),
        ]);

        // 1. Admin views the SOD subscribers & finance report
        $report = $this->actingAs($this->superAdmin)->get(route('admin.streams.sod', $sodStream));
        $report->assertStatus(200);
        $report->assertSee('Kisii Mega Rhumba Concert');
        $report->assertSee('KES 400.00');
        $report->assertSee('KTV-SOD-PAID0001');
        $report->assertSee('Kemunto Subscriber');
        $report->assertSee('PAYSTACK');
        $report->assertSee('Revoke Access');

        // 2. Admin can filter subscribers by status and search
        $filtered = $this->actingAs($this->superAdmin)->get(route('admin.streams.sod', [
            'liveStream' => $sodStream,
            'status' => 'paid',
            'search' => 'Kemunto',
        ]));
        $filtered->assertStatus(200);
        $filtered->assertSee('KTV-SOD-PAID0001');
        $filtered->assertDontSee('KTV-SOD-PEND0002');

        // 3. Admin exports finance CSV report
        $csv = $this->actingAs($this->superAdmin)->get(route('admin.streams.sod.export', $sodStream));
        $csv->assertStatus(200);
        $csv->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('KTV-SOD-PAID0001', $csv->streamedContent());
        $this->assertStringContainsString('Kemunto Subscriber', $csv->streamedContent());

        // 4. Admin revokes the paid subscriber's access
        $revoke = $this->actingAs($this->superAdmin)->patch(
            route('admin.streams.sod.passes.status', [$sodStream, $paidPass]),
            ['status' => 'revoked']
        );
        $revoke->assertRedirect();
        $this->assertSame('revoked', $paidPass->fresh()->status);

        // 5. Revoked subscriber is immediately blocked on /sod/{slug} and heartbeat (even with their valid device cookie)
        auth()->logout();
        $cookieName = StreamAccessPass::deviceCookieName($sodStream->id);

        $blockedView = $this->withCookie($cookieName, $plainDeviceKey)
            ->get(route('sod.show', $sodStream->slug));
        $blockedView->assertStatus(200);
        $blockedView->assertSee('Play / Stream Now');
        $blockedView->assertDontSee('rhumbaLive1');

        $blockedHeartbeat = $this->withCredentials()
            ->withCookie($cookieName, $plainDeviceKey)
            ->getJson(route('sod.heartbeat', $sodStream->slug));
        $blockedHeartbeat->assertStatus(403)->assertJson(['authorized' => false]);

        // 6. Revoked subscriber cannot replay callback to self-restore
        $blockedCallback = $this->get(route('sod.callback', [
            'gateway' => 'paystack',
            'reference' => $paidPass->order_reference,
        ]));
        $blockedCallback->assertRedirect(route('sod.show', $sodStream->slug));
        $blockedCallback->assertSessionHas('error');

        // 7. Admin re-enables the subscriber's access
        $enable = $this->actingAs($this->superAdmin)->patch(
            route('admin.streams.sod.passes.status', [$sodStream, $paidPass]),
            ['status' => 'paid']
        );
        $enable->assertRedirect();
        $this->assertSame('paid', $paidPass->fresh()->status);

        // 8. Re-enabled subscriber immediately regains playback and 200 heartbeat on their bound device
        auth()->logout();
        $restoredView = $this->withCookie($cookieName, $plainDeviceKey)
            ->get(route('sod.show', $sodStream->slug));
        $restoredView->assertStatus(200);
        $restoredView->assertSee('rhumbaLive1');
        $restoredView->assertSee('Paid Access Active · Locked to This Device');

        $restoredHeartbeat = $this->withCredentials()
            ->withCookie($cookieName, $plainDeviceKey)
            ->getJson(route('sod.heartbeat', $sodStream->slug));
        $restoredHeartbeat->assertStatus(200)->assertJson(['authorized' => true]);
    }

    public function test_scheduled_sod_event_shows_poster_countdown_extends_pass_to_event_day_and_unlocks_when_going_live(): void
    {
        Storage::fake('public');

        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/scheduled-concert-session',
                ],
            ], 200),
            'https://api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'success',
                ],
            ], 200),
        ]);

        $paystack = PaymentGateway::where('code', 'paystack')->firstOrFail();
        $paystack->update(['secret_key' => 'sk_test_sched_123', 'is_active' => true]);

        $eventDate = now()->addDays(10)->setTime(20, 0);
        $posterFile = UploadedFile::fake()->image('concert-poster.jpg', 1200, 630);

        // 1. Admin schedules an upcoming SOD concert 10 days ahead with a poster (stream URL optional while scheduled)
        $createResp = $this->actingAs($this->superAdmin)->post(route('admin.streams.store'), [
            'title' => 'Gusii December Mega Concert 2026',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=decConcert1',
            'status' => 'scheduled',
            'scheduled_at' => $eventDate->format('Y-m-d H:i:s'),
            'poster' => $posterFile,
            'is_active' => 1,
            'is_sod' => 1,
            'sod_price' => 500,
            'sod_currency' => 'KES',
            'serve_on_main_live' => 0,
        ]);

        $createResp->assertRedirect(route('admin.streams.index'));

        $stream = LiveStream::where('title', 'Gusii December Mega Concert 2026')->firstOrFail();
        $this->assertSame('scheduled', $stream->status);
        $this->assertNotNull($stream->thumbnail);
        $this->assertStringStartsWith('/uploads/streams/poster_', $stream->thumbnail);

        // 2. Unpaid visitor opens shared SOD link -> sees uploaded poster in page & og:image, Event Starts In countdown, Pay & Reserve button, NO Pay-Per-View or single-device badge, NO embed URL
        auth()->logout();
        $publicPage = $this->get(route('sod.show', $stream->slug));
        $publicPage->assertStatus(200);
        $publicPage->assertSee($stream->posterUrl(), false);
        $publicPage->assertSee('property="og:image" content="'.$stream->posterUrl().'"', false);
        $publicPage->assertSee('Event Starts In');
        $publicPage->assertSee('Pay &amp; Reserve Pass', false);
        $publicPage->assertDontSee('Pay-Per-View');
        $publicPage->assertDontSee('Single-device protected pass');
        $publicPage->assertDontSee('decConcert1');
        $publicPage->assertDontSee('<iframe', false);

        // 3. Buyer pre-pays 10 days before the concert
        $purchase = $this->post(route('sod.purchase', $stream->slug), [
            'buyer_phone' => '0722112233',
            'buyer_email' => 'fan@example.com',
            'gateway_code' => 'paystack',
        ]);
        $purchase->assertRedirect('https://checkout.paystack.com/scheduled-concert-session');

        $reference = $this->lastPaystackReference();
        $this->assertDatabaseMissing('stream_access_passes', ['order_reference' => $reference]);
        $cookieName = StreamAccessPass::deviceCookieName($stream->id);

        $callback = $this->get(route('sod.callback', [
            'gateway' => 'paystack',
            'reference' => $reference,
        ]));
        $callback->assertRedirect(route('sod.show', $stream->slug));
        $callback->assertCookie($cookieName);

        // Pass validity covers the full 10-day wait + event day + 24 hours!
        $pass = StreamAccessPass::where('order_reference', $reference)->firstOrFail();
        $this->assertSame('paid', $pass->status);
        $this->assertTrue($pass->expires_at->greaterThan($eventDate));

        $deviceCookie = collect($callback->headers->getCookies())
            ->first(fn ($c) => $c->getName() === $cookieName);
        $this->assertNotNull($deviceCookie);

        // 4. While still scheduled, paid buyer sees reserved waiting room + countdown (embed still hidden)
        $waitingView = $this->withUnencryptedCookie($cookieName, $deviceCookie->getValue())
            ->get(route('sod.show', $stream->slug));
        $waitingView->assertStatus(200);
        $waitingView->assertSee('Pass Confirmed');
        $waitingView->assertDontSee('decConcert1');

        // 5. On event day, admin clicks "Go Live Now"
        $goLive = $this->actingAs($this->superAdmin)->patch(route('admin.streams.go-live', $stream));
        $goLive->assertRedirect(route('admin.streams.index'));
        $this->assertSame('live', $stream->fresh()->status);

        // 6. Pre-paid buyer's device IMMEDIATELY unlocks the live stream and heartbeat returns is_live = true
        auth()->logout();
        $liveView = $this->withUnencryptedCookie($cookieName, $deviceCookie->getValue())
            ->get(route('sod.show', $stream->slug));
        $liveView->assertStatus(200);
        $liveView->assertSee('decConcert1');
        $liveView->assertSee('Paid Access Active · Locked to This Device');

        $liveHeartbeat = $this->withCredentials()
            ->withUnencryptedCookie($cookieName, $deviceCookie->getValue())
            ->getJson(route('sod.heartbeat', $stream->slug));
        $liveHeartbeat->assertStatus(200)->assertJson([
            'authorized' => true,
            'is_live' => true,
        ]);

        if ($stream->thumbnail && str_starts_with($stream->thumbnail, '/uploads/streams/')) {
            @unlink(public_path(ltrim($stream->thumbnail, '/')));
        }
    }

    public function test_livestream_seeder_does_not_override_admin_twitch_stream_and_admin_can_promote_sod_in_header(): void
    {
        $twitchStream = LiveStream::factory()->create([
            'title' => 'Kisii TV Official Twitch Broadcast',
            'platform' => 'twitch',
            'embed_url' => '<iframe src="https://player.twitch.tv/?channel=kisiitv_official&parent=kisiitv.co.ke"></iframe>',
            'status' => 'live',
            'is_active' => true,
            'is_featured' => true,
            'serve_on_main_live' => true,
            'is_sod' => false,
        ]);

        // Re-running LiveStreamSeeder (as migrate.php does) must NOT create or activate the default YouTube stream
        $this->seed(LiveStreamSeeder::class);

        $this->assertDatabaseMissing('live_streams', ['slug' => 'kisii-tv-24-7-live-broadcast']);
        $this->assertTrue($twitchStream->fresh()->is_active);

        // Admin creates an SOD stream and toggles Promote in Header
        $sodStream = LiveStream::factory()->create([
            'title' => 'Nairobi Gospel Night Live PPV',
            'platform' => 'youtube',
            'status' => 'scheduled',
            'scheduled_at' => now()->addDays(5),
            'thumbnail' => '/storage/streams/posters/gospel-night.jpg',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 350,
            'sod_currency' => 'KES',
            'serve_on_main_live' => false,
            'promote_in_header' => false,
        ]);

        $toggleOn = $this->actingAs($this->superAdmin)
            ->patch(route('admin.streams.toggle-header-promo', $sodStream));
        $toggleOn->assertRedirect(route('admin.streams.index'));
        $this->assertTrue($sodStream->fresh()->promote_in_header);

        // Public homepage header displays the promoted SOD banner with poster, title, price, and Reserve Pass button
        auth()->logout();
        $home = $this->get(route('home'));
        $home->assertStatus(200);
        $home->assertSee('Nairobi Gospel Night Live PPV');
        $home->assertSee('Upcoming SOD Live Stream');
        $home->assertSee('KES 350');
        $home->assertSee('Reserve Pass');
        $home->assertSee(route('sod.show', $sodStream->slug));

        // Toggling header promotion OFF removes it from the public header
        $this->actingAs($this->superAdmin)
            ->patch(route('admin.streams.toggle-header-promo', $sodStream));
        $this->assertFalse($sodStream->fresh()->promote_in_header);

        auth()->logout();
        $homeAfter = $this->get(route('home'));
        $homeAfter->assertStatus(200);
        $homeAfter->assertDontSee('Nairobi Gospel Night Live PPV');
    }

    public function test_events_menu_is_shown_by_default_unless_hidden_and_admin_can_toggle_event_or_stream_in_hero(): void
    {
        // 1. Events menu item is shown on public homepage by default
        $homeDefault = $this->get(route('home'));
        $homeDefault->assertStatus(200);
        $homeDefault->assertSee('href="'.route('events.index').'"', false);

        // Admin hides Events menu item
        $this->actingAs($this->superAdmin)->patch(route('admin.categories.toggle-events-menu'));
        auth()->logout();

        $homeHidden = $this->get(route('home'));
        $homeHidden->assertStatus(200);
        $homeHidden->assertDontSee('href="'.route('events.index').'"', false);

        // Admin shows Events menu item again
        $this->actingAs($this->superAdmin)->patch(route('admin.categories.toggle-events-menu'));
        auth()->logout();
        $this->get(route('home'))->assertSee('href="'.route('events.index').'"', false);

        // 2. Admin toggles an Event into the homepage Hero section
        $event = Event::create([
            'title' => 'Gusii Cultural Gala 2026',
            'slug' => 'gusii-cultural-gala-2026',
            'summary' => 'Celebrate Gusii music and heritage.',
            'venue' => 'Kisii Stadium',
            'city' => 'Kisii',
            'starts_at' => now()->addDays(12),
            'currency' => 'KES',
            'is_published' => true,
        ]);

        $this->actingAs($this->superAdmin)->patch(route('admin.events.toggle-hero', $event));
        auth()->logout();

        $heroEventHome = $this->get(route('home'));
        $heroEventHome->assertStatus(200);
        $heroEventHome->assertSee('Featured Event');
        $heroEventHome->assertSee('Gusii Cultural Gala 2026');
        $heroEventHome->assertSee('Get Tickets');

        // 3. Admin toggles a scheduled SOD Stream into the homepage Hero section (replaces Event in Hero)
        $sodStream = LiveStream::factory()->create([
            'title' => 'Omogetutu Fest Live Stream',
            'platform' => 'youtube',
            'status' => 'scheduled',
            'scheduled_at' => now()->addDays(3),
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 300,
            'sod_currency' => 'KES',
            'serve_on_main_live' => false,
        ]);

        $this->actingAs($this->superAdmin)->patch(route('admin.streams.toggle-hero', $sodStream));
        auth()->logout();

        $heroStreamHome = $this->get(route('home'));
        $heroStreamHome->assertStatus(200);
        $heroStreamHome->assertSee('Omogetutu Fest Live Stream');
        $heroStreamHome->assertSee('Event Starts In');
        $heroStreamHome->assertSee('Pay &amp; Reserve Pass', false);

        // 4. Toggling it off removes it from the homepage hero
        $this->actingAs($this->superAdmin)->patch(route('admin.streams.toggle-hero', $sodStream));
        auth()->logout();

        $homeCleared = $this->get(route('home'));
        $homeCleared->assertStatus(200);
        $homeCleared->assertDontSee('Omogetutu Fest Live Stream');
    }

    public function test_sod_payment_sends_confirmation_sms_and_email_and_admin_can_resend(): void
    {
        Mail::fake();

        $smsMessages = [];
        $smsMock = $this->mock(SmsService::class);
        $smsMock->shouldReceive('normalizePhone')->andReturnUsing(fn (string $p): string => '254'.substr(preg_replace('/\D+/', '', $p), -9));
        $smsMock->shouldReceive('send')->andReturnUsing(function (string $phone, string $message) use (&$smsMessages): bool {
            $smsMessages[] = ['phone' => $phone, 'message' => $message];

            return true;
        });

        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/sod-notify-session',
                ],
            ], 200),
            'https://api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'success',
                ],
            ], 200),
        ]);

        $paystack = PaymentGateway::where('code', 'paystack')->firstOrFail();
        $paystack->update(['secret_key' => 'sk_test_notify_123', 'is_active' => true]);

        $sodStream = LiveStream::factory()->create([
            'title' => 'Omogetutu Live Concert',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=omogetutu99',
            'status' => 'scheduled',
            'scheduled_at' => now()->addDays(4)->setTime(16, 0),
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 300,
            'sod_currency' => 'KES',
            'serve_on_main_live' => false,
        ]);

        // 1. Viewer purchases pass with both phone and email
        $this->post(route('sod.purchase', $sodStream->slug), [
            'buyer_name' => 'Moraa Fan',
            'buyer_phone' => '0712345678',
            'buyer_email' => 'moraa@example.com',
            'gateway_code' => 'paystack',
        ])->assertRedirect('https://checkout.paystack.com/sod-notify-session');

        $reference = $this->lastPaystackReference();
        $this->assertDatabaseMissing('stream_access_passes', ['order_reference' => $reference]);

        // 2. Paystack callback confirms payment -> creates paid pass and sends both Email and SMS
        $this->get(route('sod.callback', [
            'gateway' => 'paystack',
            'reference' => $reference,
        ]))->assertRedirect(route('sod.show', $sodStream->slug));

        $pass = StreamAccessPass::where('order_reference', $reference)->firstOrFail();

        Mail::assertSent(SodPassConfirmationMail::class, function (SodPassConfirmationMail $mail) use ($pass): bool {
            return $mail->hasTo('moraa@example.com') && $mail->pass->id === $pass->id;
        });

        $this->assertCount(1, $smsMessages);
        $this->assertSame('254712345678', $smsMessages[0]['phone']);
        $this->assertStringContainsString('Omogetutu Live Concert', $smsMessages[0]['message']);
        $this->assertStringContainsString($pass->order_reference, $smsMessages[0]['message']);

        // 3. Admin can resend confirmation SMS & Email from the SOD subscribers report
        $resend = $this->actingAs($this->superAdmin)
            ->post(route('admin.streams.sod.passes.resend', [$sodStream, $pass]));
        $resend->assertRedirect();
        $resend->assertSessionHas('success');

        $this->assertCount(2, $smsMessages);
        Mail::assertSent(SodPassConfirmationMail::class, 2);
    }

    public function test_admin_can_set_sod_link_as_default_live_while_keeping_other_paid_event_links_active(): void
    {
        $regularTwitch = LiveStream::factory()->create([
            'title' => 'Kisii TV 24/7 Twitch',
            'platform' => 'twitch',
            'embed_url' => '<iframe src="https://player.twitch.tv/?channel=kisiitv&parent=localhost"></iframe>',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => false,
            'serve_on_main_live' => true,
        ]);

        $primarySod = LiveStream::factory()->create([
            'title' => 'Primary Paid Concert Stream',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=primarySod1',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 300,
            'sod_currency' => 'KES',
            'serve_on_main_live' => false,
        ]);

        $standaloneEventSod = LiveStream::factory()->create([
            'title' => 'Standalone Paid Event Stream',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=eventLink22',
            'status' => 'scheduled',
            'scheduled_at' => now()->addDays(5),
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 500,
            'sod_currency' => 'KES',
            'serve_on_main_live' => false,
        ]);

        // 1. Admin sets Primary Paid Concert SOD as Default /live
        $this->actingAs($this->superAdmin)
            ->patch(route('admin.streams.activate-public', $primarySod))
            ->assertRedirect(route('admin.streams.index'));

        $this->assertTrue($primarySod->fresh()->serve_on_main_live);
        $this->assertTrue($primarySod->fresh()->is_active);
        $this->assertFalse($regularTwitch->fresh()->is_active);

        // Standalone paid event link remains active and publicly reachable!
        $this->assertTrue($standaloneEventSod->fresh()->is_active);
        $this->assertFalse($standaloneEventSod->fresh()->serve_on_main_live);

        // Visiting /live redirects to the default SOD stream; standalone event link still works
        auth()->logout();
        $this->get(route('live.index'))->assertRedirect(route('sod.show', $primarySod->slug));
        $this->get(route('sod.show', $standaloneEventSod->slug))->assertStatus(200);

        // 2. Admin switches Primary Paid Concert back to Event Link Only & re-activates Twitch as default /live
        $this->actingAs($this->superAdmin)
            ->patch(route('admin.streams.set-event-link-only', $primarySod))
            ->assertRedirect(route('admin.streams.index'));

        $this->assertFalse($primarySod->fresh()->serve_on_main_live);
        $this->assertTrue($primarySod->fresh()->is_active);

        $this->actingAs($this->superAdmin)
            ->patch(route('admin.streams.activate-public', $regularTwitch))
            ->assertRedirect(route('admin.streams.index'));

        // Now /live serves Twitch, while BOTH paid SOD event links stay active & reachable!
        auth()->logout();
        $this->get(route('live.index'))->assertStatus(200)->assertSee('kisiitv');
        $this->get(route('sod.show', $primarySod->slug))->assertStatus(200);
        $this->get(route('sod.show', $standaloneEventSod->slug))->assertStatus(200);
    }

    public function test_blank_feed_stream_source_shows_countdown_even_after_user_has_paid_until_source_is_switched(): void
    {
        // 1. Admin creates an SOD stream with Blank Feed source (no stream_url needed)
        $this->actingAs($this->superAdmin)->post(route('admin.streams.store'), [
            'title' => 'Blank Feed Concert Countdown',
            'platform' => 'blank',
            'status' => 'live',
            'scheduled_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'is_active' => 1,
            'is_sod' => 1,
            'sod_price' => 300,
            'sod_currency' => 'KES',
            'serve_on_main_live' => 0,
        ])->assertRedirect(route('admin.streams.index'));

        $stream = LiveStream::where('title', 'Blank Feed Concert Countdown')->firstOrFail();
        $this->assertSame('blank', $stream->platform);
        $this->assertTrue($stream->isBlankFeed());

        // 2. Create a paid device-bound pass for a buyer
        $deviceKey = 'paid_viewer_blank_feed_device_key_999';
        StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'gateway_code' => 'paystack',
            'order_reference' => 'KTV-SOD-BLANK001',
            'buyer_name' => 'Paid Blank Viewer',
            'buyer_phone' => '254712345678',
            'amount' => 300,
            'currency' => 'KES',
            'status' => 'paid',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'device_fingerprint_hash' => hash('sha256', $deviceKey),
            'paid_at' => now(),
            'expires_at' => now()->addDays(3),
        ]);

        // 3. Even though the user HAS PAID and status is 'live', Blank Feed shows countdown + Pass Confirmed (NO iframe)
        auth()->logout();
        $cookieName = StreamAccessPass::deviceCookieName($stream->id);

        $paidBlankView = $this->withCookie($cookieName, $deviceKey)
            ->get(route('sod.show', $stream->slug));
        $paidBlankView->assertStatus(200);
        $paidBlankView->assertSee('Event Starts In');
        $paidBlankView->assertSee('Pass Confirmed');
        $paidBlankView->assertDontSee('<iframe', false);

        $blankHeartbeat = $this->withCredentials()
            ->withCookie($cookieName, $deviceKey)
            ->getJson(route('sod.heartbeat', $stream->slug));
        $blankHeartbeat->assertStatus(200)->assertJson([
            'authorized' => true,
            'is_live' => false,
        ]);

        // 4. Admin switches stream source from Blank Feed to YouTube Live -> paid viewer immediately gets the player
        $this->actingAs($this->superAdmin)->put(route('admin.streams.update', $stream), [
            'title' => 'Blank Feed Concert Countdown',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=blankNowLiv',
            'status' => 'live',
            'is_active' => 1,
            'is_sod' => 1,
            'sod_price' => 300,
            'sod_currency' => 'KES',
            'serve_on_main_live' => 0,
        ])->assertRedirect(route('admin.streams.index'));

        auth()->logout();
        $livePlayerView = $this->withCookie($cookieName, $deviceKey)
            ->get(route('sod.show', $stream->slug));
        $livePlayerView->assertStatus(200);
        $livePlayerView->assertSee('blankNowLiv');
        $livePlayerView->assertSee('<iframe', false);

        $liveHeartbeat = $this->withCredentials()
            ->withCookie($cookieName, $deviceKey)
            ->getJson(route('sod.heartbeat', $stream->slug));
        $liveHeartbeat->assertStatus(200)->assertJson([
            'authorized' => true,
            'is_live' => true,
        ]);
    }

    public function test_logged_in_user_who_paid_keeps_sod_access_after_logging_out_on_same_device(): void
    {
        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/sod-logout-test',
                ],
            ], 200),
            'https://api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'success',
                ],
            ], 200),
        ]);

        $paystack = PaymentGateway::where('code', 'paystack')->firstOrFail();
        $paystack->update(['secret_key' => 'sk_test_logout_123', 'is_active' => true]);

        $regularUser = User::factory()->create([
            'email' => 'viewer@example.com',
            'is_active' => true,
        ]);

        $sodStream = LiveStream::factory()->create([
            'title' => 'Device Persistent Concert',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=persistDev1',
            'embed_url' => 'https://www.youtube.com/embed/persistDev1?autoplay=1',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 300,
            'sod_currency' => 'KES',
            'serve_on_main_live' => false,
        ]);

        // 1. Logged-in regular user pays for SOD
        $this->actingAs($regularUser)->post(route('sod.purchase', $sodStream->slug), [
            'buyer_phone' => '0712345678',
            'buyer_email' => 'viewer@example.com',
            'gateway_code' => 'paystack',
        ])->assertRedirect('https://checkout.paystack.com/sod-logout-test');

        $reference = $this->lastPaystackReference();
        $this->assertDatabaseMissing('stream_access_passes', ['order_reference' => $reference]);
        $cookieName = StreamAccessPass::deviceCookieName($sodStream->id);

        $callback = $this->actingAs($regularUser)->get(route('sod.callback', [
            'gateway' => 'paystack',
            'reference' => $reference,
        ]));
        $callback->assertRedirect(route('sod.show', $sodStream->slug));
        $callback->assertCookie($cookieName);
        $callback->assertSessionHas('sod_device_key');
        $pass = StreamAccessPass::where('order_reference', $reference)->firstOrFail();

        $plainDeviceKey = session('sod_device_key');
        $deviceCookie = collect($callback->headers->getCookies())
            ->first(fn ($c) => $c->getName() === $cookieName);
        $this->assertNotNull($deviceCookie);

        // 2. User logs out via POST /logout (invalidates session & regenerates CSRF token)
        $this->actingAs($regularUser)->post(route('logout'))->assertRedirect('/');
        $this->assertGuest();

        // 3. Same device (logged out!) still has access via the HttpOnly device cookie
        $loggedOutView = $this->withUnencryptedCookie($cookieName, $deviceCookie->getValue())
            ->get(route('sod.show', $sodStream->slug));
        $loggedOutView->assertStatus(200);
        $loggedOutView->assertSee('persistDev1');
        $loggedOutView->assertSee('Paid Access Active · Locked to This Device');

        // 4. Even if cookie were dropped, localStorage device key sync restores the HttpOnly cookie cleanly
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];

        $sync = $this->postJson(route('sod.sync-device', $sodStream->slug), [
            'device_key' => $plainDeviceKey,
        ]);
        $sync->assertStatus(200)->assertJson(['restored' => true])->assertCookie($cookieName);

        // 5. Wrong/invalid key is rejected with 403
        $this->postJson(route('sod.sync-device', $sodStream->slug), [
            'device_key' => 'wrong_key_from_another_device_123456',
        ])->assertStatus(403)->assertJson(['restored' => false]);
    }

    public function test_twitch_sod_player_has_full_click_shield_custom_controls_and_accurate_og_price_url(): void
    {
        $twitchSod = LiveStream::factory()->create([
            'title' => 'Protected Twitch Concert',
            'platform' => 'twitch',
            'embed_url' => '<iframe src="https://player.twitch.tv/?channel=secret_channel_99&parent=kisiitv.co.ke"></iframe>',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 300,
            'sod_currency' => 'KES',
            'serve_on_main_live' => false,
        ]);

        // 1. Shared URL includes ?v= in og:url and shows actual price KES 300 in OG metadata
        $shareUrl = $twitchSod->sodShareUrl();
        $shareResp = $this->get($shareUrl);
        $shareResp->assertStatus(200);
        $shareResp->assertSee('property="og:url" content="'.$shareUrl.'"', false);
        $shareResp->assertSee('KES 300');

        // 2. Paid viewer on Twitch SOD gets full click-blocking shield + pointer-events-none + custom controls
        $deviceKey = 'paid_twitch_shield_device_key_12345';
        StreamAccessPass::create([
            'live_stream_id' => $twitchSod->id,
            'gateway_code' => 'paystack',
            'order_reference' => 'KTV-SOD-TWSH001',
            'buyer_name' => 'Twitch Viewer',
            'buyer_phone' => '254712345678',
            'amount' => 300,
            'currency' => 'KES',
            'status' => 'paid',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'device_fingerprint_hash' => hash('sha256', $deviceKey),
            'paid_at' => now(),
            'expires_at' => now()->addHours(24),
        ]);

        $cookieName = StreamAccessPass::deviceCookieName($twitchSod->id);
        $paidResp = $this->withCookie($cookieName, $deviceKey)
            ->get(route('sod.show', $twitchSod->slug));

        $paidResp->assertStatus(200);
        $paidResp->assertSee('id="kisiitv-sod-click-shield"', false);
        $paidResp->assertSee('id="kisiitv-sod-iframe"', false);
        $paidResp->assertSee('LIVE EVENT FEED');
        $paidResp->assertSee('formattedWatchTime()');
        $paidResp->assertSee('Fullscreen');
    }

    public function test_admin_can_share_sod_finance_report_with_4_digit_auth_code_without_admin_access(): void
    {
        $sod = LiveStream::create([
            'title' => 'Partner Revenue Concert SOD',
            'slug' => 'partner-revenue-concert-sod',
            'platform' => 'twitch',
            'stream_url' => 'https://www.twitch.tv/kisiitv_channel',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 500,
            'sod_currency' => 'KES',
        ]);

        StreamAccessPass::create([
            'live_stream_id' => $sod->id,
            'gateway_code' => 'mpesa',
            'order_reference' => 'KTV-SOD-PARTNER1',
            'external_reference' => 'UBC91K22L8',
            'buyer_name' => 'Samuel Nyambane',
            'buyer_phone' => '254722334455',
            'buyer_email' => 'samuel@example.com',
            'amount' => 500,
            'currency' => 'KES',
            'status' => 'paid',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'paid_at' => now(),
            'expires_at' => now()->addHours(24),
        ]);

        // 1. Admin enables shareable report link -> generates token & 4-digit auth code
        $this->actingAs($this->superAdmin)
            ->patch(route('admin.streams.sod.share-toggle', $sod))
            ->assertRedirect();

        $sod->refresh();
        $this->assertTrue($sod->report_share_enabled);
        $this->assertNotEmpty($sod->report_share_token);
        $this->assertMatchesRegularExpression('/^\d{4}$/', (string) $sod->report_auth_code);

        $code = (string) $sod->report_auth_code;
        $token = (string) $sod->report_share_token;

        // 2. Guest (not logged into admin) opens shared report link -> sees 4-digit code gate, NO revenue or buyer leak
        auth()->logout();
        $this->get(route('sod-report.show', $token))
            ->assertOk()
            ->assertSee('4-Digit Authentication Code')
            ->assertDontSee('Samuel Nyambane')
            ->assertDontSee('KTV-SOD-PARTNER1');

        // Unauthenticated CSV export is blocked
        $this->get(route('sod-report.export', $token))
            ->assertRedirect(route('sod-report.show', $token));

        // Wrong 4-digit code is rejected
        $wrongCode = $code === '0000' ? '9999' : '0000';
        $this->post(route('sod-report.authenticate', $token), ['auth_code' => $wrongCode])
            ->assertRedirect()
            ->assertSessionHas('error');

        // 3. Correct 4-digit code on Device A unlocks full read-only sales & finance report and binds link to Device A
        $authResp = $this->post(route('sod-report.authenticate', $token), ['auth_code' => $code]);
        $authResp->assertRedirect(route('sod-report.show', $token));

        $reportCookieName = LiveStream::reportDeviceCookieName($sod->id);
        $authResp->assertCookie($reportCookieName);
        $deviceCookie = collect($authResp->headers->getCookies())
            ->first(fn ($c) => $c->getName() === $reportCookieName);
        $this->assertNotNull($deviceCookie);

        $sod->refresh();
        $this->assertTrue($sod->isReportBoundToDevice());

        $this->withUnencryptedCookie($reportCookieName, $deviceCookie->getValue())
            ->get(route('sod-report.show', $token))
            ->assertOk()
            ->assertSee('Gross Paid Revenue')
            ->assertSee('KES 500.00')
            ->assertSee('Samuel Nyambane')
            ->assertSee('KTV-SOD-PARTNER1')
            ->assertSee('UBC91K22L8')
            ->assertDontSee('Locked to Your Device')
            ->assertDontSee('SOD · KES')
            ->assertSee('Avg. Order Value');

        $csvExport = $this->withUnencryptedCookie($reportCookieName, $deviceCookie->getValue())
            ->get(route('sod-report.export', $token));
        $csvExport->assertOk();
        $csvContent = $csvExport->streamedContent();
        $this->assertStringContainsString('KTV-SOD-PARTNER1', $csvContent);
        $this->assertStringContainsString('Samuel Nyambane', $csvContent);
        $this->assertStringContainsString('Device Bound', $csvContent);
        $this->assertStringContainsString('TOTAL PAID REVENUE', $csvContent);
        $this->assertStringContainsString('500.00', $csvContent);
        $this->assertStringContainsString('GRAND TOTAL (ALL TRANSACTIONS)', $csvContent);

        // 4. Device B (new device / fresh cookies) tries to open the shared link with the SAME 4-digit code -> BLOCKED!
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];
        $this->flushSession();

        $this->get(route('sod-report.show', $token))
            ->assertOk()
            ->assertSee('Locked to Original Device')
            ->assertDontSee('Samuel Nyambane');

        $this->post(route('sod-report.authenticate', $token), ['auth_code' => $code])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->get(route('sod-report.show', $token))
            ->assertOk()
            ->assertDontSee('Samuel Nyambane')
            ->assertDontSee('KTV-SOD-PARTNER1');

        $this->get(route('sod-report.export', $token))
            ->assertRedirect(route('sod-report.show', $token));

        // 5. Device A (original bound device) can still re-unlock after locking
        $this->withUnencryptedCookie($reportCookieName, $deviceCookie->getValue())
            ->post(route('sod-report.authenticate', $token), ['auth_code' => $code])
            ->assertRedirect(route('sod-report.show', $token));

        $this->withUnencryptedCookie($reportCookieName, $deviceCookie->getValue())
            ->get(route('sod-report.show', $token))
            ->assertOk()
            ->assertSee('Samuel Nyambane');

        // 6. Admin rotates 4-digit code -> clears device lock & locks out Device A; Device B can now unlock with new code
        $this->actingAs($this->superAdmin)
            ->patch(route('admin.streams.sod.share-regenerate-code', $sod))
            ->assertRedirect();

        $newCode = (string) $sod->fresh()->report_auth_code;
        $this->assertNotSame($code, $newCode);
        $this->assertFalse($sod->fresh()->isReportBoundToDevice());

        // Old Device A session/cookie with old code no longer works
        auth()->logout();
        $this->flushSession();
        $this->withUnencryptedCookie($reportCookieName, $deviceCookie->getValue())
            ->get(route('sod-report.show', $token))
            ->assertOk()
            ->assertSee('4-Digit Authentication Code')
            ->assertDontSee('Samuel Nyambane');

        // Device B enters new code -> succeeds and binds to Device B
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];
        $newDeviceAuth = $this->post(route('sod-report.authenticate', $token), ['auth_code' => $newCode]);
        $newDeviceAuth->assertRedirect(route('sod-report.show', $token));
        $newDeviceAuth->assertCookie($reportCookieName);
    }

    public function test_admin_can_generate_multiple_pins_for_sod_report_link_and_each_pin_locks_to_its_own_device(): void
    {
        $sod = LiveStream::factory()->create([
            'is_sod' => true,
            'sod_price' => 300,
            'sod_currency' => 'KES',
            'status' => 'live',
            'is_active' => true,
        ]);

        StreamAccessPass::create([
            'live_stream_id' => $sod->id,
            'gateway_code' => 'mpesa',
            'order_reference' => 'KTV-SOD-MULTI-1',
            'external_reference' => 'MPESA8821',
            'buyer_name' => 'Faith Kemunto',
            'buyer_phone' => '254711002233',
            'buyer_email' => 'faith@example.com',
            'amount' => 300,
            'currency' => 'KES',
            'status' => 'paid',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'paid_at' => now(),
            'expires_at' => now()->addHours(24),
        ]);

        // Admin generates 3 partner PINs at once
        $this->actingAs($this->superAdmin)
            ->post(route('admin.streams.sod.pins.store', $sod), [
                'label' => 'Event Partner',
                'quantity' => 3,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $sod->refresh();
        $this->assertTrue($sod->report_share_enabled);
        $this->assertNotEmpty($sod->report_share_token);

        $pins = $sod->reportPins()->get();
        $this->assertCount(3, $pins);
        $this->assertSame(3, $pins->pluck('pin_code')->unique()->count());
        $this->assertSame('Event Partner #1', $pins[0]->label);
        $this->assertSame('Event Partner #2', $pins[1]->label);
        $this->assertSame('Event Partner #3', $pins[2]->label);

        $token = (string) $sod->report_share_token;
        $reportCookieName = LiveStream::reportDeviceCookieName($sod->id);

        // Device A opens report using PIN #1 -> locks PIN #1 to Device A
        auth()->logout();
        $this->flushSession();
        $deviceAAuth = $this->post(route('sod-report.authenticate', $token), [
            'auth_code' => $pins[0]->pin_code,
        ]);
        $deviceAAuth->assertRedirect(route('sod-report.show', $token));
        $cookieA = collect($deviceAAuth->headers->getCookies())
            ->first(fn ($c) => $c->getName() === $reportCookieName);
        $this->assertNotNull($cookieA);

        $this->withUnencryptedCookie($reportCookieName, $cookieA->getValue())
            ->get(route('sod-report.show', $token))
            ->assertOk()
            ->assertSee('Faith Kemunto');

        $this->assertTrue($pins[0]->fresh()->isBoundToDevice());
        $this->assertFalse($pins[1]->fresh()->isBoundToDevice());

        // Device B (fresh cookies/session) is blocked if trying PIN #1, because PIN #1 is locked to Device A
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];
        $this->flushSession();

        $this->post(route('sod-report.authenticate', $token), [
            'auth_code' => $pins[0]->pin_code,
        ])->assertRedirect()->assertSessionHas('error');

        // Device B CAN open the same report link using PIN #2, locking PIN #2 to Device B
        $deviceBAuth = $this->post(route('sod-report.authenticate', $token), [
            'auth_code' => $pins[1]->pin_code,
        ]);
        $deviceBAuth->assertRedirect(route('sod-report.show', $token));
        $cookieB = collect($deviceBAuth->headers->getCookies())
            ->first(fn ($c) => $c->getName() === $reportCookieName);
        $this->assertNotNull($cookieB);
        $this->assertNotSame($cookieA->getValue(), $cookieB->getValue());

        $this->withUnencryptedCookie($reportCookieName, $cookieB->getValue())
            ->get(route('sod-report.show', $token))
            ->assertOk()
            ->assertSee('Faith Kemunto');

        $this->assertTrue($pins[1]->fresh()->isBoundToDevice());

        // Admin disables PIN #2 -> Device B loses access immediately while PIN #1 still works
        $this->actingAs($this->superAdmin)
            ->patch(route('admin.streams.sod.pins.toggle', [$sod, $pins[1]]))
            ->assertRedirect();

        $this->assertFalse($pins[1]->fresh()->is_active);

        auth()->logout();
        $this->flushSession();
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];

        $this->withUnencryptedCookie($reportCookieName, $cookieB->getValue())
            ->get(route('sod-report.show', $token))
            ->assertOk()
            ->assertDontSee('Faith Kemunto');

        // Admin resets device lock on PIN #2 & deletes unused PIN #3
        $this->actingAs($this->superAdmin)
            ->patch(route('admin.streams.sod.pins.reset-device', [$sod, $pins[1]]))
            ->assertRedirect();
        $this->assertFalse($pins[1]->fresh()->isBoundToDevice());

        $this->actingAs($this->superAdmin)
            ->delete(route('admin.streams.sod.pins.destroy', [$sod, $pins[2]]))
            ->assertRedirect();
        $this->assertDatabaseMissing('sod_report_pins', ['id' => $pins[2]->id]);
    }

    public function test_sod_report_csv_export_includes_exact_paid_pending_revoked_and_grand_totals(): void
    {
        $sod = LiveStream::factory()->create([
            'is_sod' => true,
            'sod_price' => 300,
            'sod_currency' => 'KES',
            'status' => 'live',
            'is_active' => true,
        ]);

        // Two paid passes (300 + 450.50 = 750.50), one pending (300), one revoked (200) -> grand total 1250.50
        StreamAccessPass::create([
            'live_stream_id' => $sod->id,
            'gateway_code' => 'mpesa',
            'order_reference' => 'KTV-SUM-PAID-1',
            'buyer_name' => 'Paid One',
            'amount' => 300,
            'currency' => 'KES',
            'status' => 'paid',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'paid_at' => now(),
            'expires_at' => now()->addHours(24),
        ]);

        StreamAccessPass::create([
            'live_stream_id' => $sod->id,
            'gateway_code' => 'paystack',
            'order_reference' => 'KTV-SUM-PAID-2',
            'buyer_name' => 'Paid Two',
            'amount' => 450.50,
            'currency' => 'KES',
            'status' => 'paid',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'paid_at' => now(),
            'expires_at' => now()->addHours(24),
        ]);

        StreamAccessPass::create([
            'live_stream_id' => $sod->id,
            'gateway_code' => 'mpesa',
            'order_reference' => 'KTV-SUM-PEND-1',
            'buyer_name' => 'Pending One',
            'amount' => 300,
            'currency' => 'KES',
            'status' => 'pending',
            'access_token' => StreamAccessPass::generateAccessToken(),
        ]);

        StreamAccessPass::create([
            'live_stream_id' => $sod->id,
            'gateway_code' => 'mpesa',
            'order_reference' => 'KTV-SUM-REV-1',
            'buyer_name' => 'Revoked One',
            'amount' => 200,
            'currency' => 'KES',
            'status' => 'revoked',
            'access_token' => StreamAccessPass::generateAccessToken(),
        ]);

        $csv = $this->actingAs($this->superAdmin)->get(route('admin.streams.sod.export', $sod));
        $csv->assertOk();

        $content = $csv->streamedContent();
        $rows = array_map('str_getcsv', preg_split("/\r\n|\n|\r/", trim(ltrim($content, "\xEF\xBB\xBF"))));
        $summaryMap = collect($rows)->keyBy(0);

        $this->assertSame('750.50', $summaryMap['TOTAL PAID REVENUE'][7]);
        $this->assertSame('300.00', $summaryMap['TOTAL PENDING'][7]);
        $this->assertSame('200.00', $summaryMap['TOTAL REVOKED'][7]);
        $this->assertSame('1250.50', $summaryMap['GRAND TOTAL (ALL TRANSACTIONS)'][7]);
    }

    public function test_sod_location_based_pricing_charges_kenya_kes_and_international_usd(): void
    {
        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/sod-intl-session',
                ],
            ], 200),
        ]);

        $paystack = PaymentGateway::where('code', 'paystack')->firstOrFail();
        $paystack->update(['secret_key' => 'sk_test_intl_pricing_123', 'is_active' => true]);

        // Admin creates SOD stream with KES 300 (Kenya) and USD 10 (International)
        $this->actingAs($this->superAdmin)->post(route('admin.streams.store'), [
            'title' => 'Global Gusii Festival Live',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=globalFest9',
            'status' => 'live',
            'is_active' => 1,
            'is_sod' => 1,
            'sod_price' => 300,
            'sod_currency' => 'KES',
            'sod_international_price' => 10,
            'sod_international_currency' => 'USD',
            'promote_in_header' => 1,
        ])->assertRedirect(route('admin.streams.index'));

        $sod = LiveStream::where('title', 'Global Gusii Festival Live')->firstOrFail();
        $this->assertSame(300.0, (float) $sod->sod_price);
        $this->assertSame('KES', $sod->sod_currency);
        $this->assertSame(10.0, (float) $sod->sod_international_price);
        $this->assertSame('USD', $sod->sod_international_currency);

        // Admin list displays both local & international prices
        $this->actingAs($this->superAdmin)
            ->get(route('admin.streams.index'))
            ->assertOk()
            ->assertSee('SOD · KES 300')
            ->assertSee('Intl: USD 10');

        // 1. Visitor inside Kenya sees KES 300 and M-Pesa available
        auth()->logout();
        $this->withHeaders(['CF-IPCountry' => 'KE'])
            ->get(route('sod.show', $sod->slug))
            ->assertOk()
            ->assertSee('KES 300')
            ->assertSee('value="mpesa" x-model="gateway"', false)
            ->assertDontSee('USD 10');

        // Kenyan visitor header promo banner shows KES 300
        $this->withHeaders(['CF-IPCountry' => 'KE'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('KES 300');

        // 2. Visitor outside Kenya (US) sees USD 10 and M-Pesa is excluded
        $this->withHeaders(['CF-IPCountry' => 'US'])
            ->get(route('sod.show', $sod->slug))
            ->assertOk()
            ->assertSee('USD 10')
            ->assertDontSee('KES 300')
            ->assertDontSee('value="mpesa" x-model="gateway"', false);

        // International visitor header promo banner shows USD 10
        $this->withHeaders(['CF-IPCountry' => 'US'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('USD 10');

        // 3. International purchase resolves USD 10 server-side & ignores forced mpesa gateway
        $purchase = $this->withHeaders(['CF-IPCountry' => 'US'])
            ->post(route('sod.purchase', $sod->slug), [
                'buyer_name' => 'Diaspora Viewer',
                'buyer_email' => 'diaspora@example.com',
                'gateway_code' => 'mpesa',
            ]);

        $purchase->assertRedirect('https://checkout.paystack.com/sod-intl-session');

        $reference = $this->lastPaystackReference();
        $this->assertDatabaseMissing('stream_access_passes', ['order_reference' => $reference]);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.paystack.co/transaction/initialize'
                && ($request['currency'] ?? null) === 'USD'
                && ($request['amount'] ?? null) === 1000
                && ($request['metadata']['buyer_email'] ?? null) === 'diaspora@example.com';
        });
    }

    public function test_sod_geoip_ip_lookup_and_fallback_to_standard_price_when_international_price_unset(): void
    {
        Http::fake([
            'https://api.country.is/8.8.8.8' => Http::response(['ip' => '8.8.8.8', 'country' => 'US'], 200),
            'https://api.country.is/1.1.1.1' => Http::response([], 503),
            'https://ipwho.is/1.1.1.1*' => Http::response(['success' => false], 200),
            'https://ipapi.co/1.1.1.1/country/' => Http::response("GB\n", 200),
        ]);

        $sodWithIntl = LiveStream::factory()->create([
            'title' => 'GeoIP Event With Intl Price',
            'is_sod' => true,
            'sod_price' => 400,
            'sod_currency' => 'KES',
            'sod_international_price' => 15.5,
            'sod_international_currency' => 'USD',
            'status' => 'live',
            'is_active' => true,
        ]);

        // Public US IP resolved via cached GeoIP lookup receives USD 15.50 & non-cacheable proxy headers
        $response = $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
            ->get(route('sod.show', $sodWithIntl->slug));
        $response->assertOk()
            ->assertSee('USD 15.50')
            ->assertHeader('Vary', 'CF-IPCountry, CloudFront-Viewer-Country, X-Country-Code, Cookie');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        // Second request uses cached GeoIP entry (no duplicate HTTP call)
        Http::assertSentCount(1);
        $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
            ->get(route('sod.show', $sodWithIntl->slug))
            ->assertOk()
            ->assertSee('USD 15.50');
        Http::assertSentCount(1);

        // Reverse-proxy setup where REMOTE_ADDR == SERVER_ADDR uses X-Forwarded-For & GeoIP fallbacks
        $this->withServerVariables(['REMOTE_ADDR' => '198.244.209.74', 'SERVER_ADDR' => '198.244.209.74'])
            ->withHeaders(['X-Forwarded-For' => '1.1.1.1, 198.244.209.74'])
            ->get(route('sod.show', $sodWithIntl->slug))
            ->assertOk()
            ->assertSee('USD 15.50');

        // Stream without international price falls back to standard KES price globally
        $sodSinglePrice = LiveStream::factory()->create([
            'title' => 'Worldwide Standard Price Stream',
            'is_sod' => true,
            'sod_price' => 500,
            'sod_currency' => 'KES',
            'sod_international_price' => null,
            'status' => 'live',
            'is_active' => true,
        ]);

        $this->withHeaders(['CF-IPCountry' => 'GB'])
            ->get(route('sod.show', $sodSinglePrice->slug))
            ->assertOk()
            ->assertSee('KES 500');
    }

    public function test_sod_geoip_transient_failure_is_not_cached_as_kenya(): void
    {
        Http::fakeSequence()
            ->pushStatus(503)
            ->pushStatus(503)
            ->pushStatus(503)
            ->push(['ip' => '9.9.9.9', 'country' => 'CA'], 200);

        $sodWithIntl = LiveStream::factory()->create([
            'title' => 'GeoIP Recovery Stream',
            'is_sod' => true,
            'sod_price' => 300,
            'sod_currency' => 'KES',
            'sod_international_price' => 10,
            'sod_international_currency' => 'USD',
            'status' => 'live',
            'is_active' => true,
        ]);

        // First request sees all GeoIP providers unavailable -> falls back temporarily to KE without poisoning cache
        $this->withServerVariables(['REMOTE_ADDR' => '9.9.9.9'])
            ->get(route('sod.show', $sodWithIntl->slug))
            ->assertOk()
            ->assertSee('KES 300');

        // Next request once GeoIP recovers resolves CA and shows USD 10
        $this->withServerVariables(['REMOTE_ADDR' => '9.9.9.9'])
            ->get(route('sod.show', $sodWithIntl->slug))
            ->assertOk()
            ->assertSee('USD 10');
    }

    public function test_scheduled_sod_hides_live_badge_and_started_details_until_event_time_reached(): void
    {
        $futureSchedule = now()->addDays(2)->setTime(20, 0);

        // Even if created with status='live' and a stale started_at, a future scheduled_at must not show LIVE NOW or Started
        $scheduledStream = LiveStream::factory()->create([
            'title' => 'Scheduled Cultural Night',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=scheduled99',
            'status' => 'live',
            'scheduled_at' => $futureSchedule,
            'started_at' => now()->subMinutes(15),
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 300,
            'sod_currency' => 'KES',
        ]);

        $this->get(route('sod.show', $scheduledStream->slug))
            ->assertOk()
            ->assertSee('SCHEDULED')
            ->assertSee('Scheduled:')
            ->assertDontSee('LIVE NOW')
            ->assertDontSee('Started 15 minutes ago');

        // Also when explicitly stored as scheduled via admin controller, started_at remains null
        $this->actingAs($this->superAdmin)->put(route('admin.streams.update', $scheduledStream), [
            'title' => 'Scheduled Cultural Night',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=scheduled99',
            'status' => 'scheduled',
            'scheduled_at' => $futureSchedule->format('Y-m-d H:i:s'),
            'is_active' => 1,
            'is_sod' => 1,
            'sod_price' => 300,
            'sod_currency' => 'KES',
        ])->assertRedirect(route('admin.streams.index'));

        $scheduledStream->refresh();
        $this->assertNull($scheduledStream->started_at);

        auth()->logout();
        $this->get(route('sod.show', $scheduledStream->slug))
            ->assertOk()
            ->assertSee('SCHEDULED')
            ->assertDontSee('LIVE NOW')
            ->assertDontSee('Started ');

        // Once scheduled time has been reached and stream is live, LIVE NOW and Started details appear
        $scheduledStream->update([
            'status' => 'live',
            'scheduled_at' => now()->subMinutes(10),
            'started_at' => now()->subMinutes(10),
        ]);

        $this->get(route('sod.show', $scheduledStream->slug))
            ->assertOk()
            ->assertSee('LIVE NOW')
            ->assertSee('Started 10 minutes ago');
    }

    public function test_paystack_sod_checkout_works_without_upfront_contact_fields_and_backfills_from_callback(): void
    {
        $paystack = PaymentGateway::where('code', 'paystack')->firstOrFail();
        $paystack->update(['secret_key' => 'sk_test_zero_friction_sod', 'is_active' => true]);

        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => ['authorization_url' => 'https://checkout.paystack.com/zero-friction-sod'],
            ], 200),
            'https://api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'success',
                    'customer' => [
                        'email' => 'viewer@example.com',
                        'phone' => '+254712345678',
                        'first_name' => 'Amina',
                        'last_name' => 'Kerubo',
                    ],
                ],
            ], 200),
        ]);

        $stream = LiveStream::factory()->create([
            'title' => 'One Click Paystack Concert',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=oneClick99',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 300,
            'sod_currency' => 'KES',
        ]);

        // Buyer submits Paystack checkout directly with no phone/email/name entered upfront
        $this->post(route('sod.purchase', $stream->slug), [
            'gateway_code' => 'paystack',
        ])->assertRedirect('https://checkout.paystack.com/zero-friction-sod');

        $reference = $this->lastPaystackReference();
        $this->assertDatabaseMissing('stream_access_passes', ['order_reference' => $reference]);

        // Paystack callback verifies & creates paid pass with backfilled buyer info collected by Paystack
        $this->get(route('sod.callback', [
            'gateway' => 'paystack',
            'reference' => $reference,
        ]))->assertRedirect(route('sod.show', $stream->slug));

        $pass = StreamAccessPass::where('order_reference', $reference)->firstOrFail();
        $this->assertSame('paid', $pass->status);
        $this->assertSame('viewer@example.com', $pass->buyer_email);
        $this->assertSame('+254712345678', $pass->buyer_phone);
        $this->assertSame('Amina Kerubo', $pass->buyer_name);
    }

    public function test_reactivating_payment_on_previously_free_sod_stream_blocks_free_passes_and_keeps_paid_passes(): void
    {
        // 1. Stream is temporarily set to Free (sod_price = 0)
        $stream = LiveStream::factory()->create([
            'title' => 'Free Then Paid Broadcast',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=freeToPaid7',
            'embed_url' => 'https://www.youtube.com/embed/freeToPaid7',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 0,
            'sod_currency' => 'KES',
        ]);

        // Also seed a prior genuine paid pass from before it was made free
        $paidKey = 'genuine_paid_viewer_key_1234567890abcdef';
        $genuinePaidPass = StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'gateway_code' => 'paystack',
            'order_reference' => 'KTV-SOD-PAIDKEEP1',
            'external_reference' => 'KTV-SOD-PAIDKEEP1',
            'buyer_name' => 'Paid Supporter',
            'amount' => 500,
            'currency' => 'KES',
            'status' => 'paid',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'device_fingerprint_hash' => hash('sha256', $paidKey),
            'paid_at' => now()->subHour(),
            'expires_at' => now()->addDay(),
        ]);

        // 2. Unpaid viewer unlocks while stream is free
        $freePurchase = $this->post(route('sod.purchase', $stream->slug), [
            'buyer_email' => 'freeviewer@example.com',
        ]);
        $freePurchase->assertRedirect(route('sod.show', $stream->slug));

        $freePass = StreamAccessPass::where('buyer_email', 'freeviewer@example.com')->firstOrFail();
        $this->assertSame('paid', $freePass->status);
        $this->assertSame(0.0, (float) $freePass->amount);
        $this->assertSame('free', $freePass->gateway_code);

        $cookieName = StreamAccessPass::deviceCookieName($stream->id);
        $freeDeviceKey = (string) session('sod_device_key');
        $this->assertNotEmpty($freeDeviceKey);

        // While stream is free, the viewer can watch and heartbeat succeeds
        $this->withCookie($cookieName, $freeDeviceKey)
            ->get(route('sod.show', $stream->slug))
            ->assertOk()
            ->assertSee('freeToPaid7');
        $this->withCredentials()
            ->withCookie($cookieName, $freeDeviceKey)
            ->getJson(route('sod.heartbeat', $stream->slug))
            ->assertOk()
            ->assertJson(['authorized' => true]);

        // 3. Admin reactivates payment (KES 500)
        $this->actingAs($this->superAdmin)->put(route('admin.streams.update', $stream), [
            'title' => 'Free Then Paid Broadcast',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=freeToPaid7',
            'embed_url' => 'https://www.youtube.com/embed/freeToPaid7',
            'status' => 'live',
            'is_active' => 1,
            'is_sod' => 1,
            'sod_price' => 500,
            'sod_currency' => 'KES',
        ])->assertRedirect(route('admin.streams.index'));

        $freePass->refresh();
        $genuinePaidPass->refresh();
        $this->assertSame('revoked', $freePass->status);
        $this->assertSame('paid', $genuinePaidPass->status);

        // 4. Previously-free viewer is now blocked on page load, heartbeat, AND localStorage syncDevice
        auth()->logout();
        $blockedShow = $this->withCookie($cookieName, $freeDeviceKey)
            ->get(route('sod.show', $stream->slug));
        $blockedShow->assertOk()
            ->assertSee('KES 500')
            ->assertDontSee('freeToPaid7')
            ->assertDontSee('<iframe', false);

        $this->withCredentials()
            ->withCookie($cookieName, $freeDeviceKey)
            ->getJson(route('sod.heartbeat', $stream->slug))
            ->assertStatus(403)
            ->assertJson(['authorized' => false]);

        $this->postJson(route('sod.sync-device', $stream->slug), [
            'device_key' => $freeDeviceKey,
        ])->assertStatus(403)->assertJson(['restored' => false]);

        // 5. Genuine paid buyer still keeps uninterrupted access
        $this->withCookie($cookieName, $paidKey)
            ->get(route('sod.show', $stream->slug))
            ->assertOk()
            ->assertSee('freeToPaid7');
    }

    public function test_free_sod_does_not_send_confirmation_email_or_sms_ticket_unless_paid(): void
    {
        Mail::fake();

        $smsMessages = [];
        $this->app->instance(SmsService::class, new class($smsMessages) extends SmsService
        {
            public function __construct(public array &$captured) {}

            public function send(string $phone, string $message): bool
            {
                $this->captured[] = ['phone' => $phone, 'message' => $message];

                return true;
            }
        });

        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => ['authorization_url' => 'https://checkout.paystack.com/paid-after-free'],
            ], 200),
            'https://api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => ['status' => 'success'],
            ], 200),
        ]);

        $paystack = PaymentGateway::where('code', 'paystack')->firstOrFail();
        $paystack->update(['secret_key' => 'sk_test_free_vs_paid_notify', 'is_active' => true]);

        // 1. Admin creates a FREE scheduled SOD stream (sod_price = 0)
        $stream = LiveStream::factory()->create([
            'title' => 'Free Community Broadcast',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=freeNoMail1',
            'embed_url' => 'https://www.youtube.com/embed/freeNoMail1',
            'status' => 'scheduled',
            'scheduled_at' => now()->addDay(),
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 0,
            'sod_currency' => 'KES',
        ]);

        // Page must NOT display payment/paywall wording when stream is free
        $this->get(route('sod.show', $stream->slug))
            ->assertOk()
            ->assertSee('FREE STREAM')
            ->assertSee('Access Free Stream')
            ->assertDontSee('Pay &amp; Reserve Pass', false)
            ->assertDontSee('Pre-Pay');

        // Viewer unlocks free SOD with both email and phone -> NO confirmation email or SMS ticket sent, NO "Payment confirmed" banner
        $unlockRedirect = $this->post(route('sod.purchase', $stream->slug), [
            'buyer_name' => 'Free Viewer',
            'buyer_email' => 'freefan@example.com',
            'buyer_phone' => '0712345678',
        ]);
        $unlockRedirect->assertRedirect(route('sod.show', $stream->slug));

        $freePass = StreamAccessPass::where('buyer_email', 'freefan@example.com')->firstOrFail();
        Mail::assertNothingSent();
        $this->assertCount(0, $smsMessages);

        // Unlocked free waiting page shows free-access text instead of "Payment confirmed" or "Paid Access Active"
        $cookieName = StreamAccessPass::deviceCookieName($stream->id);
        $freeDeviceKey = (string) session('sod_device_key');
        $this->withCookie($cookieName, $freeDeviceKey)
            ->get(route('sod.show', $stream->slug))
            ->assertOk()
            ->assertSee('Free Stream Access Ready')
            ->assertDontSee('Payment confirmed')
            ->assertDontSee('Paid Access Active')
            ->assertDontSee('Pass Confirmed');

        $stream->update(['status' => 'live', 'scheduled_at' => now()->subMinute()]);

        // Admin cannot trigger confirmation email/SMS resend on free pass
        $this->actingAs($this->superAdmin)
            ->post(route('admin.streams.sod.passes.resend', [$stream, $freePass]))
            ->assertRedirect()
            ->assertSessionHas('error');

        Mail::assertNothingSent();
        $this->assertCount(0, $smsMessages);

        // 2. Admin activates payment (KES 300)
        $this->actingAs($this->superAdmin)->put(route('admin.streams.update', $stream), [
            'title' => 'Free Community Broadcast',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=freeNoMail1',
            'embed_url' => 'https://www.youtube.com/embed/freeNoMail1',
            'status' => 'live',
            'is_active' => 1,
            'is_sod' => 1,
            'sod_price' => 300,
            'sod_currency' => 'KES',
        ])->assertRedirect(route('admin.streams.index'));

        // Initiating checkout (pending, NOT paid yet) does NOT send email or SMS
        auth()->logout();
        $this->post(route('sod.purchase', $stream->slug), [
            'buyer_name' => 'Paying Fan',
            'buyer_email' => 'payingfan@example.com',
            'buyer_phone' => '0722334455',
            'gateway_code' => 'paystack',
        ])->assertRedirect('https://checkout.paystack.com/paid-after-free');

        Mail::assertNothingSent();
        $this->assertCount(0, $smsMessages);

        $reference = $this->lastPaystackReference();
        $this->assertDatabaseMissing('stream_access_passes', ['order_reference' => $reference]);

        // 3. Only once payment is verified via Paystack callback -> pass is created paid and notifications ARE sent
        $this->get(route('sod.callback', [
            'gateway' => 'paystack',
            'reference' => $reference,
        ]))->assertRedirect(route('sod.show', $stream->slug));

        $paidPass = StreamAccessPass::where('order_reference', $reference)->firstOrFail();
        $this->assertSame('paid', $paidPass->status);

        Mail::assertSent(SodPassConfirmationMail::class, 1);
        $this->assertCount(1, $smsMessages);
        $this->assertSame('+254722334455', $smsMessages[0]['phone']);
    }

    public function test_admin_can_flush_legacy_free_passes_and_migration_revokes_paid_stream_free_passes(): void
    {
        $paidStream = LiveStream::factory()->create([
            'title' => 'Legacy Free Flush Stream',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=flushTest11',
            'embed_url' => 'https://www.youtube.com/embed/flushTest11',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 500,
            'sod_currency' => 'KES',
        ]);

        // Legacy free pass saved before update (gateway_code='paystack', amount=0, external_reference='FREE-SOD')
        $legacyFreePass = StreamAccessPass::create([
            'live_stream_id' => $paidStream->id,
            'gateway_code' => 'paystack',
            'order_reference' => 'KTV-SOD-LEGACYFREE1',
            'external_reference' => 'FREE-SOD',
            'buyer_name' => 'Legacy Free User',
            'amount' => 0,
            'currency' => 'KES',
            'status' => 'paid',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'device_fingerprint_hash' => hash('sha256', 'legacy_free_device_key_1234567890abcd'),
            'paid_at' => now()->subHour(),
            'expires_at' => now()->addDay(),
        ]);

        $genuinePass = StreamAccessPass::create([
            'live_stream_id' => $paidStream->id,
            'gateway_code' => 'paystack',
            'order_reference' => 'KTV-SOD-GENUINEPAID1',
            'external_reference' => 'KTV-SOD-GENUINEPAID1',
            'buyer_name' => 'Paying Buyer',
            'amount' => 500,
            'currency' => 'KES',
            'status' => 'paid',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'device_fingerprint_hash' => hash('sha256', 'genuine_device_key_1234567890abcdef'),
            'paid_at' => now()->subHour(),
            'expires_at' => now()->addDay(),
        ]);

        // Running the cleanup migration flushes legacy free passes immediately without touching genuine paid passes
        $migration = require database_path('migrations/2026_12_31_172948_revoke_free_passes_on_paid_sod_streams.php');
        $migration->up();

        $this->assertSame('revoked', $legacyFreePass->fresh()->status);
        $this->assertSame('paid', $genuinePass->fresh()->status);

        // Create another legacy free pass and verify Admin "Flush Free Passes" action revokes it cleanly
        $secondFreePass = StreamAccessPass::create([
            'live_stream_id' => $paidStream->id,
            'gateway_code' => 'free',
            'order_reference' => 'KTV-SOD-LEGACYFREE2',
            'external_reference' => 'FREE-SOD',
            'buyer_name' => 'Second Free User',
            'amount' => 0,
            'currency' => 'KES',
            'status' => 'paid',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'device_fingerprint_hash' => hash('sha256', 'second_free_device_key_1234567890ab'),
            'paid_at' => now()->subMinutes(30),
            'expires_at' => now()->addDay(),
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.streams.sod.flush-free-passes', $paidStream))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('revoked', $secondFreePass->fresh()->status);
        $this->assertSame('paid', $genuinePass->fresh()->status);
    }

    public function test_admin_can_inspect_and_sync_paystack_mpesa_and_card_payment_details_for_sod(): void
    {
        $paystack = PaymentGateway::where('code', 'paystack')->firstOrFail();
        $paystack->update(['secret_key' => 'sk_test_details_sync_123', 'is_active' => true]);

        $stream = LiveStream::factory()->create([
            'title' => 'Gusii Details Concert',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=detailsTest1',
            'embed_url' => 'https://www.youtube.com/embed/detailsTest1',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 3000,
            'sod_currency' => 'KES',
        ]);

        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => ['authorization_url' => 'https://checkout.paystack.com/details-card'],
            ], 200),
            'https://api.paystack.co/transaction/verify/KTV-SOD-SYNCPASS1' => Http::response([
                'status' => true,
                'data' => [
                    'id' => 99887766,
                    'status' => 'success',
                    'reference' => 'KTV-SOD-SYNCPASS1',
                    'receipt_number' => 'PAYSTACK-RCPT-101',
                    'amount' => 300000,
                    'fees' => 9000,
                    'currency' => 'KES',
                    'channel' => 'mobile_money',
                    'gateway_response' => 'Approved',
                    'ip_address' => '41.90.10.22',
                    'paid_at' => '2026-12-31T15:00:00Z',
                    'authorization' => [
                        'channel' => 'mobile_money',
                        'bank' => 'M-PESA',
                        'mobile_money_number' => '254712345678',
                        'country_code' => 'KE',
                    ],
                    'customer' => [
                        'email' => 'mpesapaystack@example.com',
                        'phone' => '+254712345678',
                        'first_name' => 'Grace',
                        'last_name' => 'Bosibori',
                    ],
                ],
            ], 200),
            'https://api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'id' => 55443322,
                    'status' => 'success',
                    'receipt_number' => 'CARD-RCPT-202',
                    'amount' => 300000,
                    'fees' => 11400,
                    'currency' => 'KES',
                    'channel' => 'card',
                    'gateway_response' => 'Successful',
                    'ip_address' => '102.210.5.9',
                    'authorization' => [
                        'channel' => 'card',
                        'brand' => 'visa',
                        'card_type' => 'visa DEBIT',
                        'last4' => '4242',
                        'exp_month' => '08',
                        'exp_year' => '2028',
                        'bank' => 'Equity Bank',
                        'country_code' => 'KE',
                    ],
                    'customer' => [
                        'email' => 'cardbuyer@example.com',
                    ],
                ],
            ], 200),
        ]);

        // 1. Card buyer completes Paystack checkout -> callback captures Visa 4242 & Equity Bank details
        $this->post(route('sod.purchase', $stream->slug), ['gateway_code' => 'paystack'])
            ->assertRedirect('https://checkout.paystack.com/details-card');

        $cardRef = $this->lastPaystackReference();
        $this->assertDatabaseMissing('stream_access_passes', ['order_reference' => $cardRef]);

        $this->get(route('sod.callback', [
            'gateway' => 'paystack',
            'reference' => $cardRef,
        ]))->assertRedirect(route('sod.show', $stream->slug));

        $cardPass = StreamAccessPass::where('order_reference', $cardRef)->firstOrFail();

        $cardPass->refresh();
        $this->assertSame('card', $cardPass->paymentDetails()['channel']);
        $this->assertSame('VISA •••• 4242', $cardPass->paymentChannelBadge());
        $this->assertSame(114.0, (float) $cardPass->paymentDetails()['fees']);
        $this->assertSame('Equity Bank', $cardPass->paymentDetails()['bank']);

        // 2. Older pending/paid Paystack M-Pesa pass synced manually by Admin pulls M-Pesa channel, number, fees & marks paid
        $pendingMpesaPass = StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'gateway_code' => 'paystack',
            'order_reference' => 'KTV-SOD-SYNCPASS1',
            'buyer_name' => 'SOD Viewer',
            'amount' => 3000,
            'currency' => 'KES',
            'status' => 'pending',
            'access_token' => StreamAccessPass::generateAccessToken(),
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.streams.sod.passes.sync', [$stream, $pendingMpesaPass]))
            ->assertRedirect()
            ->assertSessionHas('open_pass_id', $pendingMpesaPass->id)
            ->assertSessionHas('success');

        $pendingMpesaPass->refresh();
        $this->assertSame('paid', $pendingMpesaPass->status);
        $this->assertSame('mobile_money', $pendingMpesaPass->paymentDetails()['channel']);
        $this->assertSame('M-PESA', $pendingMpesaPass->paymentChannelBadge());
        $this->assertSame('Grace Bosibori', $pendingMpesaPass->buyer_name);
        $this->assertSame('+254712345678', $pendingMpesaPass->buyer_phone);
        $this->assertSame('mpesapaystack@example.com', $pendingMpesaPass->buyer_email);
        $this->assertSame(90.0, (float) $pendingMpesaPass->paymentDetails()['fees']);

        // 3. Admin Subscribers Report renders both channel badges and Details trigger
        $this->actingAs($this->superAdmin)
            ->get(route('admin.streams.sod', $stream))
            ->assertOk()
            ->assertSee('VISA •••• 4242')
            ->assertSee('M-PESA')
            ->assertSee('Details')
            ->assertSee('Sync Live Details from Gateway');
    }

    public function test_sod_report_sorts_confirmed_paid_first_and_filters_paid_active_cleanly_with_audit_details(): void
    {
        $stream = LiveStream::factory()->create([
            'title' => 'Ordering & Filter Verification',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=orderCheck1',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 300,
            'sod_currency' => 'KES',
            'sod_international_price' => 10,
            'sod_international_currency' => 'USD',
        ]);

        // Create older active paid pass, expired paid pass, newer pending pass, and revoked pass
        $activePaid = StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'gateway_code' => 'paystack',
            'order_reference' => 'KTV-SOD-ACTIVE001',
            'buyer_name' => 'Active Buyer',
            'amount' => 10,
            'currency' => 'USD',
            'status' => 'paid',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'paid_at' => now()->subHours(2),
            'expires_at' => now()->addDay(),
            'metadata' => [
                'pricing_country' => 'US',
                'is_international_pricing' => true,
                'buyer_ip' => '8.8.8.8',
                'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Version/17.0 Mobile/15E148 Safari/604.1',
            ],
        ]);

        $expiredPaid = StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'gateway_code' => 'paystack',
            'order_reference' => 'KTV-SOD-EXPIRED02',
            'buyer_name' => 'Expired Buyer',
            'amount' => 300,
            'currency' => 'KES',
            'status' => 'paid',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'paid_at' => now()->subDays(3),
            'expires_at' => now()->subDay(),
        ]);

        $newestPending = StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'gateway_code' => 'paystack',
            'order_reference' => 'KTV-SOD-PENDING03',
            'buyer_name' => 'Pending Attempt',
            'amount' => 300,
            'currency' => 'KES',
            'status' => 'pending',
            'access_token' => StreamAccessPass::generateAccessToken(),
        ]);

        $revokedPass = StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'gateway_code' => 'free',
            'order_reference' => 'KTV-SOD-REVOKED04',
            'buyer_name' => 'Revoked Free',
            'amount' => 0,
            'currency' => 'KES',
            'status' => 'revoked',
            'access_token' => StreamAccessPass::generateAccessToken(),
        ]);

        // Audit helpers format country, pricing tier, and user agent cleanly
        $audit = $activePaid->paymentDetails();
        $this->assertSame('United States (US)', $audit['country_label']);
        $this->assertSame('International Rate', $audit['pricing_tier']);
        $this->assertSame('8.8.8.8', $audit['ip_address']);
        $this->assertSame('Safari on iPhone (iOS)', $audit['device_summary']);

        // Default list orders Active/Paid FIRST -> Expired Paid -> Pending -> Revoked
        $defaultResp = $this->actingAs($this->superAdmin)->get(route('admin.streams.sod', $stream));
        $defaultResp->assertOk();
        $defaultResp->assertSeeInOrder([
            'KTV-SOD-ACTIVE001',
            'KTV-SOD-EXPIRED02',
            'KTV-SOD-PENDING03',
            'KTV-SOD-REVOKED04',
        ]);
        $defaultResp->assertSee('United States (US)')
            ->assertSee('International Rate')
            ->assertSee('Safari on iPhone (iOS)');

        // Filtering status=paid ('Paid / Active') excludes pending, revoked, AND expired passes
        $paidFilterResp = $this->actingAs($this->superAdmin)->get(route('admin.streams.sod', [
            'liveStream' => $stream,
            'status' => 'paid',
        ]));
        $paidFilterResp->assertOk()
            ->assertSee('KTV-SOD-ACTIVE001')
            ->assertDontSee('KTV-SOD-EXPIRED02')
            ->assertDontSee('KTV-SOD-PENDING03')
            ->assertDontSee('KTV-SOD-REVOKED04');

        // Filtering status=expired returns the expired pass cleanly
        $expiredFilterResp = $this->actingAs($this->superAdmin)->get(route('admin.streams.sod', [
            'liveStream' => $stream,
            'status' => 'expired',
        ]));
        $expiredFilterResp->assertOk()
            ->assertSee('KTV-SOD-EXPIRED02')
            ->assertDontSee('KTV-SOD-ACTIVE001');
    }

    public function test_sod_analytics_tracks_active_devices_watching_locations_and_payment_audit(): void
    {
        $stream = LiveStream::factory()->create([
            'title' => 'Live Device Analytics Show',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=analytics99',
            'embed_url' => 'https://www.youtube.com/embed/analytics99',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 300,
            'sod_currency' => 'KES',
        ]);

        $keKey = 'kenya_active_viewer_key_1234567890abcd';
        $kePass = StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'gateway_code' => 'paystack',
            'order_reference' => 'KTV-SOD-WATCHKE1',
            'buyer_name' => 'Faith Kemunto',
            'amount' => 300,
            'currency' => 'KES',
            'status' => 'paid',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'device_fingerprint_hash' => hash('sha256', $keKey),
            'paid_at' => now()->subMinutes(10),
            'expires_at' => now()->addDay(),
            'metadata' => [
                'pricing_country' => 'KE',
                'is_international_pricing' => false,
                'buyer_ip' => '41.90.10.22',
            ],
        ]);

        $idlePass = StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'gateway_code' => 'paystack',
            'order_reference' => 'KTV-SOD-IDLEPASS2',
            'buyer_name' => 'Idle Subscriber',
            'amount' => 300,
            'currency' => 'KES',
            'status' => 'paid',
            'access_token' => StreamAccessPass::generateAccessToken(),
            'device_fingerprint_hash' => hash('sha256', 'idle_viewer_key_1234567890abcdef123'),
            'paid_at' => now()->subHours(5),
            'expires_at' => now()->addDay(),
            'last_watched_at' => now()->subHour(),
            'metadata' => [
                'pricing_country' => 'KE',
            ],
        ]);

        $cookieName = StreamAccessPass::deviceCookieName($stream->id);

        // Viewer watches & sends heartbeat from Kenya on Android Chrome -> telemetry updated
        $this->withCookie($cookieName, $keKey)
            ->withHeaders([
                'CF-IPCountry' => 'KE',
                'User-Agent' => 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Chrome/120.0.0.0 Mobile Safari/537.36',
            ])
            ->get(route('sod.show', $stream->slug))
            ->assertOk();

        $this->withCredentials()
            ->withCookie($cookieName, $keKey)
            ->withHeaders(['CF-IPCountry' => 'KE'])
            ->getJson(route('sod.heartbeat', $stream->slug))
            ->assertOk();

        $kePass->refresh();
        $details = $kePass->paymentDetails();
        $this->assertTrue($kePass->isWatchingNow());
        $this->assertSame('KE', $details['watch_country']);
        $this->assertSame('Chrome on Android', $details['device_summary']);
        $this->assertSame(2, $details['watch_pings']);

        // Seed two recently-revoked legacy free passes that watched within the last 2 minutes;
        // analytics must NOT count already-revoked passes as active free/unpaid watchers.
        foreach (['KTV-SOD-REVFREE1', 'KTV-SOD-REVFREE2'] as $revRef) {
            StreamAccessPass::create([
                'live_stream_id' => $stream->id,
                'gateway_code' => 'free',
                'order_reference' => $revRef,
                'buyer_name' => 'Revoked Free Viewer',
                'amount' => 0,
                'currency' => 'KES',
                'status' => 'revoked',
                'access_token' => StreamAccessPass::generateAccessToken(),
                'device_fingerprint_hash' => hash('sha256', $revRef.'_key'),
                'paid_at' => now()->subMinutes(10),
                'expires_at' => now()->addDay(),
                'last_watched_at' => now()->subSeconds(30),
                'metadata' => [
                    'watch_country' => 'US',
                    'watch_user_agent' => 'Mozilla/5.0 (X11; Linux x86_64) Chrome/120.0.0.0 Safari/537.36',
                    'watch_pings' => 7,
                ],
            ]);
        }

        // Admin report renders live watching analytics, 100.0% Paid coverage, location & device tables
        $this->actingAs($this->superAdmin)
            ->get(route('admin.streams.sod', $stream))
            ->assertOk()
            ->assertSee('Active Devices Watching Now')
            ->assertSee('1 paid verified')
            ->assertSee('100.0% Paid')
            ->assertSee('2 recently revoked (blocked)')
            ->assertDontSee('free/unpaid')
            ->assertSee('Locations &amp; Regional Audit (Watching vs Paid)', false)
            ->assertSee('Kenya (KE)')
            ->assertSee('Chrome on Android')
            ->assertViewHas('deviceAnalytics', fn ($devices) => $devices->pluck('device')->doesntContain('Chrome on Linux'))
            ->assertSee('Watching Now (1)');

        // status=watching filters strictly to currently authorized watching devices (excludes idle and revoked)
        $this->actingAs($this->superAdmin)
            ->get(route('admin.streams.sod', ['liveStream' => $stream, 'status' => 'watching']))
            ->assertOk()
            ->assertSee('KTV-SOD-WATCHKE1')
            ->assertDontSee('KTV-SOD-IDLEPASS2')
            ->assertDontSee('KTV-SOD-REVFREE1');

        // status=recently_revoked lets admin inspect recently blocked passes in 1 click
        $this->actingAs($this->superAdmin)
            ->get(route('admin.streams.sod', ['liveStream' => $stream, 'status' => 'recently_revoked']))
            ->assertOk()
            ->assertSee('KTV-SOD-REVFREE1')
            ->assertDontSee('KTV-SOD-WATCHKE1');
    }

    public function test_admin_can_generate_single_device_vip_stream_link_that_blocks_multiple_devices(): void
    {
        $stream = LiveStream::create([
            'title' => 'Paid Exclusive Concert',
            'slug' => 'paid-exclusive-concert',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'is_active' => true,
            'status' => 'live',
            'is_sod' => true,
            'sod_price' => 1000,
            'sod_currency' => 'KES',
            'serve_on_main_live' => false,
        ]);

        // 1. Admin creates a private single-device share link on a paid SOD stream
        $this->actingAs($this->superAdmin)
            ->post(route('admin.streams.sod.share-links.store', $stream), [
                'label' => 'Guest John',
                'validity' => '7d',
            ])
            ->assertRedirect();

        /** @var StreamAccessPass $vipPass */
        $vipPass = StreamAccessPass::where('live_stream_id', $stream->id)
            ->where('gateway_code', StreamAccessPass::GATEWAY_ADMIN_SHARE)
            ->firstOrFail();

        $this->assertTrue($vipPass->isAdminShareLink());
        $this->assertFalse($vipPass->isFreePass());
        $this->assertFalse($vipPass->isBoundToDevice());
        $this->assertSame('Guest John', $vipPass->buyer_name);

        // Live Stream Studio shows a direct Share Links button without VIP label
        $this->actingAs($this->superAdmin)
            ->get(route('admin.streams.index'))
            ->assertOk()
            ->assertSee('Share Links')
            ->assertDontSee('VIP');

        // Link appears cleanly in admin console without inflating financial checkout counts or exposing VIP labels
        $this->actingAs($this->superAdmin)
            ->get(route('admin.streams.sod', $stream))
            ->assertOk()
            ->assertSee('Private Stream Share Links')
            ->assertSee('Guest John')
            ->assertSee('Ready')
            ->assertDontSee('VIP')
            ->assertDontSee('locked to the first device')
            ->assertSee('0 paid passes')
            ->assertSee('0 of 0 checkouts');

        // Flushing free passes on the paid stream does NOT revoke admin VIP links
        $this->actingAs($this->superAdmin)
            ->post(route('admin.streams.sod.flush-free-passes', $stream))
            ->assertRedirect();
        $this->assertSame('paid', $vipPass->fresh()->status);

        // Switch out of superAdmin session to simulate real unauthenticated viewers
        auth()->logout();
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        // 2. Social/messaging preview crawlers (WhatsApp, Facebook) do NOT consume the 1-device lock
        $this->withHeaders(['User-Agent' => 'WhatsApp/2.23.20.0 A'])
            ->get(route('sod.share', $vipPass->access_token))
            ->assertOk()
            ->assertSee('og:title', false);

        $this->assertFalse($vipPass->fresh()->isBoundToDevice());

        // 3. First real device opens the link -> binds atomically and redirects to stream with device cookie
        $cookieName = StreamAccessPass::deviceCookieName($stream->id);
        $device1Claim = $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) Safari/604.1'])
            ->get(route('sod.share', $vipPass->access_token));

        $device1Claim->assertRedirect(route('sod.show', $stream->slug));
        $device1Claim->assertCookie($cookieName);

        $device1Cookie = $device1Claim->getCookie($cookieName);
        $this->assertNotNull($device1Cookie);

        $vipPass->refresh();
        $this->assertTrue($vipPass->isBoundToDevice());

        // Device 1 streams and sends heartbeat cleanly without VIP or security lock badges
        $this->withCookie($cookieName, $device1Cookie->getValue())
            ->get(route('sod.show', $stream->slug))
            ->assertOk()
            ->assertSee('Stream Access Active')
            ->assertDontSee('VIP')
            ->assertDontSee('Locked to This Device');

        $this->withCredentials()
            ->withCookie($cookieName, $device1Cookie->getValue())
            ->getJson(route('sod.heartbeat', $stream->slug))
            ->assertOk()
            ->assertJson(['authorized' => true]);

        // Re-opening the share link on the SAME bound Device 1 still works
        $this->withCookie($cookieName, $device1Cookie->getValue())
            ->get(route('sod.share', $vipPass->access_token))
            ->assertRedirect(route('sod.show', $stream->slug));

        // 4. Opening the same link on a SECOND device (no Device 1 cookies at all) is BLOCKED (403) silently without revealing lock mechanics
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];

        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Linux; Android 14; Pixel 8) Chrome/120.0.0.0'])
            ->get(route('sod.share', $vipPass->access_token))
            ->assertForbidden()
            ->assertSee('This stream link cannot be opened')
            ->assertDontSee('VIP')
            ->assertDontSee('bound to another device');

        $vipPass->refresh();
        $this->assertSame(1, $vipPass->paymentDetails()['multi_device_blocked_count']);

        // Admin dashboard manages the private share link separately WITHOUT populating active watching, devices, locations, or subscriber watch list
        $this->actingAs($this->superAdmin)
            ->get(route('admin.streams.sod', $stream))
            ->assertOk()
            ->assertSee('Active (1 Device)')
            ->assertSee('1 multi-device block')
            ->assertViewHas('watchingNowCount', 0)
            ->assertViewHas('activeSubscribersCount', 0)
            ->assertViewHas('deviceAnalytics', fn ($devices) => $devices->isEmpty())
            ->assertViewHas('locationAnalytics', fn ($locs) => $locs->isEmpty())
            ->assertViewHas('passes', fn ($passes) => $passes->total() === 0);

        // 5. Admin can reset the device lock so a replacement device can claim it
        $this->actingAs($this->superAdmin)
            ->patch(route('admin.streams.sod.share-links.reset-device', [$stream, $vipPass]))
            ->assertRedirect();

        $this->assertFalse($vipPass->fresh()->isBoundToDevice());

        // Switch back to guest viewer for replacement device check
        auth()->logout();
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        // Old Device 1 is now rejected and replacement Device 2 can claim the link
        $this->withCredentials()
            ->withCookie($cookieName, $device1Cookie->getValue())
            ->getJson(route('sod.heartbeat', $stream->slug))
            ->assertForbidden();

        $this->defaultCookies = [];
        $this->unencryptedCookies = [];

        $device2Claim = $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Chrome/121.0.0.0'])
            ->get(route('sod.share', $vipPass->access_token));
        $device2Claim->assertRedirect(route('sod.show', $stream->slug));
        $device2Cookie = $device2Claim->getCookie($cookieName);
        $this->assertNotNull($device2Cookie);

        // 6. Revoking the link immediately blocks even the bound device
        $this->actingAs($this->superAdmin)
            ->patch(route('admin.streams.sod.passes.status', [$stream, $vipPass]), [
                'status' => 'revoked',
            ])
            ->assertRedirect();

        auth()->logout();
        $this->app['auth']->forgetGuards();

        $this->withCookie($cookieName, $device2Cookie->getValue())
            ->get(route('sod.share', $vipPass->access_token))
            ->assertForbidden()
            ->assertSee('This stream link is no longer active');

        $this->withCredentials()
            ->withCookie($cookieName, $device2Cookie->getValue())
            ->getJson(route('sod.heartbeat', $stream->slug))
            ->assertForbidden();
    }

    public function test_paystack_webhook_and_admin_batch_sync_settle_pending_sod_passes_without_blocking(): void
    {
        Mail::fake();

        $gateway = PaymentGateway::updateOrCreate(
            ['code' => 'paystack'],
            [
                'name' => 'Paystack',
                'provider_label' => 'Paystack',
                'is_active' => true,
                'is_test_mode' => false,
                'public_key' => 'pk_live_test_key',
                'secret_key' => 'sk_live_test_secret',
                'currency' => 'KES',
                'display_order' => 1,
            ]
        );

        $stream = LiveStream::create([
            'title' => 'Webhook & Batch Sync Concert',
            'slug' => 'webhook-batch-sync-concert',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'is_active' => true,
            'status' => 'live',
            'is_sod' => true,
            'sod_price' => 1000,
            'sod_currency' => 'KES',
            'serve_on_main_live' => false,
        ]);

        $webhookPass = StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'payment_gateway_id' => $gateway->id,
            'gateway_code' => 'paystack',
            'order_reference' => 'KTV-SOD-WEBHOOK1',
            'buyer_name' => 'SOD Viewer',
            'amount' => 1000,
            'currency' => 'KES',
            'status' => 'pending',
            'access_token' => StreamAccessPass::generateAccessToken(),
        ]);

        $batchPass = StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'payment_gateway_id' => $gateway->id,
            'gateway_code' => 'paystack',
            'order_reference' => 'KTV-SOD-BATCHPAY2',
            'buyer_name' => 'SOD Viewer',
            'amount' => 1000,
            'currency' => 'KES',
            'status' => 'pending',
            'access_token' => StreamAccessPass::generateAccessToken(),
        ]);

        $abandonedPass = StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'payment_gateway_id' => $gateway->id,
            'gateway_code' => 'paystack',
            'order_reference' => 'KTV-SOD-ABANDON3',
            'buyer_name' => 'SOD Viewer',
            'amount' => 1000,
            'currency' => 'KES',
            'status' => 'pending',
            'access_token' => StreamAccessPass::generateAccessToken(),
        ]);

        // 1. Live Paystack fallback checkout screen never shows manual bypass button; shows Verify Payment button
        Http::fake([
            'https://api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => ['status' => 'abandoned'],
            ], 200),
            'https://api.paystack.co/transaction*' => Http::response([
                'status' => true,
                'data' => [
                    [
                        'reference' => 'KTV-SOD-BATCHPAY2',
                        'status' => 'success',
                        'amount' => 100000,
                        'currency' => 'KES',
                        'channel' => 'mobile_money',
                        'authorization' => [
                            'channel' => 'mobile_money',
                            'bank' => 'MPESA',
                            'mobile_money_number' => '0722000111',
                        ],
                        'customer' => [
                            'email' => 'batchbuyer@example.com',
                            'first_name' => 'Batch',
                            'last_name' => 'Buyer',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->get(route('sod.checkout', $abandonedPass->order_reference))
            ->assertOk()
            ->assertSee('Verify Payment &amp; Unlock Stream', false)
            ->assertDontSee('Confirm Payment &amp; Watch Stream', false);

        // 2. Signed Paystack webhook marks SOD pass paid immediately even before browser returns
        $payload = json_encode([
            'event' => 'charge.success',
            'data' => [
                'reference' => 'KTV-SOD-WEBHOOK1',
                'status' => 'success',
                'amount' => 100000,
                'currency' => 'KES',
                'channel' => 'mobile_money',
                'authorization' => [
                    'channel' => 'mobile_money',
                    'bank' => 'MPESA',
                    'mobile_money_number' => '0711999888',
                ],
                'customer' => [
                    'email' => 'webhookbuyer@example.com',
                    'first_name' => 'Webhook',
                    'last_name' => 'Buyer',
                ],
            ],
        ]);
        $signature = hash_hmac('sha512', (string) $payload, 'sk_live_test_secret');

        $this->call(
            'POST',
            route('paystack.webhook'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_PAYSTACK_SIGNATURE' => $signature,
            ],
            (string) $payload
        )->assertOk()->assertJson(['status' => 'received']);

        $webhookPass->refresh();
        $this->assertSame('paid', $webhookPass->status);
        $this->assertSame('webhookbuyer@example.com', $webhookPass->buyer_email);

        // When webhook buyer lands on callback URL later, device binds cleanly
        $this->get(route('sod.callback', [
            'gateway' => 'paystack',
            'reference' => 'KTV-SOD-WEBHOOK1',
        ]))->assertRedirect(route('sod.show', $stream->slug));

        $this->assertNotNull($webhookPass->fresh()->device_fingerprint_hash);

        // 3. Admin batch sync settles KTV-SOD-BATCHPAY2 while leaving abandonedPass pending
        $this->actingAs($this->superAdmin)
            ->post(route('admin.streams.sod.sync-pending', $stream))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('paid', $batchPass->fresh()->status);
        $this->assertSame('Batch Buyer', $batchPass->fresh()->buyer_name);
        $this->assertSame('pending', $abandonedPass->fresh()->status);
    }

    public function test_abandoned_paystack_checkout_does_not_create_pending_pass_and_webhook_creates_paid_pass(): void
    {
        Mail::fake();

        $gateway = PaymentGateway::updateOrCreate(
            ['code' => 'paystack'],
            [
                'name' => 'Paystack',
                'provider_label' => 'Paystack',
                'is_active' => true,
                'is_test_mode' => false,
                'public_key' => 'pk_live_test_key',
                'secret_key' => 'sk_live_test_secret',
                'currency' => 'KES',
                'display_order' => 1,
            ]
        );

        $stream = LiveStream::create([
            'title' => 'Zero Pending Concert',
            'slug' => 'zero-pending-concert',
            'platform' => 'youtube',
            'stream_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'is_active' => true,
            'status' => 'live',
            'is_sod' => true,
            'sod_price' => 500,
            'sod_currency' => 'KES',
            'serve_on_main_live' => false,
        ]);

        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => ['authorization_url' => 'https://checkout.paystack.com/deferred-123'],
            ], 200),
            'https://api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => ['status' => 'abandoned'],
            ], 200),
        ]);

        // 1. User initiates Paystack checkout -> zero pending rows in DB
        $this->post(route('sod.purchase', $stream->slug), [
            'buyer_name' => 'Deferred Buyer',
            'buyer_email' => 'deferred@example.com',
            'buyer_phone' => '0722999111',
            'gateway_code' => 'paystack',
        ])->assertRedirect('https://checkout.paystack.com/deferred-123');

        $ref = $this->lastPaystackReference();
        $this->assertNotEmpty($ref);
        $this->assertDatabaseCount('stream_access_passes', 0);

        // 2. If user abandons/cancels on Paystack callback, still ZERO rows created in stream_access_passes
        $this->get(route('sod.callback', [
            'gateway' => 'paystack',
            'reference' => $ref,
        ]))->assertRedirect(route('sod.show', $stream->slug));

        $this->assertDatabaseCount('stream_access_passes', 0);

        // 3. When user later pays and webhook confirms charge.success -> pass is created directly as paid
        $payload = json_encode([
            'event' => 'charge.success',
            'data' => [
                'reference' => $ref,
                'status' => 'success',
                'amount' => 50000,
                'currency' => 'KES',
                'channel' => 'mobile_money',
                'authorization' => ['channel' => 'mobile_money', 'bank' => 'MPESA'],
                'metadata' => ['type' => 'sod_stream', 'live_stream_id' => $stream->id],
                'customer' => ['email' => 'deferred@example.com'],
            ],
        ]);
        $sig = hash_hmac('sha512', (string) $payload, 'sk_live_test_secret');

        $this->call('POST', route('paystack.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => $sig,
        ], (string) $payload)->assertOk();

        $this->assertDatabaseHas('stream_access_passes', [
            'order_reference' => $ref,
            'status' => 'paid',
            'buyer_name' => 'Deferred Buyer',
        ]);
    }

    private function lastPaystackReference(): string
    {
        $recorded = Http::recorded(fn ($request): bool => $request->url() === 'https://api.paystack.co/transaction/initialize');

        return (string) ($recorded->last()[0]['reference'] ?? '');
    }
}
