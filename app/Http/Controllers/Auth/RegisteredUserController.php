<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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

        $user = DB::transaction(function () use ($data) {
            /*
             * FR-04-04 — a client booked at the desk by telephone alone must
             * become the same record when that person later registers online,
             * not a second one. So we look for an existing client on either
             * identifier before creating anything.
             */
            $client = Client::where('telephone', $data['telephone'])
                ->orWhere('email', $data['email'])
                ->first();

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

            $user->assignRole(RoleSeeder::CLIENT);

            return $user;
        });

        Auth::login($user);

        return redirect()->route('dashboard');
    }
}
