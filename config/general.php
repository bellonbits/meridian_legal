<?php
/**
 * General Configuration
 *
 * @see \craft\config\GeneralConfig
 * @link https://craftcms.com/docs/5.x/reference/config/general.html
 */

use craft\config\GeneralConfig;
use craft\helpers\App;

$isProduction = App::env('CRAFT_ENVIRONMENT') === 'production';

return GeneralConfig::create()
    ->defaultWeekStartDay(1)
    ->omitScriptNameInUrls()
    ->preloadSingles()
    ->preventUserEnumeration()
    ->loginPath(false)
    ->enableTwigSandbox()
    ->sendPoweredByHeader(false)
    ->errorTemplatePrefix('_errors/')
    ->defaultSearchTermOptions([
        'subLeft' => true,
        'subRight' => true,
    ])
    ->enableGql(false)
    ->useSecureCookies($isProduction)
    ->csrfTokenName('MERIDIAN_CSRF_TOKEN')
    ->aliases([
        '@webroot' => dirname(__DIR__) . '/web',
        '@web' => App::env('PRIMARY_SITE_URL') ?: 'http://127.0.0.1:8080',
    ])
;
