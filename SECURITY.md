# Politique de sécurité

## Versions maintenues

| Version | Maintenue        |
| ------- | ---------------- |
| 0.3.x   | :white_check_mark: |
| < 0.3   | :x:              |

Pendant la phase `0.x`, seule la dernière version publiée reçoit des
correctifs de sécurité. À partir de `1.0.0`, la dernière ligne
`MAJEUR.MINEUR` sera maintenue.

## Signaler une vulnérabilité

**Ne pas ouvrir d'issue publique pour une faille de sécurité.**

Utiliser le signalement privé de GitHub :
onglet **Security → Advisories → Report a vulnerability** du dépôt
(l'option *Private vulnerability reporting* doit être activée dans les
paramètres du dépôt par le mainteneur).

Une réponse est donnée sous 7 jours au mieux. Si la faille est confirmée,
un correctif est publié avec une nouvelle version taguée, une entrée
`SÉCURITÉ` dans `CHANGELOG.md`, puis l'avis de sécurité est rendu public
une fois le correctif disponible.
