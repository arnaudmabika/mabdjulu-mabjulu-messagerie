<?php

declare(strict_types=1);

namespace MabDJULU\Modules\Messagerie\Services;

/**
 * Stockage local des pièces jointes du module Messagerie.
 *
 * Les fichiers sont écrits dans writable/modules/messagerie/fichiers/ sous un
 * nom aléatoire. Le nom d'origine n'est jamais utilisé comme chemin.
 */
final class StockageFichiers
{
    public const TAILLE_MAX = 5242880; // 5 Mo

    /** Extensions acceptées (liste blanche). */
    private const EXTENSIONS = [
        'jpg', 'jpeg', 'png', 'gif', 'webp',
        'pdf', 'txt', 'csv', 'md',
        'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp',
        'zip', 'mp3', 'mp4',
    ];

    private string $dossier;

    public function __construct(?string $dossier = null)
    {
        $racine = defined('WRITABLE_PATH')
            ? rtrim((string) constant('WRITABLE_PATH'), '/\\') . '/'
            : dirname(__DIR__, 4) . '/writable/';
        $this->dossier = rtrim($dossier ?? ($racine . 'modules/messagerie/fichiers'), '/\\') . '/';
    }

    public function dossier(): string
    {
        if (!is_dir($this->dossier)) {
            @mkdir($this->dossier, 0755, true);
        }

        return $this->dossier;
    }

    public function chemin(string $nomStocke): string
    {
        return $this->dossier() . basename($nomStocke);
    }

    /**
     * Valide puis déplace un fichier téléversé.
     *
     * @param array<string, mixed> $fichier Entrée de $_FILES.
     * @return array{nom_origine: string, nom_stocke: string, type_mime: string, taille: int}
     * @throws \RuntimeException Clé de dictionnaire « messagerie_erreur_fichier_* ».
     */
    public function enregistrer(array $fichier): array
    {
        $erreur = (int) ($fichier['error'] ?? UPLOAD_ERR_NO_FILE);
        if (in_array($erreur, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new \RuntimeException('messagerie_erreur_fichier_taille');
        }
        if ($erreur !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('messagerie_erreur_fichier_upload');
        }

        $tmp = (string) ($fichier['tmp_name'] ?? '');
        $nomOrigine = trim(basename((string) ($fichier['name'] ?? '')));
        if ($tmp === '' || $nomOrigine === '' || (!is_uploaded_file($tmp) && !is_file($tmp))) {
            throw new \RuntimeException('messagerie_erreur_fichier_upload');
        }

        $taille = is_file($tmp) ? (int) filesize($tmp) : (int) ($fichier['size'] ?? 0);
        if ($taille > self::TAILLE_MAX) {
            throw new \RuntimeException('messagerie_erreur_fichier_taille');
        }
        if ($taille <= 0) {
            throw new \RuntimeException('messagerie_erreur_fichier_vide');
        }

        $extension = strtolower((string) pathinfo($nomOrigine, PATHINFO_EXTENSION));
        if ($extension === '' || !in_array($extension, self::EXTENSIONS, true)) {
            throw new \RuntimeException('messagerie_erreur_fichier_type');
        }

        $nomStocke = bin2hex(random_bytes(16)) . '.' . $extension;
        $destination = $this->dossier() . $nomStocke;
        $deplace = false;
        if (is_uploaded_file($tmp)) {
            $deplace = move_uploaded_file($tmp, $destination);
        } elseif (is_file($tmp)) {
            $deplace = rename($tmp, $destination);
        }
        if (!$deplace) {
            throw new \RuntimeException('messagerie_erreur_fichier_upload');
        }

        $mime = 'application/octet-stream';
        if (class_exists(\finfo::class)) {
            $info = new \finfo(FILEINFO_MIME_TYPE);
            $detecte = $info->file($destination);
            if (is_string($detecte) && $detecte !== '') {
                $mime = $detecte;
            }
        }

        return [
            'nom_origine' => mb_substr($nomOrigine, 0, 255),
            'nom_stocke' => $nomStocke,
            'type_mime' => mb_substr($mime, 0, 120),
            'taille' => $taille,
        ];
    }

    public function supprimer(string $nomStocke): void
    {
        if ($nomStocke === '') {
            return;
        }
        $chemin = $this->chemin($nomStocke);
        if (is_file($chemin)) {
            @unlink($chemin);
        }
    }
}
