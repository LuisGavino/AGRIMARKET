<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Account settings for the signed-in user, shared by the customer and admin pages.
 * It only ever changes $request->user(), and never the role.
 */
class ProfileController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower((string) $request->input('email'))]);

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:127'],
            'last_name' => ['nullable', 'string', 'max:127'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($request->user()->id)],
            'gender' => ['nullable', 'string', 'max:30'],
            'birthday' => ['nullable', 'date', 'before:today'],
        ]);

        $request->user()->forceFill([
            'name' => trim($data['first_name'].' '.($data['last_name'] ?? '')),
            'email' => $data['email'],
            'gender' => $data['gender'] ?? null,
            'birthday' => $data['birthday'] ?? null,
        ])->save();

        return back()->with('status', 'Profile updated.');
    }

    public function contact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9][0-9 \-]{6,}$/'],
            'country' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $request->user()->forceFill($data)->save();

        return back()->with('status', 'Contact details updated.');
    }

    public function avatar(Request $request): RedirectResponse
    {
        $request->validate(['avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);

        $user = $request->user();
        $old = $user->avatar_path;

        $user->forceFill(['avatar_path' => $request->file('avatar')->store('avatars', 'public')])->save();

        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return back()->with('status', 'Picture updated.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'old_password' => ['required', 'current_password'],
            'new_password' => ['required', 'string', Password::defaults()],
            'confirm_password' => ['required', 'same:new_password'],
        ], ['old_password.current_password' => 'The old password is incorrect.']);

        $user = $request->user();
        $user->password = $data['new_password'];
        $user->setRememberToken(Str::random(60));
        $user->save();

        $request->session()->regenerate();

        // Sign out this account everywhere else (sessions are stored in the database by default).
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return back()->with('status', 'Password updated.');
    }
}
