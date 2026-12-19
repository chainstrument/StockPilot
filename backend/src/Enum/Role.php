<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Rôle d'un utilisateur. La hiérarchie (ADMIN > MANAGER > VIEWER) est déclarée
 * dans config/packages/security.yaml.
 */
enum Role: string
{
    case Admin = 'ROLE_ADMIN';
    case Manager = 'ROLE_MANAGER';
    case Viewer = 'ROLE_VIEWER';
}
