<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Petites images des produits (dessins maison, sans marque) et choix
 * automatique d'après le nom : « Flag » → bière verte, « Coca » → sucrerie,
 * « Poulet braisé » dans une catégorie Nourriture → plat.
 */
class ProductIcon
{
    /** clé => [libellé, couleur, dessin] */
    public const ICONS = [
        'biere_brune' => ['Bière brune', '#6B3A1E', 'biere'],
        'biere_verte' => ['Bière verte', '#1F6B3B', 'biere'],
        'grande' => ['Grande bouteille', '#5A2F17', 'grande'],
        'canette' => ['Canette', '#C62D2D', 'canette'],
        'sucrerie' => ['Sucrerie', '#E8811F', 'sucrerie'],
        'eau' => ['Eau', '#9CCBF0', 'eau'],
        'jus' => ['Jus', '#E8A21F', 'jus'],
        'vin' => ['Vin', '#7A1F35', 'vin'],
        'liqueur' => ['Liqueur', '#B9782A', 'verre'],
        'plat' => ['Plat', '#B5651D', 'plat'],
        'boisson' => ['Autre boisson', '#2E8B6E', 'gobelet'],
    ];

    /** Mots qui désignent chaque dessin (dans le nom du produit ou de la catégorie). L'ordre compte. */
    private const RULES = [
        'eau' => 'eaux?|awa|cristal(ine)?|olgane|minerale',
        'vin' => 'vins?|champagnes?|mousseux|sangria|rose|moet',
        'canette' => 'canettes?|cannettes?|booster|red ?bull|energy|xxl|monster|predator|burn',
        'liqueur' => 'whisky|whiskey|gin|vodka|pastis|ricard|rhum|cognac|liqueurs?|koutoukou|baileys|martini|doses?|label|hennessy|jack|spiritueux|alcools?|aperitifs?',
        'jus' => 'jus|bissap|gnamakoudji|gingembre|tamarin|passion|dafani|cocktails?|nectar|milk ?shake',
        'biere_verte' => 'flag|heineken|tuborg|carlsberg|becks?',
        'biere_brune' => 'bieres?|beers?|bock|castel|beaufort|33|export|ivoire|mutzig|number one|doppel|guinness|desperados|budweiser|corona|class|isenberg|pils|lager|chill|asso|malta',
        'sucrerie' => 'coca|fanta|sprite|top|pepsi|schweppes|tonic|youzou|sucreries?|sodas?|orangina|vimto|7 ?up|cola|limonade|softs?',
    ];

    /**
     * Couleur reconnaissable d'après le nom (Castel rouge, Guinness noire…), utilisée
     * quand le dessin est choisi automatiquement. Couleurs seulement : aucun logo.
     */
    private const NAME_COLORS = [
        'castel' => '#A11F2B',
        'guinness' => '#1C1C1C',
        'beaufort' => '#24477F',
        'heineken|tuborg|carlsberg|becks?|flag' => '#1F6B3B',
        'coca|cola|pepsi' => '#C62D2D',
        'fanta|orangina' => '#E8811F',
        'sprite|7 ?up|limonade' => '#2E9B4A',
        'schweppes|tonic' => '#D9A21B',
        'bissap' => '#9B1B4A',
        'gingembre|gnamakoudji' => '#C8961E',
        'red ?bull|energy|booster' => '#2F5DA8',
    ];

    /** Mots qui ne disent pas quel produit c'est : on ne les écrit pas sur l'étiquette. */
    private const LABEL_SKIP = ['eau', 'eaux', 'jus', 'de', 'du', 'des', 'la', 'le', 'les', 'l', 'd', 'au', 'a', 'maison',
        'grande', 'grand', 'petite', 'petit', 'bouteille', 'biere', 'bieres', 'canette', 'sucrerie', 'soda', 'gm', 'pm', 'verre', 'pression'];

