# Historique

## 0.5.0 - 2026-12-15

- Nouveau point d'intégration unique `integration.php` : une ligne à placer dans le bootstrap hôte, `SITE_PLUGINS_DIR` déduit automatiquement, instance partagée `camidev_ephemeride()` et activation de l'administration par `camidev_ephemeride_integrer()`.
- `integration-extrait.php` regroupe tous les fragments à recopier côté hôte après une mise à jour du site qui écrase ses fichiers.
- Panneau « Intégration » en pied de l'administration : état PHP, extensions, droits de `data/` et calendrier chargé.

## 0.4.1 - 2026-12-11

- Paramètres d'administration répartis en deux colonnes ; messages de confirmation masqués automatiquement après quelques secondes.

## 0.4.0 - 2026-12-11

- L'administration signale les nouvelles versions publiées sur le dépôt (comparaison quotidienne mise en cache, échec silencieux, case « Avertir des nouvelles versions » pour désactiver).

## 0.3.2 - 2026-12-10

- L'administration repère le jour en cours selon le fuseau configuré et souligne la ligne survolée ou active au clavier.

## 0.3.1 - 2026-12-10

- Administration plus lisible : onglets de mois adaptatifs, mois actif indiqué, champs et boutons harmonisés et focus clavier visible.

## 0.3.0 - 2026-12-10

- Activation de l'administration depuis le bootstrap du site hôte avec une seule méthode.
- La route GET/POST est prise en charge par le plugin ; le contrôle d'accès reste fourni par l'hôte.

## 0.2.1 - 2026-12-10

- Widget d'en-tête plus compact sur mobile, sans retirer les informations du jour.
- Barre latérale, pied de page et affichage manuel inchangés.

## 0.2.0 - 2026-12-09

- Marque CamiDev Éphéméride dans le widget, l'administration et la documentation.
- API renommée `CamiDev\Ephemeride`, CSS `camidev-ephem-` et feuille `camidev-ephemeride.css`.
- Configuration admin renommée `CAMIDEV_EPHEMERIDE_ADMIN_PASSWORD_HASH` ; les anciennes sessions ne sont pas reprises.

## 0.1.0 - 2026-12-09

- Première version autonome du plugin Éphéméride.
- Calendrier de 365 jours fourni dans un fichier JSON interne.
- Calcul des couleurs liturgiques, affichage intégrable (en-tête par défaut, barre latérale ou pied de page) et administration indépendante.
