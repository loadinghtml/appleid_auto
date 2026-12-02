<?php
declare (strict_types=1);

namespace app\middleware;

use app\service\CsrfToken;
use Closure;

class Csrf
{
    public function handle($request, Closure $next)
    {
        if (!in_array(strtoupper($request->method()), ['GET', 'HEAD', 'OPTIONS'], true)) {
            // Query-string tokens are deliberately not accepted.
            $token = $request->header('x-csrf-token') ?? $request->post('_csrf');
            if (!CsrfToken::verify($token)) {
                return json(['status' => false, 'msg' => '页面已过期，请刷新后重试'], 403,
                    ['Cache-Control' => 'no-store']);
            }
        }
        return $next($request)->header(['Cache-Control' => 'no-store']);
    }
}
