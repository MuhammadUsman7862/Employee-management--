<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        $email = Str::lower(trim($validated['email']));

        $user = DB::transaction(function () use ($email, $validated): User {
            $employee = Employee::query()
                ->where('email', $email)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (! $employee || User::query()->where('email', $email)->exists()) {
                throw ValidationException::withMessages([
                    'email' => 'We could not create an account using those details.',
                ]);
            }

            $user = new User;
            $user->forceFill([
                'employee_id' => $employee->id,
                'name' => $employee->full_name,
                'email' => $email,
                'password' => $validated['password'],
                'role' => User::ROLE_EMPLOYEE,
            ])->save();

            return $user;
        });

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return to_route('verification.notice')
            ->with('success', 'Your account was created. Verify your email address to continue.');
    }
}
