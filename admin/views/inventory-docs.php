<?php
/**
 * KMA — admin/views/inventory-docs.php  |  PHP 7.2
 * Stock documents: purchase, purchase return, issue (consumption), sale, stock count/adjustment,
 * opening stock, supplier payment. Each posts a balanced voucher via the engine.
 */
require_once dirname(dirname(__DIR__)) . '/config/db.php';
require_once dirname(dirname(__DIR__)) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/acc_ui.php';

$pdo = accBoot('inventory', 'inventory-docs', 'Purchases & Stock Moves');
if (!kmaAccReady($pdo)) { accNotReadyPage(); }

$uid    = (int)$_SESSION['admin_id'];
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id     = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$self   = BASE_URL . '/admin/views/inventory-docs.php';
$docLb  = [
    'purchase' => ['Purchase', 'ক্রয়'], 'purchase_return' => ['Purchase Return', 'ক্রয় ফেরত'], 'issue' => ['Issue', 'ইস্যু'],
    'sale' => ['Sale', 'বিক্রি'], 'adjustment' => ['Adjustment', 'সমন্বয়'], 'opening_stock' => ['Opening Stock', 'প্রারম্ভিক স্টক'],
];

/* ═══════════ POST ═══════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pa = isset($_POST['post_action']) ? $_POST['post_action'] : '';
    $need = $pa === 'reverse_doc' ? 'edit' : 'insert';
    if (accPostGuard('inventory', $need) !== true) { accRedirect($self); }
    $tok = isset($_POST['idem']) ? $_POST['idem'] : '';
    $date = isset($_POST['date']) ? $_POST['date'] : '';
    $mapAct = ['save_purchase' => 'new_purchase', 'save_return' => 'new_return', 'save_issue' => 'new_issue', 'save_sale' => 'new_sale', 'save_adjust' => 'new_adjust', 'save_opening' => 'new_opening', 'save_supplier_pay' => 'supplier_payment'];

    if ($pa === 'reverse_doc') {
        $did = (int)(isset($_POST['doc_id']) ? $_POST['doc_id'] : 0);
        $ok = accRun(function () use ($pdo, $did, $uid) { return kmaInvReverseDoc($pdo, $did, isset($_POST['reason']) ? $_POST['reason'] : '', $uid); });
        accRedirect($self . '?action=view&id=' . $did, $ok ? 'Document reversed; stock and ledger restored.' : null);
    }
    if (!isset($mapAct[$pa])) { accRedirect($self); }
    $back = $self . '?action=' . $mapAct[$pa] . (isset($_POST['purchase_id']) ? '&purchase=' . (int)$_POST['purchase_id'] : '');
    if (!accIdemValid($tok)) { accRedirect($self, 'This form was already submitted or has expired.', 'error'); }

    $res = false;
    if ($pa === 'save_purchase') {
        list($items, $err) = accParseItemRows(isset($_POST['it']) ? $_POST['it'] : [], true);
        if ($err) { accRedirect($back, $err, 'error'); }
        $paid = trim(isset($_POST['paid']) ? $_POST['paid'] : ''); $paidC = $paid === '' ? 0 : kmaAccParseMoney($paid, true);
        if ($paidC === null) { accRedirect($back, 'Paid amount is invalid.', 'error'); }
        $lines = []; foreach ($items as $x) { $lines[] = ['item_id' => $x['item_id'], 'qty' => $x['qty'], 'unit_cost' => $x['price']]; }
        $res = accRun(function () use ($pdo, $lines, $paidC, $tok, $uid, $date) {
            return kmaInvPurchase($pdo, ['date' => $date, 'supplier_id' => (int)$_POST['supplier_id'], 'reference_no' => isset($_POST['reference_no']) ? $_POST['reference_no'] : '',
                'items' => $lines, 'paid' => $paidC, 'account_id' => (int)(isset($_POST['account_id']) ? $_POST['account_id'] : 0), 'reason' => isset($_POST['remark']) ? $_POST['remark'] : '', 'idem' => $tok], $uid);
        });
    } elseif ($pa === 'save_opening') {
        list($items, $err) = accParseItemRows(isset($_POST['it']) ? $_POST['it'] : [], true);
        if ($err) { accRedirect($back, $err, 'error'); }
        $lines = []; foreach ($items as $x) { $lines[] = ['item_id' => $x['item_id'], 'qty' => $x['qty'], 'unit_cost' => $x['price']]; }
        $res = accRun(function () use ($pdo, $lines, $tok, $uid, $date) { return kmaInvOpeningStock($pdo, ['date' => $date, 'items' => $lines, 'reason' => isset($_POST['remark']) ? $_POST['remark'] : '', 'idem' => $tok], $uid); });
    } elseif ($pa === 'save_issue') {
        list($items, $err) = accParseItemRows(isset($_POST['it']) ? $_POST['it'] : [], false);
        if ($err) { accRedirect($back, $err, 'error'); }
        $res = accRun(function () use ($pdo, $items, $tok, $uid, $date) {
            return kmaInvIssue($pdo, ['date' => $date, 'head_id' => (int)$_POST['head_id'], 'items' => $items, 'party_name' => isset($_POST['party_name']) ? $_POST['party_name'] : '', 'reason' => isset($_POST['remark']) ? $_POST['remark'] : '', 'idem' => $tok], $uid);
        });
    } elseif ($pa === 'save_sale') {
        list($items, $err) = accParseItemRows(isset($_POST['it']) ? $_POST['it'] : [], true);
        if ($err) { accRedirect($back, $err, 'error'); }
        $lines = []; foreach ($items as $x) { $lines[] = ['item_id' => $x['item_id'], 'qty' => $x['qty'], 'unit_price' => $x['price']]; }
        $res = accRun(function () use ($pdo, $lines, $tok, $uid, $date) {
            return kmaInvSale($pdo, ['date' => $date, 'head_id' => (int)$_POST['head_id'], 'account_id' => (int)$_POST['account_id'], 'items' => $lines, 'student_id' => (int)(isset($_POST['student_id']) ? $_POST['student_id'] : 0),
                'party_name' => isset($_POST['party_name']) ? $_POST['party_name'] : '', 'reason' => isset($_POST['remark']) ? $_POST['remark'] : '', 'idem' => $tok], $uid);
        });
    } elseif ($pa === 'save_return') {
        $lines = [];
        $ar = isset($_POST['ret']) && is_array($_POST['ret']) ? $_POST['ret'] : [];
        foreach ($ar as $piid => $q) {
            $q = trim((string)$q); if ($q === '') { continue; }
            $qm = kmaAccParseQty($q); if ($qm === null) { accRedirect($back, 'A return quantity is invalid.', 'error'); }
            $lines[] = ['purchase_item_id' => (int)$piid, 'qty' => $qm];
        }
        if (!$lines) { accRedirect($back, 'Enter a return quantity for at least one line.', 'error'); }
        $res = accRun(function () use ($pdo, $lines, $tok, $uid, $date) {
            return kmaInvPurchaseReturn($pdo, ['date' => $date, 'purchase_id' => (int)$_POST['purchase_id'], 'items' => $lines, 'reason' => isset($_POST['remark']) ? $_POST['remark'] : '', 'idem' => $tok], $uid);
        });
    } elseif ($pa === 'save_adjust') {
        $lines = [];
        $ar = isset($_POST['ac']) && is_array($_POST['ac']) ? $_POST['ac'] : [];
        foreach ($ar as $iid => $r) {
            if (!is_array($r) || trim(isset($r['counted']) ? $r['counted'] : '') === '') { continue; }
            $cm = kmaAccParseQty($r['counted'], true); if ($cm === null) { accRedirect($back, 'A counted quantity is invalid.', 'error'); }
            $uc = trim(isset($r['unit_cost']) ? $r['unit_cost'] : ''); $ucc = $uc === '' ? 0 : kmaAccParseMoney($uc, true);
            if ($ucc === null) { accRedirect($back, 'A unit cost is invalid.', 'error'); }
            $lines[] = ['item_id' => (int)$iid, 'counted' => $cm, 'unit_cost' => $ucc];
        }
        if (!$lines) { accRedirect($back, 'Enter at least one counted quantity.', 'error'); }
        $res = accRun(function () use ($pdo, $lines, $tok, $uid, $date) { return kmaInvAdjust($pdo, ['date' => $date, 'items' => $lines, 'reason' => isset($_POST['reason']) ? $_POST['reason'] : '', 'idem' => $tok], $uid); });
    } elseif ($pa === 'save_supplier_pay') {
        $amt = kmaAccParseMoney(isset($_POST['amount']) ? $_POST['amount'] : ''); if ($amt === null) { accRedirect($back, 'Enter a valid amount.', 'error'); }
        $vid = accRun(function () use ($pdo, $amt, $uid, $date) {
            return kmaInvSupplierPayment($pdo, ['date' => $date, 'supplier_id' => (int)$_POST['supplier_id'], 'account_id' => (int)$_POST['account_id'], 'amount' => $amt,
                'direction' => (isset($_POST['direction']) && $_POST['direction'] === 'refund') ? 'refund' : 'pay', 'reference_no' => isset($_POST['reference_no']) ? $_POST['reference_no'] : '', 'narration' => isset($_POST['remark']) ? $_POST['remark'] : ''], $uid);
        });
        if ($vid) { accIdemBurn($tok); accRedirect(BASE_URL . '/admin/views/accounts.php?action=view&id=' . $vid, 'Supplier transaction posted.'); }
        accRedirect($back);
    }
    if ($res) { accIdemBurn($tok); accRedirect($self . '?action=view&id=' . $res['id'], $res['duplicate'] ? 'Already saved.' : 'Document posted.'); }
    accRedirect($back);
}

require_once dirname(__DIR__) . '/includes/admin_header.php';

/** qty / price repeater (purchase, opening, sale) or qty-only (issue) */
function docRepeater(array $itemRows, $withPrice, $priceLabelEn, $priceLabelBn, $extraTotals)
{
    ob_start(); ?>
  <div class="acc-repeater" data-repeater="<?php echo $withPrice ? 'qtyprice' : 'plain'; ?>" data-initial="1" data-old="<?php echo accOldRowsAttr('it'); ?>">
    <div class="form-label mb-2"><?php echo accTb('Items', 'আইটেম'); ?> *</div>
    <div data-rows></div>
    <template>
      <div class="acc-row <?php echo $withPrice ? 'acc-grid-5' : 'acc-grid-3'; ?>">
        <div><label class="form-label"><?php echo accTb('Item', 'আইটেম'); ?></label><select name="it[__i__][item_id]" class="form-input"><?php echo accOptions($itemRows, null, '— select —'); ?></select></div>
        <div><label class="form-label"><?php echo accTb('Quantity', 'পরিমাণ'); ?></label><input type="text" inputmode="decimal" name="it[__i__][qty]" class="form-input js-qty" placeholder="0"/></div>
        <?php if ($withPrice): ?>
        <div><label class="form-label"><?php echo accTb($priceLabelEn, $priceLabelBn); ?></label><input type="text" inputmode="decimal" name="it[__i__][price]" class="form-input js-price" placeholder="0.00"/></div>
        <div><label class="form-label"><?php echo accTb('Line total', 'লাইন মোট'); ?></label><div class="acc-line-total pt-2">0.00</div></div>
        <?php endif; ?>
        <button type="button" class="btn-outline acc-del justify-center" data-del-row aria-label="Remove"><i class="bi bi-x-lg"></i></button>
      </div>
    </template>
    <button type="button" class="btn-outline mb-3" data-add-row><i class="bi bi-plus-lg"></i> <?php echo accTb('Add item', 'আইটেম যোগ'); ?></button>
    <?php if ($withPrice): ?><div class="acc-balance-box"><span><?php echo accTb('Total', 'মোট'); ?>: ৳ <span data-grand-total>0.00</span></span><?php echo $extraTotals; ?></div><?php endif; ?>
  </div>
<?php return ob_get_clean(); }

