<?php
/**
 * Yii Application Config
 *
 * @link https://craftcms.com/docs/5.x/reference/config/app.html
 */

use craft\helpers\App;
use modules\meridian\Module as MeridianModule;

return [
    'id' => App::env('CRAFT_APP_ID') ?: 'CraftCMS',
    'modules' => [
        'meridian' => MeridianModule::class,
    ],
    'bootstrap' => ['meridian'],
];
