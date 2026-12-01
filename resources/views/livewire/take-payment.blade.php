@php $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' '); @endphp
<div class="tp" x-data="{ credit: @js($errors->has('creditCustomerId')) }">
    <x-flash />

    {{-- En-tête : la table en gros, le bon et le serveur --}}
    <div class="tp-head">
        <a href="{{ route('tables.index') }}" class="tp-back" aria-label="Retour aux tables"><x-icon name="arrow-left" size="20" /></a>
        <div style="min-width: 0;">
            <h1>{{ $order->restaurantTable?->label ?? 'À emporter' }}</h1>
            <div class="tp-sub">
                Bon {{ $order->order_number }}@if ($order->server) · servi par {{ $order->server->first_name }}@endif
            </div>
        </div>
    </div>

    <div class="tp-grid">
        {{-- La commande --}}
        <div class="card tp-card">
            <div class="pf-label">La commande</div>
            @foreach ($order->items as $item)
                <div class="tp-line">
                    @if ($item->product)
                        <x-product-art :product="$item->product" :label="false" class="tp-thumb" />
                    @endif
                    <span class="tp-name">
                        {{ $item->quantity }} × {{ $item->product->name ?? 'Article' }}
                        @if ($item->is_offered)<strong class="tp-offered">OFFERT</strong>@endif
                        <small>{{ $fcfa($item->unit_price) }} F l'unité</small>
                    </span>
                    <span class="tp-price">{{ $fcfa($item->total) }} F</span>
                </div>
            @endforeach

            @if ($order->discount_amount > 0)
                <div class="tp-line tp-discount">
                    <span class="tp-name">Remise ({{ $order->discount_reason }})</span>
                    <span class="tp-price">−{{ $fcfa($order->discount_amount) }} F</span>
                </div>
            @endif

            <div class="tp-total">
                <span>Total à payer</span>
                <strong>{{ $fcfa($order->total) }} F</strong>
            </div>
        </div>

        {{-- L'encaissement --}}
        <div class="card tp-card">
            @if (session('register-opened'))
                <div class="tp-ok">{{ session('register-opened') }}</div>
            @endif

            @if ($registerOpen)
                @include('livewire.partials.payment-fields', ['total' => $order->total])
            @else
                @include('livewire.partials.register-closed-gate')
            @endif

            {{-- Les autres choix, en petit : remise ou crédit --}}
            @if (($canGestures && ! $order->isPaid()) || $canCredit)
                <div class="tp-others">
                    @if ($canGestures && ! $order->isPaid())
                        <button type="button" wire:click="$toggle('showGestures')" class="tp-other {{ $showGestures ? 'on' : '' }}" aria-expanded="{{ $showGestures ? 'true' : 'false' }}">
                            <x-icon name="gift" size="18" /> {{ $showGestures ? 'Fermer' : 'Offrir / remise' }}
                        </button>
                    @endif
                    @if ($canCredit)
                        <button type="button" @click="credit = !credit" class="tp-other" :class="{ on: credit }" :aria-expanded="credit">
                            <x-icon name="notebook" size="18" /> Mettre à crédit
                        </button>
                    @endif
                </div>
            @endif

            @if ($canGestures && ! $order->isPaid() && $showGestures)
                <div class="tp-panel">
                    @include('livewire.partials.gesture-panel', ['order' => $order])
                </div>
            @endif

            @if ($canCredit)
                <div class="tp-panel" x-show="credit" x-cloak>
                    <label class="pf-label" for="tp-credit">À crédit pour :</label>
                    <select id="tp-credit" wire:model="creditCustomerId" style="width: 100%; margin-bottom: 8px;">
                        <option value="">Choisir le client</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }}{{ $customer->phone ? ' · ' . $customer->phone : '' }}</option>
                        @endforeach
                    </select>
                    @error('creditCustomerId') <div class="pf-err" style="margin: 0 0 8px;">{{ $message }}</div> @enderror
                    <button type="button" wire:click="chargeToCustomer" class="btn btn-ghost" style="width: 100%; justify-content: center;">Mettre à crédit</button>
                </div>
            @endif
        </div>
    </div>

    {{-- Le bouton principal reste toujours visible en bas de l'écran --}}
    @if ($registerOpen && ! $order->isPaid())
        <div class="tp-bar">
            <button type="button" wire:click="confirmPayment" wire:loading.attr="disabled" wire:target="confirmPayment" class="tp-go">
                <span class="tp-go-l"><x-icon name="check" size="22" stroke="2.8" /> Valider le paiement</span>
                <strong>{{ $fcfa($order->total) }} F</strong>
            </button>
        </div>
    @endif

    <style>
        .tp-head { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; }
        .tp-head h1 { margin: 0; line-height: 1.1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .tp-sub { font-size: 13.5px; font-weight: 600; color: var(--color-text-secondary); margin-top: 3px; }
        .tp-back { flex: none; width: 44px; height: 44px; border-radius: 12px; border: 1px solid var(--color-border); background: var(--color-surface, #fff);
            display: grid; place-items: center; color: var(--color-text); }
        .tp-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.1fr); gap: 16px; align-items: start; }
        .tp-card { margin: 0; }
        .tp-line { display: flex; align-items: center; gap: 12px; padding: 7px 0; }
        .tp-thumb { width: 46px; height: 46px; border-radius: 12px; flex: none; }
        .tp-name { flex: 1; min-width: 0; font-weight: 700; font-size: 15px; }
        .tp-name small { display: block; font-weight: 500; font-size: 13px; color: var(--color-text-secondary); }
        .tp-offered { font-size: 11px; color: var(--color-primary); margin-left: 4px; }
        .tp-price { font-weight: 800; font-size: 15px; white-space: nowrap; }
        .tp-discount { color: var(--color-primary); }
        .tp-total { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; border-top: 1px dashed var(--color-border); margin-top: 8px; padding-top: 12px; }
        .tp-total span { font-weight: 800; font-size: 16px; }
        .tp-total strong { font-size: 28px; font-weight: 900; color: var(--color-accent-dark, #B5501D); white-space: nowrap; }
        .tp-ok { background: var(--color-success-bg); color: var(--color-success); font-weight: 700; font-size: 14px; border-radius: 12px; padding: 10px 14px; margin-bottom: 14px; }
        .tp-others { display: flex; gap: 10px; margin-top: 16px; padding-top: 14px; border-top: 1px dashed var(--color-border); }
        .tp-other { flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 48px; padding: 10px 12px; border-radius: 14px;
            border: 1.5px solid var(--color-border); background: #fff; color: var(--color-text); font: inherit; font-weight: 700; font-size: 14px; cursor: pointer; }
        .tp-other.on { border-color: var(--color-primary); background: var(--color-mint, #EEF6F2); color: var(--color-primary); }
        .tp-panel { margin-top: 12px; }
        .tp-bar { position: sticky; bottom: 0; z-index: 30; margin: 16px -4px 0; padding: 10px 4px calc(12px + env(safe-area-inset-bottom));
            background: linear-gradient(180deg, rgba(243, 246, 245, 0), var(--color-bg) 30%); }
        .tp-go { width: 100%; display: flex; align-items: center; justify-content: space-between; gap: 12px; min-height: 58px; padding: 14px 20px; border: 0; border-radius: 16px;
            background: var(--color-accent); color: #fff; font: inherit; font-weight: 800; font-size: 17px; cursor: pointer; box-shadow: 0 10px 24px rgba(210, 98, 42, .35); }
        .tp-go:hover { background: var(--color-accent-dark); }
        .tp-go:disabled { opacity: .7; }
        .tp-go-l { display: inline-flex; align-items: center; gap: 10px; }
        .tp-go strong { font-size: 19px; font-weight: 900; white-space: nowrap; }
        @media (max-width: 860px) {
            .tp-grid { grid-template-columns: minmax(0, 1fr); gap: 12px; }
        }
        @media (max-width: 360px) {
            .tp-go { font-size: 16px; padding: 14px 16px; }
            .tp-others { flex-direction: column; }
        }
    </style>
</div>
