<?php
/**
 * KMA — admin/views/accounts-fees.php  |  PHP 7.2
 * Student fees: invoices (single + class-wide), payments with allocation, receipts, reversal.
 */
require_once dirname(dirname(__DIR__)) . '/config/db.php';
require_once dirname(dirname(__DIR__)) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/acc_ui.php';

$pdo = accBoot('accounts', 'accounts-fees', 'Student Fees');
if (!kmaAccReady($pdo)) { accNotReadyPage(); }

$uid    = (int)$_SESSION['admin_id'];
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$self   = BASE_URL . '/admin/views/accounts-fees.php';

/** Parse the fee items repeater posted as fi[n][head_id|amount|description]. Returns [items, error|null]. */
function feesParseItems($rows)
{
    $items = [];
    if (!is_array($rows)) { return [[], 'Add at least one fee item.']; }
    foreach ($rows as $r) {
        if (!is_array($r)) { continue; }
        $hid = (int)(isset($r['head_id']) ? $r['head_id'] : 0); $am = trim(isset($r['amount']) ? $r['amount'] : '');
        if ($hid === 0 && $am === '') { continue; }
        $c = kmaAccParseMoney($am);
        if ($c === null || $hid === 0) { return [[], 'Each fee row needs a head and a valid amount.']; }
        $items[] = ['head_id' => $hid, 'amount' => $c, 'description' => isset($r['description']) ? $r['description'] : ''];
    }
    return [$items, $items ? null : 'Add at least one fee item.'];
}

/* ═══════════ POST ═══════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pa = isset($_POST['post_action']) ? $_POST['post_action'] : '';
    $need = in_array($pa, ['cancel_invoice', 'reverse_payment'], true) ? 'edit' : 'insert';
    if (accPostGuard('accounts', $need) !== true) { accRedirect($self); }

    if ($pa === 'save_invoice' || $pa === 'save_bulk') {
        $back = $self . '?action=' . ($pa === 'save_bulk' ? 'bulk' : 'new');
        $tok = isset($_POST['idem']) ? $_POST['idem'] : '';
        if (!accIdemValid($tok)) { accRedirect($self, 'This form was already submitted or has expired.', 'error'); }
        list($items, $err) = feesParseItems(isset($_POST['fi']) ? $_POST['fi'] : []);
        if ($err) { accRedirect($back, $err, 'error'); }
        $disc = trim(isset($_POST['discount']) ? $_POST['discount'] : '');
        $discC = $disc === '' ? 0 : kmaAccParseMoney($disc, true);
        if ($discC === null) { accRedirect($back, 'Discount amount is invalid.', 'error'); }
        $base = [
            'invoice_date' => isset($_POST['invoice_date']) ? $_POST['invoice_date'] : '', 'due_date' => isset($_POST['due_date']) ? $_POST['due_date'] : '',
            'period_label' => isset($_POST['period_label']) ? $_POST['period_label'] : '', 'items' => $items, 'discount' => $discC,
            'remark' => isset($_POST['remark']) ? $_POST['remark'] : '',
        ];
        if ($pa === 'save_invoice') {
            $res = accRun(function () use ($pdo, $base, $tok, $uid) {
                return kmaAccCreateFeeInvoice($pdo, $base + ['student_id' => (int)$_POST['student_id'], 'idem' => $tok], $uid);
            });
            if ($res) { accIdemBurn($tok); accRedirect($self . '?action=invoice&id=' . $res['id'], 'Invoice created.'); }
            accRedirect($back);
        }
        /* bulk: one invoice per enrolled student of the class; each in its own transaction */
        $classId = (int)(isset($_POST['class_id']) ? $_POST['class_id'] : 0);
        if (trim($base['period_label']) === '') { accRedirect($back, 'Period label is required for class-wide billing (e.g. "March 2026") so duplicates can be detected.', 'error'); }
        if ($discC > 0) { accRedirect($back, 'Discounts are not available for class-wide billing. Create individual invoices for waivers.', 'error'); }
        $st = $pdo->prepare("SELECT id FROM admissions WHERE status='enrolled' AND apply_class_id=? ORDER BY id");
        $st->execute([$classId]); $ids = $st->fetchAll(PDO::FETCH_COLUMN);
        if (!$ids) { accRedirect($back, 'No enrolled students in this class.', 'error'); }
        $made = 0; $skipped = 0; $lastErr = '';
        foreach ($ids as $sid) {
            try { kmaAccCreateFeeInvoice($pdo, $base + ['student_id' => (int)$sid], $uid); $made++; }
            catch (KmaAccException $e) { $skipped++; $lastErr = $e->getMessage(); }
            catch (Throwable $e) { error_log('KMA bulk invoice: ' . $e->getMessage()); $skipped++; $lastErr = 'database error'; }
        }
        accIdemBurn($tok);
        accRedirect($self, $made . ' invoice(s) created' . ($skipped ? ', ' . $skipped . ' skipped (' . $lastErr . ')' : '') . '.', $made ? 'success' : 'error');
    }

    if ($pa === 'save_payment') {
        $sid = (int)(isset($_POST['student_id']) ? $_POST['student_id'] : 0);
        $back = $self . '?action=pay&student=' . $sid;
        $tok = isset($_POST['idem']) ? $_POST['idem'] : '';
        if (!accIdemValid($tok)) { accRedirect($self, 'This form was already submitted or has expired.', 'error'); }
        $amount = kmaAccParseMoney(isset($_POST['amount']) ? $_POST['amount'] : '');
        if ($amount === null) { accRedirect($back, 'Enter a valid amount.', 'error'); }
        $alloc = [];
        if (isset($_POST['mode']) && $_POST['mode'] === 'manual') {
            $ar = isset($_POST['alloc']) && is_array($_POST['alloc']) ? $_POST['alloc'] : [];
            foreach ($ar as $iid => $val) {
                $val = trim((string)$val); if ($val === '') { continue; }
                $c = kmaAccParseMoney($val);
                if ($c === null) { accRedirect($back, 'An allocation amount is invalid.', 'error'); }
                $alloc[(int)$iid] = $c;
            }
        }
        $res = accRun(function () use ($pdo, $sid, $amount, $alloc, $tok, $uid) {
            return kmaAccReceiveFeePayment($pdo, [
                'student_id' => $sid, 'payment_date' => isset($_POST['payment_date']) ? $_POST['payment_date'] : '', 'account_id' => (int)$_POST['account_id'],
                'amount' => $amount, 'mode' => (isset($_POST['mode']) && $_POST['mode'] === 'manual') ? 'manual' : 'auto', 'alloc' => $alloc,
                'reference_no' => isset($_POST['reference_no']) ? $_POST['reference_no'] : '', 'remark' => isset($_POST['remark']) ? $_POST['remark'] : '', 'idem' => $tok,
            ], $uid);
        });
        if ($res) { accIdemBurn($tok); accRedirect($self . '?action=payment&id=' . $res['id'], 'Payment received.'); }
        accRedirect($back);
    }

    if ($pa === 'cancel_invoice') {
        $iid = (int)(isset($_POST['invoice_id']) ? $_POST['invoice_id'] : 0);
        $ok = accRun(function () use ($pdo, $iid, $uid) { return kmaAccCancelFeeInvoice($pdo, $iid, isset($_POST['reason']) ? $_POST['reason'] : '', $uid); });
        accRedirect($self . '?action=invoice&id=' . $iid, $ok ? 'Invoice cancelled.' : null);
    }
    if ($pa === 'reverse_payment') {
        $pid = (int)(isset($_POST['payment_id']) ? $_POST['payment_id'] : 0);
        $ok = accRun(function () use ($pdo, $pid, $uid) { return kmaAccReverseFeePayment($pdo, $pid, isset($_POST['reason']) ? $_POST['reason'] : '', $uid); });
        accRedirect($self . '?action=payment&id=' . $pid, $ok ? 'Payment reversed — dues restored.' : null);
    }
    accRedirect($self);
}

