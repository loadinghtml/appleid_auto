<?php

namespace App\Controllers\Api\Client;

use App\Controllers\Api\Token\DB;
use App\Controllers\LinkController;
use App\Models\User;
use App\Services\MetronSetting;
use App\Utils\{GA, Hash, Tools};

class MetronClientController
{
    private function tokenKey($value)
    {
        // A client bearer token cannot be used against legacy APIs returning
        // full user models. Store a separate, hashed lookup key in the old table.
        return 'bettbox:' . hash_hmac('sha256', $value, (string) $_ENV['key']);
    }

    public function login($request, $response, $args)
    {
        $response = $response->withHeader('Cache-Control', 'no-store');
        $email = $request->getParam('email');
        $password = $request->getParam('passwd');
        $code = $request->getParam('code', '');
        if (!is_string($email) || strlen($email) > 254
            || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false
            || !is_string($password) || $password === '' || strlen($password) > 1024
            || strpos($password, "\0") !== false
            || !is_string($code) || ($code !== '' && preg_match('/\A[0-9]{6}\z/', $code) !== 1)) {
            return $response->withJson(['ret' => 0, 'msg' => '登录参数无效：请检查邮箱、密码长度和六位动态验证码']);
        }
        $email = strtolower(trim($email));
        return (new User())->getConnection()->transaction(function () use ($response, $email, $password, $code) {
            // The security-setting hooks take the same lock before revocation.
            $user = User::where('email', '=', $email)->lockForUpdate()->first();
            if ($user === null || !Hash::checkPassword($user->pass, $password)) {
                return $response->withJson(['ret' => 0, 'msg' => '邮箱或密码错误']);
            }
            if ((int) $user->enable !== 1) {
                return $response->withJson(['ret' => 0, 'msg' => '账号已停用']);
            }
            if ($user->ga_enable == 1 && ($code === '' || !(new GA())->verifyCode($user->ga_token, $code))) {
                return $response->withJson(['ret' => 0, 'msg' => '请输入正确的两步验证码']);
            }
            $value = 'bb1_' . Tools::genToken();
            $expiry = time() + 3600 * 24 * 7;
            if (!(new DB())->store($this->tokenKey($value), $user, $expiry)) {
                return $response->withJson(['ret' => 0, 'msg' => '登录失败，请稍后重试']);
            }
            return $response->withJson(['ret' => 1, 'data' => ['token' => $value, 'user_id' => $user->id]]);
        });
    }

    private function token($request)
    {
        $value = $request->getParam('access_token');
        if (!is_string($value) || preg_match('/\Abb1_[a-zA-Z0-9]{64}\z/', $value) !== 1) {
            return null;
        }
        $token = (new DB())->get($this->tokenKey($value));
        if ($token === null || (int) $token->expireTime <= time()) {
            return null;
        }
        return $token;
    }

    public function session($request, $response, $args)
    {
        $response = $response->withHeader('Cache-Control', 'no-store');
        $token = $this->token($request);
        $user = $token === null ? null : User::find($token->userId);
        if ($user === null || (int) $user->enable !== 1) {
            return $response->withJson(['ret' => -1, 'msg' => '登录已失效，请重新登录']);
        }
        // Explicitly select the client profile without changing the panel default.
        if (!isset($_ENV['Clash_Profiles']['maomaoyun'])
            || !is_array($_ENV['Clash_Profiles']['maomaoyun'])) {
            return $response->withJson(['ret' => 0, 'msg' => '客户端专用订阅方案未配置，请联系管理员']);
        }
        $links = LinkController::getSubinfo($user, 0);
        $subscriptionUrl = $links['clash'];
        if (strpos($subscriptionUrl, 'profiles=maomaoyun') === false) {
            $subscriptionUrl .= strpos($subscriptionUrl, '?') === false ? '?' : '&';
            $subscriptionUrl .= 'profiles=maomaoyun';
        }
        $level = (int) $user->class;
        $levels = MetronSetting::get('user_level');
        $lifetimeExpiry = $user->class_expire === '1989-06-04 00:05:00';
        $unlimited = $level > 0 && $lifetimeExpiry;
        $membershipExpiry = $lifetimeExpiry ? false : strtotime((string) $user->class_expire);
        $accountExpiry = strtotime((string) $user->expire_in);
        return $response->withJson([
            'ret' => 1,
            'data' => [
                'subscription_url' => $subscriptionUrl,
                'expire_time' => (int) $token->expireTime,
                'account' => [
                    'name' => (string) $user->user_name,
                    'level' => $level,
                    'level_name' => is_array($levels) && isset($levels[$level])
                        ? (string) $levels[$level] : null,
                    'membership_unlimited' => $unlimited,
                    'membership_expire_at' => $membershipExpiry === false ? null : $membershipExpiry,
                    'account_expire_at' => $accountExpiry === false ? null : $accountExpiry,
                    'upload_bytes' => max(0, (int) $user->u),
                    'download_bytes' => max(0, (int) $user->d),
                    'total_bytes' => max(0, (int) $user->transfer_enable),
                    'speed_limit_mbps' => max(0, (float) $user->node_speedlimit),
                    'device_limit' => max(0, (int) $user->node_connector),
                ],
            ],
        ]);
    }

    public function support($request, $response, $args)
    {
        $response = $response->withHeader('Cache-Control', 'no-store');
        $token = $this->token($request);
        $user = $token === null ? null : User::find($token->userId);
        if ($user === null || (int) $user->enable !== 1) {
            return $response->withJson(['ret' => -1, 'msg' => '登录已失效，请重新登录']);
        }
        // Do not make conversation identities guessable even if a panel kept
        // its example global key. Never return the per-user secret itself.
        $userSecret = (string) $user->uuid;
        if ($userSecret === '') {
            $userSecret = (string) $user->pass;
        }
        $supportKey = hash('sha256', (string) $_ENV['key'] . "\0" . $userSecret);
        return $response->withJson([
            'ret' => 1,
            'data' => [
                // A private Crisp-only identity, not an API/SS/VLESS credential.
                'token' => hash_hmac('sha256', 'bettbox-crisp|' . rtrim((string) $_ENV['baseUrl'], '/') . '|' . $user->id, $supportKey),
                'email' => (string) $user->email,
                'nickname' => (string) $user->user_name,
                'fields' => [
                    'ID' => (int) $user->id,
                    'VIP' => (int) $user->class,
                    'VIP_Time' => (string) $user->class_expire,
                    'Online' => max(0, (int) $user->online_ip_count()),
                    'Money' => '¥ ' . number_format((float) $user->money, 2, '.', ''),
                    'Traffic' => (string) $user->unusedTraffic(),
                    'Last_Time' => (string) $user->lastSsTime(),
                    'Reg_Time' => (string) $user->reg_date,
                    'Update_Time' => date('Y-m-d H:i:s'),
                ],
            ],
        ]);
    }

    public function logout($request, $response, $args)
    {
        $token = $this->token($request);
        if ($token !== null) {
            (new DB())->delete($token->token);
        }
        return $response->withHeader('Cache-Control', 'no-store')
            ->withJson(['ret' => 1]);
    }
}
