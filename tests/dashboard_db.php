<?php
declare(strict_types=1);

// All fixtures are rolled back, and this check must never use the main database.
if (getenv('DB_NAME') !== 'warehouse_qa' || getenv('DB_HOST') !== '127.0.0.1') {
    fwrite(STDERR, "Load the dedicated loopback warehouse_qa environment first.\n");
    exit(2);
}
putenv('WAREHOUSE_SESSION_NAME=NTOU_WAREHOUSE_DASHBOARD_REGRESSION');
ini_set('session.save_path', sys_get_temp_dir());
session_id('qa' . bin2hex(random_bytes(16)));
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../public/partials/layout.php';
require __DIR__ . '/qa_session.php';

function check(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
function fixture(string $table, array $values): int {
    $columns = implode(', ', array_keys($values));
    $marks = implode(', ', array_fill(0, count($values), '?'));
    db()->prepare("INSERT INTO $table ($columns) VALUES ($marks)")->execute(array_values($values));
    return (int)db()->lastInsertId();
}

db()->beginTransaction();
try {
    $tag = bin2hex(random_bytes(4));
    $warehouse = fixture('warehouses', ['name' => '台北倉' . $tag, 'address' => '測試資料']);
    $similar = fixture('warehouses', ['name' => '新台北倉' . $tag, 'address' => '測試資料']);
    $numeric = fixture('warehouses', ['name' => (string)random_int(100000000, 999999999), 'address' => '測試資料']);
    foreach ([[$warehouse, 1], [$warehouse, 2], [$similar, 1], [$numeric, 1]] as [$id, $client]) {
        $section = fixture('sections', ['warehouse_id' => $id, 'client_id' => $client, 'name' => '測試區' . $client, 'capacity' => 100]);
        $good = fixture('goods', ['client_id' => $client, 'name' => '台北倉' . $tag . '-' . $id, 'unit' => '箱']);
        fixture('inventory', ['goods_id' => $good, 'section_id' => $section, 'quantity' => 10, 'arrival_date' => '2026-11-26']);
    }
    qa_sign_in('employee');
    $result = dashboard_data('', $warehouse)['inventory'];
    check(count($result) === 2, 'Warehouse selection included a similarly named warehouse or goods.');
    check(count(dashboard_data('台北倉' . $tag, $warehouse)['inventory']) === 2, 'Searching lost the exact warehouse constraint.');
    ob_start();
    ui_stock_summary(dashboard_data('', $numeric)['inventory']);
    $html = ob_get_clean();
    check(str_contains($html, 'warehouse=' . $numeric), 'Numeric warehouse name did not render a usable link.');
    qa_sign_in('client');
    $clientRows = dashboard_data('', $warehouse)['inventory'];
    check(count($clientRows) === 1, 'Warehouse filter exposed another client\'s stock.');
    check(dashboard_data('', 0)['inventory'] === [], 'Invalid warehouse filter returned stock.');
    echo "PASS exact warehouse filtering, combined search, numeric names, and client isolation\n";

    $ownSection = fixture('sections', ['warehouse_id' => $warehouse, 'client_id' => 1, 'name' => '聚合區', 'capacity' => 100]);
    $otherSection = fixture('sections', ['warehouse_id' => $warehouse, 'client_id' => 2, 'name' => '隔離區', 'capacity' => 100]);
    $name = '聚合%_' . $tag;
    $multi = fixture('goods', ['client_id' => 1, 'name' => $name, 'unit' => '箱']);
    $empty = fixture('goods', ['client_id' => 1, 'name' => $name . '-未入庫', 'unit' => '箱']);
    $depleted = fixture('goods', ['client_id' => 1, 'name' => $name . '-已出清', 'unit' => '箱']);
    $otherGood = fixture('goods', ['client_id' => 2, 'name' => $name, 'unit' => '箱']);
    $lookalike = fixture('goods', ['client_id' => 1, 'name' => '聚合AB' . $tag, 'unit' => '箱']);
    foreach ([[$multi, $ownSection, 7], [$multi, $ownSection, 4], [$multi, $ownSection, 0], [$depleted, $ownSection, 0], [$otherGood, $otherSection, 99]] as [$goodId, $sectionId, $quantity]) {
        fixture('inventory', ['goods_id' => $goodId, 'section_id' => $sectionId, 'quantity' => $quantity, 'arrival_date' => '2026-12-03']);
    }
    $byId = array_column(dashboard_data($name)['goods'], null, 'id');
    check(count($byId) === 3 && !isset($byId[$otherGood]) && !isset($byId[$lookalike]), 'Aggregate search lost literal matching or tenant isolation.');
    check((int)$byId[$multi]['total_quantity'] === 11 && (int)$byId[$multi]['batch_count'] === 3, 'Multiple batches were not aggregated once each.');
    check((int)$byId[$empty]['total_quantity'] === 0 && (int)$byId[$empty]['batch_count'] === 0, 'A good without inventory was omitted or counted as one batch.');
    check((int)$byId[$depleted]['total_quantity'] === 0 && (int)$byId[$depleted]['batch_count'] === 1, 'Depleted stock lost its batch count.');
    qa_sign_in('employee');
    $all = array_column(dashboard_data($name)['goods'], null, 'id');
    check(count($all) === 4 && (int)$all[$otherGood]['total_quantity'] === 99 && (int)$all[$multi]['total_quantity'] === 11, 'Same-name goods from different clients were merged.');
    echo "PASS SQL aggregation for multiple, empty and depleted batches, literal search and same-name tenant isolation\n";
} finally {
    db()->rollBack();
}
$qaFinished = true;
