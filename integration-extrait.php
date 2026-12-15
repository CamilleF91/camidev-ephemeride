<?php

/**
 * EXTRAITS D'INTÉGRATION — CamiDev Éphéméride
 * =========================================
 *
 * Tous les fragments à placer dans les fichiers du site hôte, regroupés.
 * Ce fichier n'est jamais exécuté : il sert de référence prête à coller.
 * Après une mise à jour du site qui écrase son bootstrap ou ses gabarits,
 * re-copier les blocs ci-dessous aux endroits indiqués.
 *
 * Arborescence supposée : le plugin est déposé dans
 * `site/plugins/camidev-ephemeride/` et le DocumentRoot est `site/public/`.
 * Adapter les chemins si l'arborescence réelle diffère.
 *
 * @author Camille F. (CamiDev)
 * @since 0.5.0
 */

exit; // Référence de copie, jamais exécutée : le code ci-dessous est à coller dans le site hôte.

/* ==========================================================================
 * BLOC 1 — site/bootstrap.php
 * À placer à la FIN du fichier, APRÈS l'ouverture de la session du site et
 * AVANT le routeur et toute sortie HTML. Le second appel active la route
 * /admin/ephemeride ; le callback est le contrôle admin du site hôte.
 * ======================================================================= */

require __DIR__ . '/plugins/camidev-ephemeride/integration.php';
camidev_ephemeride_integrer(static function (): bool {
    // Contrôle du site hôte : exiger un utilisateur administrateur
    // authentifié. Exemples à adapter :
    //
    //   return !empty($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin';
    //
    //   if (empty($_SESSION['admin'])) { header('Location: /connexion'); exit; }
    //   return true;
    //
    return votreControleAdmin();
});

/* ==========================================================================
 * BLOC 2 — <head> du gabarit du site
 * Feuille de style : copier camidev-ephemeride/public/camidev-ephemeride.css
 * dans les assets publics du site, puis lier la copie.
 * ======================================================================= */
?>
<link rel="stylesheet" href="/assets/css/camidev-ephemeride.css">
<?php

/* ==========================================================================
 * BLOC 3 — gabarit du site, là où le widget doit apparaître
 * La position affichée dépend du réglage « Emplacement » de l'administration
 * (header, sidebar ou footer). Le test function_exists rend l'appel
 * tolérant : si le BLOC 1 a été écrasé par une mise à jour du site, le
 * widget disparaît sans erreur fatale. Un seul emplacement affiche du HTML.
 * ======================================================================= */
?>
<?= function_exists('camidev_ephemeride') ? camidev_ephemeride()->afficherPour('header') : '' ?>
<?= function_exists('camidev_ephemeride') ? camidev_ephemeride()->afficherPour('sidebar') : '' ?>
<?= function_exists('camidev_ephemeride') ? camidev_ephemeride()->afficherPour('footer') : '' ?>
<?php

/* ==========================================================================
 * BLOC 4 — optionnel : entrée de menu dans l'administration du site
 * Ajouter un lien « Éphéméride » vers l'URL /admin/ephemeride selon le
 * mécanisme de menus du site hôte. Aucun lien n'est créé automatiquement.
 * ======================================================================= */

/* ==========================================================================
 * BLOC 5 — site SANS contrôleur frontal (non-MVC), optionnel
 * La route /admin/ephemeride suppose que la requête atteigne le fichier
 * commun qui charge integration.php. Sur un site où chaque page est un
 * .php séparé sans réécriture d'URL, cette URL retournerait 404 avant
 * d'exécuter PHP. Alternative universelle : un fichier RÉEL dont l'URL
 * est joignable directement — créer site/public/admin/ephemeride.php
 * (l'URL devient /admin/ephemeride.php) avec ce contenu :
 * ======================================================================= */

// Contenu de site/public/admin/ephemeride.php :
$camidevEphemerideAdminAutorise = static function (): bool {
    return votreControleAdmin(); // même contrôle admin que le BLOC 1
};
require dirname(__DIR__, 2) . '/plugins/camidev-ephemeride/public/admin.php';
