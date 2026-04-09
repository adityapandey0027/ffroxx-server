<?php
namespace App\Controllers;

use App\Models\Game_model;

class Game extends BaseController
{
    protected $game;

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        check_authentic_user();
        $this->game = new Game_model();
    }

    public function add()
    {
        if (!user_can('manage.game')) {
			return view('errors/no_access');  
		}

        if ($this->request->getMethod() == 'POST') {
            $count = $this->com->get_count('game');
            $game_code = $this->com->get_code('G', $count);

            $data['name'] = strip_tags($this->request->getPost('name'));
            $data['gcode'] = $game_code;
            $data['cat_id'] = strip_tags($this->request->getPost('cat_id'));
            $data['slot_id'] = strip_tags($this->request->getPost('slot_id'));
            $data['status'] = 'Y';

            $rules = [
                'name' => 'required',
                'cat_id' => 'required',
                'slot_id' => 'required',
                'play_day' => 'required',
                // 'image' => 'uploaded[image]|max_size[image,0]|is_image[image]' // CI4 validation for file
            ];

            if ($this->request->getPost('play_day')) {
                $data['play_day'] = json_encode($this->request->getPost('play_day'), true);
            }

            if (!$this->validate($rules)) {
                // Validation failed
                // In CI4, validation errors are automatically available in view if using form_helper, 
                // or we can pass them.
                // Legacy code used set_flashdata for upload errors, but validation errors were likely handled by view.
            } else {
                $file = $this->request->getFile('image');
                if (!$file->isValid()) {
                    $this->session->setFlashdata('msg', $file->getErrorString());
                    $this->session->setFlashdata('msg_class', 'danger');
                } else {
                    if ($file->move('uploads/game')) {
                        $data['image'] = $file->getName();
                        $result = $this->com->add($data, 'game');

                        if ($result) {
                            $this->session->setFlashdata('msg', 'Game added successfully');
                            $this->session->setFlashdata('msg_class', 'success');
                            return redirect()->to(admin_url('game/admin'));
                        } else {
                            $this->session->setFlashdata('msg', 'Failed to add');
                            $this->session->setFlashdata('msg_class', 'danger');
                            return redirect()->to(admin_url('game/add'));
                        }
                    } else {
                        $this->session->setFlashdata('msg', 'File upload failed');
                        $this->session->setFlashdata('msg_class', 'danger');
                    }
                }
            }
        }

        $data['categories'] = $this->game->getCategoryByAdmin(authUserId());
        $data['slot'] = $this->game->getSlot();
        echo view('layout/header');
        echo view('game/add', $data);
        echo view('layout/footer');
    }

    public function admin()
    {
        if (!user_can('manage.game')) {
			return view('errors/no_access');
		}

        $data['game'] = $this->game->getGames(
            authUser()
        );

        echo view('layout/header');
        echo view('game/admin', $data);
        echo view('layout/footer');
    }

    public function portalGames()
    {
        if (!user_can('manage.game')) {
			return view('errors/no_access');  
		}
        
        $data['portal_games'] = $this->game->getPortalGamesId(authUserId());
        $data['game_cats'] = $this->game->getAllCategory();

        echo view('layout/header');
        echo view('game/portal-games', $data);
        echo view('layout/footer');
    }

    public function savePortalGames()
    {
        if (!user_can('manage.game')) {
			return view('errors/no_access');  
		}
        $selected_games = $this->request->getPost('slected_game_cats');
        $this->game->savePortalGames($selected_games, authUserId());
        $this->session->setFlashdata('msg', 'Portal games saved successfully!');
        $this->session->setFlashdata('msg_class', 'success');

        return redirect()->to(admin_url('game/portal-games'));
    }

    public function status($status, $id)
    {
        $data = array(
            'id' => $id,
            'status' => $status
        );
        $where = array(
            'id' => $id
        );
        $result = $this->com->add($data, 'game', $where);
        if ($result) {
            $this->session->setFlashdata('msg', 'Status changed successfully');
            $this->session->setFlashdata('msg_class', 'success');
        } else {
            $this->session->setFlashdata('msg', 'Failed to change status');
            $this->session->setFlashdata('msg_class', 'danger');
        }
        return redirect()->to(admin_url('game/admin'));
    }

    public function edit($id)
    {
        if ($this->request->getMethod() == 'POST') {
            $data['id'] = $id;
            $data['name'] = strip_tags($this->request->getPost('name'));
            $data['cat_id'] = strip_tags($this->request->getPost('cat_id'));
            $data['slot_id'] = strip_tags($this->request->getPost('slot_id'));

            $playDays = $this->request->getPost('play_day');
            if (is_array($playDays) && !empty($playDays)) {
                $data['play_day'] = json_encode($playDays);
            } else {
                // If play_day is empty, set it to empty JSON array
                $data['play_day'] = json_encode([]);
            }

            $rules = [
                'name' => 'required',
                'cat_id' => 'required',
                'slot_id' => 'required'
            ];

            $validation = $this->validate($rules);
            if (!$validation) {
                $this->session->setFlashdata('msg', 'Please fix the errors below');
                $this->session->setFlashdata('msg_class', 'danger');
            } else {
                $where = array('id' => $id);
                $file = $this->request->getFile('image');

                if ($file && $file->isValid() && !$file->hasMoved()) {
                    if ($file->move('uploads/game')) {
                        $data['image'] = $file->getName();
                    } else {
                        $this->session->setFlashdata('msg', $file->getErrorString());
                        $this->session->setFlashdata('msg_class', 'danger');
                    }
                }

                $result = $this->com->add($data, 'game', $where);
                if ($result) {
                    $this->session->setFlashdata('msg', 'Game edited successfully');
                    $this->session->setFlashdata('msg_class', 'success');
                    return redirect()->to(admin_url('game/admin'));
                }
            }
        }

        $data['game'] = $this->com->get_data_by_id('game', $id);
        $data['categories'] = $this->game->getCategoryByAdmin(authUserId());
        $data['slot'] = $this->game->getSlot();

        echo view('layout/header');
        echo view('game/edit', $data);
        echo view('layout/footer');
    }
}