<?php
/**
 * Nexera Pay - FR translation catalog (modern PrestaShop 1.7+ domain format).
 *
 * Domain conventions :
 *   Modules.Nexerapay.Shop  → strings visibles côté front-office (checkout,
 *                              email transactionnel, page de retour).
 *   Modules.Nexerapay.Admin → strings visibles côté back-office (config,
 *                              onglet commande, messages d'erreur admin).
 *
 * @see https://devdocs.prestashop-project.org/8/modules/creation/module-translation/
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

return [
    'Modules.Nexerapay.Shop' => [
        'Nexera Pay' => 'Nexera Pay',
        'Nexera Pay - Mobile Money & Carte' => 'Nexera Pay - Mobile Money & Carte',
        'Payez en toute sécurité via Mobile Money ou Carte bancaire.' =>
            'Payez en toute sécurité via Mobile Money ou Carte bancaire.',
        'Vous serez redirigé vers Nexera pour finaliser le paiement en toute sécurité.' =>
            'Vous serez redirigé vers Nexera pour finaliser le paiement en toute sécurité.',
        'Merci pour votre commande.' => 'Merci pour votre commande.',
        'Paiement en attente de confirmation.' => 'Paiement en attente de confirmation.',
        'Paiement annulé.' => 'Paiement annulé.',
        'Une erreur est survenue lors du paiement. Veuillez réessayer ou contacter le support.' =>
            'Une erreur est survenue lors du paiement. Veuillez réessayer ou contacter le support.',
    ],
    'Modules.Nexerapay.Admin' => [
        'Nexera Pay' => 'Nexera Pay',
        'Accepte les paiements Mobile Money (M-Pesa, Airtel, Orange, Afrimoney) et Carte (Visa/Mastercard) en RDC et Afrique francophone via Nexera Pay.' =>
            'Accepte les paiements Mobile Money (M-Pesa, Airtel, Orange, Afrimoney) et Carte (Visa/Mastercard) en RDC et Afrique francophone via Nexera Pay.',
        'Activer le module' => 'Activer le module',
        'Mode' => 'Mode',
        'Test (sandbox)' => 'Test (sandbox)',
        'Live (production)' => 'Live (production)',
        'Clé API publique' => 'Clé API publique',
        'Clé API secrète' => 'Clé API secrète',
        'Secret webhook' => 'Secret webhook',
        'Opérateurs Mobile Money autorisés' => 'Opérateurs Mobile Money autorisés',
        'Devises acceptées' => 'Devises acceptées',
        'Configuration enregistrée.' => 'Configuration enregistrée.',
        'Référence Nexera' => 'Référence Nexera',
        'Statut du paiement' => 'Statut du paiement',
    ],
];