    /** Fond pâle de la couleur du produit, derrière son grand dessin. */
    public static function tint(string $hex, float $white = 0.82): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6 || ! ctype_xdigit($hex)) {
            return '#EEF4F1';
        }

        $mix = fn (int $c) => (int) round($c + (255 - $c) * $white);

        return sprintf('#%02X%02X%02X', $mix(hexdec(substr($hex, 0, 2))), $mix(hexdec(substr($hex, 2, 2))), $mix(hexdec(substr($hex, 4, 2))));
    }

    /** Couleur du dessin : celle du nom quand on la connaît (dessin automatique), sinon celle du dessin. */
    public static function colorFor(string $key, string $name, bool $chosen = false): string
    {
        if (! $chosen && $key !== 'plat') {
            $text = self::normalize($name);
            foreach (self::NAME_COLORS as $words => $color) {
                if (preg_match('/(?<![a-z0-9])(' . $words . ')(?![a-z0-9])/', $text)) {
                    return $color;
                }
            }
        }

        return self::color($key);
    }

    /** Mot écrit sur l'étiquette : « Coca-Cola 33 cl » → COCA, « Eau Awa » → AWA. */
    public static function labelText(string $name): string
    {
        $words = preg_split('/[\s\-\/\'’.,()]+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $kept = [];
        $fallback = null;

        foreach ($words as $word) {
            $plain = self::normalize($word);
            if (preg_match('/\d/', $plain) || in_array($plain, ['cl', 'ml', 'l', 'litre', 'litres'], true)) {
                continue;
            }
            if (in_array($plain, self::LABEL_SKIP, true)) {
                $fallback ??= $word;

                continue;
            }
            $kept[] = $word;
        }

        // Un nom très court se lit mieux avec le mot suivant : « Red Bull » → RED BULL
        $text = $kept[0] ?? (string) $fallback;
        if (isset($kept[1]) && mb_strlen($text) <= 3 && mb_strlen($text . ' ' . $kept[1]) <= 8) {
            $text .= ' ' . $kept[1];
        }
        $text = Str::upper($text);

        return mb_strlen($text) > 8 ? mb_substr($text, 0, 7) . '.' : $text;
    }

    /** Contenance lue dans le nom : « Bock 65cl » → 65 cl, « Awa 1,5 L » → 1,5 L. */
    public static function volume(string $name): ?string
    {
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(cl|ml|l|litres?)(?![a-z])/i', $name, $m)) {
            $unit = strtolower($m[2]);

            return str_replace('.', ',', $m[1]) . ' ' . ($unit === 'cl' || $unit === 'ml' ? $unit : 'L');
        }

        return null;
    }

    public static function isValid(?string $key): bool
    {
        return $key !== null && array_key_exists($key, self::ICONS);
    }

    /** Le dessin d'un produit : celui choisi par le patron, sinon le choix automatique. */
    public static function keyFor(?string $chosen, string $name, ?string $categoryName, ?string $kind): string
    {
        return self::isValid($chosen) ? $chosen : self::guess($name, $categoryName, $kind);
    }

    public static function guess(string $name, ?string $categoryName = null, ?string $kind = null): string
    {
        // Un plat ne devient jamais une bouteille
        if ($kind === 'food') {
            return 'plat';
        }

        foreach ([$name, (string) $categoryName] as $text) {
            $key = self::match($text);

            if ($key !== null) {
                // « Beaufort 65 cl », « Castel GM » : la grande bouteille
                if (str_starts_with($key, 'biere') && preg_match('/(?<![a-z0-9])(65|66|gm|grande?|1 ?l)(?![a-z0-9])/', self::normalize($name))) {
                    return 'grande';
                }

                return $key;
            }
        }

        return $kind === 'drink' ? 'boisson' : 'plat';
    }

    private static function match(string $text): ?string
    {
        $text = self::normalize($text);

        if ($text === '') {
            return null;
        }

        foreach (self::RULES as $key => $words) {
            if (preg_match('/(?<![a-z0-9])(' . $words . ')(?![a-z0-9])/', $text)) {
                return $key;
            }
        }

        return null;
    }

    private static function normalize(string $text): string
    {
        return Str::lower(Str::ascii($text));
    }

    public static function color(string $key): string
    {
        return self::ICONS[$key][1] ?? self::ICONS['boisson'][1];
    }

    public static function shape(string $key): string
    {
        return self::ICONS[$key][2] ?? 'gobelet';
    }

    public static function label(string $key): string
    {
        return self::ICONS[$key][0] ?? '';
    }
}
