<?php
/**
 * KMA — admin/views/inventory-reports.php  |  PHP 7.2
 * Read-only inventory reports with print + CSV export.
 */
require_once dirname(dirname(__DIR__)) . '/config/db.php';
require_once dirname(dirname(__DIR__)) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/acc_ui.php';

$pdo = accBoot('inventory', 'inventory-reports', 'Inventory Reports');
if (!kmaAccReady($pdo)) { accNotReadyPage(); }

$self = BASE_URL . '/admin/views/inventory-reports.php';
$reports = [
    'stock'          => ['Current Stock', 'বর্তমান স্টক', 'bi-box-seam'],
    'low_stock'      => ['Low Stock', 'কম স্টক', 'bi-exclamation-triangle'],
    'valuation'      => ['Stock Valuation & Ledger Check', 'স্টক মূল্যায়ন ও যাচাই', 'bi-cash-stack'],
    'movements'      => ['Item Movement Ledger', 'আইটেম মুভমেন্ট', 'bi-arrow-left-right'],
    'purchases'      => ['Purchase History', 'ক্রয় ইতিহাস', 'bi-cart'],
    'issues_sales'   => ['Issues & Sales', 'ইস্যু ও বিক্রি', 'bi-box-arrow-right'],
    'adjustments'    => ['Stock Adjustments', 'স্টক সমন্বয়', 'bi-clipboard-check'],
    'supplier'       => ['Supplier Summary', 'সরবরাহকারী সারসংক্ষেপ', 'bi-truck'],
    'fixed_assets'   => ['Fixed Asset Register', 'স্থায়ী সম্পদ তালিকা', 'bi-building'],
];
$r = isset($_GET['r']) && isset($reports[$_GET['r']]) ? $_GET['r'] : 'stock';
$from = accDateParam(isset($_GET['from']) ? $_GET['from'] : '', date('Y-m-01'));
$to   = accDateParam(isset($_GET['to']) ? $_GET['to'] : '', date('Y-m-d'));
if ($from > $to) { $t = $from; $from = $to; $to = $t; }
$itemId = (int)(isset($_GET['item_id']) ? $_GET['item_id'] : 0);
$catId  = (int)(isset($_GET['cat']) ? $_GET['cat'] : 0);

$cols = []; $rows = []; $totals = null; $note = '';
$avg = function ($qm, $vc) { return $qm > 0 ? intdiv(2 * $vc * 1000 + $qm, 2 * $qm) : 0; };

