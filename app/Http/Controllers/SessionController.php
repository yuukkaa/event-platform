<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Session;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(Event $event): View
    {
        $this->authorizeEvent($event);

        $rooms = $event->rooms()->with('channel')->get();

        return view('sessions.create', compact('event', 'rooms'));
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($event);

        $validated = $this->validateSession($request, $event);

        if ($this->hasOverlap($validated['room_id'], $validated['start'], $validated['end'])) {
            return back()
                ->withErrors(['room_id' => 'Room already booked during this time'])
                ->withInput();
        }

        Session::create([
            'room_id' => $validated['room_id'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'speaker' => $validated['speaker'],
            'start' => $validated['start'] . ':00',
            'end' => $validated['end'] . ':00',
            'type' => $validated['type'],
            'cost' => ($validated['type'] === 'talk' || $validated['cost'] === null || $validated['cost'] === '')
                ? null
                : $validated['cost'],
        ]);

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Session successfully created');
    }

    public function edit(Event $event, Session $session): View
    {
        $this->authorizeEvent($event);
        $this->authorizeSession($event, $session);

        $rooms = $event->rooms()->with('channel')->get();

        return view('sessions.edit', compact('event', 'session', 'rooms'));
    }

    public function update(Request $request, Event $event, Session $session): RedirectResponse
    {
        $this->authorizeEvent($event);
        $this->authorizeSession($event, $session);

        $validated = $this->validateSession($request, $event);

        if ($this->hasOverlap($validated['room_id'], $validated['start'], $validated['end'], $session->id)) {
            return back()
                ->withErrors(['room_id' => 'Room already booked during this time'])
                ->withInput();
        }

        $session->update([
            'room_id' => $validated['room_id'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'speaker' => $validated['speaker'],
            'start' => $validated['start'] . ':00',
            'end' => $validated['end'] . ':00',
            'type' => $validated['type'],
            'cost' => ($validated['type'] === 'talk' || $validated['cost'] === null || $validated['cost'] === '')
                ? null
                : $validated['cost'],
        ]);

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Session successfully updated');
    }

    private function validateSession(Request $request, Event $event): array
    {
        $roomIds = $event->rooms()->pluck('rooms.id')->all();

        return $request->validate([
            'type' => ['required', 'in:talk,workshop'],
            'title' => ['required', 'string', 'max:255'],
            'speaker' => ['required', 'string', 'max:255'],
            'room_id' => ['required', 'integer', 'in:' . implode(',', $roomIds)],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'start' => ['required', 'date_format:Y-m-d H:i'],
            'end' => ['required', 'date_format:Y-m-d H:i', 'after:start'],
            'description' => ['required', 'string'],
        ], [
            'title.required' => 'Title is required.',
            'speaker.required' => 'Speaker is required.',
            'room_id.required' => 'Room is required.',
            'start.required' => 'Start time is required.',
            'start.date_format' => 'Start must match format yyyy-mm-dd HH:MM.',
            'end.required' => 'End time is required.',
            'end.date_format' => 'End must match format yyyy-mm-dd HH:MM.',
            'end.after' => 'End time must be after start time.',
            'description.required' => 'Description is required.',
        ]);
    }

    private function hasOverlap(int $roomId, string $start, string $end, ?int $ignoreSessionId = null): bool
    {
        return Session::where('room_id', $roomId)
            ->when($ignoreSessionId, fn ($query) => $query->where('id', '!=', $ignoreSessionId))
            ->where('start', '<', $end . ':00')
            ->where('end', '>', $start . ':00')
            ->exists();
    }

    private function authorizeEvent(Event $event): void
    {
        if ($event->organizer_id !== auth()->id()) {
            abort(403);
        }
    }

    private function authorizeSession(Event $event, Session $session): void
    {
        if ($session->room->channel->event_id !== $event->id) {
            abort(404);
        }
    }
}