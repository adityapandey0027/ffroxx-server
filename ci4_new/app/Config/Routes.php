<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
// ========================================
// IMPORTANT: ADMIN PANEL IS NOW AT OBSCURED PATH
// Access admin at: https://ffroxx.com/admin-portal-xyz/
// CHANGE 'admin-portal-xyz' TO YOUR OWN SECRET PATH
// ========================================

$routes->group('admin-portal-xyz', ['namespace' => 'App\Controllers'], function ($routes) {
    $routes->add('/', 'Home::index');
    $routes->add('login', 'Login::index');
    $routes->match(['GET', 'POST'], 'login', 'Login::index');
    $routes->get('logout', 'Login::logout');
    $routes->get('result/(:num)', 'Result::index/$1');

    // Admin Panel Routes
    $routes->get('dashboard', 'Dashboard::index');
    $routes->match(['GET', 'POST'], 'dashboard/notification', 'Dashboard::notification');
    $routes->match(['GET', 'POST'], 'dashboard/sendNotification', 'Dashboard::sendNotification');
    $routes->match(['GET', 'POST'], 'dashboard/sendImportantNotification', 'Dashboard::sendImportantNotification');

    $routes->get('account/list', 'Account::list');
    $routes->get('account/inactivelist', 'Account::inactivelist');
    $routes->match(['GET', 'POST'], 'account/(:any)', 'Account::$1');
    // Specific approve routes with parameters - must come before generic route
    $routes->match(['GET'], 'approve/approve_deposit/(:num)', 'Approve::approve_deposit/$1');
    $routes->match(['GET'], 'approve/approve_withdraw_action/(:num)/(:any)', 'Approve::approve_withdraw_action/$1/$2');
    $routes->match(['GET', 'POST'], 'approve/reject_deposit/(:num)/(:any)', 'Approve::reject_deposit/$1/$2');
    $routes->match(['GET', 'POST'], 'approve/reject_withdraw/(:num)', 'Approve::reject_withdraw/$1');
    // Generic catch-all for other approve routes
    $routes->match(['GET', 'POST'], 'approve/(:any)', 'Approve::$1');
    $routes->match(['GET', 'POST'], 'game', 'Game::index');
    $routes->get('game/portal-games', 'Game::portalGames');
    $routes->post('game/portal-games', 'Game::savePortalGames', ['as' => 'game.save_portal_games']);
    $routes->match(['GET', 'POST'], 'game/(:any)', 'Game::$1');
    // Specific master routes with parameters - must come before generic route
    $routes->get('master/catStatus/(:any)/(:num)', 'Master::catStatus/$1/$2');
    // Game Rules routes - must come before generic master route
    $routes->get('master/gameRules', 'GameRules::index');
    $routes->match(['GET', 'POST'], 'master/gameRules/edit/(:any)', 'GameRules::edit/$1');
    $routes->match(['GET', 'POST'], 'master/gameRules/add', 'GameRules::addSection');
    $routes->post('master/gameRules/update', 'GameRules::update');
    $routes->get('master/gameRules/status/(:any)/(:num)', 'GameRules::status/$1/$2');
    $routes->get('master/gameRules/delete/(:num)', 'GameRules::delete/$1');
    $routes->get('master/gameRules/moveUp/(:num)', 'GameRules::moveUp/$1');
    $routes->get('master/gameRules/moveDown/(:num)', 'GameRules::moveDown/$1');
    // Generic catch-all for other master routes
    $routes->match(['GET', 'POST'], 'master/(:any)', 'Master::$1');
    $routes->post('master/reorder-categories', 'Master::reorderCategories');
    // Money report routes - must come before generic money route
    $routes->get('money/addition-report', 'Money::additionReport');
    $routes->get('money/withdrawal-report', 'Money::withdrawalReport');
    $routes->match(['GET', 'POST'], 'money/(:any)', 'Money::$1');
    $routes->match(['GET', 'POST'], 'playhistory', 'Playhistory::index');
    $routes->match(['GET', 'POST'], 'playhistory/(:any)', 'Playhistory::$1');
    $routes->match(['GET', 'POST'], 'report', 'Report::index');
    $routes->match(['GET', 'POST'], 'report/(:any)', 'Report::$1');
    $routes->match(['GET', 'POST'], 'result/(:any)', 'Result::$1');
    $routes->match(['GET', 'POST'], 'settings', 'Settings::index');
    $routes->match(['GET', 'POST'], 'settings/(:any)', 'Settings::$1');

    $routes->get('admin-users/admin', 'AdminUsers::admin');
    $routes->match(['GET', 'POST'], 'admin-users/add', 'AdminUsers::add');
    $routes->match(['GET', 'POST'], 'admin-users/edit/(:num)', 'AdminUsers::edit/$1');
    $routes->get('admin-users/delete/(:num)', 'AdminUsers::delete/$1');
    $routes->get('admin-users/status/(:any)/(:num)', 'AdminUsers::status/$1/$2');

    $routes->get('roles', 'Roles::index');
    $routes->match(['GET', 'POST'], 'roles/add', 'Roles::add');
    $routes->match(['GET', 'POST'], 'roles/edit/(:num)', 'Roles::edit/$1');
    $routes->get('roles/delete/(:num)', 'Roles::delete/$1');

    $routes->get('roles/permissions/(:num)', 'Roles::permissions/$1');
    $routes->post('roles/permissions/(:num)', 'Roles::savePermissions/$1');

    // Migration Routes
    $routes->get('migrate-wallet-balances', 'MigrateWalletBalances::index');
});

