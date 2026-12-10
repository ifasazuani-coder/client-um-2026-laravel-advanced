<?php

namespace App\Console\Commands;

use App\Actions\CreateBooking;
use App\Data\BookingData;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

#[Signature('bookings:import {file : CSV with facility,email,starts_at,ends_at,purpose,attendees}')]
#[Description('Import bookings from a CSV export of the old booking spreadsheet')]
class ImportBookings extends Command
{
    public function handle(CreateBooking $createBooking): int
    {
        $handle = fopen($this->argument('file'), 'r');

        if ($handle === false) {
            $this->error('Cannot open '.$this->argument('file'));

            return self::FAILURE;
        }

        $header = fgetcsv($handle, escape: '\\');
        $imported = 0;

        while (($row = fgetcsv($handle, escape: '\\')) !== false) {
            $data = array_combine($header, $row);

            $facility = Facility::where('uuid', $data['facility'])->first();
            $user = User::where('email', $data['email'])->first();

            if (! $facility || ! $user) {
                $this->warn("Skipped: unknown facility or user ({$data['facility']}, {$data['email']})");

                continue;
            }

            try {
                $validated = Validator::make($data, [
                    'starts_at' => ['required', 'date'],
                    'ends_at' => ['required', 'date', 'after:starts_at'],
                    'purpose' => ['required', 'string', 'max:255'],
                    'attendees' => ['required', 'integer', 'min:1'],
                ])->validate();

                $createBooking->handle($user, $facility, BookingData::from($validated), 'approved');
            } catch (ValidationException $exception) {
                $this->warn('Skipped: '.$exception->getMessage());

                continue;
            }

            $imported++;
        }

        fclose($handle);

        $this->info("Imported {$imported} bookings.");

        return self::SUCCESS;
    }
}
