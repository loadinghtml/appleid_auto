<?php

namespace App\Services;

class AppleAuto
{
    private $shareUrl;
    private $shareOrigin;

    public function __construct()
    {
        $settings = MetronSetting::getPublicSetting();
        $this->shareUrl = $settings['appleauto_share_url'] ?? '';
        $this->shareOrigin = $settings['appleauto_share_origin'] ?? ($_ENV['baseUrl'] ?? '');
    }

    public function accounts($onlyHealthy = true)
    {
        try {
            $data = json_decode($this->request(), true);
            if (!is_array($data) || ($data['status'] ?? false) !== true
                || ($data['code'] ?? null) !== 200 || !isset($data['accounts'])
                || !is_array($data['accounts'])) {
                return [];
            }
            $accounts = [];
            foreach ($data['accounts'] as $account) {
                if (!is_array($account) || ($onlyHealthy && ($account['status'] ?? false) !== true)
                    || !isset($account['username'], $account['password'])
                    || !is_string($account['username']) || !is_string($account['password'])
                    || $account['username'] === '' || $account['password'] === '') {
                    continue;
                }
                $accounts[] = [
                    'username' => $account['username'],
                    'password' => $account['password'],
                ];
            }
            return $accounts;
        } catch (\Exception $error) {
            return [];
        }
    }

    protected function request()
    {
        if (!is_string($this->shareUrl) || !is_string($this->shareOrigin)
            || !filter_var($this->shareUrl, FILTER_VALIDATE_URL)
            || parse_url($this->shareUrl, PHP_URL_SCHEME) !== 'https'
            || preg_match('/[\r\n]/', $this->shareOrigin)) {
            throw new \RuntimeException('AppleAuto API is not configured');
        }
        $context = stream_context_create([
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
            'http' => [
                'method' => 'GET', 'timeout' => 5,
                'ignore_errors' => true, 'follow_location' => 0,
                'header' => ['Origin: ' . $this->shareOrigin, 'Accept: application/json'],
            ],
        ]);
        $result = @file_get_contents($this->shareUrl, false, $context);
        if ($result === false || !isset($http_response_header[0])
            || !preg_match('/^HTTP\/\S+\s+200(?:\s|$)/', $http_response_header[0])) {
            throw new \RuntimeException('AppleAuto API unavailable');
        }
        return $result;
    }
}
