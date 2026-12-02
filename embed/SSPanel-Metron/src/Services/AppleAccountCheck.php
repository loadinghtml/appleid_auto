<?php

namespace App\Services;

class AppleAccountCheck
{
    public function check($username, $password)
    {
        $failure = ['ret' => 0, 'msg' => '暂时无法检测账号，请稍后重试'];
        try {
            $result = $this->request($username, $password);
            if ($result['status'] < 200 || $result['status'] >= 500 || !is_string($result['body'])) return $failure;
            $data = json_decode($result['body'], true);
            if (!is_array($data)) return $failure;
            $code = $data['serviceErrors'][0]['code'] ?? null;
            if (!is_string($code) && !is_int($code)) $code = null;
            if ((string) $code === '-20209') return ['ret' => 0, 'code' => '-20209', 'msg' => 'Apple ID 已被锁定'];
            if ((string) $code === '-20101') return ['ret' => 0, 'code' => '-20101', 'msg' => 'Apple ID 或密码不正确'];
            if (empty($data['serviceErrors']) && ($data['authType'] ?? null) === 'sa') {
                return ['ret' => 1, 'code' => 'sa', 'msg' => '账号状态正常'];
            }
        } catch (\Throwable $error) {
            // Do not expose credentials, upstream bodies or transport details.
        }
        return $failure;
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
            $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            return ['status' => $status, 'body' => $body];
        } finally {
            curl_close($curl);
        }
    }
}
