<?php
return [
    'pluginVersion' => 'v1.0.2',
    'pluginName' => 'zenX Barcode Labels',
    'pluginDescription' => 'Print product barcode labels from admin under Catalog > zenX Barcode Labels. Search by name, model or barcode, choose a label size (Avery sheets or thermal rolls), copies per product, and optional name/model/price lines. Barcodes are rendered as Code 128 (Code 128C for even-length numeric codes such as UPC) with no external library or service. Uses the products_barcode field (created by the installer if your store does not have it yet; the same field POS barcode scanning reads where present).',
    'pluginAuthor' => 'zenX',
    'pluginId' => 0,
    'zcVersions' => ['v2.2.0', 'v2.2.1', 'v2.2.2'],
    'changelog' => 'v1.0.2 2026-12-20: installer creates products.products_barcode when missing (stock Zen Cart has no barcode column, so the labels page failed on a clean store), Superuser profile grant added, menu wording corrected to Catalog; v1.0.1 2026-12-17: plugin folder and all internal names renamed to zenX (ZenxBarcodeLabels folder, zenx_* admin page/files/classes/functions, zenx-* CSS/JS ids), with installer migration from the pre-rename registration, admin page, profile grants and stored setting helpers - configuration keys and zenx_ tables unchanged, delete the old plugin folder after installing; v1.0.0 initial release 2026-12-10',
    'github_repo' => '',
    'pluginGroups' => [],
];
