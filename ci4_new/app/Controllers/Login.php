<?php

namespace App\Controllers;

use App\Models\Login_model;

class Login extends BaseController
{
    public function index()
    {
        if (
            !$this->validate([
                'email' => 'required',
                'password' => 'required'
            ])
        ) {
            return view('login/index');
        } else {
            $email = $this->request->getPost('email');
            $password = $this->request->getPost('password');

            try {
                $loginModel = new Login_model();
                $userData = $loginModel->validate_login($email, $password);

                $this->session->regenerate();
                $this->session->set('user', [
                    'user_id' => $userData['id'],
                    'name'    => $userData['full_name'],
                    'email'   => $userData['email'],
                    'role'    => $userData['role']
                ]);
                
                // Mark session as modified to ensure it's saved
                $this->session->markAsFlashdata('_ci_previous_url');

                // Set logged in flag
                $this->session->set('is_logged_in', true);
                $this->session->set([
                    'permissions' => getUserPermsByRoleId($userData['role_id'])
                ]);

                return redirect()->to(admin_url('dashboard'));
            } catch( \Exception $e ) {
                $this->session->setFlashdata('msg', $e->getMessage());
                $this->session->setFlashdata('msg_class', 'danger');
                return redirect()->to(admin_url('login'));
            }
        }
    }

    public function logout()
    {
        $this->session->destroy();
        return redirect()->to(admin_url('login'));
    }
}