require_once dirname(__DIR__) . '/includes/admin_header.php';
$studentName = "COALESCE(NULLIF(s.student_name_en,''), s.student_name_bn)";
?>
<div class="flex items-center justify-between mb-5 flex-wrap gap-3">
  <div>
    <h1 class="text-lg font-bold text-kma-dark dark:text-white"><?php echo accTb('Student Fees', 'শিক্ষার্থী ফি'); ?></h1>
    <p class="text-kma-muted text-xs mt-0.5"><?php echo accTb('Invoices create a receivable; payments settle it', 'ইনভয়েস থেকে প্রাপ্য তৈরি হয়, পেমেন্টে তা মেটে'); ?></p>
  </div>
  <?php if (hasPermission('accounts', 'insert')): ?>
  <div class="flex gap-2 flex-wrap acc-noprint">
    <a href="<?php echo $self; ?>?action=pay" class="btn-primary"><i class="bi bi-cash-coin"></i> <?php echo accTb('Collect Payment', 'ফি আদায়'); ?></a>
    <a href="<?php echo $self; ?>?action=new" class="btn-outline"><i class="bi bi-receipt"></i> <?php echo accTb('New Invoice', 'নতুন ইনভয়েস'); ?></a>
    <a href="<?php echo $self; ?>?action=bulk" class="btn-outline"><i class="bi bi-people"></i> <?php echo accTb('Bill a Class', 'শ্রেণিভিত্তিক বিলিং'); ?></a>
  </div>
  <?php endif; ?>
</div>
<?php echo accFlashHtml(); ?>
<?php echo accAccountsTabs('fees'); ?>

<?php
/* fee-head repeater template (shared by new / bulk) */
function feesRepeater(PDO $pdo, $withDiscount)
{
    $heads = []; foreach (kmaAccActiveHeads($pdo, ['fee']) as $hd) { $heads[] = [$hd['id'], $hd['name'] . ' (' . $hd['code'] . ')']; }
    ob_start(); ?>
  <div class="acc-repeater" data-repeater="amount" data-initial="1" data-old="<?php echo accOldRowsAttr('fi'); ?>">
    <div class="form-label mb-2"><?php echo accTb('Fee items', 'ফি আইটেম'); ?> *</div>
    <div data-rows></div>
    <template>
      <div class="acc-row acc-grid-4">
        <div><label class="form-label"><?php echo accTb('Fee type', 'ফি-এর ধরন'); ?></label><select name="fi[__i__][head_id]" class="form-input"><?php echo accOptions($heads, null, '— select —'); ?></select></div>
        <div><label class="form-label"><?php echo accTb('Amount (৳)', 'পরিমাণ (৳)'); ?></label><input type="text" inputmode="decimal" name="fi[__i__][amount]" class="form-input js-amount" placeholder="0.00"/></div>
        <div><label class="form-label"><?php echo accTb('Note', 'নোট'); ?></label><input type="text" name="fi[__i__][description]" class="form-input" maxlength="150"/></div>
        <button type="button" class="btn-outline acc-del justify-center" data-del-row aria-label="Remove"><i class="bi bi-x-lg"></i></button>
      </div>
    </template>
    <button type="button" class="btn-outline mb-3" data-add-row><i class="bi bi-plus-lg"></i> <?php echo accTb('Add fee item', 'ফি আইটেম যোগ'); ?></button>
    <?php if ($withDiscount): ?>
    <div class="grid sm:grid-cols-3 gap-4 mb-3">
      <div><label class="form-label"><?php echo accTb('Discount / waiver (৳)', 'ছাড় / মওকুফ (৳)'); ?></label><input type="text" inputmode="decimal" name="discount" class="form-input" placeholder="0.00" data-discount value="<?php echo h(accOld('discount')); ?>"/></div>
    </div>
    <div class="acc-balance-box"><span><?php echo accTb('Subtotal', 'সাবটোটাল'); ?>: ৳ <span data-grand-total>0.00</span></span><span><?php echo accTb('Net payable', 'মোট প্রদেয়'); ?>: ৳ <span data-net-total>0.00</span></span></div>
    <?php else: ?>
    <div class="acc-balance-box"><span><?php echo accTb('Per-student total', 'প্রতি শিক্ষার্থী মোট'); ?>: ৳ <span data-grand-total>0.00</span></span></div>
    <?php endif; ?>
  </div>
<?php return ob_get_clean(); }

