<?php

namespace modules\meridian;

use Craft;
use craft\events\RegisterComponentTypesEvent;
use craft\events\RegisterTemplateRootsEvent;
use craft\events\RegisterUrlRulesEvent;
use craft\web\twig\variables\Cp;
use craft\events\RegisterCpNavItemsEvent;
use craft\web\UrlManager;
use craft\web\View;
use modules\meridian\twig\MeridianTwigExtension;
use yii\base\Event;
use yii\base\Module as BaseModule;

/**
 * Meridian Legal & Consulting custom Craft CMS 5 module.
 *
 * Provides enquiry submission handling, Control Panel enquiry management,
 * environment-safe analytics/maps Twig helpers, and reading-time utilities.
 */
class Module extends BaseModule
{
    public function init(): void
    {
        parent::init();

        Craft::setAlias('@modules/meridian', __DIR__);

        if (Craft::$app->getRequest()->getIsConsoleRequest()) {
            $this->controllerNamespace = 'modules\\meridian\\console\\controllers';
        } else {
            $this->controllerNamespace = 'modules\\meridian\\controllers';
        }

        // Register Twig extension
        Craft::$app->getView()->registerTwigExtension(new MeridianTwigExtension());

        // Register CP template root
        Event::on(
            View::class,
            View::EVENT_REGISTER_CP_TEMPLATE_ROOTS,
            function (RegisterTemplateRootsEvent $event) {
                $event->roots['meridian'] = __DIR__ . '/templates';
            }
        );

        // Register CP navigation item for Enquiries
        Event::on(
            Cp::class,
            Cp::EVENT_REGISTER_CP_NAV_ITEMS,
            function (RegisterCpNavItemsEvent $event) {
                $badgeCount = 0;
                try {
                    if (Craft::$app->getDb()->getTableSchema('{{%meridian_enquiries}}', true) !== null) {
                        $badgeCount = (int) (new \craft\db\Query())
                            ->from('{{%meridian_enquiries}}')
                            ->where(['status' => 'new'])
                            ->count();
                    }
                } catch (\Throwable) {
                    $badgeCount = 0;
                }

                $event->navItems[] = [
                    'url' => 'meridian/enquiries',
                    'label' => 'Enquiries',
                    'icon' => '@app/icons/envelope.svg',
                    'badgeCount' => $badgeCount,
                ];
            }
        );

        // Register CP URL rules
        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_CP_URL_RULES,
            function (RegisterUrlRulesEvent $event) {
                $event->rules['meridian/enquiries'] = 'meridian/cp-enquiries/index';
                $event->rules['meridian/enquiries/<id:\d+>'] = 'meridian/cp-enquiries/view';
                $event->rules['meridian/enquiries/update-status'] = 'meridian/cp-enquiries/update-status';
                $event->rules['meridian/enquiries/delete'] = 'meridian/cp-enquiries/delete';
            }
        );
    }
}
