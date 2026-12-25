<?php

declare(strict_types=1);

namespace MabDJULU\Modules\Messagerie\Models;

use App\Perso\MyQueryPerso3;
use App\Perso\SQLPerso;

/**
 * Pièces jointes des messages du module Messagerie.
 *
 * Query Builder MabDJULU : aucune valeur interpolée dans le SQL.
 */
final class Fichier
{
    private \PDO $pdo;

    public function __construct(?\PDO $pdo = null)
    {
        $pdo ??= SQLPerso::sqlite3();
        if (!$pdo instanceof \PDO) {
            throw new \RuntimeException('Connexion SQLite indisponible.');
        }
        $this->pdo = $pdo;
    }

    /**
     * Fichiers groupés par identifiant de message.
     *
     * @param list<int> $messageIds
     * @return array<int, list<array<string, mixed>>>
     */
    public function parMessages(array $messageIds): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $messageIds),
            static fn (int $id): bool => $id > 0
        )));
        if ($ids === []) {
            return [];
        }
        try {
            $res = (new MyQueryPerso3())
                ->select()
                ->from('messagerie_fichiers')
                ->whereIn('message_id', $ids)
                ->orderBy(['id' => 'ASC'])
                ->lancer($this->pdo, 'ALL');
        } catch (\Throwable) {
            return [];
        }
        if (!is_array($res)) {
            return [];
        }
        $groupes = [];
        foreach ($res as $ligne) {
            if (!is_array($ligne)) {
                continue;
            }
            $mid = (int) ($ligne['message_id'] ?? 0);
            $groupes[$mid][] = $ligne;
        }

        return $groupes;
    }

    public function ajouter(int $messageId, int $salonId, int $userId, string $nomOrigine, string $nomStocke, string $typeMime, int $taille): bool
    {
        try {
            return (bool) (new MyQueryPerso3())
                ->insert('messagerie_fichiers', [
                    'message_id' => $messageId,
                    'salon_id' => $salonId,
                    'user_id' => $userId,
                    'nom_origine' => mb_substr($nomOrigine, 0, 255),
                    'nom_stocke' => mb_substr($nomStocke, 0, 120),
                    'type_mime' => mb_substr($typeMime, 0, 120),
                    'taille' => max(0, $taille),
                ])
                ->lancer($this->pdo, 'BOOL');
        } catch (\Throwable) {
            return false;
        }
    }

    /** @return array<string, mixed>|null */
    public function trouver(int $id): ?array
    {
        try {
            $res = (new MyQueryPerso3())
                ->select()
                ->from('messagerie_fichiers')
                ->where(['id' => $id])
                ->lancer($this->pdo, 'ROW');
        } catch (\Throwable) {
            return null;
        }

        return is_array($res) && $res !== [] ? $res : null;
    }

    /**
     * Fichiers rattachés à un message.
     *
     * @return list<array<string, mixed>>
     */
    public function duMessage(int $messageId): array
    {
        try {
            $res = (new MyQueryPerso3())
                ->select()
                ->from('messagerie_fichiers')
                ->where(['message_id' => $messageId])
                ->lancer($this->pdo, 'ALL');
        } catch (\Throwable) {
            return [];
        }

        return is_array($res) ? array_values(array_filter($res, 'is_array')) : [];
    }

    public function supprimer(int $id): bool
    {
        try {
            return (bool) (new MyQueryPerso3())
                ->delete('messagerie_fichiers')
                ->where(['id' => $id])
                ->lancer($this->pdo, 'BOOL');
        } catch (\Throwable) {
            return false;
        }
    }
}
