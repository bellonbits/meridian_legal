<?php
/**
 * Craft CMS Web Application Config
 *
 * Trusts reverse proxy headers (X-Forwarded-Proto, X-Forwarded-Host, X-Forwarded-For)
 * when running behind Vercel and DigitalOcean's load balancer / App Platform.
 */

use craft\helpers\App;

$isProduction = App::env('CRAFT_ENVIRONMENT') === 'production';

return [
    'components' => [
        'request' => function () use ($isProduction) {
            $config = App::webRequestConfig();
            if ($isProduction) {
                $config['trustedHosts'] = ['0.0.0.0/0', '::/0'];
            }
            /** @var craft\web\Request $request */
            $request = Craft::createObject($config);
            $request->csrfCookie = Craft::cookieConfig([], $request);
            return $request;
        },
    ],
];
