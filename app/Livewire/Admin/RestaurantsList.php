<?php

namespace App\Livewire\Admin;

use App\Models\DemoRequest;
use App\Models\Restaurant;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Livewire\Component;

/**
 * Espace Super Admin : tous les maquis de la plateforme.
 * - Entrer dans un maquis pour voir et gérer toutes ses données.
 * - Verrouiller (suspendre) un maquis qui n'a pas payé, ou le réactiver.
 */
class RestaurantsList extends Component
{
    /** Recherche : nom du maquis, code ME-…, nom ou numéro du patron. */
    public string $search = '';

    /**
     * Le numéro d'une demande de démo a déjà un compte ? On le dit au Super Admin
     * (jamais au visiteur) : déjà client, ancien client ou employé d'un maquis.
     *
     * @return array<int, array{kind: string, label: string, restaurant: ?Restaurant}>
     */
    public static function demoMatches($demoRequests): array
    {
        $phones = $demoRequests->map(fn ($d) => User::normalizePhone($d->phone))->filter()->unique()->values();
        if ($phones->isEmpty()) {
            return [];
        }

        $users = User::withoutGlobalScopes()->with('restaurant')->whereIn('phone', $phones)->get()->keyBy(fn ($u) => User::normalizePhone($u->phone));
        $out = [];
        foreach ($demoRequests as $demo) {
            $user = $users[User::normalizePhone($demo->phone)] ?? null;
            if (! $user) {
                continue;
            }
            $r = $user->restaurant;
            $out[$demo->id] = match (true) {
                $user->isPlatformAdmin() => ['kind' => 'admin', 'label' => 'Votre compte Super Admin', 'restaurant' => null],
                ! $r => ['kind' => 'staff', 'label' => 'Numéro déjà utilisé par un compte', 'restaurant' => null],
                $user->role === 'owner' && $user->left_at === null && ! $r->isLocked() => ['kind' => 'client', 'label' => "Déjà client : {$r->name}", 'restaurant' => $r],
                $user->role === 'owner' && $user->left_at === null => ['kind' => 'former', 'label' => "Ancien client : {$r->name} (" . mb_strtolower($r->subscriptionBadge()[0]) . ')', 'restaurant' => $r],
                default => ['kind' => 'staff', 'label' => (User::ROLE_LABELS[$user->role] ?? 'Compte') . ($user->left_at ? ' (parti)' : '') . " chez {$r->name}", 'restaurant' => $r],
            };
        }

        return $out;
    }

    public function enterRestaurant($restaurantId)
    {
        $restaurant = Restaurant::findOrFail($restaurantId);

        session([User::ADMIN_RESTAURANT_SESSION_KEY => $restaurant->id]);

        Log::info('Super Admin entré dans un maquis', [
            'admin_id' => auth()->id(),
            'restaurant_id' => $restaurant->id,
        ]);

        $this->redirect(route('dashboard.index'), navigate: false);
    }

    public function toggleStatus($restaurantId)
    {
        $restaurant = Restaurant::findOrFail($restaurantId);

        // Bloqué (suspendu, essai terminé ou impayé) → réactivé ; sinon → suspendu
        $newStatus = $restaurant->isLocked() ? 'active' : 'suspended';

        $restaurant->update(['subscription_status' => $newStatus]);

        // Réactivation manuelle d'un impayé : sans échéance, sinon il resterait bloqué.
        // Pour un vrai paiement, utiliser l'écran Abonnement (qui fixe la date payée).
        if ($newStatus === 'active' && $restaurant->isSubscriptionExpired()) {
            $restaurant->forceFill(['paid_until' => null])->save();
        }

        Log::info('Super Admin : statut de maquis modifié', [
            'admin_id' => auth()->id(),
            'restaurant_id' => $restaurant->id,
            'status' => $newStatus,
        ]);

        \App\Support\Toast::success($newStatus === 'suspended'
            ? "{$restaurant->name} est verrouillé : son personnel n'a plus accès à l'application."
            : "{$restaurant->name} est réactivé.");
    }

    /** Notes d'appel des nouveaux inscrits, par maquis. */
    public array $prospectNotes = [];

    /** Inscrit seul : intéressé, à rappeler ou pas intéressé (re-cliquer enlève le choix). */
    public function setProspect($restaurantId, string $status)
    {
        if (! array_key_exists($status, Restaurant::PROSPECT_STATUSES)) {
            return;
        }

        $restaurant = Restaurant::where('signup_source', 'self')->findOrFail($restaurantId);
        $new = $restaurant->prospect_status === $status ? null : $status;

        $restaurant->forceFill(['prospect_status' => $new, 'prospect_updated_at' => now()])->save();

        Log::info('Super Admin : suivi d\'un inscrit', ['admin_id' => auth()->id(), 'restaurant_id' => $restaurant->id, 'status' => $new]);

        if ($new === 'interested') {
            \App\Support\Toast::success("{$restaurant->name} est marqué intéressé : il reste dans vos maquis et ne sera jamais effacé automatiquement.");
        }
    }

