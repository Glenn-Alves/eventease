<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                'unique:' . User::class,
            ],
            'role' => ['required', 'in:organizer,participant'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
            'password' => Hash::make($request->password),
        ]);

        // New organizer accounts must wait for admin approval.
        if ($user->role === 'organizer') {
            $user->forceFill([
                'account_status' => 'pending',
            ])->save();
        }

        event(new Registered($user));

        Auth::login($user);

        // Redirect organizers to their pending approval page.
        if ($user->role === 'organizer') {
            return redirect()->route('organizer.pending');
        }

        // Participants continue to the normal dashboard.
        return redirect()->route('dashboard');
    }
}
