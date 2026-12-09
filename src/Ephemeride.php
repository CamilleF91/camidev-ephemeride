<?php
declare(strict_types=1);

namespace CamiDev\Ephemeride;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * API du calendrier : mêmes champs pour la lecture et l'édition d'un
 * jour, avec stockage dans un fichier JSON interne.
 *
 * @author Camille F. (CamiDev)
 * @since 0.1.0
 */
final class Ephemeride
{
    private static ?Fichier $fichier = null;
    private static string $zone = 'Europe/Paris';

    public static function configurer(string $chemin, string $zone = 'Europe/Paris'): void
    {
        self::$fichier = new Fichier($chemin);
        self::$zone = $zone;
    }

    public static function aujourdHui(): DateTimeImmutable
    {
        return new DateTimeImmutable('today', new DateTimeZone(self::$zone));
    }

    private static function fichier(): Fichier
    {
        return self::$fichier ??= new Fichier(dirname(__DIR__) . '/data/jours.json');
    }

    public static function duJour(?int $mois = null, ?int $jour = null): ?array
    {
        $maintenant = self::aujourdHui();
        $mois ??= (int)$maintenant->format('n');
        $jour ??= (int)$maintenant->format('j');
        if (!checkdate($mois, $jour, 2024)) {
            return null;
        }
        return self::fichier()->lire()[$mois][$jour] ?? null;
    }

    public static function mois(int $mois): array
    {
        $lignes = array_values(self::fichier()->lire()[$mois] ?? []);
        usort($lignes, fn (array $a, array $b): int => $a['jour'] <=> $b['jour']);
        return $lignes;
    }

    public static function tous(): array
    {
        $lignes = [];
        foreach (self::fichier()->lire() as $mois) {
            foreach ($mois as $jour) {
                $lignes[] = $jour;
            }
        }
        usort($lignes, fn (array $a, array $b): int => [$a['mois'], $a['jour']] <=> [$b['mois'], $b['jour']]);
        return $lignes;
    }

    public static function updateJour(
        int $mois,
        int $jour,
        string $saint,
        string $commentaire,
        int $fete,
        int $sainte = 0,
        int $solennite = 0,
        ?string $couleur = null,
        int $martyr = 0
    ): void {
        self::updateMois($mois, [
            $jour => compact('saint', 'commentaire') + [
                'est_fete' => $fete,
                'est_sainte' => $sainte,
                'solennite' => $solennite,
                'couleur' => $couleur,
                'est_martyr' => $martyr,
            ],
        ]);
    }

    public static function updateMois(int $mois, array $jours): void
    {
        if ($mois < 1 || $mois > 12) {
            throw new InvalidArgumentException('Mois invalide.');
        }
        $valides = [];
        foreach ($jours as $jour => $ligne) {
            if (!is_array($ligne) || !checkdate($mois, (int)$jour, 2024)) {
                throw new InvalidArgumentException('Jour invalide : ' . $jour);
            }
            $couleur = $ligne['couleur'] ?? null;
            if ($couleur === '') $couleur = null;
            if ($couleur !== null && !in_array($couleur, Liturgie::COULEURS, true)) {
                throw new InvalidArgumentException('Couleur invalide.');
            }
            $valides[(int)$jour] = [
                'mois' => $mois,
                'jour' => (int)$jour,
                'saint' => trim((string)($ligne['saint'] ?? '')),
                'commentaire' => trim((string)($ligne['commentaire'] ?? '')),
                'est_fete' => !empty($ligne['est_fete']) ? 1 : 0,
                'est_sainte' => !empty($ligne['est_sainte']) ? 1 : 0,
                'solennite' => !empty($ligne['solennite']) ? 1 : 0,
                'couleur' => $couleur,
                'est_martyr' => !empty($ligne['est_martyr']) ? 1 : 0,
            ];
        }
        self::fichier()->modifier(static function (array $data) use ($mois, $valides): array {
            foreach ($valides as $jour => $ligne) {
                $ancien = $data[$mois][$jour] ?? [];
                $data[$mois][$jour] = array_merge($ancien, $ligne);
            }
            return $data;
        });
    }

    public static function saintDuJour(int $mode = 2): string
    {
        $e = self::duJour();
        if (!$e) return '';
        if ($e['saint'] === '') {
            return self::h((string)($e['commentaire'] ?? ''));
        }
        $saint = self::formaterSaint($e);
        $commentaire = !empty($e['est_fete']) ? self::h((string)($e['commentaire'] ?? '')) : '';
        return match ($mode) {
            1 => $commentaire !== '' ? $saint . '<br>' . $commentaire : $saint,
            2 => $commentaire !== '' ? $saint . '&nbsp;|&nbsp;' . $commentaire : $saint,
            default => $saint,
        };
    }

    public static function formaterSaint(array $e, ?DateTimeImmutable $date = null): string
    {
        $prefixe = !empty($e['solennite']) ? '' : (!empty($e['est_sainte']) ? 'Sainte ' : 'Saint ');
        $saint = '<b>' . self::h(self::saintsFormates((string)$e['saint'], $prefixe)) . '</b>';
        if (!empty($e['est_martyr'])) $saint .= '&nbsp;<span class="camidev-ephem-martyr" title="martyr">&#8224;</span>';
        $couleur = Liturgie::couleurDuJour($e, $date);
        if ($couleur !== Liturgie::couleurTemps($date)) {
            $saint .= '&nbsp;<span class="camidev-ephem-puce camidev-ephem-' . self::h($couleur) . '" title="Couleur liturgique : ' . self::h($couleur) . '"></span>';
        }
        return $saint;
    }

    private static function saintsFormates(string $saint, string $prefixe): string
    {
        $noms = [];
        foreach (preg_split('/\s*,\s*/', trim($saint), -1, PREG_SPLIT_NO_EMPTY) as $segment) {
            if (preg_match('/^(Ste\.?|Sainte)\s+(.+)$/iu', $segment, $m)) $noms[] = 'Sainte ' . trim($m[2]);
            elseif (preg_match('/^(St\.?|Saint)\s+(.+)$/iu', $segment, $m)) $noms[] = 'Saint ' . trim($m[2]);
            else $noms[] = $prefixe . $segment;
        }
        if (count($noms) < 2) return implode('', $noms);
        $dernier = array_pop($noms);
        return implode(', ', $noms) . ' et ' . $dernier;
    }

    public static function h(string $texte): string
    {
        return htmlspecialchars($texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
