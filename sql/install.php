<?php
/**
 * SQL install script for Product Badges module
 *
 * @author Jorge Muñoz Huércano
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Execute install SQL
 *
 * @return bool
 */
function execute_install_sql()
{
    $tables = [];

    // Badge definitions table
    $tables[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'productbadges` (
        `id_productbadge` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
        `color_bg` VARCHAR(7) NOT NULL DEFAULT \'#FF0000\',
        `color_text` VARCHAR(7) NOT NULL DEFAULT \'#FFFFFF\',
        `position` ENUM(\'top-left\', \'top-right\') NOT NULL DEFAULT \'top-left\',
        `active` TINYINT(1) NOT NULL DEFAULT 1,
        `date_add` DATETIME NOT NULL,
        `date_upd` DATETIME NOT NULL,
        PRIMARY KEY (`id_productbadge`),
        KEY `active` (`active`)
    ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;';

    // Multilang text table
    $tables[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'productbadges_lang` (
        `id_productbadge` INT(11) UNSIGNED NOT NULL,
        `id_lang` INT(11) UNSIGNED NOT NULL,
        `text` VARCHAR(50) NOT NULL,
        PRIMARY KEY (`id_productbadge`, `id_lang`),
        KEY `id_lang` (`id_lang`)
    ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;';

    // Product-to-badge relationship (many-to-many)
    $tables[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'productbadges_product` (
        `id_productbadge` INT(11) UNSIGNED NOT NULL,
        `id_product` INT(11) UNSIGNED NOT NULL,
        PRIMARY KEY (`id_productbadge`, `id_product`),
        KEY `id_product` (`id_product`)
    ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;';

    // Multistore support table
    $tables[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'productbadges_shop` (
        `id_productbadge` INT(11) UNSIGNED NOT NULL,
        `id_shop` INT(11) UNSIGNED NOT NULL,
        PRIMARY KEY (`id_productbadge`, `id_shop`),
        KEY `id_shop` (`id_shop`)
    ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;';

    foreach ($tables as $sql) {
        if (!Db::getInstance()->execute($sql)) {
            return false;
        }
    }

    // Insert default badge translations for all active languages
    $default_badges = [
        ['text' => ['en' => 'NEW', 'es' => 'NUEVO'], 'color_bg' => '#FF0000', 'color_text' => '#FFFFFF', 'position' => 'top-left'],
        ['text' => ['en' => 'SALE', 'es' => 'OFERTA'], 'color_bg' => '#FF6600', 'color_text' => '#FFFFFF', 'position' => 'top-right'],
        ['text' => ['en' => 'EXCLUSIVE', 'es' => 'EXCLUSIVO'], 'color_bg' => '#9933CC', 'color_text' => '#FFFFFF', 'position' => 'top-left'],
        ['text' => ['en' => 'LAST UNITS', 'es' => 'ÚLTIMAS UNIDADES'], 'color_bg' => '#CC0000', 'color_text' => '#FFFFFF', 'position' => 'top-right'],
    ];

    foreach ($default_badges as $badge) {
        $badge_obj = new Badge();
        $badge_obj->color_bg = $badge['color_bg'];
        $badge_obj->color_text = $badge['color_text'];
        $badge_obj->position = $badge['position'];
        $badge_obj->active = 1;

        // Set multilang text
        $languages = Language::getLanguages(true);
        foreach ($languages as $lang) {
            $code = $lang['iso_code'];
            if (isset($badge['text'][$code])) {
                $badge_obj->name[$lang['id_lang']] = $badge['text'][$code];
            } else {
                $badge_obj->name[$lang['id_lang']] = $badge['text']['en'];
            }
        }

        // Assign to all shops
        $shops = Shop::getShops(true);
        $badge_obj->shop = [];
        foreach ($shops as $shop) {
            $badge_obj->shop[] = $shop['id_shop'];
        }

        if (!$badge_obj->add()) {
            return false;
        }
    }

    return true;
}
