<?php
/**
 * KMA — admin/views/accounts.php  |  PHP 7.2
 * Accounts overview + double-entry transactions (income, expense, journal, voucher view, reversal).
 * All writes go through config/accounting.php.
 */
require_once dirname(dirname(__DIR__)) . '/config/db.php';
require_once dirname(dirname(__DIR__)) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/acc_ui.php';

$pdo = accBoot('accounts', 'accounts', 'Accounts');
if (!kmaAccReady($pdo)) { accNotReadyPage(); }

$uid    = (int)$_SESSION['admin_id'];
$action = isset($_GET['action']) ? $_GET['action'] : 'home';
$self   = BASE_URL . '/admin/views/accounts.php';

/* ═══════════ POST ═══════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pa = isset($_POST['post_action']) ? $_POST['post_action'] : '';
    $need = in_array($pa, ['reverse', 'notes'], true) ? 'edit' : 'insert';
    if (accPostGuard('accounts', $need) !== true) { accRedirect($self); }

    if ($pa === 'save_simple') {
        $kind = (isset($_POST['kind']) && $_POST['kind'] === 'expense') ? 'expense' : 'income';
        $back = $self . '?action=add&type=' . $kind;
        $tok = isset($_POST['idem']) ? $_POST['idem'] : '';
        if (!accIdemValid($tok)) { accRedirect($self, 'This form was already submitted or has expired.', 'error'); }
        $amount = kmaAccParseMoney(isset($_POST['amount']) ? $_POST['amount'] : '');
        if ($amount === null) { accRedirect($back, 'Enter a valid amount (up to 2 decimals).', 'error'); }
        $id = accRun(function () use ($pdo, $kind, $uid, $amount) {
            return kmaAccPostSimple($pdo, $kind, [
                'head_id' => (int)$_POST['head_id'], 'account_id' => (int)$_POST['account_id'], 'amount' => $amount,
                'date' => isset($_POST['date']) ? $_POST['date'] : '', 'narration' => isset($_POST['narration']) ? $_POST['narration'] : '',
                'reference_no' => isset($_POST['reference_no']) ? $_POST['reference_no'] : '',
                'party_type' => isset($_POST['party_type']) ? $_POST['party_type'] : 'other',
                'student_id' => isset($_POST['student_id']) ? (int)$_POST['student_id'] : 0,
                'faculty_id' => isset($_POST['faculty_id']) ? (int)$_POST['faculty_id'] : 0,
                'party_name' => isset($_POST['party_name']) ? $_POST['party_name'] : '',
            ], $uid);
        });
        if ($id) { accIdemBurn($tok); accRedirect($self . '?action=view&id=' . $id, 'Transaction posted.'); }
        accRedirect($back);
    }

    if ($pa === 'save_journal') {
        $back = $self . '?action=add&type=journal';
        $tok = isset($_POST['idem']) ? $_POST['idem'] : '';
        if (!accIdemValid($tok)) { accRedirect($self, 'This form was already submitted or has expired.', 'error'); }
        $lines = []; $bad = false;
        $rows = isset($_POST['jl']) && is_array($_POST['jl']) ? $_POST['jl'] : [];
        foreach ($rows as $r) {
            if (!is_array($r)) { continue; }
            $dr = trim(isset($r['debit']) ? $r['debit'] : ''); $cr = trim(isset($r['credit']) ? $r['credit'] : '');
            if ($dr === '' && $cr === '' && empty($r['account_id'])) { continue; }
            $d = $dr === '' ? 0 : kmaAccParseMoney($dr, true); $c = $cr === '' ? 0 : kmaAccParseMoney($cr, true);
            if ($d === null || $c === null) { $bad = true; break; }
            $lines[] = ['account_id' => (int)(isset($r['account_id']) ? $r['account_id'] : 0), 'debit' => $d, 'credit' => $c, 'narration' => isset($r['narration']) ? $r['narration'] : ''];
        }
        if ($bad) { accRedirect($back, 'One of the amounts is invalid.', 'error'); }
        $id = accRun(function () use ($pdo, $lines, $uid) {
            return kmaAccPostJournal($pdo, isset($_POST['date']) ? $_POST['date'] : '', isset($_POST['narration']) ? $_POST['narration'] : '',
                isset($_POST['reference_no']) ? $_POST['reference_no'] : '', $lines, $uid);
        });
        if ($id) { accIdemBurn($tok); accRedirect($self . '?action=view&id=' . $id, 'Journal voucher posted.'); }
        accRedirect($back);
    }

    if ($pa === 'reverse') {
        $vid = (int)(isset($_POST['voucher_id']) ? $_POST['voucher_id'] : 0);
        $ok = accRun(function () use ($pdo, $vid, $uid) {
            return kmaAccReverseVoucher($pdo, $vid, isset($_POST['reason']) ? $_POST['reason'] : '', $uid, false);
        });
        accRedirect($self . '?action=view&id=' . $vid, $ok ? 'Voucher reversed.' : null);
    }

    if ($pa === 'notes') {
        $vid = (int)(isset($_POST['voucher_id']) ? $_POST['voucher_id'] : 0);
        $ok = accRun(function () use ($pdo, $vid, $uid) {
            kmaAccUpdateVoucherNotes($pdo, $vid, isset($_POST['narration']) ? $_POST['narration'] : '', isset($_POST['reference_no']) ? $_POST['reference_no'] : '', $uid);
            return true;
        });
        accRedirect($self . '?action=view&id=' . $vid, $ok ? 'Notes updated.' : null);
    }
    accRedirect($self);
}

/* ═══════════ Data ═══════════ */
$typeLabels = [
    'receipt' => ['Receipt', 'প্রাপ্তি'], 'payment' => ['Payment', 'পরিশোধ'], 'journal' => ['Journal', 'জার্নাল'],
    'fee_invoice' => ['Fee Invoice', 'ফি ইনভয়েস'], 'fee_payment' => ['Fee Payment', 'ফি আদায়'], 'purchase' => ['Purchase', 'ক্রয়'],
    'purchase_payment' => ['Supplier Payment', 'সরবরাহকারী পেমেন্ট'], 'purchase_return' => ['Purchase Return', 'ক্রয় ফেরত'],
    'stock_issue' => ['Stock Issue', 'স্টক ইস্যু'], 'stock_sale' => ['Stock Sale', 'স্টক বিক্রি'], 'stock_adjust' => ['Stock Adjustment', 'স্টক সমন্বয়'],
    'opening_stock' => ['Opening Stock', 'প্রারম্ভিক স্টক'], 'reversal' => ['Reversal', 'রিভার্সাল'],
];
$inTypes  = ['receipt', 'fee_payment', 'stock_sale'];
$outTypes = ['payment', 'purchase_payment'];
$partySql = "COALESCE(NULLIF(s.student_name_en,''), s.student_name_bn, f.name_bn, sp.name, v.party_name)";

