<?php

namespace App\Http\Requests\Marketing;

use App\Models\Marketing\Contact;
use App\Models\Marketing\EtapeTunnel;
use App\Services\Marketing\PageTunnel;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Formulaire public d'une page de capture. Champs obligatoires selon les réglages de la page.
 */
class InscriptionTunnelRequest extends FormRequest
{
    /** Retour sur la page publique avec les erreurs. */
    protected $errorBag = 'tunnel';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Contact::normaliserEmail($this->input('email'))]);
    }

    private ?EtapeTunnel $etape = null;

    /** Page de capture visée (tunnel publié uniquement, sinon 404). */
    public function etape(): EtapeTunnel
    {
        return $this->etape ??= PageTunnel::trouver((string) $this->route('tunnel'), (string) $this->route('etape'));
    }

    public function rules(): array
    {
        $champs = (array) $this->etape()->c('reglages.champs', []);
        $regle = fn (string $champ, int $max) => match ($champs[$champ] ?? 'masque') {
            'obligatoire' => ['required', 'string', "max:$max"],
            'facultatif' => ['nullable', 'string', "max:$max"],
            default => ['prohibited'],
        };

        return [
            'email' => ['required', 'email', 'max:191'],
            'prenom' => $regle('prenom', 100),
            'nom' => $regle('nom', 100),
            'telephone' => array_merge($regle('telephone', 50), ($champs['telephone'] ?? 'masque') === 'masque' ? [] : ['regex:/^[0-9 +().-]{6,30}$/']),
            'entreprise' => $regle('entreprise', 150),
            'consentement' => ['accepted'],
            'site_web' => ['nullable', 'max:0'], // pot de miel : invisible pour les humains
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Indiquez votre adresse e-mail.',
            'email.email' => 'Cette adresse e-mail n\'est pas valide.',
            'email.max' => 'Cette adresse e-mail est trop longue.',
            'prenom.required' => 'Indiquez votre prénom.',
            'nom.required' => 'Indiquez votre nom.',
            'telephone.required' => 'Indiquez votre numéro de téléphone.',
            'telephone.regex' => 'Ce numéro de téléphone n\'est pas valide.',
            'entreprise.required' => 'Indiquez le nom de votre entreprise ou établissement.',
            // Avant « *.max » : Laravel retient le premier message qui correspond.
            'site_web.max' => 'Envoi refusé.',
            '*.max' => 'Ce champ est trop long.',
            'consentement.accepted' => 'Merci de cocher la case pour recevoir nos e-mails.',
        ];
    }
}
