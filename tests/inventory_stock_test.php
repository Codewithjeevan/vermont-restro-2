<?php
// Run: php tests/inventory_stock_test.php (no database or stock writes).
if (PHP_SAPI !== 'cli') exit('Command line only');
define('BASEPATH', __DIR__ . '/../system/');
require __DIR__ . '/../application/helpers/my_helper.php';
require __DIR__ . '/../application/language/english/english_lang.php';
function lang($key) { global $lang; return $lang[$key]; }
function base_url() { return ''; }

$checks = 0;
function checkStock($condition, $label) {
    global $checks;
    $checks++;
    if (!$condition) throw new RuntimeException($label);
}
function ingredientStock($quantity, $rate = 1000, $alert = 2) {
    return (object) array(
        'id' => 1, 'name' => 'Stock test', 'code' => '1', 'category_name' => 'Test',
        'conversion_rate' => $rate, 'alert_quantity' => $alert,
        'unit_name' => 'g', 'unit_name2' => '1 Kg',
        'total_consumption_plus' => $quantity,
    );
}

$bun = ingredientStock(122, 12, 24);
$bun->unit_name = '1 Pcs';
$bun->unit_name2 = '1*12 Pcs';
$stock = inventoryStockSummary($bun);
checkStock($stock['consumption_quantity'] === 122.0, '122 buns stay 122 pieces');
checkStock(abs($stock['purchase_quantity'] - 122 / 12) < 1e-10, 'purchase quantity uses the full fractional pack');
checkStock($stock['is_low'], '122 pieces are below the 24-pack low limit');
checkStock($stock['purchase_unit'] === 'Pack (12 Pcs)' && $stock['consumption_unit'] === 'Pcs', 'legacy bun unit labels are clear');
checkStock(abs($stock['purchase_quantity'] * 6 - 61) < 1e-10, 'stock value remains 61 at 6 per pack');
checkStock(!inventoryStockSummary(ingredientStock(289, 12, 24))['is_low'], 'stock above 24 packs is not low');
checkStock(inventoryStockSummary(ingredientStock(288, 12, 24))['is_low'], 'exact low threshold is included');
checkStock(inventoryStockSummary(ingredientStock(1500))['is_low'], '1.5 kg is below 2 kg even though 1500 is above 2');
checkStock(!inventoryStockSummary(ingredientStock(4000))['is_low'], '4 kg is not below 2 kg');

foreach (array(-1500 => '-1.5', -216 => '-0.216', 0 => '0', 4000 => '4') as $quantity => $expected) {
    $stock = inventoryStockSummary(ingredientStock($quantity));
    checkStock(formatStockQuantity($stock['purchase_quantity']) === $expected, 'signed purchase quantity for ' . $quantity);
    checkStock(formatStockQuantity($stock['consumption_quantity']) === (string) $quantity, 'signed total quantity for ' . $quantity);
}
$stock = inventoryStockSummary(ingredientStock(-216.4));
checkStock(formatStockQuantity($stock['consumption_quantity']) === '-216.4', 'fractional grams are preserved');
checkStock(formatStockQuantity($stock['purchase_quantity']) === '-0.2164', 'fractional negative kilograms are preserved');
$stock = inventoryStockSummary(ingredientStock(1.25, 0.5, 2));
checkStock($stock['purchase_quantity'] === 2.5 && !$stock['is_low'], 'conversion rates below one are not truncated');
$stock = inventoryStockSummary(ingredientStock(5.75, 2.5, 3));
checkStock($stock['purchase_quantity'] === 2.3 && $stock['is_low'], 'fractional conversion rates remain exact');
checkStock(inventoryStockSummary(ingredientStock(0.1 + 0.2, 1, 0.3))['is_low'], 'floating point noise does not hide a threshold alert');
foreach (array(0, '', null, -1) as $rate) {
    checkStock(inventoryStockSummary(ingredientStock(7.5, $rate))['purchase_quantity'] === 7.5, 'invalid rate safely falls back to one');
}
$unset_rate = ingredientStock(7.5, 0);
$unset_rate->total_purchase = 10;
checkStock(inventoryStockInConsumptionUnits($unset_rate) === 7.5, 'unset conversion rate preserves the original movement calculation');

$movements = ingredientStock(7, 2.5, 0);
$movements->total_purchase = 10;
$movements->total_transfer_plus = 2;
$movements->total_transfer_plus_2 = 3;
$movements->total_production = 4;
$movements->total_transfer_minus = 1;
$movements->total_transfer_minus_2 = 2;
$movements->total_consumption = 5;
$movements->total_modifiers_consumption = 1;
$movements->total_waste = 0.5;
$movements->total_consumption_minus = 0.25;
checkStock(inventoryStockInConsumptionUnits($movements) === 40.25, 'all purchases, sales, modifiers, waste, transfers, production and adjustments contribute in the right units');
$movements->total_purchase = null;
checkStock(inventoryStockInConsumptionUnits($movements) === 15.25, 'NULL movement sums count as zero');
checkStock(formatStockQuantity(-0.00000001) === '0', 'no negative zero');
checkStock(formatStockQuantity(0.000125, 6) === '0.000125', 'small consumption amounts retain six decimals');
checkStock(inventoryUnitLabel('1.0 Kg') === 'Kg', 'single-unit prefix is removed');
checkStock(inventoryUnitLabel('10 Kg') === '10 Kg', 'meaningful multi-unit labels are preserved');
checkStock(inventoryUnitLabel('1/2 Kg') === '1/2 Kg', 'fractional unit labels are preserved');

$inventory = array(ingredientStock(0));
ob_start();
require __DIR__ . '/../application/views/inventory/inventoryAlertList.php';
$html = ob_get_clean();
checkStock(substr_count($html, 'class="stock-number">0</span>') === 2, 'both stock columns show zero rather than blank');
checkStock(substr_count($html, 'data-order="0"') === 2, 'zero has a numeric sort value');
checkStock(substr_count($html, 'stock-low') === 2, 'both equivalent quantities use the same low-stock state');
$inventory[0]->unit_name2 = '<script>alert(1)</script>';
ob_start();
require __DIR__ . '/../application/views/inventory/inventoryAlertList.php';
$html = ob_get_clean();
checkStock(strpos($html, '<script>alert(1)') === false && strpos($html, '&lt;script&gt;') !== false, 'unit labels are escaped');
echo "PASS: $checks inventory stock checks\n";
