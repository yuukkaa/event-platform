@extends('layouts.app')

@section('title', 'Room Capacity')

@push('styles')
    <link href="{{ asset('js/Chart.min.css') }}" rel="stylesheet">
@endpush

@section('sidebar')
    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
        <span>{{ $event->name }}</span>
    </h6>
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link" href="{{ route('events.show', $event) }}">Overview</a>
        </li>
    </ul>

    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
        <span>Reports</span>
    </h6>
    <ul class="nav flex-column mb-2">
        <li class="nav-item">
            <a class="nav-link active" href="{{ route('reports.capacity', $event) }}">Room capacity</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="border-bottom mb-3 pt-3 pb-2">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
            <h1 class="h2">{{ $event->name }}</h1>
        </div>
        <span class="h6">{{ \Carbon\Carbon::parse($event->date)->format('F j, Y') }}</span>
    </div>

    <div class="mb-3 pt-3 pb-2">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
            <h2 class="h4">Room Capacity</h2>
        </div>
    </div>

    <div class="mb-4">
        <canvas id="roomCapacityChart" height="120"></canvas>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/Chart.min.js') }}"></script>
    <script>
        const ctx = document.getElementById('roomCapacityChart').getContext('2d');

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($labels),
                datasets: [
                    {
                        label: 'Attendees',
                        data: @json($attendees),
                        backgroundColor: @json($attendeeColors),
                    },
                    {
                        label: 'Capacity',
                        data: @json($capacities),
                        backgroundColor: 'rgba(130, 185, 245, 0.85)',
                    }
                ]
            },
            options: {
                responsive: true,
                legend: {
                    position: 'right',
                },
                scales: {
                    xAxes: [{
                        scaleLabel: {
                            display: true,
                            labelString: 'Sessions',
                        }
                    }],
                    yAxes: [{
                        ticks: {
                            beginAtZero: true,
                        },
                        scaleLabel: {
                            display: true,
                            labelString: 'Capacity',
                        }
                    }]
                }
            }
        });
    </script>
@endpush