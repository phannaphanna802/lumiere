<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Shared by the customer login and the admin login.
 * Brute force protection: 5 attempts per e-mail + IP, then a lock-out.
 */
class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @param  bool  $staffOnly  true on the admin login: the account must hold a role
     *
     * @throws ValidationException
     */
    public function authenticate(bool $staffOnly = false): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = $this->only('email', 'password') + ['is_active' => true];

        $success = Auth::attemptWhen(
            $credentials,
            fn ($user) => ! $staffOnly || $user->isStaffMember(),
            $this->boolean('remember')
        );

        if (! $success) {
            RateLimiter::hit($this->throttleKey());

            // Same message for every failure: do not reveal which part was wrong.
            throw ValidationException::withMessages(['email' => trans('auth.failed')]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)]),
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
