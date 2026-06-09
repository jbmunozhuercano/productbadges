<?php
/**
 * Badge ObjectModel for Product Badges module
 *
 * @author Jorge Muñoz Huércano
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class Badge extends ObjectModel
{
    /** @var int Badge ID */
    public $id_productbadge;

    /** @var string Background color (hex) */
    public $color_bg;

    /** @var string Text color (hex) */
    public $color_text;

    /** @var string Position: top-left or top-right */
    public $position;

    /** @var bool Active status */
    public $active;

    /** @var string Creation date */
    public $date_add;

    /** @var string Update date */
    public $date_upd;

    /** @var array Multilang badge text */
    public $name = [];

    /** @var array Shop associations */
    public $shop = [];

    /**
     * ObjectModel definition
     */
    public static $definition = [
        'table' => 'productbadges',
        'primary' => 'id_productbadge',
        'multilang' => true,
        'multishop' => true,
        'fields' => [
            'color_bg' => ['type' => self::TYPE_STRING, 'validate' => 'isColor', 'required' => true, 'size' => 7],
            'color_text' => ['type' => self::TYPE_STRING, 'validate' => 'isColor', 'required' => true, 'size' => 7],
            'position' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 10],
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'date_add' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            'date_upd' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            // Multilang fields
            'name' => [
                'type' => self::TYPE_STRING,
                'lang' => true,
                'validate' => 'isGenericName',
                'required' => true,
                'size' => 50,
            ],
            // Shop fields
            'shop' => [
                'type' => self::TYPEShop,
                'shop' => true,
            ],
        ],
    ];

    /**
     * Constructor
     *
     * @param int|null $id Badge ID
     * @param int|null $id_lang Language ID
     * @param int|null $id_shop Shop ID
     */
    public function __construct($id = null, $id_lang = null, $id_shop = null)
    {
        parent::__construct($id, $id_lang, $id_shop);
    }

    /**
     * Get all active badges
     *
     * @param bool $active_only Only return active badges
     * @return array Badge data
     */
    public static function getAllBadges($active_only = false)
    {
        $sql = new DbQuery();
        $sql->select('b.*, bl.text');
        $sql->from('productbadges', 'b');
        $sql->innerJoin('productbadges_lang', 'bl', 'b.id_productbadge = bl.id_productbadge');
        $sql->where('bl.id_lang = ' . (int) Context::getContext()->language->id);

        if ($active_only) {
            $sql->where('b.active = 1');
        }

        $sql->orderBy('b.date_add ASC');

        return Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($sql);
    }

    /**
     * Get badges assigned to a product
     *
     * @param int $id_product Product ID
     * @param int $limit Maximum number of badges to return
     * @return array Badge data with text and colors
     */
    public static function getBadgesForProduct($id_product, $limit = 0)
    {
        $sql = new DbQuery();
        $sql->select('b.id_productbadge, b.color_bg, b.color_text, b.position, bl.text');
        $sql->from('productbadges', 'b');
        $sql->innerJoin('productbadges_lang', 'bl', 'b.id_productbadge = bl.id_productbadge');
        $sql->innerJoin('productbadges_product', 'bp', 'b.id_productbadge = bp.id_productbadge');
        $sql->where('bp.id_product = ' . (int) $id_product);
        $sql->where('bl.id_lang = ' . (int) Context::getContext()->language->id);
        $sql->where('b.active = 1');

        if ($limit > 0) {
            $sql->limit($limit);
        }

        $sql->orderBy('b.date_add ASC');

        return Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($sql);
    }

    /**
     * Assign badges to a product (replace all existing)
     *
     * @param int $id_product Product ID
     * @param array $badge_ids Array of badge IDs to assign
     * @return bool Success
     */
    public static function assignBadgesToProduct($id_product, array $badge_ids)
    {
        $id_product = (int) $id_product;

        // Remove existing assignments
        $sql = 'DELETE FROM `' . _DB_PREFIX_ . 'productbadges_product` WHERE `id_product` = ' . $id_product;
        if (!Db::getInstance()->execute($sql)) {
            return false;
        }

        // Insert new assignments
        if (!empty($badge_ids)) {
            $values = [];
            foreach ($badge_ids as $id_badge) {
                $id_badge = (int) $id_badge;
                if ($id_badge > 0) {
                    $values[] = '(' . $id_badge . ',' . $id_product . ')';
                }
            }

            if (!empty($values)) {
                $sql = 'INSERT INTO `' . _DB_PREFIX_ . 'productbadges_product` (`id_productbadge`, `id_product`) VALUES '
                    . implode(',', $values);

                return Db::getInstance()->execute($sql);
            }
        }

        return true;
    }

    /**
     * Get all shop IDs for this badge
     *
     * @return array Shop IDs
     */
    public function getShops()
    {
        $sql = 'SELECT `id_shop` FROM `' . _DB_PREFIX_ . 'productbadges_shop` WHERE `id_productbadge` = ' . (int) $this->id;

        return Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($sql);
    }

    /**
     * Associate badge with shops
     *
     * @param array $shop_ids Shop IDs
     * @return bool
     */
    public function updateShops(array $shop_ids)
    {
        $id = (int) $this->id;

        // Remove existing
        $sql = 'DELETE FROM `' . _DB_PREFIX_ . 'productbadges_shop` WHERE `id_productbadge` = ' . $id;
        if (!Db::getInstance()->execute($sql)) {
            return false;
        }

        // Insert new
        if (!empty($shop_ids)) {
            $values = [];
            foreach ($shop_ids as $id_shop) {
                $id_shop = (int) $id_shop;
                if ($id_shop > 0) {
                    $values[] = '(' . $id . ',' . $id_shop . ')';
                }
            }

            if (!empty($values)) {
                $sql = 'INSERT INTO `' . _DB_PREFIX_ . 'productbadges_shop` (`id_productbadge`, `id_shop`) VALUES '
                    . implode(',', $values);

                return Db::getInstance()->execute($sql);
            }
        }

        return true;
    }

    /**
     * Delete badge and related data
     *
     * @return bool
     */
    public function delete()
    {
        // Delete product associations
        $sql = 'DELETE FROM `' . _DB_PREFIX_ . 'productbadges_product` WHERE `id_productbadge` = ' . (int) $this->id;
        Db::getInstance()->execute($sql);

        // Delete shop associations
        $sql = 'DELETE FROM `' . _DB_PREFIX_ . 'productbadges_shop` WHERE `id_productbadge` = ' . (int) $this->id;
        Db::getInstance()->execute($sql);

        return parent::delete();
    }

    /**
     * Validate color hex format
     *
     * @param string $color Hex color
     * @return bool
     */
    public static function validateColor($color)
    {
        return preg_match('/^#[0-9A-Fa-f]{6}$/', $color) === 1;
    }
}