switch ($r) {
    case 'stock': case 'low_stock': case 'fixed_assets':
        $cols = [['sku', 'SKU', 'SKU', 'l', 't'], ['name', 'Item', 'আইটেম', 'l', 't'], ['cat', 'Category', 'ক্যাটাগরি', 'l', 't'], ['qty', 'On hand', 'মজুদ', 'r', 'q'], ['unit', 'Unit', 'ইউনিট', 'l', 't'], ['avg', 'Avg cost', 'গড় ব্যয়', 'r', 'm'], ['val', 'Value', 'মূল্য', 'r', 'm']];
        $w = 'i.is_active=1'; $p = [];
        if ($r === 'low_stock') { $w .= " AND c.item_type<>'fixed_asset' AND i.min_stock>0 AND i.qty_on_hand<=i.min_stock"; $cols[] = ['min', 'Minimum', 'ন্যূনতম', 'r', 'q']; }
        if ($r === 'fixed_assets') { $w .= " AND c.item_type='fixed_asset'"; }
        if ($catId) { $w .= ' AND i.category_id=?'; $p[] = $catId; }
        $st = $pdo->prepare("SELECT i.*, c.name AS cname FROM inv_items i JOIN inv_categories c ON c.id=i.category_id WHERE $w ORDER BY c.name, i.name"); $st->execute($p); $sv = 0;
        foreach ($st->fetchAll() as $x) { $q = kmaAccMilli($x['qty_on_hand']); $v = kmaAccCents($x['stock_value']); $sv += $v;
            $rows[] = ['sku' => $x['sku'], 'name' => $x['name'], 'cat' => $x['cname'], 'qty' => $q, 'unit' => $x['unit'], 'avg' => $avg($q, $v), 'val' => $v, 'min' => kmaAccMilli($x['min_stock'])]; }
        $totals = ['name' => 'Total value', 'val' => $sv];
        break;

    case 'valuation':
        $cols = [['acct', 'Inventory ledger account', 'লেজার অ্যাকাউন্ট', 'l', 't'], ['stock', 'Sum of item values', 'আইটেম মূল্যের যোগফল', 'r', 'm'], ['ledger', 'Ledger balance', 'লেজার ব্যালান্স', 'r', 'm'], ['diff', 'Difference', 'পার্থক্য', 'r', 'm']];
        $ts = 0; $tl = 0;
        foreach ($pdo->query('SELECT a.id, a.name FROM acc_accounts a WHERE a.id IN (SELECT DISTINCT inventory_account_id FROM inv_categories) ORDER BY a.code')->fetchAll() as $a) {
            $s = $pdo->prepare('SELECT COALESCE(SUM(i.stock_value),0) FROM inv_items i JOIN inv_categories c ON c.id=i.category_id WHERE c.inventory_account_id=?'); $s->execute([$a['id']]);
            $sv = kmaAccCents($s->fetchColumn()); $lb = kmaAccAccountBalance($pdo, (int)$a['id']); $ts += $sv; $tl += $lb;
            $rows[] = ['acct' => $a['name'], 'stock' => $sv, 'ledger' => $lb, 'diff' => $sv - $lb];
        }
        $totals = ['acct' => 'Total', 'stock' => $ts, 'ledger' => $tl, 'diff' => $ts - $tl];
        $note = 'Difference must be 0. Valuation method: weighted average cost.';
        break;

    case 'movements':
        $cols = [['date', 'Date', 'তারিখ', 'l', 't'], ['doc', 'Document', 'ডকুমেন্ট', 'l', 't'], ['type', 'Type', 'ধরন', 'l', 't'], ['qty', 'Qty ±', 'পরিমাণ ±', 'r', 'q'], ['val', 'Value ±', 'মূল্য ±', 'r', 'm'], ['qa', 'Qty after', 'পরে মজুদ', 'r', 'q'], ['va', 'Value after', 'পরে মূল্য', 'r', 'm']];
        if ($itemId) {
            $st = $pdo->prepare('SELECT m.*, d.doc_no FROM inv_stock_movements m JOIN inv_documents d ON d.id=m.doc_id WHERE m.item_id=? AND m.movement_date BETWEEN ? AND ? ORDER BY m.id'); $st->execute([$itemId, $from, $to]);
            foreach ($st->fetchAll() as $m) { $rows[] = ['date' => date('d/m/Y', strtotime($m['movement_date'])), 'doc' => $m['doc_no'], 'type' => $m['movement_type'], 'qty' => kmaAccMilli($m['qty_change']), 'val' => kmaAccCents($m['value_change']), 'qa' => kmaAccMilli($m['qty_after']), 'va' => kmaAccCents($m['value_after'])]; }
        } else { $note = 'Select an item.'; }
        break;

    case 'purchases':
        $cols = [['date', 'Date', 'তারিখ', 'l', 't'], ['doc', 'Purchase', 'ক্রয়', 'l', 't'], ['sup', 'Supplier', 'সরবরাহকারী', 'l', 't'], ['ref', 'Supplier ref', 'রেফারেন্স', 'l', 't'], ['total', 'Total', 'মোট', 'r', 'm'], ['paid', 'Paid', 'পরিশোধ', 'r', 'm'], ['st', 'Status', 'অবস্থা', 'l', 't']];
        $st = $pdo->prepare("SELECT d.*, s.name AS sname FROM inv_documents d JOIN inv_suppliers s ON s.id=d.supplier_id WHERE d.doc_type='purchase' AND d.doc_date BETWEEN ? AND ? ORDER BY d.doc_date, d.id"); $st->execute([$from, $to]); $t = 0; $pd = 0;
        foreach ($st->fetchAll() as $x) { $tt = kmaAccCents($x['total_amount']); $pp = kmaAccCents($x['paid_amount']); if ($x['status'] === 'posted') { $t += $tt; $pd += $pp; }
            $rows[] = ['date' => date('d/m/Y', strtotime($x['doc_date'])), 'doc' => $x['doc_no'], 'sup' => $x['sname'], 'ref' => $x['reference_no'], 'total' => $tt, 'paid' => $pp, 'st' => $x['status']]; }
        $totals = ['sup' => 'Total (posted)', 'total' => $t, 'paid' => $pd];
        break;

    case 'issues_sales':
        $cols = [['date', 'Date', 'তারিখ', 'l', 't'], ['doc', 'Document', 'ডকুমেন্ট', 'l', 't'], ['type', 'Type', 'ধরন', 'l', 't'], ['to', 'To', 'কাকে', 'l', 't'], ['head', 'Category', 'ক্যাটাগরি', 'l', 't'], ['cost', 'Cost', 'খরচ', 'r', 'm'], ['sale', 'Sale amount', 'বিক্রয়', 'r', 'm'], ['st', 'Status', 'অবস্থা', 'l', 't']];
        $st = $pdo->prepare("SELECT d.*, h.name AS hname, COALESCE(NULLIF(s.student_name_en,''), s.student_name_bn) AS stn FROM inv_documents d LEFT JOIN acc_heads h ON h.id=d.head_id LEFT JOIN admissions s ON s.id=d.student_id
                             WHERE d.doc_type IN ('issue','sale') AND d.doc_date BETWEEN ? AND ? ORDER BY d.doc_date, d.id"); $st->execute([$from, $to]); $tc = 0; $ts = 0;
        foreach ($st->fetchAll() as $x) { $c = kmaAccCents($x['total_amount']); $sa = $x['doc_type'] === 'sale' ? kmaAccCents($x['paid_amount']) : 0; if ($x['status'] === 'posted') { $tc += $c; $ts += $sa; }
            $rows[] = ['date' => date('d/m/Y', strtotime($x['doc_date'])), 'doc' => $x['doc_no'], 'type' => $x['doc_type'], 'to' => $x['stn'] ?: $x['party_name'], 'head' => $x['hname'], 'cost' => $c, 'sale' => $sa ?: '', 'st' => $x['status']]; }
        $totals = ['to' => 'Total (posted)', 'cost' => $tc, 'sale' => $ts];
        break;

    case 'adjustments':
        $cols = [['date', 'Date', 'তারিখ', 'l', 't'], ['doc', 'Document', 'ডকুমেন্ট', 'l', 't'], ['item', 'Item', 'আইটেম', 'l', 't'], ['sys', 'System qty', 'সিস্টেম', 'r', 'q'], ['cnt', 'Counted', 'গণনা', 'r', 'q'], ['diff', 'Difference', 'পার্থক্য', 'r', 'q'], ['val', 'Value', 'মূল্য', 'r', 'm'], ['reason', 'Reason', 'কারণ', 'l', 't']];
        $st = $pdo->prepare("SELECT d.doc_no, d.doc_date, d.reason, d.status, x.system_qty, x.counted_qty, x.qty, x.line_total, i.name FROM inv_documents d JOIN inv_document_items x ON x.doc_id=d.id JOIN inv_items i ON i.id=x.item_id
                             WHERE d.doc_type='adjustment' AND d.doc_date BETWEEN ? AND ? ORDER BY d.doc_date, d.id, x.id"); $st->execute([$from, $to]);
        foreach ($st->fetchAll() as $x) { $q = kmaAccMilli($x['qty']); $v = kmaAccCents($x['line_total']);
            $rows[] = ['date' => date('d/m/Y', strtotime($x['doc_date'])), 'doc' => $x['doc_no'], 'item' => $x['name'], 'sys' => kmaAccMilli($x['system_qty']), 'cnt' => kmaAccMilli($x['counted_qty']), 'diff' => $q, 'val' => $q < 0 ? -$v : $v, 'reason' => $x['reason'] . ($x['status'] === 'reversed' ? ' [reversed]' : '')]; }
        break;

    case 'supplier':
        $cols = [['name', 'Supplier', 'সরবরাহকারী', 'l', 't'], ['purch', 'Purchased', 'ক্রয়', 'r', 'm'], ['ret', 'Returned', 'ফেরত', 'r', 'm'], ['paid', 'Paid (incl. at purchase)', 'পরিশোধ', 'r', 'm'], ['bal', 'Balance (we owe)', 'বকেয়া', 'r', 'm']];
        $tp = 0; $tr = 0; $tpd = 0; $tb = 0;
        foreach ($pdo->query('SELECT id, name FROM inv_suppliers ORDER BY name')->fetchAll() as $s) {
            $q = function ($type, $col) use ($pdo, $s) { $st = $pdo->prepare("SELECT COALESCE(SUM($col),0) FROM inv_documents WHERE supplier_id=? AND doc_type=? AND status='posted'"); $st->execute([$s['id'], $type]); return kmaAccCents($st->fetchColumn()); };
            $pu = $q('purchase', 'total_amount'); $re = $q('purchase_return', 'total_amount'); $pa = $q('purchase', 'paid_amount');
            $st = $pdo->prepare("SELECT COALESCE(SUM(l.debit),0) - COALESCE(SUM(l.credit),0) FROM acc_voucher_lines l JOIN acc_vouchers v ON v.id=l.voucher_id WHERE v.supplier_id=? AND v.voucher_type='purchase_payment' AND v.status='posted' AND l.account_id=?");
            $st->execute([$s['id'], kmaAccSystemAccountId($pdo, 'supplier_payable')]); $later = kmaAccCents($st->fetchColumn());
            $b = kmaInvSupplierBalance($pdo, (int)$s['id']); $tp += $pu; $tr += $re; $tpd += $pa + $later; $tb += $b;
            $rows[] = ['name' => $s['name'], 'purch' => $pu, 'ret' => $re, 'paid' => $pa + $later, 'bal' => $b];
        }
        $totals = ['name' => 'Total', 'purch' => $tp, 'ret' => $tr, 'paid' => $tpd, 'bal' => $tb];
        break;
}

$title = $reports[$r];
if (isset($_GET['export']) && $_GET['export'] === 'csv' && $rows) { accReportCsv('kma_inv_' . $r . '_' . date('Ymd') . '.csv', $cols, $rows, $totals); }

require_once dirname(__DIR__) . '/includes/admin_header.php';
$needsRange = in_array($r, ['movements', 'purchases', 'issues_sales', 'adjustments'], true);
$catRows = []; foreach ($pdo->query('SELECT id, name FROM inv_categories ORDER BY name')->fetchAll() as $c) { $catRows[] = [$c['id'], $c['name']]; }
?>
<div class="mb-5"><h1 class="text-lg font-bold text-kma-dark dark:text-white"><?php echo accTb('Inventory Reports', 'ইনভেন্টরি রিপোর্ট'); ?></h1></div>
<?php echo accInventoryTabs('reports'); ?>
<div class="grid lg:grid-cols-4 gap-5">
  <div class="admin-card p-3 lg:col-span-1 h-fit acc-noprint">
    <?php foreach ($reports as $k => $rp): ?><a href="<?php echo $self; ?>?r=<?php echo h($k); ?>" class="flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-semibold mb-0.5 <?php echo $k === $r ? 'bg-accent text-white' : 'text-kma-muted hover:bg-kma-bg dark:hover:bg-gray-700 hover:text-accent'; ?>"><i class="bi <?php echo h($rp[2]); ?>"></i> <?php echo accTb($rp[0], $rp[1]); ?></a><?php endforeach; ?>
  </div>
  <div class="lg:col-span-3 space-y-4">
    <form method="GET" class="admin-card p-4 flex flex-wrap items-end gap-3 acc-noprint"><input type="hidden" name="r" value="<?php echo h($r); ?>"/>
      <?php if ($needsRange): ?><div><label class="form-label"><?php echo accTb('From', 'থেকে'); ?></label><input type="date" name="from" class="form-input" value="<?php echo h($from); ?>"/></div><div><label class="form-label"><?php echo accTb('To', 'পর্যন্ত'); ?></label><input type="date" name="to" class="form-input" value="<?php echo h($to); ?>"/></div><?php endif; ?>
      <?php if ($r === 'movements'): ?><div class="min-w-[220px]"><label class="form-label"><?php echo accTb('Item', 'আইটেম'); ?></label><select name="item_id" class="form-input"><?php $all = []; foreach ($pdo->query('SELECT id, sku, name FROM inv_items ORDER BY name')->fetchAll() as $i) { $all[] = [$i['id'], $i['sku'] . ' — ' . $i['name']]; } echo accOptions($all, $itemId ?: null, '— select —'); ?></select></div><?php endif; ?>
      <?php if (in_array($r, ['stock', 'low_stock', 'fixed_assets'], true)): ?><div><label class="form-label"><?php echo accTb('Category', 'ক্যাটাগরি'); ?></label><select name="cat" class="form-input"><?php echo accOptions($catRows, $catId ?: null, 'All'); ?></select></div><?php endif; ?>
      <button type="submit" class="btn-primary"><i class="bi bi-funnel-fill"></i> <?php echo accTb('Run', 'দেখুন'); ?></button>
      <?php if ($rows): ?><button type="button" class="btn-outline" data-print><i class="bi bi-printer"></i> <?php echo accTb('Print', 'প্রিন্ট'); ?></button>
      <a class="btn-outline" href="<?php echo h($self . '?' . http_build_query(array_merge($_GET, ['r' => $r, 'export' => 'csv']))); ?>"><i class="bi bi-filetype-csv"></i> CSV</a><?php endif; ?></form>
    <div class="admin-card overflow-hidden"><div class="px-5 py-3 border-b border-kma-border dark:border-gray-700 flex items-center justify-between flex-wrap gap-2"><h2 class="text-sm font-bold text-kma-dark dark:text-white"><?php echo accTb($title[0], $title[1]); ?></h2><?php if ($note): ?><span class="text-xs text-kma-muted"><?php echo h($note); ?></span><?php endif; ?></div>
      <?php echo accReportTable($cols, $rows, $totals); ?></div>
  </div>
</div>
<script src="<?php echo BASE_URL; ?>/assets/js/accounting.js"></script>
<?php require_once dirname(__DIR__) . '/includes/admin_footer.php'; ?>