$dateRow = '<div><label class="form-label">' . accTb('Date', 'তারিখ') . ' *</label><input type="date" name="date" class="form-input" required value="' . h(accOld('date', date('Y-m-d'))) . '"/></div>';
$remarkRow = '<div class="sm:col-span-2"><label class="form-label">' . accTb('Remark', 'মন্তব্য') . '</label><input type="text" name="remark" class="form-input" maxlength="255" value="' . h(accOld('remark')) . '"/></div>';
$btns = '<div class="flex gap-3 mt-5 pt-4 border-t border-kma-border dark:border-gray-700"><button type="submit" class="btn-primary"><i class="bi bi-check-lg"></i> ' . accTb('Save', 'সংরক্ষণ করুন') . '</button><a href="' . h($self) . '" class="btn-outline">' . accTb('Cancel', 'বাতিল') . '</a></div>';
$supRows = []; foreach ($pdo->query('SELECT id, name FROM inv_suppliers WHERE is_active=1 ORDER BY name')->fetchAll() as $s) { $supRows[] = [$s['id'], $s['name']]; }
?>
<div class="flex items-center justify-between mb-5 flex-wrap gap-3">
  <div><h1 class="text-lg font-bold text-kma-dark dark:text-white"><?php echo accTb('Purchases & Stock Moves', 'ক্রয় ও স্টক মুভমেন্ট'); ?></h1>
    <p class="text-kma-muted text-xs mt-0.5"><?php echo accTb('Weighted-average cost · every document posts a balanced voucher', 'ওয়েটেড-অ্যাভারেজ খরচ · প্রতিটি ডকুমেন্ট একটি সুষম ভাউচার তৈরি করে'); ?></p></div>
  <?php if (hasPermission('inventory', 'insert')): ?>
  <div class="flex gap-2 flex-wrap acc-noprint">
    <a href="<?php echo $self; ?>?action=new_purchase" class="btn-primary"><i class="bi bi-cart-plus"></i> <?php echo accTb('Stock In (Purchase)', 'স্টক ইন (ক্রয়)'); ?></a>
    <a href="<?php echo $self; ?>?action=new_issue" class="btn-outline"><i class="bi bi-box-arrow-right"></i> <?php echo accTb('Stock Out (Use)', 'স্টক আউট (ব্যবহার)'); ?></a>
    <a href="<?php echo $self; ?>?action=new_sale" class="btn-outline"><i class="bi bi-bag-check"></i> <?php echo accTb('Sell Item', 'আইটেম বিক্রি'); ?></a>
    <a href="<?php echo $self; ?>?action=new_adjust" class="btn-outline"><i class="bi bi-clipboard-check"></i> <?php echo accTb('Stock Check (Count)', 'স্টক গণনা মেলানো'); ?></a>
    <a href="<?php echo $self; ?>?action=supplier_payment" class="btn-outline"><i class="bi bi-cash-coin"></i> <?php echo accTb('Pay Supplier', 'সরবরাহকারীকে পেমেন্ট'); ?></a>
    <a href="<?php echo $self; ?>?action=new_opening" class="btn-outline"><i class="bi bi-flag"></i> <?php echo accTb('Opening stock', 'প্রারম্ভিক স্টক'); ?></a>
  </div><?php endif; ?>
