<?php
declare(strict_types=1);

/**
 * Vérification autonome de l'import, du rendu et des écritures du plugin.
 *
 * @author Camille F. (CamiDev)
 * @since 0.1.0
 */
use CamiDev\Ephemeride\Ephemeride;
use CamiDev\Ephemeride\Liturgie;
use CamiDev\Ephemeride\Plugin;
use CamiDev\Ephemeride\Version;

require dirname(__DIR__) . '/bootstrap.php';

function verifier(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

$racine = dirname(__DIR__);
$donnees = Ephemeride::tous();
verifier(count($donnees) === 365, 'Import : 365 jours attendus.');
verifier(trim((string)file_get_contents($racine . '/VERSION')) === Version::NUMBER, 'Versions non synchronisées.');
verifier(is_file($racine . '/public/camidev-ephemeride.css'), 'Feuille de style CamiDev absente.');
verifier(Ephemeride::duJour(1, 1)['saint'] === "Jour de l'An", 'Import apostrophe.');
verifier(Ephemeride::duJour(2, 30) === null, 'Date invalide.');

$p = new Plugin();
$ancienneUri = $_SERVER['REQUEST_URI'] ?? null;
$_SERVER['REQUEST_URI'] = '/autre-page';
$autorisationAppelee = false;
$p->servirAdministration('/admin/ephemeride', static function () use (&$autorisationAppelee): bool {
    $autorisationAppelee = true;
    return true;
});
verifier(!$autorisationAppelee, 'Le contrôle admin ne doit pas être appelé hors de la route.');
if ($ancienneUri === null) unset($_SERVER['REQUEST_URI']);
else $_SERVER['REQUEST_URI'] = $ancienneUri;

$instanceIntegree = require $racine . '/integration.php';
verifier($instanceIntegree instanceof Plugin, 'integration.php doit retourner une instance Plugin.');
verifier(camidev_ephemeride() === $instanceIntegree, 'camidev_ephemeride() doit retourner l’instance partagée.');
verifier(defined('SITE_PLUGINS_DIR'), 'integration.php doit définir SITE_PLUGINS_DIR.');
$ancienneUri = $_SERVER['REQUEST_URI'] ?? null;
$_SERVER['REQUEST_URI'] = '/autre-page';
$autorisationAppelee = false;
camidev_ephemeride_integrer(static function () use (&$autorisationAppelee): bool {
    $autorisationAppelee = true;
    return true;
});
verifier(!$autorisationAppelee, 'camidev_ephemeride_integrer ne doit pas appeler le contrôle hors de la route.');
if ($ancienneUri === null) unset($_SERVER['REQUEST_URI']);
else $_SERVER['REQUEST_URI'] = $ancienneUri;
$noel = new DateTimeImmutable('2026-12-25', new DateTimeZone('Europe/Paris'));
$html = $p->afficher($noel);
verifier(str_contains($html, 'Noël'), 'Fête fixe manquante.');
verifier(str_contains($html, 'data-couleur="blanc"'), 'Couleur éditoriale ou liturgique manquante.');
verifier(str_contains($html, 'CamiDev Éphéméride'), 'Marque absente du widget.');
verifier(!str_contains($html, 'camidev-ephem-header'), 'Le rendu manuel ne doit pas être compact.');
$htmlEntete = $p->afficherPour('header', $noel);
verifier(str_contains($htmlEntete, 'camidev-ephem-header') && str_contains($htmlEntete, 'Noël'),
    'La variante mobile de l’en-tête doit conserver le contenu.');

$paques = new DateTimeImmutable('2027-03-28', new DateTimeZone('Europe/Paris'));
verifier(Liturgie::couleurDuJour(null, $paques) === 'blanc', 'Pâques blanc.');
$vendredi = $paques->modify('-2 days');
verifier(Liturgie::couleurDuJour(null, $vendredi) === 'rouge', 'Vendredi saint rouge.');
verifier(Liturgie::couleurDuJour(['couleur' => 'noir'], $paques) === 'noir', 'Saisie manuelle prioritaire.');
verifier(Liturgie::couleurDuJour(['est_martyr' => 1, 'couleur' => null], $paques->modify('+90 days')) === 'rouge', 'Martyr rouge.');

// Environnement isolé : aucune modification des données livrées.
$dossier = __DIR__ . '/.temp-verification';
if (!mkdir($dossier)) throw new RuntimeException('Création du dossier de test impossible.');
try {
    $test = new Plugin($dossier);
    Ephemeride::updateJour(1, 2, "Ste Zoé, St Jean", '<script>alert(1)</script>', 1, 0, 0, null, 1);
    verifier(count(Ephemeride::mois(1)) === 1, 'Écriture du jour.');
    $janvier = new DateTimeImmutable('2027-01-02', new DateTimeZone('Europe/Paris'));
    $html = $test->afficher($janvier);
    verifier(str_contains($html, 'Sainte Zoé et Saint Jean'), 'Préfixes multi-saints.');
    verifier(str_contains($html, '&lt;script&gt;alert(1)&lt;/script&gt;'), 'Échappement du commentaire.');
    verifier(!str_contains($html, '<script>'), 'Injection HTML.');
    $test->enregistrerParametres(['enabled' => false, 'timezone' => 'Europe/Paris', 'display_format' => 2]);
    verifier($test->afficher($janvier) === '', 'Désactivation du widget.');
    $test->enregistrerParametres(['enabled' => true, 'timezone' => 'Europe/Paris', 'display_format' => 1, 'show_commentaire' => true]);
    verifier(str_contains($test->afficher($janvier), 'camidev-ephem-commentaire'), 'Commentaire à la ligne.');
    verifier($test->afficherPour('sidebar', $janvier) === '', 'Position par défaut : en-tête.');
    $test->enregistrerParametres(['enabled' => true, 'timezone' => 'Europe/Paris', 'display_format' => 1,
        'show_commentaire' => true, 'position' => 'sidebar']);
    verifier($test->afficherPour('header', $janvier) === '', 'En-tête masqué après déplacement.');
    verifier($test->afficherPour('sidebar', $janvier) !== '', 'Affichage en barre latérale.');
    verifier(!str_contains($test->afficherPour('sidebar', $janvier), 'camidev-ephem-header'),
        'La barre latérale ne doit pas utiliser la variante d’en-tête.');
    $test->enregistrerParametres(['enabled' => true, 'timezone' => 'Europe/Paris', 'display_format' => 0, 'show_commentaire' => true]);
    verifier(!str_contains($test->afficher($janvier), 'alert(1)'), 'Commentaire masqué.');
    try {
        Ephemeride::updateMois(13, [1 => []]);
        throw new RuntimeException('Mois invalide accepté.');
    } catch (InvalidArgumentException $e) {
        // Attendu : aucune écriture partielle.
    }
    verifier(count(Ephemeride::tous()) === 1, 'Écriture partielle malgré l’erreur.');
    $aujourdhui = Ephemeride::aujourdHui();
    Ephemeride::updateJour((int)$aujourdhui->format('n'), (int)$aujourdhui->format('j'),
        'Ste Brigitte, St Ignace', '<b>fête</b>', 1);
    verifier(str_contains(Ephemeride::saintDuJour(2), 'Sainte Brigitte et Saint Ignace'), 'API saintDuJour : multi-saints.');
    verifier(str_contains(Ephemeride::saintDuJour(2), '&lt;b&gt;fête&lt;/b&gt;'), 'API saintDuJour : échappement.');
    $test->enregistrerParametres(['enabled' => true, 'timezone' => 'Europe/Paris', 'display_format' => 2, 'verifier_mises_a_jour' => true]);
    verifier($test->majDisponible(static fn (): ?string => '9.9.9') === '9.9.9', 'Nouvelle version signalée.');
    verifier($test->majDisponible(static fn (): ?string => '8.8.8') === '9.9.9', 'Le cache doit éviter un second appel.');
    unlink($dossier . '/maj-disponible.json');
    verifier($test->majDisponible(static fn (): ?string => Version::NUMBER) === null, 'Version courante sans alerte.');
    unlink($dossier . '/maj-disponible.json');
    verifier($test->majDisponible(static fn (): ?string => 'reponse-invalide') === null, 'Réponse distante invalide ignorée.');
    $test->enregistrerParametres(['enabled' => true, 'timezone' => 'Europe/Paris', 'display_format' => 2, 'verifier_mises_a_jour' => false]);
    $appele = false;
    verifier($test->majDisponible(static function () use (&$appele): ?string {
        $appele = true;
        return '9.9.9';
    }) === null, 'Aucune alerte quand le contrôle est désactivé.');
    verifier(!$appele, 'Aucun appel réseau quand le contrôle est désactivé.');
} finally {
    foreach (['jours.json', 'jours.json.lock', 'parametres.json', 'parametres.json.lock', 'maj-disponible.json'] as $nom) {
        if (is_file($dossier . '/' . $nom)) unlink($dossier . '/' . $nom);
    }
    rmdir($dossier);
}
echo "Vérification OK : import, calendrier, couleurs, écriture, échappement, paramètres.\n";
