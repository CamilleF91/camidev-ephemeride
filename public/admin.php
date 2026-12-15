<?php
declare(strict_types=1);

/**
 * Administration indépendante du calendrier et des préférences d'affichage.
 *
 * @author Camille F. (CamiDev)
 * @since 0.1.0
 */
use CamiDev\Ephemeride\Ephemeride;
use CamiDev\Ephemeride\Liturgie;
use CamiDev\Ephemeride\Plugin;
use CamiDev\Ephemeride\Version;

/** @var \CamiDev\Ephemeride\Plugin $plugin */
$plugin = require dirname(__DIR__) . '/bootstrap.php';
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

// Si l'hôte dispose déjà d'une authentification, il peut fournir un
// callable $camidevEphemerideAdminAutorise avant d'inclure ce fichier.
$autoriseHote = isset($camidevEphemerideAdminAutorise) && is_callable($camidevEphemerideAdminAutorise)
    && $camidevEphemerideAdminAutorise() === true;
$hash = getenv('CAMIDEV_EPHEMERIDE_ADMIN_PASSWORD_HASH') ?: '';
if (!$autoriseHote && $hash === '') {
    http_response_code(403);
    exit('Administration non configurée.');
}
if (session_status() === PHP_SESSION_NONE) {
    session_name('camidev_ephemeride_admin');
    session_start([
        'cookie_httponly' => true,
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}
$h = static fn (string $texte): string => Ephemeride::h($texte);
$csrf = $_SESSION['camidev_ephem_csrf'] ??= bin2hex(random_bytes(32));
$message = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Session expirée.');
    }
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'login' && !$autoriseHote) {
        $bloque = (int)($_SESSION['camidev_ephem_bloque'] ?? 0);
        if ($bloque > time()) {
            $erreur = 'Trop de tentatives. Réessayez plus tard.';
        } elseif (password_verify((string)($_POST['password'] ?? ''), $hash)) {
            session_regenerate_id(true);
            $_SESSION['camidev_ephem_connecte'] = true;
            unset($_SESSION['camidev_ephem_essais'], $_SESSION['camidev_ephem_bloque']);
        } else {
            $_SESSION['camidev_ephem_essais'] = (int)($_SESSION['camidev_ephem_essais'] ?? 0) + 1;
            if ($_SESSION['camidev_ephem_essais'] >= 5) {
                $_SESSION['camidev_ephem_bloque'] = time() + 900;
                $_SESSION['camidev_ephem_essais'] = 0;
            }
            $erreur = 'Mot de passe incorrect.';
        }
    } elseif ($action === 'logout' && !$autoriseHote) {
        unset($_SESSION['camidev_ephem_connecte']);
        session_regenerate_id(true);
    } elseif ($autoriseHote || !empty($_SESSION['camidev_ephem_connecte'])) {
        try {
            if ($action === 'settings') {
                $plugin->enregistrerParametres([
                    'enabled' => isset($_POST['enabled']),
                    'timezone' => (string)($_POST['timezone'] ?? ''),
                    'display_format' => (int)($_POST['display_format'] ?? 2),
                    'show_commentaire' => isset($_POST['show_commentaire']),
                    'position' => (string)($_POST['position'] ?? ''),
                    'verifier_mises_a_jour' => isset($_POST['verifier_mises_a_jour']),
                ]);
                $message = 'Paramètres enregistrés.';
            } elseif ($action === 'month') {
                $moisPost = (int)($_POST['mois'] ?? 0);
                $jours = [];
                foreach ((array)($_POST['jours'] ?? []) as $jour => $ligne) {
                    if (!is_array($ligne)) continue;
                    $jours[(int)$jour] = [
                        'saint' => (string)($ligne['saint'] ?? ''),
                        'commentaire' => (string)($ligne['commentaire'] ?? ''),
                        'est_fete' => isset($ligne['est_fete']),
                        'est_sainte' => isset($ligne['est_sainte']),
                        'solennite' => isset($ligne['solennite']),
                        'couleur' => (string)($ligne['couleur'] ?? ''),
                        'est_martyr' => isset($ligne['est_martyr']),
                    ];
                }
                Ephemeride::updateMois($moisPost, $jours);
                $message = 'Mois enregistré.';
            }
        } catch (Throwable $e) {
            error_log('CamiDev Éphéméride admin : ' . $e->getMessage());
            $erreur = 'Enregistrement impossible. Vérifiez les données et les droits du dossier data/.';
        }
    }
}
$connecte = $autoriseHote || !empty($_SESSION['camidev_ephem_connecte']);
$p = $plugin->parametres();
$maj = $connecte ? $plugin->majDisponible() : null;
$diagnostic = [
    'PHP ' . PHP_VERSION . ' (≥ 8.2 requis)' => version_compare(PHP_VERSION, '8.2.0', '>='),
    'Extensions calendar, intl, json' => extension_loaded('calendar') && extension_loaded('intl') && extension_loaded('json'),
    'Dossier data/ inscriptible' => is_writable(dirname(__DIR__) . '/data'),
    'Calendrier chargé (365 jours)' => count(Ephemeride::tous()) === 365,
];
$aujourdhui = new DateTimeImmutable('today', new DateTimeZone((string)$p['timezone']));
$mois = (int)($_GET['mois'] ?? ($_POST['mois'] ?? $aujourdhui->format('n')));
if ($mois < 1 || $mois > 12) $mois = (int)$aujourdhui->format('n');
$nomsMois = [1 => 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
    'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
?><!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>CamiDev Éphéméride — administration</title>
    <style>
        :root { --admin-accent: #714b8b; --admin-accent-hover: #58376d; --admin-border: #d8cedf; }
        body { font: 1rem/1.5 system-ui, sans-serif; color: #242a2b; background: #f5f3ef; margin: 0; }
        main { max-width: 82rem; margin: 2rem auto; padding: 1rem; }
        h1, h2 { font-family: Georgia, serif; } h2 { margin: 2rem 0 .5rem; }
        form { background: #fff; padding: 1rem; border: 1px solid #ddd; border-radius: .5rem; }
        input, select, button { font: inherit; }
        input[type="text"], input[type="password"], select {
            box-sizing: border-box;
            padding: .35rem .5rem;
            border: 1px solid var(--admin-border);
            border-radius: .35rem;
            background: #fff;
            color: inherit;
        }
        input[type="text"] { width: 100%; }
        input[type="checkbox"] { accent-color: var(--admin-accent); }
        button {
            cursor: pointer;
            padding: .45rem .8rem;
            border: 1px solid var(--admin-accent);
            border-radius: .4rem;
            background: var(--admin-accent);
            color: #fff;
            font-weight: 600;
        }
        button:hover { background: var(--admin-accent-hover); }
        button:focus-visible, input:focus-visible, select:focus-visible {
            outline: 2px solid var(--admin-accent);
            outline-offset: 2px;
        }
        label { cursor: pointer; }
        .reglages { display: grid; grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr)); gap: .5rem 2rem; margin: .6rem 0; }
        .reglages-col { display: flex; flex-direction: column; gap: .7rem; }
        .reglages-col > label { display: flex; flex-direction: column; gap: .25rem; }
        .reglages-cases > label { flex-direction: row; align-items: center; gap: .5rem; }
        .tableau { overflow-x: auto; } table { border-collapse: collapse; width: 100%; min-width: 60rem; }
        th, td { padding: .45rem; border-bottom: 1px solid #ddd; text-align: left; }
        td:nth-child(n+4) { text-align: center; } th { white-space: nowrap; }
        tbody tr:hover td, tbody tr:focus-within td { background: #f5f0f8; }
        tbody tr.jour-actuel td { background: #f0e6f6; }
        tbody tr.jour-actuel:hover td, tbody tr.jour-actuel:focus-within td { background: #e9d9f2; }
        .jour-actuel td:first-child { color: #49375b; font-weight: 700; }
        .jour-actuel time {
            display: inline-block;
            padding: .1rem .4rem;
            border-radius: .35rem;
            background: var(--admin-accent);
            color: #fff;
        }
        .jour-actuel small { display: block; font-size: .7rem; }
        .navigation {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(6rem, 1fr));
            gap: .5rem;
            margin: .8rem 0 1rem;
        }
        .navigation a {
            display: flex;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
            min-height: 2.75rem;
            padding: .45rem .35rem;
            border: 1px solid var(--admin-border);
            border-radius: .5rem;
            background: #fff;
            color: #49375b;
            font-weight: 600;
            text-decoration: none;
        }
        .navigation a:hover { background: #f1ebf5; border-color: var(--admin-accent); }
        .navigation a:focus-visible { outline: 2px solid var(--admin-accent); outline-offset: 2px; }
        .navigation a[aria-current="page"] {
            background: var(--admin-accent);
            border-color: var(--admin-accent);
            color: #fff;
        }
        .message { padding: .6rem; background: #e4f4e6; } .erreur { padding: .6rem; background: #fce5e4; }
        .message-masque { opacity: 0; transition: opacity .4s; }
        .maj { padding: .6rem .8rem; background: #fdf3d7; border: 1px solid #e6d49b; border-radius: .4rem; }
        .maj a { color: var(--admin-accent); }
        .diag { list-style: none; padding: 0; margin: .4rem 0 .8rem; columns: 2 auto; column-width: 18rem; }
        .diag li::before { content: "✗"; color: #b3261e; font-weight: 700; margin-right: .4rem; }
        .diag li.diag-ok::before { content: "✓"; color: #1e7a32; }
        .diag-note { font-size: .9rem; color: #5a5350; }
    </style>
</head>
<body><main>
    <h1>CamiDev Éphéméride <small>v<?= $h(Version::NUMBER) ?></small></h1>
    <?php if ($message !== ''): ?><p class="message"><?= $h($message) ?></p><?php endif; ?>
    <?php if ($erreur !== ''): ?><p class="erreur"><?= $h($erreur) ?></p><?php endif; ?>
    <?php if (!$connecte): ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
            <input type="hidden" name="action" value="login">
            <label>Mot de passe <input type="password" name="password" required autocomplete="current-password"></label>
            <button type="submit">Se connecter</button>
        </form>
    <?php else: ?>
        <?php if ($maj !== null): ?>
            <p class="maj">Nouvelle version <strong><?= $h($maj) ?></strong> disponible (installée : <?= $h(Version::NUMBER) ?>) —
                <a href="<?= $h(Plugin::URL_RELEASES) ?>" target="_blank" rel="noopener">notes de version</a></p>
        <?php endif; ?>
        <?php if (!$autoriseHote): ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                <input type="hidden" name="action" value="logout">
                <button type="submit">Se déconnecter</button>
            </form>
        <?php endif; ?>
        <h2>Paramètres</h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
            <input type="hidden" name="action" value="settings">
            <div class="reglages">
                <div class="reglages-col">
                    <label>Emplacement
                        <select name="position">
                            <?php foreach (\CamiDev\Ephemeride\Plugin::POSITIONS as $val => $libelle): ?>
                                <option value="<?= $val ?>" <?= $p['position'] === $val ? 'selected' : '' ?>><?= $h($libelle) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Format du commentaire
                        <select name="display_format">
                            <?php foreach ([0 => 'Masqué', 1 => 'À la ligne', 2 => 'Séparé du saint'] as $val => $libelle): ?>
                                <option value="<?= $val ?>" <?= (int)$p['display_format'] === $val ? 'selected' : '' ?>><?= $h($libelle) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Fuseau horaire <input type="text" name="timezone" value="<?= $h((string)$p['timezone']) ?>" required></label>
                </div>
                <div class="reglages-col reglages-cases">
                    <label><input type="checkbox" name="enabled" <?= $p['enabled'] ? 'checked' : '' ?>> Activer l'affichage</label>
                    <label><input type="checkbox" name="show_commentaire" <?= $p['show_commentaire'] ? 'checked' : '' ?>> Afficher les commentaires de fête</label>
                    <label><input type="checkbox" name="verifier_mises_a_jour" <?= !empty($p['verifier_mises_a_jour']) ? 'checked' : '' ?>> Avertir des nouvelles versions</label>
                </div>
            </div>
            <button type="submit">Enregistrer les paramètres</button>
        </form>
        <h2>Calendrier — <?= $h($nomsMois[$mois]) ?></h2>
        <nav class="navigation" aria-label="Choisir un mois">
            <?php foreach ($nomsMois as $n => $libelle): ?>
                <a href="?mois=<?= $n ?>" <?= $mois === $n ? 'aria-current="page"' : '' ?>><?= $h($libelle) ?></a>
            <?php endforeach; ?>
        </nav>
        <?php $parJour = [];
        foreach (Ephemeride::mois($mois) as $r) $parJour[(int)$r['jour']] = $r; ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
            <input type="hidden" name="action" value="month">
            <input type="hidden" name="mois" value="<?= $mois ?>">
            <div class="tableau"><table>
                <thead><tr><th>Jour</th><th>Saint / solennité</th><th>Commentaire / fête</th><th>Fête</th><th>Sainte</th><th>Solennité</th><th>Martyr</th><th>Couleur</th></tr></thead>
                <tbody>
                <?php for ($jour = 1; $jour <= cal_days_in_month(CAL_GREGORIAN, $mois, 2024); $jour++):
                    $r = $parJour[$jour] ?? [];
                    $jourActuel = $mois === (int)$aujourdhui->format('n') && $jour === (int)$aujourdhui->format('j'); ?>
                    <tr<?= $jourActuel ? ' class="jour-actuel"' : '' ?>>
                        <td>
                            <?php if ($jourActuel): ?>
                                <time datetime="<?= $aujourdhui->format('Y-m-d') ?>" aria-current="date"><?= $jour ?></time>
                                <small>Aujourd'hui</small>
                            <?php else: ?>
                                <?= $jour ?>
                            <?php endif; ?>
                        </td>
                        <td><input type="text" name="jours[<?= $jour ?>][saint]" value="<?= $h((string)($r['saint'] ?? '')) ?>"></td>
                        <td><input type="text" name="jours[<?= $jour ?>][commentaire]" value="<?= $h((string)($r['commentaire'] ?? '')) ?>"></td>
                        <?php foreach (['est_fete', 'est_sainte', 'solennite', 'est_martyr'] as $champ): ?>
                            <td><input type="checkbox" name="jours[<?= $jour ?>][<?= $champ ?>]" <?= !empty($r[$champ]) ? 'checked' : '' ?>></td>
                        <?php endforeach; ?>
                        <td><select name="jours[<?= $jour ?>][couleur]">
                            <option value="">Auto</option>
                            <?php foreach (Liturgie::COULEURS as $couleur): ?>
                                <option value="<?= $couleur ?>" <?= ($r['couleur'] ?? null) === $couleur ? 'selected' : '' ?>><?= ucfirst($couleur) ?></option>
                            <?php endforeach; ?>
                        </select></td>
                    </tr>
                <?php endfor; ?>
                </tbody>
            </table></div>
            <p><button type="submit">Enregistrer le mois</button></p>
        </form>
        <h2>Intégration</h2>
        <ul class="diag">
            <?php foreach ($diagnostic as $libelle => $ok): ?>
                <li class="<?= $ok ? 'diag-ok' : '' ?>"><?= $h($libelle) ?></li>
            <?php endforeach; ?>
        </ul>
        <p class="diag-note">Intégration hôte : <code>SITE_PLUGINS_DIR</code> <?= defined('SITE_PLUGINS_DIR') ? 'défini — ' . $h((string)SITE_PLUGINS_DIR) : 'non défini (chemin déduit du plugin ou mode autonome)' ?>.
            Si cette page répondait 404 après une mise à jour du site, le bloc d'intégration aurait été écrasé : re-copier les fragments de
            <code>camidev-ephemeride/integration-extrait.php</code> dans le bootstrap et les gabarits de l'hôte.</p>
    <?php endif; ?>
    <script>
        // Messages de confirmation : masquage progressif après 4 s
        // (erreurs et bandeau de mise à jour conservés).
        (function () {
            var messages = document.querySelectorAll('.message');
            if (messages.length === 0) return;
            setTimeout(function () {
                messages.forEach(function (m) {
                    m.classList.add('message-masque');
                    setTimeout(function () { m.remove(); }, 400);
                });
            }, 4000);
        })();
    </script>
</main></body></html>
