<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\TicketStatus;
use App\Enums\ValidationResult;
use App\Models\Booking;
use App\Models\GateCheckinLog;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class TicketService
{
    /**
     * Issue digital ticket for a confirmed/paid booking.
     */
    public function issueTicket(Booking $booking): Ticket
    {
        if ($booking->ticket) {
            return $booking->ticket;
        }

        $plainToken = Str::random(40);
        $tokenHash = hash('sha256', $plainToken);
        $ticketCode = 'TCK-'.Carbon::now()->format('ymd').'-'.strtoupper(Str::random(4));

        $ticket = Ticket::create([
            'booking_id' => $booking->id,
            'ticket_code' => $ticketCode,
            'qr_token_hash' => $tokenHash,
            'status' => TicketStatus::Active,
            'issued_at' => now(),
        ]);

        AuditLogService::log(
            action: 'ticket_issued',
            entityType: 'Ticket',
            entityId: $ticket->id,
            newValues: ['ticket_code' => $ticket->ticket_code]
        );

        return $ticket;
    }

    /**
     * Generate secure QR payload for ticket.
     */
    public function getQrData(Ticket $ticket): array
    {
        return [
            'ticket_code' => $ticket->ticket_code,
            'qr_token' => $ticket->qr_token_hash,
            'booking_code' => $ticket->booking->booking_code,
            'field_name' => $ticket->booking->lapangan->name,
            'date' => $ticket->booking->booking_date->toDateString(),
            'time' => substr($ticket->booking->start_time, 0, 5).' - '.substr($ticket->booking->end_time, 0, 5),
            'user_name' => $ticket->booking->user->name,
            'status' => $ticket->status->value,
        ];
    }

    /**
     * Validate a QR token or ticket code for staff check-in.
     */
    public function validateForCheckin(string $tokenOrCode, User $staff): array
    {
        $ticket = Ticket::with(['booking.user', 'booking.lapangan'])
            ->where('qr_token_hash', $tokenOrCode)
            ->orWhere('ticket_code', $tokenOrCode)
            ->first();

        if (! $ticket) {
            throw new NotFoundHttpException('Tiket tidak ditemukan dalam sistem.');
        }

        // Verify that the staff is assigned to this field
        $assignedFieldIds = $staff->assignedFields()->pluck('lapangan.id')->toArray();
        if (! in_array($ticket->booking->lapangan_id, $assignedFieldIds)) {
            GateCheckinLog::create([
                'ticket_id' => $ticket->id,
                'booking_id' => $ticket->booking_id,
                'checked_in_by' => $staff->id,
                'checked_in_at' => now(),
                'validation_result' => ValidationResult::Unauthorized,
            ]);

            throw new AccessDeniedHttpException('Anda tidak berwenang melakukan check-in pada lapangan ini (bukan penugasan Anda).');
        }

        // Check if ticket already used
        if ($ticket->status === TicketStatus::Used) {
            GateCheckinLog::create([
                'ticket_id' => $ticket->id,
                'booking_id' => $ticket->booking_id,
                'checked_in_by' => $staff->id,
                'checked_in_at' => now(),
                'validation_result' => ValidationResult::AlreadyUsed,
            ]);

            throw new ConflictHttpException('Tiket ini sudah pernah digunakan sebelumnya (check-in duplikat).');
        }

        // Check if ticket or booking is cancelled
        if ($ticket->status === TicketStatus::Cancelled || $ticket->booking->status === BookingStatus::Cancelled) {
            GateCheckinLog::create([
                'ticket_id' => $ticket->id,
                'booking_id' => $ticket->booking_id,
                'checked_in_by' => $staff->id,
                'checked_in_at' => now(),
                'validation_result' => ValidationResult::Cancelled,
            ]);

            throw new ConflictHttpException('Tiket tidak valid karena pemesanan telah dibatalkan.');
        }

        return [
            'ticket' => $ticket,
            'booking' => $ticket->booking,
            'validation_result' => 'valid',
            'can_checkin' => true,
        ];
    }

    /**
     * Confirm gate check-in atomically.
     */
    public function confirmCheckin(string $tokenOrCode, User $staff): GateCheckinLog
    {
        return DB::transaction(function () use ($tokenOrCode, $staff) {
            $validation = $this->validateForCheckin($tokenOrCode, $staff);
            /** @var Ticket $ticket */
            $ticket = Ticket::where('id', $validation['ticket']->id)->lockForUpdate()->first();

            if ($ticket->status === TicketStatus::Used) {
                throw new ConflictHttpException('Tiket sudah digunakan saat proses check-in.');
            }

            $ticket->status = TicketStatus::Used;
            $ticket->save();

            $booking = $ticket->booking;
            $booking->status = BookingStatus::Completed;
            $booking->save();

            $log = GateCheckinLog::create([
                'ticket_id' => $ticket->id,
                'booking_id' => $booking->id,
                'checked_in_by' => $staff->id,
                'checked_in_at' => now(),
                'validation_result' => ValidationResult::Valid,
            ]);

            AuditLogService::log(
                action: 'gate_checkin_confirmed',
                entityType: 'Ticket',
                entityId: $ticket->id,
                newValues: ['ticket_code' => $ticket->ticket_code, 'staff_id' => $staff->id],
                user: $staff
            );

            return $log;
        });
    }
}
