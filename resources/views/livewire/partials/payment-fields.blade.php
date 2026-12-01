{{-- Champs d'encaissement : $total (total du bon). Partagé par l'écran Paiement et le Comptoir. --}}
@php
    $methods = \App\Models\Payment::METHODS;
    $colors = \App\Models\Payment::METHOD_COLORS;
    $mobileMethods = array_intersect_key($methods, array_flip(\App\Models\Payment::MOBILE_METHODS));
    $isMobile = $paymentMethod !== 'cash';
    $mobile = $isMobile ? (int) $mobileAmount : 0;
    $cashDue = max(0, $total - $mobile);
    $cash = (int) $amountReceived;
    $change = max(0, $cash - $cashDue);
    $missing = max(0, $total - $mobile - $cash);
    $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ');
    // Billets que le client tend le plus souvent, au-dessus de ce qu'il doit
    $bills = $cashDue > 0 ? array_slice(array_values(array_filter([1000, 2000, 5000, 10000, 20000], fn ($b) => $b > $cashDue)), 0, 3) : [];
    $chips = [];
    if ($cashDue > 0) {
        $chips[] = ['Compte juste', "setCashReceived({$cashDue})", ! $countingBills && $cash === $cashDue];
        foreach ($bills as $bill) {
            $chips[] = [$fcfa($bill), "setCashReceived({$bill})", ! $countingBills && $cash === $bill];
        }
        $chips[] = ['Effacer', 'clearCash', false];
    }
    $takesCash = ! $isMobile || $mixed || $cashDue > 0;
    // Initiales sur la pastille de chaque opérateur
    $badge = ['wave' => 'W', 'orange_money' => 'OM', 'mtn_momo' => 'MTN', 'moov_money' => 'M'];
@endphp

