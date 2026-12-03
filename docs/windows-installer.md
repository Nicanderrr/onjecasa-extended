# ONJECASA Windows installation

The setup executable installs a private PHP 8.3 runtime and MariaDB 11.4 database for the current Windows user. The customer does not need XAMPP, Composer, Node.js or Python. Windows 10/11 x64 is required. The web app listens on `127.0.0.1:8000`; MariaDB listens on `127.0.0.1:33067`.

## Install on the customer's PC

1. Sign in as the Windows user who will operate the shop and run `ONJECASA-Setup.exe`.
2. Keep the desktop shortcuts selected. On the last page, choose to set up and open ONJECASA.
3. Enter the shop name, hosted branch code, administrator name/email, and a new password of at least 12 characters. This creates one superadmin account, with no shared/default password.
4. Enter the hosted address and the same sync token used by the hosted installation. The address defaults to `https://onjecasasupermarket.com`. Leaving the token blank allows local setup but disables uploads until configured in `app/.env`.
5. Sign in and import a product backup as described below. Create the cashier accounts needed by the shop.

The installer starts with an **empty product catalog**. It does not copy the development database, `.env`, product uploads, customer records, transactions, Paystack keys, mail passwords, logs or sessions. Normal schema defaults such as the branch and add-on definitions are created by migrations. Configure Paystack separately before accepting electronic payments; internet is required for those payments.

## Move products and their images

On the source installation, select a branch and open **Products → Export Products + Images**. Save the ZIP file and transfer it to the customer's PC.

On the destination, select the correct branch, open **Products → Import Products**, and use **Product backup with images → Import Product Backup**.

- The ZIP contains the selected branch's POS products, codes, prices, costs, stock, categories and linked website product details/main images/gallery images.
- Existing products are matched by branch and code. Their stock is preserved unless **Also replace stock quantities for existing products** is selected. New products receive the stock in the backup.
- Other branches, products absent from the ZIP, sales and customers are left alone. Shared website records are copied when needed to keep another branch's website data separate.
- The export does not include website-only products that have no linked POS product, video media or externally hosted images. Missing/remote images and skipped videos are listed in `README.txt` inside the ZIP.
- PNG, JPG, GIF, WEBP and simple SVG images are supported. Unsafe/complex SVGs must be replaced with raster images first. ZIP uploads and expanded content default to 2 GB, and each image is limited to 10 MB. Shared image bytes count once per backup. Limits can be configured with `PRODUCT_ARCHIVE_MAX_UPLOAD_MB` and `PRODUCT_ARCHIVE_MAX_EXPANDED_MB`; run `php artisan config:clear` afterward. Server PHP upload/post limits, request timeouts and available disk space also apply. Existing desktop installations need `upload_max_filesize=2048M` and `post_max_size=2100M` in `runtime/php/php.ini`, then restart ONJECASA. Installer build scripts use these values for future builds.
- Keep the product codes and hosted branch code consistent for sales synchronization.

To enable this feature on Hostinger, upload `config/product_archive.php`, `app/Support/ProductArchive.php`, `app/Http/Controllers/Admin/ProductArchiveController.php`, `resources/views/pos_admin/products/index.blade.php`, `resources/views/pos_admin/products/import.blade.php`, and `routes/web.php`. Then run `php artisan route:clear` and `php artisan view:clear`. No new migration is required. These working-tree files also contain earlier project changes; preserve any newer hosted edits when deploying.

## Day-to-day use and data

**ONJECASA** starts the local database/web app and opens the login page. **Sync** starts the database if necessary and uploads pending sales with the existing loading/result window. Neither requires a terminal. The original XAMPP shortcuts in the development project are unchanged.

Use **Start menu → ONJECASA → Stop ONJECASA** after finishing sales and syncing to stop the services. Windows shutdown also stops them; reopen ONJECASA after signing back in.

The default installation directory is `%LOCALAPPDATA%\ONJECASA`. The database is under `data/mysql`; configuration is `app/.env`; uploaded images live under `app/public/assets/admin/img/products` and `app/storage/app/public`. Stop ONJECASA before making a full copy of the installation for backup. Uninstall preserves the database, configuration and user-generated files. Do not delete the remaining installation directory unless its data has been backed up.

The setup refuses to overwrite an installation whose bundled runtime is running. Future schema-changing releases need their own migration/upgrade validation; this package is intended primarily for clean installs.

## Rebuild

The build uses an explicit application/runtime allowlist and never reads the development `.env` or exports its database. Build prerequisites on the developer PC: Python, Inno Setup compiler, the XAMPP PHP/VC runtime files and CA bundle, and the official MariaDB Windows archive. Verify the downloaded MariaDB archive against its published SHA256 checksum before extracting.

```powershell
python deployment/windows-installer/build.py --mariadb outputs/installer-tools/mariadb/mariadb-11.4.14-winx64 --compiler outputs/installer-tools/inno/ISCC.exe
```

Each build uses a new directory beneath `outputs/windows-installer-*`. The distributable is `ONJECASA-Setup.exe`, with a SHA256 checksum and build log. Never run first-time setup inside a payload that will be distributed; use a separate installation for testing. The executable is unsigned, so Windows may identify it as an unknown publisher. Production distribution can use the business's code-signing certificate when available.

MariaDB source and license notices, PHP license notices and Composer dependency licenses are bundled. Inno Setup compiler licensing is separate from the generated application; see its [official licensing information](https://jrsoftware.org/isinfo.php).