</div>
<?php echo accFlashHtml(); echo accInventoryTabs('docs');

$canIns = hasPermission('inventory', 'insert');
/* ═══════════════ NEW PURCHASE ═══════════════ */
if ($action === 'new_purchase' && $canIns): ?>
<form method="POST" action="<?php echo $self; ?>" class="admin-card p-6 max-w-4xl" data-once><?php echo accCsrf() . accIdemField(); ?><input type="hidden" name="post_action" value="save_purchase"/>
  <h2 class="text-sm font-bold mb-4 text-kma-dark dark:text-white"><?php echo accTb('New Purchase', 'নতুন ক্রয়'); ?></h2>
  <div class="grid sm:grid-cols-2 gap-4 mb-4"><?php echo $dateRow; ?>
    <div><label class="form-label"><?php echo accTb('Supplier', 'সরবরাহকারী'); ?> *</label><select name="supplier_id" class="form-input" required><?php echo accOptions($supRows, accOld('supplier_id'), '— select —'); ?></select></div>
    <div><label class="form-label"><?php echo accTb('Supplier invoice / challan no', 'সরবরাহকারীর চালান নং'); ?></label><input type="text" name="reference_no" class="form-input" maxlength="60" value="<?php echo h(accOld('reference_no')); ?>"/></div>
    <?php echo $remarkRow; ?></div>
  <?php echo docRepeater(accItemRows($pdo, [], false), true, 'Unit cost (৳)', 'একক মূল্য (৳)', '<span>' . accTb('Due to supplier', 'সরবরাহকারীর পাওনা') . ': ৳ <span data-due-total>0.00</span></span>'); ?>
  <div class="grid sm:grid-cols-2 gap-4 mt-4"><div><label class="form-label"><?php echo accTb('Paid now (৳)', 'এখন পরিশোধ (৳)'); ?></label><input type="text" inputmode="decimal" name="paid" class="form-input" placeholder="0.00" data-paid value="<?php echo h(accOld('paid')); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Paid from', 'যে অ্যাকাউন্ট থেকে'); ?></label><select name="account_id" class="form-input"><?php echo accCashOptions($pdo, accOld('account_id')); ?></select></div></div>
  <?php echo $btns; ?></form>

