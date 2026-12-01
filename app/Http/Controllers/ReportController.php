<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function capacity(Event $event): View
    {
        if ($event->organizer_id !== auth()->id()) {
            abort(403);
        }

        $totalRegistrations = $event->registrations()->count();

        $event->load([
            'channels.rooms.sessions' => fn ($query) => $query->withCount('sessionRegistrations'),
        ]);

        $sessions = $event->channels
            ->flatMap->rooms
            ->flatMap->sessions
            ->sortBy('start')
            ->values();

        $labels = [];
        $attendees = [];
        $capacities = [];
        $attendeeColors = [];

        foreach ($sessions as $session) {
            $capacity = (int) $session->room->capacity;
            $count = $session->type === 'workshop'
                ? (int) $session->session_registrations_count
                : $totalRegistrations;

            $labels[] = $session->title;
            $attendees[] = $count;
            $capacities[] = $capacity;
            $attendeeColors[] = $count > $capacity
                ? 'rgba(235, 115, 115, 0.85)'
                : 'rgba(179, 226, 150, 0.85)';
        }

        return view('reports.capacity', compact(
            'event',
            'labels',
            'attendees',
            'capacities',
            'attendeeColors',
        ));
    }
}