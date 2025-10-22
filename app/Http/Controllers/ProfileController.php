<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function me() {
        try {
            $response = Http::timeout(5)->get('https://catfact.ninja/fact');
            if($response->successfull()) {
                $fact = $response->jsosn()['fact'];
            }
            else {
            $fact = "could not fetch cat fact at this time.";
            }
        }
        catch (\Exception $e)
        {
            $fact = "Cat fact service unavailable.";        
        }

        return response()->json([
            'status' => 'success',
            'user' => [
                'email' => 'danielodebunmi@gmail.com',
                'name' => 'Odebunmi Daniel Marcus',
                'stack' => 'DigitaMac'
            ],
            'timestamp' => Carbon::now('UTC')->toIso8601String(),
            'fact' => $fact
        ], 200, ['Content-Type' => 'application/json']);
    }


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

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
