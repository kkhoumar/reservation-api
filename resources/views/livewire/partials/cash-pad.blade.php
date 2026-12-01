{{--
    Pavé de billets : on touche les billets comme on les compte dans la main,
    ils s'additionnent. En dessous, des montants tout prêts.
    @include('livewire.partials.cash-pad', [
        'add' => 'addBill',                                   // méthode Livewire qui ajoute un billet
        'chips' => [['Compte juste', 'setCashReceived(7500)', true], …],   // [texte, appel, actif]
    ])
--}}
@php
    $billStyles = [
        500 => ['pièce', '#ECE6D6', '#5C5240'],
        1000 => ['billet', '#F3DFC8', '#7A4A1E'],
        2000 => ['billet', '#DAE5F2', '#244A7A'],
        5000 => ['billet', '#DDECDF', '#245A30'],
        10000 => ['billet', '#E9DFF2', '#4E2C73'],
    ];
@endphp
<div class="cp">
    <div class="cp-bills" role="group" aria-label="Billets reçus">
        @foreach (\App\Models\Payment::BILLS as $bill)
            @php [$kind, $bg, $fg] = $billStyles[$bill]; @endphp
            <button type="button" class="cp-bill" wire:click="{{ $add }}({{ $bill }})" style="background: {{ $bg }}; color: {{ $fg }};"
                    aria-label="Ajouter {{ $kind === 'pièce' ? 'une pièce' : 'un billet' }} de {{ number_format($bill, 0, ',', ' ') }} F">
                {{ number_format($bill, 0, ',', ' ') }}<small>{{ $kind }}</small>
            </button>
        @endforeach
    </div>
    @if (! empty($chips))
        <div class="cp-chips">
            @foreach ($chips as [$label, $call, $on])
                <button type="button" class="cp-chip {{ $on ? 'on' : '' }}" wire:click="{{ $call }}" aria-pressed="{{ $on ? 'true' : 'false' }}">{{ $label }}</button>
            @endforeach
        </div>
    @endif
</div>

@once
    <style>
        .cp-bills { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 7px; }
        .cp-bill { min-height: 54px; border-radius: 11px; border: 1.5px solid rgba(0, 0, 0, .08); display: flex; flex-direction: column; align-items: center; justify-content: center;
            font: inherit; font-weight: 900; font-size: 14px; line-height: 1.15; cursor: pointer; padding: 4px 2px; transition: transform .1s ease; -webkit-tap-highlight-color: transparent; }
        .cp-bill small { font-size: 10px; font-weight: 700; opacity: .75; }
        .cp-bill:active { transform: scale(.93); }
        .cp-chips { display: flex; flex-wrap: wrap; gap: 7px; margin-top: 10px; }
        .cp-chip { min-height: 40px; padding: 8px 14px; border-radius: 999px; border: 1.5px solid var(--color-border); background: #fff; color: var(--color-text);
            font: inherit; font-size: 14px; font-weight: 700; cursor: pointer; }
        .cp-chip.on { background: var(--color-primary); border-color: var(--color-primary); color: #fff; }
        @media (max-width: 360px) { .cp-bills { gap: 5px; } .cp-bill { font-size: 13px; } }
    </style>
@endonce