<?php elseif ($action === 'new_opening' && $canIns): ?>
<form method="POST" action="<?php echo $self; ?>" class="admin-card p-6 max-w-4xl" data-once><?php echo accCsrf() . accIdemField(); ?><input type="hidden" name="post_action" value="save_opening"/>
  <h2 class="text-sm font-bold mb-1 text-kma-dark dark:text-white"><?php echo accTb('Opening Stock', 'প্রারম্ভিক স্টক'); ?></h2>
  <p class="acc-help mb-4"><?php echo accTb('For stock / assets you already own when starting the system. Posts Dr Inventory / Cr Opening Balance Equity.', 'সিস্টেম শুরুর সময় আগে থেকে থাকা স্টক/সম্পদের জন্য।'); ?></p>
  <div class="grid sm:grid-cols-2 gap-4 mb-4"><?php echo $dateRow . $remarkRow; ?></div>
  <?php echo docRepeater(accItemRows($pdo, [], false), true, 'Unit cost (৳)', 'একক মূল্য (৳)', ''); echo $btns; ?></form>

<?php /* ═══════════════ ISSUE ═══════════════ */
elseif ($action === 'new_issue' && $canIns):
    $heads = []; foreach (kmaAccActiveHeads($pdo, ['expense']) as $hd) { $heads[] = [$hd['id'], $hd['name'] . ' (' . $hd['code'] . ')']; } ?>
<form method="POST" action="<?php echo $self; ?>" class="admin-card p-6 max-w-4xl" data-once><?php echo accCsrf() . accIdemField(); ?><input type="hidden" name="post_action" value="save_issue"/>
  <h2 class="text-sm font-bold mb-1 text-kma-dark dark:text-white"><?php echo accTb('Issue Stock for Use', 'ব্যবহারের জন্য স্টক ইস্যু'); ?></h2>
  <p class="acc-help mb-4"><?php echo accTb('Cost is taken at the current weighted-average cost and charged to the expense head you select. Fixed assets cannot be issued.', 'বর্তমান গড় খরচে মূল্য ধরা হয় ও নির্বাচিত ব্যয় হেডে খরচ হয়। স্থায়ী সম্পদ ইস্যু করা যায় না।'); ?></p>
  <div class="grid sm:grid-cols-2 gap-4 mb-4"><?php echo $dateRow; ?>
    <div><label class="form-label"><?php echo accTb('Expense category', 'ব্যয়ের ক্যাটাগরি'); ?> *</label><select name="head_id" class="form-input" required><?php echo accOptions($heads, accOld('head_id'), '— select —'); ?></select></div>
    <div><label class="form-label"><?php echo accTb('Issued to / purpose', 'কাকে / কেন'); ?></label><input type="text" name="party_name" class="form-input" maxlength="150" value="<?php echo h(accOld('party_name')); ?>"/></div><?php echo $remarkRow; ?></div>
  <?php echo docRepeater(accItemRows($pdo, ['consumable', 'resale']), false, '', '', ''); echo $btns; ?></form>

<?php /* ═══════════════ SALE ═══════════════ */
elseif ($action === 'new_sale' && $canIns):
    $heads = []; foreach (kmaAccActiveHeads($pdo, ['income', 'fee']) as $hd) { $heads[] = [$hd['id'], $hd['name'] . ' (' . $hd['code'] . ')']; } ?>
