<?php

namespace UpiGateway;

/** Who can do what. The owner can do everything. */
class Access
{
    public const ROLES = [
        'staff'     => 'Staff',
        'developer' => 'Developer',
    ];

    /** permission => roles allowed besides the owner */
    public const PERMISSIONS = [
        'view'            => ['staff', 'developer'], // home, payments, verification
        'payments.manage' => ['staff'],              // create links, cancel
        'payments.export' => ['staff'],
        'webhooks.resend' => ['staff', 'developer'],
        'services'        => ['staff'],
        'developers'      => ['developer'],          // API keys, webhook tests
        'payments.approve' => [],
        'settings'        => [],
        'users'           => [],
        'activity'        => [],
    ];

    public static function can(string $role, string $permission): bool
    {
        return isset(self::PERMISSIONS[$permission]) && ($role === 'owner' || in_array($role, self::PERMISSIONS[$permission], true));
    }
}
