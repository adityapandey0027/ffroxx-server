<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        // Check if user is logged in
        $session = session();
        $user_session = $session->get('user');

        if (!empty($user_session)) {
            // User is logged in, redirect to dashboard
            return redirect()->to(admin_url('dashboard'));
        } else {
            // User not logged in, redirect to login
            return redirect()->to(admin_url('login'));
        }
    }
}
