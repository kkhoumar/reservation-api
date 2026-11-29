<?php

namespace Tests\Feature;

use App\Livewire\Admin\PlatformSettings;
use App\Livewire\Admin\RestaurantsList;
use App\Livewire\Landing;
use App\Livewire\SignupForm;
use App\Models\ActivityLog;
use App\Models\DemoRequest;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * « Essayer gratuitement » : le patron crée son maquis seul, le Super Admin
 * l'appelle et le suit, et les inscrits abandonnés sont effacés tout seuls.
 */
class SelfSignupTest extends TestCase
{
    use RefreshDatabase;

    private function inscrire(array $overrides = [])
    {
        $component = Livewire::test(SignupForm::class);

        foreach (array_merge([
            'firstName' => 'Koffi',
            'lastName' => 'Kouassi',
            'phone' => '07 90 20 00 01',
            'restaurantName' => 'Maquis Chez Koffi',
            'commune' => 'Cocody',
            'type' => 'maquis',
            'password' => 'Koffi2026!',
            'passwordConfirmation' => 'Koffi2026!',
            'acceptTerms' => true,
        ], $overrides) as $field => $value) {
            $component->set($field, $value);
        }

        return $component->call('submit');
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['restaurant_id' => null]);
        $admin->forceFill(['is_platform_admin' => true])->save();

