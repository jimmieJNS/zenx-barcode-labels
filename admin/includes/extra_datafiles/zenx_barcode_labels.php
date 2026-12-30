<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
define('FILENAME_ZENX_BARCODE_LABELS', 'zenx_barcode_labels');
// Legacy constant alias (pre-rename name) for companion plugins/templates.
if (!defined('FILENAME_JNS_BARCODE_LABELS')) define('FILENAME_JNS_BARCODE_LABELS', 'zenx_barcode_labels');
