<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddGameRulesTables extends Migration
{
    public function up()
    {
        // Create game_rules_sections table
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'admin_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'null' => true,
                'after' => 'id',
            ],
            'section_key' => [
                'type' => 'VARCHAR',
                'constraint' => 50,
                'after' => 'admin_id',
            ],
            'section_name' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
                'after' => 'section_key',
            ],
            'section_name_hi' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
                'null' => true,
                'after' => 'section_name',
            ],
            'display_order' => [
                'type' => 'INT',
                'constraint' => 11,
                'default' => 0,
                'after' => 'section_name_hi',
            ],
            'content_type' => [
                'type' => 'ENUM',
                'constraint' => ['text', 'structured', 'mixed'],
                'default' => 'text',
                'after' => 'display_order',
            ],
            'status' => [
                'type' => 'ENUM',
                'constraint' => ['Y', 'N'],
                'default' => 'Y',
                'after' => 'content_type',
            ],
            'created_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
                'after' => 'status',
            ],
            'updated_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
                'after' => 'created_at',
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['admin_id', 'section_key'], 'unique_admin_section');
        $this->forge->addKey('admin_id');
        $this->forge->createTable('game_rules_sections');

        // Create game_rules_content table
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'admin_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'null' => true,
                'after' => 'id',
            ],
            'section_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'after' => 'admin_id',
            ],
            'content_key' => [
                'type' => 'VARCHAR',
                'constraint' => 50,
                'null' => true,
                'after' => 'section_id',
            ],
            'content_label' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
                'null' => true,
                'after' => 'content_key',
            ],
            'content_label_hi' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
                'null' => true,
                'after' => 'content_label',
            ],
            'bet_amount' => [
                'type' => 'INT',
                'constraint' => 11,
                'null' => true,
                'after' => 'content_label_hi',
            ],
            'payout_amount' => [
                'type' => 'INT',
                'constraint' => 11,
                'null' => true,
                'after' => 'bet_amount',
            ],
            'min_bet' => [
                'type' => 'DECIMAL',
                'constraint' => '10,2',
                'null' => true,
                'after' => 'payout_amount',
            ],
            'max_bet' => [
                'type' => 'DECIMAL',
                'constraint' => '10,2',
                'null' => true,
                'after' => 'min_bet',
            ],
            'free_text' => [
                'type' => 'TEXT',
                'null' => true,
                'after' => 'max_bet',
            ],
            'free_text_hi' => [
                'type' => 'TEXT',
                'null' => true,
                'after' => 'free_text',
            ],
            'display_order' => [
                'type' => 'INT',
                'constraint' => 11,
                'default' => 0,
                'after' => 'free_text_hi',
            ],
            'status' => [
                'type' => 'ENUM',
                'constraint' => ['Y', 'N'],
                'default' => 'Y',
                'after' => 'display_order',
            ],
            'created_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
                'after' => 'status',
            ],
            'updated_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
                'after' => 'created_at',
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey(['section_id', 'display_order'], 'idx_section_order');
        $this->forge->addKey('admin_id');
        $this->forge->addForeignKey('section_id', 'game_rules_sections', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('game_rules_content');
    }

    public function down()
    {
        $this->forge->dropTable('game_rules_content');
        $this->forge->dropTable('game_rules_sections');
    }
}
