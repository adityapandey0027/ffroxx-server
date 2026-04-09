<?php

/**
 * The goal of this file is to allow developers a location
 * where they can overwrite core procedural functions and
 * replace them with their own. This file is loaded during
 * the bootstrap process and is called during the framework's
 * execution.
 *
 * This can be looked at as a `master helper` file that is
 * loaded early on, and may also contain additional functions
 * that you'd like to use throughout your entire application
 *
 * @see: https://codeigniter.com/user_guide/extending/common.html
 */

use App\DTO\AuthUser;

if (! function_exists('authUser')) {
    function authUser(): ?AuthUser
    {
        $data = session('user');

        if (! is_array($data) ) {
            return null;
        }

        return new AuthUser(
            user_id: $data['user_id'],
            name:    $data['name'],
            email:   $data['email'],
            role:    $data['role']
        );
    }
}

/**
 * Get auth user id
 *
 * @return null|int
 */
function authUserId(): null|int {
    return authUser()?->user_id;
}

/**
 * Get auth user role
 *
 * @return string|null
 */
function authUserRole(): string|null {
   return authUser()?->role;
}

/**
 * Check is user admin
 *
 * @return boolean
 */
function isUserAdmin(): bool {
    $user_role = authUserRole();
    return $user_role === ROLE_ADMIN ? true: false;
}

/**
 * Get admin id from client id
 *
 * @param string $client_id
 * @return int|null
 */
function getAdminIdFromClientId(string $client_id)  {
    $db = db_connect();

    $sql = "SELECT
        id
    FROM tbl_admin_login
    WHERE client_id = ?
    LIMIT 1";

    $result = $db->query($sql, [$client_id])->getRow();
    if( !is_null($result) ) {
        return $result->id;
    }

    return null;
}


/**
 * Get user permissions by role id
 *
 * @param int $role_id
 * @return array
 */
function getUserPermsByRoleId(int $role_id): array {
    $db = \Config\Database::connect();

    $sql = "SELECT
        CONCAT_WS('.', LOWER(mc.name), LOWER(m.name) ) AS module_actions
    FROM permissions p
    INNER JOIN module_actions mc ON mc.id = p.module_action_id
    INNER JOIN modules m ON m.id = mc.module_id
    WHERE p.role_id = $role_id";

    $data = $db->query($sql)->getResultArray();

    if( empty($data) ) {
        return [];
    }

    return array_column($data, 'module_actions');
}

/**
 * Generate admin URL with the correct path prefix
 * Use this instead of base_url() for all admin redirects
 *
 * @param string $path - The route path (e.g., 'dashboard', 'login', 'account/list')
 * @return string - Full admin URL
 */
function admin_url(string $path = ''): string
{
    $adminPath = defined('ADMIN_PATH') ? ADMIN_PATH : 'admin-portal-xyz';
    return base_url($adminPath . '/' . ltrim($path, '/'));
}