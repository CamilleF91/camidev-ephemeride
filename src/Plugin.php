<?php
declare(strict_types=1);

namespace CamiDev\Ephemeride;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Configure le calendrier et rend le widget à l'emplacement choisi.
 *
 * @author Camille F. (CamiDev)
 * @since 0.1.0
 */
final class Plugin
{
    public const POSITIONS = [
        'header' => 'En-tête',
        'sidebar' => 'Barre latérale',
        'footer' => 'Pied de page',
    ];
    public const URL_RELEASES = 'https://github.com/CamilleF91/camidev-ephemeride/releases';
    private const URL_VERSION = 'https://raw.githubusercontent.com/CamilleF91/camidev-ephemeride/main/VERSION';
    private const MAJ_TTL = 86400;
    private const MAJ_TTL_ECHEC = 3600;

    private Fichier $parametres;
    private string $dossierDonnees;

    public function __construct(?string $dossierDonnees = null)
    {
        $this->dossierDonnees = $dossierDonnees ?? dirname(__DIR__) . '/data';
        $this->parametres = new Fichier($this->dossierDonnees . '/parametres.json');
        Ephemeride::configurer($this->dossierDonnees . '/jours.json', $this->parametres()['timezone']);
    }

    public function parametres(): array
    {
        return array_merge([
            'enabled' => true,
            'timezone' => 'Europe/Paris',
            'display_format' => 2,
            'show_commentaire' => true,
            'position' => 'header',
            'verifier_mises_a_jour' => true,
        ], $this->parametres->lire());
    }

    public function enregistrerParametres(array $options): void
    {
        $zone = (string)($options['timezone'] ?? 'Europe/Paris');
        if (!in_array($zone, DateTimeZone::listIdentifiers(), true)) {
            throw new \InvalidArgumentException('Fuseau horaire inconnu.');
        }
        $position = (string)($options['position'] ?? 'header');
        if (!isset(self::POSITIONS[$position])) {
            throw new \InvalidArgumentException('Position inconnue.');
        }
        $valides = [
            'enabled' => !empty($options['enabled']),
            'timezone' => $zone,
            'display_format' => min(2, max(0, (int)($options['display_format'] ?? 2))),
            'show_commentaire' => !empty($options['show_commentaire']),
            'position' => $position,
            'verifier_mises_a_jour' => !empty($options['verifier_mises_a_jour']),
        ];
        $this->parametres->modifier(static fn (array $ancien): array => array_merge($ancien, $valides));
        Ephemeride::configurer($this->dossierDonnees . '/jours.json', $valides['timezone']);
    }

    /**
     * Version plus récente publiée sur le dépôt, ou null. Résultat mis en
     * cache 24 h dans data/ (1 h en cas d'échec) ; appel réseau au plus
     * quotidien, uniquement depuis l'administration.
     *
     * @param null|callable():?string $recuperer Source injectable pour les tests.
     * @since 0.4.0
     */
    public function majDisponible(?callable $recuperer = null): ?string
    {
        if (empty($this->parametres()['verifier_mises_a_jour'])) return null;
        $cache = $this->dossierDonnees . '/maj-disponible.json';
        $etat = is_file($cache) ? json_decode((string)file_get_contents($cache), true) : null;
        if (!is_array($etat) || (time() - (int)($etat['ts'] ?? 0)) > self::MAJ_TTL) {
            $version = $recuperer !== null ? $recuperer() : $this->versionDistante();
            $etat = [
                'ts' => $version === null ? time() - self::MAJ_TTL + self::MAJ_TTL_ECHEC : time(),
                'version' => $version,
            ];
            @file_put_contents($cache, json_encode($etat));
        }
        $distante = (string)($etat['version'] ?? '');
        return $distante !== '' && version_compare($distante, Version::NUMBER, '>') ? $distante : null;
    }

    private function versionDistante(): ?string
    {
        $contexte = stream_context_create(['http' => [
            'timeout' => 3,
            'user_agent' => 'camidev-ephemeride/' . Version::NUMBER,
        ]]);
        $brut = @file_get_contents(self::URL_VERSION, false, $contexte);
        $v = is_string($brut) ? trim($brut) : '';
        return preg_match('/^\d+\.\d+\.\d+/', $v) === 1 ? $v : null;
    }

