<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CheckUserTenure
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && $user->status !== 'I') {
            $tenure = $user->tenure;
            $userDate = $user->user_date;

            // Only check if tenure and user_date exist
            if ($tenure && $tenure > 0 && $userDate) {
                $expiryDate = Carbon::parse($userDate)->addDays($tenure);
                $today = Carbon::today();
                $daysRemaining = $today->diffInDays($expiryDate, false);



                // Check if expired
                if ($expiryDate->lt($today)) {
                    Log::warning('User account expired', ['user' => $user->email]);
                    $user->status = 'I';
                    $user->save();

                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    return redirect()->route('login')->withErrors([
                        'email' => 'Your account has expired. Please contact administrator.',
                    ]);
                }

                // Check if within 7 days of expiry AND not already shown in this session
                if ($daysRemaining <= 7 && $daysRemaining >= 0 && !session()->has('tenure_warning_shown')) {
                    // Mark as shown for this user session
                    session()->put('tenure_warning_shown', true);

                    // Store the warning data
                    session()->flash('tenure_warning', [
                        'days' => $daysRemaining,
                        'expiry_date' => $expiryDate->format('Y-m-d'),
                        'user_date' => $userDate,
                        'tenure' => $tenure
                    ]);


                }
            }
        }

        return $next($request);
    }
}
