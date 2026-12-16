<?php

namespace Tualo\Office\MailInbox\Routes;

use Tualo\Office\Basic\Route as BasicRoute;
use Tualo\Office\Basic\Scopes\BasicScope;
use Tualo\Office\Basic\RouteSecurityHelper;

class Js extends \Tualo\Office\Basic\RouteWrapper
{
    public static function scope(): string
    {
        return BasicScope::identifier();
    }
    public static function register()
    {
        BasicRoute::add('/mail-inbox/(?P<file>[\/.\w\d\-\_]+)' . '.js', function ($matches) {
            RouteSecurityHelper::serveSecureStaticFile(
                $matches['file'] . '.js',
                dirname(__DIR__, 1) . '/js/lazy/',
                ['js'],
                ['js' => 'application/javascript']
            );
            BasicRoute::$finished = true;
        }, ['get'], true, [], self::scope());
    }
}
