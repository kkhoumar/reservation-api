<?php

namespace App\Livewire;

use App\Actions\CreateRestaurantWithOwner;
use App\Livewire\Admin\CreateRestaurant;
use App\Models\ActivityLog;
use App\Models\DemoRequest;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * « Essayer gratuitement » : le patron crée lui-même son maquis, choisit son
 * mot de passe, accepte les conditions et arrive sur le guide « Pour bien
 * démarrer ». Le Super Admin le voit dans « Nouveaux inscrits » et l'appelle.
 *
 * Fermée par le Super Admin (Réglages) : la page mène à la demande de démo.
 */
#[Layout('components.layouts.marketing')]
class SignupForm extends Component
{
    /** Comptes créés au maximum par connexion internet et par heure. */
    public const MAX_PER_HOUR = 3;

    public string $firstName = '';
    public string $lastName = '';
    public string $phone = '';
    public string $restaurantName = '';
    public string $commune = '';
    public string $type = 'maquis';
    public string $password = '';
    public string $passwordConfirmation = '';
    public bool $acceptTerms = false;

    /** Champ piège invisible : un humain le laisse vide, un robot le remplit. */
    public string $website = '';

    public static function isOpen(): bool
    {
        return PlatformSetting::read(PlatformSetting::SELF_SIGNUP, '1') === '1';
    }

    public function mount()
    {
        if (! self::isOpen()) {
            return $this->redirect(route('demo.request'), navigate: false);
        }
    }

    public function submit(CreateRestaurantWithOwner $action)
    {
        if (! self::isOpen()) {
            return $this->redirect(route('demo.request'), navigate: false);
        }

        $this->phone = User::normalizePhone($this->phone);

        $this->validate([
            'firstName' => 'required|string|max:80',
            'lastName' => 'required|string|max:80',
            'phone' => ['required', 'regex:' . User::PHONE_REGEX, Rule::unique('users', 'phone')],
            'restaurantName' => 'required|string|max:120',
            'commune' => 'nullable|string|max:80',
            'type' => ['required', Rule::in(array_keys(CreateRestaurant::TYPES))],
            'password' => 'required|string|min:8|max:100|same:passwordConfirmation',
            'acceptTerms' => 'accepted',
        ], [
            'firstName.required' => 'Écrivez votre prénom.',
            'lastName.required' => 'Écrivez votre nom de famille.',
            'phone.required' => 'Écrivez votre numéro de téléphone.',
            'phone.regex' => 'Numéro invalide : 10 chiffres, par exemple 07 11 22 33 44.',
            'phone.unique' => 'Ce numéro a déjà un compte. Connectez-vous, ou écrivez-nous si vous avez oublié le mot de passe.',
            'restaurantName.required' => 'Écrivez le nom de votre établissement.',
            'password.required' => 'Choisissez un mot de passe.',
            'password.min' => 'Au moins 8 caractères.',
            'password.same' => 'Les deux mots de passe ne sont pas pareils.',
            'acceptTerms.accepted' => 'Cochez la case pour accepter les conditions.',
        ]);

        // Robot : on ne crée rien, et on ne lui dit pas pourquoi
        if ($this->website !== '') {
            return $this->redirect(route('landing'), navigate: false);
        }

        $key = 'signup:' . request()->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_HOUR)) {
            $this->addError('phone', 'Trop de comptes créés depuis cette connexion. Réessayez dans une heure, ou écrivez-nous.');

            return;
        }

        RateLimiter::hit($key, 3600);

        $result = $action->handle(
            [
                'name' => trim($this->restaurantName),
                'type' => $this->type,
                'phone' => $this->phone,
                'commune' => trim($this->commune),
                'city' => null,
                'trial_days' => Restaurant::DEFAULT_TRIAL_DAYS,
                'plan_id' => Plan::where('is_active', true)->orderBy('sort_order')->value('id'),
            ],
            [
                'first_name' => trim($this->firstName),
                'last_name' => trim($this->lastName),
                'phone' => $this->phone,
            ],
            $this->password,
        );

        // Il avait déjà demandé une démo : elle est réglée
        DemoRequest::where('phone', $this->phone)
            ->whereIn('status', ['new', 'contacted'])
            ->update(['status' => 'converted', 'restaurant_id' => $result['restaurant']->id]);

        Auth::login($result['owner']);
        session()->regenerate();

        ActivityLog::record('signup', 'a créé le compte du maquis.', ['user' => $result['owner']]);

        $this->redirect(route('dashboard.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.signup-form', [
            'types' => CreateRestaurant::TYPES,
            'trialDays' => Restaurant::DEFAULT_TRIAL_DAYS,
        ]);
    }
}
