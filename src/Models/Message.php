<?php

declare(strict_types=1);

namespace MabDJULU\Modules\Messagerie\Models;

use App\Perso\MyQueryPerso3;
use App\Models\BaseModels;

/**
 * Accès aux messages du module Messagerie.
 *
 * Query Builder MabDJULU : aucune valeur interpolée dans le SQL.
 */
final class Message extends BaseModels
{
    /**
     * Derniers messages d'un salon, dans l'ordre chronologique.
     *
     * @return list<array<string, mixed>>
     */
    public function parSalon(int $salonId, int $limite = 300): array
    {
        $limite = max(1, min(500, $limite));
        try {
            $res = (new MyQueryPerso3())
                ->select()
                ->from('messagerie_messages')
                ->where(['salon_id' => $salonId])
                ->orderBy(['id' => 'DESC'])
                ->limit($limite)
                ->lancer($this->pdo_gle, 'ALL');
            if (!is_array($res)) {
                return [];
            }

            return array_reverse(array_values(array_filter($res, 'is_array')));
        } catch (\Throwable) {
            // Table pas encore migrée : la page reste utilisable.
            return [];
        }
    }

    public function ajouter(int $salonId, int $userId, string $auteur, string $contenu, string $type = 'texte', string $sticker = ''): int
    {
        try {
            $ok = (new MyQueryPerso3())
                ->insert('messagerie_messages', [
                    'salon_id' => $salonId,
                    'user_id' => $userId,
                    'auteur' => mb_substr($auteur, 0, 120),
                    'contenu' => $contenu,
                    'type' => in_array($type, ['texte', 'sticker', 'fichier'], true) ? $type : 'texte',
                    'sticker' => mb_substr($sticker, 0, 40),
                ])
                ->lancer($this->pdo_gle, 'BOOL');

            return $ok ? (int) $this->pdo_gle->lastInsertId() : 0;
        } catch (\Throwable) {
            return 0;
        }
    }

    /** @return array<string, mixed>|null */
    public function trouver(int $id): ?array
    {
        try {
            $res = (new MyQueryPerso3())
                ->select()
                ->from('messagerie_messages')
                ->where(['id' => $id])
                ->lancer($this->pdo_gle, 'ROW');
        } catch (\Throwable) {
            return null;
        }

        return is_array($res) && $res !== [] ? $res : null;
    }

    public function supprimer(int $id): bool
    {
        try {
            return (bool) (new MyQueryPerso3())
                ->delete('messagerie_messages')
                ->where(['id' => $id])
                ->lancer($this->pdo_gle, 'BOOL');
        } catch (\Throwable) {
            return false;
        }
    }
}
