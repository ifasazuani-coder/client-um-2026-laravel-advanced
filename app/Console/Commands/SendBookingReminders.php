<?php

namespace App\Console\Commands;

use App\Mail\BookingReminder;
use App\Models\Booking;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

#[Signature('bookings:send-reminders')]
#[Description('Email everyone whose approved booking starts in the next 24 hours')]
class SendBookingReminders extends Command
{
    public function handle(): int
    {
        $now = now()->toImmutable();
        $eligible = Booking::query()
            ->where('status', 'approved')
            ->whereBetween('starts_at', [$now, $now->addDay()])
            ->whereNull('reminder_sent_at');

        $sent = 0;

        foreach ($eligible->pluck('id') as $id) {
            $sent += DB::transaction(function () use ($eligible, $id): int {
                $booking = (clone $eligible)->with(['user', 'facility'])->lockForUpdate()->find($id);

                if ($booking === null) {
                    return 0;
                }

                Mail::to($booking->user)->send(new BookingReminder($booking));
                $booking->forceFill(['reminder_sent_at' => now()])->saveQuietly();

                return 1;
            });
        }

        $this->info("Sent {$sent} reminders.");

        return self::SUCCESS;
    }
}