require_once dirname(__DIR__) . '/includes/admin_header.php';
?>
<div class="flex items-center justify-between mb-5 flex-wrap gap-3">
  <div>
    <h1 class="text-lg font-bold text-kma-dark dark:text-white"><?php echo t('nav_accounts'); ?></h1>
    <p class="text-kma-muted text-xs mt-0.5"><?php echo accTb('Double-entry ledger — every transaction is a balanced voucher', 'ডাবল-এন্ট্রি খতিয়ান — প্রতিটি লেনদেন একটি সুষম ভাউচার'); ?></p>
  </div>
  <?php if (hasPermission('accounts', 'insert')): ?>
  <div class="flex gap-2 flex-wrap acc-noprint">
    <a href="<?php echo $self; ?>?action=add&type=income" class="btn-primary"><i class="bi bi-arrow-down-circle"></i> <?php echo accTb('Money In', 'টাকা আসা'); ?></a>
    <a href="<?php echo $self; ?>?action=add&type=expense" class="btn-danger"><i class="bi bi-arrow-up-circle"></i> <?php echo accTb('Money Out', 'টাকা খরচ'); ?></a>
    <a href="<?php echo $self; ?>?action=add&type=journal" class="btn-outline"><i class="bi bi-journal-plus"></i> <?php echo accTb('Adjustment (Advanced)', 'সমন্বয় (অ্যাডভান্সড)'); ?></a>
  </div>
  <?php endif; ?>
</div>
<?php echo accFlashHtml(); ?>
<?php echo accAccountsTabs('vouchers'); ?>

<?php
/* ═══════════════════ ADD FORMS ═══════════════════ */
if ($action === 'add' && hasPermission('accounts', 'insert')):
    $type = isset($_GET['type']) && in_array($_GET['type'], ['income', 'expense', 'journal'], true) ? $_GET['type'] : 'income';
    if ($type === 'journal'):
        $accRows = [];
        foreach ($pdo->query("SELECT a.id, a.code, a.name FROM acc_accounts a WHERE a.is_active=1 AND a.is_control=0 ORDER BY a.code")->fetchAll() as $a) { $accRows[] = [$a['id'], $a['code'] . ' — ' . $a['name']]; }
?>
<form method="POST" action="<?php echo $self; ?>" class="admin-card p-6 max-w-4xl" data-once>
  <?php echo accCsrf() . accIdemField(); ?>
  <input type="hidden" name="post_action" value="save_journal"/>
  <h2 class="text-sm font-bold text-kma-dark dark:text-white mb-1"><?php echo accTb('Adjustment Entry (Advanced)', 'সমন্বয় এন্ট্রি (অ্যাডভান্সড)'); ?></h2>
  <p class="acc-help mb-4"><?php echo accTb('Use for opening balances, bank transfers and adjustments. Total debit must equal total credit. Receivable, payable and inventory control accounts are posted automatically by their modules and cannot be used here.', 'প্রারম্ভিক ব্যালান্স, ব্যাংক ট্রান্সফার ও সমন্বয়ের জন্য। মোট ডেবিট ও ক্রেডিট সমান হতে হবে। প্রাপ্য/দেনা/ইনভেন্টরি কন্ট্রোল অ্যাকাউন্ট এখানে ব্যবহার করা যাবে না।'); ?></p>
  <div class="grid sm:grid-cols-3 gap-4 mb-4">
    <div><label class="form-label"><?php echo accTb('Date', 'তারিখ'); ?> *</label><input type="date" name="date" class="form-input" required value="<?php echo h(accOld('date', date('Y-m-d'))); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Reference No', 'রেফারেন্স নং'); ?></label><input type="text" name="reference_no" class="form-input" maxlength="60" value="<?php echo h(accOld('reference_no')); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Narration', 'বিবরণ'); ?> *</label><input type="text" name="narration" class="form-input" maxlength="255" required value="<?php echo h(accOld('narration')); ?>"/></div>
  </div>
  <div class="acc-repeater" data-repeater="journal" data-initial="2" data-old="<?php echo accOldRowsAttr('jl'); ?>">
    <div data-rows></div>
    <template>
      <div class="acc-row acc-grid-5">
        <div><label class="form-label"><?php echo accTb('Account', 'অ্যাকাউন্ট'); ?></label><select name="jl[__i__][account_id]" class="form-input"><?php echo accOptions($accRows, null, '— select —'); ?></select></div>
        <div><label class="form-label"><?php echo accTb('Debit', 'ডেবিট'); ?></label><input type="text" inputmode="decimal" name="jl[__i__][debit]" class="form-input js-debit" placeholder="0.00"/></div>
        <div><label class="form-label"><?php echo accTb('Credit', 'ক্রেডিট'); ?></label><input type="text" inputmode="decimal" name="jl[__i__][credit]" class="form-input js-credit" placeholder="0.00"/></div>
        <div><label class="form-label"><?php echo accTb('Note', 'নোট'); ?></label><input type="text" name="jl[__i__][narration]" class="form-input" maxlength="255"/></div>
        <button type="button" class="btn-outline acc-del justify-center" data-del-row aria-label="Remove"><i class="bi bi-x-lg"></i></button>
      </div>
    </template>
    <button type="button" class="btn-outline mb-3" data-add-row><i class="bi bi-plus-lg"></i> <?php echo accTb('Add line', 'লাইন যোগ'); ?></button>
    <div class="acc-balance-box is-bad" data-balance><span><?php echo accTb('Debit', 'ডেবিট'); ?>: <span data-bal-dr>0.00</span></span><span><?php echo accTb('Credit', 'ক্রেডিট'); ?>: <span data-bal-cr>0.00</span></span></div>
  </div>
  <div class="flex gap-3 mt-5 pt-4 border-t border-kma-border dark:border-gray-700">
    <button type="submit" class="btn-primary"><i class="bi bi-check-lg"></i> <?php echo accTb('Save entry', 'এন্ট্রি সংরক্ষণ করুন'); ?></button>
    <a href="<?php echo $self; ?>" class="btn-outline"><?php echo accTb('Cancel', 'বাতিল'); ?></a>
  </div>
