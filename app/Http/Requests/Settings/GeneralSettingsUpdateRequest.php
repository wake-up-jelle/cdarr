<?php

namespace App\Http\Requests\Settings;

use App\Enums\AuthenticationRequired;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class GeneralSettingsUpdateRequest extends FormRequest
{
    private ?User $credentials = null;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $this->credentials = User::query()->first();

        return [
            'authentication_required' => ['required', Rule::enum(AuthenticationRequired::class)],
            'username' => [
                Rule::excludeIf($this->usesExternalAuthentication()),
                'required',
                'string',
                'max:255',
                Rule::unique('users')->ignore($this->credentials),
            ],
            'password' => [
                Rule::excludeIf($this->usesExternalAuthentication()),
                Rule::requiredIf($this->credentials === null),
                'nullable',
                'string',
                Password::default(),
                'confirmed',
            ],
            'current_password' => [
                Rule::excludeIf(AuthenticationRequired::current() === AuthenticationRequired::External),
                'required',
                'string',
                'current_password',
            ],
        ];
    }

    public function usesExternalAuthentication(): bool
    {
        return $this->enum('authentication_required', AuthenticationRequired::class) === AuthenticationRequired::External;
    }

    public function credentials(): ?User
    {
        return $this->credentials;
    }
}
