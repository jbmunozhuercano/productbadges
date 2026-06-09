<?php
/**
 * Admin Product Badges Controller
 *
 * @author Jorge Muñoz Huércano
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/../../classes/Badge.php';

class AdminProductBadgesController extends ModuleAdminController
{
    /**
     * Controller constructor
     */
    public function __construct()
    {
        $this->bootstrap = true;
        $this->table = 'productbadge';
        $this->className = 'Badge';
        $this->lang = true;
        $this->explicitSelect = true;
        $this->allow_export = true;

        parent::__construct();

        $this->fields_list = [
            'id_productbadge' => [
                'title' => $this->l('ID'),
                'align' => 'center',
                'class' => 'fixed-width-xs',
            ],
            'text' => [
                'title' => $this->l('Badge Text'),
                'filter_key' => 'b!text',
            ],
            'color_bg' => [
                'title' => $this->l('Background Color'),
                'align' => 'center',
                'callback' => 'renderColorPreview',
            ],
            'color_text' => [
                'title' => $this->l('Text Color'),
                'align' => 'center',
                'callback' => 'renderTextColorPreview',
            ],
            'position' => [
                'title' => $this->l('Position'),
                'align' => 'center',
                'callback' => 'renderPositionLabel',
            ],
            'active' => [
                'title' => $this->l('Active'),
                'align' => 'center',
                'active' => 'status',
                'type' => 'bool',
                'class' => 'fixed-width-xs',
            ],
            'date_add' => [
                'title' => $this->l('Created'),
                'type' => 'datetime',
                'align' => 'center',
            ],
        ];

        $this->actions = ['edit', 'delete'];

        $this->bulk_actions = [
            'delete' => [
                'text' => $this->l('Delete selected'),
                'confirm' => $this->l('Delete selected badges?'),
                'icon' => 'icon-trash',
            ],
        ];
    }

    /**
     * Render color preview in list
     *
     * @param string $color Hex color
     * @param array $row Row data
     * @return string HTML
     */
    public function renderColorPreview($color, $row)
    {
        $color = htmlspecialchars($color, ENT_QUOTES, 'UTF-8');
        return '<span class="badge-color-preview" style="display:inline-block;width:20px;height:20px;background-color:' . $color . ';border:1px solid #ccc;border-radius:3px;" title="' . $color . '"></span>';
    }

    /**
     * Render text color preview in list
     *
     * @param string $color Hex color
     * @param array $row Row data
     * @return string HTML
     */
    public function renderTextColorPreview($color, $row)
    {
        $color = htmlspecialchars($color, ENT_QUOTES, 'UTF-8');
        return '<span class="badge-color-preview" style="display:inline-block;width:20px;height:20px;background-color:' . $color . ';border:1px solid #ccc;border-radius:3px;" title="' . $color . '"></span>';
    }

    /**
     * Render position label in list
     *
     * @param string $position Position value
     * @param array $row Row data
     * @return string
     */
    public function renderPositionLabel($position, $row)
    {
        $positions = [
            'top-left' => $this->l('Top Left'),
            'top-right' => $this->l('Top Right'),
        ];

        return isset($positions[$position]) ? $positions[$position] : $position;
    }

    /**
     * Process bulk actions
     */
    public function processBulk()
    {
        if (Tools::getValue('submitBulkdeleteproductbadge')) {
            $selected_items = Tools::getValue('productbadgeBox', []);

            if (!empty($selected_items)) {
                foreach ($selected_items as $id) {
                    $badge = new Badge((int) $id);
                    if (Validate::isLoadedObject($badge)) {
                        $badge->delete();
                    }
                }

                $this->confirmations[] = $this->l('Selected badges deleted successfully.');
            }
        }

        parent::processBulk();
    }

    /**
     * Process delete action
     */
    public function processDelete()
    {
        $id = (int) Tools::getValue('id_productbadge');

        if ($id > 0) {
            $badge = new Badge($id);

            if (Validate::isLoadedObject($badge)) {
                if ($badge->delete()) {
                    $this->confirmations[] = $this->l('Badge deleted successfully.');
                } else {
                    $this->errors[] = $this->l('Failed to delete badge.');
                }
            } else {
                $this->errors[] = $this->l('Badge not found.');
            }
        }

        Tools::redirectAdmin(self::$currentIndex . '&conf=1&token=' . Tools::getAdminTokenLite('AdminProductBadges'));
    }

    /**
     * Process status toggle
     */
    public function processStatus()
    {
        $id = (int) Tools::getValue('id_productbadge');
        $active = (int) Tools::getValue('active');

        if ($id > 0) {
            $badge = new Badge($id);

            if (Validate::isLoadedObject($badge)) {
                $badge->active = !$badge->active;

                if ($badge->update()) {
                    $this->confirmations[] = $this->l('Badge status updated.');
                } else {
                    $this->errors[] = $this->l('Failed to update badge status.');
                }
            }
        }

        Tools::redirectAdmin(self::$currentIndex . '&conf=1&token=' . Tools::getAdminTokenLite('AdminProductBadges'));
    }

    /**
     * Process form submission (create/edit)
     */
    public function processSave()
    {
        $id = (int) Tools::getValue('id_productbadge');

        if ($id > 0) {
            $badge = new Badge($id);
        } else {
            $badge = new Badge();
        }

        // Get and validate input values
        $badge->color_bg = Tools::getValue('color_bg');
        $badge->color_text = Tools::getValue('color_text');
        $badge->position = Tools::getValue('position');
        $badge->active = (int) Tools::getValue('active');

        // Validate colors
        if (!Badge::validateColor($badge->color_bg)) {
            $this->errors[] = $this->l('Invalid background color format.');
            return false;
        }

        if (!Badge::validateColor($badge->color_text)) {
            $this->errors[] = $this->l('Invalid text color format.');
            return false;
        }

        // Validate position
        $valid_positions = ['top-left', 'top-right'];
        if (!in_array($badge->position, $valid_positions)) {
            $this->errors[] = $this->l('Invalid position.');
            return false;
        }

        // Get multilang text
        $languages = Language::getLanguages(true);
        $badge->text = [];

        foreach ($languages as $lang) {
            $text = Tools::getValue('text_' . $lang['id_lang']);
            $text = trim($text);

            if (empty($text)) {
                $this->errors[] = $this->l('Badge text is required for language:') . ' ' . $lang['name'];
                return false;
            }

            if (strlen($text) > 50) {
                $this->errors[] = $this->l('Badge text must be 50 characters or less for language:') . ' ' . $lang['name'];
                return false;
            }

            $badge->text[$lang['id_lang']] = $text;
        }

        // Save badge
        $result = false;

        if ($id > 0) {
            $result = $badge->update();
        } else {
            $result = $badge->add();
        }

        if ($result) {
            // Handle shop associations
            $shops = Tools::getValue('shop', []);
            if (!empty($shops)) {
                $badge->updateShops($shops);
            } else {
                // Assign to all shops by default
                $all_shops = Shop::getShops(true);
                $shop_ids = array_column($all_shops, 'id_shop');
                $badge->updateShops($shop_ids);
            }

            $this->confirmations[] = $this->l('Badge saved successfully.');
            Tools::redirectAdmin(self::$currentIndex . '&conf=1&token=' . Tools::getAdminTokenLite('AdminProductBadges'));
        } else {
            $this->errors[] = $this->l('Failed to save badge.');
            return false;
        }
    }

    /**
     * Render list of badges
     *
     * @return string HTML
     */
    public function renderList()
    {
        $this->toolbar_btn = [
            'new' => [
                'href' => self::$currentIndex . '&addproductbadge&token=' . Tools::getAdminTokenLite('AdminProductBadges'),
                'desc' => $this->l('Add new badge'),
                'icon' => 'process-icon-new',
            ],
        ];

        return parent::renderList();
    }

    /**
     * Render form for creating/editing badges
     *
     * @return string HTML
     */
    public function renderForm()
    {
        $id = (int) Tools::getValue('id_productbadge');
        $badge = new Badge($id);

        // Get languages
        $languages = Language::getLanguages(true);
        $default_lang = (int) Configuration::get('PS_LANG_DEFAULT');

        // Add is_default flag for HelperForm
        foreach ($languages as &$lang) {
            $lang['is_default'] = ($lang['id_lang'] == $default_lang) ? 1 : 0;
        }
        unset($lang);

        // Get shops
        $shops = Shop::getShops(true);

        // Position options
        $positions = [
            ['id' => 'top-left', 'name' => $this->l('Top Left')],
            ['id' => 'top-right', 'name' => $this->l('Top Right')],
        ];

        // Shop options
        $shop_options = [];
        foreach ($shops as $shop) {
            $shop_options[] = [
                'id' => 'shop_' . $shop['id_shop'],
                'name' => $shop['name'],
                'val' => $shop['id_shop'],
            ];
        }

        // Get assigned shops
        $assigned_shops = [];
        if ($id > 0) {
            $assigned_shops = $badge->getShops();
            $assigned_shops = array_column($assigned_shops, 'id_shop');
        } else {
            // Default: all shops
            $assigned_shops = array_column($shops, 'id_shop');
        }

        // Build multilang name fields
        $name_fields = [];
        foreach ($languages as $lang) {
            $name_fields[] = [
                'type' => 'text',
                'label' => $this->l('Badge Text') . ' (' . $lang['name'] . ')',
                'name' => 'name_' . $lang['id_lang'],
                'lang' => true,
                'required' => true,
                'desc' => $this->l('Maximum 50 characters.'),
                'size' => 30,
                'maxlength' => 50,
                'values' => $badge->text,
            ];
        }

        $fields_form = [
            'form' => [
                'legend' => [
                    'title' => $this->l('Product Badge'),
                    'icon' => 'icon-tag',
                ],
                'input' => [
                    // Multilang text
                    [
                        'type' => 'text',
                        'label' => $this->l('Badge Text'),
                        'name' => 'text',
                        'lang' => true,
                        'required' => true,
                        'desc' => $this->l('Maximum 50 characters.'),
                        'size' => 30,
                        'maxlength' => 50,
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->l('Background Color'),
                        'name' => 'color_bg',
                        'required' => true,
                        'desc' => $this->l('Select background color.'),
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->l('Text Color'),
                        'name' => 'color_text',
                        'required' => true,
                        'desc' => $this->l('Select text color.'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->l('Position'),
                        'name' => 'position',
                        'required' => true,
                        'desc' => $this->l('Position of the badge on the product image.'),
                        'options' => [
                            'query' => $positions,
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Active'),
                        'name' => 'active',
                        'values' => [
                            ['id' => 'active_on', 'value' => 1, 'label' => $this->l('Enabled')],
                            ['id' => 'active_off', 'value' => 0, 'label' => $this->l('Disabled')],
                        ],
                    ],
                    [
                        'type' => 'shop',
                        'label' => $this->l('Shop Association'),
                        'name' => 'shop',
                        'values' => $shop_options,
                        'desc' => $this->l('Select shops where this badge is available.'),
                    ],
                ],
                'submit' => [
                    'title' => $this->l('Save'),
                    'class' => 'btn btn-default pull-right',
                    'name' => 'submitAddproductbadge',
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->submit_action = 'submitAddproductbadge';
        $helper->currentIndex = AdminController::$currentIndex . '&conf=' . Tools::getValue('conf');
        $helper->token = Tools::getAdminTokenLite('AdminProductBadges');
        $helper->languages = $languages;
        $helper->default_form_language = $default_lang;
        $helper->allow_employee_form_lang = $default_lang;
        $helper->fields_value = [
            'text' => $badge->text,
            'color_bg' => $badge->color_bg ? $badge->color_bg : '#FF0000',
            'color_text' => $badge->color_text ? $badge->color_text : '#FFFFFF',
            'position' => $badge->position ? $badge->position : 'top-left',
            'active' => isset($badge->active) ? $badge->active : 1,
            'shop' => $assigned_shops,
        ];

        return $helper->generateForm([$fields_form]);
    }

    /**
     * Render page header
     *
     * @return string HTML
     */
    public function renderPageHeader()
    {
        $this->page_header_toolbar_btn['new'] = [
            'href' => self::$currentIndex . '&addproductbadge&token=' . Tools::getAdminTokenLite('AdminProductBadges'),
            'desc' => $this->l('Add new badge'),
            'icon' => 'process-icon-new',
        ];

        return parent::renderPageHeader();
    }
}
