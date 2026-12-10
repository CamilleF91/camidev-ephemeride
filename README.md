# CamiDev Éphéméride

Plugin PHP autonome CamiDev pour afficher l'éphéméride du jour. Aucune
base SQL ni framework requis. Version actuelle : **0.3.2** (voir
`camidev-ephemeride/VERSION`, `camidev-ephemeride/src/Version.php` et
`camidev-ephemeride/CHANGELOG.md` ; les trois sont à mettre à jour ensemble).
Nom conseillé pour le dépôt GitHub : `camidev-ephemeride`.

Dans ce guide, `camidev-ephemeride/` désigne le dossier racine du plugin
une fois installé (par exemple `site/plugins/camidev-ephemeride/`), et
non un sous-dossier à créer à l'intérieur du dépôt.

## Auteur

Ce plugin est développé par **Camille F.**, sous le nom **CamiDev**.

## Prérequis et fichiers

- PHP 8.2+ avec `calendar`, `intl` et `json`, permission d'écriture sur
  `camidev-ephemeride/data/` pour l'administration.
- `camidev-ephemeride/data/jours.json` contient **365 entrées** prêtes à l'emploi.
  L'entrée du 29 février est à compléter dans l'administration ; la
  couleur du temps est calculée même lorsque le jour n'a pas de saint.
- **Ne jamais fusionner les dossiers du plugin avec ceux du site hôte.**
  Garder les fichiers déployés dans `camidev-ephemeride/` hors du
  DocumentRoot ; si le plugin est servi de façon autonome, seul son
  propre `camidev-ephemeride/public/` doit être exposé.
  Si ce n'est pas possible, bloquer l'accès HTTP à
  `camidev-ephemeride/data/`, `camidev-ephemeride/src/`,
  `camidev-ephemeride/tools/` et `camidev-ephemeride/bootstrap.php` ;
  `camidev-ephemeride/data/.htaccess` ne protège que sous Apache.
- Ne pas écraser `camidev-ephemeride/data/jours.json` ni
  `camidev-ephemeride/data/parametres.json` lors des mises à jour :
  ils sont modifiés par l'administration. Les sauvegarder.

## Installation en bref

1. Vérifier que le site hôte utilise PHP 8.2+ avec `calendar`, `intl` et `json`.
2. Transférer les fichiers listés ci-dessous dans un dossier de plugin
   privé, sans fusionner `camidev-ephemeride/data/` et
   `camidev-ephemeride/public/` avec les dossiers du site.
3. Définir `SITE_PLUGINS_DIR` une fois dans l'amorçage du site hôte, avant
   le rendu des vues ; la constante désigne un **chemin disque**, pas une URL.
4. Copier le CSS du plugin dans les assets publics et ajouter son lien
   dans le `<head>` du site.
5. Charger `camidev-ephemeride/bootstrap.php` avec cette constante,
   puis afficher le résultat de `afficherPour('header')` avec `echo`
   ou `<?= ... ?>`.
6. Pour corriger le calendrier, rendre `camidev-ephemeride/data/`
   inscriptible par PHP et activer l'admin depuis l'amorçage du site
   avec son propre contrôle d'accès. Aucun contrôleur ni route GET/POST
   supplémentaires ne sont nécessaires. Ajouter un lien au menu admin
   si le site en possède un.
7. Vérifier la page publique, le chargement du CSS et l'accès admin ;
   sauvegarder les JSON avant toute mise à jour ou correction.

Les exemples de chemins, les fichiers exacts à transférer et les deux
modes d'authentification admin sont détaillés dans les sections suivantes.
Aucune base SQL n'est requise.

## Intégration à un site PHP

Exemple si **le DocumentRoot du site hôte est `site/public/`** :

```text
site/
  bootstrap.php                  <- amorçage du site hôte (exemple)
  plugins/
    camidev-ephemeride/           <- fichiers nécessaires, hors accès web
      bootstrap.php
      data/                        <- jours.json et parametres.json
      src/
      public/
        admin.php                  <- administration via une route protégée
  public/                         <- DocumentRoot du site hôte
    assets/
      camidev-ephemeride.css      <- copie de la feuille du plugin
```

