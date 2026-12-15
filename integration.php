<?php
declare(strict_types=1);

/**
 * Point d'intégration unique pour le site hôte.
 *
 * Dans le bootstrap du site, après l'ouverture de la session et avant le
 * routeur et toute sortie HTML, deux lignes suffisent :
 *
 *   require __DIR__ . '/plugins/camidev-ephemeride/integration.php';
 *   camidev_ephemeride_integrer(static fn (): bool => votreControleAdmin());
 *
 * Le second appel est optionnel : sans lui, aucune route d'administration
 * n'est enregistrée (l'accès reste fermé par défaut). Dans les gabarits du
 * site, `camidev_ephemeride()` donne l'instance partagée du plugin :
 *
 *   echo camidev_ephemeride()->afficherPour('header');
 *
 * Tous les fragments à recopier côté hôte figurent dans
 * `integration-extrait.php`, joint au dépôt.
 *
 * @author Camille F. (CamiDev)
 * @since 0.5.0
 */

if (!defined('SITE_PLUGINS_DIR')) {
    define('SITE_PLUGINS_DIR', dirname(__DIR__));
}

if (!function_exists('camidev_ephemeride')) {
    /**
     * Instance partagée du plugin, réutilisable partout dans le site hôte.
     */
    function camidev_ephemeride(): \CamiDev\Ephemeride\Plugin
    {
        if (!isset($GLOBALS['camidev_ephemeride']) || !$GLOBALS['camidev_ephemeride'] instanceof \CamiDev\Ephemeride\Plugin) {
            $GLOBALS['camidev_ephemeride'] = require __DIR__ . '/bootstrap.php';
        }
        return $GLOBALS['camidev_ephemeride'];
    }
}

if (!function_exists('camidev_ephemeride_integrer')) {
    /**
     * Enregistre la route d'administration avant le routeur du site hôte.
     *
     * @param callable():bool $autoriser Contrôle d'accès du site hôte :
     *        doit exiger un administrateur authentifié et renvoyer true ;
     *        tout autre résultat refuse l'accès (HTTP 403).
     */
    function camidev_ephemeride_integrer(callable $autoriser, string $route = '/admin/ephemeride'): void
    {
        camidev_ephemeride()->servirAdministration($route, $autoriser);
    }
}

return camidev_ephemeride();
