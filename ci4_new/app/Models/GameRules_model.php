<?php

namespace App\Models;

use CodeIgniter\Model;

class GameRules_model extends Model
{
    protected $table = 'game_rules_sections';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    /**
     * Get all sections for an admin
     */
    public function getSections($admin_id)
    {
        return $this->db->table('game_rules_sections')
            ->select('*')
            ->where('admin_id', $admin_id)
            ->orderBy('display_order', 'ASC')
            ->get()
            ->getResult();
    }

    /**
     * Get section by key
     */
    public function getSectionByKey($admin_id, $section_key)
    {
        return $this->db->table('game_rules_sections')
            ->select('*')
            ->where('admin_id', $admin_id)
            ->where('section_key', $section_key)
            ->get()
            ->getRow();
    }

    /**
     * Get section by id
     */
    public function getSectionById($admin_id, $section_id)
    {
        return $this->db->table('game_rules_sections')
            ->select('*')
            ->where('admin_id', $admin_id)
            ->where('id', $section_id)
            ->get()
            ->getRow();
    }

    /**
     * Get content for a section
     */
    public function getContentBySection($admin_id, $section_id)
    {
        return $this->db->table('game_rules_content')
            ->select('*')
            ->where('admin_id', $admin_id)
            ->where('section_id', $section_id)
            ->orderBy('display_order', 'ASC')
            ->get()
            ->getResult();
    }

    /**
     * Get all rules formatted for API
     */
    public function getAllRulesForApi($admin_id)
    {
        $sections = $this->getSections($admin_id);
        $result = [];

        foreach ($sections as $section) {
            if ($section->status !== 'Y') continue;

            $content = $this->getContentBySection($admin_id, $section->id);
            $section_data = [
                'section_key' => $section->section_key,
                'section_name' => $section->section_name,
                'section_name_hi' => $section->section_name_hi ?? '',
                'content_type' => $section->content_type,
                'items' => []
            ];

            foreach ($content as $item) {
                if ($item->status !== 'Y') continue;

                if ($section->content_type === 'structured') {
                    $section_data['items'][] = [
                        'key' => $item->content_key,
                        'label' => $item->content_label,
                        'label_hi' => $item->content_label_hi ?? '',
                        'bet_amount' => (int)$item->bet_amount,
                        'payout_amount' => (int)$item->payout_amount
                    ];
                } else {
                    $section_data['items'][] = [
                        'label' => $item->content_label,
                        'label_hi' => $item->content_label_hi ?? '',
                        'text' => $item->free_text,
                        'text_hi' => $item->free_text_hi
                    ];
                }
            }

            $result[] = $section_data;
        }

        return $result;
    }

    /**
     * Shift section display orders down from a given position
     */
    public function shiftSectionOrders($admin_id, $from_order)
    {
        $this->db->table('game_rules_sections')
            ->where('admin_id', $admin_id)
            ->where('display_order >=', $from_order)
            ->set('display_order', 'display_order + 1', false)
            ->update();
    }

    /**
     * Shift content display orders down from a given position
     */
    public function shiftContentOrders($section_id, $from_order)
    {
        $this->db->table('game_rules_content')
            ->where('section_id', $section_id)
            ->where('display_order >=', $from_order)
            ->set('display_order', 'display_order + 1', false)
            ->update();
    }

    /**
     * Add a new section
     */
    public function addSection($data)
    {
        $this->db->transStart();

        $admin_id = $data['admin_id'];
        $new_order = $data['display_order'] ?? 0;

        if ($new_order > 0) {
            $existing = $this->db->table('game_rules_sections')
                ->where('admin_id', $admin_id)
                ->where('display_order >=', $new_order)
                ->countAllResults();

            if ($existing > 0) {
                $this->shiftSectionOrders($admin_id, $new_order);
            }
        } else {
            // Auto-assign next order
            $max = $this->db->table('game_rules_sections')
                ->selectMax('display_order')
                ->where('admin_id', $admin_id)
                ->get()
                ->getRow()
                ->display_order ?? 0;
            $data['display_order'] = $max + 1;
        }

        $this->db->table('game_rules_sections')->insert($data);
        $insert_id = $this->db->insertID();

        $this->db->transComplete();

        return $this->db->transStatus() ? $insert_id : false;
    }

    /**
     * Update a section
     */
    public function updateSection($id, $data)
    {
        return $this->db->table('game_rules_sections')->where('id', $id)->update($data);
    }

    /**
     * Update content item
     */
    public function updateContent($id, $data)
    {
        return $this->db->table('game_rules_content')->where('id', $id)->update($data);
    }

    /**
     * Add content item
     */
    public function addContent($data)
    {
        $this->db->transStart();

        $section_id = $data['section_id'];
        $new_order = $data['display_order'] ?? 0;

        if ($new_order > 0) {
            $existing = $this->db->table('game_rules_content')
                ->where('section_id', $section_id)
                ->where('display_order >=', $new_order)
                ->countAllResults();

            if ($existing > 0) {
                $this->shiftContentOrders($section_id, $new_order);
            }
        } else {
            // Use existing helper
            $data['display_order'] = $this->getNextContentOrder($section_id);
        }

        $this->db->table('game_rules_content')->insert($data);
        $insert_id = $this->db->insertID();

        $this->db->transComplete();

        return $this->db->transStatus() ? $insert_id : false;
    }

    /**
     * Delete content item
     */
    public function deleteContent($id)
    {
        return $this->db->table('game_rules_content')->where('id', $id)->delete();
    }

    /**
     * Get single content item
     */
    public function getContentById($admin_id, $content_id)
    {
        return $this->db->table('game_rules_content')
            ->select('*')
            ->where('admin_id', $admin_id)
            ->where('id', $content_id)
            ->get()
            ->getRow();
    }

    /**
     * Get next display order for content in a section
     */
    public function getNextContentOrder($section_id)
    {
        $result = $this->db->table('game_rules_content')
            ->selectMax('display_order')
            ->where('section_id', $section_id)
            ->get()
            ->getRow();

        return ($result->display_order ?? 0) + 1;
    }

    /**
     * Delete a section
     */
    public function deleteSection($id)
    {
        return $this->db->table('game_rules_sections')
            ->where('id', $id)
            ->delete();
    }

    /**
     * Swap display order of two sections
     */
    public function swapSectionOrder($admin_id, $section_id, $direction)
    {
        $this->db->transStart();

        // Get current section
        $current_section = $this->db->table('game_rules_sections')
            ->where('admin_id', $admin_id)
            ->where('id', $section_id)
            ->get()
            ->getRow();

        if (!$current_section) {
            $this->db->transComplete();
            return false;
        }

        // Find adjacent section
        $operator = ($direction === 'up') ? '<' : '>';
        $order_dir = ($direction === 'up') ? 'DESC' : 'ASC';

        $adjacent_section = $this->db->table('game_rules_sections')
            ->where('admin_id', $admin_id)
            ->where('display_order' . $operator, $current_section->display_order)
            ->orderBy('display_order', $order_dir)
            ->limit(1)
            ->get()
            ->getRow();

        if (!$adjacent_section) {
            $this->db->transComplete();
            return false;
        }

        // Swap display orders
        $current_order = $current_section->display_order;
        $adjacent_order = $adjacent_section->display_order;

        $this->db->table('game_rules_sections')
            ->where('id', $section_id)
            ->update(['display_order' => $adjacent_order]);

        $this->db->table('game_rules_sections')
            ->where('id', $adjacent_section->id)
            ->update(['display_order' => $current_order]);

        $this->db->transComplete();

        return $this->db->transStatus();
    }
}
