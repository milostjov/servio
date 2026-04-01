<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case ServiceAdmin = 'service_admin';
    case Staff = 'staff';
}