    public function saveProspectNote($restaurantId)
    {
        $restaurant = Restaurant::where('signup_source', 'self')->findOrFail($restaurantId);
        $note = trim((string) ($this->prospectNotes[$restaurant->id] ?? ''));

        $this->validate(["prospectNotes.{$restaurant->id}" => 'nullable|string|max:300'], [
            "prospectNotes.{$restaurant->id}.max" => '300 caractères au maximum.',
        ]);

        $restaurant->forceFill(['prospect_note' => $note !== '' ? $note : null, 'prospect_updated_at' => now()])->save();
        \App\Support\Toast::success('Note enregistrée.');
    }

    /** Supprimer un inscrit pas intéressé : seulement s'il s'est inscrit seul et n'a jamais payé. */
    public function deleteSignup($restaurantId, \App\Actions\RestaurantDataManager $manager)
    {
        $restaurant = Restaurant::withCount('subscriptionPayments')->where('signup_source', 'self')->findOrFail($restaurantId);

        if ($restaurant->prospect_status !== 'not_interested' || $restaurant->subscription_payments_count > 0) {
            \App\Support\Toast::error('Marquez-le d\'abord « Pas intéressé ». Un maquis qui a déjà payé ne se supprime pas ici.');

            return;
        }

        $name = $restaurant->name;
        $manager->deleteRestaurant($restaurant, auth()->user());
        unset($this->prospectNotes[$restaurantId]);

        \App\Support\Toast::success("{$name} est supprimé, avec son compte et ses données.");
    }

    /** Demande de démo : « contacté » ou « sans suite ». */
    public function setDemoStatus($demoRequestId, string $status)
    {
        if (! in_array($status, ['contacted', 'rejected'], true)) {
            return;
        }

        DemoRequest::findOrFail($demoRequestId)->forceFill(['status' => $status])->save();
    }

    public function render()
    {
        $all = Restaurant::with(['plan', 'users' => fn ($q) => $q->where('role', 'owner')->whereNull('left_at')->orderBy('id')])
            ->withCount(['users as active_users_count' => fn ($q) => $q->where('status', 'active')->whereNull('left_at')])
            ->orderBy('name')
            ->get();

        $restaurants = $all;
        $needle = mb_strtolower(trim($this->search));
        if ($needle !== '') {
            $digits = preg_replace('/\D/', '', $needle);
            $restaurants = $all->filter(function (Restaurant $r) use ($needle, $digits) {
                $owner = $r->users->first();
                $text = mb_strtolower($r->name . ' ' . $r->paymentReference() . ' ' . $r->commune . ' ' . ($owner ? $owner->first_name . ' ' . $owner->last_name : ''));

                return str_contains($text, $needle)
                    || (strlen($digits) >= 4 && $owner && str_contains(User::normalizePhone($owner->phone), $digits));
            })->values();
        }

        $demoRequests = DemoRequest::whereIn('status', ['new', 'contacted'])->latest()->get();

        // Inscrits seuls à appeler (pas encore marqués « Intéressé »), et ceux
        // que le nettoyage automatique effacera bientôt
        $noScope = fn ($q) => $q->withoutGlobalScope('restaurant');
        $signups = Restaurant::where('signup_source', 'self')
            ->where(fn ($q) => $q->whereNull('prospect_status')->orWhere('prospect_status', '!=', 'interested'))
            ->with(['users' => fn ($q) => $q->where('role', 'owner')->whereNull('left_at')->orderBy('id')])
            ->withCount([
                'products' => $noScope,
                'orders' => $noScope,
                'users as team_count' => fn ($q) => $q->whereNull('left_at'),
                'subscriptionPayments',
            ])
            ->latest()
            ->get();

        foreach ($signups as $signup) {
            $this->prospectNotes[$signup->id] ??= (string) $signup->prospect_note;
        }

        $paying = $all->filter(fn (Restaurant $r) => $r->subscription_status === 'active' && $r->plan && ! $r->isLocked());

        return view('livewire.admin.restaurants-list', [
            'restaurants' => $restaurants,
            'monthlyRevenue' => (int) $paying->sum(fn (Restaurant $r) => $r->plan->monthly_price),
            'payingCount' => $paying->count(),
            'collectedThisMonth' => (int) SubscriptionPayment::where('created_at', '>=', now()->startOfMonth())->sum('amount'),
            'trialCount' => $all->filter(fn (Restaurant $r) => $r->subscription_status === 'trial' && ! $r->isLocked())->count(),
            'toChaseCount' => $all->filter(fn (Restaurant $r) => $r->subscription_status !== 'suspended'
                && ($r->isSubscriptionExpired() || $r->isInGracePeriod() || ($r->subscription_status === 'active' && $r->needsRenewalReminder())))->count(),
            // Rappels du jour non partis automatiquement (API WhatsApp absente ou refus)
            'manualReminders' => \App\Models\SubscriptionReminder::with('restaurant')
                ->where('status', '!=', 'sent')
                ->where('created_at', '>=', today())
                ->get(),
            'signups' => $signups,
            'demoRequests' => $demoRequests,
            'demoMatches' => self::demoMatches($demoRequests),
            'totalCount' => $all->count(),
        ]);
    }
}
