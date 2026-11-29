<?php

namespace App\Console\Commands;

use App\Actions\RestaurantDataManager;
use App\Models\Restaurant;
use Illuminate\Console\Command;

/**
 * Chaque matin : efface les maquis inscrits seuls et abandonnés.
 * Effacé seulement si les trois sont vrais :
 * - essai fini depuis plus de Restaurant::ABANDONED_DELETE_DAYS jours ;
 * - jamais payé (aucun paiement d'abonnement) ;
 * - pas marqué « Intéressé » par le Super Admin.
 * Les maquis créés par le Super Admin ne sont jamais effacés ici.
 * Le Super Admin les voit « Sera effacé le … » une semaine avant.
 */
class PruneAbandonedSignups extends Command
{
    protected $signature = 'restaurants:prune-abandoned {--dry-run : Montrer sans rien effacer}';

    protected $description = 'Efface les maquis inscrits seuls, jamais payés, dont l\'essai est fini depuis longtemps';

    public function handle(RestaurantDataManager $manager): int
    {
        $found = Restaurant::abandonedSignups()->orderBy('id')->get();

        if ($this->option('dry-run')) {
            foreach ($found as $r) {
                $this->line("À effacer : #{$r->id} {$r->name} (essai fini le {$r->trial_ends_at->format('d/m/Y')})");
            }
            $this->info($found->count() . ' maquis seraient effacés.');

            return self::SUCCESS;
        }

        $deleted = $found->filter(fn (Restaurant $r) => $manager->deleteAbandonedSignup($r))->count();

        $this->info("{$deleted} maquis abandonné(s) effacé(s).");

        return self::SUCCESS;
    }
}
