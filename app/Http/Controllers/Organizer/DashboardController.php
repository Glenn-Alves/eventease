<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use App\Support\SlotInfo;

class DashboardController extends Controller
{
    public function index()
    {
        return view('organizer.dashboard', $this->stats());
    }

    // The same numbers as JSON, so the dashboard can refresh itself
    public function live()
    {
        $stats = $this->stats();

        return response()->json([
            'totals' => [
                'events' => $stats['totalEvents'],
                'upcoming' => $stats['upcomingCount'],
                'registrations' => $stats['totalRegistrations'],
                'checkedIn' => $stats['checkedIn'],
                'slotsLeft' => $stats['slotsLeft'],
            ],
            'events' => $stats['nextEvents']
                ->mapWithKeys(fn ($event) => [$event->id => SlotInfo::event($event, $event->registrations_count)])
                ->all(),
            'recent' => $stats['recent']->map(fn ($registration) => [
                'id' => $registration->id,
                'name' => $registration->user->name,
                'event' => $registration->event->title,
                'category' => $registration->category?->name,
                'ago' => $registration->created_at->diffForHumans(),
            ])->values()->all(),
        ])->header('Cache-Control', 'no-store');
    }

    private function stats(): array
    {
        $owner = auth()->id();
        $mine = fn ($query) => $query->where('user_id', $owner);

        $upcoming = Event::where('user_id', $owner)
            ->whereDate('event_date', '>=', today())
            ->withCount('registrations')
            ->orderBy('event_date')
            ->get();

        return [
            'totalEvents' => Event::where('user_id', $owner)->count(),
            'upcomingCount' => $upcoming->count(),
            'totalRegistrations' => Registration::whereHas('event', $mine)->count(),
            'checkedIn' => Registration::whereHas('event', $mine)->whereNotNull('checked_in_at')->count(),
            // Slots left only make sense for events that use the EventEase form
            'slotsLeft' => $upcoming
                ->where('registration_mode', 'builtin')
                ->sum(fn ($event) => max($event->total_slots - $event->registrations_count, 0)),
            'nextEvents' => $upcoming->take(5),
            'recent' => Registration::with(['user', 'event', 'category'])
                ->whereHas('event', $mine)
                ->latest()
                ->latest('id')
                ->limit(8)
                ->get(),
        ];
    }
}