<form method="POST" action="<?php echo $self; ?>" class="admin-card p-6 max-w-4xl" data-once><?php echo accCsrf() . accIdemField(); ?><input type="hidden" name="post_action" value="save_sale"/>
  <h2 class="text-sm font-bold mb-1 text-kma-dark dark:text-white"><?php echo accTb('Sell Resale Items (cash / bank)', 'পুনঃবিক্রয় আইটেম বিক্রি (নগদ/ব্যাংক)'); ?></h2>
  <p class="acc-help mb-4"><?php echo accTb('Posts the sale income and the cost of goods sold. Payment is received immediately.', 'বিক্রয় আয় ও বিক্রীত পণ্যের খরচ পোস্ট হয়। টাকা সাথে সাথে গ্রহণ করা হয়।'); ?></p>
  <div class="grid sm:grid-cols-2 gap-4 mb-4"><?php echo $dateRow; ?>
    <div><label class="form-label"><?php echo accTb('Income category', 'আয়ের ক্যাটাগরি'); ?> *</label><select name="head_id" class="form-input" required><?php echo accOptions($heads, accOld('head_id'), '— select —'); ?></select></div>
    <div><label class="form-label"><?php echo accTb('Received into', 'যে অ্যাকাউন্টে জমা'); ?> *</label><select name="account_id" class="form-input" required><?php echo accCashOptions($pdo, accOld('account_id')); ?></select></div>
    <div><label class="form-label"><?php echo accTb('Student (optional)', 'শিক্ষার্থী (ঐচ্ছিক)'); ?></label><select name="student_id" class="form-input"><?php echo accOptions(accStudentRows($pdo), accOld('student_id'), '— none —'); ?></select></div>
    <div><label class="form-label"><?php echo accTb('Buyer name (if not a student)', 'ক্রেতার নাম'); ?></label><input type="text" name="party_name" class="form-input" maxlength="150" value="<?php echo h(accOld('party_name')); ?>"/></div><?php echo $remarkRow; ?></div>
  <?php echo docRepeater(accItemRows($pdo, ['resale']), true, 'Sale price (৳)', 'বিক্রয়মূল্য (৳)', ''); echo $btns; ?></form>

<?php /* ═══════════════ PURCHASE RETURN ═══════════════ */
elseif ($action === 'new_return' && $canIns):
    $pid = (int)(isset($_GET['purchase']) ? $_GET['purchase'] : 0);
    $pur = null; if ($pid) { $st = $pdo->prepare("SELECT d.*, s.name AS sname FROM inv_documents d JOIN inv_suppliers s ON s.id=d.supplier_id WHERE d.id=? AND d.doc_type='purchase' AND d.status='posted'"); $st->execute([$pid]); $pur = $st->fetch(); }
    if (!$pur): $plist = []; foreach ($pdo->query("SELECT d.id, d.doc_no, d.doc_date, s.name FROM inv_documents d JOIN inv_suppliers s ON s.id=d.supplier_id WHERE d.doc_type='purchase' AND d.status='posted' ORDER BY d.id DESC LIMIT 100")->fetchAll() as $x) { $plist[] = [$x['id'], $x['doc_no'] . ' — ' . $x['name'] . ' (' . date('d/m/Y', strtotime($x['doc_date'])) . ')']; } ?>
<form method="GET" action="<?php echo $self; ?>" class="admin-card p-5 max-w-xl flex items-end gap-3"><input type="hidden" name="action" value="new_return"/>
  <div class="flex-1"><label class="form-label"><?php echo accTb('Purchase to return against', 'যে ক্রয় থেকে ফেরত'); ?></label><select name="purchase" class="form-input" required><?php echo accOptions($plist, null, '— select —'); ?></select></div>
  <button type="submit" class="btn-primary"><?php echo accTb('Load', 'লোড'); ?></button></form>
<?php else: $lines = kmaInvPurchaseReturnable($pdo, $pid); ?>
<form method="POST" action="<?php echo $self; ?>" class="admin-card p-6 max-w-4xl" data-once><?php echo accCsrf() . accIdemField(); ?><input type="hidden" name="post_action" value="save_return"/><input type="hidden" name="purchase_id" value="<?php echo (int)$pid; ?>"/>
  <h2 class="text-sm font-bold mb-1 text-kma-dark dark:text-white"><?php echo accTb('Purchase Return', 'ক্রয় ফেরত'); ?> — <?php echo h($pur['doc_no']); ?> · <?php echo h($pur['sname']); ?></h2>
  <p class="acc-help mb-4"><?php echo accTb('Goods go back to the supplier at the original purchase cost; the supplier payable is reduced.', 'আসল ক্রয়মূল্যে পণ্য ফেরত যাবে; সরবরাহকারীর পাওনা কমবে।'); ?></p>
  <div class="grid sm:grid-cols-2 gap-4 mb-4"><?php echo $dateRow . $remarkRow; ?></div>
  <table class="acc-report mb-2"><thead><tr><th><?php echo accTb('Item', 'আইটেম'); ?></th><th class="text-right"><?php echo accTb('Bought', 'ক্রয়'); ?></th><th class="text-right"><?php echo accTb('Returned', 'ফেরত'); ?></th><th class="text-right"><?php echo accTb('Unit cost', 'একক মূল্য'); ?></th><th><?php echo accTb('Return qty', 'ফেরত পরিমাণ'); ?></th></tr></thead><tbody>
  <?php foreach ($lines as $l): $left = kmaAccMilli($l['qty']) - kmaAccMilli($l['ret_qty']); ?><tr><td class="text-xs"><?php echo h($l['sku'] . ' — ' . $l['name']); ?></td><td class="text-right font-mono"><?php echo kmaAccFmtQty($l['qty']); ?></td><td class="text-right font-mono"><?php echo kmaAccFmtQty($l['ret_qty']); ?></td><td class="text-right font-mono"><?php echo kmaAccFmtDb($l['unit_cost']); ?></td>
    <td><?php if ($left > 0): ?><input type="text" inputmode="decimal" name="ret[<?php echo (int)$l['id']; ?>]" class="form-input" placeholder="max <?php echo h(kmaAccFmtQty($left, true)); ?>"/><?php else: ?><span class="text-xs text-kma-muted">—</span><?php endif; ?></td></tr><?php endforeach; ?></tbody></table>
  <?php echo $btns; ?></form>
<?php endif; ?>

