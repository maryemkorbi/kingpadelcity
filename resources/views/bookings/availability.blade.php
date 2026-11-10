@extends('layouts.app')
@section('title', 'Disponibilités')
@section('nav-booking', 'active')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
    <h1 class="mb-0">Disponibilités</h1>

    <form method="GET" action="{{ route('availability') }}" class="d-flex gap-2 align-items-end">
        <div>
            <label for="date" class="form-label small mb-1">Date</label>
            <input type="date" id="date" name="date" class="form-control"
                   value="{{ $date->toDateString() }}"
                   min="{{ now()->toDateString() }}"
                   max="{{ now()->addDays(\App\Services\AvailabilityService::HORIZON_DAYS)->toDateString() }}">
        </div>
        <div>
            <label for="duration" class="form-label small mb-1">Durée</label>
            <select id="duration" name="duration" class="form-select">
                @foreach (\App\Services\AvailabilityService::DURATIONS as $option)
                    <option value="{{ $option }}" @selected($option === $duration)>
                        {{ $option }} minutes
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="coach_id" class="form-label small mb-1">Coach</label>
            <select id="coach_id" name="coach_id" class="form-select" style="min-width:200px">
                <option value="">Sans coach — location simple</option>
                @foreach ($coaches as $coach)
                    <option value="{{ $coach->id }}" @selected($coachId === $coach->id)>
                        {{ $coach->full_name }}@if ($coach->speciality) — {{ $coach->speciality }}@endif
                    </option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-kpc-outline">Afficher</button>
    </form>
</div>

<div class="d-flex gap-3 mb-3 small flex-wrap">
    <span><span class="d-inline-block slot slot-free" style="width:18px;height:18px;vertical-align:middle"></span> Libre</span>
    <span><span class="d-inline-block slot slot-held" style="width:18px;height:18px;vertical-align:middle"></span> En attente</span>
    <span><span class="d-inline-block slot slot-booked" style="width:18px;height:18px;vertical-align:middle"></span> Réservé</span>
    <span><span class="d-inline-block slot slot-blocked" style="width:18px;height:18px;vertical-align:middle"></span> Indisponible</span>
</div>

@if ($grid['closed'])
    <div class="alert alert-warning">Le club est fermé ce jour-là.</div>
@else
    <div class="kpc-card">
        <div class="kpc-card-header">
            {{ $date->translatedFormat('l j F Y') }} — réservation de {{ $duration }} minutes
        </div>
        <div class="table-responsive">
            <table class="table table-bordered mb-0 text-center align-middle" style="font-size:.85rem">
                <thead>
                    <tr>
                        <th style="width:90px">Heure</th>
                        @foreach ($grid['courts'] as $row)
                            <th>{{ $row['court']->name }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                @foreach ($grid['times'] as $time)
                    @php $key = $time->format('H:i'); @endphp
                    <tr>
                        <th class="bg-white text-dark fw-normal">{{ $key }}</th>

                        @foreach ($grid['courts'] as $row)
                            @php $cell = $row['cells'][$key]; @endphp

                            @if ($cell['state'] === 'free' && $cell['bookable'])
                                <td class="p-0">
                                    <form method="POST" action="{{ route('bookings.hold') }}" class="m-0">
                                        @csrf
                                        <input type="hidden" name="court_id" value="{{ $row['court']->id }}">
                                        <input type="hidden" name="starts_at" value="{{ $time->toDateTimeString() }}">
                                        <input type="hidden" name="duration" value="{{ $duration }}">
                                        @if ($coachId)
                                            <input type="hidden" name="coach_id" value="{{ $coachId }}">
                                        @endif
                                        <button type="submit"
                                                class="slot slot-free border-0 w-100"
                                                title="Réserver {{ $row['court']->name }} à {{ $key }}">
                                        </button>
                                    </form>
                                </td>
                            @else
                                <td class="p-0">
                                    <div class="slot slot-{{ $cell['state'] === 'free' ? 'closed' : $cell['state'] }} d-flex align-items-center justify-content-center px-1"
                                         style="overflow:hidden;white-space:nowrap">
                                        <small>{{ $cell['label'] }}</small>
                                    </div>
                                </td>
                            @endif
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <p class="small text-muted mt-2">
        Cliquez sur un créneau libre pour le réserver. Il vous sera gardé pendant
        {{ \App\Models\Booking::HOLD_MINUTES }} minutes, le temps de confirmer.
    </p>
@endif

@endsection
