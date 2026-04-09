<?php

namespace App\Policies;

use CodeIgniter\Database\BaseBuilder;
use App\DTO\AuthUser;

final class AdminPolicy
{
    public static function scope(
        BaseBuilder|string $builder,
        AuthUser $user,
        string $adminColumn = 'admin_id'
    ): BaseBuilder|string {
        // Admin can see everything
        if ($user->role === 'admin') {
            return $builder;
        }

        // Query Builder usage
        if ($builder instanceof BaseBuilder) {
            return $builder->where($adminColumn, $user->user_id);
        }

        // Raw SQL condition (safe numeric cast)
        $condition = sprintf(
            '%s = %d',
            $adminColumn,
            (int) $user->user_id
        );

        // Append safely
        return trim($builder)
            ? $builder . ' AND ' . $condition
            : $condition;
    }
}