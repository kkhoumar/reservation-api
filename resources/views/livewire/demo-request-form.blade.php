<div class="demo">
    @include('partials.marketing-form-styles')

    {{-- ================= Colonne explications ================= --}}
    <div>
        <span class="eyebrow">Démo gratuite et sans engagement</span>
        <h1>Voyez Maquis Express marcher dans votre maquis</h1>
        <p class="intro">Laissez votre numéro. On vous rappelle, on vous montre l'application, puis on l'installe avec vous.</p>

        <div class="steps">
            <div class="step"><div class="n">1</div><div><strong>On vous appelle</strong><span>Pour connaître vos tables, votre équipe et votre façon de servir.</span></div></div>
            <div class="step"><div class="n">2</div><div><strong>On installe votre maquis</strong><span>Votre compte, votre menu, vos tables et les accès de votre équipe.</span></div></div>
            <div class="step"><div class="n">3</div><div><strong>Vous essayez {{ $trialDays }} jours gratuitement</strong><span>Pendant le vrai service, avec votre équipe. Vous décidez ensuite.</span></div></div>
        </div>

        <div class="reassure">
            <div>Aucun paiement pour la démo et l'essai</div>
            <div>Marche sur les téléphones que vous avez déjà</div>
            <div>Espèces, Wave, Orange Money, MTN et Moov</div>
            <div>Le rapport du soir sur votre WhatsApp</div>
        </div>
    </div>

    {{-- ================= Formulaire ================= --}}
    <div class="form-card">
        @if ($sent)
            <div class="done">
                <div class="ok"><x-icon name="check" size="30" stroke="2.4" /></div>
                <h2>Merci, c'est noté !</h2>
                <p style="font-size: 15px; color: var(--color-text-secondary); line-height: 1.6; margin: 10px 0 22px;">
                    Nous vous appelons au numéro indiqué pour vous présenter Maquis Express et préparer votre maquis.
                    Gardez votre téléphone à portée de main.
                </p>
                @if ($whatsappUrl)
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn-secondary-outline" style="display: block; text-align: center; margin-bottom: 10px;">Nous écrire sur WhatsApp</a>
                @endif
                <a href="{{ route('landing') }}" class="btn-primary" style="display: block; text-align: center;">Retour à l'accueil</a>
                <p style="font-size: 13px; color: var(--color-text-secondary); text-align: center; margin: 16px 0 0;">
                    Déjà client ? <a href="{{ route('login') }}" style="font-weight: 700;">Se connecter</a>
                </p>
            </div>
        @else
            <h2>Demander une démo</h2>
            <p style="font-size: 14px; color: var(--color-text-secondary); margin: 0 0 20px;">Ça prend 1 minute.</p>

            <form x-data @submit.prevent="$wire.submit().then(() => $nextTick(() => { const e = $el.querySelector('.error'); if (e) { e.scrollIntoView({ behavior: 'smooth', block: 'center' }); e.closest('.field')?.querySelector('input, select, textarea')?.focus({ preventScroll: true }); } }))">
                <div class="row-2 names">
                    <div class="field">
                        <label for="contactFirstName">Votre prénom</label>
                        <input id="contactFirstName" type="text" wire:model="contactFirstName" placeholder="Adjoua" autocomplete="given-name" autocapitalize="words" maxlength="80">
                        @error('contactFirstName') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label for="contactLastName">Votre nom</label>
                        <input id="contactLastName" type="text" wire:model="contactLastName" placeholder="Yao" autocomplete="family-name" autocapitalize="words" maxlength="80">
                        @error('contactLastName') <div class="error">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="field">
                    <label for="phone">Téléphone / WhatsApp</label>
                    <input id="phone" type="tel" wire:model="phone" inputmode="tel" placeholder="07 XX XX XX XX" autocomplete="tel">
                    @error('phone') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="row-2">
                    <div class="field">
                        <label for="restaurantName">Nom de l'établissement</label>
                        <input id="restaurantName" type="text" wire:model="restaurantName" placeholder="Maquis Chez Koffi">
                        @error('restaurantName') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label for="commune">Commune <span class="opt">(facultatif)</span></label>
                        <input id="commune" type="text" wire:model="commune" placeholder="Yopougon, Cocody, Bouaké…">
                        @error('commune') <div class="error">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="field">
                    <label>Type d'établissement <span class="opt">(facultatif)</span></label>
                    {{-- Choix instantané sur le téléphone : envoyé avec le formulaire --}}
                    <div class="chips" role="radiogroup" x-data="{ type: $wire.entangle('establishmentType') }">
                        @foreach ($types as $type)
                            <button type="button" role="radio"
                                    @click="type = (type === @js($type) ? '' : @js($type))"
                                    :class="{ on: type === @js($type) }" :aria-checked="type === @js($type)"
                                    class="chip {{ $establishmentType === $type ? 'on' : '' }}">{{ $type }}</button>
                        @endforeach
                    </div>
                    @error('establishmentType') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label for="teamSize">Votre équipe <span class="opt">(facultatif)</span></label>
                    <select id="teamSize" wire:model="teamSize">
                        <option value="">— Choisir —</option>
                        @foreach ($teamSizes as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('teamSize') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label for="message">Un mot pour nous <span class="opt">(facultatif)</span></label>
                    <textarea id="message" wire:model="message" maxlength="400" placeholder="Ex : 12 tables, on vend surtout des boissons, je veux surveiller le stock"></textarea>
                    @error('message') <div class="error">{{ $message }}</div> @enderror
                </div>

                {{-- Piège à robots : invisible pour les humains --}}
                <div style="position: absolute; left: -10000px;" aria-hidden="true">
                    <label>Site web</label>
                    <input type="text" wire:model="website" tabindex="-1" autocomplete="off">
                </div>

                <button type="submit" class="submit" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="submit">Être rappelé</span>
                    <span wire:loading wire:target="submit">Envoi…</span>
                </button>
                <p class="small">
                    Vos informations servent uniquement à vous rappeler.
                    Voir notre <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">politique de confidentialité</a>.
                </p>
            </form>

            @if ($signupOpen)
                <div style="margin-top: 18px; padding: 14px 16px; border: 1px dashed var(--color-border); border-radius: 14px; text-align: center; font-size: 14px; color: var(--color-text-secondary); line-height: 1.5;">
                    Pressé ? Pas besoin d'attendre notre appel.<br>
                    <a href="{{ route('signup') }}" style="color: var(--color-accent); font-weight: 700;">Créer mon compte moi-même →</a>
                </div>
            @endif

            <p style="text-align: center; font-size: 14px; color: var(--color-text-secondary); margin: 18px 0 0;">
                Déjà client ? <a href="{{ route('login') }}" style="color: var(--color-accent); font-weight: 700;">Se connecter</a>
                @if ($whatsappUrl)
                    · <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" style="color: var(--color-accent); font-weight: 700;">Écrire sur WhatsApp</a>
                @endif
            </p>
        @endif
    </div>
</div>
