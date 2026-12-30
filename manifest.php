<?php
return [
    'pluginVersion' => 'v1.1.2',
    'pluginName' => 'zenX Barcode Labels',
    'pluginDescription' => 'Print product barcode labels from admin under Catalog > zenX Barcode Labels. Search by name, model or barcode, filter by category or brand, build a persistent label queue across searches with per-item quantities, then print the queue on Avery sheets (with partial-sheet start position) or thermal rolls, with optional name/model/price lines. Barcodes are rendered as Code 128 (Code 128C for even-length numeric codes such as UPC) with no external library or service. Uses the products_barcode field (created by the installer if your store does not have it yet; the same field POS barcode scanning reads where present).',
    'pluginAuthor' => 'zenX',
    'pluginId' => 0,
    'zcVersions' => ['v200', 'v201', 'v210', 'v221', 'v222', 'v223'],
    'changelog' => 'v1.1.2 2026-12-30: direct-access guards on plugin PHP files (typing a plugin file URL now shows Illegal Access instead of a server error). v1.1.1 2026-12-23: Zen Cart 2.0.0-2.2.3 compatibility verified (manifest widened; no functional changes); v1.1.0 2026-12-21: persistent label queue across searches (select-all, add ticked, per-item quantity/remove/clear, queue totals), category (incl. subcategories) and brand filters, all label types selectable at print time (Avery 5160/5163/5164, thermal 2x1/2.25x1.25/4x2), Avery partial-sheet start position, live label preview with sheet mini-grid; v1.0.2 2026-12-20: installer creates products.products_barcode when missing (stock Zen Cart has no barcode column, so the labels page failed on a clean store), Superuser profile grant added, menu wording corrected to Catalog; v1.0.1 2026-12-17: plugin folder and all internal names renamed to zenX (ZenxBarcodeLabels folder, zenx_* admin page/files/classes/functions, zenx-* CSS/JS ids), with installer migration from the pre-rename registration, admin page, profile grants and stored setting helpers - configuration keys and zenx_ tables unchanged, delete the old plugin folder after installing; v1.0.0 initial release 2026-12-10',
    'github_repo' => '',
    'pluginGroups' => [],
];
