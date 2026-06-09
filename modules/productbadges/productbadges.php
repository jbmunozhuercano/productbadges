<?php
/**
 * Product Badges module for PrestaShop 1.7
 *
 * @author      Jorge Muñoz Huércano
 * @copyright   2026
 * @license     MIT
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/Badge.php';

class ProductBadges extends Module
{
    public function __construct()
    {
        $this->name = 'productbadges';
        $this->tab = 'pricing_promotion';
        $this->version = '1.0.0';
        $this->author = 'Jorge Muñoz Huércano';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '1.7.0.0', 'max' => '1.7.99.99'];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Product Badges');
        $this->description = $this->l('Manage and display visual badges on product images.');
        $this->confirmUninstall = $this->l('Are you sure you want to uninstall this module? All badge data will be lost.');
    }

    /**
     * Module installation
     */
    public function install()
    {
        if (!parent::install()) {
            return false;
        }

        // Execute SQL install script
        if (!$this->executeSqlFile('install')) {
            return false;
        }

        // Register hooks AFTER parent::install()
        if (!$this->registerHook('displayProductPriceBlock')
            || !$this->registerHook('displayProductAdditionalInfo')
            || !$this->registerHook('displayBackOfficeHeader')
            || !$this->registerHook('displayAdminProductsOptionsStepTop')
            || !$this->registerHook('displayHeader')
            || !$this->registerHook('actionProductSave')) {
            return false;
        }

        // Install admin tab
        if (!$this->installTab()) {
            return false;
        }

        // Set default configuration values
        $this->setConfigurationDefaults();

        return true;
    }

    /**
     * Module uninstallation
     */
    public function uninstall()
    {
        // Execute SQL uninstall script
        $this->executeSqlFile('uninstall');

        // Uninstall tab
        $this->uninstallTab();

        // Remove configuration
        Configuration::deleteByName('PRODUCTBADGES_ENABLED');
        Configuration::deleteByName('PRODUCTBADGES_SHOW_LISTINGS');
        Configuration::deleteByName('PRODUCTBADGES_SHOW_PRODUCT_PAGE');
        Configuration::deleteByName('PRODUCTBADGES_MAX_BADGES');

        return parent::uninstall();
    }

    /**
     * Execute SQL file
     *
     * @param string $type 'install' or 'uninstall'
     * @return bool
     */
    private function executeSqlFile($type)
    {
        $file = dirname(__FILE__) . '/sql/' . $type . '.php';

        if (!file_exists($file)) {
            $this->errors[] = $this->l('SQL file not found:') . ' ' . $type;
            return false;
        }

        require_once $file;
        $functionName = 'execute_' . $type . '_sql';

        return $functionName();
    }

    /**
     * Install admin tab for badge management
     *
     * @return bool
     */
    private function installTab()
    {
        $tab = new Tab();
        $tab->active = 1;
        $tab->class_name = 'AdminProductBadges';
        $tab->name = [];

        foreach (Language::getLanguages(true) as $lang) {
            $tab->name[$lang['id_lang']] = 'Product Badges';
        }

        $tab->id_parent = (int) Tab::getIdFromClassName('AdminCatalog');
        $tab->module = $this->name;

        return $tab->add();
    }

    /**
     * Uninstall admin tab
     *
     * @return bool
     */
    private function uninstallTab()
    {
        $id_tab = (int) Tab::getIdFromClassName('AdminProductBadges');

        if ($id_tab) {
            $tab = new Tab($id_tab);
            return $tab->delete();
        }

        return true;
    }

    /**
     * Set default configuration values
     */
    private function setConfigurationDefaults()
    {
        $defaults = [
            'PRODUCTBADGES_ENABLED' => 1,
            'PRODUCTBADGES_SHOW_LISTINGS' => 1,
            'PRODUCTBADGES_SHOW_PRODUCT_PAGE' => 1,
            'PRODUCTBADGES_MAX_BADGES' => 3,
        ];

        foreach ($defaults as $key => $value) {
            if (Configuration::get($key) === false) {
                Configuration::updateValue($key, $value);
            }
        }
    }

    /**
     * Module configuration form
     */
    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitProductBadgesConfig')) {
            $this->saveConfiguration();
            $output .= $this->displayConfirmation($this->l('Settings updated successfully.'));
        }

        $output .= $this->renderConfigurationForm();

        return $output;
    }

    /**
     * Save configuration values
     */
    private function saveConfiguration()
    {
        $fields = [
            'PRODUCTBADGES_ENABLED' => ['type' => 'bool'],
            'PRODUCTBADGES_SHOW_LISTINGS' => ['type' => 'bool'],
            'PRODUCTBADGES_SHOW_PRODUCT_PAGE' => ['type' => 'bool'],
            'PRODUCTBADGES_MAX_BADGES' => ['type' => 'int'],
        ];

        foreach ($fields as $key => $config) {
            $value = Tools::getValue($key);

            if ($config['type'] === 'bool') {
                Configuration::updateValue($key, (bool) $value);
            } elseif ($config['type'] === 'int') {
                $value = (int) $value;
                if ($key === 'PRODUCTBADGES_MAX_BADGES') {
                    $value = max(1, min(10, $value));
                }
                Configuration::updateValue($key, $value);
            }
        }
    }

    /**
     * Render configuration form using HelperForm
     *
     * @return string HTML
     */
    private function renderConfigurationForm()
    {
        $fields_form = [
            'form' => [
                'legend' => [
                    'title' => $this->l('Product Badges Configuration'),
                    'icon' => 'icon-cogs',
                ],
                'input' => [
                    [
                        'type' => 'switch',
                        'label' => $this->l('Enable Module'),
                        'name' => 'PRODUCTBADGES_ENABLED',
                        'values' => [
                            ['id' => 'enabled_on', 'value' => 1, 'label' => $this->l('Enabled')],
                            ['id' => 'enabled_off', 'value' => 0, 'label' => $this->l('Disabled')],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Show on Listings'),
                        'name' => 'PRODUCTBADGES_SHOW_LISTINGS',
                        'desc' => $this->l('Display badges on category pages and search results.'),
                        'values' => [
                            ['id' => 'show_listings_on', 'value' => 1, 'label' => $this->l('Yes')],
                            ['id' => 'show_listings_off', 'value' => 0, 'label' => $this->l('No')],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Show on Product Page'),
                        'name' => 'PRODUCTBADGES_SHOW_PRODUCT_PAGE',
                        'desc' => $this->l('Display badges on the product detail page.'),
                        'values' => [
                            ['id' => 'show_product_on', 'value' => 1, 'label' => $this->l('Yes')],
                            ['id' => 'show_product_off', 'value' => 0, 'label' => $this->l('No')],
                        ],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Max Badges per Product'),
                        'name' => 'PRODUCTBADGES_MAX_BADGES',
                        'desc' => $this->l('Maximum number of badges displayed per product (1-10).'),
                        'size' => 5,
                        'required' => true,
                        'validation' => 'isUnsignedInt',
                    ],
                ],
                'submit' => [
                    'title' => $this->l('Save'),
                    'class' => 'btn btn-default pull-right',
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->submit_action = 'submitProductBadgesConfig';
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->fields_value = [
            'PRODUCTBADGES_ENABLED' => Configuration::get('PRODUCTBADGES_ENABLED'),
            'PRODUCTBADGES_SHOW_LISTINGS' => Configuration::get('PRODUCTBADGES_SHOW_LISTINGS'),
            'PRODUCTBADGES_SHOW_PRODUCT_PAGE' => Configuration::get('PRODUCTBADGES_SHOW_PRODUCT_PAGE'),
            'PRODUCTBADGES_MAX_BADGES' => Configuration::get('PRODUCTBADGES_MAX_BADGES'),
        ];

        return $helper->generateForm([$fields_form]);
    }

    /**
     * Hook: Load frontend CSS
     *
     * @return string HTML
     */
    public function hookDisplayHeader()
    {
        if (!Configuration::get('PRODUCTBADGES_ENABLED')) {
            return '';
        }

        $this->context->controller->addCSS($this->_path . 'views/css/front.css');

        return '';
    }

    /**
     * Hook: Display badges on product listings
     *
     * @param array $params Hook parameters
     * @return string|null HTML output
     */
    public function hookDisplayProductPriceBlock($params)
    {
        if (!Configuration::get('PRODUCTBADGES_ENABLED')
            || !Configuration::get('PRODUCTBADGES_SHOW_LISTINGS')) {
            return null;
        }

        return $this->renderBadges($params['product']['id_product']);
    }

    /**
     * Hook: Display badges on product page
     *
     * @param array $params Hook parameters
     * @return string|null HTML output
     */
    public function hookDisplayProductAdditionalInfo($params)
    {
        if (!Configuration::get('PRODUCTBADGES_ENABLED')
            || !Configuration::get('PRODUCTBADGES_SHOW_PRODUCT_PAGE')) {
            return null;
        }

        return $this->renderBadges($params['product']->id);
    }

    /**
     * Hook: Load CSS/JS in back office header
     */
    public function hookDisplayBackOfficeHeader()
    {
        $controller = Tools::getValue('controller');

        if ($controller === 'AdminProductBadges'
            || $controller === 'AdminProducts') {
            $this->context->controller->addCSS($this->_path . 'views/css/admin.css');
            $this->context->controller->addJS($this->_path . 'views/js/admin.js');
        }
    }

    /**
     * Hook: Display on admin product page (options step top)
     *
     * @param array $params Hook parameters
     * @return string
     */
    public function hookDisplayAdminProductsOptionsStepTop($params)
    {
        $id_product = (int) $params['id_product'];

        $all_badges = Badge::getAllBadges(true);
        $assigned_badges = Badge::getBadgesForProduct($id_product);
        $assigned_ids = array_column($assigned_badges, 'id_productbadge');

        $this->context->smarty->assign([
            'badges' => $all_badges,
            'assigned_badge_ids' => $assigned_ids,
            'id_product' => $id_product,
            'module_path' => $this->_path,
            'link' => $this->context->link,
        ]);

        return $this->display(__FILE__, 'views/templates/admin/product_tab.tpl');
    }

    /**
     * Hook: Save badge assignments when product is saved
     *
     * @param array $params Hook parameters
     */
    public function hookActionProductSave($params)
    {
        $id_product = (int) $params['id_product'];
        $assigned_badges = (array) Tools::getValue('product_badges', []);
        $assigned_badges = array_map('intval', $assigned_badges);

        Badge::assignBadgesToProduct($id_product, $assigned_badges);
    }

    /**
     * Render badges HTML for a product
     *
     * @param int $id_product Product ID
     * @return string HTML
     */
    private function renderBadges($id_product)
    {
        $max_badges = (int) Configuration::get('PRODUCTBADGES_MAX_BADGES');
        if ($max_badges < 1) {
            $max_badges = 3;
        }

        $badges = Badge::getBadgesForProduct((int) $id_product, $max_badges);

        if (empty($badges)) {
            return '';
        }

        $this->context->smarty->assign([
            'badges' => $badges,
            'module_path' => $this->_path,
        ]);

        return $this->display(__FILE__, 'views/templates/front/badges.tpl');
    }
}