/* ═══════════════════ NEW INVOICE ═══════════════════ */
if ($action === 'new' && hasPermission('accounts', 'insert')): ?>
<form method="POST" action="<?php echo $self; ?>" class="admin-card p-6 max-w-4xl" data-once>
  <?php echo accCsrf() . accIdemField(); ?><input type="hidden" name="post_action" value="save_invoice"/>
  <h2 class="text-sm font-bold text-kma-dark dark:text-white mb-4"><?php echo accTb('New Fee Invoice', 'নতুন ফি ইনভয়েস'); ?></h2>
  <div class="grid sm:grid-cols-2 gap-4 mb-4">
    <div class="sm:col-span-2"><label class="form-label"><?php echo accTb('Student', 'শিক্ষার্থী'); ?> *</label>
      <input type="text" class="form-input mb-2" placeholder="Type to filter…" data-filter-select="#studentSel"/>
      <select name="student_id" id="studentSel" class="form-input" required><?php echo accOptions(accStudentRows($pdo), accOld('student_id'), '— select —'); ?></select></div>
    <div><label class="form-label"><?php echo accTb('Invoice date', 'ইনভয়েস তারিখ'); ?> *</label><input type="date" name="invoice_date" class="form-input" required value="<?php echo h(accOld('invoice_date', date('Y-m-d'))); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Due date', 'শেষ তারিখ'); ?></label><input type="date" name="due_date" class="form-input" value="<?php echo h(accOld('due_date')); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Period (e.g. March 2026)', 'সময়কাল (যেমন: মার্চ ২০২৬)'); ?></label><input type="text" name="period_label" class="form-input" maxlength="40" value="<?php echo h(accOld('period_label')); ?>"/>
      <div class="acc-help"><?php echo accTb('Used to stop the same fee being billed twice for the same period.', 'একই সময়ের জন্য একই ফি দুইবার বিল হওয়া ঠেকাতে।'); ?></div></div>
    <div><label class="form-label"><?php echo accTb('Remark', 'মন্তব্য'); ?></label><input type="text" name="remark" class="form-input" maxlength="255" value="<?php echo h(accOld('remark')); ?>"/></div>
  </div>
  <?php echo feesRepeater($pdo, true); ?>
  <div class="flex gap-3 mt-5 pt-4 border-t border-kma-border dark:border-gray-700">
    <button type="submit" class="btn-primary"><i class="bi bi-check-lg"></i> <?php echo accTb('Create invoice', 'ইনভয়েস তৈরি করুন'); ?></button>
    <a href="<?php echo $self; ?>" class="btn-outline"><?php echo accTb('Cancel', 'বাতিল'); ?></a>
  </div>
</form>

<?php /* ═══════════════════ BULK ═══════════════════ */
elseif ($action === 'bulk' && hasPermission('accounts', 'insert')):
    $cls = []; foreach ($pdo->query("SELECT c.id, c.class_name, (SELECT COUNT(*) FROM admissions a WHERE a.apply_class_id=c.id AND a.status='enrolled') AS n FROM classes c WHERE c.is_active=1 ORDER BY c.sort_order")->fetchAll() as $c) { $cls[] = [$c['id'], $c['class_name'] . ' (' . $c['n'] . ' students)']; } ?>
<form method="POST" action="<?php echo $self; ?>" class="admin-card p-6 max-w-4xl" data-once data-confirm="Create one invoice for every enrolled student in this class?">
  <?php echo accCsrf() . accIdemField(); ?><input type="hidden" name="post_action" value="save_bulk"/>
  <h2 class="text-sm font-bold text-kma-dark dark:text-white mb-1"><?php echo accTb('Bill a whole class', 'পুরো শ্রেণিকে বিল করুন'); ?></h2>
  <p class="acc-help mb-4"><?php echo accTb('One invoice is created for each enrolled student. Students already billed for the same head and period are skipped.', 'প্রতিটি ভর্তিকৃত শিক্ষার্থীর জন্য একটি ইনভয়েস তৈরি হবে। একই হেড ও সময়ে আগে বিল হয়ে থাকলে বাদ যাবে।'); ?></p>
  <div class="grid sm:grid-cols-2 gap-4 mb-4">
    <div><label class="form-label"><?php echo accTb('Class', 'শ্রেণি'); ?> *</label><select name="class_id" class="form-input" required><?php echo accOptions($cls, accOld('class_id'), '— select —'); ?></select></div>
    <div><label class="form-label"><?php echo accTb('Period (required)', 'সময়কাল (আবশ্যক)'); ?> *</label><input type="text" name="period_label" class="form-input" maxlength="40" required value="<?php echo h(accOld('period_label')); ?>" placeholder="March 2026"/></div>
    <div><label class="form-label"><?php echo accTb('Invoice date', 'ইনভয়েস তারিখ'); ?> *</label><input type="date" name="invoice_date" class="form-input" required value="<?php echo h(accOld('invoice_date', date('Y-m-d'))); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Due date', 'শেষ তারিখ'); ?></label><input type="date" name="due_date" class="form-input" value="<?php echo h(accOld('due_date')); ?>"/></div>
    <div class="sm:col-span-2"><label class="form-label"><?php echo accTb('Remark', 'মন্তব্য'); ?></label><input type="text" name="remark" class="form-input" maxlength="255" value="<?php echo h(accOld('remark')); ?>"/></div>
  </div>
  <?php echo feesRepeater($pdo, false); ?>
  <div class="flex gap-3 mt-5 pt-4 border-t border-kma-border dark:border-gray-700">
    <button type="submit" class="btn-primary"><i class="bi bi-people"></i> <?php echo accTb('Generate invoices', 'ইনভয়েস তৈরি করুন'); ?></button>
    <a href="<?php echo $self; ?>" class="btn-outline"><?php echo accTb('Cancel', 'বাতিল'); ?></a>
  </div>
</form>

<?php /* ═══════════════════ COLLECT PAYMENT ═══════════════════ */
elseif ($action === 'pay' && hasPermission('accounts', 'insert')):
    $sid = (int)(isset($_GET['student']) ? $_GET['student'] : 0);
    $stu = null; $open = []; $totalDue = 0;
    if ($sid) {
        $st = $pdo->prepare("SELECT s.id, s.app_no, $studentName AS name, c.class_name FROM admissions s LEFT JOIN classes c ON c.id=s.apply_class_id WHERE s.id=? AND s.status='enrolled'");
        $st->execute([$sid]); $stu = $st->fetch();
        if ($stu) { foreach (kmaAccStudentOpenInvoices($pdo, $sid) as $o) { if ($o['due_c'] > 0) { $open[] = $o; $totalDue += $o['due_c']; } } }
    } ?>
<div class="admin-card p-5 max-w-3xl mb-5">
  <form method="GET" action="<?php echo $self; ?>" class="flex flex-wrap items-end gap-3">
    <input type="hidden" name="action" value="pay"/>
    <div class="flex-1 min-w-[220px]"><label class="form-label"><?php echo accTb('Student', 'শিক্ষার্থী'); ?></label>
      <input type="text" class="form-input mb-2" placeholder="Type to filter…" data-filter-select="#studentSel"/>
      <select name="student" id="studentSel" class="form-input" required data-autosubmit><?php echo accOptions(accStudentRows($pdo), $sid ?: null, '— select —'); ?></select></div>
    <button type="submit" class="btn-primary"><i class="bi bi-search"></i> <?php echo accTb('Load dues', 'বকেয়া দেখুন'); ?></button>
  </form>
