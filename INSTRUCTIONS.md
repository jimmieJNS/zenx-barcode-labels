# zenX Barcode Labels v1.1.1 - Instructions

**Compatibility:** Zen Cart 2.0.0–2.2.3 (v1.1.1, 2026-12-23). Zen Cart 2.0.0-2.2.3 compatibility verified (manifest widened; no functional changes).

1. Copy `ZenxBarcodeLabels` into `zc_plugins/` so the plugin lives at `zc_plugins/ZenxBarcodeLabels/v1.1.2/`.
2. Install **zenX Barcode Labels** from Admin > Plugins > Plugin Manager.
3. Configure it under Catalog > zenX Barcode Labels.

## Upgrading from v1.0.0 or earlier (plugin renamed in v1.0.1)

Copy the `ZenxBarcodeLabels` folder into `zc_plugins/`, then install **zenX Barcode Labels** v1.1.1 from Admin > Plugins > Plugin Manager. Do not uninstall the old plugin first. The installer migrates the old registration, admin page and profile grants; configuration keys, settings and data are unchanged. Once v1.1.1 shows installed and enabled, delete the old plugin folder from `zc_plugins/`.

## Upgrading to v1.1.1

Copy the new folder into `zc_plugins/`, upgrade in Admin > Plugins > Plugin Manager, then delete the old version folder. Settings and data carry over.

## Using the label queue (v1.1.1)

1. Catalog > zenX Barcode Labels. Search or filter by category/brand.
2. Tick products (header checkbox selects all shown), set Quantity each, Add ticked to queue.
3. Search again and keep adding — the queue holds everything.
4. In the queue, adjust each quantity (0 removes), Remove single items, or Clear queue.
5. Pick the label type (Avery 5160/5163/5164 or thermal 2x1 / 2.25x1.25 / 4x2), set the Avery start position if reusing a partial sheet, tick name/model/price/model-number options, and Print queue.

Live preview: the first queued item (or first search result) renders at the chosen label size and updates instantly with the name/model/price/model-number toggles; Avery types show a sheet mini-grid with the start position and fill, thermal types show the single label at its proportions.


## v1.1.2 (2026-12-30)

- Direct-access guards: opening a plugin PHP file by its web address now shows "Illegal Access" instead of a server error.
