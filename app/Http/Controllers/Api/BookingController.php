<?php

namespace App\Http\Controllers\Api;

use App\Actions\ChangeBookingStatus;
use App\Actions\CreateBooking;
use App\Data\BookingData;
use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Facility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            Booking::with(['user', 'facility'])->latest('starts_at')->paginate(25)
                ->through(fn (Booking $booking) => BookingResource::make($booking)->resolve($request))
        );
    }

    public function show(Request $request, Booking $booking): JsonResponse
    {
        return response()->json(BookingResource::make($booking->load(['user', 'facility']))->resolve($request));
    }

    public function store(Request $request, CreateBooking $createBooking): JsonResponse
    {
        $data = $request->validate([
            'facility' => ['required', 'string'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'purpose' => ['required', 'string', 'max:255'],
            'attendees' => ['required', 'integer', 'min:1'],
        ]);

        $facility = Facility::where('uuid', $data['facility'])->firstOrFail();

        $booking = $createBooking->handle($request->user(), $facility, BookingData::from($data));

        return response()->json(BookingResource::make($booking->load('facility'))->resolve($request), 201);
    }

    public function cancel(Request $request, Booking $booking, ChangeBookingStatus $changeStatus): JsonResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 403);

        if ($booking->isActive()) {
            $changeStatus->handle($booking, BookingStatus::Cancelled, $request->user());
        }

        return response()->json($booking->refresh());
    }
}