</form>
<?php else:
        $heads = []; foreach (kmaAccActiveHeads($pdo, $type === 'income' ? ['fee', 'income'] : ['expense']) as $hd) { $heads[] = [$hd['id'], $hd['name'] . ' (' . $hd['code'] . ')']; }
        $faculty = []; foreach ($pdo->query("SELECT id, name_bn, designation FROM faculty WHERE is_active=1 ORDER BY name_bn")->fetchAll() as $f) { $faculty[] = [$f['id'], $f['name_bn'] . ' — ' . $f['designation']]; }
        $isIn = $type === 'income';
        $preset = isset($_GET['preset']) ? $_GET['preset'] : '';
        $presetHead = '';
        if ($preset === 'salary') { $ph = $pdo->query("SELECT id FROM acc_heads WHERE code='SALARY' AND is_active=1")->fetchColumn(); $presetHead = $ph ? (string)$ph : ''; }
        $oldParty = accOld('party_type', $preset === 'salary' ? 'faculty' : 'other');
?>
<form method="POST" action="<?php echo $self; ?>" class="admin-card p-6 max-w-3xl acc-bigform" data-once>
  <?php echo accCsrf() . accIdemField(); ?>
  <input type="hidden" name="post_action" value="save_simple"/>
  <input type="hidden" name="kind" value="<?php echo h($type); ?>"/>
  <h2 class="text-sm font-bold text-kma-dark dark:text-white mb-4"><?php echo $isIn ? accTb('New Income (Money Received)', 'নতুন আয় (টাকা প্রাপ্তি)') : accTb('New Expense (Money Paid)', 'নতুন ব্যয় (টাকা পরিশোধ)'); ?></h2>
  <?php echo $isIn ? accHelpBox('Use this for money that comes in without a student fee bill (donation, other income). For student fees use "Collect Student Fee" on the Accounts Home page.', 'বিল ছাড়া টাকা আসলে (অনুদান, অন্যান্য আয়) এটি ব্যবহার করুন। শিক্ষার্থীর ফির জন্য অ্যাকাউন্টস হোমের "ছাত্রের ফি আদায়" ব্যবহার করুন।') : accHelpBox('Use this for any money you pay out: salary, bills, repairs. Pick a category, the amount and where the money came from (cash / bank).', 'যেকোনো খরচের জন্য: বেতন, বিল, মেরামত। ক্যাটাগরি, পরিমাণ ও কোথা থেকে টাকা গেল (ক্যাশ/ব্যাংক) বেছে নিন।'); ?>
  <?php if (!$heads): ?><div class="acc-banner is-error"><i class="bi bi-exclamation-circle-fill"></i> <?php echo accTb('No active heads. Create one under Accounts → Configuration.', 'কোনো সক্রিয় হেড নেই। হিসাব → কনফিগারেশনে তৈরি করুন।'); ?></div><?php endif; ?>
  <div class="grid sm:grid-cols-2 gap-4">
    <div><label class="form-label"><?php echo accTb('Date', 'তারিখ'); ?> *</label><input type="date" name="date" class="form-input" required value="<?php echo h(accOld('date', date('Y-m-d'))); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Category', 'ক্যাটাগরি'); ?> *</label><select name="head_id" class="form-input" required><?php echo accOptions($heads, accOld('head_id', $presetHead), '— select —'); ?></select></div>
    <div><label class="form-label"><?php echo accTb('Amount (৳)', 'পরিমাণ (৳)'); ?> *</label><input type="text" inputmode="decimal" name="amount" class="form-input" required placeholder="0.00" value="<?php echo h(accOld('amount')); ?>"/></div>
    <div><label class="form-label"><?php echo $isIn ? accTb('Received into', 'যে অ্যাকাউন্টে জমা') : accTb('Paid from', 'যে অ্যাকাউন্ট থেকে'); ?> *</label><select name="account_id" class="form-input" required><?php echo accCashOptions($pdo, accOld('account_id')); ?></select></div>
    <div class="sm:col-span-2">
      <label class="form-label"><?php echo accTb('Party (optional)', 'পক্ষ (ঐচ্ছিক)'); ?></label>
      <select name="party_type" id="partyType" class="form-input">
        <option value="other" <?php echo $oldParty === 'other' ? 'selected' : ''; ?>>Other / none</option>
        <option value="student" <?php echo $oldParty === 'student' ? 'selected' : ''; ?>>Student</option>
        <option value="faculty" <?php echo $oldParty === 'faculty' ? 'selected' : ''; ?>>Faculty / Staff</option>
      </select>
    </div>
    <div data-party="student" class="sm:col-span-2" hidden>
      <label class="form-label"><?php echo accTb('Student', 'শিক্ষার্থী'); ?></label>
      <input type="text" class="form-input mb-2" placeholder="Type to filter…" data-filter-select="#studentSel"/>
      <select name="student_id" id="studentSel" class="form-input"><?php echo accOptions(accStudentRows($pdo), accOld('student_id'), '— select —'); ?></select>
    </div>
    <div data-party="faculty" class="sm:col-span-2" hidden>
      <label class="form-label"><?php echo accTb('Faculty / Staff', 'শিক্ষক / কর্মী'); ?></label>
      <select name="faculty_id" class="form-input"><?php echo accOptions($faculty, accOld('faculty_id'), '— select —'); ?></select>
    </div>
    <div data-party="other" class="sm:col-span-2">
      <label class="form-label"><?php echo accTb('Party name', 'পক্ষের নাম'); ?></label>
      <input type="text" name="party_name" class="form-input" maxlength="150" value="<?php echo h(accOld('party_name')); ?>"/>
    </div>
    <div><label class="form-label"><?php echo accTb('Reference No', 'রেফারেন্স নং'); ?></label><input type="text" name="reference_no" class="form-input" maxlength="60" value="<?php echo h(accOld('reference_no')); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Remark', 'মন্তব্য'); ?></label><input type="text" name="narration" class="form-input" maxlength="255" value="<?php echo h(accOld('narration')); ?>"/></div>
  </div>
  <div class="flex gap-3 mt-5 pt-4 border-t border-kma-border dark:border-gray-700">
    <button type="submit" class="<?php echo $isIn ? 'btn-primary' : 'btn-danger'; ?>"><i class="bi bi-check-lg"></i> <?php echo accTb('Save', 'সংরক্ষণ করুন'); ?></button>
    <a href="<?php echo $self; ?>" class="btn-outline"><?php echo accTb('Cancel', 'বাতিল'); ?></a>
  </div>
