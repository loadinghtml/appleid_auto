<?php

namespace App\Services;

class AppleAccountCheck
{
    public function check($username, $password)
    {
        try {
            $result = $this->request($username, $password);
            $status = (int) ($result['status'] ?? 0);
            $errno = (int) ($result['errno'] ?? 0);
            if ($errno !== 0 || $status === 0) {
                $hint = $errno === 60 ? '请检查服务器 CA 证书' : ($errno === 28 ? '连接超时' : '请检查服务器网络');
                return $this->failure('network_error', 'Apple 检测连接失败（cURL ' . $errno . '），' . $hint, $status);
            }
            if ($status === 403 || $status === 429) {
                return $this->failure('request_rejected', 'Apple 拒绝检测请求（HTTP ' . $status . '），无法据此判断账号密码是否正确', $status);
            }
            if ($status < 200 || $status >= 500) {
                return $this->failure('http_error', 'Apple 检测接口返回异常（HTTP ' . $status . '）', $status);
            }
            $data = is_string($result['body'] ?? null) ? json_decode($result['body'], true) : null;
            if (!is_array($data)) {
                return $this->failure('invalid_response', 'Apple 返回非 JSON 响应（HTTP ' . $status . '），当前检测方式无法判断账号状态', $status);
            }
            $code = $data['serviceErrors'][0]['code'] ?? null;
            if (!is_string($code) && !is_int($code)) $code = null;
            if ((string) $code === '-20209') return ['ret' => 0, 'code' => '-20209', 'msg' => 'Apple ID 已被锁定'];
            if ((string) $code === '-20101') return ['ret' => 0, 'code' => '-20101', 'msg' => 'Apple ID 或密码不正确'];
            if (empty($data['serviceErrors']) && ($data['authType'] ?? null) === 'sa') {
                return ['ret' => 1, 'code' => 'sa', 'msg' => '账号状态正常'];
            }
            // Only expose bounded identifiers, never credentials or upstream bodies.
            if ($code !== null && preg_match('/\A-?[A-Za-z0-9_.-]{1,64}\z/', (string) $code)) {
                return $this->failure('apple_error', 'Apple 返回未支持的检测结果（HTTP ' . $status . '，错误码 ' . $code . '）', $status);
            }
            $authType = $data['authType'] ?? null;
            if (is_string($authType) && preg_match('/\A[A-Za-z0-9_-]{1,32}\z/', $authType)) {
                return $this->failure('unsupported_auth', 'Apple 返回其他认证流程（' . $authType . '，HTTP ' . $status . '），当前检测方式无法确认账号状态', $status);
            }
            return $this->failure('unknown_response', 'Apple 返回未知响应结构（HTTP ' . $status . '），当前检测方式无法确认账号状态', $status);
        } catch (\Throwable $error) {
            return $this->failure('execution_error', '检测服务执行异常，请检查 PHP cURL 扩展及运行环境');
        }
    }

    private function failure($code, $message, $status = 0)
    {
        return ['ret' => 0, 'code' => $code, 'msg' => $message, 'http_status' => $status];
    }

    protected function request($username, $password)
    {
        $curl = curl_init('https://idmsa.apple.com/appleauth/auth/signin');
        curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_POSTFIELDS => json_encode(['accountName' => $username, 'rememberMe' => false, 'password' => $password]),
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/79.0.3945.130 Safari/537.36',
            CURLOPT_ENCODING => '', CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2]);
        try {
            $body = curl_exec($curl);
            return ['status' => curl_getinfo($curl, CURLINFO_HTTP_CODE), 'errno' => curl_errno($curl), 'body' => $body];
        } finally {
            curl_close($curl);
        }
    }
}
