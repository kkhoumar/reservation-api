<div>
    <div class="page-head" style="display: flex; justify-content: space-between; align-items: flex-end; gap: 12px; margin-bottom: 24px;">
        <div>
            <div style="font-size: 12px; font-weight: 600; color: var(--color-accent); text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 4px;">
                Super Admin
            </div>
            <h1>Établissements</h1>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="{{ route('admin.subscribers') }}" class="btn btn-secondary" style="text-decoration: none;">Abonnés et paiements</a>
            <a href="{{ route('admin.plans') }}" class="btn btn-ghost" style="text-decoration: none;">Formules et prix</a>
            <a href="{{ route('admin.settings') }}" class="btn btn-ghost" style="text-decoration: none;">Réglages</a>
            <a href="{{ route('admin.restaurants.create') }}" class="btn btn-primary" style="text-decoration: none;">+ Nouveau maquis</a>
        </div>
    </div>

    <x-flash />

    @if ($signups->isNotEmpty())
        <style>
            .su-head { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; flex-wrap: wrap; margin: 0 0 10px; }
            .su-head p { margin: 0; font-size: 13px; color: var(--color-text-secondary); }
            .su-list { display: grid; gap: 12px; margin-bottom: 28px; }
            .su-card { background: #fff; border: 1px solid var(--color-border); border-left: 6px solid var(--color-primary); border-radius: 14px; padding: 16px; display: grid; grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr); gap: 14px 20px; }
            .su-card.is-call_back { border-left-color: var(--color-accent); }
            .su-card.is-not_interested { border-left-color: var(--color-text-secondary); background: #FAFAF8; }
            .su-card.is-deleting { border-left-color: var(--color-danger); }
            .su-name { font-weight: 800; font-size: 16px; overflow-wrap: anywhere; }
            .su-meta { font-size: 13px; color: var(--color-text-secondary); margin-top: 2px; overflow-wrap: anywhere; }
            .su-contact { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
            .su-contact a { display: inline-flex; align-items: center; gap: 6px; padding: 8px 12px; border-radius: 10px; font-size: 13px; font-weight: 700; text-decoration: none; border: 1px solid var(--color-border); color: var(--color-text); background: #fff; min-height: 40px; }
            .su-contact a.wa { background: #25D366; border-color: #25D366; color: #fff; }
            .su-progress { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
            .su-progress span { font-size: 12px; font-weight: 600; padding: 4px 9px; border-radius: 999px; background: #F1F3F0; color: var(--color-text-secondary); }
            .su-progress span.ok { background: #E6F4EC; color: #146C43; }
            .su-warn { margin-top: 10px; font-size: 12px; font-weight: 700; color: var(--color-danger); background: #FDECEC; padding: 6px 10px; border-radius: 10px; }
            .su-status { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px; }
            .su-status button { border: 1px solid var(--color-border); background: #fff; border-radius: 10px; padding: 9px 6px; font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; color: var(--color-text); min-height: 42px; }
            .su-status button.on-interested { background: var(--color-primary); border-color: var(--color-primary); color: #fff; }
            .su-status button.on-call_back { background: var(--color-accent); border-color: var(--color-accent); color: #fff; }
            .su-status button.on-not_interested { background: #5B6461; border-color: #5B6461; color: #fff; }
            .su-note { display: flex; gap: 6px; margin-top: 8px; }
            .su-note input { flex: 1; min-width: 0; padding: 9px 12px; border: 1px solid var(--color-border); border-radius: 10px; font: inherit; font-size: 14px; }
            .su-note button, .su-actions a, .su-actions button { padding: 9px 12px; font-size: 13px; }
            .su-actions { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
            .su-err { color: var(--color-danger); font-size: 12px; margin-top: 4px; }
            @media (max-width: 760px) {
                .su-card { grid-template-columns: minmax(0, 1fr); }
            }
        </style>

        <div class="su-head">
            <h3 style="margin: 0;">Nouveaux inscrits ({{ $signups->count() }})</h3>
            <p>Ils ont créé leur compte seuls. Appelez-les pour les aider, puis notez ce qu'ils ont dit.</p>
        </div>

        <div class="su-list">
            @foreach ($signups as $signup)
                @php
                    $owner = $signup->users->first();
                    $ownerPhone = $owner ? \App\Models\User::normalizePhone($owner->phone) : null;
                    $deleteAt = $signup->autoDeleteAt();
                    $deletingSoon = $deleteAt && $deleteAt->lte(now()->addDays(\App\Models\Restaurant::DELETE_WARNING_DAYS));
                    $waText = 'Bonjour ' . ($owner?->first_name ?? '') . ", ici l'équipe Maquis Express. Merci d'avoir créé votre compte pour « {$signup->name} » ! Avez-vous besoin d'aide pour bien démarrer ?";
                @endphp
                <div class="su-card is-{{ $deletingSoon ? 'deleting' : ($signup->prospect_status ?? 'new') }}" wire:key="signup-{{ $signup->id }}">
                    <div>
                        <div class="su-name">{{ $signup->name }}</div>
                        <div class="su-meta">
                            {{ $owner ? trim($owner->first_name . ' ' . $owner->last_name) : 'Pas de patron actif' }}{{ $signup->commune ? ' · ' . $signup->commune : '' }}
                            · inscrit {{ $signup->created_at->diffForHumans() }}
                        </div>
                        @if ($ownerPhone)
                            <div class="su-contact">
                                <a href="tel:{{ $ownerPhone }}"><x-icon name="phone" size="15" /> {{ trim(chunk_split($ownerPhone, 2, ' ')) }}</a>
                                <a class="wa" href="https://wa.me/225{{ $ownerPhone }}?text={{ rawurlencode($waText) }}" target="_blank" rel="noopener">@include('partials.whatsapp-logo', ['size' => 15]) WhatsApp</a>
                            </div>
                        @endif
                        <div class="su-progress">
                            <span class="{{ $signup->products_count > 0 ? 'ok' : '' }}">{{ $signup->products_count }} produit{{ $signup->products_count > 1 ? 's' : '' }}</span>
                            <span class="{{ $signup->orders_count > 0 ? 'ok' : '' }}">{{ $signup->orders_count }} vente{{ $signup->orders_count > 1 ? 's' : '' }}</span>
                            <span class="{{ $signup->team_count > 1 ? 'ok' : '' }}">{{ $signup->team_count }} personne{{ $signup->team_count > 1 ? 's' : '' }}</span>
                            <span class="{{ $signup->setup_done_at ? 'ok' : '' }}">{{ $signup->setup_done_at ? 'Guide terminé' : 'Guide en cours' }}</span>
                            <span>{{ $signup->subscriptionBadge()[0] }}{{ $signup->trial_ends_at && $signup->subscription_status === 'trial' ? ' jusqu\'au ' . $signup->trial_ends_at->format('d/m') : '' }}</span>
                        </div>
                        @if ($deletingSoon)
                            <div class="su-warn">Sera effacé automatiquement le {{ $deleteAt->format('d/m/Y') }} (essai fini, jamais payé). Cliquez « Intéressé » pour le garder.</div>
                        @endif
                    </div>

                    <div>
                        <div class="su-status" role="group" aria-label="Résultat de l'appel">
                            @foreach (\App\Models\Restaurant::PROSPECT_STATUSES as $value => $label)
                                <button type="button" wire:click="setProspect({{ $signup->id }}, '{{ $value }}')"
                                        class="{{ $signup->prospect_status === $value ? 'on-' . $value : '' }}"
                                        aria-pressed="{{ $signup->prospect_status === $value ? 'true' : 'false' }}">{{ $label }}</button>
                            @endforeach
                        </div>
                        <form class="su-note" wire:submit="saveProspectNote({{ $signup->id }})">
                            <input type="text" wire:model="prospectNotes.{{ $signup->id }}" maxlength="300" placeholder="Note d'appel : rappeler samedi, 8 tables…" aria-label="Note d'appel pour {{ $signup->name }}">
                            <button type="submit" class="btn btn-ghost">Noter</button>
                        </form>
                        @error('prospectNotes.' . $signup->id) <div class="su-err">{{ $message }}</div> @enderror
                        <div class="su-actions">
                            <a href="{{ route('admin.restaurants.subscription', $signup->id) }}" class="btn btn-secondary" style="text-decoration: none;">Gérer</a>
                            @if ($signup->prospect_status === 'not_interested' && $signup->subscription_payments_count === 0)
                                <button type="button" class="btn btn-danger"
                                        wire:click="deleteSignup({{ $signup->id }})"
                                        wire:confirm="Supprimer {{ $signup->name }} pour de bon ? Son compte, son menu et ses {{ $signup->orders_count }} vente(s) seront effacés. On ne pourra pas revenir en arrière."
                                        data-confirm-ok="Supprimer définitivement">Supprimer</button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($demoRequests->isNotEmpty())
        <h3 style="margin: 0 0 10px 0;">Demandes de démo ({{ $demoRequests->count() }})</h3>
        <div class="card" style="padding: 0; overflow: hidden; margin-bottom: 28px; border-left: 6px solid var(--color-accent);">
            <table style="width: 100%; border-collapse: collapse;">
                <tbody>
                    @foreach ($demoRequests as $demo)
                        <tr style="border-bottom: 1px solid var(--color-border);">
                            <td style="padding: 12px 20px;">
                                <div style="font-weight: 600;">{{ $demo->restaurant_name }}</div>
                                <div style="font-size: 12px; color: var(--color-text-secondary);">
                                    {{ $demo->contact_name }}{{ $demo->commune ? ' · ' . $demo->commune : '' }} · {{ $demo->created_at->diffForHumans() }}
                                </div>
                                @if ($demo->message)
                                    <div style="font-size: 12px; margin-top: 4px;">« {{ $demo->message }} »</div>
                                @endif
                                @if ($match = $demoMatches[$demo->id] ?? null)
                                    <div class="demo-tag demo-tag-{{ $match['kind'] }}">
                                        {{ $match['label'] }}
                                        <span>
                                            @switch($match['kind'])
                                                @case('client') Il a sûrement oublié son mot de passe : donnez-lui-en un nouveau. @break
                                                @case('former') Réactivez son maquis ou prolongez son essai plutôt que d'en créer un autre. @break
                                                @case('staff') Pour son propre maquis, il faudra un autre numéro pour son compte patron. @break
                                                @default Ce numéro est déjà pris.
                                            @endswitch
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td style="padding: 12px 20px; white-space: nowrap;">
                                <a href="tel:{{ $demo->phone }}" style="font-weight: 600;">{{ $demo->phone }}</a>
                                <a href="https://wa.me/225{{ $demo->phone }}" target="_blank" rel="noopener" style="font-size: 12px; margin-left: 6px;">WhatsApp</a>
                            </td>
                            <td style="padding: 12px 20px;">
                                <span style="font-size: 12px; font-weight: 600; color: {{ $demo->status === 'new' ? 'var(--color-accent)' : 'var(--color-text-secondary)' }};">
                                    {{ \App\Models\DemoRequest::STATUSES[$demo->status] }}
                                </span>
                            </td>
                            <td style="padding: 12px 20px; text-align: right; white-space: nowrap;">
                                @if (in_array($match['kind'] ?? null, ['client', 'former'], true))
                                    <a href="{{ route('admin.restaurants.subscription', $match['restaurant']->id) }}{{ $match['kind'] === 'client' ? '#comptes' : '' }}" class="btn btn-primary" style="padding: 7px 14px; font-size: 13px; text-decoration: none;">{{ $match['kind'] === 'client' ? 'Nouveau mot de passe' : 'Gérer son maquis' }}</a>
                                @else
                                    <a href="{{ route('admin.restaurants.create', ['demande' => $demo->id]) }}" class="btn btn-primary" style="padding: 7px 14px; font-size: 13px; text-decoration: none;">Créer le maquis</a>
                                @endif
                                @if ($demo->status === 'new')
                                    <button wire:click="setDemoStatus({{ $demo->id }}, 'contacted')" class="btn btn-ghost" style="padding: 7px 14px; font-size: 13px; margin-left: 6px;">Contacté</button>
                                @endif
                                <button wire:click="setDemoStatus({{ $demo->id }}, 'rejected')" wire:confirm="Classer cette demande sans suite ? Elle sortira de la liste des nouvelles demandes." data-confirm-ok="Classer sans suite" class="btn btn-ghost" style="padding: 7px 14px; font-size: 13px; margin-left: 6px;">Sans suite</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($manualReminders->isNotEmpty())
        <div class="card" style="border-left: 6px solid var(--color-accent); margin-bottom: 16px;">
            <h3 style="margin: 0 0 6px 0;">Rappels du jour à envoyer à la main ({{ $manualReminders->count() }})</h3>
            <p style="font-size: 13px; color: var(--color-text-secondary); margin: 0 0 8px 0;">Ils ne sont pas partis automatiquement (API WhatsApp non configurée, ou refus). Un clic ouvre WhatsApp avec le message prêt.</p>
            @foreach ($manualReminders as $reminder)
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 6px 0; border-top: 1px solid var(--color-border); font-size: 14px;">
                    <span><strong>{{ $reminder->restaurant?->name }}</strong> · {{ $reminder->kind }} · échéance {{ $reminder->due_date->format('d/m/Y') }}
                        @if ($reminder->error) <span style="font-size: 12px; color: var(--color-text-secondary);">({{ $reminder->error }})</span> @endif
                    </span>
                    @if ($url = $reminder->restaurant?->reminderWhatsappUrl())
                        <a href="{{ $url }}" target="_blank" rel="noopener" class="btn btn-ghost" style="padding: 5px 12px; font-size: 13px; text-decoration: none;">Envoyer sur WhatsApp</a>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    {{-- Chiffres de la plateforme --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 20px;">
        <div class="card" style="padding: 14px 16px;">
            <div style="font-size: 12px; color: var(--color-text-secondary);">Revenu mensuel</div>
            <div style="font-size: 22px; font-weight: 800; color: var(--color-primary);">{{ number_format($monthlyRevenue, 0, ',', ' ') }} FCFA</div>
            <div style="font-size: 12px; color: var(--color-text-secondary);">{{ $payingCount }} maquis payant{{ $payingCount > 1 ? 's' : '' }} à jour</div>
        </div>
        <div class="card" style="padding: 14px 16px;">
            <div style="font-size: 12px; color: var(--color-text-secondary);">Encaissé ce mois</div>
            <div style="font-size: 22px; font-weight: 800;">{{ number_format($collectedThisMonth, 0, ',', ' ') }} FCFA</div>
        </div>
        <div class="card" style="padding: 14px 16px;">
            <div style="font-size: 12px; color: var(--color-text-secondary);">En essai</div>
            <div style="font-size: 22px; font-weight: 800;">{{ $trialCount }}</div>
        </div>
        <div class="card" style="padding: 14px 16px; border-left: 4px solid {{ $toChaseCount > 0 ? 'var(--color-accent)' : 'var(--color-border)' }};">
            <div style="font-size: 12px; color: var(--color-text-secondary);">À relancer</div>
            <div style="font-size: 22px; font-weight: 800; color: {{ $toChaseCount > 0 ? 'var(--color-accent)' : 'inherit' }};">{{ $toChaseCount }}</div>
            <div style="font-size: 12px; color: var(--color-text-secondary);">expire bientôt, en retard ou impayé</div>
        </div>
    </div>

    <div class="adm-search">
        <x-icon name="search" size="18" />
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Maquis, patron ou téléphone…" aria-label="Rechercher un maquis">
        @if ($search !== '')
            <span class="adm-count">{{ $restaurants->count() }} / {{ $totalCount }}</span>
        @endif
    </div>
    <style>
        .adm-search { position: relative; display: flex; align-items: center; margin-bottom: 12px; }
        .adm-search svg { position: absolute; left: 14px; color: var(--color-text-secondary); pointer-events: none; }
        .adm-search input { width: 100%; padding: 12px 70px 12px 42px; border-radius: 12px; border: 1px solid var(--color-border); background: #fff; }
        .adm-count { position: absolute; right: 14px; font-size: 12px; color: var(--color-text-secondary); }
        .adm-owner { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 8px; margin-top: 6px; font-size: 13px; }
        .adm-owner a { font-size: 12px; font-weight: 600; text-decoration: none; }
        .adm-owner .none { color: var(--color-danger); font-size: 12px; }
        .demo-tag { display: inline-block; margin-top: 8px; padding: 6px 10px; border-radius: 10px; font-size: 12px; font-weight: 700; line-height: 1.4; }
        .demo-tag span { display: block; font-weight: 500; }
        .demo-tag-client { background: #E6F4EC; color: #146C43; }
        .demo-tag-former { background: #FFF1DD; color: #8A4B00; }
        .demo-tag-staff, .demo-tag-admin { background: #E7F0FB; color: #1F4E8C; }
    </style>

    <div class="card" style="padding: 0; overflow: hidden;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="border-bottom: 1px solid var(--color-border); text-align: left;">
                    <th style="padding: 14px 20px; font-size: 12px; color: var(--color-text-secondary); font-weight: 600;">Établissement</th>
                    <th style="padding: 14px 20px; font-size: 12px; color: var(--color-text-secondary); font-weight: 600;">Formule</th>
                    <th style="padding: 14px 20px; font-size: 12px; color: var(--color-text-secondary); font-weight: 600;">Utilisateurs</th>
                    <th style="padding: 14px 20px; font-size: 12px; color: var(--color-text-secondary); font-weight: 600;">Situation</th>
                    <th style="padding: 14px 20px;"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($restaurants as $restaurant)
                    @php
                        [$badge, $color] = $restaurant->subscriptionBadge();
                        $end = $restaurant->accessEndsAt();
                    @endphp
                    <tr style="border-bottom: 1px solid var(--color-border);">
                        <td style="padding: 14px 20px;">
                            <strong>{{ $restaurant->name }}</strong>
                            @if ($restaurant->isSelfSignup())
                                <span style="font-size: 11px; font-weight: 700; color: #1F4E8C; background: #E7F0FB; padding: 2px 8px; border-radius: 999px; margin-left: 4px; white-space: nowrap;">Inscrit seul{{ $restaurant->prospect_status ? ' · ' . \App\Models\Restaurant::PROSPECT_STATUSES[$restaurant->prospect_status] : '' }}</span>
                            @endif
                            <span style="display: block; font-size: 12px; color: var(--color-text-secondary);">{{ collect([$restaurant->commune, $restaurant->city])->filter()->join(', ') ?: '—' }} · {{ $restaurant->paymentReference() }}</span>
                            @php $owner = $restaurant->users->first(); $ownerPhone = $owner ? \App\Models\User::normalizePhone($owner->phone) : null; @endphp
                            <div class="adm-owner">
                                @if ($owner)
                                    <span>👤 <strong>{{ trim($owner->first_name . ' ' . $owner->last_name) }}</strong> · {{ trim(chunk_split($ownerPhone, 2, ' ')) }}</span>
                                    <a href="tel:{{ $ownerPhone }}">Appeler</a>
                                    <a href="https://wa.me/225{{ $ownerPhone }}" target="_blank" rel="noopener">WhatsApp</a>
                                @else
                                    <span class="none">Pas de patron actif</span>
                                @endif
                            </div>
                        </td>
                        <td style="padding: 14px 20px;">
                            {{ $restaurant->plan?->name ?? '—' }}
                            @if ($restaurant->plan)
                                <span style="display: block; font-size: 12px; color: var(--color-text-secondary);">{{ number_format($restaurant->plan->monthly_price, 0, ',', ' ') }} F/mois</span>
                            @endif
                        </td>
                        <td style="padding: 14px 20px;">
                            {{ $restaurant->active_users_count }}{{ $restaurant->plan?->max_users ? ' / ' . $restaurant->plan->max_users : '' }}
                        </td>
                        <td style="padding: 14px 20px;">
                            <span style="background: color-mix(in srgb, var(--color-{{ $color }}) 14%, transparent); color: var(--color-{{ $color }}); padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600;">
                                {{ $badge }}
                            </span>
                            @if ($end)
                                <div style="font-size: 11px; color: var(--color-text-secondary); margin-top: 4px;">
                                    {{ $restaurant->subscription_status === 'trial' ? 'essai' : 'payé' }} jusqu'au {{ $end->format('d/m/Y') }}
                                </div>
                            @endif
                        </td>
                        <td style="padding: 14px 20px; text-align: right; white-space: nowrap;">
                            @if ($restaurant->subscription_status !== 'suspended' && ($restaurant->needsRenewalReminder() || $restaurant->isLocked()) && ($remindUrl = $restaurant->reminderWhatsappUrl()))
                                <a href="{{ $remindUrl }}" target="_blank" rel="noopener" class="btn btn-ghost" style="padding: 7px 14px; font-size: 13px; text-decoration: none; margin-right: 6px;" title="Message de rappel prêt à envoyer au patron">Relancer</a>
                            @endif
                            <a href="{{ route('admin.restaurants.subscription', $restaurant->id) }}" class="btn btn-primary" style="padding: 7px 14px; font-size: 13px; text-decoration: none; margin-right: 6px;">Gérer</a>
                            <button wire:click="enterRestaurant({{ $restaurant->id }})"
                                    class="btn btn-secondary"
                                    style="padding: 7px 14px; font-size: 13px;">
                                Entrer
                            </button>
                            <button wire:click="toggleStatus({{ $restaurant->id }})"
                                    wire:confirm="{{ $restaurant->isLocked()
                                        ? 'Réactiver ' . $restaurant->name . ' ? Son personnel pourra de nouveau utiliser l\'application.'
                                        : 'Verrouiller ' . $restaurant->name . ' ? Son personnel n\'aura plus accès à l\'application. Ses données sont gardées.' }}"
                                    class="btn {{ $restaurant->isLocked() ? 'btn-primary' : 'btn-danger' }}"
                                    style="padding: 7px 14px; font-size: 13px; margin-left: 6px;">
                                {{ $restaurant->isLocked() ? 'Réactiver' : 'Verrouiller' }}
                            </button>
                        </td>
                    </tr>
                @endforeach
                @if ($restaurants->isEmpty())
                    <tr><td colspan="5" style="padding: 24px 20px; text-align: center; color: var(--color-text-secondary);">Aucun maquis ne correspond à « {{ $search }} ».</td></tr>
                @endif
            </tbody>
        </table>
    </div>
</div>