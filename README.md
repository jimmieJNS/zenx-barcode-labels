# zenX Barcode Labels v1.0.0

Print product barcode labels from Zen Cart admin: **Tools > Barcode Labels**.

- Search products by name, model, or barcode; tick the ones to label.
- Label sizes: Avery 5160 (30-up), Avery 5163 (10-up), Avery 5164 (6-up),
  thermal 2" x 1", thermal 2.25" x 1.25", thermal 4" x 2".
- Copies per product, optional product name / model / price lines.
- Barcodes render as Code 128 SVG generated in PHP (Code 128C for
  even-length numeric codes such as 12-digit UPC). No external library,
  font, or service; labels print cleanly and scan at POS.
- Products without a barcode can be labelled with their model number
  (optional checkbox) so every shelf item is scannable.
- Uses `products.products_barcode` (added by the installer if your store
  does not have it), the same field barcode scanning reads. This plugin
  does not add a product-edit field for it; barcode values come from
  wherever your store maintains them, or print the model number instead.

Install via Plugin Manager (encapsulated). Uninstall removes the admin
page registration only; no product data is touched.

## License

Licensed under the GNU General Public License v2.0 — see LICENSE.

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
