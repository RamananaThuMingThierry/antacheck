<?php

namespace App\Http\Requests\Web\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    public function authenticate(): void
    {
        $key = 'super-admin-login:'.Str::lower($this->validated('email')).'|'.$this->ip();

        abort_if(RateLimiter::tooManyAttempts($key, 5), 429);

        $authenticated = Auth::guard('web')->attemptWhen(
            $this->validated(),
            fn (User $user): bool => Gate::forUser($user)->allows('access-super-admin')
                || Gate::forUser($user)->allows('access-organization-admin'),
        );

        if (! $authenticated) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($key);
    }
}
