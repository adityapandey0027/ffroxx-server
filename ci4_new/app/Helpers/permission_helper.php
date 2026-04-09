<?php

/**
 * Check permission for logged-in user
 * @param string $module
 * @param string $action (view|insert|edit|delete)
 * @return bool
 */
function user_can(string $permission) : bool {
    $session = \Config\Services::session();
    $user_permissions = $session->get('permissions') ?? [];

    return in_array($permission, $user_permissions);
}