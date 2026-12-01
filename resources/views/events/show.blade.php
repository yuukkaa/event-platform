@extends('layouts.app')

@section('title', $event->name)

@section('sidebar')
    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
        <span>{{ $event->name }}</span>
    </h6>
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link active" href="{{ route('events.show', $event) }}">Overview</a>
        </li>
    </ul>

    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
        <span>Reports</span>
    </h6>
    <ul class="nav flex-column mb-2">
        <li class="nav-item">
            <a class="nav-link" href="{{ route('reports.capacity', $event) }}">Room capacity</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="border-bottom mb-3 pt-3 pb-2 event-title">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
            <h1 class="h2">{{ $event->name }}</h1>
            <div class="btn-toolbar mb-2 mb-md-0">
                <div class="btn-group mr-2">
                    <a href="{{ route('events.edit', $event) }}" class="btn btn-sm btn-outline-secondary">Edit event</a>
                </div>
            </div>
        </div>
        <span class="h6">{{ \Carbon\Carbon::parse($event->date)->format('F j, Y') }}</span>
    </div>

    {{-- Tickets --}}
    <div id="tickets" class="mb-3 pt-3 pb-2">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
            <h2 class="h4">Tickets</h2>
            <div class="btn-toolbar mb-2 mb-md-0">
                <div class="btn-group mr-2">
                    <a href="{{ route('tickets.create', $event) }}" class="btn btn-sm btn-outline-secondary">Create new ticket</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row tickets">
        @forelse ($event->tickets as $ticket)
            <div class="col-md-4">
                <div class="card mb-4 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title">{{ $ticket->name }}</h5>
                        <p class="card-text">{{ number_format((float) $ticket->cost, 0, '.', '') }}.-</p>
                        <p class="card-text">{!! $ticket->validity_description ? e($ticket->validity_description) : '&nbsp;' !!}</p>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><p class="text-muted">No tickets yet.</p></div>
        @endforelse
    </div>

    {{-- Sessions --}}
    <div id="sessions" class="mb-3 pt-3 pb-2">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
            <h2 class="h4">Sessions</h2>
            <div class="btn-toolbar mb-2 mb-md-0">
                <div class="btn-group mr-2">
                    <a href="{{ route('sessions.create', $event) }}" class="btn btn-sm btn-outline-secondary">Create new session</a>
                </div>
            </div>
        </div>
    </div>

    <div class="table-responsive sessions">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>Type</th>
                    <th class="w-100">Title</th>
                    <th>Speaker</th>
                    <th>Channel</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sessions as $session)
                    <tr>
                        <td class="text-nowrap">
                            {{ \Carbon\Carbon::parse($session->start)->format('H:i') }} - {{ \Carbon\Carbon::parse($session->end)->format('H:i') }}
                        </td>
                        <td>{{ ucfirst($session->type) }}</td>
                        <td><a href="{{ route('sessions.edit', [$event, $session]) }}">{{ $session->title }}</a></td>
                        <td class="text-nowrap">{{ $session->speaker }}</td>
                        <td class="text-nowrap">{{ $session->room->channel->name }} / {{ $session->room->name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted">No sessions yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Channels --}}
    <div id="channels" class="mb-3 pt-3 pb-2">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
            <h2 class="h4">Channels</h2>
            <div class="btn-toolbar mb-2 mb-md-0">
                <div class="btn-group mr-2">
                    <a href="{{ route('channels.create', $event) }}" class="btn btn-sm btn-outline-secondary">Create new channel</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row channels">
        @forelse ($event->channels as $channel)
            <div class="col-md-4">
                <div class="card mb-4 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title">{{ $channel->name }}</h5>
                        <p class="card-text">
                            {{ $channel->sessions_count }} {{ Str::plural('session', $channel->sessions_count) }},
                            {{ $channel->rooms_count }} {{ Str::plural('room', $channel->rooms_count) }}
                        </p>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><p class="text-muted">No channels yet.</p></div>
        @endforelse
    </div>

    {{-- Rooms --}}
    <div id="rooms" class="mb-3 pt-3 pb-2">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
            <h2 class="h4">Rooms</h2>
            <div class="btn-toolbar mb-2 mb-md-0">
                <div class="btn-group mr-2">
                    <a href="{{ route('rooms.create', $event) }}" class="btn btn-sm btn-outline-secondary">Create new room</a>
                </div>
            </div>
        </div>
    </div>

    <div class="table-responsive rooms">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Capacity</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rooms as $room)
                    <tr>
                        <td>{{ $room->name }}</td>
                        <td>{{ number_format($room->capacity) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="text-muted">No rooms yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection