# CamiDev Éphéméride

Plugin PHP autonome CamiDev pour afficher l'éphéméride du jour. Aucune
base SQL ni framework requis. Version actuelle : **0.2.0** (voir `VERSION`,
`src/Version.php`, `CHANGELOG.md` ; les trois sont à mettre à jour ensemble).
Nom conseillé pour le dépôt GitHub : `camidev-ephemeride`.

## Auteur

Ce plugin est développé par **Camille F.**, sous le nom **CamiDev**.

## Prérequis et fichiers

- PHP 8.2+ avec `calendar`, `intl` et `json`, permission d'écriture sur
  `data/` pour l'administration.
- `data/jours.json` contient **365 entrées** prêtes à l'emploi.
  L'entrée du 29 février est à compléter dans l'administration ; la
  couleur du temps est calculée même lorsque le jour n'a pas de saint.
- **Seul `public/` doit être servi par le serveur web.** Garder `data/`,
  `src/`, `tools/` et `bootstrap.php` hors du DocumentRoot. Si ce n'est
  pas possible, bloquer impérativement l'accès HTTP à ces dossiers ;
  `data/.htaccess` protège le dossier sous Apache, pas sous Nginx.
- Ne pas écraser `data/jours.json` ni `data/parametres.json` lors des
  mises à jour : ils sont modifiés par l'administration. Les sauvegarder.

## Intégration à un site PHP

Placer le plugin où le PHP du site peut y accéder. Dans le `head` du
gabarit, lier `public/camidev-ephemeride.css` à l'URL sous laquelle ce fichier
statique est servi. Initialiser le plugin une fois par requête :

```php
<?php $ephemeride = require '/chemin/vers/Ephemeride_Plugin/bootstrap.php'; ?>
```

Placer ensuite dans les zones du gabarit du site (celles qui existent) :

```php
<!-- dans l'en-tête du site -->
<?= $ephemeride->afficherPour('header') ?>
<!-- dans la barre latérale, si elle existe -->
<?= $ephemeride->afficherPour('sidebar') ?>
<!-- dans le pied de page -->
<?= $ephemeride->afficherPour('footer') ?>
```

Un seul de ces appels renvoie du HTML : celui correspondant à
`position` dans l'administration. **Par défaut : `header`** (également
dans l'aperçu livré `public/index.php`). Pour un placement entièrement
manuel sans choix de position, utiliser `$ephemeride->afficher()`.
Un site hôte doit appeler explicitement la méthode dans son gabarit :
aucun plugin PHP ne peut s'insérer automatiquement dans un site inconnu
sans point d'intégration.

La sortie affiche date française, saint, fête fixe ou mobile si présente
et couleur calculée (priorité : couleur éditoriale > fête
mobile > martyr > couleur du temps). Le commentaire est échappé comme
texte ; le balisage CSS est préfixé `camidev-ephem-`. L'API métier est disponible
dans `CamiDev\Ephemeride\Ephemeride` (`duJour`, `mois`, `tous`, `updateJour`,
`updateMois`, `saintDuJour`) et `CamiDev\Ephemeride\Liturgie`
(`couleurDuJour`, `couleurTemps`, `feteDuJour`).

Pour afficher une date précise (test ou prévisualisation) :

```php
echo $ephemeride->afficher(new DateTimeImmutable('2026-12-25', new DateTimeZone('Europe/Paris')));
```

## Administration

L'interface indépendante est `public/admin.php`. Elle est **désactivée
par défaut** : avant de l'exposer, définir une variable d'environnement
`CAMIDEV_EPHEMERIDE_ADMIN_PASSWORD_HASH` contenant un hash créé avec
`password_hash()` (jamais le mot de passe en clair). Par exemple :

```sh
php -r "echo password_hash('UN_MOT_DE_PASSE_FORT', PASSWORD_DEFAULT), PHP_EOL;"
```

Configurer ensuite la variable dans l'environnement PHP du serveur,
servir `public/admin.php` exclusivement en HTTPS, puis s'y connecter.
La page gère un login indépendant, CSRF, limitation des tentatives par
session, édition des jours par mois et réglages d'affichage/fuseau/
emplacement (`header`, `sidebar`, `footer`).
Elle ne crée aucun compte et n'envoie aucun secret par e-mail.

Si le site a déjà un contrôle d'accès **personnel/admin**, il peut
inclure `public/admin.php` depuis une route protégée en définissant
auparavant `$camidevEphemerideAdminAutorise` comme callable retournant `true`
uniquement pour un administrateur authentifié. Protéger aussi l'URL
directe de `public/admin.php` : sinon elle reste accessible hors route
si la variable d'environnement du mot de passe est définie.

## Données du calendrier et import optionnel

Le calendrier est fourni dans `data/jours.json` : **aucun import n'est
nécessaire** pour utiliser le plugin. Les jours peuvent être modifiés
dans l'administration.

Si vous disposez déjà d'un export phpMyAdmin d'une table `ephemeride`
avec les champs indiqués ci-dessous, un outil de conversion est
également disponible. Il fonctionne **uniquement si le fichier JSON
est vide** et refuse d'écraser les données livrées ou vos modifications :

```sh
php tools/import-sql.php "/chemin/vers/ephemeride.sql"
```

Le fichier JSON reprend `mois`, `jour`, `saint`, `commentaire`,
`est_fete`, `est_sainte`, `solennite`, `couleur`, `est_martyr`.
Les identifiants SQL et horodatages ne sont pas nécessaires à l'API.
L'écriture d'un mois est validée avant modification et effectuée en
une seule opération sous verrou local.

**À relire éditorialement avant publication** : les données fournies contiennent
des commentaires qui associent des fêtes *mobiles* à des dates fixes
(ex. « Jeudi saint » en mars). Ils peuvent devenir faux les années
suivantes. Le calcul intrinsèque traite les fêtes mobiles ; corriger
ou retirer ces mentions figées via l'administration si nécessaire.

## Versionnement

Le dossier est un dépôt Git local séparé ; `VERSION` est le numéro
lisible par un intégrateur, `Version::NUMBER` est exposé au code et
`CHANGELOG.md` note les changements. Utiliser [SemVer](https://semver.org/)
(`MAJEUR.MINEUR.CORRECTIF`) et des tags Git (`v0.2.0`, etc.). Les
versions `0.x` restent expérimentales ; passer à `1.0.0` après
validation sur un site hôte. Dépôt :
`https://github.com/CamilleF91/camidev-ephemeride`.

Les docblocks des classes et points d'entrée indiquent `@author Camille F. (CamiDev)`
et `@since` (version d'introduction). `@date` n'est pas un tag PHPDoc
standard : les dates de publication sont dans `CHANGELOG.md`, et
l'historique Git conserve les dates des modifications.