</form>
<?php endif; ?>

<?php
/* ═══════════════════ VIEW VOUCHER ═══════════════════ */
elseif ($action === 'view'):
    $vid = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
    $st = $pdo->prepare("SELECT v.*, $partySql AS party, u.full_name AS by_name FROM acc_vouchers v
        LEFT JOIN admissions s ON s.id=v.student_id LEFT JOIN faculty f ON f.id=v.faculty_id LEFT JOIN inv_suppliers sp ON sp.id=v.supplier_id
        LEFT JOIN admin_users u ON u.id=v.created_by WHERE v.id=?");
    $st->execute([$vid]); $v = $st->fetch();
    if (!$v) { accRedirect($self, 'Voucher not found.', 'error'); }
    $ls = $pdo->prepare('SELECT l.*, a.code, a.name AS account_name FROM acc_voucher_lines l JOIN acc_accounts a ON a.id=l.account_id WHERE l.voucher_id=? ORDER BY l.line_no');
    $ls->execute([$vid]); $lines = $ls->fetchAll();
    $sumD = 0; $sumC = 0; foreach ($lines as $l) { $sumD += kmaAccCents($l['debit']); $sumC += kmaAccCents($l['credit']); }
    $related = null;
    if ($v['reversed_by_voucher_id']) { $related = ['Reversed by', 'রিভার্স করেছে', $v['reversed_by_voucher_id']]; }
    elseif ($v['reverses_voucher_id']) { $related = ['Reversal of', 'যার রিভার্সাল', $v['reverses_voucher_id']]; }
    $srcLink = '';
    if ($v['source_type'] === 'fee_invoice') { $srcLink = BASE_URL . '/admin/views/accounts-fees.php?action=invoice&id=' . (int)$v['source_id']; }
    elseif ($v['source_type'] === 'fee_payment') { $srcLink = BASE_URL . '/admin/views/accounts-fees.php?action=payment&id=' . (int)$v['source_id']; }
    elseif ($v['source_type'] === 'inv_doc') { $srcLink = BASE_URL . '/admin/views/inventory-docs.php?action=view&id=' . (int)$v['source_id']; }
    $tl = isset($typeLabels[$v['voucher_type']]) ? $typeLabels[$v['voucher_type']] : [$v['voucher_type'], $v['voucher_type']];
?>
<div class="grid lg:grid-cols-3 gap-5">
  <div class="lg:col-span-2 admin-card p-5">
    <div class="flex items-start justify-between gap-3 flex-wrap mb-4">
      <div>
        <div class="font-mono text-sm font-bold text-accent"><?php echo h($v['voucher_no']); ?></div>
        <div class="text-xs text-kma-muted"><?php echo accTb($tl[0], $tl[1]); ?> · <?php echo h(date('d M Y', strtotime($v['voucher_date']))); ?></div>
      </div>
      <div class="flex items-center gap-2 acc-noprint">
        <?php echo accStatusBadge($v['status']); ?>
        <a href="<?php echo BASE_URL; ?>/admin/views/invoice.php?type=voucher&id=<?php echo (int)$v['id']; ?>" target="_blank" class="btn-outline"><i class="bi bi-printer"></i> <?php echo accTb('Print', 'প্রিন্ট'); ?></a>
      </div>
    </div>
    <div class="overflow-x-auto">
      <table class="acc-report"><thead><tr><th><?php echo accTb('Account', 'অ্যাকাউন্ট'); ?></th><th><?php echo accTb('Category', 'ক্যাটাগরি'); ?></th><th class="text-right"><?php echo accTb('Debit', 'ডেবিট'); ?></th><th class="text-right"><?php echo accTb('Credit', 'ক্রেডিট'); ?></th></tr></thead><tbody>
      <?php foreach ($lines as $l): ?>
        <tr><td><span class="font-mono text-xs text-kma-muted"><?php echo h($l['code']); ?></span> <?php echo h($l['account_name']); ?></td>
            <td><?php echo h($l['head_name'] ?: '—'); ?></td>
            <td class="text-right font-mono"><?php echo kmaAccCents($l['debit']) ? kmaAccFmtDb($l['debit']) : ''; ?></td>
            <td class="text-right font-mono"><?php echo kmaAccCents($l['credit']) ? kmaAccFmtDb($l['credit']) : ''; ?></td></tr>
      <?php endforeach; ?>
        <tr class="acc-total-row"><td colspan="2" class="font-bold"><?php echo accTb('Total', 'মোট'); ?></td><td class="text-right font-mono font-bold"><?php echo kmaAccFmt($sumD); ?></td><td class="text-right font-mono font-bold"><?php echo kmaAccFmt($sumC); ?></td></tr>
      </tbody></table>
    </div>
  </div>
  <div class="space-y-5">
    <div class="admin-card p-5">
      <dl class="acc-kv">
        <dt><?php echo accTb('Party', 'পক্ষ'); ?></dt><dd><?php echo h($v['party'] ?: '—'); ?></dd>
        <dt><?php echo accTb('Narration', 'বিবরণ'); ?></dt><dd><?php echo h($v['narration'] ?: '—'); ?></dd>
        <dt><?php echo accTb('Reference', 'রেফারেন্স'); ?></dt><dd><?php echo h($v['reference_no'] ?: '—'); ?></dd>
        <dt><?php echo accTb('Posted by', 'পোস্ট করেছেন'); ?></dt><dd><?php echo h($v['by_name']); ?></dd>
        <dt><?php echo accTb('Posted at', 'সময়'); ?></dt><dd><?php echo h(date('d M Y h:i A', strtotime($v['created_at']))); ?></dd>
        <?php if ($related): ?><dt><?php echo accTb($related[0], $related[1]); ?></dt><dd><a class="text-accent hover:underline" href="<?php echo $self; ?>?action=view&id=<?php echo (int)$related[2]; ?>">#<?php echo (int)$related[2]; ?></a></dd><?php endif; ?>
        <?php if ($srcLink): ?><dt><?php echo accTb('Document', 'ডকুমেন্ট'); ?></dt><dd><a class="text-accent hover:underline" href="<?php echo h($srcLink); ?>"><?php echo accTb('Open source document', 'মূল ডকুমেন্ট খুলুন'); ?></a></dd><?php endif; ?>
      </dl>
    </div>
    <?php if (hasPermission('accounts', 'edit')): ?>
    <div class="admin-card p-5 acc-noprint">
      <h3 class="text-sm font-bold text-kma-dark dark:text-white mb-3"><?php echo accTb('Edit notes', 'নোট সম্পাদনা'); ?></h3>
      <p class="acc-help mb-2"><?php echo accTb('Amounts and accounts of a posted voucher cannot be edited. To correct them, reverse and re-enter.', 'পোস্টেড ভাউচারের পরিমাণ/অ্যাকাউন্ট বদলানো যায় না; রিভার্স করে নতুন করে এন্ট্রি দিন।'); ?></p>
      <form method="POST" action="<?php echo $self; ?>" class="space-y-2">
        <?php echo accCsrf(); ?><input type="hidden" name="post_action" value="notes"/><input type="hidden" name="voucher_id" value="<?php echo (int)$v['id']; ?>"/>
        <input type="text" name="narration" class="form-input" maxlength="255" value="<?php echo h($v['narration']); ?>"/>
        <input type="text" name="reference_no" class="form-input" maxlength="60" value="<?php echo h($v['reference_no']); ?>" placeholder="Reference"/>
        <button type="submit" class="btn-outline w-full justify-center"><?php echo accTb('Save notes', 'নোট সংরক্ষণ'); ?></button>
      </form>
    </div>
    <?php if ($v['status'] === 'posted' && $v['voucher_type'] !== 'reversal' && !$v['reverses_voucher_id']): ?>
    <div class="admin-card p-5 acc-noprint">
      <h3 class="text-sm font-bold text-kma-dark dark:text-white mb-3"><?php echo accTb('Undo this entry', 'এন্ট্রি বাতিল (Undo)'); ?></h3>
      <?php if ($srcLink): ?>
        <p class="acc-help"><?php echo accTb('This voucher belongs to a fee / stock document. Reverse it from that document so related balances stay correct.', 'এই ভাউচার একটি ফি/স্টক ডকুমেন্টের অংশ; মূল ডকুমেন্ট থেকে রিভার্স করুন।'); ?></p>
      <?php else: ?>
      <form method="POST" action="<?php echo $self; ?>" class="space-y-2" data-confirm="Reverse this voucher? A mirror entry will be posted today.">
        <?php echo accCsrf(); ?><input type="hidden" name="post_action" value="reverse"/><input type="hidden" name="voucher_id" value="<?php echo (int)$v['id']; ?>"/>
        <input type="text" name="reason" class="form-input" maxlength="150" required placeholder="Reason (required)"/>
        <button type="submit" class="btn-danger w-full justify-center"><i class="bi bi-arrow-counterclockwise"></i> <?php echo accTb('Undo', 'বাতিল (Undo)'); ?></button>
      </form>
      <?php endif; ?>
    </div>
    <?php endif; endif; ?>
    <a href="<?php echo $self; ?>?action=list" class="btn-outline justify-center w-full acc-noprint"><i class="bi bi-arrow-left"></i> <?php echo accTb('Back to all entries', 'সব এন্ট্রিতে ফিরুন'); ?></a>
  </div>
</div>

<?php
/* ═══════════════════ ALL ENTRIES (LIST) ═══════════════════ */
elseif ($action === 'list'):
    $page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1)); $perPage = 20; $offset = ($page - 1) * $perPage;
    $from = accDateParam(isset($_GET['from']) ? $_GET['from'] : '', ''); $to = accDateParam(isset($_GET['to']) ? $_GET['to'] : '', '');
    $ftype = isset($_GET['vtype']) && isset($typeLabels[$_GET['vtype']]) ? $_GET['vtype'] : '';
    $fstat = isset($_GET['status']) && in_array($_GET['status'], ['posted', 'reversed'], true) ? $_GET['status'] : '';
    $q = isset($_GET['q']) ? kmaAccCleanText($_GET['q'], 60) : '';
    $where = '1=1'; $params = [];
    if ($from !== '') { $where .= ' AND v.voucher_date >= ?'; $params[] = $from; }
    if ($to !== '')   { $where .= ' AND v.voucher_date <= ?'; $params[] = $to; }
    if ($ftype !== '') { $where .= ' AND v.voucher_type = ?'; $params[] = $ftype; }
    if ($fstat !== '') { $where .= ' AND v.status = ?'; $params[] = $fstat; }
    if ($q !== '') { $where .= " AND (v.voucher_no LIKE ? OR v.narration LIKE ? OR v.reference_no LIKE ? OR $partySql LIKE ?)"; $lk = '%' . $q . '%'; array_push($params, $lk, $lk, $lk, $lk); }
    $join = 'FROM acc_vouchers v LEFT JOIN admissions s ON s.id=v.student_id LEFT JOIN faculty f ON f.id=v.faculty_id LEFT JOIN inv_suppliers sp ON sp.id=v.supplier_id';
    $cst = $pdo->prepare("SELECT COUNT(*) $join WHERE $where"); $cst->execute($params);
    $total = (int)$cst->fetchColumn(); $pages = max(1, (int)ceil($total / $perPage));
    $lst = $pdo->prepare("SELECT v.*, $partySql AS party $join WHERE $where ORDER BY v.voucher_date DESC, v.id DESC LIMIT " . (int)$perPage . ' OFFSET ' . (int)$offset);
    $lst->execute($params); $rows = $lst->fetchAll();

    $qs = http_build_query(array_filter(['from' => $from, 'to' => $to, 'vtype' => $ftype, 'status' => $fstat, 'q' => $q]));
    $base = $self . '?action=list' . ($qs ? '&' . $qs : '');
