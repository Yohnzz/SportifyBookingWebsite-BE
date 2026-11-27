<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class ReleaseExpiredBookingsCommand extends Command
{
    protected $signature = 'sportify:release-expired-bookings';

    protected $description = 'Release expired pending bookings and free up their held slots';

    public function handle(BookingService $bookingService): int
    {
        $released = $bookingService->releaseExpiredBookings();
        $this->info("Released {$released} expired booking(s).");

        return Command::SUCCESS;
    }
}
