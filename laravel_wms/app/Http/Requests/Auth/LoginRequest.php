<?php

namespace App\Http\Requests\Auth;

use App\Models\Core\User;
use App\Support\PasswordCompat;
use Carbon\Carbon;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Check user tenure and set warning if needed
     */
    protected function checkTenureAndSetWarning(User $user): bool
    {
        $tenure = $user->tenure;
        $userDate = $user->user_date;

        // If tenure is set and user_date exists
        if ($tenure && $tenure > 0 && $userDate) {
            $expiryDate = Carbon::parse($userDate)->addDays($tenure);
            $today = Carbon::today();
            $daysRemaining = $today->diffInDays($expiryDate, false);

            // Check if expired
            if ($expiryDate->lt($today)) {
                // Update user status to inactive
                $user->status = 'I';
                $user->save();
                return false;
            }

            // Check if within 7 days of expiry
            if ($daysRemaining <= 7 && $daysRemaining >= 0) {
                // Store warning in session for after login
                session()->flash('show_tenure_warning', true);
                session()->flash('tenure_warning_data', [
                    'days' => $daysRemaining,
                    'expiry_date' => $expiryDate->format('Y-m-d'),
                    'user_date' => $userDate,
                    'tenure' => $tenure
                ]);
            }
        }

        return true;
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $ok = false;

        try {
            $ok = Auth::attempt($this->only('email', 'password'), $this->boolean('remember'));
        } catch (\RuntimeException $e) {
            $ok = false;
        }

        if (!$ok) {
            $email = (string) $this->input('email', '');
            $password = (string) $this->input('password', '');
            $user = User::query()->where('email', $email)->first();

            if ($user && PasswordCompat::verifyAndUpgrade($user, $password)) {
                Auth::login($user, $this->boolean('remember'));
                $ok = true;
            }
        }

        if (! $ok) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        $user = Auth::user();

        // Check user status
        if ($user->status === 'I') {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'User Inactive. Please contact administrator.',
            ]);
        }

        // Check tenure and set warning if needed
        if (!$this->checkTenureAndSetWarning($user)) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Your account has expired. Please contact administrator.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
