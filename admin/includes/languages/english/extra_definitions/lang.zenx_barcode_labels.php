<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
$define = [
    'BOX_TOOLS_ZENX_BARCODE_LABELS' => 'zenX Barcode Labels',
];
$define['BOX_TOOLS_JNS_BARCODE_LABELS'] = 'zenX Barcode Labels'; // legacy language-key alias
return $define;
