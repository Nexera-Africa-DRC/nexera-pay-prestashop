<?php
/**
 * Front controller: customer landing after Nexera Pay success (or STK sent).
 *
 * If the webhook has already validated the order, we redirect to the standard
 * PrestaShop order-confirmation page. Otherwise we show a "waiting" template
 * (typical for mobile money STK where confirmation is async).
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class NexeraPaySuccessModuleFrontController extends ModuleFrontController
{
    /** @var bool */
    public $ssl = true;

    public function initContent(): void
    {
        parent::initContent();

        $idCart = (int) Tools::getValue('cart_id');
        $paymentId = (string) Tools::getValue('payment_id');
        $pending = (bool) Tools::getValue('pending');

        $cart = new Cart($idCart);
        if (!Validate::isLoadedObject($cart)) {
            Tools::redirect('index.php');
        }

        $idOrder = (int) Order::getIdByCartId($idCart);
        if ($idOrder > 0) {
            $order = new Order($idOrder);
            $customer = new Customer((int) $cart->id_customer);
            Tools::redirect(
                $this->context->link->getPageLink(
                    'order-confirmation',
                    true,
                    (int) $cart->id_lang,
                    [
                        'id_cart' => $idCart,
                        'id_module' => (int) $this->module->id,
                        'id_order' => $idOrder,
                        'key' => $customer->secure_key,
                    ]
                )
            );
        }

        $this->context->smarty->assign([
            'pending' => $pending,
            'payment_id' => $paymentId,
            'cart_id' => $idCart,
        ]);

        $this->setTemplate('module:nexerapay/views/templates/front/success.tpl');
    }
}
