# zenX Barcode Labels v1.1.1

**Compatibility:** Zen Cart 2.0.0–2.2.3 (v1.1.1, 2026-12-23). Zen Cart 2.0.0-2.2.3 compatibility verified (manifest widened; no functional changes).

Print product barcode labels from Zen Cart admin: **Catalog > zenX Barcode Labels**.

- Search products by name, model, or barcode, or filter by category
  (including subcategories) and brand; tick products (or select all)
  and Add ticked to queue. The queue persists across searches, with a
  quantity per product, remove/clear, and running totals — build a
  mixed batch, then print it in one run.
- Avery partial sheets: set the start label position to reuse a sheet
  with labels already peeled off.
- Label sizes: Avery 5160 (30-up), Avery 5163 (10-up), Avery 5164 (6-up),
  thermal 2" x 1", thermal 2.25" x 1.25", thermal 4" x 2".
- Per-item quantities, optional product name / model / price lines.
- Barcodes render as Code 128 SVG generated in PHP (Code 128C for
  even-length numeric codes such as 12-digit UPC). No external library,
  font, or service; labels print cleanly and scan at POS.
- Products without a barcode can be labelled with their model number
  (optional checkbox) so every shelf item is scannable.
- Uses `products.products_barcode` (the installer creates the column if your
store does not have it yet), the same field POS barcode scanning
  and the product-page UPC/Barcode specification read. Edit it on the
  product edit page next to Model/MPN.

Install via Plugin Manager (encapsulated). Uninstall removes the admin
page registration only; no product data is touched.

## Upgrading from v1.0.0 or earlier (plugin renamed in v1.0.1)

Copy the `ZenxBarcodeLabels` folder into `zc_plugins/`, then install **zenX Barcode Labels** v1.1.1 from Admin > Plugins > Plugin Manager. Do not uninstall the old plugin first. The installer migrates the old registration, admin page and profile grants; configuration keys, settings and data are unchanged. Once v1.1.1 shows installed and enabled, delete the old plugin folder from `zc_plugins/`.
Live preview: the first queued item (or first search result) renders at the chosen label size and updates instantly with the name/model/price/model-number toggles; Avery types show a sheet mini-grid with the start position and fill, thermal types show the single label at its proportions.


## v1.1.2 (2026-12-30)

- Direct-access guards: opening a plugin PHP file by its web address now shows "Illegal Access" instead of a server error.
