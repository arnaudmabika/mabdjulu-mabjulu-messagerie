<?php

declare(strict_types=1);

namespace MabDJULU\Modules\Messagerie\Migrations;

use App\Perso\Database\Migrations\Migration;

/** Tables du module Messagerie (MabDJULU 1.3) : salons, membres, messages, fichiers. */
class CreateMessagerieTables extends Migration
{
    public function up(): void
    {
        $this->forge->createTable('messagerie_salons', [
            'id' => 'INTEGER PRIMARY KEY AUTOINCREMENT',
            'nom' => "VARCHAR(120) NOT NULL DEFAULT ''",
            'type' => "VARCHAR(20) NOT NULL DEFAULT 'public'",
            'description' => "VARCHAR(255) NOT NULL DEFAULT ''",
            'cree_par' => 'INTEGER NOT NULL DEFAULT 0',
            'cree_le' => 'TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP',
        ]);

        $this->forge->createTable('messagerie_membres', [
            'id' => 'INTEGER PRIMARY KEY AUTOINCREMENT',
            'salon_id' => 'INTEGER NOT NULL',
            'user_id' => 'INTEGER NOT NULL',
            'role' => "VARCHAR(20) NOT NULL DEFAULT 'membre'",
            'dernier_lu' => 'INTEGER NOT NULL DEFAULT 0',
            'rejoint_le' => 'TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP',
        ], [], ['unique' => [['salon_id', 'user_id']]], [
            ['field' => 'salon_id', 'referenceTable' => 'messagerie_salons', 'referenceField' => 'id', 'onDelete' => 'CASCADE', 'onUpdate' => 'CASCADE'],
        ]);

        $this->forge->createTable('messagerie_messages', [
            'id' => 'INTEGER PRIMARY KEY AUTOINCREMENT',
            'salon_id' => 'INTEGER NOT NULL',
            'user_id' => 'INTEGER NOT NULL DEFAULT 0',
            'auteur' => "VARCHAR(120) NOT NULL DEFAULT ''",
            'contenu' => "TEXT NOT NULL DEFAULT ''",
            'type' => "VARCHAR(20) NOT NULL DEFAULT 'texte'",
            'sticker' => "VARCHAR(40) NOT NULL DEFAULT ''",
            'cree_le' => 'TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP',
        ], [], [], [
            ['field' => 'salon_id', 'referenceTable' => 'messagerie_salons', 'referenceField' => 'id', 'onDelete' => 'CASCADE', 'onUpdate' => 'CASCADE'],
        ]);

        $this->forge->createTable('messagerie_fichiers', [
            'id' => 'INTEGER PRIMARY KEY AUTOINCREMENT',
            'message_id' => 'INTEGER NULL',
            'salon_id' => 'INTEGER NOT NULL',
            'user_id' => 'INTEGER NOT NULL DEFAULT 0',
            'nom_origine' => 'VARCHAR(255) NOT NULL',
            'nom_stocke' => 'VARCHAR(120) NOT NULL',
            'type_mime' => "VARCHAR(120) NOT NULL DEFAULT 'application/octet-stream'",
            'taille' => 'INTEGER NOT NULL DEFAULT 0',
            'cree_le' => 'TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP',
        ], [], [], [
            ['field' => 'salon_id', 'referenceTable' => 'messagerie_salons', 'referenceField' => 'id', 'onDelete' => 'CASCADE', 'onUpdate' => 'CASCADE'],
        ]);

        $this->forge->addKey('messagerie_messages', ['salon_id', 'id'], 'INDEX', 'idx_messagerie_messages_salon');
        $this->forge->addKey('messagerie_fichiers', ['message_id'], 'INDEX', 'idx_messagerie_fichiers_message');
    }

    public function down(): void
    {
        $this->forge->dropTable('messagerie_fichiers');
        $this->forge->dropTable('messagerie_messages');
        $this->forge->dropTable('messagerie_membres');
        $this->forge->dropTable('messagerie_salons');
    }
}