?>
<div class="flex items-center justify-between mb-3"><h2 class="acc-section-title mb-0"><?php echo accTb('All entries', 'সব এন্ট্রি'); ?></h2><a href="<?php echo $self; ?>" class="btn-outline"><i class="bi bi-house"></i> <?php echo accTb('Accounts Home', 'অ্যাকাউন্টস হোম'); ?></a></div>
<form method="GET" class="admin-card p-4 mb-4 flex flex-wrap items-end gap-3 acc-noprint">
  <div><label class="form-label"><?php echo accTb('From', 'থেকে'); ?></label><input type="date" name="from" class="form-input" value="<?php echo h($from); ?>"/></div>
  <div><label class="form-label"><?php echo accTb('To', 'পর্যন্ত'); ?></label><input type="date" name="to" class="form-input" value="<?php echo h($to); ?>"/></div>
  <div><label class="form-label"><?php echo accTb('Type', 'ধরন'); ?></label><select name="vtype" class="form-input"><option value="">All</option>
    <?php foreach ($typeLabels as $k => $tlb) { echo '<option value="' . h($k) . '"' . ($ftype === $k ? ' selected' : '') . '>' . h($tlb[0]) . '</option>'; } ?></select></div>
  <div><label class="form-label"><?php echo accTb('Status', 'অবস্থা'); ?></label><select name="status" class="form-input"><option value="">All</option>
    <option value="posted" <?php echo $fstat === 'posted' ? 'selected' : ''; ?>>Posted</option><option value="reversed" <?php echo $fstat === 'reversed' ? 'selected' : ''; ?>>Reversed</option></select></div>
  <div class="flex-1 min-w-[160px]"><label class="form-label"><?php echo accTb('Search', 'খুঁজুন'); ?></label><input type="text" name="q" class="form-input" value="<?php echo h($q); ?>" placeholder="Voucher no, party, narration…"/></div>
  <button type="submit" class="btn-primary"><i class="bi bi-search"></i> <?php echo accTb('Filter', 'ফিল্টার'); ?></button>
  <a href="<?php echo $self; ?>?action=list" class="btn-outline"><i class="bi bi-x-lg"></i> <?php echo accTb('Reset', 'রিসেট'); ?></a>
