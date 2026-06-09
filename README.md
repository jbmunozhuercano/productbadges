# Product Badges Module for PrestaShop 1.7

A PrestaShop 1.7 module that allows you to manage and display visual badges on product images in your catalog.

## Features

- **Badge Management**: Create, edit, and delete badges from the back office
- **Multilang Support**: Badge text can be translated to all active languages (minimum: ES and EN)
- **Multistore Compatible**: Works correctly in multistore installations
- **Product Assignment**: Assign multiple badges to products via the product edit page
- **Frontend Display**: Badges appear on product images in:
  - Category listings
  - Product detail pages
  - Search results (if theme supports it)
- **Configurable Options**:
  - Enable/disable module globally
  - Show/hide badges on listings
  - Show/hide badges on product pages
  - Maximum badges per product (1-10)

## Installation

### Requirements

- PrestaShop 1.7.8.x (tested on 1.7.8.11)
- PHP 7.4 or 8.1
- MySQL 5.6+

### Steps

1. Download or clone this repository
2. Copy the `modules/productbadges` folder to your PrestaShop `modules/` directory
3. Log in to your PrestaShop back office
4. Go to **Modules > Module Manager**
5. Search for "Product Badges"
6. Click **Install**

### Post-Installation

After installation, the module automatically:
- Creates the required database tables
- Adds an admin menu item under **Catalog > Product Badges**
- Creates 4 default badges: NEW, SALE, EXCLUSIVE, LAST UNITS
- Enables the module with default settings

## Usage

### Managing Badges

1. Go to **Catalog > Product Badges**
2. Click **Add new badge** to create a badge
3. Fill in the form:
   - **Badge Text**: Enter text in each active language
   - **Background Color**: Select a hex color
   - **Text Color**: Select a hex color
   - **Position**: Choose top-left or top-right
   - **Active**: Enable/disable the badge
   - **Shop Association**: Select which shops the badge is available in
4. Click **Save**

### Assigning Badges to Products

1. Go to **Catalog > Products**
2. Edit a product
3. Scroll down to the **Product Badges** tab
4. Check the badges you want to assign
5. Click **Save**

### Configuring the Module

1. Go to **Modules > Module Manager**
2. Find "Product Badges"
3. Click **Configure**
4. Adjust settings:
   - **Enable Module**: Turn badges on/off globally
   - **Show on Listings**: Display badges on category/search pages
   - **Show on Product Page**: Display badges on product detail pages
   - **Max Badges per Product**: Set maximum badges displayed (1-10)
5. Click **Save**

## Technical Details

### Database Schema

The module creates 4 tables:

- `ps_productbadges`: Badge definitions (colors, position, active status)
- `ps_productbadges_lang`: Multilang badge text
- `ps_productbadges_product`: Many-to-many relationship between badges and products
- `ps_productbadges_shop`: Multistore associations

### Hooks Used

- `displayProductListingImg`: Display badges on product listings
- `displayProductAdditionalInfo`: Display badges on product pages
- `displayHeader`: Load frontend CSS
- `displayBackOfficeHeader`: Load admin CSS/JS
- `displayAdminProductsExtra`: Show badge assignment tab on product edit page
- `actionProductSave`: Save badge assignments when product is saved

### Security

- All user inputs are sanitized using `pSQL()` and `(int)` casts
- Smarty templates use `|escape:'html':'UTF-8'` for output escaping
- CSRF protection via PrestaShop's built-in token system
- Color validation ensures only valid hex colors are accepted

### Performance

- CSS/JS loaded only where needed (lazy loading)
- Efficient SQL queries with proper indexing
- Badge data cached per request

## What's Included

- Module main file (`productbadges.php`)
- Badge ObjectModel class
- Admin controller with HelperList and HelperForm
- Frontend and backend templates
- CSS/JS assets
- SQL install/uninstall scripts
- Configuration XML

## What's Not Included (By Design)

- **Per-store badge differentiation**: Badges are the same across all stores (as per requirements)
- **Unit tests**: Not required for this exercise
- **Search/Home hooks**: Only included if theme supports it (conditional)
- **Composer dependencies**: No external PHP dependencies
- **External JS libraries**: Only uses jQuery (already in PrestaShop)

## Author

**Jorge Muñoz Huércano**

## License

MIT License

## Version

1.0.0

## Compatibility

- PrestaShop: 1.7.8.x (tested on 1.7.8.11)
- PHP: 7.4 or 8.1
- MySQL: 5.6+

## Support

For issues or questions, please open an issue on the GitHub repository.
