<?php
/**
 * Front controller: Nexera Pay webhook receiver.
 *
 * - Verifies HMAC signature header X-Nexera-Signature: t=<ts>,v1=<hex hmac>.
 * - Idempotent: safe to call multiple times for the same payment_id.
 * - Maps Nexera status to PrestaShop order state:
 *     succeeded -> PS_OS_PAYMENT
 *     failed | cancelled | expired -> PS_OS_ERROR / PS_OS_CANCELED
 *
 * Returns JSON, always 200 on signature valid + processed, 4xx otherwise.
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once _PS_MODULE_DIR_ . 'nexerapay/classes/NexeraApi.php';

class NexeraPayCallbackModuleFrontController extends ModuleFrontController
{
    /** @var bool */
    public $ssl = true;

    /** @var bool */
    public $display_column_left = false;

    /** @var bool */
    public $display_column_right = false;

    /** @var bool */
    protected $json = true;

    public function postProcess(): void
    {
        // Only POST accepted
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->respond(405, ['error' => 'method_not_allowed']);
        }

        $rawBody = (string) file_get_contents('php://input');
        $signatureHeader = (string) ($_SERVER['HTTP_X_NEXERA_SIGNATURE'] ?? '');
        $webhookSecret = (string) Configuration::get('NEXERAPAY_WEBHOOK_SECRET');

        if ($webhookSecret === '') {
            PrestaShopLogger::addLog('[NexeraPay] Webhook rejected: no shared secret configured.', 3, null, 'NexeraPay');
            $this->respond(500, ['error' => 'webhook_not_configured']);
        }

        if (!NexeraApi::verifyWebhookSignature($rawBody, $signatureHeader, $webhookSecret)) {
            PrestaShopLogger::addLog('[NexeraPay] Webhook signature verification failed.', 3, null, 'NexeraPay');
            $this->respond(401, ['error' => 'invalid_signature']);
        }

        $event = json_decode($rawBody, true);
        if (!is_array($event)) {
            $this->respond(400, ['error' => 'invalid_json']);
        }

        // TODO(auth): confirm exact webhook payload shape. Assumed:
        // { "id": "evt_...", "type": "payment.succeeded", "data": { "id": "pay_...", "status": "succeeded", "reference": "...", "amount": 1000, "currency": "CDF", "method": "card" } }
        $data = (array) ($event['data'] ?? []);
        $paymentId = (string) ($data['id'] ?? '');
        $status = (string) ($data['status'] ?? '');
        $reference = (string) ($data['reference'] ?? '');

        if ($paymentId === '' || $reference === '') {
            $this->respond(400, ['error' => 'missing_fields']);
        }

        // Locate pending row
        $row = Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'nexerapay_transaction`
             WHERE nexera_payment_id = "' . pSQL($paymentId) . '"
             OR reference = "' . pSQL($reference) . '"
             LIMIT 1'
        );

        if (!$row) {
            PrestaShopLogger::addLog(
                '[NexeraPay] Webhook: unknown payment_id=' . $paymentId . ' ref=' . $reference,
                2,
                null,
                'NexeraPay'
            );
            // 200 to prevent Nexera retry storm on unrelated events
            $this->respond(200, ['ok' => true, 'note' => 'unknown_reference']);
        }

        // Idempotency: if already finalized, ack
        if (in_array($row['status'], ['succeeded', 'failed', 'cancelled', 'expired'], true)) {
            $this->respond(200, ['ok' => true, 'note' => 'already_processed']);
        }

        $idCart = (int) $row['id_cart'];
        $cart = new Cart($idCart);
        if (!Validate::isLoadedObject($cart)) {
            $this->respond(400, ['error' => 'cart_not_found']);
        }

        $customer = new Customer((int) $cart->id_customer);
        $currency = new Currency((int) $cart->id_currency);
        $totalAmount = (float) $cart->getOrderTotal(true, Cart::BOTH);

        try {
            if ($status === 'succeeded') {
                $orderState = (int) Configuration::get('PS_OS_PAYMENT');
                $this->module->validateOrder(
                    (int) $cart->id,
                    $orderState,
                    $totalAmount,
                    $this->module->displayName,
                    'Nexera Pay ID: ' . $paymentId,
                    ['transaction_id' => $paymentId],
                    (int) $currency->id,
                    false,
                    $customer->secure_key
                );

                $idOrder = (int) Order::getIdByCartId((int) $cart->id);
                Db::getInstance()->update(
                    'nexerapay_transaction',
                    [
                        'id_order' => $idOrder,
                        'status' => 'succeeded',
                        'nexera_payment_id' => pSQL($paymentId),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ],
                    'id = ' . (int) $row['id']
                );
                $this->respond(200, ['ok' => true, 'order_id' => $idOrder]);
            }

            if (in_array($status, ['failed', 'cancelled', 'expired'], true)) {
                $orderState = ($status === 'cancelled')
                    ? (int) Configuration::get('PS_OS_CANCELED')
                    : (int) Configuration::get('PS_OS_ERROR');

                // Create the order in the error/cancel state so it appears in BO
                $this->module->validateOrder(
                    (int) $cart->id,
                    $orderState,
                    $totalAmount,
                    $this->module->displayName,
                    'Nexera Pay ID: ' . $paymentId . ' (status=' . $status . ')',
                    ['transaction_id' => $paymentId],
                    (int) $currency->id,
                    false,
                    $customer->secure_key
                );

                $idOrder = (int) Order::getIdByCartId((int) $cart->id);
                Db::getInstance()->update(
                    'nexerapay_transaction',
                    [
                        'id_order' => $idOrder,
                        'status' => pSQL($status),
                        'nexera_payment_id' => pSQL($paymentId),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ],
                    'id = ' . (int) $row['id']
                );
                $this->respond(200, ['ok' => true, 'order_id' => $idOrder]);
            }

            // Intermediate status (processing, requires_action, etc.) — ack, no state change
            Db::getInstance()->update(
                'nexerapay_transaction',
                [
                    'status' => pSQL($status),
                    'updated_at' => date('Y-m-d H:i:s'),
                ],
                'id = ' . (int) $row['id']
            );
            $this->respond(200, ['ok' => true, 'note' => 'status_updated']);
        } catch (Exception $e) {
            PrestaShopLogger::addLog(
                '[NexeraPay] Webhook processing exception: ' . $e->getMessage(),
                3,
                null,
                'NexeraPay'
            );
            $this->respond(500, ['error' => 'processing_error']);
        }
    }

    /**
     * Emit a JSON response and end the request.
     */
    private function respond(int $httpCode, array $body): void
    {
        if (!headers_sent()) {
            http_response_code($httpCode);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($body);
        exit;
    }
}
