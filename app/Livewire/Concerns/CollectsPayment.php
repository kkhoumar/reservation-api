<?php

namespace App\Livewire\Concerns;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Validation\Rule;

/**
 * Champs d'encaissement partagés (comptoir et écran d'encaissement) :
 * espèces, Mobile Money, ou Mobile Money + espèces pour le reste.
 *
 * Le composant fournit $amountReceived (espèces reçues) et paymentTotal().
 */
trait CollectsPayment
{
    public string $paymentMethod = 'cash';
    public ?int $mobileAmount = null;
    public string $reference = '';

    /** « Espèces + Mobile Money » : la caissière tape les deux montants que donne le client. */
    public bool $mixed = false;

    /** Fonds de départ, si la caisse est ouverte depuis l'écran de paiement. */
    public int $openingAmount = 0;

    abstract protected function paymentTotal(): int;

    protected function registerIsOpen(): bool
    {
        return \App\Models\CashRegister::isOpenFor(auth()->user()->currentRestaurantId());
    }

    /** La caisse est fermée : on l'ouvre sans quitter l'encaissement. */
    public function openRegisterHere(): void
    {
        abort_unless(\App\Models\CashRegister::canOpen(auth()->user()), 403);

        $this->validate(['openingAmount' => 'required|integer|min:0|max:100000000'], [
            'openingAmount.*' => 'Entrez le fonds de départ en chiffres (0 s\'il n\'y en a pas).',
        ]);

        \App\Models\CashRegister::openFor(auth()->user()->currentRestaurantId(), auth()->user(), $this->openingAmount);
        $this->openingAmount = 0;
        session()->flash('register-opened', 'Caisse ouverte. Vous pouvez encaisser.');
    }

    /** Bouton du haut : Espèces, ou un opérateur pour tout payer par Mobile Money. */
    public function choosePayment(string $method): void
    {
        if (! array_key_exists($method, Payment::METHODS)) {
            return;
        }

        $this->mixed = false;
        $this->countingBills = false;
        $this->mobileAmount = null;
        $this->paymentMethod = $method;
        $this->updatedPaymentMethod($method);
        $this->resetValidation();
    }

    /** Bouton « Espèces + Mobile Money » : les deux cases sont vides, prêtes à remplir. */
    public function chooseMixed(): void
    {
        $this->mixed = true;
        $this->countingBills = false;

        if ($this->paymentMethod === 'cash') {
            $this->paymentMethod = 'wave';
        }

        $this->mobileAmount = null;
        $this->amountReceived = null;
        $this->resetValidation();
    }

    /** Boutons des billets : « compte juste » ou le billet tendu par le client. */
    public function setCashReceived(int $amount): void
    {
        $this->countingBills = false;
        $this->amountReceived = max(0, min($amount, 100000000));
    }

    /**
     * Les billets touchés un par un s'additionnent (2 × 5 000 = 10 000).
     * Le premier billet touché remplace le montant proposé.
     */
    public bool $countingBills = false;

    public function addBill(int $bill): void
    {
        if (! in_array($bill, Payment::BILLS, true)) {
            return;
        }

        $start = $this->countingBills ? (int) $this->amountReceived : 0;
        $this->countingBills = true;
        $this->amountReceived = min($start + $bill, 100000000);
    }

    /** « Effacer » : on recompte les billets depuis zéro. */
    public function clearCash(): void
    {
        $this->countingBills = true;
        $this->amountReceived = 0;
    }

    /** Fonds de départ : les billets mis dans le tiroir s'additionnent aussi. */
    public bool $countingOpening = false;

    public function addOpeningBill(int $bill): void
    {
        if (! in_array($bill, Payment::BILLS, true)) {
            return;
        }

        $start = $this->countingOpening ? (int) $this->openingAmount : 0;
        $this->countingOpening = true;
        $this->openingAmount = min($start + $bill, 100000000);
    }

    public function setOpening(int $amount): void
    {
        $this->countingOpening = $amount === 0;
        $this->openingAmount = max(0, min($amount, 100000000));
    }
    /** Choisir un opérateur : par défaut, tout est payé par Mobile Money. */
    public function updatedPaymentMethod(string $value): void
    {
        // Paiement mixte : on change seulement d'opérateur, les montants restent
        if ($this->mixed) {
            if ($value === 'cash') {
                $this->mixed = false;
            } else {
                return;
            }
        }

        if ($value === 'cash') {
            $this->mobileAmount = null;
            $this->reference = '';
            $this->amountReceived = $this->paymentTotal();

            return;
        }

        if ($this->mobileAmount === null) {
            $this->mobileAmount = $this->paymentTotal();
            $this->amountReceived = 0;
        }
    }

    protected function resetPaymentFields(): void
    {
        $this->paymentMethod = 'cash';
        $this->mobileAmount = null;
        $this->reference = '';
        $this->mixed = false;
    }

    protected function paymentRules(): array
    {
        return [
            'paymentMethod' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'mobileAmount' => $this->paymentMethod === 'cash' ? 'nullable' : 'required|integer|min:1|max:100000000',
            'reference' => 'nullable|string|max:100',
            'amountReceived' => 'nullable|integer|min:0|max:100000000',
        ];
    }

    protected function paymentMessages(): array
    {
        return [
            'mobileAmount.required' => 'Indiquez le montant payé par Mobile Money.',
            'mobileAmount.min' => 'Le montant Mobile Money doit être supérieur à zéro.',
        ];
    }

    protected function mobilePart(): int
    {
        return $this->paymentMethod === 'cash' ? 0 : (int) $this->mobileAmount;
    }

    /** Espèces encore à recevoir après la part Mobile Money. */
    public function cashDue(): int
    {
        return max(0, $this->paymentTotal() - $this->mobilePart());
    }

    public function changeToGive(): int
    {
        return max(0, (int) $this->amountReceived - $this->cashDue());
    }

    /**
     * @throws \App\Exceptions\BusinessRuleException
     */
    protected function recordPaymentFor(Order $order): Payment
    {
        return Payment::recordPayment(
            $order,
            auth()->user(),
            (int) $this->amountReceived,
            $this->paymentMethod === 'cash' ? null : $this->paymentMethod,
            $this->mobilePart(),
            trim($this->reference) ?: null,
        );
    }
}
