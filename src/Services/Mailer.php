<?php

declare(strict_types=1);

namespace MabDJULU\Modules\Messagerie\Services;

/**
 * Envoi d'e-mails du module Messagerie.
 *
 * Deux transports :
 *   - « fichier » (défaut) : écrit un fichier .eml dans
 *     writable/modules/messagerie/mails/ (développement, tests, sans SMTP) ;
 *   - « mail » : utilise la fonction mail() de PHP (MESSAGERIE_MAIL_TRANSPORT=mail).
 *
 * Expéditeur : MESSAGERIE_MAIL_DE (défaut no-reply@universite-sup.local).
 */
final class Mailer
{
    private string $dossier;

    public function __construct(?string $dossierSortie = null)
    {
        $racine = defined('WRITABLE_PATH')
            ? rtrim((string) constant('WRITABLE_PATH'), '/\\') . '/'
            : dirname(__DIR__, 4) . '/writable/';
        $this->dossier = rtrim($dossierSortie ?? ($racine . 'modules/messagerie/mails'), '/\\') . '/';
    }

    public function dossier(): string
    {
        if (!is_dir($this->dossier)) {
            @mkdir($this->dossier, 0755, true);
        }

        return $this->dossier;
    }

    public function envoyer(string $destinataire, string $objet, string $corps): bool
    {
        $destinataire = trim($destinataire);
        if ($destinataire === '' || filter_var($destinataire, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $de = trim((string) (function_exists('env') ? env('MESSAGERIE_MAIL_DE', 'no-reply@universite-sup.local') : 'no-reply@universite-sup.local'));
        if (filter_var($de, FILTER_VALIDATE_EMAIL) === false) {
            $de = 'no-reply@universite-sup.local';
        }
        $objet = trim(str_replace(["\r", "\n"], ' ', $objet));
        if ($objet === '') {
            $objet = 'Message';
        }

        $transport = strtolower(trim((string) (function_exists('env') ? env('MESSAGERIE_MAIL_TRANSPORT', 'fichier') : 'fichier')));
        if ($transport === 'mail') {
            $entetes = "From: {$de}\r\n"
                . "MIME-Version: 1.0\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n";
            return @mail($destinataire, $objet, $corps, $entetes);
        }

        $dossier = $this->dossier();
        if (!is_dir($dossier)) {
            return false;
        }
        $fichier = $dossier . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.eml';
        $entetes = "To: {$destinataire}\r\n"
            . "From: {$de}\r\n"
            . 'Subject: ' . mb_encode_mimeheader($objet, 'UTF-8', 'B', "\r\n") . "\r\n"
            . 'Date: ' . date('r') . "\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n";

        return file_put_contents($fichier, $entetes . "\r\n" . chunk_split(base64_encode($corps))) !== false;
    }
}
