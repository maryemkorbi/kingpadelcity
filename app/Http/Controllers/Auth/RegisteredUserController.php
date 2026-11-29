<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'forename'  => ['required', 'string', 'max:100'],
            'surname'   => ['required', 'string', 'max:100'],
            'telephone' => ['required', 'string', 'max:30'],
            'email'     => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password'  => ['required', 'confirmed', Password::min(8)],
        ]);

        $data['telephone'] = Client::normalizeTelephone($data['telephone']);

        $user = DB::transaction(function () use ($data) {
            /*
             * FR-04-04 — a client booked at the desk by telephone alone must
             * become the same record when that person later registers online,
             * not a second one. So we look for an existing client on each
             * identifier before creating anything. The rows are locked, so two
             * registrations sent at the same moment cannot both claim them.
             */
            $byPhone = Client::where('telephone', $data['telephone'])->lockForUpdate()->first();
            $byEmail = Client::where('email', $data['email'])->lockForUpdate()->first();

            // The telephone and the e-mail are two different people at the
            // club. Merging them is the desk's decision, not the form's.
            if ($byPhone && $byEmail && ! $byPhone->is($byEmail)) {
                throw ValidationException::withMessages([
                    'telephone' => 'Ce numéro et cette adresse e-mail correspondent à deux fiches clients différentes. '
                        .'Adressez-vous à la réception pour les réunir.',
                ]);
            }

            $client = $byPhone ?? $byEmail;

            // One record, one account: the record already has its own login,
            // and a second one would let two people sign in as the same client.
            if ($client && User::where('client_id', $client->id)->exists()) {
                $field = $byPhone ? 'telephone' : 'email';

                throw ValidationException::withMessages([
                    $field => ($byPhone ? 'Ce numéro de téléphone' : 'Cette adresse e-mail')
                        .' est déjà associé à un compte. Connectez-vous, ou utilisez « Mot de passe oublié ».',
                ]);
            }

            if ($client) {
                $client->fill([
                    'forename' => $client->forename ?: $data['forename'],
                    'surname'  => $client->surname  ?: $data['surname'],
                    'email'    => $client->email    ?: $data['email'],
                ])->save();
            } else {
                $client = Client::create([
                    'forename'  => $data['forename'],
                    'surname'   => $data['surname'],
                    'telephone' => $data['telephone'],
                    'email'     => $data['email'],
                ]);
            }

            $user = User::create([
                'name'      => $data['forename'].' '.$data['surname'],
                'email'     => $data['email'],
                'password'  => $data['password'],
                'client_id' => $client->id,
            ]);

            $user->assignRole(Roles::CLIENT);

            return $user;
        });

        Auth::login($user);

        return redirect()->route('dashboard');
    }
}
