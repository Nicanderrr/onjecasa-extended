# Guest cart, mobile navigation, scan sound and business card

Upload these files to the matching paths in the Laravel installation:

```text
app/Http/Controllers/ProductController.php
app/Http/Controllers/Auth/AuthenticatedSessionController.php
app/Http/Controllers/Auth/RegisteredUserController.php
app/Http/Controllers/BusinessCardController.php
app/Support/GuestCart.php
app/Support/BusinessCard.php
routes/web.php
public/css/admin-mobile.css
public/assets/adminhmd/js/main.js
public/js/scan-feedback.js
resources/views/Frontend/layout.blade.php
resources/views/Frontend/index.blade.php
resources/views/auth/register.blade.php
resources/views/auth/login-register.blade.php
resources/views/layouts/pos-admin.blade.php
resources/views/admin/products/partials/barcode-scanner.blade.php
resources/views/pos_admin/orders/create.blade.php
resources/views/cashier/sales/create.blade.php
resources/views/superadmin/business-card.blade.php
resources/views/business-card/show.blade.php
resources/views/business-card/print.blade.php
```

If public files are hosted directly in `public_html`, upload the contents of the listed `public/` paths relative to `public_html`.

No migration, npm build, or new Composer package is required. QR generation uses the existing BaconQrCode dependency; PNG export uses PHP GD.

From the Laravel project directory, run:

```sh
php artisan optimize:clear
```

Refresh open admin/POS pages. Under **Superadmin → Business Card**, enter the public details and the live website base address (for example `https://your-domain.com`), save, and enable the public digital card. The QR links to that address followed by `/business-card`. Test it on a phone before printing. Keep the website address stable after printing.

The front/back SVG downloads are 91 × 61 mm including 3 mm bleed, for trimming to 85 × 55 mm. The print view offers browser Print / Save as PDF with two pages. Use 100% scale and disable browser headers and footers.

Customers can add, update and remove cart items as guests. Checkout prompts for an account; login/signup merges the guest cart and returns the shopper to checkout. Browser sessions must remain enabled.

The POS and cashier scan panels have **Test scan sound**. A successful addition plays two short tones; errors play a lower tone. The camera requires a barcode to leave the frame for approximately one second before accepting the same code again. Intentional repeated hardware scans still increase quantity, with very rapid duplicate events ignored.

Automated test file (optional on production): `tests/Feature/GuestCartAndBusinessCardTest.php`.

Existing modified files also contain earlier local work. Deploy from a backup and keep related earlier changes together.
