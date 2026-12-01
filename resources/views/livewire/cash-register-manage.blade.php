@php
    $fcfa = fn ($n) => number_format((int) $n, 0, ',', ' ');
    $line = 'display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--color-border); font-size: 14px;';
    $hint = 'display: block; font-size: 12px; color: var(--color-text-secondary); font-weight: 400;';
@endphp

<div class="cr" x-data="{ journal: false, explain: false }">
    <x-flash />


    <div style="margin-bottom: 20px;">
        <div style="font-size: 12px; font-weight: 600; color: var(--color-accent); text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 4px;">
            Encaissement
        </div>
        <h1>Caisse</h1>
    </div>

    @if (!$register)
        {{-- ================= CAISSE FERMÉE : OUVERTURE ================= --}}
        <div class="cr-open">
            <div class="card cr-closed">
                <span class="cr-lock" aria-hidden="true"><x-icon name="lock" size="30" /></span>
                <h2>La caisse est fermée</h2>
                <p>
                    Comptez l'argent que vous mettez dans le tiroir pour rendre la monnaie aux clients :
                    c'est le <strong>fonds de départ</strong>.
                </p>
                <label class="cr-fonds" for="cr-opening">
                    <span>Fonds de départ</span>
                    <span class="cr-fonds-row">
                        <x-money-input model="openingAmount" :empty="0" id="cr-opening" />
                        <span>F</span>
                    </span>
                </label>
                @error('openingAmount') <div class="pf-err">{{ $message }}</div> @enderror
            </div>

            <div class="card">
                <div class="pf-label">Touchez les billets mis dans le tiroir</div>
                @include('livewire.partials.cash-pad', ['add' => 'addOpeningBill', 'chips' => array_merge(
                    array_map(fn ($a) => [$fcfa($a), "setOpening({$a})", ! $countingOpening && $openingAmount === $a], [5000, 10000, 20000, 50000]),
                    [['Effacer', 'setOpening(0)', false]],
                )])
            </div>

            @if ($lastClosed)
                <div class="card cr-last">
                    Dernière clôture : <strong>{{ $fcfa($lastClosed->counted_amount) }} FCFA</strong> comptés
                    le {{ $lastClosed->closed_at->format('d/m à H:i') }} par {{ $lastClosed->closedByUser->first_name ?? '—' }}.
                </div>
            @endif

            <div class="tp-bar cr-bar">
                <button wire:click="openRegister" class="tp-go" style="justify-content: center;">
                    <span class="tp-go-l"><x-icon name="check" size="22" stroke="2.8" /> Ouvrir la caisse</span>
                </button>
            </div>
        </div>
    @else
        {{-- ================= CAISSE OUVERTE ================= --}}

        {{-- 1. Le chiffre principal --}}
        <div class="cr-hero">
            <div class="cr-hero-l">Argent qui doit être dans le tiroir maintenant</div>
            <div class="cr-hero-big">{{ $fcfa($breakdown['theoretical']) }} <small>FCFA</small></div>
            <div class="cr-hero-meta">
                Ouverte par <strong>{{ $register->openedByUser->first_name }}</strong>
                le {{ $register->opened_at->format('d/m à H:i') }}
                · depuis {{ $register->opened_at->locale('fr')->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE) }}
            </div>
        </div>

        {{-- Les actions, en boutons égaux --}}
        <div class="cr-acts">
            @if (auth()->user()->currentRestaurant()?->paysBeforeService())
                <a href="{{ route('counter') }}" class="cr-act"><span class="cr-ic" style="background: #EEF6F2; color: var(--color-primary);"><x-icon name="service" size="20" /></span>Comptoir</a>
            @else
                <a href="{{ route('sales.today') }}" class="cr-act"><span class="cr-ic" style="background: #EEF6F2; color: var(--color-primary);"><x-icon name="chart" size="20" /></span>Ventes du jour</a>
            @endif
            <a href="{{ route('expenses.index') }}" class="cr-act"><span class="cr-ic" style="background: #FDECEC; color: #B42828;"><x-icon name="minus" size="20" /></span>Dépense</a>
            @if ($canAddCash && ! \App\Support\ReadOnlyGuard::isReadOnly())
                <button type="button" wire:click="openMove('in')" class="cr-act"><span class="cr-ic" style="background: #FDF1E9; color: #B5501D;"><x-icon name="cash" size="20" /></span>Argent du tiroir</button>
            @endif
            <button type="button" class="cr-act" @click="journal = true; $nextTick(() => document.getElementById('cr-journal')?.scrollIntoView({ behavior: 'smooth', block: 'start' }))">
                <span class="cr-ic" style="background: #EEF0FA; color: #3B4A9C;"><x-icon name="history" size="20" /></span>Journal
            </button>
        </div>

        @if ($showMove)
            <div class="cm-back" wire:click.self="$set('showMove', false)" wire:key="cash-move" @keydown.escape.window="$wire.set('showMove', false)">
                <div class="cm-sheet" role="dialog" aria-modal="true" aria-labelledby="cm-title">
                    <div class="cm-head">
                        <h3 id="cm-title">Argent du tiroir</h3>
                        <button type="button" wire:click="$set('showMove', false)" class="cm-x" aria-label="Fermer"><x-icon name="x" size="20" /></button>
                    </div>

                    @if ($canRemoveCash)
                        <div class="cm-seg" role="radiogroup" aria-label="Ajouter ou retirer">
                            <button type="button" role="radio" aria-checked="{{ $moveType === 'in' ? 'true' : 'false' }}" wire:click="$set('moveType', 'in')" class="{{ $moveType === 'in' ? 'on in' : '' }}"><x-icon name="plus" size="18" /> J'ajoute</button>
                            <button type="button" role="radio" aria-checked="{{ $moveType === 'out' ? 'true' : 'false' }}" wire:click="$set('moveType', 'out')" class="{{ $moveType === 'out' ? 'on out' : '' }}"><x-icon name="minus" size="18" /> Je retire</button>
                        </div>
                    @else
                        <p class="cm-help">Vous avez mis de l'argent dans le tiroir après l'ouverture ? Dites-le ici pour que la caisse reste juste.</p>
                    @endif

                    <label class="cm-label" for="cm-amount">Combien ?</label>
                    <div class="cm-amount">
                        <x-money-input model="moveAmount" live id="cm-amount" placeholder="0" />
                        <span>F</span>
                    </div>
                    @error('moveAmount') <div class="error cm-err">{{ $message }}</div> @enderror

                    <div class="cm-label">Pourquoi ?</div>
                    <div class="cm-reasons">
                        @foreach ($moveReasons[$moveType] as $key => $label)
                            <button type="button" wire:click="$set('moveReason', '{{ $key }}')" class="{{ $moveReason === $key ? 'on' : '' }}" aria-pressed="{{ $moveReason === $key ? 'true' : 'false' }}">{{ $label }}</button>
                        @endforeach
                    </div>
                    @error('moveReason') <div class="error cm-err">{{ $message }}</div> @enderror

                    @if ($moveReason === 'other')
                        <input type="text" wire:model="moveNote" maxlength="255" placeholder="En quelques mots…" class="cm-note">
                        @error('moveNote') <div class="error cm-err">{{ $message }}</div> @enderror
                    @endif

                    @if ($moveType === 'out')
                        <p class="cm-help">Ce n'est pas une dépense : l'argent reste au patron, le bénéfice ne change pas. Le patron le verra dans le rapport du soir.</p>
                    @endif

                    <button type="button" wire:click="saveMovement" wire:loading.attr="disabled" wire:target="saveMovement" class="btn {{ $moveType === 'out' ? 'btn-danger' : 'btn-primary' }} cm-go">
                        {{ $moveType === 'out' ? 'Retirer' : 'Ajouter' }} {{ $moveAmount ? $fcfa($moveAmount) . ' F' : "l'argent" }} {{ $moveType === 'out' ? 'du tiroir' : 'au tiroir' }}
                    </button>
                </div>
            </div>
        @endif
        <style>
            .cr-link { background: none; border: none; padding: 0; color: var(--color-accent); font: inherit; font-weight: 700; text-decoration: underline; cursor: pointer; }
            .cr-fix { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
            .cm-back { position: fixed; inset: 0; z-index: 90; background: rgba(12, 28, 22, .5); display: flex; align-items: center; justify-content: center; padding: 16px; }
            .cm-sheet { background: #fff; width: 100%; max-width: 440px; border-radius: 18px; padding: 20px 22px 22px; box-shadow: 0 24px 60px rgba(0, 0, 0, .25); max-height: calc(100vh - 32px); overflow-y: auto; }
            .cm-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; }
            .cm-head h3 { margin: 0; font-size: 18px; }
            .cm-x { background: none; border: none; cursor: pointer; color: var(--color-text-secondary); width: 40px; height: 40px; display: grid; place-items: center; border-radius: 10px; margin-right: -8px; }
            .cm-seg { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; background: #F1F4F2; padding: 4px; border-radius: 14px; margin-bottom: 16px; }
            .cm-seg button { display: flex; align-items: center; justify-content: center; gap: 6px; min-height: 46px; border: none; border-radius: 11px; background: none; font: inherit; font-size: 15px; font-weight: 700; color: var(--color-text-secondary); cursor: pointer; }
            .cm-seg button.on { background: #fff; box-shadow: 0 1px 4px rgba(0, 0, 0, .12); }
            .cm-seg button.on.in { color: var(--color-primary); }
            .cm-seg button.on.out { color: var(--color-danger); }
            .cm-label { display: block; font-size: 14px; font-weight: 700; margin: 4px 0 8px; }
            .cm-amount { display: flex; align-items: center; gap: 8px; margin-bottom: 14px; }
            .cm-amount input { flex: 1; font-size: 22px !important; font-weight: 800; padding: 12px 14px; }
            .cm-amount span { font-size: 18px; font-weight: 700; color: var(--color-text-secondary); }
            .cm-reasons { display: flex; flex-direction: column; gap: 8px; margin-bottom: 12px; }
            .cm-reasons button { text-align: left; min-height: 48px; padding: 10px 14px; border-radius: 12px; border: 1.5px solid var(--color-border); background: #fff; font: inherit; font-size: 15px; font-weight: 600; cursor: pointer; }
            .cm-reasons button.on { border-color: var(--color-primary); background: #E6F2EC; color: var(--color-primary); }
            .cm-note { width: 100%; margin-bottom: 12px; }
            .cm-help { font-size: 13px; line-height: 1.5; color: var(--color-text-secondary); margin: 0 0 14px; }
            .cm-err { margin: -8px 0 12px; color: var(--color-danger); font-size: 13px; font-weight: 600; }
            .cm-go { width: 100%; justify-content: center; min-height: 52px; font-size: 16px; margin-top: 4px; }
            body:has(.cm-back) { overflow: hidden; }
            @media (max-width: 640px) {
                .cm-back { align-items: flex-end; padding: 0; }
                .cm-sheet { max-width: none; border-radius: 22px 22px 0 0; padding: 16px 16px calc(18px + env(safe-area-inset-bottom)); max-height: 92vh; }
            }
        </style>

        {{-- 2. Les chiffres de la session --}}
        <div class="card cr-stats">
            <div class="cr-row">
                <span class="cr-ic" style="background: #EEF6F2; color: var(--color-primary);"><x-icon name="chart" size="19" /></span>
                <span class="cr-t">Ventes de la session<small>{{ $sales->count() }} bon{{ $sales->count() > 1 ? 's' : '' }} réglé{{ $sales->count() > 1 ? 's' : '' }}</small></span>
                <strong>{{ $fcfa($sales->total()) }} F</strong>
            </div>
            <div class="cr-row">
                <span class="cr-ic" style="background: #E6F3EC; color: #1F7A4D;"><x-icon name="cash" size="19" /></span>
                <span class="cr-t">Payé en espèces<small>dans le tiroir ou les sacoches</small></span>
                <strong>{{ $fcfa($sales->cash) }} F</strong>
            </div>
            <div class="cr-row">
                <span class="cr-ic" style="background: #E5F3FC; color: #1D7FC0;"><x-icon name="phone" size="19" /></span>
                <span class="cr-t">Payé en Mobile Money<small>sur les téléphones</small></span>
                <strong>{{ $fcfa($sales->mobileTotal()) }} F</strong>
            </div>
            <div class="cr-row">
                <span class="cr-ic" style="background: #FDF1E9; color: #B5501D;"><x-icon name="notebook" size="19" /></span>
                <span class="cr-t">Vendu à crédit<small>pas encore payé</small></span>
                <strong style="{{ $sales->credit > 0 ? 'color: var(--color-accent-dark, #B5501D);' : '' }}">{{ $fcfa($sales->credit) }} F</strong>
            </div>
            <div class="cr-row">
                <span class="cr-ic" style="background: #FDECEC; color: #B42828;"><x-icon name="minus" size="19" /></span>
                <span class="cr-t">Dépenses<small>payées avec la caisse</small></span>
                <strong style="{{ $breakdown['expenses_total'] > 0 ? 'color: var(--color-danger);' : '' }}">{{ $breakdown['expenses_total'] > 0 ? '− ' : '' }}{{ $fcfa($breakdown['expenses_total']) }} F</strong>
            </div>
        </div>

        <div class="cr-cols">
            <div style="display: flex; flex-direction: column; gap: 16px;">

                {{-- 3. Le calcul expliqué --}}
                <div class="card cr-fold" :class="{ open: explain || @js($fixingOpening) }">
                    <button type="button" class="cr-fold-h" @click="explain = !explain" :aria-expanded="explain">
                        <h3>Comment on arrive à ce montant</h3>
                        <x-icon name="chevron-right" size="20" class="cr-chev" />
                    </button>
                    <div x-show="explain || @js($fixingOpening)" x-cloak class="cr-fold-b">

                    <div style="{{ $line }}">
                        <span>Fonds de départ<span style="{{ $hint }}">Espèces mises dans le tiroir à l'ouverture
                            @if ($journal->isEmpty() && $canAddCash && ! $fixingOpening)
                                · <button type="button" wire:click="$set('fixingOpening', true)" class="cr-link">Corriger</button>
                            @endif
                        </span>
                            @if ($fixingOpening)
                                <span class="cr-fix">
                                    <x-money-input model="newOpening" placeholder="Bon montant" style="width: 130px;" />
                                    <button type="button" wire:click="fixOpening" class="btn btn-primary" style="padding: 7px 12px; font-size: 13px;">Enregistrer</button>
                                    <button type="button" wire:click="$set('fixingOpening', false)" class="btn btn-ghost" style="padding: 7px 12px; font-size: 13px;">Annuler</button>
                                </span>
                                @error('newOpening') <span class="error" style="display: block;">{{ $message }}</span> @enderror
                            @endif
                        </span>
                        <strong>{{ $fcfa($breakdown['opening_amount']) }}</strong>
                    </div>
                    <div style="{{ $line }}">
                        <span>+ Espèces des ventes
                            <span style="{{ $hint }}">{{ $breakdown['payments_count'] }} vente{{ $breakdown['payments_count'] > 1 ? 's' : '' }} payée{{ $breakdown['payments_count'] > 1 ? 's' : '' }} en espèces au comptoir : reçu {{ $fcfa($breakdown['received']) }}, monnaie rendue {{ $fcfa($breakdown['change_given']) }}</span>
                        </span>
                        <strong style="color: var(--color-primary-300);">+{{ $fcfa($breakdown['received'] - $breakdown['change_given']) }}</strong>
                    </div>
                    @if ($breakdown['remittances_count'] > 0 || $outstanding->isNotEmpty())
                        <div style="{{ $line }}">
                            <span>+ Versements des serveuses<span style="{{ $hint }}">{{ $breakdown['remittances_count'] }} {{ $breakdown['remittances_count'] > 1 ? 'versements' : 'versement' }} : l'argent des sacoches remis à la caisse</span></span>
                            <strong style="color: var(--color-primary-300);">+{{ $fcfa($breakdown['remittances_total']) }}</strong>
                        </div>
                    @endif
                    @if ($breakdown['repayments_count'] > 0 || $sales->credit > 0)
                        <div style="{{ $line }}">
                            <span>+ Remboursements de crédits<span style="{{ $hint }}">{{ $breakdown['repayments_count'] }} {{ $breakdown['repayments_count'] > 1 ? 'clients venus payer leur crédit' : 'client venu payer son crédit' }} en espèces</span></span>
                            <strong style="color: var(--color-primary-300);">+{{ $fcfa($breakdown['repayments_total']) }}</strong>
                        </div>
                    @endif
                    @if ($breakdown['added_count'] > 0)
                        <div style="{{ $line }}">
                            <span>+ Argent ajouté au tiroir<span style="{{ $hint }}">{{ $breakdown['added_count'] }} fois : monnaie oubliée à l'ouverture ou apportée (détail dans le journal)</span></span>
                            <strong style="color: var(--color-primary-300);">+{{ $fcfa($breakdown['added_total']) }}</strong>
                        </div>
                    @endif
                    @if ($breakdown['removed_count'] > 0)
                        <div style="{{ $line }}">
                            <span>− Argent retiré du tiroir<span style="{{ $hint }}">{{ $breakdown['removed_count'] }} fois : argent récupéré par le patron ou mis en sécurité (ce n'est pas une dépense)</span></span>
                            <strong style="color: var(--color-danger);">−{{ $fcfa($breakdown['removed_total']) }}</strong>
                        </div>
                    @endif
                    <div style="{{ $line }}">
                        <span>− Dépenses<span style="{{ $hint }}">{{ $breakdown['expenses_count'] }} {{ $breakdown['expenses_count'] > 1 ? 'dépenses payées' : 'dépense payée' }} avec l'argent de la caisse</span></span>
                        <strong style="color: var(--color-danger);">−{{ $fcfa($breakdown['expenses_total']) }}</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 14px 0 0 0; font-size: 16px;">
                        <strong>= Doit être dans le tiroir</strong>
                        <strong style="color: var(--color-primary); font-size: 20px;">{{ $fcfa($breakdown['theoretical']) }} FCFA</strong>
                    </div>
                    </div>
                </div>

                {{-- 4. Ce qui n'est pas dans le tiroir --}}
                @if ($breakdown['mobile_total'] > 0 || $sales->credit > 0 || $outstanding->isNotEmpty())
                    <div class="card">
                        <h3 style="margin-top: 0;">Ce qui n'est PAS dans le tiroir</h3>
                        <p style="font-size: 13px; color: var(--color-text-secondary); margin-top: 0;">Ces montants ne doivent pas être cherchés dans la caisse.</p>

                        @if ($breakdown['mobile_total'] > 0)
                            <div style="{{ $line }}">
                                <span>Mobile Money<span style="{{ $hint }}">Arrivé sur les téléphones du maquis : à vérifier avant la clôture</span>
                                    @foreach ($breakdown['mobile_money'] as $method => $amount)
                                        <span style="{{ $hint }}">• {{ \App\Models\Payment::METHODS[$method] ?? $method }} : {{ $fcfa($amount) }}</span>
                                    @endforeach
                                </span>
                                <strong>{{ $fcfa($breakdown['mobile_total']) }}</strong>
                            </div>
                        @endif
                        @if ($sales->credit > 0)
                            <div style="{{ $line }}">
                                <span>Vendu à crédit<span style="{{ $hint }}">Les clients paieront plus tard : voir <a href="{{ route('credits') }}" style="color: var(--color-accent);">Crédits</a></span></span>
                                <strong style="color: var(--color-accent);">{{ $fcfa($sales->credit) }}</strong>
                            </div>
                        @endif
                        @foreach ($outstanding as $server)
                            <div style="{{ $line }}">
                                <span>Sacoche de {{ $server->first_name }}<span style="{{ $hint }}">Encore sur elle : à verser à la caisse</span></span>
                                <strong style="color: var(--color-accent);">{{ $fcfa($server->balance) }}</strong>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- 5. Journal --}}
                <div class="card cr-fold" id="cr-journal" :class="{ open: journal }" style="scroll-margin-top: 84px;">
                    <button type="button" class="cr-fold-h" @click="journal = !journal" :aria-expanded="journal">
                        <h3>Journal de la caisse <span style="font-weight: 500; font-size: 13px; color: var(--color-text-secondary);">· {{ $journal->count() }} mouvement{{ $journal->count() > 1 ? 's' : '' }}</span></h3>
                        <x-icon name="chevron-right" size="20" class="cr-chev" />
                    </button>

                    <div x-show="journal" x-cloak class="cr-fold-b">
                        @forelse ($journal->take(100) as $row)
                            <div style="display: flex; justify-content: space-between; gap: 12px; padding: 9px 0; border-bottom: 1px solid var(--color-border); font-size: 14px; {{ $row->drawer ? '' : 'opacity: 0.75;' }}">
                                <span style="display: flex; gap: 10px;">
                                    <span style="color: var(--color-text-secondary); font-variant-numeric: tabular-nums; min-width: 40px;">{{ $row->at->format('H:i') }}</span>
                                    <span>
                                        {{ $row->label }}
                                        @if (! $row->drawer)
                                            <span style="font-size: 11px; font-weight: 600; padding: 1px 6px; border-radius: 4px; background: var(--color-bg); color: var(--color-text-secondary);">hors tiroir</span>
                                        @endif
                                        <span style="{{ $hint }}">{{ collect([$row->detail, $row->by ? 'par ' . $row->by : null])->filter()->join(' · ') }}</span>
                                    </span>
                                </span>
                                <strong style="white-space: nowrap; color: {{ ! $row->drawer ? 'var(--color-text-secondary)' : ($row->amount < 0 ? 'var(--color-danger)' : 'var(--color-primary-300)') }};">
                                    {{ $row->drawer && $row->amount >= 0 ? '+' : '' }}{{ $row->amount < 0 ? '−' . $fcfa(abs($row->amount)) : $fcfa($row->amount) }}
                                </strong>
                            </div>
                        @empty
                            <p style="font-size: 13px; color: var(--color-text-secondary);">Aucun mouvement depuis l'ouverture.</p>
                        @endforelse
                        @if ($journal->count() > 100)
                            <p style="font-size: 12px; color: var(--color-text-secondary);">Les 100 derniers mouvements sont affichés.</p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- 6. Clôture --}}
            <div class="card">
                @if (! $showCloseForm)
                    <h3 style="margin-top: 0;">Clôture</h3>
                    <p style="font-size: 13px; color: var(--color-text-secondary);">
                        En fin de service, comptez les billets et les pièces du tiroir.
                        L'application compare avec ce qui devrait y être et calcule l'écart.
                    </p>
                    @if ($outstanding->isNotEmpty())
                        <p style="font-size: 13px; color: var(--color-accent); font-weight: 600;">
                            Avant de clôturer, récupérez les sacoches : <a href="{{ route('sacoches') }}" style="color: var(--color-accent);">Recevoir les versements →</a>
                        </p>
                    @endif
                    <button type="button" @click="$wire.set('showCloseForm', true).then(() => $nextTick(() => document.getElementById('compter-tiroir')?.scrollIntoView({ behavior: 'smooth', block: 'start' })))" class="cr-close">
                        <x-icon name="lock" size="20" /> Clôturer la caisse
                    </button>

                    @if ($history->isNotEmpty())
                        <h3 style="margin-top: 24px;">Dernières clôtures</h3>
                        @foreach ($history as $past)
                            <a href="{{ route('cash-register.closed', $past->id) }}" style="display: flex; justify-content: space-between; padding: 8px 0; border-top: 1px solid var(--color-border); font-size: 13px; text-decoration: none; color: inherit;">
                                <span>{{ $past->closed_at->format('d/m H:i') }} · {{ $past->closedByUser->first_name ?? '—' }}</span>
                                <strong style="color: {{ $past->discrepancy == 0 ? 'var(--color-primary-300)' : 'var(--color-danger)' }};">
                                    écart {{ $past->discrepancy > 0 ? '+' : '' }}{{ $fcfa($past->discrepancy) }}
                                </strong>
                            </a>
                        @endforeach
                    @endif
                @else
                    <h3 id="compter-tiroir" style="margin-top: 0; scroll-margin-top: 84px;">Compter le tiroir</h3>

                    @if (! $directEntry)
                        <p style="font-size: 13px; color: var(--color-text-secondary); margin-top: 0;">Indiquez combien vous avez de chaque billet et pièce.</p>
                        <div style="display: grid; grid-template-columns: 1fr 70px 80px; gap: 6px 8px; align-items: center; font-size: 13px;">
                            @foreach ($denominations as $key => [$value, $label])
                                <span>{{ $label }}</span>
                                <x-money-input model="counts.{{ $key }}" live placeholder="0" style="padding: 6px 8px; width: 100%;" />
                                <span style="text-align: right; color: var(--color-text-secondary);">{{ $fcfa(max(0, (int) ($counts[$key] ?? 0)) * $value) }}</span>
                            @endforeach
                        </div>
                        @error('counts.*') <div style="color: var(--color-danger); font-size: 13px; margin-top: 8px;">{{ $message }}</div> @enderror
                        <button type="button" wire:click="$set('directEntry', true)" style="background: none; border: none; color: var(--color-text-secondary); font-size: 12px; text-decoration: underline; cursor: pointer; padding: 8px 0;">
                            Saisir seulement le total
                        </button>
                    @else
                        <label style="font-size: 13px; font-weight: 600;">Montant total compté (FCFA)</label>
                        <x-money-input model="countedAmount" live style="width: 100%; margin: 6px 0 8px 0; font-size: 18px;" />
                        <button type="button" wire:click="$set('directEntry', false)" style="background: none; border: none; color: var(--color-text-secondary); font-size: 12px; text-decoration: underline; cursor: pointer; padding: 0 0 8px 0;">
                            Compter billet par billet
                        </button>
                    @endif
                    @error('countedAmount') <div style="color: var(--color-danger); font-size: 13px; margin-bottom: 8px;">{{ $message }}</div> @enderror

                    <div style="background: var(--color-bg); border-radius: 10px; padding: 12px; margin: 10px 0 14px 0; font-size: 14px;">
                        <div style="display: flex; justify-content: space-between;"><span>Doit être dans le tiroir</span><strong>{{ $fcfa($breakdown['theoretical']) }}</strong></div>
                        <div style="display: flex; justify-content: space-between;"><span>Compté</span><strong>{{ $countedAmount !== null ? $fcfa($countedAmount) : '—' }}</strong></div>
                        @if ($countedAmount !== null)
                            @php $diff = $countedAmount - $breakdown['theoretical']; @endphp
                            <div style="display: flex; justify-content: space-between; margin-top: 6px; padding-top: 6px; border-top: 1px solid var(--color-border); font-size: 16px;">
                                <span>Écart</span>
                                <strong style="color: {{ $diff == 0 ? 'var(--color-primary-300)' : 'var(--color-danger)' }};">
                                    {{ $diff > 0 ? '+' : '' }}{{ $fcfa($diff) }} FCFA
                                </strong>
                            </div>
                            <div style="font-size: 12px; color: var(--color-text-secondary); margin-top: 4px;">
                                @if ($diff == 0) La caisse est juste.
                                @elseif ($diff < 0) Il manque {{ $fcfa(abs($diff)) }} FCFA dans le tiroir.
                                @else Il y a {{ $fcfa($diff) }} FCFA de trop dans le tiroir.
                                @endif
                            </div>
                        @endif
                    </div>

                    @if ($countedAmount !== null && abs($countedAmount - $breakdown['theoretical']) >= $threshold)
                        <label style="font-size: 13px; font-weight: 600;">Raison de l'écart (obligatoire au-delà de {{ $fcfa($threshold) }} FCFA)</label>
                        <textarea wire:model="closingNote" rows="3" style="width: 100%; margin: 6px 0 12px 0; font-family: inherit; font-size: 14px; padding: 10px 12px; border-radius: 8px; border: 1px solid var(--color-border);" placeholder="Ex : erreur de rendu monnaie sur CMD-00012"></textarea>
                    @endif
                    @error('closingNote') <div style="color: var(--color-danger); font-size: 13px; margin-bottom: 12px;">{{ $message }}</div> @enderror

                    <button wire:click="confirmClose" class="btn btn-danger" style="width: 100%; justify-content: center;">
                        Confirmer la clôture
                    </button>
                    <button wire:click="$set('showCloseForm', false)" class="btn btn-ghost" style="width: 100%; margin-top: 8px; justify-content: center;">
                        Annuler
                    </button>
                @endif
            </div>
        </div>
    @endif

    <style>
        /* Libellés, barre du bas et bouton principal (comme l'écran Paiement) */
        .cr .pf-label { display: block; font-size: 13px; font-weight: 800; color: var(--color-text-secondary); text-transform: uppercase; letter-spacing: .04em; margin: 0 0 10px; }
        .cr .pf-err { color: var(--color-danger); font-size: 13px; margin-top: 8px; }
        .cr .tp-bar { position: sticky; bottom: 0; z-index: 30; margin: 4px -4px 0; padding: 10px 4px calc(12px + env(safe-area-inset-bottom));
            background: linear-gradient(180deg, rgba(243, 246, 245, 0), var(--color-bg) 30%); }
        .cr .tp-go { width: 100%; display: flex; align-items: center; gap: 12px; min-height: 58px; padding: 14px 20px; border: 0; border-radius: 16px;
            background: var(--color-accent); color: #fff; font: inherit; font-weight: 800; font-size: 17px; cursor: pointer; box-shadow: 0 10px 24px rgba(210, 98, 42, .35); }
        .cr .tp-go:hover { background: var(--color-accent-dark); }
        .cr .tp-go-l { display: inline-flex; align-items: center; gap: 10px; }

        /* Ouverture */
        .cr-open { max-width: 520px; display: flex; flex-direction: column; gap: 12px; }
        .cr-open .card { margin: 0; }
        .cr-closed { display: flex; flex-direction: column; align-items: center; text-align: center; gap: 8px; }
        .cr-lock { width: 64px; height: 64px; border-radius: 20px; background: #FDF1E9; color: #B5501D; display: grid; place-items: center; }
        .cr-closed h2 { margin: 4px 0 0; font-size: 22px; }
        .cr-closed p { margin: 0; color: var(--color-text-secondary); font-size: 15px; line-height: 1.45; }
        .cr-fonds { width: 100%; display: block; background: var(--color-bg); border-radius: 18px; padding: 14px 16px; margin-top: 6px; }
        .cr-fonds > span:first-child { display: block; font-size: 13px; font-weight: 700; color: var(--color-text-secondary); margin-bottom: 4px; }
        .cr-fonds-row { display: flex; align-items: center; justify-content: center; gap: 8px; }
        .cr-fonds-row input { width: 100%; max-width: 260px; text-align: center; font-size: 36px !important; font-weight: 900; padding: 6px 10px !important; background: #fff; }
        .cr-fonds-row > span { font-size: 22px; font-weight: 800; color: var(--color-text-secondary); }
        .cr-last { font-size: 14px; color: var(--color-text-secondary); line-height: 1.5; }
        .cr-last strong { color: var(--color-text); }

        /* Caisse ouverte */
        .cr-hero { background: var(--color-primary); color: #fff; border-radius: 22px; padding: 18px 20px; margin-bottom: 12px; }
        .cr-hero-l { font-size: 14px; font-weight: 600; opacity: .88; }
        .cr-hero-big { font-size: 40px; font-weight: 900; letter-spacing: -.01em; line-height: 1.1; margin: 6px 0 8px; }
        .cr-hero-big small { font-size: 17px; opacity: .8; }
        .cr-hero-meta { font-size: 13px; opacity: .85; }
        .cr-acts { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-bottom: 12px; }
        .cr-act { display: flex; flex-direction: column; align-items: flex-start; gap: 10px; padding: 14px; border-radius: 18px; border: 0; text-align: left;
            background: var(--color-surface, #fff); color: var(--color-text); text-decoration: none; font: inherit; font-weight: 800; font-size: 15px; cursor: pointer;
            box-shadow: 0 1px 2px rgba(6, 46, 36, .05), 0 4px 14px rgba(6, 46, 36, .06); }
        .cr-ic { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; flex: none; }
        .cr-stats { padding: 6px 18px; margin-bottom: 16px; }
        .cr-row { display: flex; align-items: center; gap: 12px; padding: 11px 0; border-bottom: 1px solid var(--color-border); }
        .cr-row:last-child { border-bottom: 0; }
        .cr-row .cr-ic { width: 38px; height: 38px; border-radius: 11px; }
        .cr-t { flex: 1; min-width: 0; font-weight: 700; font-size: 15px; }
        .cr-t small { display: block; font-weight: 500; font-size: 12.5px; color: var(--color-text-secondary); }
        .cr-row strong { font-size: 17px; font-weight: 900; white-space: nowrap; }
        .cr-cols { display: grid; grid-template-columns: 2fr 1fr; gap: 16px; align-items: start; }
        .cr-fold-h { width: 100%; display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 0; border: 0; background: none;
            font: inherit; color: inherit; text-align: left; cursor: pointer; min-height: 32px; }
        .cr-fold-h h3 { margin: 0; }
        .cr-chev { flex: none; color: var(--color-text-secondary); transition: transform .2s ease; transform: rotate(90deg); }
        .cr-fold.open .cr-chev { transform: rotate(-90deg); }
        .cr-fold-b { margin-top: 12px; }
        .cr-close { width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px; min-height: 54px; border-radius: 16px;
            border: 2px solid var(--color-danger); background: #fff; color: #B42828; font: inherit; font-weight: 800; font-size: 16px; cursor: pointer; }
        .cr-close:hover { background: #FDECEC; }
        @media (max-width: 860px) {
            .cr-acts { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .cr-cols { grid-template-columns: minmax(0, 1fr); }
            .cr-hero-big { font-size: 38px; }
        }
    </style>
</div>
