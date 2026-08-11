<?php
/**
 * Front controller: customer landing when payment is cancelled.
 * Sends the user back to the checkout with a flash error.
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class NexeraPayCancelModuleFrontController extends ModuleFrontController
{
    /** @var bool */
    public $ssl = true;

    public function initContent(): void
    {
        parent::initContent();

        $this->errors[] = $this->module->l('Le paiement a ete annule. Vous pouvez reessayer.', 'cancel');
        $this->redirectWithNotifications('index.php?controller=order&step=1');
    }
}
