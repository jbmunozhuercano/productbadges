# AGENTS.md

Technical specifications for the **productbadges** PrestaShop module.

## Project Overview

Reusable product badge system for PrestaShop 1.7. Badges are created once, assigned to products via the product edit page, and displayed on catalog listings and product detail pages.

- **Module name:** `productbadges`
- **Version:** 1.0.0
- **PS compatibility:** 1.7.0.0 - 1.7.99.99
- **PHP compatibility:** 7.4 / 8.1
- **Author:** Jorge Muñoz Huércano

## File Structure

```
productbadges/
├── productbadges.php              # Module entry: install, uninstall, hooks, config form, render
├── config.xml                     # PS module descriptor
├── logo.png                       # Module icon (PNG)
├── classes/
│   └── Badge.php                  # ObjectModel: CRUD, shop association, badge queries
├── controllers/
│   └── admin/
│       └── AdminProductBadgesController.php  # BO badge CRUD (HelperList + HelperForm)
├── sql/
│   ├── install.php                # DB schema + default badge seed
│   └── uninstall.php              # DROP tables
├── views/
│   ├── templates/
│   │   ├── admin/
│   │   │   └── product_tab.tpl    # Badge assignment on product edit page
│   │   └── front/
│   │       └── badges.tpl         # Frontend badge rendering
│   ├── css/
│   │   ├── admin.css              # BO styles (product tab, badge form preview)
│   │   └── front.css              # FO badge positioning and styles
│   └── js/
│       └── admin.js               # Badge preview on form page only
└── translations/
```

## Database Schema

Singular table names (`productbadge`, not `productbadges`). PrestaShop derives column names from table name.

```sql
ps_productbadge          # id_productbadge, color_bg, color_text, position, active, date_add, date_upd
ps_productbadge_lang     # id_productbadge, id_lang, text (max 50 chars)
ps_productbadge_product  # id_productbadge, id_product (badge-product assignment)
ps_productbadge_shop     # id_productbadge, id_shop (shop association)
```

### Seed Data

