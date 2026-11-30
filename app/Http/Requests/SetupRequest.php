<?php

namespace App\Http\Requests;

use App\Enums\AuthenticationRequired;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SetupRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'authentication_required' => ['required', Rule::enum(AuthenticationRequired::class)],
            'username' => [Rule::excludeIf($this->usesExternalAuthentication()), 'required', 'string', 'max:255'],
            'password' => [Rule::excludeIf($this->usesExternalAuthentication()), 'required', 'string', Password::default(), 'confirmed'],
        ];
    }

    public function usesExternalAuthentication(): bool
    {
        return $this->enum('authentication_required', AuthenticationRequired::class) === AuthenticationRequired::External;
    }
}
