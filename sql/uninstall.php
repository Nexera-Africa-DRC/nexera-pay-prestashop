<?php
/**
 * Uninstall hook.
 *
 * By default we KEEP `ps_nexerapay_transaction` to preserve payment history
 * for accounting / reconciliation. Set NEXERAPAY_PURGE_ON_UNINSTALL to purge.
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

if ((int) Configuration::get('NEXERAPAY_PURGE_ON_UNINSTALL') === 1) {
    Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'nexerapay_transaction`;');
}

return true;
