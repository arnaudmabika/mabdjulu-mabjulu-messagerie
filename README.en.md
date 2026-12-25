# Messaging module v3 (MabDJULU 1.3)

Composer package `mabdjulu/mabjulu-messagerie`: Slack-like collaborative
messaging for MabDJULU 1.3, built with Bootstrap 5, HTMX, CSS and plain
JavaScript (no npm, no bundler).

## Requirements

- MabDJULU 1.3 (`^1.3`)
- PHP 8.2 or newer
- `mabdjulu/module-kit` `^2.0` (installed automatically with the package)

## Installation

```bash
composer require mabdjulu/mabjulu-messagerie
php mabika module:check
php mabika module:install messagerie
php mabika module:migrate messagerie
```

MabDJULU detects the package automatically (type `mabdjulu-module`). No entry is
needed in `app/Modules.php`.

To develop with a local clone of the package:

```bash
composer config repositories.mabjulu-messagerie path ../mabdjulu-mabjulu-messagerie
composer require mabdjulu/mabjulu-messagerie
```

Main route: `/messagerie/index`. The menu shows "Messaging" for signed-in users.

## Features

- **Public channels**: visible and joinable by every signed-in user.
- **Private groups**: only invited members can access them.
- **Direct messages**: private one-to-one conversation, reused when it exists.
- **Live messages**: HTMX sends and refreshes the message list fragment without
  a full page reload.
- **File sharing**: attachments stored in
  `writable/modules/messagerie/fichiers/`, 5 MB max, extension allow-list,
  download checked against channel membership.
- **E-mails**:
  - "E-mail" button on a message to prefill and send an e-mail;
  - "Notify members by e-mail" checkbox when sending a message.
  - Default transport: `.eml` file in `writable/modules/messagerie/mails/`
    (development, tests).
  - PHP `mail()` transport: `MESSAGERIE_MAIL_TRANSPORT=mail` in `.env`.
  - Sender: `MESSAGERIE_MAIL_DE` (default `no-reply@universite-sup.local`).
- **Emoticons**: picker in the composer, inserts the emoji at the cursor.
- **Stickers**: twelve stickers, sent with one click.
- **Unread messages**: per-channel counters in the sidebar.
- **Deletion**: the author or an administrator can delete a message and its
  attachments.
- **Bilingual interface**: FR/EN dictionary (`messagerie_*`).

## Tables created (migration `CreateMessagerieTables`)

| Table | Purpose |
|---|---|
| `messagerie_salons` | public channels, private groups, direct conversations |
| `messagerie_membres` | membership, role, last read message |
| `messagerie_messages` | text messages, stickers and files |
| `messagerie_fichiers` | attachments (original name, stored name, type, size) |

## Package contents

| Item | Path |
|---|---|
| Manifest | `composer.json` (`extra.mabdjulu.module`) |
| Controller | `src/Controllers/Messagerie.php` |
| Models | `src/Models/Salon.php`, `Message.php`, `Fichier.php`, `Utilisateur.php` |
| Services | `src/Services/StockageFichiers.php`, `Mailer.php` |
| Views | `views/index_vue.php`, `messages_vue.php`, `email_resultat_vue.php` |
| Assets | `assets/css/messagerie.css`, `assets/js/messagerie.js` |
| Dictionary | `dictionnaire.php` (`messagerie_*` keys, FR and EN) |
| Migration | `migrations/CreateMessagerieTables.php` |
| Documentation | `README.md` (FR), `README.en.md` (EN) |

## Tests

The test suite lives in the host MabDJULU application, because the module uses
the framework base controller, `MyQueryPerso3` and the framework migration
system: `tests/MessagerieModuleTest.php` (models, storage, e-mails) and
`tests/ModulesTest.php` (discovery, dictionary, views, assets, migration of the
package installed in `vendor/mabdjulu/mabjulu-messagerie`).

## Rules followed

- No CORE file is changed by the module.
- CSRF token in every mutating form (`le__csrf`) and `X-CSRF-Token` header for
  HTMX.
- URL segments, never query strings.
- `MyQueryPerso3` query builder; raw SQL only for joins, always with bound
  parameters.
- No user file served without an access check.

## Uninstall

```bash
php mabika module:remove messagerie
composer remove mabdjulu/mabjulu-messagerie
```
