<?php

namespace App\Support;

/** The three roles the platform recognises. */
final class Roles
{
    public const CLIENT       = 'client';
    public const RECEPTIONIST = 'receptionniste';
    public const MANAGER      = 'gerant';

    public const ALL = [self::CLIENT, self::RECEPTIONIST, self::MANAGER];

    /** Roles allowed behind the desk. */
    public const STAFF = [self::RECEPTIONIST, self::MANAGER];
}
