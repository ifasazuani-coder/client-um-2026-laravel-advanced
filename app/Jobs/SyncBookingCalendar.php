<?php

namespace App\Jobs;

use App\Contracts\Calendar;
use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncBookingCalendar implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public Booking $booking) {}

    public function handle(Calendar $calendar): void
    {
        $this->booking->load('tenant');

        $this->booking->tenant->execute(function () use ($calendar): void {
            $calendar->push($this->booking->load('facility'));
        });
    }
}