**À transférer dans `site/plugins/camidev-ephemeride/` pour afficher et
administrer le calendrier (chemins de la liste relatifs à ce dossier) :**

```text
bootstrap.php
src/Ephemeride.php
src/Fichier.php
src/Liturgie.php
src/Plugin.php
src/Version.php
data/jours.json
data/parametres.json
public/admin.php
```

**À transférer séparément dans les assets publics du site :**
`camidev-ephemeride/public/camidev-ephemeride.css` du dépôt, sous
l'URL choisie par le site (ici `site/public/assets/camidev-ephemeride.css`).
Le CSS n'est pas chargé automatiquement par le plugin.

`camidev-ephemeride/public/admin.php` est à conserver pour corriger
chaque année les contenus du calendrier. Il reste dans le dossier privé
du plugin. Le processus PHP doit pouvoir écrire dans
`camidev-ephemeride/data/` (fichiers JSON, verrous et fichiers
temporaires). Sauvegarder les deux JSON avant toute mise à jour du plugin.
`camidev-ephemeride/data/.htaccess` n'est utile que si
`camidev-ephemeride/data/` se retrouve exposé par
Apache, ce qui est déconseillé.

**Ne pas transférer pour cet usage :** `camidev-ephemeride/public/index.php`
(simple aperçu), `camidev-ephemeride/tools/import-sql.php` (import CLI
inutile avec le calendrier fourni), `camidev-ephemeride/tests/`,
`camidev-ephemeride/README.md`, `camidev-ephemeride/CHANGELOG.md`,
`camidev-ephemeride/VERSION`, `camidev-ephemeride/.gitignore` et
`camidev-ephemeride/.git/` du dépôt.
Ces fichiers restent dans le dépôt de développement ;
`camidev-ephemeride/src/Version.php` est nécessaire, mais
`camidev-ephemeride/VERSION` ne l'est pas à l'exécution.

Dans le dépôt du plugin, `camidev-ephemeride/public/` et
`camidev-ephemeride/data/` ne remplacent jamais les dossiers homonymes
du site. Ne copier vers le dossier public du site que la feuille
`camidev-ephemeride/public/camidev-ephemeride.css` du dépôt.
Dans le `head` du gabarit hôte, lier cette copie :

```html
<link rel="stylesheet" href="/assets/camidev-ephemeride.css">
```

Avant d'appeler le plugin, définir **une seule fois** le chemin disque du
dossier `plugins/` dans l'amorçage ou la configuration du site hôte
(ici, dans `site/bootstrap.php`, chargé avant les vues) :

```php
define('SITE_PLUGINS_DIR', __DIR__ . '/plugins');
```

`__DIR__` désigne le dossier du fichier qui contient cette définition.
Si `plugins/` se trouve **à côté** de `site/` plutôt que dedans, utiliser
`dirname(__DIR__) . '/plugins'` depuis ce même fichier. Adapter ce chemin
à l'arborescence réelle : ce n'est pas une URL. La constante doit être
définie avant de rendre le gabarit ; ne pas la redéfinir dans chaque vue.

Dans le gabarit, charger le plugin une fois par requête à l'aide de
cette constante :

```php
<?php $ephemeride = require SITE_PLUGINS_DIR . '/camidev-ephemeride/bootstrap.php'; ?>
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
dans l'aperçu livré `camidev-ephemeride/public/index.php`). Pour un
placement entièrement manuel sans choix de position, utiliser
`$ephemeride->afficher()`.
L'affichage `header` se resserre sur mobile (écrans de 640 px ou moins) ;
les informations restent visibles et les autres positions ne changent pas.
Ces méthodes retournent une chaîne : `<?= ... ?>` l'affiche (ou utiliser
`echo` dans un bloc PHP) ; un appel sans affichage laisse la zone vide.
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

`camidev-ephemeride/public/admin.php` permet de corriger les jours et
fêtes qui changent d'une année à l'autre. Dans le `bootstrap.php` du
site hôte, **après sa session et avant toute sortie HTML**, activer
l'accès avec un seul appel. Exemple pour un hôte utilisant
`votreControleAdmin()` :

```php
(require SITE_PLUGINS_DIR . '/camidev-ephemeride/bootstrap.php')
    ->servirAdministration('/admin/ephemeride', static function (): bool {
        votreControleAdmin();
        return true;
    });
