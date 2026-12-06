<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventScanner;
use App\Models\EventTicket;
use App\Models\EventTicketOrder;
use App\Models\EventTicketScan;
use App\Models\EventTicketType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventScannerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(
            ['slug' => 'super-admin'],
            ['name' => 'Super Admin']
        );

        $this->admin = User::factory()->create([
            'is_active' => true,
        ]);
        $this->admin->roles()->syncWithoutDetaching([$adminRole->id]);
    }

    /**
     * @return array{event: Event, tier: EventTicketType, ticket: EventTicket}
     */
    protected function createEventWithTicket(string $title, string $slug): array
    {
        $event = Event::create([
            'title' => $title,
            'slug' => $slug,
            'venue' => 'Kisii Sports Club',
            'city' => 'Kisii',
            'starts_at' => now()->addDays(3),
            'currency' => 'KES',
            'is_published' => true,
        ]);

        $tier = EventTicketType::create([
            'event_id' => $event->id,
            'name' => 'VIP Pass',
            'price' => 500,
            'is_active' => true,
        ]);

        $order = EventTicketOrder::create([
            'event_id' => $event->id,
            'event_ticket_type_id' => $tier->id,
            'gateway_code' => 'mpesa',
            'order_reference' => EventTicketOrder::generateReference(),
            'buyer_name' => 'Jane Kemunto',
            'buyer_phone' => '254712345678',
            'buyer_email' => 'jane@example.com',
            'quantity' => 1,
            'unit_price' => 500,
            'total_amount' => 500,
            'currency' => 'KES',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $ticket = EventTicket::create([
            'event_ticket_order_id' => $order->id,
            'event_id' => $event->id,
            'event_ticket_type_id' => $tier->id,
            'ticket_code' => EventTicket::generateTicketCode(),
            'access_token' => EventTicket::generateAccessToken(),
            'attendee_name' => 'Jane Kemunto',
            'attendee_phone' => '254712345678',
            'attendee_email' => 'jane@example.com',
            'status' => 'valid',
        ]);

        return compact('event', 'tier', 'ticket');
    }

    public function test_admin_can_create_multiple_scanners_with_4_digit_codes_for_one_event(): void
    {
        $data = $this->createEventWithTicket('Dunda Mtaani Tour', 'dunda-mtaani-tour');
        $event = $data['event'];

        $this->actingAs($this->admin)
            ->post(route('admin.events.scanners.store', $event), ['name' => 'Main Gate A'])
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->post(route('admin.events.scanners.store', $event), ['name' => 'VIP Entrance B'])
            ->assertRedirect();

        $scanners = $event->scanners()->get();
        $this->assertCount(2, $scanners);

        foreach ($scanners as $scanner) {
            $this->assertMatchesRegularExpression('/^\d{4}$/', $scanner->activation_code);
            $this->assertTrue($scanner->is_active);
            $this->assertNotEmpty($scanner->scanner_token);
        }

        $this->assertNotSame($scanners[0]->activation_code, $scanners[1]->activation_code);
        $this->assertNotSame($scanners[0]->scanner_token, $scanners[1]->scanner_token);

        // Admin tickets page displays both scanners and their 4-digit codes
        $this->actingAs($this->admin)
            ->get(route('admin.events.tickets', $event))
            ->assertOk()
            ->assertSee('Main Gate A')
            ->assertSee('VIP Entrance B')
            ->assertSee($scanners[0]->activation_code)
            ->assertSee($scanners[1]->activation_code);
    }

    public function test_public_scanner_requires_4_digit_activation_code_before_scanning(): void
    {
        $data = $this->createEventWithTicket('Kisii Gospel Night', 'kisii-gospel-night');
        $event = $data['event'];
        $ticket = $data['ticket'];

        $scanner = EventScanner::create([
            'event_id' => $event->id,
            'name' => 'Gate 1',
            'scanner_token' => EventScanner::generateToken(),
            'activation_code' => '4829',
            'is_active' => true,
        ]);

        // Public link opens activation gate (not scanner)
        $this->get(route('scanner.show', $scanner->scanner_token))
            ->assertOk()
            ->assertSee('Activate Scanner')
            ->assertDontSee('QR Camera Scanner');

        // Unactivated scan attempt is blocked with 403
        $this->postJson(route('scanner.verify', $scanner->scanner_token), [
            'code' => $ticket->ticket_code,
        ])->assertStatus(403);

        // Wrong 4-digit code is rejected
        $this->post(route('scanner.activate', $scanner->scanner_token), [
            'activation_code' => '9999',
        ])->assertRedirect()->assertSessionHas('error');

        // Correct 4-digit code unlocks scanner
        $this->post(route('scanner.activate', $scanner->scanner_token), [
            'activation_code' => '4829',
        ])->assertRedirect(route('scanner.show', $scanner->scanner_token));

        $this->get(route('scanner.show', $scanner->scanner_token))
            ->assertOk()
            ->assertSee('QR Camera Scanner');
    }

    public function test_scanner_admits_ticket_records_audit_and_blocks_duplicate_and_cross_event_fraud(): void
    {
        $eventA = $this->createEventWithTicket('Event Alpha', 'event-alpha');
        $eventB = $this->createEventWithTicket('Event Beta', 'event-beta');

        $scannerA1 = EventScanner::create([
            'event_id' => $eventA['event']->id,
            'name' => 'Alpha Gate 1',
            'scanner_token' => EventScanner::generateToken(),
            'activation_code' => '1234',
            'is_active' => true,
        ]);

        $scannerA2 = EventScanner::create([
            'event_id' => $eventA['event']->id,
            'name' => 'Alpha Gate 2',
            'scanner_token' => EventScanner::generateToken(),
            'activation_code' => '5678',
            'is_active' => true,
        ]);

        // Activate Scanner A1
        $this->post(route('scanner.activate', $scannerA1->scanner_token), ['activation_code' => '1234']);

        // 1. Cross-event fraud attempt: scan Event B's ticket on Event A's scanner -> REJECTED!
        $this->postJson(route('scanner.verify', $scannerA1->scanner_token), [
            'code' => $eventB['ticket']->ticket_code.' | '.$eventB['ticket']->passUrl(),
        ])->assertStatus(422)->assertJson(['status' => 'wrong_event']);

        $this->assertSame('valid', $eventB['ticket']->fresh()->status);

        // 2. Valid scan of Event A ticket via full QR payload -> ADMITTED!
        $this->postJson(route('scanner.verify', $scannerA1->scanner_token), [
            'code' => $eventA['ticket']->ticket_code.' | '.$eventA['ticket']->passUrl(),
        ])->assertOk()->assertJson([
            'status' => 'admitted',
            'ticket' => [
                'ticket_code' => $eventA['ticket']->ticket_code,
                'attendee_name' => 'Jane Kemunto',
            ],
        ]);

        $admittedTicket = $eventA['ticket']->fresh();
        $this->assertSame('checked_in', $admittedTicket->status);
        $this->assertSame($scannerA1->id, $admittedTicket->checked_in_scanner_id);
        $this->assertNotNull($admittedTicket->checked_in_at);
        $this->assertSame(1, $scannerA1->fresh()->scans_count);

        // 3. Duplicate scan attempt on Scanner A2 -> BLOCKED (409) & identifies Scanner A1!
        $this->post(route('scanner.activate', $scannerA2->scanner_token), ['activation_code' => '5678']);

        $this->postJson(route('scanner.verify', $scannerA2->scanner_token), [
            'code' => $eventA['ticket']->ticket_code,
        ])->assertStatus(409)->assertJson([
            'status' => 'already_checked_in',
        ]);

        // Audit trail captured all 3 scans (wrong_event, admitted, already_checked_in)
        $this->assertSame(3, EventTicketScan::where('event_id', $eventA['event']->id)->count());

        // Admin Tickets & Audit page shows which scanner admitted the ticket and the audit log
        $this->actingAs($this->admin)
            ->get(route('admin.events.tickets', $eventA['event']))
            ->assertOk()
            ->assertSee('Alpha Gate 1')
            ->assertSee('Gate Scanner Audit Trail');
    }

    public function test_rotating_code_or_disabling_scanner_immediately_revokes_active_session(): void
    {
        $data = $this->createEventWithTicket('Security Test Event', 'security-test-event');

        $scanner = EventScanner::create([
            'event_id' => $data['event']->id,
            'name' => 'VIP Gate',
            'scanner_token' => EventScanner::generateToken(),
            'activation_code' => '7777',
            'is_active' => true,
        ]);

        // Activate scanner
        $this->post(route('scanner.activate', $scanner->scanner_token), ['activation_code' => '7777']);

        // Admin rotates 4-digit activation code -> previous device is immediately locked out
        $this->actingAs($this->admin)
            ->patch(route('admin.events.scanners.regenerate-code', [$data['event'], $scanner]))
            ->assertRedirect();

        $this->assertNotSame('7777', $scanner->fresh()->activation_code);

        $this->postJson(route('scanner.verify', $scanner->scanner_token), [
            'code' => $data['ticket']->ticket_code,
        ])->assertStatus(403);

        // Re-activate with new code, then disable scanner -> immediately blocked
        $newCode = $scanner->fresh()->activation_code;
        $this->post(route('scanner.activate', $scanner->scanner_token), ['activation_code' => $newCode]);

        $this->actingAs($this->admin)
            ->patch(route('admin.events.scanners.toggle', [$data['event'], $scanner]))
            ->assertRedirect();

        $this->assertFalse($scanner->fresh()->is_active);

        $this->postJson(route('scanner.verify', $scanner->scanner_token), [
            'code' => $data['ticket']->ticket_code,
        ])->assertStatus(403);
    }

    public function test_admin_can_open_scanner_details_rename_filter_and_export_csv(): void
    {
        $data = $this->createEventWithTicket('Audit Detail Event', 'audit-detail-event');
        $event = $data['event'];
        $ticket = $data['ticket'];

        $scanner = EventScanner::create([
            'event_id' => $event->id,
            'name' => 'South Gate',
            'scanner_token' => EventScanner::generateToken(),
            'activation_code' => '3141',
            'is_active' => true,
        ]);

        // Activate and perform one valid scan + one duplicate scan
        $this->post(route('scanner.activate', $scanner->scanner_token), ['activation_code' => '3141']);
        $this->postJson(route('scanner.verify', $scanner->scanner_token), ['code' => $ticket->ticket_code])->assertOk();
        $this->postJson(route('scanner.verify', $scanner->scanner_token), ['code' => $ticket->ticket_code])->assertStatus(409);

        // Admin opens scanner details page
        $this->actingAs($this->admin)
            ->get(route('admin.events.scanners.show', [$event, $scanner]))
            ->assertOk()
            ->assertSee('South Gate')
            ->assertSee('3141')
            ->assertSee('Jane Kemunto')
            ->assertSee('VIP Pass');

        // Filter by duplicates only
        $this->actingAs($this->admin)
            ->get(route('admin.events.scanners.show', [$event, $scanner, 'result' => 'already_checked_in']))
            ->assertOk()
            ->assertSee('already checked in');

        // Rename scanner
        $this->actingAs($this->admin)
            ->put(route('admin.events.scanners.update', [$event, $scanner]), ['name' => 'South VIP Gate'])
            ->assertRedirect();

        $this->assertSame('South VIP Gate', $scanner->fresh()->name);

        // Export scanner CSV audit report
        $export = $this->actingAs($this->admin)
            ->get(route('admin.events.scanners.export', [$event, $scanner]));
        $export->assertOk();
        $export->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $export->streamedContent();
        $this->assertStringContainsString('South VIP Gate', $csv);
        $this->assertStringContainsString($ticket->ticket_code, $csv);
        $this->assertStringContainsString('admitted', $csv);
        $this->assertStringContainsString('already_checked_in', $csv);
    }
}
