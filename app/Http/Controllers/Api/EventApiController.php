<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventTicket;
use App\Models\Organizer;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class EventApiController extends Controller
{
    public function index(): JsonResponse
    {
        $events = Event::with('organizer')
            ->orderBy('date', 'asc')
            ->get()
            ->map(fn (Event $event) => [
                'id' => $event->id,
                'name' => $event->name,
                'slug' => $event->slug,
                'date' => $event->date,
                'organizer' => [
                    'id' => $event->organizer->id,
                    'name' => $event->organizer->name,
                    'slug' => $event->organizer->slug,
                ],
            ]);

        return response()->json([
            'events' => $events,
        ]);
    }

    public function show(string $organizerSlug, string $eventSlug): JsonResponse
    {
        $organizer = Organizer::where('slug', $organizerSlug)->first();

        if (!$organizer) {
            return response()->json(['message' => 'Organizer not found'], 404);
        }

        $event = Event::where('organizer_id', $organizer->id)
            ->where('slug', $eventSlug)
            ->with([
                'channels.rooms.sessions',
                'tickets' => fn ($query) => $query->withCount('registrations'),
            ])
            ->first();

        if (!$event) {
            return response()->json(['message' => 'Event not found'], 404);
        }

        return response()->json([
            'id' => $event->id,
            'name' => $event->name,
            'slug' => $event->slug,
            'date' => $event->date,
            'channels' => $event->channels->map(fn ($channel) => [
                'id' => $channel->id,
                'name' => $channel->name,
                'rooms' => $channel->rooms->map(fn ($room) => [
                    'id' => $room->id,
                    'name' => $room->name,
                    'sessions' => $room->sessions->map(fn ($session) => [
                        'id' => $session->id,
                        'title' => $session->title,
                        'description' => $session->description,
                        'speaker' => $session->speaker,
                        'start' => $session->start,
                        'end' => $session->end,
                        'type' => $session->type,
                        'cost' => $session->cost !== null ? (float) $session->cost : null,
                    ]),
                ]),
            ]),
            'tickets' => $event->tickets->map(fn (EventTicket $ticket) => [
                'id' => $ticket->id,
                'name' => $ticket->name,
                'description' => $ticket->validity_description,
                'cost' => (float) $ticket->cost,
                'available' => $this->isTicketAvailable($ticket),
            ]),
        ]);
    }

    private function isTicketAvailable(EventTicket $ticket): bool
    {
        if (!$ticket->special_validity) {
            return true;
        }

        $validity = json_decode($ticket->special_validity, true);

        if (($validity['type'] ?? null) === 'date' && !empty($validity['date'])) {
            return now()->lessThanOrEqualTo(Carbon::parse($validity['date']));
        }

        if (($validity['type'] ?? null) === 'amount' && isset($validity['amount'])) {
            return $ticket->registrations_count < (int) $validity['amount'];
        }

        return true;
    }
}