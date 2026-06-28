<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        $expired = request()->boolean('expired');
        $status = session('status');
        $isError = session('isError', $expired);

        if ($expired) {
            $status = 'Your session expired due to inactivity. Please sign in again.';
        }

        $host = request()->getHost();
        $machineIp = null;
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $machineIp = $host;
        } else {
            $resolved = gethostbyname(gethostname());
            if (filter_var($resolved, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && $resolved !== '127.0.0.1') {
                $machineIp = $resolved;
            }
        }

        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => $status,
            'isError' => $isError,
            'machineIp' => $machineIp,
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        // Check if there's a tenure warning to pass
        $user = Auth::user();
        $tenureWarning = null;

        if ($user && $user->user_date && $user->tenure && $user->tenure > 0) {
            $expiryDate = \Carbon\Carbon::parse($user->user_date)->addDays($user->tenure);
            $daysRemaining = \Carbon\Carbon::today()->diffInDays($expiryDate, false);

            if ($daysRemaining <= 7 && $daysRemaining >= 0) {
                $tenureWarning = [
                    'days' => $daysRemaining,
                    'expiry_date' => $expiryDate->format('Y-m-d'),
                    'user_date' => $user->user_date,
                    'tenure' => $user->tenure
                ];

                // Store in session for the next request
                session()->flash('show_tenure_warning', true);
                session()->flash('tenure_warning_data', $tenureWarning);
            }
        }

        return redirect()->intended(route('wms.dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        // Remove tenure warning reminders from session
        $request->session()->forget([
            'tenure_warning_acknowledged',
        ]);

        return redirect('/');
    }
}
