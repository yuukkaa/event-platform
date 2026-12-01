<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        $events = auth()->user()
            ->events()
            ->withCount('registrations')
            ->orderBy('date', 'asc')
            ->get();

        return view('events.index', compact('events'));
    }

    public function create(): View
    {
        return view('events.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateEvent($request);

        $event = auth()->user()->events()->create($validated);

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Event successfully created');
    }

    public function show(Event $event): View
    {
        $this->authorizeEvent($event);

        $event->load([
            'tickets',
            'channels' => fn ($query) => $query->withCount(['rooms', 'sessions']),
            'channels.rooms.sessions',
        ]);

        $rooms = $event->channels->flatMap->rooms;
        $sessions = $rooms->flatMap->sessions->sortBy('start');

        return view('events.show', compact('event', 'rooms', 'sessions'));
    }

    public function edit(Event $event): View
    {
        $this->authorizeEvent($event);

        return view('events.edit', compact('event'));
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($event);

        $validated = $this->validateEvent($request, $event);

        $event->update($validated);

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Event successfully updated');
    }

    private function authorizeEvent(Event $event): void
    {
        if ($event->organizer_id !== auth()->id()) {
            abort(403);
        }
    }

    private function validateEvent(Request $request, ?Event $event = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('events', 'slug')
                    ->where(fn ($query) => $query->where('organizer_id', auth()->id()))
                    ->ignore($event?->id),
            ],
            'date' => ['required', 'date'],
        ], [
            'name.required' => 'Name is required.',
            'slug.required' => "Slug must not be empty and only contain a-z, 0-9 and '-'",
            'slug.regex' => "Slug must not be empty and only contain a-z, 0-9 and '-'",
            'slug.unique' => 'Slug is already used',
            'date.required' => 'Date is required.',
        ]);
    }
}