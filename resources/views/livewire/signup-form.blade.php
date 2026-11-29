<div class="demo">
    @include('partials.marketing-form-styles')
    <style>
        .demo .hint { font-size: 12px; color: var(--color-text-secondary); margin-top: 5px; line-height: 1.45; }
        .demo .pw { position: relative; }
        .demo .pw input { padding-right: 92px; }
        .demo .pw .eye { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); border: none; background: none; color: var(--color-accent); font: inherit; font-size: 13px; font-weight: 700; padding: 8px 10px; cursor: pointer; border-radius: 8px; }
        .demo .pw .eye:focus-visible { outline: 2px solid var(--color-accent); }
        .demo .terms { display: flex; gap: 10px; align-items: flex-start; font-size: 14px; line-height: 1.5; cursor: pointer; font-weight: 500; margin: 4px 0 0; }
        .demo .terms input { width: 22px; height: 22px; flex-shrink: 0; margin: 0; padding: 0; accent-color: var(--color-primary); }
        .demo .terms a { font-weight: 700; }
        .demo .alt { margin-top: 18px; padding: 14px 16px; border: 1px dashed var(--color-border); border-radius: 14px; text-align: center; font-size: 14px; color: var(--color-text-secondary); line-height: 1.5; }
        .demo .alt a { color: var(--color-accent); font-weight: 700; }
        .demo .below { text-align: center; font-size: 14px; color: var(--color-text-secondary); margin: 16px 0 0; }
        .demo .below a { color: var(--color-accent); font-weight: 700; }
    </style>

    {{-- ================= Colonne explications ================= --}}
    <div>
        <span class="eyebrow">{{ $trialDays }} jours gratuits · sans engagement</span>
        <h1>Créez votre maquis en 1 minute</h1>
        <p class="intro">Pas besoin d'attendre : vous créez votre compte, et le guide vous montre quoi faire, étape par étape.</p>

        <div class="steps">
            <div class="step"><div class="n">1</div><div><strong>Vous créez votre compte</strong><span>Votre nom, votre numéro et le mot de passe que vous choisissez.</span></div></div>
            <div class="step"><div class="n">2</div><div><strong>Le guide vous accompagne</strong><span>Votre menu, la caisse, vos tables et votre équipe, en quelques minutes.</span></div></div>
            <div class="step"><div class="n">3</div><div><strong>On vous appelle pour vous aider</strong><span>Un conseiller vous appelle pour répondre à vos questions. Vous avez {{ $trialDays }} jours pour essayer.</span></div></div>
        </div>

        <div class="reassure">
            <div>Aucun paiement pour l'essai</div>
            <div>Marche sur les téléphones que vous avez déjà</div>
            <div>Espèces, Wave, Orange Money, MTN et Moov</div>
            <div>Vos données restent à vous</div>
        </div>
    </div>

    {{-- ================= Formulaire ================= --}}
    <div class="form-card">
        <h2>Essayer gratuitement</h2>
        <p style="font-size: 14px; color: var(--color-text-secondary); margin: 0 0 20px;">{{ $trialDays }} jours offerts, sans carte ni paiement.</p>

        <form x-data @submit.prevent="$wire.submit().then(() => $nextTick(() => { const e = $el.querySelector('.error'); if (e) { e.scrollIntoView({ behavior: 'smooth', block: 'center' }); e.closest('.field')?.querySelector('input, select, textarea')?.focus({ preventScroll: true }); } }))" novalidate>
            <div class="row-2 names">
                <div class="field">
                    <label for="firstName">Votre prénom</label>
                    <input id="firstName" type="text" wire:model="firstName" placeholder="Koffi" autocomplete="given-name" autocapitalize="words" maxlength="80">
                    @error('firstName') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label for="lastName">Votre nom</label>
                    <input id="lastName" type="text" wire:model="lastName" placeholder="Kouassi" autocomplete="family-name" autocapitalize="words" maxlength="80">
                    @error('lastName') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="field">
                <label for="phone">Téléphone / WhatsApp</label>
                <input id="phone" type="tel" wire:model="phone" inputmode="tel" placeholder="07 XX XX XX XX" autocomplete="tel">
                @error('phone')
                    <div class="error">{{ $message }}</div>
                @else
                    <div class="hint">C'est avec ce numéro que vous vous connecterez.</div>
                @enderror
            </div>

            <div class="row-2">
                <div class="field">
                    <label for="restaurantName">Nom de l'établissement</label>
                    <input id="restaurantName" type="text" wire:model="restaurantName" placeholder="Maquis Chez Koffi" maxlength="120">
                    @error('restaurantName') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label for="commune">Commune <span class="opt">(facultatif)</span></label>
                    <input id="commune" type="text" wire:model="commune" placeholder="Yopougon, Cocody, Bouaké…" maxlength="80">
                    @error('commune') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="field">
                <label>Type d'établissement</label>
                <div class="chips" role="radiogroup" aria-label="Type d'établissement" x-data="{ type: $wire.entangle('type') }">
                    @foreach ($types as $value => $label)
                        <button type="button" role="radio"
                                @click="type = @js($value)"
                                :class="{ on: type === @js($value) }" :aria-checked="type === @js($value)"
                                class="chip {{ $type === $value ? 'on' : '' }}">{{ $label }}</button>
                    @endforeach
                </div>
                @error('type') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div x-data="{ show: false }">
                <div class="field">
                    <label for="password">Choisissez un mot de passe</label>
                    <div class="pw">
                        <input id="password" :type="show ? 'text' : 'password'" type="password" wire:model="password" autocomplete="new-password" maxlength="100">
                        <button type="button" class="eye" @click="show = !show" x-text="show ? 'Cacher' : 'Afficher'" :aria-pressed="show">Afficher</button>
                    </div>
                    @error('password')
                        <div class="error">{{ $message }}</div>
                    @else
                        <div class="hint">Au moins 8 caractères. Ne le donnez à personne.</div>
                    @enderror
                </div>

                <div class="field">
                    <label for="passwordConfirmation">Écrivez-le encore une fois</label>
                    <input id="passwordConfirmation" :type="show ? 'text' : 'password'" type="password" wire:model="passwordConfirmation" autocomplete="new-password" maxlength="100">
                </div>
            </div>

            <div class="field">
                <label class="terms">
                    <input type="checkbox" wire:model="acceptTerms">
                    <span>J'accepte les <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener">conditions d'utilisation</a> et la <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">politique de confidentialité</a>.</span>
                </label>
                @error('acceptTerms') <div class="error">{{ $message }}</div> @enderror
            </div>

            {{-- Piège à robots : invisible pour les humains --}}
            <div style="position: absolute; left: -10000px;" aria-hidden="true">
                <label>Site web</label>
                <input type="text" wire:model="website" tabindex="-1" autocomplete="off">
            </div>

            <button type="submit" class="submit" wire:loading.attr="disabled" wire:target="submit">
                <span wire:loading.remove wire:target="submit">Créer mon maquis gratuitement</span>
                <span wire:loading wire:target="submit">Création de votre maquis…</span>
            </button>
        </form>

        <div class="alt">
            Vous préférez être aidé ?<br>
            <a href="{{ route('demo.request') }}">Je préfère qu'on m'appelle →</a>
        </div>

        <p class="below">Déjà client ? <a href="{{ route('login') }}">Se connecter</a></p>
    </div>
</div>
