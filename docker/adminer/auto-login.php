<?php

declare(strict_types=1);

use Adminer\Plugin;

final class AdminerAutoLogin extends Plugin
{
    public function __construct()
    {
        $server = getenv('DB_HOST');
        $username = getenv('DB_USERNAME');

        $_GET['server'] ??= $server;
        $_GET['username'] ??= $username;
        $_GET['db'] ??= getenv('DB_DATABASE');

        Adminer\set_password('server', $server, $username, getenv('DB_PASSWORD'));
    }
}

return new AdminerAutoLogin;
