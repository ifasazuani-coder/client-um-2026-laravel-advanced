<?php

namespace App\Jobs;

use App\Mail\BookingReceived;
use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendBookingReceipt implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    public function handle(): void
    {
        $this->booking->load('tenant');

        $this->booking->tenant->execute(function (): void {
            $this->booking->load(['facility', 'user']);

            Mail::to($this->booking->user)->send(new BookingReceived($this->booking));
        });
    }
}
