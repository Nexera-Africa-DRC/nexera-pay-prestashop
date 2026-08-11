<?php
/**
 * Nexera Pay - PrestaShop Payment Module
 *
 * @author    Nexera Africa DRC
 * @copyright 2026 Nexera Africa DRC
 * @license   MIT
 * @version   1.0.0
 *
 * Accepts payments via Mobile Money (M-Pesa, Airtel, Orange, Afrimoney)
 * and Card (Visa/Mastercard) in the Democratic Republic of Congo (RDC)
 * and francophone Africa, powered by the Nexera Pay API.
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once _PS_MODULE_DIR_ . 'nexerapay/classes/NexeraApi.php';

use PrestaShop\PrestaShop\Core\Payment\PaymentOption;

class NexeraPay extends PaymentModule
{
    /** @var string */
    public $confirmUninstall;

    /** @var array Allowed mobile money operators (RDC) */
    public const ALLOWED_MM_OPERATORS = ['mpesa', 'airtel', 'orange', 'afrimoney'];

    /** @var array Supported currencies */
    public const ALLOWED_CURRENCIES = ['USD', 'CDF'];

    public function __construct()
    {
        $this->name = 'nexerapay';
        $this->tab = 'payments_gateways';
        $this->version = '1.0.0';
        $this->author = 'Nexera Africa DRC';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->controllers = ['redirect', 'callback', 'success', 'cancel'];
        $this->currencies = true;
        $this->currencies_mode = 'checkbox';
        $this->ps_versions_compliancy = ['min' => '1.7.6.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->l('Nexera Pay');
        $this->description = $this->l('Acceptez les paiements Mobile Money (M-Pesa, Airtel, Orange, Afrimoney) et Carte (Visa/Mastercard) en RDC et Afrique francophone via Nexera Pay.');
        $this->confirmUninstall = $this->l('Etes-vous sur de vouloir desinstaller Nexera Pay ? Les transactions historiques seront conservees.');

        if (!Configuration::get('NEXERAPAY_API_KEY')) {
            $this->warning = $this->l('Cle API Nexera manquante. Configurez le module pour activer les paiements.');
        }
    }

    /**
     * Install module: register hooks, create DB table, set default config.
     */
    public function install(): bool
    {
        if (!parent::install()) {
            return false;
        }

        // Register default configuration
        Configuration::updateValue('NEXERAPAY_ENABLED', 1);
        Configuration::updateValue('NEXERAPAY_MODE', 'test'); // test | live
        Configuration::updateValue('NEXERAPAY_API_KEY', '');
        Configuration::updateValue('NEXERAPAY_API_SECRET', '');
        Configuration::updateValue('NEXERAPAY_WEBHOOK_SECRET', '');
        Configuration::updateValue('NEXERAPAY_ALLOWED_MM', implode(',', self::ALLOWED_MM_OPERATORS));
        Configuration::updateValue('NEXERAPAY_ALLOWED_CURRENCIES', implode(',', self::ALLOWED_CURRENCIES));
        Configuration::updateValue('NEXERAPAY_TITLE', 'Nexera Pay - Mobile Money & Carte');
        Configuration::updateValue('NEXERAPAY_DESCRIPTION', 'Payer via M-Pesa, Airtel Money, Orange Money, Afrimoney ou Carte Visa/Mastercard.');

        // SQL install
        include dirname(__FILE__) . '/sql/install.php';

        // Register hooks
        return $this->registerHook('paymentOptions')
            && $this->registerHook('paymentReturn')
            && $this->registerHook('displayAdminOrder')
            && $this->registerHook('displayAdminOrderMainBottom');
    }

    /**
     * Uninstall module.
     */
    public function uninstall(): bool
    {
        // Remove config
        $keys = [
            'NEXERAPAY_ENABLED',
            'NEXERAPAY_MODE',
            'NEXERAPAY_API_KEY',
            'NEXERAPAY_API_SECRET',
            'NEXERAPAY_WEBHOOK_SECRET',
            'NEXERAPAY_ALLOWED_MM',
            'NEXERAPAY_ALLOWED_CURRENCIES',
            'NEXERAPAY_TITLE',
            'NEXERAPAY_DESCRIPTION',
        ];
        foreach ($keys as $key) {
            Configuration::deleteByName($key);
        }

        // SQL uninstall (soft: keep table by default; enable purge via param)
        include dirname(__FILE__) . '/sql/uninstall.php';

        return parent::uninstall();
    }

    /**
     * Hook: register Nexera Pay as a payment option on checkout.
     *
     * @param array $params
     * @return array|null
     */
    public function hookPaymentOptions($params)
    {
        if (!$this->active || !Configuration::get('NEXERAPAY_ENABLED')) {
            return null;
        }

        if (!$this->checkCurrency($params['cart'])) {
            return null;
        }

        $option = new PaymentOption();
        $option->setModuleName($this->name)
            ->setCallToActionText(Configuration::get('NEXERAPAY_TITLE') ?: $this->l('Nexera Pay - Mobile Money & Carte'))
            ->setAction($this->context->link->getModuleLink($this->name, 'redirect', [], true))
            ->setAdditionalInformation($this->fetch('module:nexerapay/views/templates/hook/payment.tpl'))
            ->setLogo(Media::getMediaPath(_PS_MODULE_DIR_ . 'nexerapay/logo.png'));

        return [$option];
    }

    /**
     * Hook: payment return (customer landing after Nexera checkout).
     */
    public function hookPaymentReturn($params)
    {
        if (!$this->active) {
            return '';
        }

        $order = $params['order'] ?? null;
        if (!$order) {
            return '';
        }

        $this->smarty->assign([
            'shop_name' => $this->context->shop->name,
            'order' => $order,
            'reference' => $order->reference ?? '',
        ]);

        return $this->fetch('module:nexerapay/views/templates/hook/payment_return.tpl');
    }

    /**
     * Hook: display Nexera transaction ID in admin order details.
     */
    public function hookDisplayAdminOrder($params)
    {
        $idOrder = (int) ($params['id_order'] ?? 0);
        if (!$idOrder) {
            return '';
        }

        $row = Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'nexerapay_transaction` WHERE id_order = ' . $idOrder
        );

        if (!$row) {
            return '';
        }

        $this->smarty->assign(['nx' => $row]);

        return $this->fetch('module:nexerapay/views/templates/hook/admin_order.tpl');
    }

    /**
     * PS 1.7.7+ uses displayAdminOrderMainBottom as canonical hook name.
     */
    public function hookDisplayAdminOrderMainBottom($params)
    {
        return $this->hookDisplayAdminOrder($params);
    }

    /**
     * Ensure cart currency is allowed for this module.
     */
    public function checkCurrency(Cart $cart): bool
    {
        $currency_order = new Currency((int) $cart->id_currency);
        $allowed = explode(',', (string) Configuration::get('NEXERAPAY_ALLOWED_CURRENCIES'));

        if (!in_array($currency_order->iso_code, $allowed, true)) {
            return false;
        }

        $currencies_module = $this->getCurrency($cart->id_currency);
        if (is_array($currencies_module)) {
            foreach ($currencies_module as $currency_module) {
                if ($currency_order->id == $currency_module['id_currency']) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Admin config page.
     */
    public function getContent(): string
    {
        $output = '';

        if (Tools::isSubmit('submit' . $this->name)) {
            $enabled = (int) Tools::getValue('NEXERAPAY_ENABLED');
            $mode = Tools::getValue('NEXERAPAY_MODE') === 'live' ? 'live' : 'test';
            $apiKey = trim((string) Tools::getValue('NEXERAPAY_API_KEY'));
            $apiSecret = trim((string) Tools::getValue('NEXERAPAY_API_SECRET'));
            $webhookSecret = trim((string) Tools::getValue('NEXERAPAY_WEBHOOK_SECRET'));
            $title = trim((string) Tools::getValue('NEXERAPAY_TITLE'));
            $description = trim((string) Tools::getValue('NEXERAPAY_DESCRIPTION'));

            $mmSelected = (array) Tools::getValue('NEXERAPAY_ALLOWED_MM', []);
            $mmClean = array_values(array_intersect(self::ALLOWED_MM_OPERATORS, $mmSelected));

            $ccySelected = (array) Tools::getValue('NEXERAPAY_ALLOWED_CURRENCIES', []);
            $ccyClean = array_values(array_intersect(self::ALLOWED_CURRENCIES, $ccySelected));

            Configuration::updateValue('NEXERAPAY_ENABLED', $enabled);
            Configuration::updateValue('NEXERAPAY_MODE', $mode);
            Configuration::updateValue('NEXERAPAY_API_KEY', $apiKey);
            Configuration::updateValue('NEXERAPAY_API_SECRET', $apiSecret);
            Configuration::updateValue('NEXERAPAY_WEBHOOK_SECRET', $webhookSecret);
            Configuration::updateValue('NEXERAPAY_TITLE', $title);
            Configuration::updateValue('NEXERAPAY_DESCRIPTION', $description);
            Configuration::updateValue('NEXERAPAY_ALLOWED_MM', implode(',', $mmClean));
            Configuration::updateValue('NEXERAPAY_ALLOWED_CURRENCIES', implode(',', $ccyClean));

            $output .= $this->displayConfirmation($this->l('Configuration enregistree.'));
        }

        $this->context->smarty->assign([
            'module_dir' => $this->_path,
            'form_action' => AdminController::$currentIndex . '&configure=' . $this->name . '&save' . $this->name . '&token=' . Tools::getAdminTokenLite('AdminModules'),
            'cfg' => [
                'NEXERAPAY_ENABLED' => (int) Configuration::get('NEXERAPAY_ENABLED'),
                'NEXERAPAY_MODE' => (string) Configuration::get('NEXERAPAY_MODE'),
                'NEXERAPAY_API_KEY' => (string) Configuration::get('NEXERAPAY_API_KEY'),
                'NEXERAPAY_API_SECRET' => (string) Configuration::get('NEXERAPAY_API_SECRET'),
                'NEXERAPAY_WEBHOOK_SECRET' => (string) Configuration::get('NEXERAPAY_WEBHOOK_SECRET'),
                'NEXERAPAY_TITLE' => (string) Configuration::get('NEXERAPAY_TITLE'),
                'NEXERAPAY_DESCRIPTION' => (string) Configuration::get('NEXERAPAY_DESCRIPTION'),
                'NEXERAPAY_ALLOWED_MM' => explode(',', (string) Configuration::get('NEXERAPAY_ALLOWED_MM')),
                'NEXERAPAY_ALLOWED_CURRENCIES' => explode(',', (string) Configuration::get('NEXERAPAY_ALLOWED_CURRENCIES')),
            ],
            'all_mm_operators' => self::ALLOWED_MM_OPERATORS,
            'all_currencies' => self::ALLOWED_CURRENCIES,
            'submit_name' => 'submit' . $this->name,
            'webhook_url' => $this->context->link->getModuleLink($this->name, 'callback', [], true),
        ]);

        return $output . $this->display(__FILE__, 'views/templates/admin/configure.tpl');
    }
}
