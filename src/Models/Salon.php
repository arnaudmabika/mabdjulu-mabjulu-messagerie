<?php

declare(strict_types=1);

namespace MabDJULU\Modules\Messagerie\Models;

use App\Perso\MyQueryPerso3;
use App\Perso\SQLPerso;

/**
 * Salons du module Messagerie : canaux publics, groupes privés, messages directs.
 *
 * Query Builder MabDJULU : aucune valeur interpolée dans le SQL.
 */
final class Salon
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
     * Salons visibles par l'utilisateur : canaux publics + salons dont il est membre.
     *
     * @return list<array<string, mixed>>
     */
    public function accessiblesPour(int $userId): array
    {
        $sql = "SELECT s.*, m.user_id AS membre_id, m.dernier_lu
                FROM messagerie_salons s
                LEFT JOIN messagerie_membres m ON m.salon_id = s.id AND m.user_id = ?
                WHERE s.type = 'public' OR m.user_id IS NOT NULL
                ORDER BY CASE s.type WHEN 'public' THEN 0 WHEN 'prive' THEN 1 ELSE 2 END, s.nom COLLATE NOCASE";
        $stmt = (new MyQueryPerso3())->sqlLibre($this->pdo, $sql, [$userId]);
        if (!$stmt instanceof \PDOStatement) {
            return [];
        }
        $lignes = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        $salons = [];
        foreach ($lignes as $ligne) {
            if (!is_array($ligne)) {
                continue;
            }
            $salon = $ligne;
            $id = (int) ($salon['id'] ?? 0);
            $estMembre = ($salon['membre_id'] ?? null) !== null;
            $salon['est_membre'] = $estMembre;
            $salon['nom_affiche'] = $this->nomAffichage($salon, $userId);
            $salon['non_lus'] = $estMembre
                ? $this->compterNonLus($id, $userId, (int) ($salon['dernier_lu'] ?? 0))
                : 0;
            $salons[] = $salon;
        }

        return $salons;
    }

    public function compterNonLus(int $salonId, int $userId, int $dernierLu): int
    {
        $sql = 'SELECT COUNT(*) FROM messagerie_messages
                WHERE salon_id = ? AND id > ? AND user_id <> ?';
        $stmt = (new MyQueryPerso3())->sqlLibre($this->pdo, $sql, [$salonId, $dernierLu, $userId]);
        if (!$stmt instanceof \PDOStatement) {
            return 0;
        }

        return (int) $stmt->fetchColumn();
    }

    /**
     * Nom affiché d'un salon. Message direct : nom de l'autre membre (ou vide).
     *
     * @param array<string, mixed> $salon
     */
    public function nomAffichage(array $salon, int $userId): string
    {
        if (($salon['type'] ?? '') !== 'direct') {
            return (string) ($salon['nom'] ?? '');
        }
        $sql = 'SELECT u.username
                FROM messagerie_membres m
                INNER JOIN users u ON u.id = m.user_id
                WHERE m.salon_id = ? AND m.user_id <> ?
                LIMIT 1';
        $stmt = (new MyQueryPerso3())->sqlLibre($this->pdo, $sql, [(int) ($salon['id'] ?? 0), $userId]);
        if ($stmt instanceof \PDOStatement) {
            $nom = $stmt->fetchColumn();
            if (is_string($nom) && $nom !== '') {
                return $nom;
            }
        }

        return '';
    }

    /** @return array<string, mixed>|null */
    public function trouver(int $id): ?array
    {
        try {
            $res = (new MyQueryPerso3())
                ->select()
                ->from('messagerie_salons')
                ->where(['id' => $id])
                ->lancer($this->pdo, 'ROW');
        } catch (\Throwable) {
            return null;
        }

        return is_array($res) && $res !== [] ? $res : null;
    }

    public function estMembre(int $salonId, int $userId): bool
    {
        try {
            $res = (new MyQueryPerso3())
                ->select('id')
                ->from('messagerie_membres')
                ->where(['salon_id' => $salonId])
                ->and(['user_id' => $userId])
                ->lancer($this->pdo, 'ROW');
        } catch (\Throwable) {
            return false;
        }

        return is_array($res) && $res !== [];
    }

    public function rejoindre(int $salonId, int $userId, string $role = 'membre'): bool
    {
        if ($salonId <= 0 || $userId <= 0) {
            return false;
        }
        if ($this->estMembre($salonId, $userId)) {
            return true;
        }
        try {
            return (bool) (new MyQueryPerso3())
                ->insert('messagerie_membres', [
                    'salon_id' => $salonId,
                    'user_id' => $userId,
                    'role' => $role,
                    'dernier_lu' => 0,
                ])
                ->lancer($this->pdo, 'BOOL');
        } catch (\Throwable) {
            return false;
        }
    }

    public function quitter(int $salonId, int $userId): bool
    {
        try {
            return (bool) (new MyQueryPerso3())
                ->delete('messagerie_membres')
                ->where(['salon_id' => $salonId])
                ->and(['user_id' => $userId])
                ->lancer($this->pdo, 'BOOL');
        } catch (\Throwable) {
            return false;
        }
    }

    public function marquerLu(int $salonId, int $userId, int $dernierMessageId): void
    {
        try {
            (new MyQueryPerso3())
                ->update('messagerie_membres', ['dernier_lu' => max(0, $dernierMessageId)])
                ->where(['salon_id' => $salonId])
                ->and(['user_id' => $userId])
                ->lancer($this->pdo, 'BOOL');
        } catch (\Throwable) {
            // La lecture est indicative : ne bloque pas l'affichage du salon.
        }
    }

    /**
     * Membres d'un salon, avec leur compte utilisateur.
     *
     * @return list<array<string, mixed>>
     */
    public function membres(int $salonId): array
    {
        $sql = "SELECT u.id, u.username, u.email, u.picture, m.role
                FROM messagerie_membres m
                INNER JOIN users u ON u.id = m.user_id
                WHERE m.salon_id = ?
                ORDER BY CASE m.role WHEN 'proprietaire' THEN 0 ELSE 1 END, u.username COLLATE NOCASE";
        $stmt = (new MyQueryPerso3())->sqlLibre($this->pdo, $sql, [$salonId]);
        if (!$stmt instanceof \PDOStatement) {
            return [];
        }
        $lignes = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return array_values(array_filter($lignes, 'is_array'));
    }

    /**
     * Crée un salon et inscrit le créateur puis les membres invités.
     *
     * @param list<int> $membres
     */
    public function creer(string $nom, string $type, int $createur, string $description = '', array $membres = []): int
    {
        $ok = (new MyQueryPerso3())
            ->insert('messagerie_salons', [
                'nom' => mb_substr($nom, 0, 120),
                'type' => in_array($type, ['public', 'prive', 'direct'], true) ? $type : 'public',
                'description' => mb_substr($description, 0, 255),
                'cree_par' => $createur,
            ])
            ->lancer($this->pdo, 'BOOL');
        if (!$ok) {
            return 0;
        }
        $id = (int) $this->pdo->lastInsertId();
        if ($id <= 0) {
            return 0;
        }
        $this->rejoindre($id, $createur, 'proprietaire');
        foreach ($membres as $membre) {
            $membreId = (int) $membre;
            if ($membreId > 0 && $membreId !== $createur) {
                $this->rejoindre($id, $membreId, 'membre');
            }
        }

        return $id;
    }

    /** Conversation directe entre deux utilisateurs (créée si absente). */
    public function creerDirect(int $userA, int $userB): int
    {
        if ($userA <= 0 || $userB <= 0 || $userA === $userB) {
            return 0;
        }
        $sql = "SELECT s.id
                FROM messagerie_salons s
                INNER JOIN messagerie_membres m1 ON m1.salon_id = s.id AND m1.user_id = ?
                INNER JOIN messagerie_membres m2 ON m2.salon_id = s.id AND m2.user_id = ?
                WHERE s.type = 'direct'
                LIMIT 1";
        $stmt = (new MyQueryPerso3())->sqlLibre($this->pdo, $sql, [$userA, $userB]);
        if ($stmt instanceof \PDOStatement) {
            $existant = (int) $stmt->fetchColumn();
            if ($existant > 0) {
                $this->rejoindre($existant, $userA);
                $this->rejoindre($existant, $userB);
                return $existant;
            }
        }

        return $this->creer('', 'direct', $userA, '', [$userB]);
    }

    /** Retourne le premier canal public, ou le crée et y inscrit l'utilisateur. */
    public function assurerGeneral(int $userId): int
    {
        $stmt = (new MyQueryPerso3())->sqlLibre(
            $this->pdo,
            "SELECT id FROM messagerie_salons WHERE type = 'public' ORDER BY id ASC LIMIT 1"
        );
        $id = 0;
        if ($stmt instanceof \PDOStatement) {
            $id = (int) $stmt->fetchColumn();
        }
        if ($id <= 0) {
            $id = $this->creer('general', 'public', $userId, '');
        }
        if ($id > 0 && $userId > 0 && !$this->estMembre($id, $userId)) {
            $this->rejoindre($id, $userId);
        }

        return $id;
    }
}
