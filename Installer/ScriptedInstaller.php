<?php
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    protected function executeInstall()
    {
        global $db;
        // The labels print from products_barcode. Stock Zen Cart has no such
        // column, so add it (same definition as the field the plugin reads).
        $hasBarcode = $db->Execute(
            "SHOW COLUMNS FROM " . TABLE_PRODUCTS . " LIKE 'products_barcode'"
        )->RecordCount() > 0;
        if (!$hasBarcode) {
            $db->Execute(
                "ALTER TABLE " . TABLE_PRODUCTS
                . " ADD COLUMN products_barcode VARCHAR(128) NULL DEFAULT NULL"
            );
        }
        zen_deregister_admin_pages(['toolsJnsBarcodeLabels']);
        zen_register_admin_page('toolsJnsBarcodeLabels', 'BOX_TOOLS_JNS_BARCODE_LABELS',
            'FILENAME_JNS_BARCODE_LABELS', '', 'tools', 'Y', 25);
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES . " (profile_id, page_key)"
            . " SELECT DISTINCT profile_id, 'toolsJnsBarcodeLabels' FROM " . TABLE_ADMIN_PAGES_TO_PROFILES
            . " WHERE page_key IN ('toolsJnsBackup', 'toolsJnsTemplateSettings', 'tools')");
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES . " (profile_id, page_key) VALUES (1, 'toolsJnsBarcodeLabels')");
        parent::executeInstall();
    }

    protected function executeUpgrade($oldVersion)
    {
        // Idempotent: re-register pages / re-check schema, keep all data.
        $this->executeInstall();
        parent::executeUpgrade($oldVersion);
    }

    protected function executeUninstall()
    {
        zen_deregister_admin_pages(['toolsJnsBarcodeLabels']);
        parent::executeUninstall();
    }
}