// API Routes - explicit routes to bypass Auto Routing method-prefix requirement
$routes->group('api', function ($routes) {
    // Time
    $routes->get('gettime', 'Api::gettime');

    // Authentication
    $routes->post('verify_mobile', 'Api::verify_mobile');
    $routes->post('verify-mobile', 'Api::verify_mobile'); // Alias for frontend compatibility
    $routes->post('signup', 'Api::signup');
    $routes->post('testsignup', 'Api::testsignup'); // Test signup - bypasses SMS
    $routes->post('signin', 'Api::signin');
    $routes->post('reset_password', 'Api::reset_password');
    $routes->post('validateOtp', 'Api::validateOtp');
    $routes->post('sendOtp', 'Api::sendOtp');

    // Device Token
    $routes->post('save_device_token', 'Api::save_device_token');
    $routes->post('remove_device_token', 'Api::remove_device_token');

    // Customer Info
    $routes->get('customer_info/(:any)', 'Api::customer_info/$1');
    $routes->get('wallet_balance/(:any)', 'Api::wallet_balance/$1');
    $routes->get('account_info/(:any)', 'Api::account_info/$1');
    $routes->post('edit_account', 'Api::edit_account');

    // Content
    $routes->get('news', 'Api::news');
    $routes->get('carousel', 'Api::carousel');
    $routes->get('categories', 'Api::categories');
    $routes->get('game-rules', 'Api::gameRules');
    $routes->match(['GET', 'POST'], 'games', 'Api::games');
    $routes->get('settings', 'Api::settings');
    $routes->get('support_details', 'Api::support_details');

    // Deposit/Withdraw
    $routes->post('deposit_request', 'Api::deposit_request');
    $routes->get('deposit_history/(:any)', 'Api::deposit_history/$1');
    $routes->post('withdraw_request', 'Api::withdraw_request');
    $routes->get('withdraw_history/(:any)', 'Api::withdraw_history/$1');

    // Bidding
    $routes->post('add_bidding', 'Api::add_bidding');
    $routes->match(['GET', 'POST'], 'bid_history', 'Api::bid_history');
    $routes->match(['GET', 'POST'], 'game_result', 'Api::game_result');

    // Transactions
    $routes->get('transactions', 'Api::transactions');
    $routes->get('new_transactions', 'Api::new_transactions');
    $routes->get('modified_transactions', 'Api::modified_transactions');
    $routes->get('all_transactions', 'Api::all_transactions');
    $routes->get('trans', 'Api::trans');

    // Push Notifications
    $routes->match(['GET', 'POST'], 'test_push', 'Api::test_push');
    $routes->get('fetch_notifications/(:any)', 'Api::fetch_notifications/$1');

    // Utility
    $routes->get('generate_customer_codes', 'Api::generate_customer_codes');
});

// Notification Worker Routes (for cPanel cron)
$routes->get('notification-worker/process', 'NotificationWorkerWeb::process');
$routes->get('notification-worker/status', 'NotificationWorkerWeb::status');

$routes->setAutoRoute(false);

$routes->set404Override(function () {
    $uri = service('uri')->getPath();

    // If API → return JSON
    if (strpos($uri, 'api') === 0) {
        return service('response')
            ->setStatusCode(404)
            ->setJSON([
                'status' => 404,
                'message' => 'API route not found'
            ]);
    }

    // Otherwise → redirect to admin login
    return redirect()->to('/admin-portal-xyz/login');
});