<?php
/**
 * Upgrade script pour la version 1.0.1 — squelette exemple.
 *
 * Ce fichier est appelé automatiquement par PrestaShop quand le module
 * passe d'une version antérieure à 1.0.1 (via l'écran "Modules à mettre
 * à jour" du back-office).
 *
 * Convention nommage :
 *   upgrade/upgrade-<major>.<minor>.<patch>.php
 *   contient une fonction upgrade_module_<version_sans_points>($module)
 *
 * @see https://devdocs.prestashop-project.org/8/modules/creation/enabling-auto-update/
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * @param Module $module Instance du module.
 * @return bool True si l'upgrade a réussi.
 */
function upgrade_module_1_0_1($module)
{
    // Exemple : ajouter une colonne à la table transaction si on ajoute
    // le tracking du 3DS challenge côté PrestaShop.
    //
    // return Db::getInstance()->execute(
    //     'ALTER TABLE `' . _DB_PREFIX_ . 'nexerapay_transaction`
    //      ADD COLUMN `threeds_challenge_result` VARCHAR(32) NULL AFTER `status`'
    // );

    return true;
}