    /**
     * Sert l'administration avant le routeur hôte, après son contrôle d'accès.
     *
     * @param callable():bool $autoriser
     */
    public function servirAdministration(string $route, callable $autoriser): void
    {
        if ($route === '' || $route[0] !== '/' || $route === '/' || str_contains($route, '?')) {
            throw new \InvalidArgumentException('Route d’administration invalide.');
        }
        $chemin = parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        if (!is_string($chemin) || rtrim($chemin, '/') !== rtrim($route, '/')) {
            return;
        }
        if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'POST'], true)) {
            header('Allow: GET, POST');
            http_response_code(405);
            exit;
        }
        if ($autoriser() !== true) {
            http_response_code(403);
            exit('Accès refusé.');
        }
        $camidevEphemerideAdminAutorise = static fn (): bool => true;
        require dirname(__DIR__) . '/public/admin.php';
        exit;
    }

    public function afficherPour(string $position, ?DateTimeImmutable $date = null): string
    {
        return $this->parametres()['position'] === $position
            ? $this->rendre($date, $position === 'header') : '';
    }

    public function afficher(?DateTimeImmutable $date = null): string
    {
        return $this->rendre($date, false);
    }

    private function rendre(?DateTimeImmutable $date, bool $entete): string
    {
        $p = $this->parametres();
        if (!$p['enabled']) return '';
        $date ??= new DateTimeImmutable('today', new DateTimeZone($p['timezone']));
        $e = Ephemeride::duJour((int)$date->format('n'), (int)$date->format('j'));
        $couleur = Liturgie::couleurDuJour($e, $date);
        $saint = trim((string)($e['saint'] ?? ''));
        $fete = Liturgie::feteDuJour($date);
        $commentaire = !empty($e['est_fete']) && !empty($p['show_commentaire']) && (int)$p['display_format'] !== 0
            ? trim((string)($e['commentaire'] ?? '')) : '';
        $formateur = new \IntlDateFormatter('fr_FR', \IntlDateFormatter::FULL, \IntlDateFormatter::NONE, $date->getTimezone());
        $jour = $formateur->format($date);
        if ($jour === false) throw new \RuntimeException('Formatage de la date impossible.');
        $classe = $entete ? 'camidev-ephem-widget camidev-ephem-header' : 'camidev-ephem-widget';
        $html = '<section class="' . $classe . '" aria-label="CamiDev Éphéméride" data-couleur="' . Ephemeride::h($couleur) . '">'
            . '<p class="camidev-ephem-marque">CamiDev <span>Éphéméride</span></p>'
            . '<p class="camidev-ephem-date"><time datetime="' . $date->format('Y-m-d') . '">' . Ephemeride::h($jour) . '</time></p>';
        if ($saint !== '') {
            // Formatage multi-saints et martyr conservé dans l'API source.
            $html .= '<p class="camidev-ephem-saint">' . Ephemeride::formaterSaint($e, $date);
            if ($commentaire !== '' && (int)$p['display_format'] === 2) {
                $html .= '&nbsp;|&nbsp;' . Ephemeride::h($commentaire);
                $commentaire = '';
            }
            $html .= '</p>';
        } elseif ($commentaire !== '') {
            $html .= '<p class="camidev-ephem-saint">' . Ephemeride::h($commentaire) . '</p>';
            $commentaire = '';
        }
        if ($fete !== null || (!empty($e['solennite']) && $saint !== '')) {
            $html .= '<p class="camidev-ephem-fete">' . Ephemeride::h($fete ?? $saint) . '</p>';
        }
        if ($commentaire !== '') {
            $html .= '<p class="camidev-ephem-commentaire">' . Ephemeride::h($commentaire) . '</p>';
        }
        $html .= '<p class="camidev-ephem-couleur"><span class="camidev-ephem-puce camidev-ephem-' . Ephemeride::h($couleur)
            . '"></span> Couleur du jour : ' . Ephemeride::h($couleur) . '</p></section>';
        return $html;
    }
}
