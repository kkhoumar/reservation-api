<?php

namespace App\Actions;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Un nouveau client : le maquis et son propriétaire sont créés ensemble,
 * ou pas du tout.
 *
 * - Créé par le Super Admin : mot de passe provisoire, à changer à la
 *   première connexion.
 * - Inscrit seul (« Essayer gratuitement ») : le patron a choisi son mot de
 *   passe et accepté les conditions sur le formulaire.
 */
class CreateRestaurantWithOwner
{
    /**
     * @param  array{name: string, type: string, phone: string, commune: ?string, city: ?string, trial_days: int, service_mode?: string, credit_enabled?: bool}  $restaurant
     * @param  array{first_name: string, last_name: string, phone: string}  $owner
     * @param  ?string  $chosenPassword  mot de passe choisi par le patron lui-même (inscription libre)
     * @return array{restaurant: Restaurant, owner: User, password: string}
     */
    public function handle(array $restaurant, array $owner, ?string $chosenPassword = null): array
    {
        $selfSignup = $chosenPassword !== null;
        $password = $chosenPassword ?? self::temporaryPassword();

        [$newRestaurant, $newOwner] = DB::transaction(function () use ($restaurant, $owner, $password, $selfSignup) {
            $trialDays = $restaurant['trial_days'];

            $newRestaurant = Restaurant::create([
                'name' => $restaurant['name'],
                'type' => $restaurant['type'],
                'phone' => User::normalizePhone($restaurant['phone']),
                'commune' => $restaurant['commune'] ?: null,
                'city' => $restaurant['city'] ?: null,
                'service_mode' => $restaurant['service_mode'] ?? 'both',
                'credit_enabled' => $restaurant['credit_enabled'] ?? false,
                'payment_timing' => $restaurant['payment_timing'] ?? 'before',
                'subscription_status' => $trialDays > 0 ? 'trial' : 'active',
                'trial_ends_at' => $trialDays > 0 ? now()->addDays($trialDays)->endOfDay() : null,
            ]);

            $newRestaurant->forceFill(array_filter([
                'plan_id' => $restaurant['plan_id'] ?? null,
                'signup_source' => $selfSignup ? 'self' : null,
            ]))->save();

            $newOwner = new User([
                'first_name' => $owner['first_name'],
                'last_name' => $owner['last_name'],
                'phone' => $owner['phone'],
                'password' => $password,
                'role' => 'owner',
                'status' => 'active',
            ]);
            $newOwner->forceFill([
                'restaurant_id' => $newRestaurant->id,
                'must_change_password' => ! $selfSignup,
            ] + ($selfSignup ? [
                'terms_accepted_at' => now(),
                'terms_version' => config('maquis.terms_version'),
            ] : []))->save();

            return [$newRestaurant, $newOwner];
        });

        Log::info($selfSignup ? 'Inscription libre : nouveau maquis créé' : 'Super Admin : nouveau maquis créé', [
            'admin_id' => $selfSignup ? null : auth()->id(),
            'restaurant_id' => $newRestaurant->id,
            'owner_id' => $newOwner->id,
            'ip' => $selfSignup ? request()->ip() : null,
        ]);

        return ['restaurant' => $newRestaurant, 'owner' => $newOwner, 'password' => $password];
    }

    /**
     * Mot de passe provisoire facile à dicter au téléphone :
     * pas de 0/O, 1/l/I, ex. « Kp7m-Wx3r ».
     */
    public static function temporaryPassword(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $pick = fn (int $n) => implode('', array_map(
            fn () => $alphabet[random_int(0, strlen($alphabet) - 1)],
            range(1, $n),
        ));

        return $pick(4) . '-' . $pick(4);
    }
}
