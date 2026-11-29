@extends('layouts.app')
@section('title', 'Planning')
@section('nav-planning', 'active')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
    <h1 class="mb-0">Planning du club</h1>

    <div class="d-flex gap-2 align-items-end">
        <form method="GET" action="{{ route('planning') }}" class="d-flex gap-2 align-items-end">
            <div>
                <label class="form-label small mb-1">Date</label>
                <input type="date" name="date" class="form-control" value="{{ $date->toDateString() }}">
            </div>
            <div>
                <label class="form-label small mb-1">Durée</label>
                <select name="duration" class="form-select">
                    @foreach (\App\Services\AvailabilityService::DURATIONS as $option)
                        <option value="{{ $option }}" @selected($option === $duration)>{{ $option }} min</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-kpc-outline">Afficher</button>
        </form>

        <button class="btn btn-kpc-outline" data-bs-toggle="modal" data-bs-target="#blockModal">
            Bloquer un terrain
        </button>
    </div>
</div>

@if (! $grid['closed'])
<div class="kpc-card mb-4">
    <div class="kpc-card-header">
        {{ $date->translatedFormat('l j F Y') }} — cliquez un créneau libre pour inscrire un client au comptoir
    </div>
    <div class="table-responsive">
        <table class="table table-bordered mb-0 text-center align-middle" style="font-size:.8rem">
            <thead>
                <tr>
                    <th style="width:80px">Heure</th>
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
                                <button type="button"
                                        class="slot slot-free border-0 w-100 walk-in-trigger"
                                        data-court="{{ $row['court']->id }}"
                                        data-court-name="{{ $row['court']->name }}"
                                        data-start="{{ $time->toDateTimeString() }}"
                                        data-label="{{ $row['court']->name }} à {{ $key }}"
                                        data-bs-toggle="modal" data-bs-target="#walkInModal"></button>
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
@endif

<div class="kpc-card">
    <div class="kpc-card-header">Réservations du jour ({{ $bookings->count() }})</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>Horaire</th><th>Terrain</th><th>Client</th><th>Téléphone</th>
                    <th>Coach</th><th>État</th><th class="text-end">Montant</th>
                    <th>Paiement</th><th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($bookings as $booking)
                <tr>
                    <td class="text-nowrap">{{ $booking->starts_at->format('H:i') }} – {{ $booking->ends_at->format('H:i') }}</td>
                    <td>{{ $booking->court->name }}</td>
                    <td>{{ $booking->client->full_name }}</td>
                    <td class="text-nowrap">{{ $booking->client->telephone }}</td>
                    <td>{{ $booking->isCoaching() ? $booking->coach->full_name : '—' }}</td>
                    <td><span class="badge badge-kpc-forest">{{ __('kpc.states.'.$booking->state) }}</span></td>
                    <td class="text-end text-nowrap">
                        {{ number_format((float) $booking->rate_applied, 3, ',', ' ') }} {{ __('kpc.currency') }}
                    </td>
                    <td>
                        @if ($booking->payment)
                            <span class="badge badge-kpc-gold">{{ $booking->payment->receipt_reference }}</span>
                        @elseif ($booking->isPayable())
                            <form method="POST" action="{{ route('payments.store', $booking) }}" class="d-flex gap-1">
                                @csrf
                                <select name="method" class="form-select form-select-sm" style="width:auto">
                                    @foreach (\App\Models\Payment::METHODS as $method)
                                        <option value="{{ $method }}">{{ __('kpc.methods.'.$method) }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-sm btn-kpc">Encaisser</button>
                            </form>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        @if (in_array($booking->state, ['held','confirmed']))
                            <form method="POST" action="{{ route('planning.state', $booking) }}" class="d-inline">
                                @csrf
                                <input type="hidden" name="state" value="completed">
                                <button class="btn btn-sm btn-kpc-outline">Terminée</button>
                            </form>
                            <form method="POST" action="{{ route('planning.state', $booking) }}" class="d-inline">
                                @csrf
                                <input type="hidden" name="state" value="no_show">
                                <button class="btn btn-sm btn-outline-secondary">Absence</button>
                            </form>
                            @if ($booking->starts_at->isFuture())
                                <form method="POST" action="{{ route('planning.state', $booking) }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="state" value="cancelled">
                                    <button class="btn btn-sm btn-outline-danger">Annuler</button>
                                </form>
                            @endif
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-muted py-4">Aucune réservation ce jour.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ---------------------------------------------------------- walk-in --}}
<div class="modal fade" id="walkInModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" action="{{ route('planning.walkin') }}" class="modal-content">
      @csrf
      <input type="hidden" name="court_id" id="wi-court">
      <input type="hidden" name="starts_at" id="wi-start">
      <input type="hidden" name="duration" value="{{ $duration }}">

      <div class="modal-header">
        <h5 class="modal-title">Client au comptoir — <span id="wi-label"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label">Prénom</label>
            <input name="forename" class="form-control" required>
          </div>
          <div class="col-6">
            <label class="form-label">Nom</label>
            <input name="surname" class="form-control" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Téléphone</label>
          <input name="telephone" class="form-control" required>
          <div class="form-text">
            Si ce numéro est déjà connu, la fiche client existante est réutilisée.
          </div>
        </div>
        <div class="mb-0">
          <label class="form-label">Coach (facultatif)</label>
          <select name="coach_id" class="form-select">
            <option value="">Sans coach</option>
            @foreach ($coaches as $coach)
              <option value="{{ $coach->id }}">
                {{ $coach->full_name }} (+{{ number_format((float) $coach->session_fee, 3, ',', ' ') }} {{ __('kpc.currency') }})
              </option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="modal-footer">
        <button class="btn btn-kpc">Enregistrer la réservation</button>
      </div>
    </form>
  </div>
</div>

{{-- ------------------------------------------------------------ block --}}
<div class="modal fade" id="blockModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" action="{{ route('planning.block') }}" class="modal-content">
      @csrf
      <div class="modal-header">
        <h5 class="modal-title">Bloquer un terrain</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Terrain</label>
          <select name="court_id" class="form-select" required>
            @foreach ($courts as $court)
              <option value="{{ $court->id }}">{{ $court->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Début</label>
          <input type="datetime-local" name="starts_at" class="form-control"
                 value="{{ $date->copy()->setTime(8,0)->format('Y-m-d\TH:i') }}" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Fin</label>
          <input type="datetime-local" name="ends_at" class="form-control"
                 value="{{ $date->copy()->setTime(23,0)->format('Y-m-d\TH:i') }}" required>
        </div>
        <div class="mb-0">
          <label class="form-label">Motif</label>
          <input name="reason" class="form-control" placeholder="Maintenance, événement privé…" required>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-kpc">Bloquer</button>
      </div>
    </form>
  </div>
</div>

@push('scripts')
<script>
document.querySelectorAll('.walk-in-trigger').forEach(function (button) {
    button.addEventListener('click', function () {
        document.getElementById('wi-court').value = button.dataset.court;
        document.getElementById('wi-start').value = button.dataset.start;
        document.getElementById('wi-label').textContent = button.dataset.label;
    });
});
</script>
@endpush

@endsection