</div>
<?php if ($stu): ?>
<form method="POST" action="<?php echo $self; ?>" class="admin-card p-6 max-w-3xl acc-bigform" data-once>
  <?php echo accCsrf() . accIdemField(); ?><input type="hidden" name="post_action" value="save_payment"/><input type="hidden" name="student_id" value="<?php echo (int)$stu['id']; ?>"/>
  <div class="flex items-center justify-between flex-wrap gap-2 mb-4">
    <div><div class="font-bold text-kma-dark dark:text-white"><?php echo hasPermission('students', 'read') ? '<a class="hover:text-accent" href="' . BASE_URL . '/admin/views/student-profile.php?id=' . (int)$stu['id'] . '">' . h($stu['name']) . '</a>' : h($stu['name']); ?></div><div class="text-xs text-kma-muted"><?php echo h($stu['class_name']); ?> · <?php echo h($stu['app_no']); ?></div></div>
    <div class="text-right"><div class="text-xs text-kma-muted"><?php echo accTb('Total due', 'মোট বকেয়া'); ?></div><div class="text-lg font-bold acc-money-out font-mono">৳ <?php echo kmaAccFmt($totalDue); ?></div></div>
  </div>
  <?php if (!$open): ?>
    <div class="acc-banner is-ok"><i class="bi bi-check-circle-fill"></i> <?php echo accTb('No outstanding dues for this student.', 'এই শিক্ষার্থীর কোনো বকেয়া নেই।'); ?></div>
  <?php else: ?>
  <div class="overflow-x-auto mb-4"><table class="acc-report"><thead><tr><th><?php echo accTb('Invoice', 'ইনভয়েস'); ?></th><th><?php echo accTb('Period', 'সময়'); ?></th><th><?php echo accTb('Due date', 'শেষ তারিখ'); ?></th><th class="text-right"><?php echo accTb('Total', 'মোট'); ?></th><th class="text-right"><?php echo accTb('Paid', 'পরিশোধিত'); ?></th><th class="text-right"><?php echo accTb('Due', 'বকেয়া'); ?></th></tr></thead><tbody>
    <?php foreach ($open as $o): ?><tr><td class="font-mono text-xs"><?php echo h($o['invoice_no']); ?></td><td class="text-xs"><?php echo h($o['period_label'] ?: '—'); ?></td><td class="text-xs"><?php echo $o['due_date'] ? h(date('d/m/Y', strtotime($o['due_date']))) : '—'; ?></td>
      <td class="text-right font-mono"><?php echo kmaAccFmt($o['total_c']); ?></td><td class="text-right font-mono"><?php echo kmaAccFmt($o['paid_c']); ?></td><td class="text-right font-mono font-bold"><?php echo kmaAccFmt($o['due_c']); ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <div class="grid sm:grid-cols-2 gap-4">
    <div><label class="form-label"><?php echo accTb('Payment date', 'আদায়ের তারিখ'); ?> *</label><input type="date" name="payment_date" class="form-input" required value="<?php echo h(accOld('payment_date', date('Y-m-d'))); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Amount (৳)', 'পরিমাণ (৳)'); ?> *</label><input type="text" inputmode="decimal" name="amount" id="payAmount" class="form-input" required placeholder="max <?php echo h(kmaAccDec($totalDue)); ?>" value="<?php echo h(accOld('amount')); ?>"/>
      <button type="button" class="acc-fillbtn" data-fill="<?php echo h(kmaAccDec($totalDue)); ?>" data-fill-target="#payAmount"><?php echo accTb('Pay full due', 'পুরো বকেয়া'); ?>: ৳ <?php echo kmaAccFmt($totalDue); ?></button></div>
    <div><label class="form-label"><?php echo accTb('Received into', 'যে অ্যাকাউন্টে জমা') ; ?> *</label><select name="account_id" class="form-input" required><?php echo accCashOptions($pdo, accOld('account_id')); ?></select></div>
    <div><label class="form-label"><?php echo accTb('Reference (trx id / cheque)', 'রেফারেন্স (ট্রানজেকশন/চেক)'); ?></label><input type="text" name="reference_no" class="form-input" maxlength="60" value="<?php echo h(accOld('reference_no')); ?>"/></div>
    <div class="sm:col-span-2"><label class="form-label"><?php echo accTb('Allocation', 'বণ্টন'); ?></label>
      <label class="inline-flex items-center gap-2 mr-5 text-sm"><input type="radio" name="mode" value="auto" class="accent-accent" <?php echo accOld('mode', 'auto') === 'auto' ? 'checked' : ''; ?>/> <?php echo accTb('Oldest invoice first (automatic)', 'পুরনো ইনভয়েস আগে (স্বয়ংক্রিয়)'); ?></label>
      <label class="inline-flex items-center gap-2 text-sm"><input type="radio" name="mode" value="manual" class="accent-accent" <?php echo accOld('mode') === 'manual' ? 'checked' : ''; ?>/> <?php echo accTb('Choose invoices manually', 'নিজে নির্বাচন করব'); ?></label></div>
    <div class="sm:col-span-2" data-manual-alloc <?php echo accOld('mode') === 'manual' ? '' : 'hidden'; ?>>
      <div class="acc-help mb-2"><?php echo accTb('Allocated amounts must add up to the payment amount.', 'বণ্টিত অর্থের যোগফল পেমেন্টের সমান হতে হবে।'); ?></div>
      <?php foreach ($open as $o): ?><div class="flex items-center gap-3 mb-2"><span class="text-xs font-mono w-40"><?php echo h($o['invoice_no']); ?> <span class="text-kma-muted">(<?php echo kmaAccFmt($o['due_c']); ?>)</span></span>
        <input type="text" inputmode="decimal" name="alloc[<?php echo (int)$o['id']; ?>]" class="form-input" placeholder="0.00"/></div><?php endforeach; ?>
    </div>
    <div class="sm:col-span-2"><label class="form-label"><?php echo accTb('Remark', 'মন্তব্য'); ?></label><input type="text" name="remark" class="form-input" maxlength="255" value="<?php echo h(accOld('remark')); ?>"/></div>
  </div>
  <div class="flex gap-3 mt-5 pt-4 border-t border-kma-border dark:border-gray-700">
    <button type="submit" class="btn-primary"><i class="bi bi-check-lg"></i> <?php echo accTb('Receive payment', 'পেমেন্ট গ্রহণ করুন'); ?></button>
    <a href="<?php echo $self; ?>" class="btn-outline"><?php echo accTb('Cancel', 'বাতিল'); ?></a>
  </div>
  <?php endif; ?>
