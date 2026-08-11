<?php
/**
 * Front controller: build a Nexera Pay payment intent for the current cart
 * and redirect the customer to the returned checkout_url (card) or hosted
 * STK confirmation page (mobile money).
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once _PS_MODULE_DIR_ . 'nexerapay/classes/NexeraApi.php';

class NexeraPayRedirectModuleFrontController extends ModuleFrontController
{
    /** @var bool */
    public $ssl = true;

    /** @var bool */
    public $display_column_left = false;

    /** @var bool */
    public $display_column_right = false;

    public function postProcess(): void
    {
        $cart = $this->context->cart;

        if (!$cart->id_customer || !$cart->id_address_delivery || !$cart->id_address_invoice) {
            Tools::redirect('index.php?controller=order&step=1');
        }

        $customer = new Customer((int) $cart->id_customer);
        if (!Validate::isLoadedObject($customer)) {
            Tools::redirect('index.php?controller=order&step=1');
        }

        if (!$this->module->active) {
            Tools::redirect('index.php?controller=order&step=1');
        }

        $currency = new Currency((int) $cart->id_currency);
        $isoCurrency = $currency->iso_code;

        $allowedCurrencies = explode(',', (string) Configuration::get('NEXERAPAY_ALLOWED_CURRENCIES'));
        if (!in_array($isoCurrency, $allowedCurrencies, true)) {
            $this->errors[] = $this->module->l('Devise non supportee par Nexera Pay.', 'redirect');
            $this->redirectWithNotifications('index.php?controller=order&step=1');
        }

        $amountFloat = (float) $cart->getOrderTotal(true, Cart::BOTH);
        $amountMinor = (int) round($amountFloat * 100); // cents / centimes

        // Reference: use cart ID + short random suffix to keep it unique per attempt
        $reference = 'PS-' . (int) $cart->id . '-' . strtoupper(bin2hex(random_bytes(3)));

        // Nexera-side URLs
        $successUrl = $this->context->link->getModuleLink('nexerapay', 'success', ['cart_id' => (int) $cart->id], true);
        $cancelUrl = $this->context->link->getModuleLink('nexerapay', 'cancel', ['cart_id' => (int) $cart->id], true);
        $webhookUrl = $this->context->link->getModuleLink('nexerapay', 'callback', [], true);

        // Method: default to card; front tpl can post `method=mobile_money&phone=...`
        $method = Tools::getValue('method') === 'mobile_money' ? 'mobile_money' : 'card';
        $phone = trim((string) Tools::getValue('phone'));

        $payload = [
            'amount' => $amountMinor,
            'currency' => $isoCurrency,
            'method' => $method,
            'reference' => $reference,
            'description' => sprintf('Order for %s %s (cart #%d)', $customer->firstname, $customer->lastname, (int) $cart->id),
            'metadata' => [
                'cart_id' => (int) $cart->id,
                'customer_id' => (int) $customer->id,
                'shop_id' => (int) $this->context->shop->id,
                'shop_name' => (string) $this->context->shop->name,
            ],
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'webhook_url' => $webhookUrl,
        ];

        if ($method === 'mobile_money') {
            if ($phone === '') {
                $this->errors[] = $this->module->l('Numero de telephone requis pour Mobile Money.', 'redirect');
                $this->redirectWithNotifications('index.php?controller=order&step=1');
            }
            $payload['phone'] = $phone;
        }

        $apiKey = (string) Configuration::get('NEXERAPAY_API_KEY');
        $apiSecret = (string) Configuration::get('NEXERAPAY_API_SECRET');
        $mode = (string) Configuration::get('NEXERAPAY_MODE') ?: 'test';

        if ($apiKey === '' || $apiSecret === '') {
            PrestaShopLogger::addLog('[NexeraPay] Missing API credentials in configuration.', 3, null, 'NexeraPay');
            $this->errors[] = $this->module->l('Nexera Pay n\'est pas configure. Contactez le marchand.', 'redirect');
            $this->redirectWithNotifications('index.php?controller=order&step=1');
        }

        $api = new NexeraApi($apiKey, $apiSecret, $mode);

        try {
            $response = $api->createPayment($payload);
        } catch (NexeraApiException $e) {
            PrestaShopLogger::addLog(
                '[NexeraPay] createPayment failed: ' . $e->getMessage() . ' (code=' . $e->getErrorCode() . ')',
                3,
                null,
                'NexeraPay'
            );
            $this->errors[] = $this->module->l('Impossible d\'initier le paiement. Reessayez.', 'redirect');
            $this->redirectWithNotifications('index.php?controller=order&step=1');
        }

        $paymentId = (string) ($response['id'] ?? ($response['payment_id'] ?? ''));
        $checkoutUrl = (string) ($response['checkout_url'] ?? '');

        // Persist a pending transaction row so the callback can reconcile.
        Db::getInstance()->insert('nexerapay_transaction', [
            'id_order' => 0, // filled on validation
            'id_cart' => (int) $cart->id,
            'nexera_payment_id' => pSQL($paymentId),
            'reference' => pSQL($reference),
            'status' => 'pending',
            'method' => pSQL($method),
            'amount' => $amountMinor,
            'currency' => pSQL($isoCurrency),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        if ($method === 'card' && $checkoutUrl !== '') {
            Tools::redirect($checkoutUrl);
        }

        // Mobile money: no checkout_url in most cases (STK push), send user to a
        // waiting page (reuse success controller with pending state).
        Tools::redirect(
            $this->context->link->getModuleLink('nexerapay', 'success', [
                'cart_id' => (int) $cart->id,
                'pending' => 1,
                'payment_id' => $paymentId,
            ], true)
        );
    }
}
