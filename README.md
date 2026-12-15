# CamiDev Éphéméride

[![Tests](https://github.com/CamilleF91/camidev-ephemeride/actions/workflows/tests.yml/badge.svg)](https://github.com/CamilleF91/camidev-ephemeride/actions/workflows/tests.yml)

Plugin PHP autonome CamiDev pour afficher l'éphéméride du jour. Aucune base SQL ni framework requis. Version actuelle : **0.5.0** (voir `camidev-ephemeride/VERSION`, `camidev-ephemeride/src/Version.php` et `camidev-ephemeride/CHANGELOG.md` ; les trois sont à mettre à jour ensemble). Nom conseillé pour le dépôt GitHub : `camidev-ephemeride`.

Dans ce guide, `camidev-ephemeride/` désigne le dossier racine du plugin une fois installé (par exemple `site/plugins/camidev-ephemeride/`), et non un sous-dossier à créer à l'intérieur du dépôt.

## Auteur

Ce plugin est développé par **Camille F.**, sous le nom **CamiDev**.

## Licence

Distribué sous licence **MIT** : voir `camidev-ephemeride/LICENSE`.

## Prérequis et fichiers

- PHP 8.2+ avec `calendar`, `intl` et `json`, permission d'écriture sur `camidev-ephemeride/data/` pour l'administration.
- `camidev-ephemeride/data/jours.json` contient **365 entrées** prêtes à l'emploi. L'entrée du 29 février est à compléter dans l'administration ; la couleur du temps est calculée même lorsque le jour n'a pas de saint.
- **Ne jamais fusionner les dossiers du plugin avec ceux du site hôte.** Garder les fichiers déployés dans `camidev-ephemeride/` hors du DocumentRoot ; si le plugin est servi de façon autonome, seul son propre `camidev-ephemeride/public/` doit être exposé. Si ce n'est pas possible, bloquer l'accès HTTP à `camidev-ephemeride/data/`, `camidev-ephemeride/src/`, `camidev-ephemeride/tools/` et `camidev-ephemeride/bootstrap.php` ; `camidev-ephemeride/data/.htaccess` ne protège que sous Apache.
- Ne pas écraser `camidev-ephemeride/data/jours.json` ni `camidev-ephemeride/data/parametres.json` lors des mises à jour : ils sont modifiés par l'administration. Les sauvegarder.

## Installation en bref

1. Vérifier que le site hôte utilise PHP 8.2+ avec `calendar`, `intl` et `json`.
2. Transférer les fichiers listés ci-dessous dans un dossier de plugin privé, sans fusionner `camidev-ephemeride/data/` et `camidev-ephemeride/public/` avec les dossiers du site.
3. Coller à la fin de l'amorçage du site hôte (**après la session, avant le routeur**) les deux lignes du BLOC 1 de `camidev-ephemeride/integration-extrait.php` : `require .../integration.php` puis `camidev_ephemeride_integrer(votreControleAdmin)`.
4. Copier le CSS du plugin dans les assets publics et ajouter son lien dans le `<head>` du site.
5. Dans le gabarit, afficher `camidev_ephemeride()->afficherPour('header')` sous sa forme tolérante (BLOC 3 de l'extrait) ; rendre `camidev-ephemeride/data/` inscriptible par PHP. Aucun contrôleur ni route GET/POST supplémentaire n'est nécessaire.
6. Vérifier la page publique, le CSS, l'URL `/admin/ephemeride` et le panneau « Intégration » en bas de l'administration ; sauvegarder les JSON avant toute mise à jour ou correction.

Les exemples de chemins, les fichiers exacts à transférer et les deux modes d'authentification admin sont détaillés dans les sections suivantes. Aucune base SQL n'est requise.

## Intégration à un site PHP

Exemple si **le DocumentRoot du site hôte est `site/public/`** — en vert, la zone accessible par le Web ; en rouge, ce qui doit rester privé :

```mermaid
flowchart TB
    subgraph S["site /"]
        BOOT["bootstrap.php"]
        subgraph P["plugins /"]
            subgraph E["camidev-ephemeride / (fichiers nécessaires)"]
                BS["bootstrap.php"]
                INT["integration.php"]
                DAT["data /"]
                SRC["src /"]
                subgraph PUB1["public / (plugin)"]
                    ADM["admin.php"]
                end
            end
        end
        subgraph DOC["public / (DocumentRoot du site)"]
            subgraph ASS["assets / css /"]
                CSS["camidev-ephemeride.css"]
            end
        end
    end
    classDef prive fill:#fdecec,stroke:#b04a4a,color:#5a2323;
    classDef web fill:#e6f2e6,stroke:#4a7a4a,color:#1f441f;
    class BOOT,P,E,BS,INT,DAT,SRC,PUB1,ADM prive;
    class DOC,ASS,CSS web;
```

Le `bootstrap.php` du site charge `integration.php` (qui déduit `SITE_PLUGINS_DIR` lui-même) puis `camidev_ephemeride_integrer()` active l'administration ; `data/` contient `jours.json` et `parametres.json` ; `admin.php` est chargé par le bootstrap du site, pas par une URL ; `camidev-ephemeride.css` est la copie de la feuille du plugin, liée dans le `head` du gabarit.

Parcours d'une requête une fois le bloc d'intégration placé dans `site/bootstrap.php` :

```mermaid
flowchart TD
    R["Requête HTTP"] --> B["site/bootstrap.php<br/>require integration.php<br/>+ camidev_ephemeride_integrer(callback)"]
    B --> Q{"URL = /admin/ephemeride ?"}
    Q -- "oui" --> A{"callback : administrateur ?"}
    A -- "non" --> X["HTTP 403 ou redirection vers la connexion"]
    A -- "oui" --> AD["camidev-ephemeride/public/admin.php<br/>(page autonome, GET et POST)"]
    Q -- "non" --> RT["Routeur du site hôte"]
    RT --> L["Gabarit : camidev_ephemeride()<br/>-> afficherPour(position)"]
    L --> W["Widget HTML dans la page"]
    L -.-> C["assets/css/camidev-ephemeride.css<br/>(lié dans le head)"]
```

**À transférer dans `site/plugins/camidev-ephemeride/` pour afficher et administrer le calendrier (chemins de la liste relatifs à ce dossier) :**

```text
bootstrap.php
integration.php
integration-extrait.php
src/Ephemeride.php
src/Fichier.php
src/Liturgie.php
src/Plugin.php
src/Version.php
data/jours.json
data/parametres.json
public/admin.php
```

**À transférer séparément dans les assets publics du site :** `camidev-ephemeride/public/camidev-ephemeride.css` du dépôt, sous l'URL choisie par le site (ici `site/public/assets/css/camidev-ephemeride.css`). Le CSS n'est pas chargé automatiquement par le plugin.

`camidev-ephemeride/public/admin.php` est à conserver pour corriger chaque année les contenus du calendrier. Il reste dans le dossier privé du plugin. Le processus PHP doit pouvoir écrire dans `camidev-ephemeride/data/` (fichiers JSON, verrous et fichiers temporaires). Sauvegarder les deux JSON avant toute mise à jour du plugin. `camidev-ephemeride/data/.htaccess` n'est utile que si `camidev-ephemeride/data/` se retrouve exposé par Apache, ce qui est déconseillé.

Le dossier `camidev-ephemeride/data/` accumule aussi des fichiers d'exécution créés automatiquement : `*.lock` (verrou `flock` posé à la première écriture de chaque JSON — vide, recréé si supprimé, sans importance tant qu'aucun enregistrement n'est en cours), `.camidev-ephem-*` (temporaires d'écriture atomique — un reste éventuel peut être effacé) et `maj-disponible.json` (cache du contrôle de nouvelle version). Aucun n'est livré avec le plugin ni ne doit être sauvegardé.

**Ne pas transférer pour cet usage :** `camidev-ephemeride/public/index.php` (simple aperçu), `camidev-ephemeride/tools/import-sql.php` (import CLI inutile avec le calendrier fourni), `camidev-ephemeride/tests/`, `camidev-ephemeride/README.md`, `camidev-ephemeride/CHANGELOG.md`, `camidev-ephemeride/LICENSE`, `camidev-ephemeride/SECURITY.md`, `camidev-ephemeride/VERSION`, `camidev-ephemeride/composer.json` (métadonnées Packagist, inutile sans Composer), `camidev-ephemeride/.gitignore` et `camidev-ephemeride/.git/` du dépôt. Ces fichiers restent dans le dépôt de développement ; `camidev-ephemeride/src/Version.php` est nécessaire, mais `camidev-ephemeride/VERSION` ne l'est pas à l'exécution.

Dans le dépôt du plugin, `camidev-ephemeride/public/` et `camidev-ephemeride/data/` ne remplacent jamais les dossiers homonymes du site. Ne copier vers le dossier public du site que la feuille `camidev-ephemeride/public/camidev-ephemeride.css` du dépôt. Dans le `head` du gabarit hôte, lier cette copie :

```html
<link rel="stylesheet" href="/assets/css/camidev-ephemeride.css">
```

### Configuration du bootstrap hôte

**À la fin de `site/bootstrap.php`, après l'ouverture de la session du site et avant le routeur et toute sortie HTML**, deux lignes suffisent — elles figurent aussi dans le BLOC 1 de `camidev-ephemeride/integration-extrait.php`, prêt à coller :

```php
require __DIR__ . '/plugins/camidev-ephemeride/integration.php';
camidev_ephemeride_integrer(static function (): bool {
    // Contrôle du site hôte : session + rôle administrateur.
    // Peut aussi rediriger vers la connexion ou stopper l'accès.
    return votreUtilisateurEstAdmin();
});
```

`integration.php` charge les classes du plugin et définit `SITE_PLUGINS_DIR` au dossier parent du plugin si l'hôte ne l'a pas déjà fait : rien à calculer à la main, seul le chemin du `require` est à adapter si `plugins/` n'est pas à côté du bootstrap. `camidev_ephemeride_integrer()` enregistre la route `/admin/ephemeride` (GET et POST) ; sans cet appel, l'URL n'existe pas et l'accès reste fermé par défaut. Les autres requêtes continuent vers le routeur du site ; il n'y a ni contrôleur ni route à créer. Le contrôle d'accès doit être effectué **avant** de retourner `true` : si le callback retourne `false`, l'accès est refusé (HTTP 403).

Variante manuelle toujours fonctionnelle : charger `camidev-ephemeride/bootstrap.php` puis appeler `servirAdministration('/admin/ephemeride', $callback)` — `integration.php` encapsule exactement cela.

`votreUtilisateurEstAdmin()` n'est pas une fonction du plugin : c'est un marqueur pour **votre** contrôle. Deux exemples à adapter à l'authentification du site hôte :

```php
// Vérification par session : renvoie true seulement pour un admin.
return !empty($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin';
```

```php
// Variante : rediriger vers la connexion du site au lieu de 403.
if (empty($_SESSION['admin'])) {
    header('Location: /connexion');
    exit;
}
return true;
```

Dans les gabarits du site, l'instance partagée est fournie par `camidev_ephemeride()` — définie par `integration.php`, sans nouveau `require`. L'appel tolérant du BLOC 3 de l'extrait évite toute erreur fatale si le bloc bootstrap venait à être écrasé par une mise à jour du site (le widget disparaît alors silencieusement) :

```php
<!-- dans l'en-tête du site -->
<?= function_exists('camidev_ephemeride') ? camidev_ephemeride()->afficherPour('header') : '' ?>
<!-- dans la barre latérale, si elle existe -->
<?= function_exists('camidev_ephemeride') ? camidev_ephemeride()->afficherPour('sidebar') : '' ?>
<!-- dans le pied de page -->
<?= function_exists('camidev_ephemeride') ? camidev_ephemeride()->afficherPour('footer') : '' ?>
```

Un seul de ces appels renvoie du HTML : celui correspondant à `position` dans l'administration. **Par défaut : `header`** (également dans l'aperçu livré `camidev-ephemeride/public/index.php`). Pour un placement entièrement manuel sans choix de position, utiliser `camidev_ephemeride()->afficher()`. L'affichage `header` se resserre sur mobile (écrans de 640 px ou moins) ; les informations restent visibles et les autres positions ne changent pas. Ces méthodes retournent une chaîne : `<?= ... ?>` l'affiche (ou utiliser `echo` dans un bloc PHP) ; un appel sans affichage laisse la zone vide. Un site hôte doit appeler explicitement la méthode dans son gabarit : aucun plugin PHP ne peut s'insérer automatiquement dans un site inconnu sans point d'intégration.

La sortie affiche date française, saint, fête fixe ou mobile si présente et couleur calculée (priorité : couleur éditoriale > fête mobile > martyr > couleur du temps). Le commentaire est échappé comme texte ; le balisage CSS est préfixé `camidev-ephem-`. L'API métier est disponible dans `CamiDev\Ephemeride\Ephemeride` (`duJour`, `mois`, `tous`, `updateJour`, `updateMois`, `saintDuJour`) et `CamiDev\Ephemeride\Liturgie` (`couleurDuJour`, `couleurTemps`, `feteDuJour`).

Le calcul liturgique est autonome et n'attend pas que l'administrateur saisisse chaque fête : la date de Pâques est déterminée par le comput (`easter_days`), et les fêtes qui en dépendent en sont déduites chaque année — Cendres, Rameaux, Jeudi/Vendredi/Samedi saints, Ascension, Pentecôte, Trinité, Fête-Dieu, Sacré-Cœur — auxquelles s'ajoutent Épiphanie et Christ-Roi calculés par dimanche, et les solennités fixes (Sainte Marie Mère de Dieu, Annonciation, Assomption, Nativité de la Vierge, Croix Glorieuse, Toussaint, Noël). La couleur du jour applique la priorité : saisie éditoriale dans le calendrier > octave de Pâques > fête mobile > Épiphanie/Christ-Roi > martyr (rouge) > couleur du temps, celle-ci donnant Carême et Avent en violet, le rose aux 3e et 4e dimanches respectifs (Laetare et Gaudete), le blanc du temps pascal et le vert du temps ordinaire.

Pour afficher une date précise (test ou prévisualisation) :

```php
echo camidev_ephemeride()->afficher(new DateTimeImmutable('2026-12-25', new DateTimeZone('Europe/Paris')));
```

### Réintégration après mise à jour du site hôte

Si une mise à jour du site écrase son `bootstrap.php` ou ses gabarits, les fragments d'intégration disparaissent avec eux — les fichiers du plugin, eux, restent intacts (`data/jours.json` et `data/parametres.json` compris : ils vivent dans `camidev-ephemeride/`, hors des dossiers du site). Signes : le widget n'apparaît plus — sans erreur, grâce aux appels tolérants — et `/admin/ephemeride` répond 404. Pour rétablir le service :

1. Re-copier le BLOC 1 de `camidev-ephemeride/integration-extrait.php` à la fin du nouveau `site/bootstrap.php` (après la session, avant le routeur).
2. Re-copier le `<link>` CSS (BLOC 2) et les appels `afficherPour` (BLOC 3) dans les gabarits concernés, s'ils ont aussi été remplacés.
3. Ouvrir `/admin/ephemeride` : le panneau « Intégration » en bas de page confirme l'état du plugin (PHP, extensions, `data/` inscriptible, calendrier chargé).

### Site sans contrôleur frontal (non-MVC)

Le plugin ne dépend d'aucun framework : le widget fonctionne sur tout site PHP — `require` de `integration.php` dans un fichier commun chargé à chaque page, puis `camidev_ephemeride()->afficherPour(...)` dans les gabarits. En revanche, la route `/admin/ephemeride` suppose que la requête atteigne ce fichier commun ; sur un site où chaque page est un `.php` séparé, sans réécriture d'URL, Apache retournerait 404 avant même d'exécuter PHP. Deux alternatives universelles :

- **Fichier réel à une URL réelle** (BLOC 5 de `integration-extrait.php`) : créer `site/public/admin/ephemeride.php`, qui définit le même callback d'accès et requiert `camidev-ephemeride/public/admin.php`. L'URL devient `/admin/ephemeride.php` — aucune réécriture, aucun routeur, aucun bootstrap commun requis.
- **Mode autonome** : `CAMIDEV_EPHEMERIDE_ADMIN_PASSWORD_HASH` (voir « Administration »), la page gérant alors son propre login.

## Administration

`camidev-ephemeride/public/admin.php` permet de corriger les jours et fêtes qui changent d'une année à l'autre. Après la configuration du bootstrap hôte ci-dessus, l'ouvrir à l'URL `/admin/ephemeride` du site avec un compte administrateur. Le callback vérifie les droits du site et peut rediriger un visiteur vers sa connexion. Aucun second mot de passe n'est nécessaire avec ce mode d'accès.

`/admin/ephemeride` est une **URL du site**, distincte du chemin disque `SITE_PLUGINS_DIR . '/camidev-ephemeride/public/admin.php'` : le plugin charge ce fichier lui-même. Pour proposer un lien dans le menu admin, ajouter « Éphéméride » vers cette URL dans la configuration du menu du site ; le lien n'apparaît pas automatiquement. Dans ce mode, le fichier du plugin doit rester privé et ne pas être accessible directement par HTTP. La page gère ses propres en-têtes et son HTML, sans utiliser le gabarit admin du site hôte. L'accès admin doit se faire en HTTPS.

Sans authentification admin fournie par le site hôte, l'interface est **désactivée par défaut**. Pour la servir de façon autonome, définir `CAMIDEV_EPHEMERIDE_ADMIN_PASSWORD_HASH` dans l'environnement PHP avec un hash créé par `password_hash()` (jamais le mot de passe en clair) :

```sh
php -r "echo password_hash('UN_MOT_DE_PASSE_FORT', PASSWORD_DEFAULT), PHP_EOL;"
```

Servir cette page exclusivement en HTTPS, puis s'y connecter. Ce mode autonome est distinct de `/admin/ephemeride` : la route du bootstrap hôte exige toujours son callback d'autorisation. La page gère alors un login indépendant, CSRF, limitation des tentatives par session, édition des jours par mois et réglages d'affichage/fuseau/emplacement (`header`, `sidebar`, `footer`). Elle ne crée aucun compte et n'envoie aucun secret par e-mail. Si une URL directe est exposée, elle doit aussi rester protégée : ne pas permettre de contourner l'authentification du site hôte.

Après installation, vérifier que l'URL admin refuse un visiteur non autorisé, qu'un administrateur peut parcourir les mois et, après avoir sauvegardé les deux JSON, qu'une correction est conservée après rechargement. Vérifier également que les fichiers privés du plugin ne sont pas accessibles directement par HTTP.

**Notification de nouvelle version.** À chaque visite de l'administration, le plugin compare sa version au fichier `VERSION` publié sur son dépôt GitHub et affiche un bandeau si une version plus récente existe. Ce contrôle (requête au plus une fois par jour, cache dans `camidev-ephemeride/data/maj-disponible.json`, échec silencieux, aucun appel pour les visiteurs) peut être désactivé via « Avertir des nouvelles versions » dans les paramètres.

## Données du calendrier et import optionnel

Le calendrier est fourni dans `camidev-ephemeride/data/jours.json` : **aucun import n'est nécessaire** pour utiliser le plugin. Les jours peuvent être modifiés dans l'administration.

Si vous disposez déjà d'un export phpMyAdmin d'une table `ephemeride` avec les champs indiqués ci-dessous, un outil de conversion est également disponible. Il fonctionne **uniquement si le fichier JSON est vide** et refuse d'écraser les données livrées ou vos modifications :

```sh
php /chemin/vers/camidev-ephemeride/tools/import-sql.php "/chemin/vers/ephemeride.sql"
```

Le fichier JSON reprend `mois`, `jour`, `saint`, `commentaire`, `est_fete`, `est_sainte`, `solennite`, `couleur`, `est_martyr`. Les identifiants SQL et horodatages ne sont pas nécessaires à l'API. L'écriture d'un mois est validée avant modification et effectuée en une seule opération sous verrou local.

**À relire éditorialement avant publication** : les données fournies contiennent des commentaires qui associent des fêtes *mobiles* à des dates fixes (ex. « Jeudi saint » en mars). Ils peuvent devenir faux les années suivantes. Le calcul intrinsèque traite les fêtes mobiles ; corriger ou retirer ces mentions figées via l'administration si nécessaire.

## Versionnement

Le dossier `camidev-ephemeride/` est un dépôt Git séparé ; `camidev-ephemeride/VERSION` est le numéro lisible par un intégrateur, `Version::NUMBER` est exposé au code et `camidev-ephemeride/CHANGELOG.md` note les changements. Utiliser [SemVer](https://semver.org/) (`MAJEUR.MINEUR.CORRECTIF`) et des tags Git (`v0.3.2`, etc.). Les versions `0.x` restent expérimentales ; passer à `1.0.0` après validation sur un site hôte. Dépôt : `https://github.com/CamilleF91/camidev-ephemeride`.

Les docblocks des classes et points d'entrée indiquent `@author Camille F. (CamiDev)` et `@since` (version d'introduction). `@date` n'est pas un tag PHPDoc standard : les dates de publication sont dans `camidev-ephemeride/CHANGELOG.md`, et l'historique Git conserve les dates des modifications.
