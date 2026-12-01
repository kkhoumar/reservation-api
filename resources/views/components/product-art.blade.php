{{--
    Grande image d'un produit (cartes de la prise de commande) : sa vraie photo
    si le patron en a pris une, sinon le grand dessin avec le nom écrit sur
    l'étiquette (BOCK, FLAG, AWA…) sur un fond de la couleur du produit.
    <x-product-art :product="$product" :category="$category" class="pc-art" />
    Le contenu du composant (badges) se place par-dessus l'image.
--}}
@props(['product', 'category' => null, 'label' => true])
@php
    use App\Support\ProductIcon;

    $chosen = ProductIcon::isValid($product->icon);
    $key = $product->iconKey($category);
    $shape = ProductIcon::shape($key);
    $color = ProductIcon::colorFor($key, (string) $product->name, $chosen);
    $url = $product->photoUrl();
    $text = $label ? ProductIcon::labelText((string) $product->name) : '';
    $len = mb_strlen($text);
    // Plus le mot est long, plus il est écrit petit, pour tenir sur l'étiquette
    $size = fn (float $normal, float $long) => $len > 7 ? round($long * 0.86, 2) : ($len > 5 ? $long : $normal);

    // Étiquette de chaque bouteille : [x, y, largeur, hauteur, fond, ligne du texte, taille, taille si long, couleur du texte]
    $labels = [
        'grande' => [17, 35, 30, 17, '#F6EEDB', 46.2, 7, 5.6, null],
        'biere' => [19, 37, 26, 15, '#F6EEDB', 47, 6.4, 5, null],
        'sucrerie' => [21.5, 42, 21, 11, '#F6EEDB', 49.8, 5.6, 4.6, null],
        'eau' => [20, 32, 24, 12, '#2F6FB5', 40.6, 6, 4.8, '#FFFFFF'],
        'jus' => [22.5, 45, 19, 9, '#FFFFFF', 51.6, 5.2, 4.2, null],
        'vin' => [22, 36, 20, 14, '#F6EEDB', 45, 5.2, 4.4, null],
    ];
    $lab = $labels[$shape] ?? null;
@endphp
<span {{ $attributes->merge(['class' => 'part' . ($url ? ' has-photo' : '')]) }} style="--c: {{ $color }}; --bg: {{ ProductIcon::tint($color) }};">
    @if ($url)
        {{-- Le produit en entier (jamais coupé), sur un fond fait de la même photo floutée --}}
        <img class="part-fill" src="{{ $url }}" alt="" loading="lazy" decoding="async" aria-hidden="true">
        <img class="part-photo" src="{{ $url }}" alt="" loading="lazy" decoding="async">
    @else
        <span class="part-spot" aria-hidden="true"></span>
        <svg class="part-draw" viewBox="0 0 64 64" aria-hidden="true">
            <use href="#pi-{{ $shape }}"/>
            @if ($text !== '' && $lab)
                <rect x="{{ $lab[0] }}" y="{{ $lab[1] }}" width="{{ $lab[2] }}" height="{{ $lab[3] }}" rx="2" fill="{{ $lab[4] }}"/>
                <text x="32" y="{{ $lab[5] }}" text-anchor="middle" font-family="Inter, system-ui, sans-serif" font-weight="900"
                      font-size="{{ $size($lab[6], $lab[7]) }}" style="fill: {{ $lab[8] ?? 'var(--c)' }}">{{ $text }}</text>
            @elseif ($text !== '' && $shape === 'canette')
                <path d="M21 27c7-3.5 15 3.5 22 0v11c-7 3.5-15-3.5-22 0z" fill="#FFFFFF"/>
                <text x="32" y="35.4" text-anchor="middle" font-family="Inter, system-ui, sans-serif" font-weight="900"
                      font-size="{{ $size(5.4, 4.4) }}" style="fill: var(--c)">{{ $text }}</text>
            @endif
        </svg>
    @endif
    {{ $slot }}
</span>
