<?php
// Print only. Review and run against a restored MariaDB staging database first.
if (PHP_SAPI !== 'cli') exit;
foreach (['rubber_transaction','bales_transaction'] as $table) {
    echo "ALTER TABLE $table
        ADD COLUMN IF NOT EXISTS ejn_seller_id INT NULL,
        ADD COLUMN IF NOT EXISTS ejn_wet_debit DECIMAL(14,2) NULL,
        ADD COLUMN IF NOT EXISTS ejn_revision INT UNSIGNED NOT NULL DEFAULT 0;\n";
}
echo "ALTER TABLE rubber_cashadvance ADD COLUMN IF NOT EXISTS ejn_seller_id INT NULL;\n";
echo "ALTER TABLE bales_purchase_inventory
    ADD COLUMN IF NOT EXISTS ejn_excess FLOAT NULL,
    ADD COLUMN IF NOT EXISTS ejn_weight FLOAT NULL,
    ADD COLUMN IF NOT EXISTS ejn_kilo_bale FLOAT NULL;\n";
if (in_array('--trial-index', $argv, true)) {
    echo "CREATE INDEX IF NOT EXISTS ejn_expense_period ON ledger_expenses(location,date,id,total_amount);\n";
}