</form>

<div class="admin-card overflow-hidden">
  <?php if (!$rows): ?>
  <div class="py-14 text-center text-kma-muted text-sm"><i class="bi bi-inbox text-3xl block mb-2 opacity-30"></i><?php echo accTb('No transactions found', 'কোনো লেনদেন পাওয়া যায়নি'); ?></div>
  <?php else: ?>
  <div class="overflow-x-auto"><table>
    <thead><tr><th><?php echo accTb('Date', 'তারিখ'); ?></th><th><?php echo accTb('Entry no.', 'এন্ট্রি নং'); ?></th><th><?php echo accTb('Type', 'ধরন'); ?></th><th><?php echo accTb('Party / Narration', 'পক্ষ / বিবরণ'); ?></th><th class="text-right"><?php echo accTb('Amount', 'পরিমাণ'); ?></th><th><?php echo accTb('Status', 'অবস্থা'); ?></th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r):
        $tl = isset($typeLabels[$r['voucher_type']]) ? $typeLabels[$r['voucher_type']] : [$r['voucher_type'], $r['voucher_type']];
        $cls = in_array($r['voucher_type'], $inTypes, true) ? 'acc-money-in' : (in_array($r['voucher_type'], $outTypes, true) ? 'acc-money-out' : ''); ?>
      <tr class="<?php echo $r['status'] === 'reversed' ? 'acc-row-reversed' : ''; ?>">
        <td class="whitespace-nowrap text-xs"><?php echo h(date('d/m/Y', strtotime($r['voucher_date']))); ?></td>
        <td class="font-mono text-xs"><a class="text-accent hover:underline" href="<?php echo $self; ?>?action=view&id=<?php echo (int)$r['id']; ?>"><?php echo h($r['voucher_no']); ?></a></td>
        <td class="text-xs"><?php echo accTb($tl[0], $tl[1]); ?></td>
        <td class="text-xs"><div class="font-semibold"><?php echo h($r['party'] ?: '—'); ?></div><div class="text-kma-muted truncate max-w-[260px]"><?php echo h($r['narration']); ?></div></td>
        <td class="text-right font-mono <?php echo $cls; ?>"><?php echo kmaAccFmtDb($r['total_amount']); ?></td>
        <td><?php echo accStatusBadge($r['status']); ?></td>
        <td class="whitespace-nowrap"><a href="<?php echo $self; ?>?action=view&id=<?php echo (int)$r['id']; ?>" class="text-accent text-xs font-semibold hover:underline"><i class="bi bi-eye-fill"></i></a>
          <a href="<?php echo BASE_URL; ?>/admin/views/invoice.php?type=voucher&id=<?php echo (int)$r['id']; ?>" target="_blank" class="text-kma-muted hover:text-accent text-xs ml-2"><i class="bi bi-printer"></i></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php echo accPager($page, $pages, $base); endif; ?>