<div class="pf">
    <div class="pf-label">Comment le client paie ?</div>
    <div class="pf-modes">
        @foreach ($methods as $value => $label)
            @php [$bg, $fg] = $colors[$value] ?? ['#6B7B75', '#FFFFFF']; $on = ! $mixed && $paymentMethod === $value; @endphp
            <button type="button" class="pf-mode {{ $on ? 'on' : '' }}" wire:click="choosePayment('{{ $value }}')" aria-pressed="{{ $on ? 'true' : 'false' }}">
                <span class="pf-dot" style="background: {{ $bg }}; color: {{ $fg }};" aria-hidden="true">
                    @if ($value === 'cash')<x-icon name="cash" size="20" />@else{{ $badge[$value] ?? '' }}@endif
                </span>
                <span>{{ $label }}</span>
            </button>
        @endforeach
        <button type="button" class="pf-mode {{ $mixed ? 'on' : '' }}" wire:click="chooseMixed" aria-pressed="{{ $mixed ? 'true' : 'false' }}">
            <span class="pf-dot" style="background: #6B7B75; color: #fff;" aria-hidden="true"><x-icon name="phone" size="18" /></span>
            <span>Espèces + Mobile Money</span>
        </button>
    </div>
    @error('paymentMethod') <div class="pf-err">{{ $message }}</div> @enderror

    @if ($mixed)
        {{-- ===== Paiement mixte : une partie en espèces, le reste par téléphone ===== --}}
        <div class="pf-two">
            <div>
                <label class="pf-label">Mobile Money</label>
                <x-money-input model="mobileAmount" live placeholder="0" class="pf-input" />
                <select wire:model.live="paymentMethod" aria-label="Opérateur" class="pf-select">
                    @foreach ($mobileMethods as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="pf-label">Espèces</label>
                <x-money-input model="amountReceived" live placeholder="0" class="pf-input" />
            </div>
        </div>
        @include('livewire.partials.cash-pad', ['add' => 'addBill', 'chips' => $chips])

        <label class="pf-label" style="margin-top: 14px;">Référence de la transaction <span class="pf-soft">facultatif</span></label>
        <input type="text" wire:model="reference" maxlength="100" class="pf-ref">

        <div class="pf-sum">
            <div><span>Total du bon</span><strong>{{ $fcfa($total) }} F</strong></div>
            <div><span>Payé</span><strong>{{ $fcfa($mobile + $cash) }} F</strong></div>
        </div>
    @else
        @if ($isMobile)
            <div class="pf-two">
                <div>
                    <label class="pf-label">Montant {{ $methods[$paymentMethod] }} (FCFA)</label>
                    <x-money-input model="mobileAmount" live class="pf-input" />
                </div>
                <div>
                    <label class="pf-label">Référence de la transaction <span class="pf-soft">facultatif</span></label>
                    <input type="text" wire:model="reference" maxlength="100" class="pf-ref">
                </div>
            </div>
            @if ($cashDue > 0)
                <div class="pf-rest">Reste en espèces : <strong>{{ $fcfa($cashDue) }} FCFA</strong></div>
            @endif
        @endif

        @if ($takesCash)
            <div class="pf-recu">
                <label class="pf-label" for="pf-cash-{{ $this->getId() }}">{{ $isMobile ? 'Espèces reçues pour le reste' : 'Argent reçu du client' }}</label>
                <div class="pf-recu-row">
                    <x-money-input model="amountReceived" live id="pf-cash-{{ $this->getId() }}" class="pf-big" />
                    <span>F</span>
                </div>
                <div class="pf-hint">Touchez les billets reçus, ou tapez le montant.</div>
            </div>
            @include('livewire.partials.cash-pad', ['add' => 'addBill', 'chips' => $chips])
        @endif
    @endif

    {{-- La monnaie, en très grand : c'est ce que le caissier doit voir d'un coup d'œil --}}
    @if ($takesCash || $mixed)
        @if ($missing > 0)
            <div class="pf-change miss" role="status"><span>Il manque</span><strong>{{ $fcfa($missing) }} F</strong></div>
        @else
            <div class="pf-change" role="status"><span>Monnaie à rendre</span><strong>{{ $fcfa($change) }} F</strong></div>
        @endif
    @endif

    @error('amountReceived') <div class="pf-err">{{ $message }}</div> @enderror
    @error('mobileAmount') <div class="pf-err">{{ $message }}</div> @enderror
    @error('reference') <div class="pf-err">{{ $message }}</div> @enderror

    @if ($isMobile)
        <div class="pf-note"><x-icon name="phone" size="16" /> Vérifiez que le paiement est bien arrivé sur le téléphone du maquis.</div>
    @endif
</div>

@once
    <style>
        .pf-label { display: block; font-size: 13px; font-weight: 800; color: var(--color-text-secondary); text-transform: uppercase; letter-spacing: .04em; margin: 0 0 8px; }
        .pf-soft { font-weight: 600; text-transform: none; letter-spacing: 0; }
        .pf-modes { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-bottom: 16px; }
        .pf-mode { display: flex; align-items: center; gap: 10px; min-height: 60px; padding: 10px 12px; border-radius: 16px; border: 2px solid var(--color-border);
            background: #fff; color: var(--color-text); font: inherit; font-weight: 800; font-size: 15px; line-height: 1.2; text-align: left; cursor: pointer;
            transition: border-color .15s ease, background .15s ease, box-shadow .15s ease; -webkit-tap-highlight-color: transparent; }
        .pf-mode.on { border-color: var(--color-primary); background: var(--color-mint, #EEF6F2); box-shadow: 0 6px 16px rgba(11, 77, 60, .15); }
        .pf-mode:last-child:nth-child(odd) { grid-column: span 2; }
        .pf-dot { width: 36px; height: 36px; border-radius: 11px; flex: none; display: grid; place-items: center; font-size: 12px; font-weight: 900; }
        .pf-two { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-bottom: 12px; }
        .pf-input, .pf-ref, .pf-select { width: 100%; }
        .pf-input { font-size: 18px; }
        .pf-select { margin-top: 6px; }
        .pf-recu { background: var(--color-bg); border-radius: 16px; padding: 12px 14px; margin-bottom: 10px; }
        .pf-recu .pf-label { margin-bottom: 4px; }
        .pf-recu-row { display: flex; align-items: center; gap: 8px; }
        .pf-big { flex: 1; min-width: 0; font-size: 30px !important; font-weight: 900; padding: 6px 10px !important; background: #fff; }
        .pf-recu-row span { font-size: 20px; font-weight: 800; color: var(--color-text-secondary); }
        .pf-hint { font-size: 12.5px; color: var(--color-text-secondary); margin-top: 6px; }
        .pf-rest { font-size: 14px; margin: -2px 0 12px; }
        .pf-sum { margin-top: 12px; background: var(--color-bg); border-radius: 12px; padding: 10px 14px; font-size: 14px; }
        .pf-sum div { display: flex; justify-content: space-between; gap: 10px; }
        .pf-change { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 14px; padding: 14px 18px; border-radius: 18px;
            background: var(--color-primary); color: #fff; }
        .pf-change span { font-size: 15px; font-weight: 700; }
        .pf-change strong { font-size: 32px; font-weight: 900; color: #9BE3C2; white-space: nowrap; }
        .pf-change.miss { background: #FDECEC; color: #8F1F1F; }
        .pf-change.miss strong { color: #B42828; }
        .pf-err { color: var(--color-danger); font-size: 13px; margin-top: 8px; }
        .pf-note { display: flex; align-items: center; gap: 6px; color: var(--color-text-secondary); font-size: 13px; margin-top: 12px; }
        @media (max-width: 520px) { .pf-two { grid-template-columns: minmax(0, 1fr); gap: 14px; } }
        @media (max-width: 360px) { .pf-mode { font-size: 14px; gap: 8px; padding: 10px; } .pf-change strong { font-size: 28px; } }
    </style>
@endonce
