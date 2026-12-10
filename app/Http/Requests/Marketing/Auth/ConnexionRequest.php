<?php

namespace App\Http\Requests\Marketing\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ConnexionRequest extends FormRequest
{
    /** Tentatives autorisées par minute pour un même e-mail et une même IP. */
    private const TENTATIVES_MAX = 5;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Veuillez saisir votre adresse e-mail.',
            'email.email' => 'Cette adresse e-mail n\'est pas valide.',
            'password.required' => 'Veuillez saisir votre mot de passe.',
        ];
    }

    /**
     * Connecte le compte avec le guard « marketing » ou renvoie une erreur de validation.
     */
    public function authentifier(): void
    {
        $this->verifierLimite();

        if (! Auth::guard('marketing')->attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->cleLimite());

            throw ValidationException::withMessages([
                'email' => 'Ces identifiants ne correspondent à aucun compte.',
            ]);
        }

        RateLimiter::clear($this->cleLimite());
    }

    private function verifierLimite(): void
    {
        if (! RateLimiter::tooManyAttempts($this->cleLimite(), self::TENTATIVES_MAX)) {
            return;
        }

        event(new Lockout($this));

        $secondes = RateLimiter::availableIn($this->cleLimite());

        throw ValidationException::withMessages([
            'email' => "Trop de tentatives de connexion. Réessayez dans {$secondes} secondes.",
        ]);
    }

    private function cleLimite(): string
    {
        return 'marketing-login|' . Str::transliterate(Str::lower($this->string('email'))) . '|' . $this->ip();
    }
}
