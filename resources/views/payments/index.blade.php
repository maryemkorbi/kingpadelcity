@extends('layouts.app')
@section('title', 'Caisse')
@section('nav-payments', 'active')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
    <h1 class="mb-0">Caisse du jour</h1>
    <form method="GET" action="{{ route('payments.index') }}" class="d-flex gap-2 align-items-end">
        <div>
            <label class="form-label small mb-1">Date</label>
            <input type="date" name="date" class="form-control" value="{{ $date->toDateString() }}">
        </div>
        <button class="btn btn-kpc-outline">Afficher</button>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-3">
        <div class="kpc-card p-3 h-100">
            <div class="text-muted small text-uppercase">Total encaissé</div>
            <div class="display-6 kpc-display">
                {{ number_format((float) $total, 3, ',', ' ') }}
                <span class="fs-6 text-muted">{{ __('kpc.currency') }}</span>
            </div>
        </div>
    </div>
    @foreach (\App\Models\Payment::METHODS as $method)
        <div class="col-4 col-lg-3">
            <div class="kpc-card p-3 h-100">
                <div class="text-muted small text-uppercase">{{ __('kpc.methods.'.$method) }}</div>
                <div class="display-6 kpc-display">
                    {{ number_format((float) ($byMethod[$method] ?? 0), 3, ',', ' ') }}
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="kpc-card mb-4">
    <div class="kpc-card-header">Encaissements ({{ $payments->count() }})</div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr><th>Heure</th><th>Reçu</th><th>Client</th><th>Terrain</th><th>Méthode</th><th class="text-end">Montant</th><th></th></tr>
            </thead>
            <tbody>
            @forelse ($payments as $payment)
                <tr>
                    <td>{{ $payment->paid_at->format('H:i') }}</td>
                    <td><span class="badge badge-kpc-gold">{{ $payment->receipt_reference }}</span></td>
                    <td>{{ $payment->booking->client->full_name }}</td>
                    <td>{{ $payment->booking->court->name }}</td>
                    <td>{{ __('kpc.methods.'.$payment->method) }}</td>
                    <td class="text-end">{{ number_format((float) $payment->amount, 3, ',', ' ') }} {{ __('kpc.currency') }}</td>
                    <td class="text-end">
                        <a href="{{ route('payments.receipt', $payment) }}" class="btn btn-sm btn-kpc-outline">Reçu PDF</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Aucun encaissement ce jour.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="kpc-card">
    <div class="kpc-card-header">Montants en attente de règlement ({{ $outstanding->count() }})</div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr><th>Date</th><th>Client</th><th>Terrain</th><th>État</th><th class="text-end">Montant</th><th>Encaisser</th></tr>
            </thead>
            <tbody>
            @forelse ($outstanding as $booking)
                <tr>
                    <td>{{ $booking->starts_at->translatedFormat('D d M') }}</td>
                    <td>{{ $booking->client->full_name }}</td>
                    <td>{{ $booking->court->name }}</td>
                    <td>
                        <span class="badge badge-kpc-forest">
                            {{ $booking->state === \App\Models\Booking::STATE_CANCELLED ? 'Annulation tardive' : __('kpc.states.'.$booking->state) }}
                        </span>
                    </td>
                    <td class="text-end">{{ number_format((float) $booking->rate_applied, 3, ',', ' ') }} {{ __('kpc.currency') }}</td>
                    <td>
                        <form method="POST" action="{{ route('payments.store', $booking) }}" class="d-flex gap-1">
                            @csrf
                            <select name="method" class="form-select form-select-sm" style="width:auto">
                                @foreach (\App\Models\Payment::METHODS as $method)
                                    <option value="{{ $method }}">{{ __('kpc.methods.'.$method) }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-sm btn-kpc">OK</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Rien en attente.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
