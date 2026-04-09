<?php

namespace App\Controllers;

use App\Models\GameRules_model;

class GameRules extends BaseController
{
    protected $rules;

    public function initController(\CodeIgniter\HTTP\RequestInterface $request,
                                   \CodeIgniter\HTTP\ResponseInterface $response,
                                   \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        check_authentic_user();
        $this->rules = new GameRules_model();
    }

    /**
     * List all sections
     */
    public function index()
    {
        if (!user_can('view.game rules')) {
            return view('errors/no_access');
        }

        $data['sections'] = $this->rules->getSections(authUserId());

        echo view('layout/header');
        echo view('master/game_rules/view', $data);
        echo view('layout/footer');
    }

    /**
     * Edit a section
     */
    public function edit($section_key)
    {
        if (!user_can('edit.game rules')) {
            return view('errors/no_access');
        }

        $section = $this->rules->getSectionByKey(authUserId(), $section_key);
        if (!$section) {
            session()->setFlashdata('msg', 'Section not found');
            session()->setFlashdata('msg_class', 'danger');
            return redirect()->to(admin_url('master/gameRules'));
        }

        $data['section'] = $section;
        $data['content'] = $this->rules->getContentBySection(authUserId(), $section->id);

        echo view('layout/header');
        echo view('master/game_rules/edit', $data);
        echo view('layout/footer');
    }

    /**
     * Update section content
     */
    public function update()
    {
        if (!user_can('edit.game rules')) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Permission denied']);
        }

        $action = $this->request->getPost('action');

        if ($action === 'update_content') {
            $content_id = $this->request->getPost('content_id');

            // Get English values
            $content_label = $this->request->getPost('content_label');

            // Get Hindi values or fallback to English
            $content_label_hi = $this->request->getPost('content_label_hi');
            if (empty($content_label_hi)) {
                $content_label_hi = $content_label;
            }

            $data = [
                'content_label' => $content_label,
                'content_label_hi' => $content_label_hi,
            ];

            // Add structured fields if applicable
            if ($this->request->getPost('bet_amount') !== null) {
                $data['bet_amount'] = $this->request->getPost('bet_amount');
                $data['payout_amount'] = $this->request->getPost('payout_amount');
            }

            // Add text fields if applicable
            if ($this->request->getPost('free_text') !== null) {
                $free_text = $this->request->getPost('free_text');
                $free_text_hi = $this->request->getPost('free_text_hi');
                if (empty($free_text_hi)) {
                    $free_text_hi = $free_text;
                }
                $data['free_text'] = $free_text;
                $data['free_text_hi'] = $free_text_hi;
            }

            $this->rules->updateContent($content_id, $data);

            return $this->response->setJSON(['status' => 'success', 'message' => 'Content updated successfully']);
        }

        if ($action === 'add_content') {
            $section_id = $this->request->getPost('section_id');

            // Get English values
            $content_label = $this->request->getPost('content_label');

            // Get Hindi values or fallback to English
            $content_label_hi = $this->request->getPost('content_label_hi');
            if (empty($content_label_hi)) {
                $content_label_hi = $content_label;
            }

            // Get free_text values with fallback
            $free_text = $this->request->getPost('free_text');
            $free_text_hi = $this->request->getPost('free_text_hi');
            if (empty($free_text_hi)) {
                $free_text_hi = $free_text;
            }

            $data = [
                'admin_id' => authUserId(),
                'section_id' => $section_id,
                'content_key' => $this->request->getPost('content_key'),
                'content_label' => $content_label,
                'content_label_hi' => $content_label_hi,
                'bet_amount' => $this->request->getPost('bet_amount'),
                'payout_amount' => $this->request->getPost('payout_amount'),
                'free_text' => $free_text,
                'free_text_hi' => $free_text_hi,
                'display_order' => $this->request->getPost('display_order') ?? 0,
                'status' => 'Y'
            ];

            $this->rules->addContent($data);

            return $this->response->setJSON(['status' => 'success', 'message' => 'Content added successfully']);
        }

        if ($action === 'delete_content') {
            $content_id = $this->request->getPost('content_id');
            $this->rules->deleteContent($content_id);

            return $this->response->setJSON(['status' => 'success', 'message' => 'Content deleted successfully']);
        }

