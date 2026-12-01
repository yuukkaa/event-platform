<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendee;
use App\Models\Event;
use App\Models\EventTicket;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\SessionRegistration;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegistrationApiController extends Controller
{
    public function store(Request $request, string $organizerSlug, string $eventSlug): JsonResponse
    {
        $attendee = $this->getAttendeeByToken($request);

        if (!$attendee) {
            return response()->json(['message' => 'User not logged in'], 401);
        }

        $organizer = Organizer::where('slug', $organizerSlug)->first();
        if (!$organizer) {
            return response()->json(['message' => 'Organizer not found'], 404);
        }

        $event = Event::where('organizer_id', $organizer->id)
            ->where('slug', $eventSlug)
            ->first();

        if (!$event) {
            return response()->json(['message' => 'Event not found'], 404);
        }

        $alreadyRegistered = Registration::where('attendee_id', $attendee->id)
            ->whereHas('ticket', fn ($query) => $query->where('event_id', $event->id))
            ->exists();

        if ($alreadyRegistered) {
            return response()->json(['message' => 'User already registered'], 401);
        }

        $ticketId = $request->input('ticket_id');
        $ticket = EventTicket::where('id', $ticketId)
            ->where('event_id', $event->id)
            ->withCount('registrations')
            ->first();

        if (!$ticket || !$this->isTicketAvailable($ticket)) {
            return response()->json(['message' => 'Ticket is no longer available'], 401);
        }

        $registration = Registration::create([
            'attendee_id' => $attendee->id,
            'ticket_id' => $ticket->id,
            'registration_time' => now(),
        ]);

        $sessionIds = $request->input('session_ids', []);
        if (is_array($sessionIds)) {
            foreach ($sessionIds as $sessionId) {
                SessionRegistration::create([
                    'registration_id' => $registration->id,
                    'session_id' => (int) $sessionId,
                ]);
            }
        }

        return response()->json(['message' => 'Registration successful']);
    }

    public function index(Request $request): JsonResponse
    {
        $attendee = $this->getAttendeeByToken($request);

        if (!$attendee) {
            return response()->json(['message' => 'User not logged in'], 401);
        }

        $registrations = Registration::where('attendee_id', $attendee->id)
            ->with(['ticket.event.organizer', 'sessionRegistrations'])
            ->orderBy('id', 'asc')
            ->get()
            ->map(function (Registration $registration) {
                $event = $registration->ticket->event;
                $organizer = $event->organizer;

                return [
                    'event' => [
                        'id' => $event->id,
                        'name' => $event->name,
                        'slug' => $event->slug,
                        'date' => $event->date,
                        'organizer' => [
                            'id' => $organizer->id,
                            'name' => $organizer->name,
                            'slug' => $organizer->slug,
                        ],
                    ],
                    'session_ids' => $registration->sessionRegistrations
                        ->pluck('session_id')
                        ->map(fn ($id) => (int) $id)
                        ->values(),
                ];
            });

        return response()->json([
            'registrations' => $registrations,
        ]);
    }

    private function getAttendeeByToken(Request $request): ?Attendee
    {
        $token = $request->query('token');

        if (!$token) {
            return null;
        }

        return Attendee::where('login_token', $token)->first();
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