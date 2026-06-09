<?php
/**
 * SQL uninstall script for Product Badges module
 *
 * @author Jorge Muñoz Huércano
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Execute uninstall SQL
 *
 * @return bool
 */
function execute_uninstall_sql()
{
    $tables = [
        '`' . _DB_PREFIX_ . 'productbadges_shop`',
        '`' . _DB_PREFIX_ . 'productbadges_product`',
        '`' . _DB_PREFIX_ . 'productbadges_lang`',
        '`' . _DB_PREFIX_ . 'productbadges`',
    ];

    foreach ($tables as $table) {
        if (!Db::getInstance()->execute('DROP TABLE IF EXISTS ' . $table)) {
            return false;
        }
    }

    return true;
}
