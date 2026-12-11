# zenX Barcode Labels — Instructions

Version v1.0.0 · Requires Zen Cart 2.2.0, 2.2.1 or 2.2.2 · Author: zenX

## What it does

Print product barcode labels from admin under **Tools > Barcode Labels**. Search by name, model or barcode, choose a label size (Avery sheets or thermal rolls), copies per product, and optional name/model/price lines. Barcodes are drawn as Code 128 (Code 128C for even-length numeric codes such as UPC) with no external library or service. It uses the `products_barcode` field, which barcode scanning also reads.

## Requirements

Zen Cart 2.2.x only. Products need a value in the `products_barcode` field to print a barcode.

## Install

1. In your Zen Cart admin, go to **Modules > Plugin Manager**.
2. If the plugin is already listed, skip to step 4. Otherwise, upload the
   plugin folder (`JnsBarcodeLabels`) into your store's
   `zc_plugins/` directory, keeping the version folder inside it
   (`zc_plugins/JnsBarcodeLabels/v1.0.0/`).
3. In **Modules > Plugin Manager**, find the plugin in the list and click
   **Install**. The installer creates the tables and settings it needs.
4. If your admin profile does not see the new menu item, go to
   **Admin > Admins > Admin Profiles**, edit your profile, and tick the
   new page.
5. Test on a copy of your store first if you can, and take a backup
   (files + database) before installing any plugin.

## Uninstall

Go to **Modules > Plugin Manager**, select the plugin and click
**Uninstall**. Uninstalling removes the plugin's files from the store
and its admin pages. Check the plugin's own notes below for anything
it stores in the database that uninstalling does or does not remove.

## Configure

There are no settings to configure. Label size, copies and the name/model/price lines are chosen on the print page each time you print.

## How to use it

1. Go to **Tools > Barcode Labels**.
2. Search for the product(s) by name, model or barcode.
3. Pick a label size: Avery 5160 (2-5/8" x 1", 30 per sheet), Avery 5163 (4" x 2", 10 per sheet), Avery 5164 (4" x 3-1/3", 6 per sheet), or a thermal roll size (2" x 1", 2.25" x 1.25", or 4" x 2").
4. Set copies per product and tick the name, model and price lines you want.
5. Print. Use your browser's print dialog and the matching label stock.

Day to day: use it when new stock arrives and needs shelf or bin labels.

## Notes and conflicts

If a product has no barcode value, it has nothing to print — fill in `products_barcode` on the product first.
## Tested on a clean store

Test-installed Dec 11, 2026 on a fresh Zen Cart 2.2.2 store with only the demo catalog. Stock Zen Cart has no `products_barcode` column, so the search page originally crashed with `Unknown column 'products_barcode'`. Fixed: the installer now adds the `products_barcode` column (VARCHAR 128, nullable) when it is missing, and the search/print pages tolerate a store where the column is absent. Verified by uninstalling and reinstalling: the column was created and the search finds products.

---
*zenX plugin for Zen Cart. Install on a test copy of your store first, and keep a backup.*
