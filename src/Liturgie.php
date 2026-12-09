<?php
declare(strict_types=1);

namespace CamiDev\Ephemeride;

use DateTimeImmutable;

/**
 * Calcul autonome des dates mobiles et des couleurs liturgiques.
 * Une date peut être passée explicitement pour prévisualiser/tester un jour.
 *
 * @author Camille F. (CamiDev)
 * @since 0.1.0
 */
final class Liturgie
{
    public const COULEURS = ['blanc', 'rouge', 'vert', 'violet', 'rose', 'noir'];

    public static function date(?DateTimeImmutable $date = null): DateTimeImmutable
    {
        return $date ?? Ephemeride::aujourdHui();
    }

    private static function paques(DateTimeImmutable $date): DateTimeImmutable
    {
        $annee = (int)$date->format('Y');
        return $date->setDate($annee, 3, 21)->modify('+' . easter_days($annee) . ' days');
    }

    private static function ecartPaques(DateTimeImmutable $date): int
    {
        return (int)self::paques($date)->diff($date)->format('%r%a');
    }

    private static function avent(DateTimeImmutable $date): DateTimeImmutable
    {
        $noel = $date->setDate((int)$date->format('Y'), 12, 25);
        return $noel->modify('-' . $noel->format('w') . ' days')->modify('-21 days');
    }

    private static function epiphanie(DateTimeImmutable $date): DateTimeImmutable
    {
        $janvier = $date->setDate((int)$date->format('Y'), 1, 2);
        return $janvier->modify('+' . ((7 - (int)$janvier->format('w')) % 7) . ' days');
    }

    public static function couleurTemps(?DateTimeImmutable $date = null): string
    {
        $date = self::date($date);
        $ecart = self::ecartPaques($date);
        if ($ecart >= -7 && $ecart <= -1) return 'violet';
        if ($ecart >= 0 && $ecart <= 49) return 'blanc';
        if ($ecart === -14 || $date->format('Y-m-d') === self::avent($date)->modify('+14 days')->format('Y-m-d')) return 'rose';
        if ($ecart >= -46 && $ecart < -7) return 'violet';
        if ($date >= self::avent($date) && $date->format('m-d') < '12-25') return 'violet';
        return 'vert';
    }

    public static function couleurDuJour(?array $e = null, ?DateTimeImmutable $date = null): string
    {
        $date = self::date($date);
        if ($e === null) $e = Ephemeride::duJour((int)$date->format('n'), (int)$date->format('j'));
        if ($e && in_array($e['couleur'] ?? null, self::COULEURS, true)) return $e['couleur'];

        $ecart = self::ecartPaques($date);
        if ($ecart >= 0 && $ecart <= 7) return 'blanc';
        $mobiles = [
            -46 => 'violet', -7 => 'rouge', -3 => 'blanc', -2 => 'rouge',
            -1 => 'blanc', 39 => 'blanc', 49 => 'rouge', 56 => 'blanc',
            60 => 'blanc', 63 => 'blanc', 68 => 'blanc',
        ];
        if (isset($mobiles[$ecart])) return $mobiles[$ecart];
        if ($date->format('Y-m-d') === self::epiphanie($date)->format('Y-m-d')) return 'blanc';
        if ($date->format('Y-m-d') === self::avent($date)->modify('-7 days')->format('Y-m-d')) return 'blanc';
        $noel = $date->setDate((int)$date->format('Y'), 12, 25);
        if ((int)$date->format('N') === 7 && $date > $noel
            && $date < $noel->setDate((int)$date->format('Y') + 1, 1, 1)) return 'blanc';
        if ($date->format('m-d') === '12-30' && $noel->format('w') === '0') return 'blanc';
        if (!empty($e['est_martyr'])) return 'rouge';
        return self::couleurTemps($date);
    }

    public static function feteDuJour(?DateTimeImmutable $date = null): ?string
    {
        $date = self::date($date);
        $fixes = [
            '01-01' => 'Sainte Marie, Mère de Dieu',
            '03-25' => 'Annonciation du Seigneur',
            '08-15' => 'Assomption de la Vierge Marie',
            '09-08' => 'Nativité de la Vierge Marie',
            '09-14' => 'La Croix Glorieuse',
            '11-01' => 'Toussaint',
            '12-25' => 'Noël, Nativité du Seigneur',
        ];
        if ($date->format('Y-m-d') === self::epiphanie($date)->format('Y-m-d')) return 'Épiphanie du Seigneur';
        if ($date->format('Y-m-d') === self::avent($date)->modify('-7 days')->format('Y-m-d')) return "Christ, Roi de l'univers";
        $mobiles = [
            -7 => 'Dimanche des Rameaux', -3 => 'Jeudi Saint',
            -2 => 'Vendredi Saint', -1 => 'Samedi Saint',
            0 => 'Pâques, dimanche de la Résurrection',
            39 => 'Ascension du Seigneur', 49 => 'Pentecôte',
        ];
        return $mobiles[self::ecartPaques($date)] ?? $fixes[$date->format('m-d')] ?? null;
    }
}
