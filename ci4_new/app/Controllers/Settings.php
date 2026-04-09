<?php

namespace App\Controllers;

use App\Libraries\RedisCache;

class Settings extends BaseController
{
    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        // keep your existing auth helper (if it works under CI4)
        check_authentic_user();
    }

    public function index()
    {

        if (!user_can('manage.settings')) {
			return view('errors/no_access');  
		}
        // load current settings
        $data_send['settings'] = $this->com->getSettings(authUserId());
        $logo_thumb = $data_send['settings']->logo ?? '';
        $game_off_image = $data_send['settings']->game_off_image ?? '';
        $qr_code_image = $data_send['settings']->qr_code ?? '';

        if ($this->request->getMethod() === 'POST') {
            // gather post
            $data['id'] = $data_send['settings']->id ?? null;
            $data['app_name'] = strip_tags($this->request->getPost('app_name'));
            $data['email'] = strip_tags($this->request->getPost('email'));
            $data['mobile_number'] = strip_tags($this->request->getPost('mobile_number'));
            $data['whatsapp_number'] = strip_tags($this->request->getPost('whatsapp_number'));
            $data['min_deposit_amount'] = strip_tags($this->request->getPost('min_deposit_amount'));
            $data['min_withdraw_amount'] = strip_tags($this->request->getPost('min_withdraw_amount'));
            $data['max_withdraw_amount'] = strip_tags($this->request->getPost('max_withdraw_amount'));
            $data['daily_withdraw_count'] = strip_tags($this->request->getPost('daily_withdraw_count'));
            $data['rules_page_url'] = strip_tags($this->request->getPost('rules_page_url'));
            $data['share_msg'] = strip_tags($this->request->getPost('share_msg'));
            $data['game_off'] = $this->request->getPost('game_off') ? $this->request->getPost('game_off') : '0';
            $data['game_off_reason'] = strip_tags($this->request->getPost('game_off_reason'));
            $data['withdraw_req_instruction'] = strip_tags($this->request->getPost('withdraw_req_instruction'));
            $data['withdraw_req_start'] = strip_tags($this->request->getPost('withdraw_req_start'));
            $data['withdraw_req_end'] = strip_tags($this->request->getPost('withdraw_req_end'));
            $data['game_version'] = strip_tags($this->request->getPost('game_version'));
            $data['App_Download_link'] = strip_tags($this->request->getPost('App_Download_link'));
            $data['gpay_number'] = strip_tags($this->request->getPost('gpay_number'));
            $data['phonepe_number'] = strip_tags($this->request->getPost('phonepe_number'));
            $data['single_min_coin'] = strip_tags($this->request->getPost('single_min_coin'));
            $data['single_max_coin'] = strip_tags($this->request->getPost('single_max_coin'));
            $data['patti_min_coin'] = strip_tags($this->request->getPost('patti_min_coin'));
            $data['patti_max_coin'] = strip_tags($this->request->getPost('patti_max_coin'));
            $data['jodi_min_coin'] = strip_tags($this->request->getPost('jodi_min_coin'));
            $data['jodi_max_coin'] = strip_tags($this->request->getPost('jodi_max_coin'));
            $data['cp_min_coin'] = strip_tags($this->request->getPost('cp_min_coin'));
            $data['cp_max_coin'] = strip_tags($this->request->getPost('cp_max_coin'));
            $data['single_max_bids'] = strip_tags($this->request->getPost('single_max_bids'));

            // validation rules
            $rules = [
                'app_name' => 'required',
                'email' => 'required',
                'mobile_number' => 'required',
                'whatsapp_number' => 'required',
                'min_deposit_amount' => 'required',
                'min_withdraw_amount' => 'required',
                'max_withdraw_amount' => 'required|numeric|greater_than[0]',
                'daily_withdraw_count' => 'required|integer|greater_than[0]',
                'rules_page_url' => 'required',
                'share_msg' => 'required',
                'withdraw_req_instruction' => 'required',
                'withdraw_req_start' => 'required',
                'withdraw_req_end' => 'required',
                'game_version' => 'required',
                'App_Download_link' => 'required|valid_url',
                'single_min_coin' => 'required|numeric|greater_than[0]',
                'single_max_coin' => 'required|numeric|greater_than[0]',
                'patti_min_coin' => 'required|numeric|greater_than[0]',
                'patti_max_coin' => 'required|numeric|greater_than[0]',
                'jodi_min_coin' => 'required|numeric|greater_than[0]',
                'jodi_max_coin' => 'required|numeric|greater_than[0]',
                'cp_min_coin' => 'required|numeric|greater_than[0]',
                'cp_max_coin' => 'required|numeric|greater_than[0]',
                'single_max_bids' => 'permit_empty|integer|greater_than_equal_to[0]'
            ];

            if ($this->validate($rules)) {
                // upload directory (use FCPATH)
                $uploadDir = FCPATH . 'uploads/logo';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                // logo upload
                $file = $this->request->getFile('image');
                if ($file && $file->isValid() && !$file->hasMoved()) {
                    // delete old
                    if (!empty($logo_thumb) && file_exists($uploadDir . '/' . $logo_thumb)) {
                        @unlink($uploadDir . '/' . $logo_thumb);
                    }

                    // keep original name (CI3 behaviour). To avoid collisions use $file->getRandomName()
                    $newName = $file->getName();
                    if ($file->move($uploadDir, $newName)) {
                        $data['logo'] = $newName;
                    } else {
                        $this->session->setFlashdata('msg', $file->getErrorString());
                        $this->session->setFlashdata('msg_class', 'danger');
                    }
                }

                // game_off_image upload
                $fileOff = $this->request->getFile('game_off_image');
                if ($fileOff && $fileOff->isValid() && !$fileOff->hasMoved()) {
                    if (!empty($game_off_image) && file_exists($uploadDir . '/' . $game_off_image)) {
                        @unlink($uploadDir . '/' . $game_off_image);
                    }

                    $newName = $fileOff->getName(); // or ->getRandomName()
                    if ($fileOff->move($uploadDir, $newName)) {
                        $data['game_off_image'] = $newName;
                    } else {
                        $this->session->setFlashdata('msg', $fileOff->getErrorString());
                        $this->session->setFlashdata('msg_class', 'danger');
                    }
                }

                // qr_code upload
                $fileQr = $this->request->getFile('qr_code');
                if ($fileQr && $fileQr->isValid() && !$fileQr->hasMoved()) {
                    if (!empty($qr_code_image) && file_exists($uploadDir . '/' . $qr_code_image)) {
                        @unlink($uploadDir . '/' . $qr_code_image);
                    }

                    $newName = $fileQr->getName(); // or ->getRandomName()
                    if ($fileQr->move($uploadDir, $newName)) {
                        $data['qr_code'] = $newName;
                    } else {
                        $this->session->setFlashdata('msg', $fileQr->getErrorString());
                        $this->session->setFlashdata('msg_class', 'danger');
                    }
                }

                $where = ['id' => $data['id']];
                $result = $this->com->add($data, 'settings', $where);

                if ($result) {
                    // Invalidate settings cache after update
                    try {
                        $redisCache = new RedisCache();
                        $redisCache->invalidateSettings(authUserId());
                    } catch (\Exception $e) {
                        log_message('warning', 'Failed to invalidate settings cache: ' . $e->getMessage());
                    }

                    $game_status = ($data['game_off'] == '1') ? ['status' => 'N'] : ['status' => 'Y'];
                    $this->com->updateAll('category', $game_status);
                    $this->session->setFlashdata('msg', 'Settings edited successfully');
                    $this->session->setFlashdata('msg_class', 'success');
                    return redirect()->to(admin_url('settings'));
                } else {
                    $this->session->setFlashdata('msg', 'Failed to add');
                    $this->session->setFlashdata('msg_class', 'danger');
                    return redirect()->to(admin_url('settings'));
                }
            } else {
                // validation failed
                $this->session->setFlashdata('msg', 'Please fill all required fields');
                $this->session->setFlashdata('msg_class', 'warning');
                return redirect()->to(admin_url('settings'));
            }
        }

        echo view('layout/header');
        echo view('settings/index', $data_send);
        echo view('layout/footer');
    }
}
