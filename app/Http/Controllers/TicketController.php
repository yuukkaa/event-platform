<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function create(Event $event): View
    {
        $this->authorizeEvent($event);

        return view('tickets.create', compact('event'));
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($event);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'cost' => ['required', 'numeric', 'min:0'],
            'special_validity' => ['nullable', 'in:amount,date'],
            'amount' => ['required_if:special_validity,amount', 'nullable', 'integer', 'min:1'],
            'valid_until' => ['required_if:special_validity,date', 'nullable', 'date_format:Y-m-d H:i'],
        ], [
            'name.required' => 'Name is required.',
            'cost.required' => 'Cost is required.',
            'amount.required_if' => 'Maximum amount is required.',
            'valid_until.required_if' => 'Valid until date is required.',
            'valid_until.date_format' => 'Date must match format yyyy-mm-dd HH:MM.',
        ]);

        $specialValidity = null;
        if (($validated['special_validity'] ?? null) === 'amount') {
            $specialValidity = json_encode([
                'type' => 'amount',
                'amount' => (int) $validated['amount'],
            ]);
        } elseif (($validated['special_validity'] ?? null) === 'date') {
            $specialValidity = json_encode([
                'type' => 'date',
                'date' => $validated['valid_until'],
            ]);
        }

        $event->tickets()->create([
            'name' => $validated['name'],
            'cost' => $validated['cost'],
            'special_validity' => $specialValidity,
        ]);

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Ticket successfully created');
    }

    private function authorizeEvent(Event $event): void
    {
        if ($event->organizer_id !== auth()->id()) {
            abort(403);
        }
    }
}