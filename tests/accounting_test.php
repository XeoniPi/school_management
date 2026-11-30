<?php
/**
 * KMA — tests/accounting_test.php   (CLI ONLY)
 * Usage:  php tests/accounting_test.php [dbname] [user] [pass] [host]
 * Run against a COPY of the database (it writes test vouchers). Never run on live data.
 */
if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }
require __DIR__ . '/../config/accounting.php';
require __DIR__ . '/../config/inventory.php';

$db = isset($argv[1]) ? $argv[1] : 'kma_test'; $u = isset($argv[2]) ? $argv[2] : 'root';
$p = isset($argv[3]) ? $argv[3] : ''; $h = isset($argv[4]) ? $argv[4] : 'localhost';
$pdo = new PDO("mysql:host=$h;dbname=$db;charset=utf8mb4", $u, $p, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

$pass = 0; $fail = 0;
function ok($c, $m) { global $pass, $fail; if ($c) { $pass++; echo "  ok   $m\n"; } else { $fail++; echo "  FAIL $m\n"; } }
function throws($fn, $m, $needle = '') {
    try { $fn(); ok(false, "$m (no exception)"); }
    catch (KmaAccException $e) { ok($needle === '' || stripos($e->getMessage(), $needle) !== false, "$m [" . $e->getMessage() . "]"); }
}
$uid = (int)$pdo->query('SELECT id FROM admin_users ORDER BY id LIMIT 1')->fetchColumn();
function acc($pdo, $code) { $s = $pdo->prepare('SELECT id FROM acc_accounts WHERE code=?'); $s->execute([$code]); return (int)$s->fetchColumn(); }
function head($pdo, $code) { $s = $pdo->prepare('SELECT id FROM acc_heads WHERE code=?'); $s->execute([$code]); return (int)$s->fetchColumn(); }
function integrity($pdo) { foreach (kmaAccIntegrityCheck($pdo) as $c) { if (!$c[1]) { return $c[0] . ' => ' . $c[2]; } } return ''; }
$today = date('Y-m-d');

echo "== money parsing\n";
ok(kmaAccParseMoney('1,234.5') === 123450, 'parse 1,234.5');
ok(kmaAccParseMoney('১২.৫০') === 1250, 'bengali digits');
ok(kmaAccParseMoney('0') === null && kmaAccParseMoney('-5') === null && kmaAccParseMoney('1.234') === null && kmaAccParseMoney('abc') === null, 'rejects zero/neg/3dp/text');
ok(kmaAccParseMoney('99999999') === null, 'rejects over limit');
ok(kmaAccParseQty('2.5') === 2500 && kmaAccParseQty('0.0001') === null, 'qty parse');
ok(kmaAccDec(-5) === '-0.05' && kmaAccDec(123456) === '1234.56', 'dec format');

echo "== baseline\n";
ok(integrity($pdo) === '', 'integrity before: ' . integrity($pdo));
$cashBefore = kmaAccAccountBalance($pdo, acc($pdo, '1001'));

echo "== receipt / payment\n";
$vid = kmaAccPostSimple($pdo, 'income', ['head_id' => head($pdo, 'DONATION'), 'account_id' => acc($pdo, '1001'), 'amount' => 150000, 'date' => $today, 'narration' => 't'], $uid);
ok($vid > 0 && kmaAccAccountBalance($pdo, acc($pdo, '1001')) === $cashBefore + 150000, 'income raises cash');
throws(function () use ($pdo, $uid, $today) { kmaAccPostSimple($pdo, 'expense', ['head_id' => head($pdo, 'DONATION'), 'account_id' => acc($pdo, '1001'), 'amount' => 100, 'date' => $today], $uid); }, 'income head as expense rejected', 'cannot be used');
throws(function () use ($pdo, $uid, $today) { kmaAccPostSimple($pdo, 'income', ['head_id' => head($pdo, 'DONATION'), 'account_id' => acc($pdo, '4004'), 'amount' => 100, 'date' => $today], $uid); }, 'non-cash account rejected', 'cash');
throws(function () use ($pdo, $uid) { kmaAccPostSimple($pdo, 'income', ['head_id' => head($pdo, 'DONATION'), 'account_id' => acc($pdo, '1001'), 'amount' => 100, 'date' => 'bad'], $uid); }, 'bad date rejected');
$rid = kmaAccReverseVoucher($pdo, $vid, 'test', $uid);
ok(kmaAccAccountBalance($pdo, acc($pdo, '1001')) === $cashBefore, 'reversal restores cash');
throws(function () use ($pdo, $vid, $uid) { kmaAccReverseVoucher($pdo, $vid, 'again', $uid); }, 'double reversal blocked', 'cannot be reversed');
throws(function () use ($pdo, $rid, $uid) { kmaAccReverseVoucher($pdo, $rid, 'x', $uid); }, 'reversal of reversal blocked');
ok(integrity($pdo) === '', 'integrity: ' . integrity($pdo));

echo "== journal\n";
throws(function () use ($pdo, $uid, $today) { kmaAccPostJournal($pdo, $today, 'x', '', [['account_id' => acc($pdo, '1001'), 'debit' => 100, 'credit' => 0], ['account_id' => acc($pdo, '4004'), 'debit' => 0, 'credit' => 90]], $uid); }, 'unbalanced journal rejected', 'not balanced');
throws(function () use ($pdo, $uid, $today) { kmaAccPostJournal($pdo, $today, 'x', '', [['account_id' => acc($pdo, '1101'), 'debit' => 100, 'credit' => 0], ['account_id' => acc($pdo, '4004'), 'debit' => 0, 'credit' => 100]], $uid); }, 'control account blocked', 'control');
$jv = kmaAccPostJournal($pdo, $today, 'opening cash', '', [['account_id' => acc($pdo, '1002'), 'debit' => 500000, 'credit' => 0], ['account_id' => acc($pdo, '3001'), 'debit' => 0, 'credit' => 500000]], $uid);
ok($jv > 0, 'balanced journal posts');

echo "== lock date\n";
kmaAccSetSetting($pdo, 'lock_date', $today);
throws(function () use ($pdo, $uid, $today) { kmaAccPostSimple($pdo, 'income', ['head_id' => head($pdo, 'DONATION'), 'account_id' => acc($pdo, '1001'), 'amount' => 100, 'date' => $today], $uid); }, 'locked period blocks posting', 'closed');
kmaAccSetSetting($pdo, 'lock_date', '');

echo "== fees\n";
$stu = (int)$pdo->query("SELECT id FROM admissions WHERE status='enrolled' LIMIT 1")->fetchColumn();
$rej = (int)$pdo->query("SELECT id FROM admissions WHERE status<>'enrolled' LIMIT 1")->fetchColumn();
$mon = head($pdo, 'MON-FEE'); $adm = head($pdo, 'ADM-FEE');
throws(function () use ($pdo, $uid, $rej, $today, $mon) { kmaAccCreateFeeInvoice($pdo, ['student_id' => $rej, 'invoice_date' => $today, 'items' => [['head_id' => $mon, 'amount' => 100]]], $uid); }, 'non-enrolled student rejected', 'enrolled');
throws(function () use ($pdo, $uid, $stu, $today) { kmaAccCreateFeeInvoice($pdo, ['student_id' => $stu, 'invoice_date' => $today, 'items' => [['head_id' => head($pdo, 'DONATION'), 'amount' => 100]]], $uid); }, 'income head not allowed on invoice', 'fee heads');
throws(function () use ($pdo, $uid, $stu, $today, $mon) { kmaAccCreateFeeInvoice($pdo, ['student_id' => $stu, 'invoice_date' => $today, 'discount' => 100, 'items' => [['head_id' => $mon, 'amount' => 100]]], $uid); }, 'discount >= subtotal rejected', 'discount');
$idem = bin2hex(random_bytes(16));
$r1 = kmaAccCreateFeeInvoice($pdo, ['student_id' => $stu, 'invoice_date' => $today, 'period_label' => 'Test-M', 'idem' => $idem, 'discount' => 20000,
    'items' => [['head_id' => $mon, 'amount' => 100000], ['head_id' => $adm, 'amount' => 50000]]], $uid);
$r2 = kmaAccCreateFeeInvoice($pdo, ['student_id' => $stu, 'invoice_date' => $today, 'period_label' => 'Test-M', 'idem' => $idem, 'items' => [['head_id' => $mon, 'amount' => 100000]]], $uid);
ok($r2['duplicate'] && $r2['id'] === $r1['id'], 'idempotent resubmit returns same invoice');
throws(function () use ($pdo, $uid, $stu, $today, $mon) { kmaAccCreateFeeInvoice($pdo, ['student_id' => $stu, 'invoice_date' => $today, 'period_label' => 'Test-M', 'items' => [['head_id' => $mon, 'amount' => 100]]], $uid); }, 'same period/head billed twice blocked', 'already billed');
$inv = $pdo->query('SELECT * FROM fee_invoices WHERE id=' . (int)$r1['id'])->fetch();
ok($inv['total'] === '1300.00' && $inv['subtotal'] === '1500.00', 'invoice totals 1500-200=1300');
ok(kmaAccAccountBalance($pdo, acc($pdo, '1101')) === 130000, 'receivable = 1300');
ok(integrity($pdo) === '', 'integrity: ' . integrity($pdo));
throws(function () use ($pdo, $uid, $stu, $today) { kmaAccReceiveFeePayment($pdo, ['student_id' => $stu, 'payment_date' => $today, 'account_id' => acc($pdo, '1001'), 'amount' => 130001], $uid); }, 'overpayment rejected', 'exceeds');
$pay = kmaAccReceiveFeePayment($pdo, ['student_id' => $stu, 'payment_date' => $today, 'account_id' => acc($pdo, '1001'), 'amount' => 50000, 'idem' => bin2hex(random_bytes(16))], $uid);
ok(kmaAccInvoicePaid($pdo, $r1['id']) === 50000, 'partial payment allocated');
$pay2 = kmaAccReceiveFeePayment($pdo, ['student_id' => $stu, 'payment_date' => $today, 'account_id' => acc($pdo, '1001'), 'amount' => 80000], $uid);
ok(kmaAccInvoicePaid($pdo, $r1['id']) === 130000, 'fully paid');
throws(function () use ($pdo, $uid, $stu, $today) { kmaAccReceiveFeePayment($pdo, ['student_id' => $stu, 'payment_date' => $today, 'account_id' => acc($pdo, '1001'), 'amount' => 100], $uid); }, 'no dues -> rejected', 'no outstanding');
throws(function () use ($pdo, $r1, $uid) { kmaAccCancelFeeInvoice($pdo, $r1['id'], 'x', $uid); }, 'paid invoice cannot be cancelled', 'payments');
throws(function () use ($pdo, $pay, $uid) { $v = $pdo->query('SELECT voucher_id FROM fee_payments WHERE id=' . (int)$pay['id'])->fetchColumn(); kmaAccReverseVoucher($pdo, $v, 'x', $uid); }, 'sourced voucher cannot be reversed directly', 'document');
kmaAccReverseFeePayment($pdo, $pay['id'], 'wrong', $uid);
ok(kmaAccInvoicePaid($pdo, $r1['id']) === 80000, 'payment reversal restores due');
kmaAccReverseFeePayment($pdo, $pay2['id'], 'wrong', $uid);
kmaAccCancelFeeInvoice($pdo, $r1['id'], 'test cancel', $uid);
ok(kmaAccAccountBalance($pdo, acc($pdo, '1101')) === 0, 'receivable back to 0 after cancel');
ok(integrity($pdo) === '', 'integrity: ' . integrity($pdo));

echo "== manual allocation\n";
$a = kmaAccCreateFeeInvoice($pdo, ['student_id' => $stu, 'invoice_date' => $today, 'period_label' => 'A1', 'items' => [['head_id' => $mon, 'amount' => 10000]]], $uid)['id'];
$b = kmaAccCreateFeeInvoice($pdo, ['student_id' => $stu, 'invoice_date' => $today, 'period_label' => 'B1', 'items' => [['head_id' => $mon, 'amount' => 20000]]], $uid)['id'];
throws(function () use ($pdo, $uid, $stu, $today, $a, $b) { kmaAccReceiveFeePayment($pdo, ['student_id' => $stu, 'payment_date' => $today, 'account_id' => acc($pdo, '1001'), 'amount' => 15000, 'mode' => 'manual', 'alloc' => [$a => 11000, $b => 4000]], $uid); }, 'manual alloc > invoice due rejected', 'exceeds');
throws(function () use ($pdo, $uid, $stu, $today, $a, $b) { kmaAccReceiveFeePayment($pdo, ['student_id' => $stu, 'payment_date' => $today, 'account_id' => acc($pdo, '1001'), 'amount' => 15000, 'mode' => 'manual', 'alloc' => [$a => 5000, $b => 4000]], $uid); }, 'manual alloc sum mismatch rejected', 'must equal');
kmaAccReceiveFeePayment($pdo, ['student_id' => $stu, 'payment_date' => $today, 'account_id' => acc($pdo, '1001'), 'amount' => 15000, 'mode' => 'manual', 'alloc' => [$b => 15000]], $uid);
ok(kmaAccInvoicePaid($pdo, $b) === 15000 && kmaAccInvoicePaid($pdo, $a) === 0, 'manual allocation to chosen invoice');
ok(integrity($pdo) === '', 'integrity: ' . integrity($pdo));

echo "== config lifecycle\n";
$gid = (int)$pdo->query("SELECT id FROM acc_groups WHERE code='4000'")->fetchColumn();
$hid = kmaAccSaveHead($pdo, 0, ['head_kind' => 'fee', 'code' => 'lab-fee', 'name' => 'Lab Fee', 'account_id' => 0, 'group_id' => $gid], $uid);
$hh = kmaAccHead($pdo, $hid);
ok($hh['code'] === 'LAB-FEE' && $hh['account_id'] > 0, 'head + auto ledger account created');
throws(function () use ($pdo, $uid, $gid) { kmaAccSaveHead($pdo, 0, ['head_kind' => 'fee', 'code' => 'LAB-FEE', 'name' => 'Other', 'account_id' => 0, 'group_id' => $gid], $uid); }, 'duplicate code rejected', 'already exists');
throws(function () use ($pdo, $uid) { kmaAccSaveHead($pdo, 0, ['head_kind' => 'expense', 'code' => 'XX1', 'name' => 'Bad', 'account_id' => acc($pdo, '4001')], $uid); }, 'expense head -> income account rejected', 'expense ledger');
kmaAccDeleteConfig($pdo, 'acc_heads', $hid, $uid);
ok(!kmaAccHead($pdo, $hid), 'unused head deleted');
throws(function () use ($pdo, $uid, $mon) { kmaAccDeleteConfig($pdo, 'acc_heads', $mon, $uid); }, 'used head cannot be deleted', 'referenced');
throws(function () use ($pdo, $uid, $mon) { kmaAccSaveHead($pdo, $mon, ['code' => 'MON-FEE', 'name' => 'Monthly Fee', 'account_id' => acc($pdo, '4005')], $uid); }, 'used head mapping locked', 'locked');
kmaAccSaveHead($pdo, $mon, ['code' => 'MON-FEE', 'name' => 'Monthly Tuition', 'account_id' => 0, 'description' => 'x'], $uid);
ok(kmaAccHead($pdo, $mon)['name'] === 'Monthly Tuition', 'used head can be renamed');
$hl = $pdo->query('SELECT head_name FROM acc_voucher_lines WHERE head_id=' . (int)$mon . ' LIMIT 1')->fetchColumn();
ok($hl === 'Monthly Fee', 'historical line keeps old head name snapshot');
kmaAccSaveHead($pdo, $mon, ['code' => 'MON-FEE', 'name' => 'Monthly Fee', 'account_id' => 0], $uid);
throws(function () use ($pdo, $uid) { kmaAccToggleActive($pdo, 'acc_accounts', acc($pdo, '1001'), $uid); }, 'system account cannot be disabled', 'system');

echo "== inventory\n";
$sup = kmaInvSaveSupplier($pdo, 0, ['name' => 'Test Supplier ' . mt_rand(), 'phone' => '017'], $uid);
$catC = (int)$pdo->query("SELECT id FROM inv_categories WHERE code='STATIONERY'")->fetchColumn();
$catB = (int)$pdo->query("SELECT id FROM inv_categories WHERE code='BOOKS'")->fetchColumn();
$catF = (int)$pdo->query("SELECT id FROM inv_categories WHERE code='FURNITURE'")->fetchColumn();
$sku = 'T' . mt_rand(1000, 9999);
$pen = kmaInvSaveItem($pdo, 0, ['category_id' => $catC, 'sku' => $sku . 'P', 'name' => 'Pen', 'unit' => 'pcs', 'min_stock' => '5'], $uid);
$book = kmaInvSaveItem($pdo, 0, ['category_id' => $catB, 'sku' => $sku . 'B', 'name' => 'Book', 'unit' => 'pcs', 'sale_price' => '120'], $uid);
$desk = kmaInvSaveItem($pdo, 0, ['category_id' => $catF, 'sku' => $sku . 'D', 'name' => 'Desk', 'unit' => 'pcs'], $uid);
throws(function () use ($pdo, $uid, $catC, $sku) { kmaInvSaveItem($pdo, 0, ['category_id' => $catC, 'sku' => $sku . 'p', 'name' => 'Dup', 'unit' => 'pcs'], $uid); }, 'duplicate SKU rejected', 'exists');
$payBal0 = kmaInvSupplierBalance($pdo, $sup);
$pur = kmaInvPurchase($pdo, ['date' => $today, 'supplier_id' => $sup, 'idem' => bin2hex(random_bytes(16)), 'paid' => 10000, 'account_id' => acc($pdo, '1001'),
    'items' => [['item_id' => $pen, 'qty' => 100000, 'unit_cost' => 1000], ['item_id' => $book, 'qty' => 10000, 'unit_cost' => 8000], ['item_id' => $desk, 'qty' => 2000, 'unit_cost' => 500000]]], $uid);
$it = function ($id) use ($pdo) { return $pdo->query('SELECT qty_on_hand q, stock_value v FROM inv_items WHERE id=' . (int)$id)->fetch(); };
ok($it($pen)['q'] === '100.000' && $it($pen)['v'] === '1000.00', 'pen stock 100 @ 10 = 1000');
ok($it($desk)['v'] === '10000.00', 'desk value 10000');
ok(kmaInvSupplierBalance($pdo, $sup) === $payBal0 + 1170000, 'supplier payable after purchase (1,180,000 - 10,000 paid)');
ok(integrity($pdo) === '', 'integrity after purchase: ' . integrity($pdo));
throws(function () use ($pdo, $uid, $pen, $today) { kmaInvIssue($pdo, ['date' => $today, 'head_id' => head($pdo, 'STOCK-USE'), 'items' => [['item_id' => $pen, 'qty' => 100001]]], $uid); }, 'issue > stock rejected', 'insufficient');
throws(function () use ($pdo, $uid, $desk, $today) { kmaInvIssue($pdo, ['date' => $today, 'head_id' => head($pdo, 'STOCK-USE'), 'items' => [['item_id' => $desk, 'qty' => 1000]]], $uid); }, 'fixed asset cannot be issued', 'fixed asset');
$iss = kmaInvIssue($pdo, ['date' => $today, 'head_id' => head($pdo, 'STOCK-USE'), 'items' => [['item_id' => $pen, 'qty' => 30000]]], $uid);
ok($it($pen)['q'] === '70.000' && $it($pen)['v'] === '700.00', 'issue 30 pens at avg cost');
$pur2 = kmaInvPurchase($pdo, ['date' => $today, 'supplier_id' => $sup, 'items' => [['item_id' => $pen, 'qty' => 30000, 'unit_cost' => 2000]]], $uid);
ok($it($pen)['q'] === '100.000' && $it($pen)['v'] === '1300.00', 'weighted average after 2nd purchase (1300/100)');
$iss2 = kmaInvIssue($pdo, ['date' => $today, 'head_id' => head($pdo, 'STOCK-USE'), 'items' => [['item_id' => $pen, 'qty' => 100000]]], $uid);
ok($it($pen)['q'] === '0.000' && $it($pen)['v'] === '0.00', 'issuing all stock leaves zero value (no residue)');
kmaInvReverseDoc($pdo, $iss2['id'], 'undo', $uid);
ok($it($pen)['v'] === '1300.00', 'issue reversal restores stock value');
throws(function () use ($pdo, $uid, $pur) { kmaInvReverseDoc($pdo, $pur['id'], 'x', $uid); }, 'purchase reversal blocked when stock partly consumed', 'adjustment');
ok(integrity($pdo) === '', 'integrity: ' . integrity($pdo));
$sale = kmaInvSale($pdo, ['date' => $today, 'head_id' => head($pdo, 'SALES'), 'account_id' => acc($pdo, '1001'), 'items' => [['item_id' => $book, 'qty' => 3000, 'unit_price' => 12000]]], $uid);
ok($it($book)['q'] === '7.000' && $it($book)['v'] === '560.00', 'book sale reduces stock at cost');
throws(function () use ($pdo, $uid, $pen, $today) { kmaInvSale($pdo, ['date' => $today, 'head_id' => head($pdo, 'SALES'), 'account_id' => acc($pdo, '1001'), 'items' => [['item_id' => $pen, 'qty' => 1000, 'unit_price' => 100]]], $uid); }, 'non-resale item cannot be sold', 'resale');
ok(integrity($pdo) === '', 'integrity after sale: ' . integrity($pdo));
$pitems = $pdo->query('SELECT id FROM inv_document_items WHERE doc_id=' . (int)$pur['id'] . ' ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
throws(function () use ($pdo, $uid, $pur, $today, $pitems) { kmaInvPurchaseReturn($pdo, ['date' => $today, 'purchase_id' => $pur['id'], 'items' => [['purchase_item_id' => $pitems[1], 'qty' => 11000]]], $uid); }, 'return more than bought rejected', 'exceeds');
$ret = kmaInvPurchaseReturn($pdo, ['date' => $today, 'purchase_id' => $pur['id'], 'items' => [['purchase_item_id' => $pitems[1], 'qty' => 2000]]], $uid);
ok($it($book)['q'] === '5.000', 'purchase return reduces stock');
throws(function () use ($pdo, $uid, $pur) { kmaInvReverseDoc($pdo, $pur['id'], 'x', $uid); }, 'purchase with returns cannot be reversed', 'returns');
$adj = kmaInvAdjust($pdo, ['date' => $today, 'reason' => 'count', 'items' => [['item_id' => $book, 'counted' => 4000, 'unit_cost' => 0]]], $uid);
ok($it($book)['q'] === '4.000', 'stock count adjustment (loss)');
throws(function () use ($pdo, $uid, $book, $today) { kmaInvAdjust($pdo, ['date' => $today, 'reason' => 'x', 'items' => [['item_id' => $book, 'counted' => 4000, 'unit_cost' => 0]]], $uid); }, 'no-difference adjustment rejected', 'nothing to adjust');
$sp = kmaInvSupplierPayment($pdo, ['date' => $today, 'supplier_id' => $sup, 'account_id' => acc($pdo, '1001'), 'amount' => 5000, 'direction' => 'pay'], $uid);
throws(function () use ($pdo, $uid, $sup, $today) { kmaInvSupplierPayment($pdo, ['date' => $today, 'supplier_id' => $sup, 'account_id' => acc($pdo, '1001'), 'amount' => 99999999, 'direction' => 'pay'], $uid); }, 'overpay supplier rejected', 'exceeds');
throws(function () use ($pdo, $uid, $catC) { kmaInvSaveCategory($pdo, $catC, ['code' => 'STATIONERY', 'name' => 'Stationery', 'item_type' => 'resale', 'inventory_account_id' => acc($pdo, '1201')], $uid); }, 'category type locked once stock moved', 'locked');
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