<?php /* ═══════════════ STOCK COUNT ═══════════════ */
elseif ($action === 'new_adjust' && $canIns):
    $items = $pdo->query("SELECT i.id, i.sku, i.name, i.unit, i.qty_on_hand, i.stock_value FROM inv_items i JOIN inv_categories c ON c.id=i.category_id WHERE i.is_active=1 AND c.is_active=1 ORDER BY i.name")->fetchAll(); ?>
<form method="POST" action="<?php echo $self; ?>" class="admin-card p-6 max-w-4xl" data-once><?php echo accCsrf() . accIdemField(); ?><input type="hidden" name="post_action" value="save_adjust"/>
  <h2 class="text-sm font-bold mb-1 text-kma-dark dark:text-white"><?php echo accTb('Physical Stock Count / Adjustment', 'বাস্তব স্টক গণনা / সমন্বয়'); ?></h2>
  <p class="acc-help mb-4"><?php echo accTb('Enter the counted quantity only for items you counted. Differences are posted to Stock Adjustment (gain / loss). A reason is required.', 'যে আইটেম গুনেছেন শুধু তার গণনা লিখুন। পার্থক্য স্টক সমন্বয় (লাভ/ক্ষতি) হিসেবে পোস্ট হবে। কারণ আবশ্যক।'); ?></p>
  <div class="grid sm:grid-cols-2 gap-4 mb-4"><?php echo $dateRow; ?><div><label class="form-label"><?php echo accTb('Reason', 'কারণ'); ?> *</label><input type="text" name="reason" class="form-input" maxlength="255" required value="<?php echo h(accOld('reason')); ?>" placeholder="e.g. Annual stock count"/></div></div>
  <div class="overflow-x-auto"><table class="acc-report"><thead><tr><th><?php echo accTb('Item', 'আইটেম'); ?></th><th class="text-right"><?php echo accTb('System qty', 'সিস্টেম মজুদ'); ?></th><th><?php echo accTb('Counted qty', 'গণনা'); ?></th><th><?php echo accTb('Unit cost (only if stock has no value)', 'একক মূল্য (মজুদ মূল্যহীন হলে)'); ?></th></tr></thead><tbody>
  <?php foreach ($items as $x): ?><tr><td class="text-xs"><?php echo h($x['sku'] . ' — ' . $x['name']); ?></td><td class="text-right font-mono"><?php echo kmaAccFmtQty($x['qty_on_hand']) . ' ' . h($x['unit']); ?></td>
    <td><input type="text" inputmode="decimal" name="ac[<?php echo (int)$x['id']; ?>][counted]" class="form-input" placeholder="—"/></td>
    <td><input type="text" inputmode="decimal" name="ac[<?php echo (int)$x['id']; ?>][unit_cost]" class="form-input" placeholder="0.00"/></td></tr><?php endforeach; ?></tbody></table></div>
  <?php echo $btns; ?></form>

<?php /* ═══════════════ SUPPLIER PAYMENT ═══════════════ */
elseif ($action === 'supplier_payment' && $canIns):
    $bal = []; foreach ($pdo->query('SELECT id, name FROM inv_suppliers WHERE is_active=1 ORDER BY name')->fetchAll() as $s) { $b = kmaInvSupplierBalance($pdo, (int)$s['id']); $bal[] = [$s['id'], $s['name'] . ' — ' . ($b >= 0 ? 'we owe ' : 'they owe ') . kmaAccFmt(abs($b))]; } ?>
<form method="POST" action="<?php echo $self; ?>" class="admin-card p-6 max-w-2xl" data-once><?php echo accCsrf() . accIdemField(); ?><input type="hidden" name="post_action" value="save_supplier_pay"/>
  <h2 class="text-sm font-bold mb-4 text-kma-dark dark:text-white"><?php echo accTb('Supplier Payment / Refund', 'সরবরাহকারী পেমেন্ট / ফেরত'); ?></h2>
  <div class="grid sm:grid-cols-2 gap-4"><?php echo $dateRow; ?>
    <div><label class="form-label"><?php echo accTb('Supplier', 'সরবরাহকারী'); ?> *</label><select name="supplier_id" class="form-input" required><?php echo accOptions($bal, accOld('supplier_id'), '— select —'); ?></select></div>
    <div><label class="form-label"><?php echo accTb('Direction', 'ধরন'); ?></label><select name="direction" class="form-input"><option value="pay"><?php echo h('We pay the supplier'); ?></option><option value="refund"><?php echo h('Supplier refunds us'); ?></option></select></div>
    <div><label class="form-label"><?php echo accTb('Amount (৳)', 'পরিমাণ (৳)'); ?> *</label><input type="text" inputmode="decimal" name="amount" class="form-input" required value="<?php echo h(accOld('amount')); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Account', 'অ্যাকাউন্ট'); ?> *</label><select name="account_id" class="form-input" required><?php echo accCashOptions($pdo, accOld('account_id')); ?></select></div>
    <div><label class="form-label"><?php echo accTb('Reference', 'রেফারেন্স'); ?></label><input type="text" name="reference_no" class="form-input" maxlength="60" value="<?php echo h(accOld('reference_no')); ?>"/></div><?php echo $remarkRow; ?></div>
  <?php echo $btns; ?></form>

