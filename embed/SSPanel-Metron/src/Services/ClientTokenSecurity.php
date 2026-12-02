<?php

namespace App\Services;

use App\Models\Token;
use App\Models\User;
use RuntimeException;

class ClientTokenSecurity
{
    public static function saveCredentials(User $user)
    {
        return $user->getConnection()->transaction(function () use ($user) {
            // Login takes the same row lock through token issuance. This prevents
            // a login verified with old credentials from outliving revocation.
            $current = User::where('id', '=', $user->id)->lockForUpdate()->first();
            if ($current === null) {
                throw new RuntimeException('账号不存在');
            }
            foreach (['pass', 'ga_enable', 'ga_token'] as $field) {
                if ((string) $current->$field !== (string) $user->getOriginal($field)) {
                    throw new RuntimeException('安全设置已变更，请刷新后重试');
                }
            }
            if (!$user->save()) {
                throw new RuntimeException('保存安全设置失败');
            }
            // Credential update and revocation commit or roll back together.
            Token::where('user_id', '=', $user->id)->where('token', 'like', 'bettbox:%')->delete();
            return true;
        });
    }
}
