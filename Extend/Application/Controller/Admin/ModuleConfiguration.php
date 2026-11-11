<?php
/**
 * Wallee OXID
 *
 * This OXID module enables to process payments with Wallee (https://www.wallee.com/).
 *
 * @package Whitelabelshortcut\Wallee
 * @author customweb GmbH (http://www.customweb.com/)
 * @license http://www.apache.org/licenses/LICENSE-2.0  Apache Software License (ASL 2.0)
 */


namespace Wle\Wallee\Extend\Application\Controller\Admin;

use Monolog\Logger;
use Wle\Wallee\Core\WalleeModule;
use Wle\Wallee\Core\Service\PaymentService;
use Wle\Wallee\Core\Webhook\Service as WebhookService;

/**
 * Class BasketItem.
 * Extends \OxidEsales\Eshop\Application\Controller\Admin\ModuleConfiguration.
 *
 * @mixin \OxidEsales\Eshop\Application\Controller\Admin\ModuleConfiguration
 */
class ModuleConfiguration extends ModuleConfiguration_parent
{

    public function init()
    {
        if ($this->getEditObjectId() == WalleeModule::instance()->getId() && $this->getFncName() !== 'saveConfVars') {
            // if plugin was inactive before and has settings changed (which we cannot interfere with as extensions are inactive) - force global parameters over current local settings.
            WalleeModule::settings()->setGlobalParameters($this->getConfig()->getBaseShopId());
        }
        $this->_ModuleConfiguration_init_parent();
    }

    protected function _ModuleConfiguration_init_parent()
    {
        parent::init();
    }

    public function saveConfVars()
    {
        $this->_ModuleConfiguration_saveConfVars_parent();
        if ($this->getEditObjectId() == WalleeModule::instance()->getId()) {
            try {
            	WalleeModule::settings()->setGlobalParameters();
            	WalleeModule::addMessage(WalleeModule::instance()->translate("Settings saved successfully."));
                // force api client refresh
                WalleeModule::instance()->getApiClient(true);

                $paymentService = new PaymentService();
                $paymentService->synchronize();
                WalleeModule::addMessage(WalleeModule::instance()->translate("Payment methods successfully synchronized."));

                $oldUrl = WalleeModule::settings()->getWebhookUrl();
                $newUrl = WalleeModule::instance()->createWebhookUrl();
                $webhookService = new WebhookService();
                if ($oldUrl !== $newUrl && !empty($oldUrl)) {
                    $webhookService->uninstall(WalleeModule::settings()->getSpaceId(), $oldUrl);
                }
                // install() is idempotent, so it is always called to ensure the webhook url
                // and listeners exist in the currently configured space (e.g. after a space change).
                $webhookService->install(WalleeModule::settings()->getSpaceId(), $newUrl);
                if ($oldUrl !== $newUrl) {
                    WalleeModule::settings()->setWebhookUrl($newUrl);
                }
                // Shown on every save, so the registered url can be compared with the listeners in the
                // portal without looking them up there.
                WalleeModule::addMessage(WalleeModule::instance()->translate(
                    "Webhook URL registered in the space: !url", true, array('!url' => $newUrl)));
            } catch (\Throwable $e) {
                WalleeModule::log(Logger::ERROR, "Unable to synchronize settings: {$e->getMessage()}.");
                WalleeModule::getUtilsView()->addErrorToDisplay($e->getMessage());
            }
        }
    }

    protected function _ModuleConfiguration_saveConfVars_parent()
    {
        parent::saveConfVars();
    }
}