```

Adapter le callback à l'authentification du site hôte : il doit
retourner `true` **seulement après** avoir vérifié que l'utilisateur
est administrateur. Un refus renvoie HTTP 403 ; `votreControleAdmin()` peut
également rediriger vers la connexion du site. Le plugin intercepte
uniquement `/admin/ephemeride` (GET et POST), puis laisse les autres
requêtes au routeur du site. Il n'est pas nécessaire de créer un
contrôleur ou des routes dans le site hôte. Pour afficher un lien dans
le menu admin, ajouter « Éphéméride » vers `/admin/ephemeride` dans
la configuration du menu du site : un plugin autonome ne peut pas
deviner cette structure.

Le fichier privé du plugin ne doit pas être accessible directement
par une URL publique. La page gère ses propres en-têtes et son HTML,
sans utiliser le gabarit admin du site hôte.

Sans authentification admin fournie par le site hôte, l'interface est
**désactivée par défaut**. Pour la servir de façon autonome, définir
`CAMIDEV_EPHEMERIDE_ADMIN_PASSWORD_HASH` dans l'environnement PHP avec
un hash créé par `password_hash()` (jamais le mot de passe en clair) :

```sh
php -r "echo password_hash('UN_MOT_DE_PASSE_FORT', PASSWORD_DEFAULT), PHP_EOL;"
```

Servir cette page exclusivement en HTTPS, puis s'y connecter.
La page gère alors un login indépendant, CSRF, limitation des tentatives par
session, édition des jours par mois et réglages d'affichage/fuseau/
emplacement (`header`, `sidebar`, `footer`).
Elle ne crée aucun compte et n'envoie aucun secret par e-mail.
Si une URL directe est exposée, elle doit aussi rester protégée :
ne pas permettre de contourner l'authentification du site hôte.

## Données du calendrier et import optionnel

Le calendrier est fourni dans `camidev-ephemeride/data/jours.json` :
**aucun import n'est nécessaire** pour utiliser le plugin. Les jours
peuvent être modifiés dans l'administration.

Si vous disposez déjà d'un export phpMyAdmin d'une table `ephemeride`
avec les champs indiqués ci-dessous, un outil de conversion est
également disponible. Il fonctionne **uniquement si le fichier JSON
est vide** et refuse d'écraser les données livrées ou vos modifications :

```sh
php /chemin/vers/camidev-ephemeride/tools/import-sql.php "/chemin/vers/ephemeride.sql"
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

Le dossier `camidev-ephemeride/` est un dépôt Git séparé ;
`camidev-ephemeride/VERSION` est le numéro lisible par un intégrateur,
`Version::NUMBER` est exposé au code et
`camidev-ephemeride/CHANGELOG.md` note les changements. Utiliser
[SemVer](https://semver.org/) (`MAJEUR.MINEUR.CORRECTIF`) et des tags
Git (`v0.3.2`, etc.). Les
versions `0.x` restent expérimentales ; passer à `1.0.0` après
validation sur un site hôte. Dépôt :
`https://github.com/CamilleF91/camidev-ephemeride`.

Les docblocks des classes et points d'entrée indiquent `@author Camille F. (CamiDev)`
et `@since` (version d'introduction). `@date` n'est pas un tag PHPDoc
standard : les dates de publication sont dans
`camidev-ephemeride/CHANGELOG.md`, et
l'historique Git conserve les dates des modifications.
