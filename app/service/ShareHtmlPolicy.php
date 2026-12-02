<?php
declare (strict_types=1);

namespace app\service;

use HTMLPurifier;
use HTMLPurifier_Config;

class ShareHtmlPolicy
{
    public static function clean(string $html): string
    {
        static $purifier;
        if ($purifier === null) {
            $config = HTMLPurifier_Config::createDefault();
            $config->set('Core.Encoding', 'UTF-8');
            $config->set('HTML.Allowed', 'p,br,b,strong,i,em,u,s,ul,ol,li,a[href|title],'
                . 'img[src|alt|title|width|height],h1,h2,h3,h4,blockquote,pre,code,hr,div,span,'
                . 'table,thead,tbody,tr,th,td');
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
            // No scripts, forms, frames, event handlers, CSS, SVG or embedded objects.
            $config->set('Cache.DefinitionImpl', null);
            $purifier = new HTMLPurifier($config);
        }
        return $purifier->purify($html);
    }
}
