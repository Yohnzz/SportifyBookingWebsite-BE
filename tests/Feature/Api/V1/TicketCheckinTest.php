<?php

namespace Tests\Feature\Api\V1;

use App\Enums\BookingStatus;
use App\Enums\TicketStatus;
use App\Models\Lapangan;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TicketCheckinTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_penyewa_can_view_own_tickets_and_get_qr_data(): void
    {
        $penyewa = User::where('username', 'penyewa1')->first();
        Sanctum::actingAs($penyewa);

        $response = $this->getJson('/api/v1/tickets');

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'ticket_code', 'status', 'booking_code'],
                ],
            ]);

        $ticket = Ticket::whereHas('booking', fn ($b) => $b->where('user_id', $penyewa->id))->first();
        $qrResponse = $this->getJson("/api/v1/tickets/{$ticket->id}/qr");

        $qrResponse->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'data' => ['ticket_code', 'qr_token', 'booking_code', 'field_name', 'date', 'time'],
            ]);
    }

    public function test_petugas_can_validate_and_confirm_checkin(): void
    {
        $petugas1 = User::where('username', 'petugas1')->first();
        Sanctum::actingAs($petugas1);

        $assignedFields = $petugas1->assignedFields()->pluck('lapangan.id')->toArray();
        $ticket = Ticket::whereHas('booking', fn ($b) => $b->whereIn('lapangan_id', $assignedFields))
            ->where('status', TicketStatus::Active)
            ->first();

        $this->assertNotNull($ticket);

        // 1. Validate
        $validateRes = $this->postJson('/api/v1/petugas/check-in/validate', [
            'token' => $ticket->ticket_code,
        ]);

        $validateRes->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.can_checkin', true);

        // 2. Confirm
        $confirmRes = $this->postJson('/api/v1/petugas/check-in/confirm', [
            'token' => $ticket->ticket_code,
        ]);

        $confirmRes->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.validation_result', 'valid');

        $ticket->refresh();
        $this->assertEquals(TicketStatus::Used, $ticket->status);
        $this->assertEquals(BookingStatus::Completed, $ticket->booking->status);

        // 3. Double Check-In Attempt - Must fail
        $secondConfirm = $this->postJson('/api/v1/petugas/check-in/confirm', [
            'token' => $ticket->ticket_code,
        ]);

        $secondConfirm->assertStatus(409)
            ->assertJson(['success' => false]);
    }

    public function test_petugas_cannot_checkin_ticket_for_unassigned_field(): void
    {
        $petugas2 = User::where('username', 'petugas2')->first(); // only assigned to field 3
        Sanctum::actingAs($petugas2);

        // Ticket for field 1 (not assigned to petugas2)
        $field1 = Lapangan::first();
        $ticket = Ticket::whereHas('booking', fn ($b) => $b->where('lapangan_id', $field1->id))->first();

        if ($ticket) {
            $response = $this->postJson('/api/v1/petugas/check-in/validate', [
                'token' => $ticket->ticket_code,
            ]);

            $response->assertStatus(403)
                ->assertJson(['success' => false]);
        }
    }
}