<?php /* ═══════════════ VIEW ═══════════════ */
elseif ($action === 'view'):
    $st = $pdo->prepare("SELECT d.*, s.name AS sname, COALESCE(NULLIF(st.student_name_en,''), st.student_name_bn) AS stname, h.name AS hname, a.name AS aname, u.full_name AS by_name
        FROM inv_documents d LEFT JOIN inv_suppliers s ON s.id=d.supplier_id LEFT JOIN admissions st ON st.id=d.student_id LEFT JOIN acc_heads h ON h.id=d.head_id
        LEFT JOIN acc_accounts a ON a.id=d.account_id LEFT JOIN admin_users u ON u.id=d.created_by WHERE d.id=?");
    $st->execute([$id]); $d = $st->fetch();
    if (!$d) { accRedirect($self, 'Document not found.', 'error'); }
    $it = $pdo->prepare('SELECT x.*, i.sku, i.name, i.unit FROM inv_document_items x JOIN inv_items i ON i.id=x.item_id WHERE x.doc_id=? ORDER BY x.id'); $it->execute([$id]); $items = $it->fetchAll(); ?>
<div class="grid lg:grid-cols-3 gap-5">
  <div class="lg:col-span-2 admin-card p-5">
    <div class="flex items-start justify-between gap-3 flex-wrap mb-4"><div><div class="font-mono text-sm font-bold text-accent"><?php echo h($d['doc_no']); ?></div><div class="text-xs text-kma-muted"><?php echo accTb($docLb[$d['doc_type']][0], $docLb[$d['doc_type']][1]); ?> · <?php echo h(date('d M Y', strtotime($d['doc_date']))); ?></div></div>
      <div class="flex items-center gap-2 acc-noprint"><?php echo accStatusBadge($d['status']); ?><a href="<?php echo BASE_URL; ?>/admin/views/invoice.php?type=inv_doc&id=<?php echo (int)$d['id']; ?>" target="_blank" class="btn-outline"><i class="bi bi-printer"></i> <?php echo accTb('Print', 'প্রিন্ট'); ?></a></div></div>
    <div class="overflow-x-auto"><table class="acc-report"><thead><tr><th><?php echo accTb('Item', 'আইটেম'); ?></th><th class="text-right"><?php echo accTb('Qty', 'পরিমাণ'); ?></th><th class="text-right"><?php echo accTb('Unit cost', 'একক মূল্য'); ?></th><th class="text-right"><?php echo accTb('Cost value', 'খরচ'); ?></th><?php if ($d['doc_type'] === 'sale'): ?><th class="text-right"><?php echo accTb('Sale total', 'বিক্রয়'); ?></th><?php endif; ?></tr></thead><tbody>
    <?php foreach ($items as $x): ?><tr><td class="text-xs"><?php echo h($x['sku'] . ' — ' . $x['name']); ?></td><td class="text-right font-mono"><?php echo kmaAccFmtQty($x['qty']) . ' ' . h($x['unit']); ?></td><td class="text-right font-mono"><?php echo kmaAccFmtDb($x['unit_cost']); ?></td><td class="text-right font-mono"><?php echo kmaAccFmtDb($x['line_total']); ?></td>
      <?php if ($d['doc_type'] === 'sale'): ?><td class="text-right font-mono"><?php echo kmaAccFmtDb($x['sale_total']); ?></td><?php endif; ?></tr><?php endforeach; ?>
    <tr class="acc-total-row"><td colspan="3" class="font-bold"><?php echo accTb('Total cost', 'মোট খরচ'); ?></td><td class="text-right font-mono font-bold"><?php echo kmaAccFmtDb($d['total_amount']); ?></td><?php if ($d['doc_type'] === 'sale'): ?><td class="text-right font-mono font-bold"><?php echo kmaAccFmtDb($d['paid_amount']); ?></td><?php endif; ?></tr></tbody></table></div>
  </div>
  <div class="space-y-5"><div class="admin-card p-5"><dl class="acc-kv">
    <?php if ($d['sname']): ?><dt><?php echo accTb('Supplier', 'সরবরাহকারী'); ?></dt><dd><?php echo h($d['sname']); ?></dd><?php endif; ?>
    <?php if ($d['stname']): ?><dt><?php echo accTb('Student', 'শিক্ষার্থী'); ?></dt><dd><?php echo h($d['stname']); ?></dd><?php endif; ?>
    <?php if ($d['party_name']): ?><dt><?php echo accTb('Party', 'পক্ষ'); ?></dt><dd><?php echo h($d['party_name']); ?></dd><?php endif; ?>
    <?php if ($d['hname']): ?><dt><?php echo accTb('Category', 'ক্যাটাগরি'); ?></dt><dd><?php echo h($d['hname']); ?></dd><?php endif; ?>
    <?php if ($d['doc_type'] === 'purchase'): ?><dt><?php echo accTb('Paid at purchase', 'ক্রয়ের সময় পরিশোধ'); ?></dt><dd>৳ <?php echo kmaAccFmtDb($d['paid_amount']); ?><?php echo $d['aname'] ? ' (' . h($d['aname']) . ')' : ''; ?></dd><?php endif; ?>
    <?php if ($d['reference_no']): ?><dt><?php echo accTb('Reference', 'রেফারেন্স'); ?></dt><dd><?php echo h($d['reference_no']); ?></dd><?php endif; ?>
    <?php if ($d['reason']): ?><dt><?php echo accTb('Remark', 'মন্তব্য'); ?></dt><dd><?php echo h($d['reason']); ?></dd><?php endif; ?>
    <dt><?php echo accTb('Created by', 'তৈরি করেছেন'); ?></dt><dd><?php echo h($d['by_name']); ?></dd>
    <?php if ($d['voucher_id']): ?><dt><?php echo accTb('Entry no.', 'এন্ট্রি নং'); ?></dt><dd><a class="text-accent hover:underline" href="<?php echo BASE_URL; ?>/admin/views/accounts.php?action=view&id=<?php echo (int)$d['voucher_id']; ?>">#<?php echo (int)$d['voucher_id']; ?></a></dd><?php endif; ?>
  </dl></div>
  <?php if ($d['doc_type'] === 'purchase' && $d['status'] === 'posted' && $canIns): ?><a href="<?php echo $self; ?>?action=new_return&purchase=<?php echo (int)$d['id']; ?>" class="btn-outline w-full justify-center acc-noprint"><i class="bi bi-arrow-return-left"></i> <?php echo accTb('Return goods', 'পণ্য ফেরত'); ?></a><?php endif; ?>
  <?php if ($d['status'] === 'posted' && hasPermission('inventory', 'edit')): ?><div class="admin-card p-5 acc-noprint"><h3 class="text-sm font-bold mb-2 text-kma-dark dark:text-white"><?php echo accTb('Undo this document', 'ডকুমেন্ট বাতিল (Undo)'); ?></h3>
    <form method="POST" action="<?php echo $self; ?>" class="space-y-2" data-confirm="Reverse this document? Stock and ledger will be restored."><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="reverse_doc"/><input type="hidden" name="doc_id" value="<?php echo (int)$d['id']; ?>"/>
      <input type="text" name="reason" class="form-input" maxlength="150" required placeholder="Reason (required)"/><button type="submit" class="btn-danger w-full justify-center"><i class="bi bi-arrow-counterclockwise"></i> <?php echo accTb('Undo', 'বাতিল (Undo)'); ?></button></form></div><?php endif; ?>
  <a href="<?php echo $self; ?>" class="btn-outline w-full justify-center acc-noprint"><i class="bi bi-arrow-left"></i> <?php echo accTb('Back', 'ফিরুন'); ?></a></div>
</div>

<?php /* ═══════════════ LIST ═══════════════ */
else:
    $page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1)); $perPage = 20; $offset = ($page - 1) * $perPage;
    $ft = isset($_GET['t']) && isset($docLb[$_GET['t']]) ? $_GET['t'] : '';
    $c = $pdo->prepare('SELECT COUNT(*) FROM inv_documents' . ($ft ? ' WHERE doc_type=?' : '')); $c->execute($ft ? [$ft] : []); $total = (int)$c->fetchColumn(); $pages = max(1, (int)ceil($total / $perPage));
    $st = $pdo->prepare('SELECT d.*, s.name AS sname FROM inv_documents d LEFT JOIN inv_suppliers s ON s.id=d.supplier_id' . ($ft ? ' WHERE d.doc_type=?' : '') . ' ORDER BY d.doc_date DESC, d.id DESC LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset);
    $st->execute($ft ? [$ft] : []); $rows = $st->fetchAll(); ?>
<div class="flex gap-2 mb-4 flex-wrap acc-noprint"><a href="<?php echo $self; ?>" class="btn-outline <?php echo $ft === '' ? 'font-bold' : ''; ?>">All</a>
  <?php foreach ($docLb as $k => $lb) { echo '<a href="' . $self . '?t=' . $k . '" class="btn-outline ' . ($ft === $k ? 'font-bold' : '') . '">' . h($lb[0]) . '</a>'; } ?></div>
<div class="admin-card overflow-hidden"><?php if (!$rows): ?><div class="py-14 text-center text-kma-muted text-sm"><i class="bi bi-inbox text-3xl block mb-2 opacity-30"></i><?php echo accTb('No documents yet', 'এখনো কোনো ডকুমেন্ট নেই'); ?></div><?php else: ?>
  <div class="overflow-x-auto"><table><thead><tr><th><?php echo accTb('Document', 'ডকুমেন্ট'); ?></th><th><?php echo accTb('Date', 'তারিখ'); ?></th><th><?php echo accTb('Type', 'ধরন'); ?></th><th><?php echo accTb('Party', 'পক্ষ'); ?></th><th class="text-right"><?php echo accTb('Cost value', 'খরচ'); ?></th><th><?php echo accTb('Status', 'অবস্থা'); ?></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr class="<?php echo $r['status'] === 'reversed' ? 'acc-row-reversed' : ''; ?>"><td class="font-mono text-xs"><a class="text-accent hover:underline" href="<?php echo $self; ?>?action=view&id=<?php echo (int)$r['id']; ?>"><?php echo h($r['doc_no']); ?></a></td>
    <td class="text-xs"><?php echo h(date('d/m/Y', strtotime($r['doc_date']))); ?></td><td class="text-xs"><?php echo accTb($docLb[$r['doc_type']][0], $docLb[$r['doc_type']][1]); ?></td><td class="text-xs"><?php echo h($r['sname'] ?: ($r['party_name'] ?: '—')); ?></td>
    <td class="text-right font-mono text-xs"><?php echo kmaAccFmtDb($r['total_amount']); ?></td><td><?php echo accStatusBadge($r['status']); ?></td></tr><?php endforeach; ?></tbody></table></div>
  <?php echo accPager($page, $pages, $self . ($ft ? '?t=' . $ft : '')); endif; ?></div>
<?php endif; ?>
<script src="<?php echo BASE_URL; ?>/assets/js/accounting.js"></script>
<?php require_once dirname(__DIR__) . '/includes/admin_footer.php'; ?>