        return $this->response->setJSON(['status' => 'error', 'message' => 'Invalid action']);
    }

    /**
     * Add new section
     */
    public function addSection()
    {
        if (!user_can('edit.game rules')) {
            return view('errors/no_access');
        }

        if ($this->request->getMethod() === 'POST') {
            $data = [
                'admin_id' => authUserId(),
                'section_key' => $this->request->getPost('section_key'),
                'section_name' => $this->request->getPost('section_name'),
                'section_name_hi' => $this->request->getPost('section_name_hi'),
                'display_order' => $this->request->getPost('display_order') ?? 0,
                'content_type' => $this->request->getPost('content_type') ?? 'structured',
                'status' => 'Y'
            ];

            $this->rules->addSection($data);

            session()->setFlashdata('msg', 'Section added successfully');
            session()->setFlashdata('msg_class', 'success');
            return redirect()->to(admin_url('master/gameRules'));
        }

        echo view('layout/header');
        echo view('master/game_rules/add_section');
        echo view('layout/footer');
    }

    /**
     * Toggle section status
     */
    public function status($status, $id)
    {
        if (!user_can('edit.game rules')) {
            return view('errors/no_access');
        }

        $section = $this->rules->getSectionById(authUserId(), $id);
        if (!$section) {
            session()->setFlashdata('msg', 'Section not found');
            session()->setFlashdata('msg_class', 'danger');
            return redirect()->to(admin_url('master/gameRules'));
        }

        $this->rules->updateSection($id, ['status' => $status]);

        session()->setFlashdata('msg', 'Status changed successfully');
        session()->setFlashdata('msg_class', 'success');
        return redirect()->to(admin_url('master/gameRules'));
    }

    /**
     * Delete a section
     */
    public function delete($id)
    {
        if (!user_can('edit.game rules')) {
            return view('errors/no_access');
        }

        $admin_id = authUserId();
        $section = $this->rules->getSectionById($admin_id, $id);
        if (!$section) {
            session()->setFlashdata('msg', 'Section not found');
            session()->setFlashdata('msg_class', 'danger');
            return redirect()->to(admin_url('master/gameRules'));
        }

        $this->rules->deleteSection($id);

        session()->setFlashdata('msg', 'Section deleted successfully');
        session()->setFlashdata('msg_class', 'success');
        return redirect()->to(admin_url('master/gameRules'));
    }

    /**
     * Move section up in order
     */
    public function moveUp($id)
    {
        if (!user_can('edit.game rules')) {
            return view('errors/no_access');
        }

        $admin_id = authUserId();
        $section = $this->rules->getSectionById($admin_id, $id);
        if (!$section) {
            session()->setFlashdata('msg', 'Section not found');
            session()->setFlashdata('msg_class', 'danger');
            return redirect()->to(admin_url('master/gameRules'));
        }

        $result = $this->rules->swapSectionOrder($admin_id, $id, 'up');

        if ($result === false) {
            session()->setFlashdata('msg', 'Section is already at the top');
            session()->setFlashdata('msg_class', 'warning');
        } else {
            session()->setFlashdata('msg', 'Section moved up successfully');
            session()->setFlashdata('msg_class', 'success');
        }

        return redirect()->to(admin_url('master/gameRules'));
    }

    /**
     * Move section down in order
     */
    public function moveDown($id)
    {
        if (!user_can('edit.game rules')) {
            return view('errors/no_access');
        }

        $admin_id = authUserId();
        $section = $this->rules->getSectionById($admin_id, $id);
        if (!$section) {
            session()->setFlashdata('msg', 'Section not found');
            session()->setFlashdata('msg_class', 'danger');
            return redirect()->to(admin_url('master/gameRules'));
        }

        $result = $this->rules->swapSectionOrder($admin_id, $id, 'down');

        if ($result === false) {
            session()->setFlashdata('msg', 'Section is already at the bottom');
            session()->setFlashdata('msg_class', 'warning');
        } else {
            session()->setFlashdata('msg', 'Section moved down successfully');
            session()->setFlashdata('msg_class', 'success');
        }

        return redirect()->to(admin_url('master/gameRules'));
    }
}
