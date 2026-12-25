# Module Messagerie v3 (MabDJULU 1.3)

Paquet Composer `mabdjulu/mabjulu-messagerie` : messagerie collaborative de
type Slack pour MabDJULU 1.3, construite avec Bootstrap 5, HTMX, CSS et
JavaScript sans build (aucun npm, aucun bundler).

## Prérequis

- MabDJULU 1.3 (`^1.3`)
- PHP 8.2 ou plus récent
- `mabdjulu/module-kit` `^2.0` (installé automatiquement avec le paquet)

## Installation

```bash
composer require mabdjulu/mabjulu-messagerie
php mabika module:check
php mabika module:install messagerie
php mabika module:migrate messagerie
```

Le paquet est détecté automatiquement par MabDJULU (type `mabdjulu-module`).
Aucune entrée n'est nécessaire dans `app/Modules.php`.

Pour développer avec un clone local du paquet :

```bash
composer config repositories.mabjulu-messagerie path ../mabdjulu-mabjulu-messagerie
composer require mabdjulu/mabjulu-messagerie
```

Route principale : `/messagerie/index`. Le menu affiche « Messagerie » pour les
utilisateurs connectés.

## Fonctionnalités

- **Canaux publics** : visibles et rejoignables par tous les utilisateurs connectés.
- **Groupes privés** : accessibles uniquement aux membres invités à la création.
- **Messages directs** : conversation privée à deux, réutilisée si elle existe.
- **Messages en temps réel** : envoi et rafraîchissement par HTMX (fragment de
  liste, sans rechargement complet).
- **Partage de fichiers** : pièces jointes stockées dans
  `writable/modules/messagerie/fichiers/`, 5 Mo maximum, extensions en liste
  blanche, téléchargement contrôlé par appartenance au salon.
- **E-mails** :
  - bouton « E-mail » sur un message pour préremplir et envoyer un e-mail ;
  - case « Notifier les membres par e-mail » à l'envoi d'un message.
  - Transport par défaut : fichier `.eml` dans
    `writable/modules/messagerie/mails/` (développement, tests).
  - Transport PHP `mail()` : `MESSAGERIE_MAIL_TRANSPORT=mail` dans `.env`.
  - Expéditeur : `MESSAGERIE_MAIL_DE` (défaut `no-reply@universite-sup.local`).
- **Émoticônes** : sélecteur dans la zone de saisie, insère l'emoji à la position
  du curseur.
- **Stickers** : douze stickers (Bravo, Merci, D'accord, Rire, Cœur, Fête, Feu,
  Idée, Fier, Urgence, Pause café, Sourire) envoyés en un clic.
- **Messages non lus** : compteurs par salon dans la barre latérale.
- **Suppression** : l'auteur ou un administrateur peut supprimer un message et
  ses pièces jointes.
- **Interface bilingue** : dictionnaire FR/EN (`messagerie_*`).

## Tables créées (migration `CreateMessagerieTables`)

| Table | Rôle |
|---|---|
| `messagerie_salons` | canaux publics, groupes privés, conversations directes |
| `messagerie_membres` | appartenance, rôle, dernier message lu |
| `messagerie_messages` | messages texte, stickers et fichiers |
| `messagerie_fichiers` | pièces jointes (nom d'origine, nom stocké, type, taille) |

## Contenu du paquet

| Élément | Chemin |
|---|---|
| Manifeste | `composer.json` (`extra.mabdjulu.module`) |
| Contrôleur | `src/Controllers/Messagerie.php` |
| Modèles | `src/Models/Salon.php`, `Message.php`, `Fichier.php`, `Utilisateur.php` |
| Services | `src/Services/StockageFichiers.php`, `Mailer.php` |
| Vues | `views/index_vue.php`, `messages_vue.php`, `email_resultat_vue.php` |
| Assets | `assets/css/messagerie.css`, `assets/js/messagerie.js` |
| Dictionnaire | `dictionnaire.php` (clés `messagerie_*`, FR et EN) |
| Migration | `migrations/CreateMessagerieTables.php` |
| Documentation | `README.md` (FR), `README.en.md` (EN) |

## Tests

La suite de tests vit dans l'application hôte MabDJULU, car le module utilise
son contrôleur de base, `MyQueryPerso3` et le système de migrations du
framework : `tests/MessagerieModuleTest.php` (modèles, stockage, e-mails) et
`tests/ModulesTest.php` (découverte, dictionnaire, vues, assets, migration du
paquet installé dans `vendor/mabdjulu/mabjulu-messagerie`).

## Règles respectées

- Aucun fichier du CORE n'est modifié par le module.
- Jeton CSRF dans chaque formulaire mutant (`le__csrf`) et en-tête
  `X-CSRF-Token` pour HTMX.
- Segments d'URL, jamais de query string.
- Query Builder `MyQueryPerso3` ; SQL libre uniquement pour les jointures,
  toujours avec paramètres liés.
- Aucun fichier utilisateur n'est servi sans contrôle d'accès.

## Désinstallation

```bash
php mabika module:remove messagerie
composer remove mabdjulu/mabjulu-messagerie
```