</form>
<?php elseif ($sid): ?><div class="acc-banner is-error"><i class="bi bi-exclamation-circle-fill"></i> Student not found or not enrolled.</div><?php endif; ?>

<?php /* ═══════════════════ INVOICE DETAIL ═══════════════════ */
elseif ($action === 'invoice'):
    $iid = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
    $st = $pdo->prepare("SELECT i.*, $studentName AS sname, s.app_no, c.class_name, u.full_name AS by_name FROM fee_invoices i JOIN admissions s ON s.id=i.student_id
        LEFT JOIN classes c ON c.id=s.apply_class_id LEFT JOIN admin_users u ON u.id=i.created_by WHERE i.id=?");
    $st->execute([$iid]); $inv = $st->fetch();
    if (!$inv) { accRedirect($self, 'Invoice not found.', 'error'); }
    $it = $pdo->prepare('SELECT * FROM fee_invoice_items WHERE invoice_id=? ORDER BY id'); $it->execute([$iid]); $items = $it->fetchAll();
    $pa2 = $pdo->prepare("SELECT p.id, p.receipt_no, p.payment_date, p.status, a.amount FROM fee_payment_allocations a JOIN fee_payments p ON p.id=a.payment_id WHERE a.invoice_id=? ORDER BY p.payment_date, p.id");
    $pa2->execute([$iid]); $pays = $pa2->fetchAll();
    $paid = kmaAccInvoicePaid($pdo, $iid); $total = kmaAccCents($inv['total']); $due = $total - $paid;
    $stat = $inv['status'] === 'cancelled' ? 'cancelled' : ($due === 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid')); ?>
<div class="grid lg:grid-cols-3 gap-5">
  <div class="lg:col-span-2 admin-card p-5">
    <div class="flex items-start justify-between gap-3 flex-wrap mb-4">
      <div><div class="font-mono text-sm font-bold text-accent"><?php echo h($inv['invoice_no']); ?></div>
        <div class="text-xs text-kma-muted"><?php echo hasPermission('students', 'read') ? '<a class="text-accent hover:underline" href="' . BASE_URL . '/admin/views/student-profile.php?id=' . (int)$inv['student_id'] . '">' . h($inv['sname']) . '</a>' : h($inv['sname']); ?> · <?php echo h($inv['class_name']); ?> · <?php echo h($inv['app_no']); ?></div></div>
      <div class="flex items-center gap-2 acc-noprint"><?php echo accFeeStatusBadge($stat); ?>
        <a href="<?php echo BASE_URL; ?>/admin/views/invoice.php?type=fee_invoice&id=<?php echo (int)$iid; ?>" target="_blank" class="btn-outline"><i class="bi bi-printer"></i> <?php echo accTb('Print', 'প্রিন্ট'); ?></a></div>
    </div>
    <table class="acc-report"><thead><tr><th><?php echo accTb('Fee type', 'ফি-এর ধরন'); ?></th><th><?php echo accTb('Note', 'নোট'); ?></th><th class="text-right"><?php echo accTb('Amount', 'পরিমাণ'); ?></th></tr></thead><tbody>
      <?php foreach ($items as $x): ?><tr><td><?php echo h($x['head_name']); ?></td><td class="text-xs text-kma-muted"><?php echo h($x['description']); ?></td><td class="text-right font-mono"><?php echo kmaAccFmtDb($x['amount']); ?></td></tr><?php endforeach; ?>
      <tr><td colspan="2" class="text-right"><?php echo accTb('Subtotal', 'সাবটোটাল'); ?></td><td class="text-right font-mono"><?php echo kmaAccFmtDb($inv['subtotal']); ?></td></tr>
      <?php if (kmaAccCents($inv['discount'])): ?><tr><td colspan="2" class="text-right"><?php echo accTb('Discount / waiver', 'ছাড় / মওকুফ'); ?></td><td class="text-right font-mono">− <?php echo kmaAccFmtDb($inv['discount']); ?></td></tr><?php endif; ?>
      <tr class="acc-total-row"><td colspan="2" class="text-right font-bold"><?php echo accTb('Total', 'মোট'); ?></td><td class="text-right font-mono font-bold"><?php echo kmaAccFmtDb($inv['total']); ?></td></tr>
      <tr><td colspan="2" class="text-right"><?php echo accTb('Paid', 'পরিশোধিত'); ?></td><td class="text-right font-mono"><?php echo kmaAccFmt($paid); ?></td></tr>
      <tr><td colspan="2" class="text-right font-bold"><?php echo accTb('Due', 'বকেয়া'); ?></td><td class="text-right font-mono font-bold <?php echo $due > 0 && $inv['status'] === 'open' ? 'acc-money-out' : ''; ?>"><?php echo kmaAccFmt($inv['status'] === 'open' ? $due : 0); ?></td></tr>
    </tbody></table>
    <?php if ($pays): ?><h3 class="text-sm font-bold mt-5 mb-2 text-kma-dark dark:text-white"><?php echo accTb('Payments', 'পেমেন্ট'); ?></h3>
    <table class="acc-report"><tbody><?php foreach ($pays as $p): ?><tr class="<?php echo $p['status'] === 'reversed' ? 'acc-row-reversed' : ''; ?>"><td class="font-mono text-xs"><a class="text-accent hover:underline" href="<?php echo $self; ?>?action=payment&id=<?php echo (int)$p['id']; ?>"><?php echo h($p['receipt_no']); ?></a></td><td class="text-xs"><?php echo h(date('d/m/Y', strtotime($p['payment_date']))); ?></td><td class="text-right font-mono"><?php echo kmaAccFmtDb($p['amount']); ?></td><td><?php echo accStatusBadge($p['status']); ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
  </div>
  <div class="space-y-5">
    <div class="admin-card p-5"><dl class="acc-kv">
      <dt><?php echo accTb('Invoice date', 'তারিখ'); ?></dt><dd><?php echo h(date('d M Y', strtotime($inv['invoice_date']))); ?></dd>
      <dt><?php echo accTb('Due date', 'শেষ তারিখ'); ?></dt><dd><?php echo $inv['due_date'] ? h(date('d M Y', strtotime($inv['due_date']))) : '—'; ?></dd>
      <dt><?php echo accTb('Period', 'সময়কাল'); ?></dt><dd><?php echo h($inv['period_label'] ?: '—'); ?></dd>
      <dt><?php echo accTb('Remark', 'মন্তব্য'); ?></dt><dd><?php echo h($inv['remark'] ?: '—'); ?></dd>
      <dt><?php echo accTb('Created by', 'তৈরি করেছেন'); ?></dt><dd><?php echo h($inv['by_name']); ?></dd>
      <?php if ($inv['voucher_id']): ?><dt><?php echo accTb('Entry no.', 'এন্ট্রি নং'); ?></dt><dd><a class="text-accent hover:underline" href="<?php echo BASE_URL; ?>/admin/views/accounts.php?action=view&id=<?php echo (int)$inv['voucher_id']; ?>">#<?php echo (int)$inv['voucher_id']; ?></a></dd><?php endif; ?>
    </dl></div>
    <?php if ($inv['status'] === 'open' && $due > 0 && hasPermission('accounts', 'insert')): ?>
    <a href="<?php echo $self; ?>?action=pay&student=<?php echo (int)$inv['student_id']; ?>" class="btn-primary w-full justify-center acc-noprint"><i class="bi bi-cash-coin"></i> <?php echo accTb('Collect payment', 'ফি আদায়'); ?></a><?php endif; ?>
    <?php if ($inv['status'] === 'open' && hasPermission('accounts', 'edit')): ?>
    <div class="admin-card p-5 acc-noprint"><h3 class="text-sm font-bold mb-2 text-kma-dark dark:text-white"><?php echo accTb('Cancel invoice', 'ইনভয়েস বাতিল'); ?></h3>
      <?php if ($paid > 0): ?><p class="acc-help"><?php echo accTb('Reverse the payments first, then cancel.', 'আগে পেমেন্ট রিভার্স করুন, তারপর বাতিল।'); ?></p><?php else: ?>
      <form method="POST" action="<?php echo $self; ?>" class="space-y-2" data-confirm="Cancel this invoice? The receivable will be reversed.">
        <?php echo accCsrf(); ?><input type="hidden" name="post_action" value="cancel_invoice"/><input type="hidden" name="invoice_id" value="<?php echo (int)$iid; ?>"/>
        <input type="text" name="reason" class="form-input" maxlength="150" required placeholder="Reason (required)"/>
        <button type="submit" class="btn-danger w-full justify-center"><i class="bi bi-x-circle"></i> <?php echo accTb('Cancel invoice', 'ইনভয়েস বাতিল'); ?></button></form><?php endif; ?></div>
    <?php endif; ?>
    <a href="<?php echo $self; ?>" class="btn-outline justify-center w-full acc-noprint"><i class="bi bi-arrow-left"></i> <?php echo accTb('Back', 'ফিরুন'); ?></a>
  </div>
</div>

<?php /* ═══════════════════ PAYMENT DETAIL ═══════════════════ */
elseif ($action === 'payment'):
    $pid = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
    $st = $pdo->prepare("SELECT p.*, $studentName AS sname, s.app_no, c.class_name, a.name AS account_name, u.full_name AS by_name FROM fee_payments p JOIN admissions s ON s.id=p.student_id
        LEFT JOIN classes c ON c.id=s.apply_class_id JOIN acc_accounts a ON a.id=p.account_id LEFT JOIN admin_users u ON u.id=p.created_by WHERE p.id=?");
    $st->execute([$pid]); $p = $st->fetch();
    if (!$p) { accRedirect($self, 'Payment not found.', 'error'); }
    $al = $pdo->prepare('SELECT a.amount, i.id AS iid, i.invoice_no, i.period_label FROM fee_payment_allocations a JOIN fee_invoices i ON i.id=a.invoice_id WHERE a.payment_id=? ORDER BY i.invoice_date, i.id');
    $al->execute([$pid]); $allocs = $al->fetchAll(); ?>
<div class="grid lg:grid-cols-3 gap-5">
  <div class="lg:col-span-2 admin-card p-5">
    <div class="flex items-start justify-between gap-3 flex-wrap mb-4">
      <div><div class="font-mono text-sm font-bold text-accent"><?php echo h($p['receipt_no']); ?></div><div class="text-xs text-kma-muted"><?php echo hasPermission('students', 'read') ? '<a class="text-accent hover:underline" href="' . BASE_URL . '/admin/views/student-profile.php?id=' . (int)$p['student_id'] . '">' . h($p['sname']) . '</a>' : h($p['sname']); ?> · <?php echo h($p['class_name']); ?> · <?php echo h($p['app_no']); ?></div></div>
      <div class="flex items-center gap-2 acc-noprint"><?php echo accStatusBadge($p['status']); ?>
        <a href="<?php echo BASE_URL; ?>/admin/views/invoice.php?type=fee_payment&id=<?php echo (int)$pid; ?>" target="_blank" class="btn-outline"><i class="bi bi-printer"></i> <?php echo accTb('Print receipt', 'রসিদ প্রিন্ট'); ?></a></div>
    </div>
    <table class="acc-report"><thead><tr><th><?php echo accTb('Invoice', 'ইনভয়েস'); ?></th><th><?php echo accTb('Period', 'সময়'); ?></th><th class="text-right"><?php echo accTb('Allocated', 'বণ্টিত'); ?></th></tr></thead><tbody>
      <?php foreach ($allocs as $x): ?><tr><td class="font-mono text-xs"><a class="text-accent hover:underline" href="<?php echo $self; ?>?action=invoice&id=<?php echo (int)$x['iid']; ?>"><?php echo h($x['invoice_no']); ?></a></td><td class="text-xs"><?php echo h($x['period_label'] ?: '—'); ?></td><td class="text-right font-mono"><?php echo kmaAccFmtDb($x['amount']); ?></td></tr><?php endforeach; ?>
      <tr class="acc-total-row"><td colspan="2" class="font-bold"><?php echo accTb('Total received', 'মোট গৃহীত'); ?></td><td class="text-right font-mono font-bold"><?php echo kmaAccFmtDb($p['amount']); ?></td></tr></tbody></table>
  </div>
  <div class="space-y-5">
    <div class="admin-card p-5"><dl class="acc-kv">
      <dt><?php echo accTb('Date', 'তারিখ'); ?></dt><dd><?php echo h(date('d M Y', strtotime($p['payment_date']))); ?></dd>
      <dt><?php echo accTb('Received into', 'জমা'); ?></dt><dd><?php echo h($p['account_name']); ?></dd>
      <dt><?php echo accTb('Reference', 'রেফারেন্স'); ?></dt><dd><?php echo h($p['reference_no'] ?: '—'); ?></dd>
      <dt><?php echo accTb('Remark', 'মন্তব্য'); ?></dt><dd><?php echo h($p['remark'] ?: '—'); ?></dd>
      <dt><?php echo accTb('Received by', 'গ্রহণ করেছেন'); ?></dt><dd><?php echo h($p['by_name']); ?></dd>
      <?php if ($p['voucher_id']): ?><dt><?php echo accTb('Entry no.', 'এন্ট্রি নং'); ?></dt><dd><a class="text-accent hover:underline" href="<?php echo BASE_URL; ?>/admin/views/accounts.php?action=view&id=<?php echo (int)$p['voucher_id']; ?>">#<?php echo (int)$p['voucher_id']; ?></a></dd><?php endif; ?>
    </dl></div>
    <?php if ($p['status'] === 'posted' && hasPermission('accounts', 'edit')): ?>
    <div class="admin-card p-5 acc-noprint"><h3 class="text-sm font-bold mb-2 text-kma-dark dark:text-white"><?php echo accTb('Undo / refund this payment', 'পেমেন্ট বাতিল / ফেরত'); ?></h3>
      <p class="acc-help mb-2"><?php echo accTb('Returns the money and restores the dues on the invoices.', 'টাকা ফেরত যাবে এবং ইনভয়েসের বকেয়া ফিরে আসবে।'); ?></p>
      <form method="POST" action="<?php echo $self; ?>" class="space-y-2" data-confirm="Reverse this payment?">
        <?php echo accCsrf(); ?><input type="hidden" name="post_action" value="reverse_payment"/><input type="hidden" name="payment_id" value="<?php echo (int)$pid; ?>"/>
        <input type="text" name="reason" class="form-input" maxlength="150" required placeholder="Reason (required)"/>
        <button type="submit" class="btn-danger w-full justify-center"><i class="bi bi-arrow-counterclockwise"></i> <?php echo accTb('Undo payment', 'পেমেন্ট বাতিল'); ?></button></form></div>
    <?php endif; ?>
    <a href="<?php echo $self; ?>?action=payments" class="btn-outline justify-center w-full acc-noprint"><i class="bi bi-arrow-left"></i> <?php echo accTb('Back', 'ফিরুন'); ?></a>
  </div>
</div>

<?php /* ═══════════════════ PAYMENTS LIST ═══════════════════ */
elseif ($action === 'payments'):
    $page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1)); $perPage = 20; $offset = ($page - 1) * $perPage;
    $total = (int)$pdo->query('SELECT COUNT(*) FROM fee_payments')->fetchColumn(); $pages = max(1, (int)ceil($total / $perPage));
    $rows = $pdo->query("SELECT p.*, $studentName AS sname, a.name AS account_name FROM fee_payments p JOIN admissions s ON s.id=p.student_id JOIN acc_accounts a ON a.id=p.account_id
                         ORDER BY p.payment_date DESC, p.id DESC LIMIT " . (int)$perPage . ' OFFSET ' . (int)$offset)->fetchAll(); ?>
<div class="flex gap-2 mb-4 acc-noprint"><a href="<?php echo $self; ?>" class="btn-outline"><?php echo accTb('Invoices', 'ইনভয়েস'); ?></a><a href="<?php echo $self; ?>?action=payments" class="btn-primary"><?php echo accTb('Payments', 'পেমেন্ট'); ?></a></div>
<div class="admin-card overflow-hidden"><?php if (!$rows): ?><div class="py-12 text-center text-kma-muted text-sm"><?php echo accTb('No payments yet', 'এখনো কোনো পেমেন্ট নেই'); ?></div><?php else: ?>
  <div class="overflow-x-auto"><table><thead><tr><th><?php echo accTb('Receipt', 'রসিদ'); ?></th><th><?php echo accTb('Date', 'তারিখ'); ?></th><th><?php echo accTb('Student', 'শিক্ষার্থী'); ?></th><th><?php echo accTb('Into', 'জমা'); ?></th><th class="text-right"><?php echo accTb('Amount', 'পরিমাণ'); ?></th><th><?php echo accTb('Status', 'অবস্থা'); ?></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr class="<?php echo $r['status'] === 'reversed' ? 'acc-row-reversed' : ''; ?>"><td class="font-mono text-xs"><a class="text-accent hover:underline" href="<?php echo $self; ?>?action=payment&id=<?php echo (int)$r['id']; ?>"><?php echo h($r['receipt_no']); ?></a></td>
    <td class="text-xs"><?php echo h(date('d/m/Y', strtotime($r['payment_date']))); ?></td><td class="text-xs"><?php echo h($r['sname']); ?></td><td class="text-xs"><?php echo h($r['account_name']); ?></td>
    <td class="text-right font-mono acc-money-in"><?php echo kmaAccFmtDb($r['amount']); ?></td><td><?php echo accStatusBadge($r['status']); ?></td></tr><?php endforeach; ?></tbody></table></div>
  <?php echo accPager($page, $pages, $self . '?action=payments'); endif; ?></div>

<?php /* ═══════════════════ INVOICE LIST ═══════════════════ */
else:
    $page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1)); $perPage = 20; $offset = ($page - 1) * $perPage;
    $fstat = isset($_GET['fs']) && in_array($_GET['fs'], ['unpaid', 'partial', 'paid', 'overdue', 'cancelled'], true) ? $_GET['fs'] : '';
    $q = isset($_GET['q']) ? kmaAccCleanText($_GET['q'], 60) : '';
    $paidSql = "COALESCE((SELECT SUM(a.amount) FROM fee_payment_allocations a JOIN fee_payments p ON p.id=a.payment_id WHERE a.invoice_id=i.id AND p.status='posted'),0)";
    $where = '1=1'; $params = [];
    if ($fstat === 'cancelled') { $where .= " AND i.status='cancelled'"; }
    elseif ($fstat === 'paid') { $where .= " AND i.status='open' AND $paidSql >= i.total"; }
    elseif ($fstat === 'partial') { $where .= " AND i.status='open' AND $paidSql > 0 AND $paidSql < i.total"; }
    elseif ($fstat === 'unpaid') { $where .= " AND i.status='open' AND $paidSql = 0"; }
    elseif ($fstat === 'overdue') { $where .= " AND i.status='open' AND $paidSql < i.total AND i.due_date IS NOT NULL AND i.due_date < CURDATE()"; }
    if ($q !== '') { $where .= " AND (i.invoice_no LIKE ? OR s.student_name_en LIKE ? OR s.student_name_bn LIKE ? OR s.app_no LIKE ?)"; $lk = '%' . $q . '%'; array_push($params, $lk, $lk, $lk, $lk); }
    $c = $pdo->prepare("SELECT COUNT(*) FROM fee_invoices i JOIN admissions s ON s.id=i.student_id WHERE $where"); $c->execute($params);
    $total = (int)$c->fetchColumn(); $pages = max(1, (int)ceil($total / $perPage));
    $l = $pdo->prepare("SELECT i.*, $studentName AS sname, cl.class_name, $paidSql AS paid FROM fee_invoices i JOIN admissions s ON s.id=i.student_id LEFT JOIN classes cl ON cl.id=s.apply_class_id
                        WHERE $where ORDER BY i.invoice_date DESC, i.id DESC LIMIT " . (int)$perPage . ' OFFSET ' . (int)$offset);
    $l->execute($params); $rows = $l->fetchAll();
    $sum = $pdo->query("SELECT COALESCE(SUM(i.total),0) b FROM fee_invoices i WHERE i.status='open'")->fetchColumn();
    $col = $pdo->query("SELECT COALESCE(SUM(a.amount),0) FROM fee_payment_allocations a JOIN fee_payments p ON p.id=a.payment_id JOIN fee_invoices i ON i.id=a.invoice_id WHERE p.status='posted' AND i.status='open'")->fetchColumn();
    $billed = kmaAccCents($sum); $coll = kmaAccCents($col); $qs = http_build_query(array_filter(['fs' => $fstat, 'q' => $q])); ?>
<div class="grid grid-cols-2 lg:grid-cols-3 gap-4 mb-5">
  <?php echo accStatCard('bi-receipt', 'bg-blue-100 text-blue-600', '৳ ' . kmaAccFmt($billed), 'Total Billed', 'মোট বিল'); ?>
  <?php echo accStatCard('bi-cash-stack', 'bg-green-100 text-green-600', '৳ ' . kmaAccFmt($coll), 'Collected', 'আদায়'); ?>
  <?php echo accStatCard('bi-hourglass-split', 'bg-red-100 text-red-600', '৳ ' . kmaAccFmt($billed - $coll), 'Outstanding', 'বকেয়া'); ?>
</div>
<div class="flex gap-2 mb-4 acc-noprint"><a href="<?php echo $self; ?>" class="btn-primary"><?php echo accTb('Invoices', 'ইনভয়েস'); ?></a><a href="<?php echo $self; ?>?action=payments" class="btn-outline"><?php echo accTb('Payments', 'পেমেন্ট'); ?></a></div>
<form method="GET" class="admin-card p-4 mb-4 flex flex-wrap items-end gap-3 acc-noprint">
  <div><label class="form-label"><?php echo accTb('Status', 'অবস্থা'); ?></label><select name="fs" class="form-input"><option value="">All</option>
    <?php foreach (['unpaid' => 'Unpaid', 'partial' => 'Partial', 'paid' => 'Paid', 'overdue' => 'Overdue', 'cancelled' => 'Cancelled'] as $k => $lb) { echo '<option value="' . $k . '"' . ($fstat === $k ? ' selected' : '') . '>' . $lb . '</option>'; } ?></select></div>
  <div class="flex-1 min-w-[180px]"><label class="form-label"><?php echo accTb('Search', 'খুঁজুন'); ?></label><input type="text" name="q" class="form-input" value="<?php echo h($q); ?>" placeholder="Invoice no, student, application no…"/></div>
  <button type="submit" class="btn-primary"><i class="bi bi-search"></i> <?php echo accTb('Filter', 'ফিল্টার'); ?></button>
  <a href="<?php echo $self; ?>" class="btn-outline"><i class="bi bi-x-lg"></i> <?php echo accTb('Reset', 'রিসেট'); ?></a>
</form>
<div class="admin-card overflow-hidden"><?php if (!$rows): ?><div class="py-14 text-center text-kma-muted text-sm"><i class="bi bi-inbox text-3xl block mb-2 opacity-30"></i><?php echo accTb('No invoices found', 'কোনো ইনভয়েস নেই'); ?></div><?php else: ?>
  <div class="overflow-x-auto"><table><thead><tr><th><?php echo accTb('Invoice', 'ইনভয়েস'); ?></th><th><?php echo accTb('Student', 'শিক্ষার্থী'); ?></th><th><?php echo accTb('Period', 'সময়'); ?></th><th><?php echo accTb('Due date', 'শেষ তারিখ'); ?></th><th class="text-right"><?php echo accTb('Total', 'মোট'); ?></th><th class="text-right"><?php echo accTb('Due', 'বকেয়া'); ?></th><th><?php echo accTb('Status', 'অবস্থা'); ?></th></tr></thead><tbody>
  <?php foreach ($rows as $r):
      $t = kmaAccCents($r['total']); $pd = kmaAccCents($r['paid']); $due = $t - $pd;
      $stat = $r['status'] === 'cancelled' ? 'cancelled' : ($due <= 0 ? 'paid' : ($r['due_date'] && $r['due_date'] < date('Y-m-d') ? 'overdue' : ($pd > 0 ? 'partial' : 'unpaid'))); ?>
    <tr class="<?php echo $r['status'] === 'cancelled' ? 'acc-row-reversed' : ''; ?>"><td class="font-mono text-xs"><a class="text-accent hover:underline" href="<?php echo $self; ?>?action=invoice&id=<?php echo (int)$r['id']; ?>"><?php echo h($r['invoice_no']); ?></a></td>
      <td class="text-xs"><div class="font-semibold"><?php echo h($r['sname']); ?></div><div class="text-kma-muted"><?php echo h($r['class_name']); ?></div></td>
      <td class="text-xs"><?php echo h($r['period_label'] ?: '—'); ?></td><td class="text-xs"><?php echo $r['due_date'] ? h(date('d/m/Y', strtotime($r['due_date']))) : '—'; ?></td>
      <td class="text-right font-mono"><?php echo kmaAccFmt($t); ?></td><td class="text-right font-mono <?php echo $due > 0 && $r['status'] === 'open' ? 'acc-money-out' : ''; ?>"><?php echo kmaAccFmt($r['status'] === 'open' ? $due : 0); ?></td><td><?php echo accFeeStatusBadge($stat); ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php echo accPager($page, $pages, $self . ($qs ? '?' . $qs : '')); endif; ?></div>
<?php endif; ?>

<script src="<?php echo BASE_URL; ?>/assets/js/accounting.js"></script>
<?php require_once dirname(__DIR__) . '/includes/admin_footer.php'; ?>
