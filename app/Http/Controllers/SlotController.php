<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Support\SlotInfo;
use Illuminate\Http\Request;

class SlotController extends Controller
{
    // Fresh slot numbers for the events that are open on the page
    public function index(Request $request)
    {
        $ids = $request->query('ids');

        $ids = collect(is_string($ids) ? explode(',', $ids) : [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->take(60)
            ->values();

        $events = Event::approved()
            ->whereIn('id', $ids)
            ->withCount('registrations')
            ->with(['categories' => fn ($query) => $query->withCount('registrations')])
            ->get();

        $data = $events->mapWithKeys(function ($event) {
            $info = SlotInfo::event($event, $event->registrations_count);

            $info['categories'] = $event->categories
                ->mapWithKeys(fn ($category) => [$category->id => SlotInfo::category($category)])
                ->all();

            return [$event->id => $info];
        });

        return response()->json($data)->header('Cache-Control', 'no-store');
    }
}