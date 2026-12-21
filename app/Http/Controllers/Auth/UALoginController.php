<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class UALoginController extends Controller
{
    protected $redirectTo = RouteServiceProvider::HOME;

    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Redirect the user to Google's OAuth consent screen.
     */
    public function redirect()
    {
        /** @var \Laravel\Socialite\Two\GoogleProvider $driver */
        $driver = Socialite::driver('google');

        return $driver
            ->with(['hd' => 'alaska.edu'])
            ->redirect();
    }

    /**
     * Handle the OAuth callback from Google.
     */
    public function callback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            Log::warning('UALoginController::callback() failed: ' . $e->getMessage());
            return redirect()->route('login')
                ->withErrors(['email' => 'Google sign-in failed or was cancelled. Please try again.'], 'domain');
        }

        $email = Str::lower($googleUser->getEmail() ?? '');
        $name  = $googleUser->getName() ?: $email;

        // Enforce @alaska.edu domain server-side
        if (! Str::endsWith($email, '@alaska.edu')) {
            return redirect()->route('login')
                ->withErrors([
                    'email' => "<strong>{$email}</strong> is not an email address in the UA domain. Please login with an @alaska.edu account.",
                ], 'domain');
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            Log::debug(" -> Creating new user account for {$email}");
            $user = User::create([
                'name'              => $name,
                'email'             => $email,
                'password'          => Hash::make(config('constants.ua_passwd')),
                'level'             => config('constants.auth_level')['attendee'],
                'login_count'       => 0,
                'email_verified_at' => now(),
            ]);
            $_doInit = 1;
        } else {
            Log::debug(" -> Account {$email} already exists");
            $_doInit = 0;
        }

        session(['prevLogin' => Str::substr($user->last_login, 0, 10)]);

        $request->session()->regenerate();
        Auth::login($user);

        $user->login_count = $user->login_count + 1;
        $user->last_login = now();
        $user->save();

        if ($_doInit) {
            return redirect(route('schedule.init', $user));
        }

        $intended = session()->pull('url.intended', route('home'));
        $baseUrl  = rtrim(config('app.url'), '/');
        $basePath = rtrim(parse_url($baseUrl, PHP_URL_PATH) ?? '', '/');
        $path     = parse_url($intended, PHP_URL_PATH) ?? '/';

        if ($basePath !== '' && ! str_starts_with($path, $basePath)) {
            $query    = parse_url($intended, PHP_URL_QUERY);
            $intended = $baseUrl . '/' . ltrim($path, '/') . ($query ? "?{$query}" : '');
        }

        return redirect()->to($intended);
    }
}