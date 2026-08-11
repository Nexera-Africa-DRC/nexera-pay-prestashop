<?php
/**
 * Nexera Pay - FR translations (legacy translation file).
 *
 * NOTE: PrestaShop 1.7+ uses the domain-based translation system
 * (Modules.Nexerapay.Shop / Modules.Nexerapay.Admin) editable directly in
 * the Back Office. This file is provided for backward compatibility and
 * as a canonical reference for the FR strings shipped by the module.
 */

global $_MODULE;
$_MODULE = is_array($_MODULE ?? null) ? $_MODULE : [];

$_MODULE['<{nexerapay}prestashop>nexerapay_display_name'] = 'Nexera Pay';
$_MODULE['<{nexerapay}prestashop>nexerapay_description'] =
    'Acceptez les paiements Mobile Money (M-Pesa, Airtel, Orange, Afrimoney) et Carte (Visa/Mastercard) en RDC et Afrique francophone via Nexera Pay.';

// Checkout
$_MODULE['<{nexerapay}prestashop>payment_call_to_action'] = 'Nexera Pay - Mobile Money & Carte';
$_MODULE['<{nexerapay}prestashop>payment_secure_tagline'] = 'Payez en toute securite via Mobile Money ou Carte bancaire.';
$_MODULE['<{nexerapay}prestashop>payment_redirect_note'] = 'Vous serez redirige vers Nexera pour finaliser le paiement en toute securite.';

// Order confirmation
$_MODULE['<{nexerapay}prestashop>order_thank_you'] = 'Merci pour votre commande.';

// Pending (Mobile Money STK)
$_MODULE['<{nexerapay}prestashop>mm_confirm_title'] = 'Confirmez votre paiement Mobile Money';
$_MODULE['<{nexerapay}prestashop>mm_confirm_body'] = 'Un message a ete envoye sur votre telephone. Composez votre code PIN pour confirmer.';

// Errors
$_MODULE['<{nexerapay}prestashop>error_unsupported_currency'] = 'Devise non supportee par Nexera Pay.';
$_MODULE['<{nexerapay}prestashop>error_missing_phone'] = 'Numero de telephone requis pour Mobile Money.';
$_MODULE['<{nexerapay}prestashop>error_not_configured'] = 'Nexera Pay n\'est pas configure. Contactez le marchand.';
$_MODULE['<{nexerapay}prestashop>error_init_failed'] = 'Impossible d\'initier le paiement. Reessayez.';
$_MODULE['<{nexerapay}prestashop>info_payment_cancelled'] = 'Le paiement a ete annule. Vous pouvez reessayer.';

// Admin
$_MODULE['<{nexerapay}prestashop>admin_config_title'] = 'Configuration Nexera Pay';
$_MODULE['<{nexerapay}prestashop>admin_enable'] = 'Activer Nexera Pay';
$_MODULE['<{nexerapay}prestashop>admin_mode'] = 'Mode';
$_MODULE['<{nexerapay}prestashop>admin_mode_test'] = 'Test (sandbox)';
$_MODULE['<{nexerapay}prestashop>admin_mode_live'] = 'Live (production)';
$_MODULE['<{nexerapay}prestashop>admin_api_key'] = 'Cle API (X-Nexera-Key)';
$_MODULE['<{nexerapay}prestashop>admin_api_secret'] = 'Secret API (HMAC signing)';
$_MODULE['<{nexerapay}prestashop>admin_webhook_secret'] = 'Secret Webhook';
$_MODULE['<{nexerapay}prestashop>admin_allowed_mm'] = 'Operateurs Mobile Money autorises';
$_MODULE['<{nexerapay}prestashop>admin_allowed_currencies'] = 'Devises autorisees';
$_MODULE['<{nexerapay}prestashop>admin_webhook_hint'] = 'URL de callback a configurer dans le dashboard Nexera :';
$_MODULE['<{nexerapay}prestashop>admin_save'] = 'Enregistrer';
$_MODULE['<{nexerapay}prestashop>admin_saved'] = 'Configuration enregistree.';