4 default badges: NEW (#FF0000), SALE (#FF6600), EXCLUSIVE (#9933CC), LAST UNITS (#CC0000). All top-left/top-right, active by default.

## Hooks

| Hook | Purpose |
|------|---------|
| `displayHeader` | Load front CSS on catalog and product pages |
| `displayProductAdditionalInfo` | Show badges on product detail pages |
| `displayProductPriceBlock` | Show badges on catalog listing thumbnails |
| `displayBackOfficeHeader` | Load admin CSS |
| `displayAdminProductsOptionsStepTop` | Badge assignment UI on product edit page |
| `actionProductSave` | Save badge-product associations on product save |

## Module Installation

1. `parent::install()` first
2. `registerHook()` for all 6 hooks
3. `executeSqlFile('install')` — creates tables + seeds badges
4. `installTab()` — registers `AdminProductBadges` under Catalog (parent id=9)

## Module Uninstallation

1. `parent::uninstall()` first
2. `executeSqlFile('uninstall')` — drops tables
3. `uninstallTab()` — removes admin tab
4. `Configuration::deleteByName()` for all config keys

## Configuration Keys

| Key | Type | Default | Range |
|-----|------|---------|-------|
| `PRODUCTBADGES_ENABLED` | bool | 1 | — |
| `PRODUCTBADGES_SHOW_LISTINGS` | bool | 1 | — |
| `PRODUCTBADGES_SHOW_PRODUCT_PAGE` | bool | 1 | — |
| `PRODUCTBADGES_MAX_BADGES` | int | 3 | 1-10 |

## Coding Conventions

### PHP

- `bootstrap = true` in module constructor
- `$this->l()` for all translatable strings
- `pSQL()`, `(int)`, `Tools::getValue()` for input sanitization
- `{$var|escape:'html':'UTF-8'}` in Smarty templates
- ObjectModel field `text` (not `name`) matches DB column `productbadge_lang.text`
- `$this->context->smarty->assign()` for template variables
- `$this->errors[]` / `$this->confirmations[]` for user messages
- CSRF tokens via `Tools::getAdminTokenLite()`
- `$helper->languages` must include `is_default` flag for each language

### ObjectModel (Badge)

- `$definition['table'] = 'productbadge'` (singular)
- `$definition['primary'] = 'id_productbadge'`
- `$definition['fields']` uses `self::TYPE_STRING` for position
- `getShops()` returns all shop associations (no shop context filter)
- `getAllBadges()` and `getBadgesForProduct()` accept `$active_only` parameter
- `assignBadgesToProduct()` does DELETE + multi-INSERT (not wrapped in transaction)
- `delete()` removes from `productbadge_product` and `productbadge_shop` before `parent::delete()`
- `updateShops()` replaces all shop associations for a badge

### AdminController (AdminProductBadgesController)

- `$this->table = 'productbadge'` (not `productbadges`)
- `$this->lang = true` — multilang ObjectModel
- `$this->explicitSelect = true` — explicit column selection in queries
- `$this->fields_list` uses `filter_key => 'b!text'` — lang table alias is `b` (not `bl`)
- `renderColorPreview()` / `renderTextColorPreview()` are callback methods for color columns
- `processStatus()` uses the submitted `$active` value (not blind toggle)
- No custom `processBulk()` — parent handles via `$this->bulk_actions` definition
- `renderList()` sets `$this->toolbar_btn` for the "Add new" button

### Admin JS (`admin.js`)

- Badge preview only initializes when `select[name="position"]` exists (form page only)
- Color pickers only bind when `input[name="color_bg"]` exists (form page only)
- Preview selector: `input[name^="text_"]:first` (multilang field naming)

### Smarty Templates

- `product_tab.tpl`: uses `$link->getAdminLink('AdminProductBadges')` for navigation
- `badges.tpl`: escapes all values with `|escape:'html':'UTF-8'` and `|intval`
- Badge container: `position: absolute` on listings, `position: relative` on product page

## PrestaShop 1.7 Gotchas (Lessons Learned)

1. **`parent::install()` must be called BEFORE `registerHook()`** — PS checks module registration first
2. **`installTab()` does NOT accept `route_name`** — requires a Symfony route definition or throws error
3. **`$this->l()` cannot be called before `parent::__construct()`** — translator not initialized
4. **`displayProductListingImg` hook does not exist** in PS 1.7 — use `displayProductPriceBlock`
5. **`displayAdminProductsExtra` may not render** in some PS 1.7.8.x installs — use `displayAdminProductsOptionsStepTop`
6. **AdminController aliases lang table as `b`**, not `bl` — `filter_key` must match
7. **`HelperForm` requires `is_default`** in each language array entry
8. **Table names must be singular** — plural causes wrong column derivation (e.g., `id_productbadges` instead of `id_productbadge`)
9. **`Configuration::get()` returns `'0'`** (truthy) for disabled booleans — use `=== false` to check existence
10. **`config_es.xml` translation artifact** appears in git — must be removed from tracking

## Environment

- **PrestaShop install:** `/home/jbmunoz/Docker/PrestaShop/`
- **Docker containers:** `prestashop_appserver_1` (app), `prestashop_database_1` (MySQL)
- **DB:** host=`database`, user=`root`, pass=`''`, db=`prestashop`, prefix=`ps_`
- **Admin URL:** `http://prestashop.lndo.site/admin110dk4igl/`
- **Deploy:** `docker cp <src> prestashop_appserver_1:/app/modules/productbadges/`
- **Clear cache:** `docker exec prestashop_appserver_1 rm -rf /app/var/cache/*`

## Testing Checklist

- [ ] Badge list loads without SQL errors
- [ ] Create new badge with multilang text, colors, position
- [ ] Edit existing badge
- [ ] Delete badge
- [ ] Toggle badge status (active/inactive)
- [ ] Assign badges to product via product edit page
- [ ] Save product and verify badge assignment persists
- [ ] Frontend listing shows badges on thumbnails
- [ ] Frontend product page shows badges above title
- [ ] Badge preview works on create/edit form only (not listing)
- [ ] Uninstall removes all tables, tab, hooks, config
