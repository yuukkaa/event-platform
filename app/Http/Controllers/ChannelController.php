<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChannelController extends Controller
{
    public function create(Event $event): View
    {
        $this->authorizeEvent($event);

        return view('channels.create', compact('event'));
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($event);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ], [
            'name.required' => 'Name is required.',
        ]);

        $event->channels()->create($validated);

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Channel successfully created');
    }

    private function authorizeEvent(Event $event): void
    {
        if ($event->organizer_id !== auth()->id()) {
            abort(403);
        }
    }
}