</div>
<?php
/* ═══════════════════ HOME ═══════════════════ */
else:
    $tot = kmaAccIncomeExpenseTotals($pdo);
    $mon = kmaAccIncomeExpenseTotals($pdo, date('Y-m-01'), date('Y-m-t'));
    $cashTotal = 0; $cashRows = [];
    foreach (kmaAccCashAccounts($pdo, false) as $ca) { $b = kmaAccAccountBalance($pdo, $ca['id']); $cashTotal += $b; $cashRows[] = [$ca['name'], $b]; }
    $checks = kmaAccIntegrityCheck($pdo); $allOk = true; foreach ($checks as $c) { if (!$c[1]) { $allOk = false; } }
    $dueTotal = 0; $topDues = [];
    foreach ($pdo->query("SELECT i.student_id, COALESCE(NULLIF(s.student_name_en,''), s.student_name_bn) AS sname, c.class_name, i.total,
            COALESCE((SELECT SUM(a.amount) FROM fee_payment_allocations a JOIN fee_payments p ON p.id=a.payment_id WHERE a.invoice_id=i.id AND p.status='posted'),0) AS paid
            FROM fee_invoices i JOIN admissions s ON s.id=i.student_id LEFT JOIN classes c ON c.id=s.apply_class_id WHERE i.status='open'")->fetchAll() as $x) {
        $d = kmaAccCents($x['total']) - kmaAccCents($x['paid']); if ($d <= 0) { continue; }
        $dueTotal += $d; $k = (int)$x['student_id'];
        if (!isset($topDues[$k])) { $topDues[$k] = ['name' => $x['sname'], 'cls' => $x['class_name'], 'due' => 0]; }
        $topDues[$k]['due'] += $d;
    }
    uasort($topDues, function ($a, $b) { return $b['due'] - $a['due']; }); $topDues = array_slice($topDues, 0, 5, true);
    $recent = $pdo->query("SELECT v.*, $partySql AS party FROM acc_vouchers v LEFT JOIN admissions s ON s.id=v.student_id LEFT JOIN faculty f ON f.id=v.faculty_id LEFT JOIN inv_suppliers sp ON sp.id=v.supplier_id
                           ORDER BY v.id DESC LIMIT 8")->fetchAll();
    $nStud = (int)$pdo->query("SELECT COUNT(*) FROM admissions WHERE status='enrolled'")->fetchColumn();
    $nFee = (int)$pdo->query("SELECT COUNT(*) FROM acc_heads WHERE head_kind='fee' AND is_active=1")->fetchColumn();
    $nInv = (int)$pdo->query("SELECT COUNT(*) FROM fee_invoices")->fetchColumn();
    $nItems = (int)$pdo->query("SELECT COUNT(*) FROM inv_items")->fetchColumn();
    $fb = BASE_URL . '/admin/views/accounts-fees.php'; $iv = BASE_URL . '/admin/views/';
    $steps = [
        [$nStud > 0, 'Enrol students (Admissions)', 'শিক্ষার্থী ভর্তি করুন (ভর্তি আবেদন)', BASE_URL . '/admin/views/admissions.php'],
        [$nFee > 0, 'Check your fee types (Settings → Categories)', 'ফি-এর ধরন দেখুন (সেটিংস → ক্যাটাগরি)', BASE_URL . '/admin/views/accounts-config.php?tab=heads'],
        [$nInv > 0, 'Create your first fee invoice', 'প্রথম ফি ইনভয়েস তৈরি করুন', $fb . '?action=new'],
        [$nItems > 0, 'Add stock items (optional)', 'স্টকের আইটেম যোগ করুন (ঐচ্ছিক)', $iv . 'inventory.php?action=add'],
    ];
    $pending = 0; foreach ($steps as $st2) { if (!$st2[0]) { $pending++; } }
    $canIns = hasPermission('accounts', 'insert');
?>
<?php if ($canIns): ?>
<h2 class="acc-section-title"><?php echo accTb('What do you want to do?', 'আপনি কী করতে চান?'); ?></h2>
<div class="acc-tiles">
  <?php echo accTile($fb . '?action=pay', 'bi-cash-coin', 'bg-green-100 text-green-600', 'Collect Student Fee', 'ছাত্রের ফি আদায়', 'Take payment & print receipt', 'টাকা নিন ও রসিদ প্রিন্ট করুন'); ?>
  <?php echo accTile($fb . '?action=new', 'bi-receipt', 'bg-blue-100 text-blue-600', 'New Fee Bill', 'নতুন ফি বিল', 'Bill one student', 'একজন শিক্ষার্থীকে বিল'); ?>
  <?php echo accTile($fb . '?action=bulk', 'bi-people-fill', 'bg-indigo-100 text-indigo-600', 'Bill a Whole Class', 'পুরো ক্লাসকে বিল', 'e.g. monthly fee for everyone', 'যেমন সবার মাসিক ফি'); ?>
  <?php echo accTile($self . '?action=add&type=income', 'bi-arrow-down-circle-fill', 'bg-emerald-100 text-emerald-600', 'Add Money In', 'টাকা আসা (আয়)', 'Donation, other income', 'অনুদান, অন্যান্য আয়'); ?>
  <?php echo accTile($self . '?action=add&type=expense', 'bi-arrow-up-circle-fill', 'bg-red-100 text-red-600', 'Add Money Out', 'টাকা খরচ (ব্যয়)', 'Bills, repairs, purchases', 'বিল, মেরামত, কেনাকাটা'); ?>
  <?php echo accTile($self . '?action=add&type=expense&preset=salary', 'bi-person-check-fill', 'bg-amber-100 text-amber-600', 'Pay Salary', 'বেতন দিন', 'Teachers & staff', 'শিক্ষক ও কর্মী'); ?>
</div>
<?php endif; ?>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
  <?php echo accStatCard('bi-wallet2', 'bg-blue-100 text-blue-600', '৳ ' . number_format($cashTotal / 100, 2), 'Cash & Bank now', 'এখন ক্যাশ ও ব্যাংকে'); ?>
  <?php echo accStatCard('bi-graph-up-arrow', 'bg-green-100 text-green-600', '৳ ' . number_format($mon['income'] / 100, 2), 'Income this month', 'এই মাসের আয়'); ?>
  <?php echo accStatCard('bi-graph-down-arrow', 'bg-red-100 text-red-600', '৳ ' . number_format($mon['expense'] / 100, 2), 'Expense this month', 'এই মাসের ব্যয়'); ?>
  <?php echo accStatCard('bi-hourglass-split', 'bg-amber-100 text-amber-600', '৳ ' . number_format($dueTotal / 100, 2), 'Fees still to collect', 'ফি বকেয়া'); ?>
</div>

<?php if ($pending > 0): ?>
<div class="admin-card p-5 mb-5"><h2 class="acc-section-title"><i class="bi bi-list-check"></i> <?php echo accTb('Getting started', 'শুরু করার ধাপ'); ?></h2>
  <?php foreach ($steps as $i => $st2): ?><a href="<?php echo h($st2[3]); ?>" class="acc-step <?php echo $st2[0] ? 'done' : ''; ?>"><span class="n"><?php echo $st2[0] ? '✓' : ($i + 1); ?></span><span><?php echo accTb($st2[1], $st2[2]); ?></span></a><?php endforeach; ?></div>
<?php endif; ?>

<div class="grid lg:grid-cols-3 gap-5 mb-5">
  <div class="admin-card overflow-hidden lg:col-span-2">
    <div class="flex items-center justify-between px-5 py-3 border-b border-kma-border dark:border-gray-700"><h2 class="acc-section-title mb-0"><?php echo accTb('Latest entries', 'সাম্প্রতিক এন্ট্রি'); ?></h2><a href="<?php echo $self; ?>?action=list" class="text-accent text-xs font-semibold hover:underline"><?php echo accTb('See all', 'সব দেখুন'); ?> →</a></div>
    <?php if (!$recent): ?><div class="py-10 text-center text-kma-muted text-sm"><i class="bi bi-inbox text-3xl block mb-2 opacity-30"></i><?php echo accTb('Nothing yet. Start with one of the buttons above.', 'এখনো কিছু নেই। ওপরের বোতাম দিয়ে শুরু করুন।'); ?></div><?php else: ?>
    <div class="overflow-x-auto"><table><tbody>
    <?php foreach ($recent as $r):
        $tl = isset($typeLabels[$r['voucher_type']]) ? $typeLabels[$r['voucher_type']] : [$r['voucher_type'], $r['voucher_type']];
        $cls = in_array($r['voucher_type'], $inTypes, true) ? 'acc-money-in' : (in_array($r['voucher_type'], $outTypes, true) ? 'acc-money-out' : ''); ?>
      <tr class="<?php echo $r['status'] === 'reversed' ? 'acc-row-reversed' : ''; ?>"><td class="text-xs whitespace-nowrap"><?php echo h(date('d M', strtotime($r['voucher_date']))); ?></td>
        <td class="text-xs"><div class="font-semibold"><a class="hover:text-accent" href="<?php echo $self; ?>?action=view&id=<?php echo (int)$r['id']; ?>"><?php echo accTb($tl[0], $tl[1]); ?></a></div><div class="text-kma-muted truncate max-w-[260px]"><?php echo h($r['party'] ?: $r['narration']); ?></div></td>
        <td class="text-right font-mono <?php echo $cls; ?>">৳ <?php echo kmaAccFmtDb($r['total_amount']); ?></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
  </div>
  <div class="space-y-5">
    <div class="admin-card p-5"><h2 class="acc-section-title"><?php echo accTb('Biggest fee dues', 'সবচেয়ে বেশি বকেয়া'); ?></h2>
      <?php if (!$topDues): ?><p class="text-sm text-kma-muted"><?php echo accTb('No dues. 🎉', 'কোনো বকেয়া নেই।'); ?></p><?php endif; ?>
      <?php foreach ($topDues as $sid => $d): ?><a href="<?php echo $fb; ?>?action=pay&student=<?php echo (int)$sid; ?>" class="flex items-center justify-between py-2 border-b border-kma-border dark:border-gray-700 last:border-0 text-sm hover:text-accent"><span><?php echo h($d['name']); ?><span class="block text-xs text-kma-muted"><?php echo h($d['cls']); ?></span></span><span class="font-mono acc-money-out">৳ <?php echo kmaAccFmt($d['due']); ?></span></a><?php endforeach; ?></div>
    <div class="admin-card p-5"><h2 class="acc-section-title"><?php echo accTb('Cash & bank accounts', 'ক্যাশ ও ব্যাংক'); ?></h2>
      <?php foreach ($cashRows as $cr): ?><div class="flex justify-between py-1.5 text-sm"><span><?php echo h($cr[0]); ?></span><span class="font-mono font-bold">৳ <?php echo kmaAccFmt($cr[1]); ?></span></div><?php endforeach; ?></div>
  </div>
</div>

<?php if ($allOk): ?>
<div class="acc-check ok mb-3"><i class="bi bi-patch-check-fill"></i><span><?php echo accTb('Your books are balanced and every check passed.', 'আপনার হিসাব মিলে আছে, সব যাচাই সফল।'); ?></span></div>
<?php else: ?>
<div class="acc-banner is-error"><i class="bi bi-exclamation-octagon-fill"></i><div class="acc-banner-msg"><?php echo accTb('Some automatic checks failed:', 'কিছু স্বয়ংক্রিয় যাচাই ব্যর্থ:'); ?>
  <?php foreach ($checks as $c) { if (!$c[1]) { echo '<div class="text-xs mt-1">' . h($c[0]) . ' — ' . h($c[2]) . '</div>'; } } ?></div></div>
<?php endif; ?>
<div class="text-xs text-kma-muted acc-noprint"><a class="hover:text-accent" href="<?php echo $self; ?>?action=list"><i class="bi bi-list-ul"></i> <?php echo accTb('All entries', 'সব এন্ট্রি'); ?></a> · <a class="hover:text-accent" href="<?php echo BASE_URL; ?>/admin/views/accounts-setup.php"><i class="bi bi-heart-pulse"></i> <?php echo accTb('System Check', 'সিস্টেম চেক'); ?></a></div>
<?php endif; ?>

<script src="<?php echo BASE_URL; ?>/assets/js/accounting.js"></script>
<?php require_once dirname(__DIR__) . '/includes/admin_footer.php'; ?>
