<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class NotificationQueueTables extends Migration
{
    public function up()
    {
        // Create notification_queue table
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
                'unsigned' => true,
                'comment' => 'Admin ID for multi-tenant isolation',
                'after' => 'id',
            ],
            'cust_code' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
            ],
            'device_token' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
            ],
            'title' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
            ],
            'body' => [
                'type' => 'TEXT',
            ],
            'status' => [
                'type' => 'ENUM',
                'constraint' => ['pending', 'sent', 'failed'],
                'default' => 'pending',
            ],
            'attempts' => [
                'type' => 'INT',
                'constraint' => 11,
                'default' => 0,
            ],
            'max_attempts' => [
                'type' => 'INT',
                'constraint' => 11,
                'default' => 3,
            ],
            'error_message' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'TIMESTAMP',
                'null' => false,
            ],
            'sent_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->createTable('notification_queue');

        // Add indexes for better performance and multi-tenant queries
        $this->db->query('ALTER TABLE notification_queue ADD INDEX idx_status (status)');
        $this->db->query('ALTER TABLE notification_queue ADD INDEX idx_admin_id (admin_id)');
        $this->db->query('ALTER TABLE notification_queue ADD INDEX idx_cust_code (cust_code)');
        $this->db->query('ALTER TABLE notification_queue ADD INDEX idx_created_at (created_at)');

        // Create notification_logs table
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
                'unsigned' => true,
                'comment' => 'Admin ID for multi-tenant isolation',
                'after' => 'id',
            ],
            'notification_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => true,
            ],
            'cust_code' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
            ],
            'device_token' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
            ],
            'title' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
            ],
            'body' => [
                'type' => 'TEXT',
            ],
            'status' => [
                'type' => 'ENUM',
                'constraint' => ['sent', 'failed'],
            ],
            'expo_response' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'http_code' => [
                'type' => 'INT',
                'constraint' => 11,
                'null' => true,
            ],
            'error_message' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'TIMESTAMP',
                'null' => false,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->createTable('notification_logs');

        // Add indexes for better performance and multi-tenant queries
        $this->db->query('ALTER TABLE notification_logs ADD INDEX idx_admin_id (admin_id)');
        $this->db->query('ALTER TABLE notification_logs ADD INDEX idx_cust_code (cust_code)');
        $this->db->query('ALTER TABLE notification_logs ADD INDEX idx_status (status)');
        $this->db->query('ALTER TABLE notification_logs ADD INDEX idx_created_at (created_at)');
    }

    public function down()
    {
        $this->forge->dropTable('notification_queue');
        $this->forge->dropTable('notification_logs');
    }
}