        return $admin;
    }

    /** Un inscrit seul dont l'essai s'est terminé il y a $daysAgo jours. */
    private function inscritFini(int $daysAgo, array $attributes = []): Restaurant
    {
        $restaurant = Restaurant::factory()->create(array_merge([
            'subscription_status' => 'trial',
            'trial_ends_at' => now()->subDays($daysAgo)->endOfDay(),
        ], $attributes));
        $restaurant->forceFill(['signup_source' => 'self'])->save();
        User::factory()->owner()->create(['restaurant_id' => $restaurant->id]);

        return $restaurant->fresh();
    }

    // ---------------------------------------------------------------- Pages

    public function test_les_deux_portes_d_entree_sont_proposees(): void
    {
        $this->get('/register')->assertRedirect('/essai-gratuit');
        $this->get(route('signup'))->assertOk()
            ->assertSee('Essayer gratuitement')
            ->assertSee("Je préfère qu'on m'appelle", false);

        $this->get(route('landing'))->assertOk()
            ->assertSee(route('signup'))
            ->assertSee("Je préfère qu'on m'appelle", false)
            ->assertSee(route('demo.request'));

        $this->get(route('demo.request'))->assertOk()->assertSee('Créer mon compte moi-même');
    }

    public function test_un_patron_connecte_ne_revoit_pas_la_page_d_inscription(): void
    {
        $maquis = Restaurant::factory()->create();
        $owner = User::factory()->owner()->create(['restaurant_id' => $maquis->id]);

        $this->actingAs($owner)->get(route('signup'))->assertRedirect();
    }

    // ---------------------------------------------------------------- Inscription

    public function test_le_patron_cree_son_maquis_et_arrive_sur_le_guide(): void
    {
        $this->inscrire()->assertHasNoErrors()->assertRedirect(route('dashboard.index'));

        $maquis = Restaurant::sole();
        $owner = User::sole();

        $this->assertSame(['Maquis Chez Koffi', 'maquis', 'Cocody', '0790200001'], [$maquis->name, $maquis->type, $maquis->commune, $maquis->phone]);
        $this->assertSame('self', $maquis->signup_source);
        $this->assertNull($maquis->prospect_status);
        $this->assertSame('trial', $maquis->subscription_status);
        $this->assertSame(now()->addDays(Restaurant::DEFAULT_TRIAL_DAYS)->toDateString(), $maquis->trial_ends_at->toDateString());
        $this->assertSame(Plan::where('is_active', true)->orderBy('sort_order')->value('id'), $maquis->plan_id);

        // Son propre mot de passe, rien à changer, conditions acceptées
        $this->assertSame(['owner', 'active', '0790200001', $maquis->id], [$owner->role, $owner->status, $owner->phone, $owner->restaurant_id]);
        $this->assertTrue(Hash::check('Koffi2026!', $owner->password));
        $this->assertFalse($owner->mustChangePassword());
        $this->assertFalse($owner->mustAcceptTerms());
        $this->assertSame(config('maquis.terms_version'), $owner->terms_version);

        // Connecté tout de suite, et le guide « Pour bien démarrer » s'ouvre
        $this->assertSame($owner->id, Auth::id());
        $this->actingAs($owner)->get(route('dashboard.index'))->assertOk()->assertSee('Pour bien démarrer');

        $this->assertSame(1, ActivityLog::withoutGlobalScopes()->where('action', 'signup')->where('restaurant_id', $maquis->id)->count());
    }

    public function test_il_peut_ensuite_se_connecter_avec_son_mot_de_passe(): void
    {
        $this->inscrire();
        Auth::logout();

        $this->assertTrue(Auth::attempt(['phone' => '0790200001', 'password' => 'Koffi2026!', 'status' => 'active']));
    }

    public function test_un_numero_qui_a_deja_un_compte_est_refuse(): void
    {
        $maquis = Restaurant::factory()->create();
        User::factory()->server()->create(['restaurant_id' => $maquis->id, 'phone' => '0790200001']);

        $this->inscrire(['phone' => '+225 07 90 20 00 01'])
            ->assertHasErrors(['phone' => 'unique'])
            ->assertSee('Ce numéro a déjà un compte');

        $this->assertSame(1, Restaurant::count());
        $this->assertGuest();
    }

    public function test_les_erreurs_du_formulaire_n_enregistrent_rien(): void
    {
        $this->inscrire(['passwordConfirmation' => 'Autre2026!'])->assertHasErrors(['password' => 'same']);
        $this->inscrire(['password' => 'court', 'passwordConfirmation' => 'court'])->assertHasErrors(['password' => 'min']);
        $this->inscrire(['acceptTerms' => false])->assertHasErrors(['acceptTerms' => 'accepted']);
        $this->inscrire(['phone' => '12345'])->assertHasErrors(['phone' => 'regex']);
        $this->inscrire(['restaurantName' => ''])->assertHasErrors(['restaurantName' => 'required']);
        $this->inscrire(['type' => 'casino'])->assertHasErrors(['type' => 'in']);

        $this->assertSame(0, Restaurant::count());
        $this->assertSame(0, User::count());
        $this->assertGuest();
    }

    public function test_un_robot_qui_remplit_le_champ_piege_ne_cree_rien(): void
    {
        $this->inscrire(['website' => 'http://spam.example'])->assertRedirect(route('landing'));

        $this->assertSame(0, Restaurant::count());
        $this->assertGuest();
    }

    public function test_pas_plus_de_trois_comptes_par_heure_depuis_la_meme_connexion(): void
    {
        RateLimiter::clear('signup:127.0.0.1');

        foreach (['0790200001', '0790200002', '0790200003'] as $i => $phone) {
            $this->inscrire(['phone' => $phone, 'restaurantName' => "Maquis {$i}"])->assertHasNoErrors();
            Auth::logout();
        }

        $this->inscrire(['phone' => '0790200004'])->assertHasErrors('phone')->assertSee('Trop de comptes créés');
        $this->assertSame(3, Restaurant::count());
    }

    public function test_sa_demande_de_demo_en_attente_est_reglee(): void
    {
        $demo = DemoRequest::create(['contact_name' => 'Koffi Kouassi', 'restaurant_name' => 'Chez Koffi', 'phone' => '0790200001']);

        $this->inscrire()->assertHasNoErrors();

        $demo->refresh();
        $this->assertSame(['converted', Restaurant::sole()->id], [$demo->status, $demo->restaurant_id]);
    }

    // ---------------------------------------------------------------- Ouverte / fermée

    public function test_le_super_admin_peut_fermer_l_inscription_libre(): void
    {
        // Un visiteur a ouvert le formulaire avant la fermeture
        $formulaireOuvert = Livewire::test(SignupForm::class);

        $admin = $this->admin();
        Livewire::actingAs($admin)->test(PlatformSettings::class)->assertSee('Ouverte')->call('toggleSignup')->assertSee('Fermée');
        $this->assertSame('0', PlatformSetting::read(PlatformSetting::SELF_SIGNUP));
        Auth::logout();

        $this->get(route('signup'))->assertRedirect(route('demo.request'));
        $this->get('/register')->assertRedirect('/essai-gratuit');
        Livewire::test(Landing::class)->assertDontSee(route('signup'))->assertSee('Demander une démo gratuite');
        $this->get(route('demo.request'))->assertOk()->assertDontSee('Créer mon compte moi-même');

        // Le formulaire resté ouvert ne crée plus rien
        $formulaireOuvert->set('firstName', 'Koffi')->set('lastName', 'Kouassi')->set('phone', '0790200001')
            ->set('restaurantName', 'Chez Koffi')->set('password', 'Koffi2026!')->set('passwordConfirmation', 'Koffi2026!')
            ->set('acceptTerms', true)->call('submit')->assertRedirect(route('demo.request'));
        $this->assertSame(0, Restaurant::count());

        // Rouverte : tout revient
        Livewire::actingAs($admin)->test(PlatformSettings::class)->call('toggleSignup')->assertSee('Ouverte');
        Auth::logout();
        $this->get(route('signup'))->assertOk();
    }

    // ---------------------------------------------------------------- Suivi du Super Admin

    public function test_le_super_admin_voit_les_nouveaux_inscrits_et_note_l_appel(): void
    {
        $this->inscrire();
        Auth::logout();
        $maquis = Restaurant::sole();
        Product::factory()->count(2)->create(['restaurant_id' => $maquis->id]);

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.restaurants'))->assertOk()
            ->assertSee('Nouveaux inscrits (1)')
            ->assertSee('Maquis Chez Koffi')
            ->assertSee('2 produits')
            ->assertSee('wa.me/2250790200001', false)
            ->assertSee('1 nouvel inscrit à appeler');

        Livewire::actingAs($admin)->test(RestaurantsList::class)
            ->call('setProspect', $maquis->id, 'call_back')
            ->set("prospectNotes.{$maquis->id}", 'Rappeler samedi matin')
            ->call('saveProspectNote', $maquis->id)
            ->assertHasNoErrors();

        $maquis->refresh();
        $this->assertSame(['call_back', 'Rappeler samedi matin'], [$maquis->prospect_status, $maquis->prospect_note]);
        $this->assertNotNull($maquis->prospect_updated_at);

        // Re-cliquer sur le même choix l'enlève
        Livewire::actingAs($admin)->test(RestaurantsList::class)->call('setProspect', $maquis->id, 'call_back');
        $this->assertNull($maquis->fresh()->prospect_status);

        // « Intéressé » : il sort de la liste des inscrits à appeler
        Livewire::actingAs($admin)->test(RestaurantsList::class)
            ->call('setProspect', $maquis->id, 'interested')
            ->assertDontSee('Nouveaux inscrits');
        $this->assertSame('interested', $maquis->fresh()->prospect_status);
    }

    public function test_un_maquis_cree_par_le_super_admin_n_est_pas_un_inscrit(): void
    {
        $maquis = Restaurant::factory()->create(['name' => 'Maquis Installé']);
        $admin = $this->admin();

        Livewire::actingAs($admin)->test(RestaurantsList::class)->assertDontSee('Nouveaux inscrits');

        // On ne peut ni le suivre comme un inscrit, ni le supprimer par ce bouton
        foreach (['setProspect' => [$maquis->id, 'not_interested'], 'saveProspectNote' => [$maquis->id], 'deleteSignup' => [$maquis->id]] as $method => $args) {
            try {
                Livewire::actingAs($admin)->test(RestaurantsList::class)->call($method, ...$args)->assertStatus(404);
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }

        $maquis->refresh();
        $this->assertSame(['admin', null], [$maquis->signup_source, $maquis->prospect_status]);
    }

    public function test_supprimer_un_inscrit_pas_interesse_efface_tout_y_compris_les_photos(): void
    {
        Storage::fake(config('filesystems.photos_disk', 'local'));
        $disk = Storage::disk(config('filesystems.photos_disk', 'local'));

        $this->inscrire();
        Auth::logout();
        $maquis = Restaurant::sole();
        $owner = User::sole();
        $disk->put('avatars/koffi.jpg', 'x');
        $owner->forceFill(['avatar_path' => 'avatars/koffi.jpg'])->save();
        $product = Product::factory()->create(['restaurant_id' => $maquis->id]);
        $disk->put('produits/biere.jpg', 'x');
        $product->forceFill(['photo' => 'produits/biere.jpg'])->save();
        Order::factory()->create(['restaurant_id' => $maquis->id, 'user_id' => $owner->id]);

        // Un autre maquis ne doit pas être touché
        $autre = Restaurant::factory()->create();
        Product::factory()->create(['restaurant_id' => $autre->id]);

        $admin = $this->admin();

        // Pas encore « Pas intéressé » : refusé, et pas de bouton
        Livewire::actingAs($admin)->test(RestaurantsList::class)
            ->assertDontSee('Supprimer définitivement')
            ->call('deleteSignup', $maquis->id);
        $this->assertTrue(Restaurant::whereKey($maquis->id)->exists());

        Livewire::actingAs($admin)->test(RestaurantsList::class)
            ->call('setProspect', $maquis->id, 'not_interested')
            ->assertSee('Supprimer définitivement')
            ->call('deleteSignup', $maquis->id)
            ->assertSee('Maquis Chez Koffi est supprimé')
            ->assertDontSee('Nouveaux inscrits');

        $this->assertFalse(Restaurant::whereKey($maquis->id)->exists());
        $this->assertSame(0, DB::table('users')->where('restaurant_id', $maquis->id)->count());
        $this->assertSame(0, DB::table('products')->where('restaurant_id', $maquis->id)->count());
        $this->assertSame(0, DB::table('orders')->where('restaurant_id', $maquis->id)->count());
        $disk->assertMissing('avatars/koffi.jpg');
        $disk->assertMissing('produits/biere.jpg');

        $this->assertTrue(Restaurant::whereKey($autre->id)->exists());
        $this->assertSame(1, DB::table('products')->where('restaurant_id', $autre->id)->count());
    }

    public function test_un_inscrit_qui_a_paye_ne_se_supprime_pas_depuis_la_liste(): void
    {
        $maquis = $this->inscritFini(2);
        $maquis->forceFill(['prospect_status' => 'not_interested'])->save();
        $admin = $this->admin();
        $this->payer($maquis, $admin);

        Livewire::actingAs($admin)->test(RestaurantsList::class)
            ->assertDontSee('Supprimer définitivement')
            ->call('deleteSignup', $maquis->id);

        $this->assertTrue(Restaurant::whereKey($maquis->id)->exists());
    }

    public function test_seul_le_super_admin_voit_la_liste(): void
    {
        $maquis = Restaurant::factory()->create();
        $owner = User::factory()->owner()->create(['restaurant_id' => $maquis->id]);

        $this->actingAs($owner)->get(route('admin.restaurants'))->assertRedirect()->assertDontSee('Nouveaux inscrits');
    }

    // ---------------------------------------------------------------- Nettoyage automatique

    private function payer(Restaurant $maquis, User $admin): void
    {
        SubscriptionPayment::create([
            'restaurant_id' => $maquis->id,
            'plan_id' => Plan::query()->value('id'),
            'amount' => 10000,
            'months' => 1,
            'method' => 'wave',
            'reference' => 'TEST',
            'period_start' => now()->toDateString(),
            'period_end' => now()->addMonth()->toDateString(),
            'recorded_by' => $admin->id,
        ]);
    }

    public function test_le_nettoyage_efface_seulement_les_inscrits_abandonnes(): void
    {
        $abandonne = $this->inscritFini(Restaurant::ABANDONED_DELETE_DAYS + 1);
        $aRappeler = $this->inscritFini(Restaurant::ABANDONED_DELETE_DAYS + 1, ['name' => 'À rappeler']);
        $aRappeler->forceFill(['prospect_status' => 'call_back'])->save();

        $recent = $this->inscritFini(Restaurant::ABANDONED_DELETE_DAYS - 1);
        $interesse = $this->inscritFini(60);
        $interesse->forceFill(['prospect_status' => 'interested'])->save();
        $paye = $this->inscritFini(60);
        $this->payer($paye, $this->admin());
        $client = $this->inscritFini(60, ['subscription_status' => 'active']);

        // Créé par le Super Admin : jamais effacé ici
        $installe = Restaurant::factory()->create(['subscription_status' => 'trial', 'trial_ends_at' => now()->subDays(90)]);

        $this->artisan('restaurants:prune-abandoned', ['--dry-run' => true])->expectsOutputToContain('2 maquis seraient effacés')->assertSuccessful();
        $this->assertSame(7, Restaurant::count());

        $this->artisan('restaurants:prune-abandoned')->expectsOutputToContain('2 maquis abandonné(s) effacé(s)')->assertSuccessful();

        $this->assertFalse(Restaurant::whereKey($abandonne->id)->exists());
        $this->assertFalse(Restaurant::whereKey($aRappeler->id)->exists());
        foreach ([$recent, $interesse, $paye, $client, $installe] as $kept) {
            $this->assertTrue(Restaurant::whereKey($kept->id)->exists(), "{$kept->name} aurait dû être gardé");
        }
    }

    public function test_le_super_admin_est_prevenu_une_semaine_avant_l_effacement(): void
    {
        $bientot = $this->inscritFini(Restaurant::ABANDONED_DELETE_DAYS - 3, ['name' => 'Maquis Bientôt']);
        $this->inscritFini(1, ['name' => 'Maquis Tranquille']);

        $date = $bientot->autoDeleteAt()->format('d/m/Y');
        $this->assertSame(now()->addDays(4)->format('d/m/Y'), $date);

        Livewire::actingAs($this->admin())->test(RestaurantsList::class)
            ->assertSee("Sera effacé automatiquement le {$date}")
            ->assertSeeInOrder(['Maquis Bientôt', 'Sera effacé automatiquement'])
            ->call('setProspect', $bientot->id, 'interested');

        $this->assertNull($bientot->fresh()->autoDeleteAt());
        $this->artisan('restaurants:prune-abandoned');
        $this->travel(10)->days();
        $this->artisan('restaurants:prune-abandoned');
        $this->assertTrue(Restaurant::whereKey($bientot->id)->exists());
    }

    public function test_le_nettoyage_est_planifie_chaque_jour(): void
    {
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->filter(fn ($e) => str_contains($e->command ?? '', 'restaurants:prune-abandoned'));

        $this->assertCount(1, $events);
        $this->assertSame('0 4 * * *', $events->first()->expression);
    }
}
