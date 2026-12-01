<?php

namespace Tests\Feature;

use App\Livewire\CashRegisterManage;
use App\Livewire\TakePayment;
use App\Models\CashRegister;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Caisse sur téléphone : on touche les billets reçus comme on les compte dans la main
 * (ils s'additionnent), la monnaie à rendre s'affiche en grand, et le fonds de départ
 * se remplit de la même façon.
 */
class CashPadTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $maquis;
    private User $jean;
    private Order $bon;

    protected function setUp(): void
    {
        parent::setUp();

        $this->maquis = Restaurant::factory()->create();
        $this->jean = User::factory()->cashier()->create(['restaurant_id' => $this->maquis->id]);
        $aya = User::factory()->server()->create(['restaurant_id' => $this->maquis->id, 'first_name' => 'Aya']);
        $this->bon = Order::factory()->awaitingPayment(7500)->create(['restaurant_id' => $this->maquis->id, 'user_id' => $aya->id]);
        $this->actingAs($this->jean);
    }

    public function test_les_billets_s_additionnent_et_la_monnaie_s_affiche_en_grand(): void
    {
        $this->openRegister($this->maquis, $this->jean, 10000);

        Livewire::test(TakePayment::class, ['order' => $this->bon->id])
            ->assertSet('amountReceived', 7500)       // « compte juste » proposé
            ->assertSee('servi par Aya')
            ->call('addBill', 5000)                   // le premier billet remplace le montant proposé
            ->assertSet('amountReceived', 5000)
            ->assertSee('Il manque')
            ->call('addBill', 5000)                   // le second s'ajoute
            ->assertSet('amountReceived', 10000)
            ->assertSeeHtml('<span>Monnaie à rendre</span><strong>2 500 F</strong>')
            ->call('addBill', 3000)                   // pas un vrai billet : ignoré
            ->assertSet('amountReceived', 10000)
            ->call('clearCash')
            ->assertSet('amountReceived', 0)
            ->call('addBill', 10000)
            ->assertSet('amountReceived', 10000)
            ->call('setCashReceived', 7500)           // « compte juste » remet le comptage à zéro
            ->call('addBill', 1000)
            ->assertSet('amountReceived', 1000)
            ->call('setCashReceived', 10000)
            ->call('confirmPayment')
            ->assertHasNoErrors();

        $payment = Payment::sole();
        $this->assertSame([10000, 2500], [$payment->amount_received, $payment->change_given]);
    }

    public function test_le_bouton_valider_reste_en_bas_avec_le_total(): void
    {
        $this->openRegister($this->maquis, $this->jean, 0);

        Livewire::test(TakePayment::class, ['order' => $this->bon->id])
            ->assertSeeHtml('class="tp-bar"')
            ->assertSee('Valider le paiement')
            ->assertSee('7 500 F');
    }

    public function test_le_fonds_de_depart_se_remplit_avec_les_billets(): void
    {
        Livewire::test(CashRegisterManage::class)
            ->call('addOpeningBill', 10000)
            ->call('addOpeningBill', 10000)
            ->call('addOpeningBill', 500)
            ->assertSet('openingAmount', 20500)
            ->call('setOpening', 20000)
            ->assertSet('openingAmount', 20000)
            ->call('addOpeningBill', 5000)            // après un montant rapide, on recompte depuis zéro
            ->assertSet('openingAmount', 5000)
            ->call('setOpening', 0)
            ->call('addOpeningBill', 2000)
            ->call('addOpeningBill', 2000)
            ->assertSet('openingAmount', 4000)
            ->call('openRegister');

        $this->assertSame(4000, (int) CashRegister::sole()->opening_amount);
    }

    public function test_ouvrir_la_caisse_depuis_le_paiement_avec_les_billets(): void
    {
        Livewire::test(TakePayment::class, ['order' => $this->bon->id])
            ->assertSee('La caisse est fermée')
            ->call('addOpeningBill', 10000)
            ->call('addOpeningBill', 5000)
            ->call('openRegisterHere')
            ->assertSee('Caisse ouverte. Vous pouvez encaisser.');

        $this->assertSame(15000, (int) CashRegister::sole()->opening_amount);
    }
}
