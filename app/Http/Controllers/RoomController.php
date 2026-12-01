<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function create(Event $event): View
    {
        $this->authorizeEvent($event);

        $channels =$event->channels()->get();

        return view('rooms.create', compact('event', 'channels'));
    }

    public function store(Request $request, Event$event): RedirectResponse
    {
        $this->authorizeEvent($event);

        $channelIds =$event->channels()->pluck('id')->all();

        $validated =$request->validate([
            'name' => ['required', 'string', 'max:255'],
            'channel_id' => ['required', 'integer', 'in:' . implode(',', $channelIds)],
            'capacity' => ['required', 'integer', 'min:1'],
        ], [
            'name.required' => 'Name is required.',
            'channel_id.required' => 'Channel is required.',
            'capacity.required' => 'Capacity is required.',
            'capacity.integer' => 'Capacity must be a number.',
            'capacity.min' => 'Capacity must be at least 1.',
        ]);

        Room::create($validated);

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Room successfully created');
    }

    private function authorizeEvent(Event $event): void
    {
        if ($event->organizer_id !== auth()->id()) {
            abort(403);
        }
    }
}