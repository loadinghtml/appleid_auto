<?php
declare (strict_types=1);

namespace app\service;

use think\facade\Session;

class CsrfToken
{
    public static function get(): string
    {
        $token = Session::get('csrf_token');
        if (!is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));
            Session::set('csrf_token', $token);
        }
        return $token;
    }

    public static function verify($provided): bool
    {
        $expected = Session::get('csrf_token');
        return is_string($provided) && is_string($expected) && $expected !== ''
            && hash_equals($expected, $provided);
    }
}
