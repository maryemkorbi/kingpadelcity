<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Module 04 — client records.
 *
 * The desk needs to find a client quickly, by name, telephone or e-mail, and
 * to read their history before answering a question at the counter. The
 * duplicate prevention itself is a unique index in the database, not a check
 * written here.
 */
class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('q'));

        $clients = Client::query()
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(fn ($q) => $q
                    ->where('surname', 'ilike', $like)
                    ->orWhere('forename', 'ilike', $like)
                    ->orWhere('email', 'ilike', $like)
                    ->orWhere('telephone', 'ilike', $like));
            })
            ->withCount(['bookings as sessions_count' => fn ($q) => $q->where('state', Booking::STATE_COMPLETED)])
            ->orderBy('surname')
            ->orderBy('forename')
            ->paginate(25)
            ->withQueryString();

        return view('clients.index', [
            'clients' => $clients,
            'search'  => $search,
            'members' => Client::where('is_member', true)->count(),
            'total'   => Client::count(),
        ]);
    }

    public function show(Client $client): View
    {
        return view('clients.show', [
            'client'   => $client,
            'upcoming' => $client->bookings()
                ->with(['court', 'coach.staffMember', 'payment'])
                ->where('starts_at', '>=', now())
                ->orderBy('starts_at')
                ->get(),
            'past' => $client->bookings()
                ->with(['court', 'coach.staffMember', 'payment'])
                ->where('starts_at', '<', now())
                ->orderByDesc('starts_at')
                ->limit(30)
                ->get(),
        ]);
    }

    public function updateMembership(Request $request, Client $client): RedirectResponse
    {
        $data = $request->validate([
            'is_member'    => ['nullable', 'boolean'],
            'member_until' => ['nullable', 'date', 'after:today'],
        ]);

        $client->update([
            'is_member'    => $request->boolean('is_member'),
            'member_until' => $request->boolean('is_member')
                ? ($data['member_until'] ?? Carbon::today()->addYear()->toDateString())
                : null,
        ]);

        return back()->with('status', 'Fiche client mise à jour.');
    }
}
