<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Building;
use App\Models\Facility;
use App\Support\CurrentFaculty;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FacilityController extends Controller
{
    public function index(Request $request, CurrentFaculty $faculty): View
    {
        $week = CarbonImmutable::parse($request->query('week', 'today'))->startOfWeek();
        $days = collect(range(0, 4))->map(fn (int $offset) => $week->addDays($offset));

        $buildings = Building::where('tenant_id', $faculty->id())->orderBy('name')->get();
        $building = $buildings->firstWhere('uuid', $request->query('building')) ?? $buildings->first();

        $facilities = Facility::where('tenant_id', $faculty->id())
            ->where('building_id', $building?->id)
            ->with(['bookings' => fn ($query) => $query
                ->with(['user', 'approver'])
                ->active()
                ->where('starts_at', '>=', $week)
                ->where('starts_at', '<', $week->addDays(5))
                ->orderBy('starts_at')])
            ->orderBy('name')
            ->get();

        $bookingsByFacilityAndDay = $facilities->mapWithKeys(fn (Facility $facility) => [
            $facility->id => $facility->bookings->groupBy(fn (Booking $booking) => $booking->starts_at->toDateString()),
        ]);

        return view('facilities.index', compact('week', 'days', 'buildings', 'building', 'facilities', 'bookingsByFacilityAndDay'));
    }

    public function show(Request $request, Facility $facility): View
    {
        $week = CarbonImmutable::parse($request->query('week', 'today'))->startOfWeek();

        $bookings = $facility->bookings()
            ->with('user')
            ->active()
            ->whereBetween('starts_at', [$week, $week->addWeek()])
            ->orderBy('starts_at')
            ->get();

        return view('facilities.show', compact('facility', 'week', 'bookings'));
    }
}
