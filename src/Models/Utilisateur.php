<?php

declare(strict_types=1);

namespace MabDJULU\Modules\Messagerie\Models;

use App\Perso\MyQueryPerso3;
use App\Models\BaseModels;

/**
 * Comptes utilisateurs visibles par la messagerie (table users du framework).
 */
final class Utilisateur extends BaseModels
{
    /**
     * Utilisateurs actifs, par nom (sauf l'identifiant exclu).
     *
     * @return list<array<string, mixed>>
     */
    public function tous(int $exclureId = 0): array
    {
        try {
            $res = (new MyQueryPerso3())
                ->select(['id', 'username', 'email', 'picture'])
                ->from('users')
                ->where(['validite' => 'Y'])
                ->orderBy(['username' => 'ASC'])
                ->lancer($this->pdo_gle, 'ALL');
        } catch (\Throwable) {
            return [];
        }
        if (!is_array($res)) {
            return [];
        }
        $utilisateurs = [];
        foreach ($res as $ligne) {
            if (!is_array($ligne)) {
                continue;
            }
            if ($exclureId > 0 && (int) ($ligne['id'] ?? 0) === $exclureId) {
                continue;
            }
            $utilisateurs[] = $ligne;
        }

        return $utilisateurs;
    }

    /** @return array<string, mixed>|null */
    public function trouver(int $id): ?array
    {
        try {
            $res = (new MyQueryPerso3())
                ->select(['id', 'username', 'email', 'picture'])
                ->from('users')
                ->where(['id' => $id])
                ->and(['validite' => 'Y'])
                ->lancer($this->pdo_gle, 'ROW');
        } catch (\Throwable) {
            return null;
        }

        return is_array($res) && $res !== [] ? $res : null;
    }
}
