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

---

## Install

1. Back up your store files and database, and test on a copy of your store
   first if you can.
2. Unzip the download and copy the plugin folder so the store contains
   `zc_plugins/JnsBarcodeLabels/v1.0.0/manifest.php` (that is, upload the `JnsBarcodeLabels`
   folder into `zc_plugins/`, keeping the `v1.0.0` version folder inside it).
   Do not rename the `JnsBarcodeLabels` folder and do not copy the files loose into
   the store root. No core files are edited.
3. In Zen Cart admin go to **Modules > Plugin Manager**, find the plugin,
   and click **Install**.
4. If your admin profile does not see **Tools > Barcode Labels**, grant
   it under **Admin > Admins > Admin Profiles**. The installer adds a
   `products_barcode` column to the products table if your store does not
   already have one. This plugin prints labels from that column; it does
   not itself provide a product-edit field for it, so barcode values come
   from wherever your store maintains them (import, another plugin, or
   direct data entry) — or print the model number instead.

## Upgrade

Back up first. Replace `zc_plugins/JnsBarcodeLabels/v1.0.0/` with the new
package contents (or add the newer version folder) and run the Plugin
Manager upgrade/install as prompted. The `products_barcode` column and
its values are kept.

## Uninstall

In **Modules > Plugin Manager**, uninstall **zenX Barcode Labels**. That
removes only the **Tools > Barcode Labels** admin page registration.

## Data retained / purge (complete removal)

Retained on uninstall, on purpose: the `products.products_barcode`
column and every barcode value in it (other tools, e.g. POS scanning, may
read the same field). The plugin creates no tables and no configuration
settings.

To purge completely after uninstalling, delete the
`zc_plugins/JnsBarcodeLabels/` folder. Only if you are sure nothing else
uses the barcode field, also run the SQL below, replacing `PREFIX_` with
your Zen Cart `DB_PREFIX` (often blank). **Warning:** this permanently
deletes all stored barcode values.

```sql
ALTER TABLE PREFIX_products DROP COLUMN products_barcode;
```

## External services

**None.** Barcodes are rendered locally as Code 128 SVG generated in PHP.
No external library, font, or service is contacted.
