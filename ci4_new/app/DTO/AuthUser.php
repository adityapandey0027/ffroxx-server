<?php

namespace App\DTO;

final class AuthUser
{
    public function __construct(
        public readonly int $user_id,
        public readonly string $name,
        public readonly string $email,
        public readonly string $role
    ) {}
}