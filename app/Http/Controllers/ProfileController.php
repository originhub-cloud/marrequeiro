<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->isStaff()) {
            return Redirect::route('profile.edit')->withErrors(['password' => 'Contas da equipe devem ser desativadas por um administrador.'], 'userDeletion');
        }

        Auth::logout();

        // LGPD: exclusão definitiva. Reclamações permanecem (desvinculadas da conta); apoios e votos são removidos.
        \Illuminate\Support\Facades\DB::transaction(function () use ($user) {
            \App\Models\CommunityPostSupport::where('user_id', $user->id)->get()
                ->each(fn ($s) => \App\Models\CommunityPost::whereKey($s->community_post_id)->where('supports_count', '>', 0)->decrement('supports_count'));
            $user->notifications()->delete();
            $user->forceDelete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
