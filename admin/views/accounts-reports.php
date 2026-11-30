<?php
/**
 * KMA — admin/views/accounts-reports.php  |  PHP 7.2
 * Read-only financial reports computed from the ledger. Every report: print + CSV export.
 */
require_once dirname(dirname(__DIR__)) . '/config/db.php';
require_once dirname(dirname(__DIR__)) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/acc_ui.php';

$pdo = accBoot('accounts', 'accounts-reports', 'Accounting Reports');
if (!kmaAccReady($pdo)) { accNotReadyPage(); }

$self = BASE_URL . '/admin/views/accounts-reports.php';
$reports = [
    'trial_balance'    => ['Trial Balance', 'ট্রায়াল ব্যালান্স', 'bi-bar-chart-steps'],
    'income_expense'   => ['Income & Expenditure', 'আয়-ব্যয় বিবরণী', 'bi-graph-up'],
    'balance_sheet'    => ['Balance Sheet', 'স্থিতিপত্র', 'bi-columns-gap'],
    'ledger'           => ['Account Ledger', 'অ্যাকাউন্ট খতিয়ান', 'bi-journal-bookmark'],
    'cash_book'        => ['Cash Book', 'ক্যাশ বুক', 'bi-cash'],
    'bank_book'        => ['Bank & Mobile Book', 'ব্যাংক ও মোবাইল বুক', 'bi-bank'],
    'head_summary'     => ['Income / Expense by Head', 'হেডভিত্তিক আয়-ব্যয়', 'bi-tags'],
    'fee_collection'   => ['Fee Collection', 'ফি আদায়', 'bi-receipt'],
    'dues'             => ['Outstanding Dues (Aging)', 'বকেয়া (বয়স অনুযায়ী)', 'bi-hourglass-split'],
    'supplier_payables'=> ['Supplier Payables', 'সরবরাহকারীর পাওনা', 'bi-truck'],
];
$r = isset($_GET['r']) && isset($reports[$_GET['r']]) ? $_GET['r'] : 'trial_balance';
$today = date('Y-m-d');
$from = accDateParam(isset($_GET['from']) ? $_GET['from'] : '', date('Y-m-01'));
$to   = accDateParam(isset($_GET['to']) ? $_GET['to'] : '', $today);
if ($from > $to) { $t = $from; $from = $to; $to = $t; }
$asOf = accDateParam(isset($_GET['as_of']) ? $_GET['as_of'] : '', $today);
$accountId = (int)(isset($_GET['account_id']) ? $_GET['account_id'] : 0);
$headKind = isset($_GET['kind']) && in_array($_GET['kind'], ['fee', 'income', 'expense'], true) ? $_GET['kind'] : 'income';

$cols = []; $rows = []; $totals = null; $note = '';

/* sum of debit / credit per account for a date window; null bound = open */
function repAccountTotals(PDO $pdo, $from, $to)
{
    $sql = "SELECT a.id, a.code, a.name, g.name AS gname, g.nature, COALESCE(SUM(l.debit),0) AS d, COALESCE(SUM(l.credit),0) AS c
            FROM acc_accounts a JOIN acc_groups g ON g.id=a.group_id
            LEFT JOIN (SELECT l2.* FROM acc_voucher_lines l2 JOIN acc_vouchers v ON v.id=l2.voucher_id WHERE 1=1"
         . ($from ? ' AND v.voucher_date >= ' . $pdo->quote($from) : '') . ($to ? ' AND v.voucher_date <= ' . $pdo->quote($to) : '')
         . ") l ON l.account_id=a.id GROUP BY a.id, a.code, a.name, g.name, g.nature ORDER BY a.code";
    return $pdo->query($sql)->fetchAll();
}

switch ($r) {
    case 'trial_balance':
        $cols = [['code', 'Code', 'কোড', 'l', 't'], ['name', 'Account', 'অ্যাকাউন্ট', 'l', 't'], ['gname', 'Group', 'গ্রুপ', 'l', 't'], ['dr', 'Debit', 'ডেবিট', 'r', 'm'], ['cr', 'Credit', 'ক্রেডিট', 'r', 'm']];
        $td = 0; $tc = 0;
        foreach (repAccountTotals($pdo, null, $asOf) as $a) {
            $net = kmaAccCents($a['d']) - kmaAccCents($a['c']);
            if ($net === 0 && kmaAccCents($a['d']) === 0) { continue; }
            $dr = $net > 0 ? $net : 0; $cr = $net < 0 ? -$net : 0; $td += $dr; $tc += $cr;
            $rows[] = ['code' => $a['code'], 'name' => $a['name'], 'gname' => $a['gname'], 'dr' => $dr, 'cr' => $cr];
        }
        $totals = ['name' => 'Total', 'dr' => $td, 'cr' => $tc];
        $note = $td === $tc ? 'Balanced ✔' : 'NOT BALANCED — contact support';
        break;

    case 'income_expense':
        $cols = [['section', 'Section', 'বিভাগ', 'l', 't'], ['name', 'Account', 'অ্যাকাউন্ট', 'l', 't'], ['amount', 'Amount', 'পরিমাণ', 'r', 'm']];
        $inc = 0; $exp = 0;
        foreach (repAccountTotals($pdo, $from, $to) as $a) {
            $d = kmaAccCents($a['d']); $c = kmaAccCents($a['c']);
            if ($a['nature'] === 'income' && ($d || $c)) { $rows[] = ['section' => 'Income', 'name' => $a['name'], 'amount' => $c - $d]; $inc += $c - $d; }
        }
        $rows[] = ['section' => 'Total Income', 'name' => '', 'amount' => $inc];
        foreach (repAccountTotals($pdo, $from, $to) as $a) {
            $d = kmaAccCents($a['d']); $c = kmaAccCents($a['c']);
            if ($a['nature'] === 'expense' && ($d || $c)) { $rows[] = ['section' => 'Expense', 'name' => $a['name'], 'amount' => $d - $c]; $exp += $d - $c; }
        }
        $rows[] = ['section' => 'Total Expense', 'name' => '', 'amount' => $exp];
        $totals = ['section' => 'Surplus / (Deficit)', 'amount' => $inc - $exp];
        $note = 'Accrual basis: fees count as income when invoiced; expenses when posted.';
        break;

    case 'balance_sheet':
        $cols = [['section', 'Section', 'বিভাগ', 'l', 't'], ['name', 'Account', 'অ্যাকাউন্ট', 'l', 't'], ['amount', 'Amount', 'পরিমাণ', 'r', 'm']];
        $A = 0; $L = 0; $E = 0; $inc = 0; $exp = 0; $buf = ['asset' => [], 'liability' => [], 'equity' => []];
        foreach (repAccountTotals($pdo, null, $asOf) as $a) {
            $net = kmaAccCents($a['d']) - kmaAccCents($a['c']);
            if ($a['nature'] === 'income') { $inc += -$net; continue; }
            if ($a['nature'] === 'expense') { $exp += $net; continue; }
            if ($net === 0) { continue; }
            if ($a['nature'] === 'asset') { $buf['asset'][] = [$a['name'], $net]; $A += $net; }
            elseif ($a['nature'] === 'liability') { $buf['liability'][] = [$a['name'], -$net]; $L += -$net; }
            else { $buf['equity'][] = [$a['name'], -$net]; $E += -$net; }
        }
        foreach ($buf['asset'] as $x) { $rows[] = ['section' => 'Assets', 'name' => $x[0], 'amount' => $x[1]]; }
        $rows[] = ['section' => 'Total Assets', 'name' => '', 'amount' => $A];
        foreach ($buf['liability'] as $x) { $rows[] = ['section' => 'Liabilities', 'name' => $x[0], 'amount' => $x[1]]; }
        foreach ($buf['equity'] as $x) { $rows[] = ['section' => 'Equity', 'name' => $x[0], 'amount' => $x[1]]; }
        $sur = $inc - $exp;
        $rows[] = ['section' => 'Equity', 'name' => 'Surplus / (Deficit) to date', 'amount' => $sur];
        $rows[] = ['section' => 'Total Liabilities + Equity', 'name' => '', 'amount' => $L + $E + $sur];
        $totals = ['section' => 'Difference (must be 0)', 'amount' => $A - ($L + $E + $sur)];
        break;

    case 'ledger':
        $cols = [['date', 'Date', 'তারিখ', 'l', 't'], ['vno', 'Entry no.', 'এন্ট্রি নং', 'l', 't'], ['narr', 'Narration', 'বিবরণ', 'l', 't'], ['dr', 'Debit', 'ডেবিট', 'r', 'm'], ['cr', 'Credit', 'ক্রেডিট', 'r', 'm'], ['bal', 'Balance (Dr+/Cr−)', 'ব্যালান্স', 'r', 'm']];
        if ($accountId) {
            $open = kmaAccAccountBalance($pdo, $accountId, date('Y-m-d', strtotime($from . ' -1 day')));
            $rows[] = ['date' => '', 'vno' => '', 'narr' => 'Opening balance', 'dr' => '', 'cr' => '', 'bal' => $open];
            $st = $pdo->prepare('SELECT v.voucher_date, v.voucher_no, COALESCE(NULLIF(l.narration,\'\'), v.narration) AS narr, l.debit, l.credit FROM acc_voucher_lines l JOIN acc_vouchers v ON v.id=l.voucher_id
                                 WHERE l.account_id=? AND v.voucher_date BETWEEN ? AND ? ORDER BY v.voucher_date, v.id, l.id');
            $st->execute([$accountId, $from, $to]); $bal = $open; $sd = 0; $sc = 0;
            foreach ($st->fetchAll() as $x) {
                $d = kmaAccCents($x['debit']); $c = kmaAccCents($x['credit']); $bal += $d - $c; $sd += $d; $sc += $c;
                $rows[] = ['date' => date('d/m/Y', strtotime($x['voucher_date'])), 'vno' => $x['voucher_no'], 'narr' => $x['narr'], 'dr' => $d, 'cr' => $c, 'bal' => $bal];
            }
            $totals = ['narr' => 'Total / Closing', 'dr' => $sd, 'cr' => $sc, 'bal' => $bal];
        } else { $note = 'Select an account.'; }
        break;

    case 'cash_book': case 'bank_book':
        $types = $r === 'cash_book' ? "('cash')" : "('bank','mobile')";
        $cols = [['date', 'Date', 'তারিখ', 'l', 't'], ['vno', 'Entry no.', 'এন্ট্রি নং', 'l', 't'], ['acct', 'Account', 'অ্যাকাউন্ট', 'l', 't'], ['narr', 'Narration', 'বিবরণ', 'l', 't'], ['dr', 'Receipts', 'প্রাপ্তি', 'r', 'm'], ['cr', 'Payments', 'পরিশোধ', 'r', 'm'], ['bal', 'Balance', 'ব্যালান্স', 'r', 'm']];
        $open = 0;
        foreach ($pdo->query("SELECT id FROM acc_accounts WHERE cash_type IN $types")->fetchAll(PDO::FETCH_COLUMN) as $aid) { $open += kmaAccAccountBalance($pdo, (int)$aid, date('Y-m-d', strtotime($from . ' -1 day'))); }
        $rows[] = ['date' => '', 'vno' => '', 'acct' => '', 'narr' => 'Opening balance', 'dr' => '', 'cr' => '', 'bal' => $open];
        $st = $pdo->prepare("SELECT v.voucher_date, v.voucher_no, a.name AS acct, v.narration, l.debit, l.credit FROM acc_voucher_lines l JOIN acc_vouchers v ON v.id=l.voucher_id JOIN acc_accounts a ON a.id=l.account_id
                             WHERE a.cash_type IN $types AND v.voucher_date BETWEEN ? AND ? ORDER BY v.voucher_date, v.id, l.id");
        $st->execute([$from, $to]); $bal = $open; $sd = 0; $sc = 0;
        foreach ($st->fetchAll() as $x) {
            $d = kmaAccCents($x['debit']); $c = kmaAccCents($x['credit']); $bal += $d - $c; $sd += $d; $sc += $c;
            $rows[] = ['date' => date('d/m/Y', strtotime($x['voucher_date'])), 'vno' => $x['voucher_no'], 'acct' => $x['acct'], 'narr' => $x['narration'], 'dr' => $d, 'cr' => $c, 'bal' => $bal];
        }
        $totals = ['narr' => 'Total / Closing', 'dr' => $sd, 'cr' => $sc, 'bal' => $bal];
        break;

    case 'head_summary':
        $cols = [['code', 'Code', 'কোড', 'l', 't'], ['name', 'Category', 'ক্যাটাগরি', 'l', 't'], ['n', 'Entries', 'এন্ট্রি', 'r', 't'], ['amount', 'Net amount', 'নেট পরিমাণ', 'r', 'm']];
        $st = $pdo->prepare('SELECT h.code, h.name, COUNT(*) AS n, COALESCE(SUM(l.credit),0) AS c, COALESCE(SUM(l.debit),0) AS d FROM acc_voucher_lines l JOIN acc_vouchers v ON v.id=l.voucher_id
                             JOIN acc_heads h ON h.id=l.head_id WHERE h.head_kind=? AND v.voucher_date BETWEEN ? AND ? GROUP BY h.id, h.code, h.name ORDER BY h.name');
        $st->execute([$headKind, $from, $to]); $sum = 0;
        foreach ($st->fetchAll() as $x) { $net = $headKind === 'expense' ? kmaAccCents($x['d']) - kmaAccCents($x['c']) : kmaAccCents($x['c']) - kmaAccCents($x['d']); $sum += $net; $rows[] = ['code' => $x['code'], 'name' => $x['name'], 'n' => $x['n'], 'amount' => $net]; }
        $totals = ['name' => 'Total', 'amount' => $sum];
        $note = 'Reversals are netted out automatically.';
        break;

    case 'fee_collection':
        $cols = [['date', 'Date', 'তারিখ', 'l', 't'], ['rno', 'Receipt', 'রসিদ', 'l', 't'], ['student', 'Student', 'শিক্ষার্থী', 'l', 't'], ['cls', 'Class', 'শ্রেণি', 'l', 't'], ['acct', 'Received into', 'জমা', 'l', 't'], ['amount', 'Amount', 'পরিমাণ', 'r', 'm']];
        $st = $pdo->prepare("SELECT p.payment_date, p.receipt_no, COALESCE(NULLIF(s.student_name_en,''), s.student_name_bn) AS sname, c.class_name, a.name AS aname, p.amount FROM fee_payments p
                             JOIN admissions s ON s.id=p.student_id LEFT JOIN classes c ON c.id=s.apply_class_id JOIN acc_accounts a ON a.id=p.account_id
                             WHERE p.status='posted' AND p.payment_date BETWEEN ? AND ? ORDER BY p.payment_date, p.id");
        $st->execute([$from, $to]); $sum = 0;
        foreach ($st->fetchAll() as $x) { $am = kmaAccCents($x['amount']); $sum += $am; $rows[] = ['date' => date('d/m/Y', strtotime($x['payment_date'])), 'rno' => $x['receipt_no'], 'student' => $x['sname'], 'cls' => $x['class_name'], 'acct' => $x['aname'], 'amount' => $am]; }
        $totals = ['student' => 'Total collected', 'amount' => $sum];
        break;

    case 'dues':
        $cols = [['student', 'Student', 'শিক্ষার্থী', 'l', 't'], ['cls', 'Class', 'শ্রেণি', 'l', 't'], ['n', 'Invoices', 'ইনভয়েস', 'r', 't'], ['current', 'Not yet due', 'মেয়াদ হয়নি', 'r', 'm'], ['d30', '1–30 days', '১–৩০ দিন', 'r', 'm'], ['d60', '31–60 days', '৩১–৬০ দিন', 'r', 'm'], ['d90', '60+ days', '৬০+ দিন', 'r', 'm'], ['due', 'Total due', 'মোট বকেয়া', 'r', 'm']];
        $st = $pdo->query("SELECT i.id, i.student_id, i.total, COALESCE(i.due_date, i.invoice_date) AS dd, COALESCE(NULLIF(s.student_name_en,''), s.student_name_bn) AS sname, c.class_name,
                           COALESCE((SELECT SUM(a.amount) FROM fee_payment_allocations a JOIN fee_payments p ON p.id=a.payment_id WHERE a.invoice_id=i.id AND p.status='posted'),0) AS paid
                           FROM fee_invoices i JOIN admissions s ON s.id=i.student_id LEFT JOIN classes c ON c.id=s.apply_class_id WHERE i.status='open' ORDER BY s.student_name_en, i.id");
        $by = [];
        foreach ($st->fetchAll() as $x) {
            $due = kmaAccCents($x['total']) - kmaAccCents($x['paid']); if ($due <= 0) { continue; }
            $sid = (int)$x['student_id'];
            if (!isset($by[$sid])) { $by[$sid] = ['student' => $x['sname'], 'cls' => $x['class_name'], 'n' => 0, 'current' => 0, 'd30' => 0, 'd60' => 0, 'd90' => 0, 'due' => 0]; }
            $days = (int)floor((strtotime($today) - strtotime($x['dd'])) / 86400);
            $k = $days <= 0 ? 'current' : ($days <= 30 ? 'd30' : ($days <= 60 ? 'd60' : 'd90'));
            $by[$sid][$k] += $due; $by[$sid]['due'] += $due; $by[$sid]['n']++;
        }
        $totals = ['student' => 'Total', 'current' => 0, 'd30' => 0, 'd60' => 0, 'd90' => 0, 'due' => 0];
        foreach ($by as $x) { $rows[] = $x; foreach (['current', 'd30', 'd60', 'd90', 'due'] as $k) { $totals[$k] += $x[$k]; } }
        $note = 'Aging is counted from the invoice due date (or invoice date when no due date is set).';
        break;

    case 'supplier_payables':
        $cols = [['name', 'Supplier', 'সরবরাহকারী', 'l', 't'], ['phone', 'Phone', 'ফোন', 'l', 't'], ['last', 'Last activity', 'সর্বশেষ', 'l', 't'], ['bal', 'We owe (+) / They owe (−)', 'আমরা দেনা (+)', 'r', 'm']];
        $st = $pdo->prepare('SELECT sp.name, sp.phone, MAX(v.voucher_date) AS last, COALESCE(SUM(l.credit),0) - COALESCE(SUM(l.debit),0) AS bal FROM inv_suppliers sp
                             LEFT JOIN acc_vouchers v ON v.supplier_id=sp.id LEFT JOIN acc_voucher_lines l ON l.voucher_id=v.id AND l.account_id=? GROUP BY sp.id, sp.name, sp.phone ORDER BY sp.name');
        $st->execute([kmaAccSystemAccountId($pdo, 'supplier_payable')]); $sum = 0;
        foreach ($st->fetchAll() as $x) { $b = kmaAccCents($x['bal']); $sum += $b; $rows[] = ['name' => $x['name'], 'phone' => $x['phone'], 'last' => $x['last'] ? date('d/m/Y', strtotime($x['last'])) : '—', 'bal' => $b]; }
        $totals = ['name' => 'Total payable', 'bal' => $sum];
        break;
}

$title = $reports[$r];
if (isset($_GET['export']) && $_GET['export'] === 'csv' && $rows) {
    accReportCsv('kma_' . $r . '_' . date('Ymd') . '.csv', $cols, $rows, $totals);
}

require_once dirname(__DIR__) . '/includes/admin_header.php';
$needsRange = in_array($r, ['income_expense', 'ledger', 'cash_book', 'bank_book', 'head_summary', 'fee_collection'], true);
$needsAsOf = in_array($r, ['trial_balance', 'balance_sheet'], true);
?>
<div class="mb-5"><h1 class="text-lg font-bold text-kma-dark dark:text-white"><?php echo accTb('Accounting Reports', 'অ্যাকাউন্টিং রিপোর্ট'); ?></h1></div>
<?php echo accAccountsTabs('reports'); ?>
<div class="grid lg:grid-cols-4 gap-5">
  <div class="admin-card p-3 lg:col-span-1 h-fit acc-noprint">
    <?php foreach ($reports as $k => $rp): ?>
    <a href="<?php echo $self; ?>?r=<?php echo h($k); ?>" class="flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-semibold mb-0.5 <?php echo $k === $r ? 'bg-accent text-white' : 'text-kma-muted hover:bg-kma-bg dark:hover:bg-gray-700 hover:text-accent'; ?>">
      <i class="bi <?php echo h($rp[2]); ?>"></i> <?php echo accTb($rp[0], $rp[1]); ?></a>
    <?php endforeach; ?>
  </div>
  <div class="lg:col-span-3 space-y-4">
    <form method="GET" class="admin-card p-4 flex flex-wrap items-end gap-3 acc-noprint">
      <input type="hidden" name="r" value="<?php echo h($r); ?>"/>
      <?php if ($needsRange): ?><div><label class="form-label"><?php echo accTb('From', 'থেকে'); ?></label><input type="date" name="from" class="form-input" value="<?php echo h($from); ?>"/></div>
      <div><label class="form-label"><?php echo accTb('To', 'পর্যন্ত'); ?></label><input type="date" name="to" class="form-input" value="<?php echo h($to); ?>"/></div><?php endif; ?>
      <?php if ($needsAsOf): ?><div><label class="form-label"><?php echo accTb('As of', 'তারিখ পর্যন্ত'); ?></label><input type="date" name="as_of" class="form-input" value="<?php echo h($asOf); ?>"/></div><?php endif; ?>
      <?php if ($r === 'ledger'): $ao = []; foreach ($pdo->query('SELECT id, code, name FROM acc_accounts ORDER BY code')->fetchAll() as $a) { $ao[] = [$a['id'], $a['code'] . ' — ' . $a['name']]; } ?>
      <div class="min-w-[220px]"><label class="form-label"><?php echo accTb('Account', 'অ্যাকাউন্ট'); ?></label><select name="account_id" class="form-input"><?php echo accOptions($ao, $accountId, '— select —'); ?></select></div><?php endif; ?>
      <?php if ($r === 'head_summary'): ?><div><label class="form-label"><?php echo accTb('Head type', 'হেড ধরন'); ?></label><select name="kind" class="form-input"><?php foreach (['fee' => 'Fee', 'income' => 'Income', 'expense' => 'Expense'] as $k => $lb) { echo '<option value="' . $k . '"' . ($headKind === $k ? ' selected' : '') . '>' . $lb . '</option>'; } ?></select></div><?php endif; ?>
      <button type="submit" class="btn-primary"><i class="bi bi-funnel-fill"></i> <?php echo accTb('Run', 'দেখুন'); ?></button>
      <?php if ($rows): ?><button type="button" class="btn-outline" data-print><i class="bi bi-printer"></i> <?php echo accTb('Print', 'প্রিন্ট'); ?></button>
      <a class="btn-outline" href="<?php echo h($self . '?' . http_build_query(array_merge($_GET, ['r' => $r, 'export' => 'csv']))); ?>"><i class="bi bi-filetype-csv"></i> CSV</a><?php endif; ?>
    </form>
    <div class="admin-card overflow-hidden">
      <div class="px-5 py-3 border-b border-kma-border dark:border-gray-700 flex items-center justify-between flex-wrap gap-2">
        <h2 class="text-sm font-bold text-kma-dark dark:text-white"><?php echo accTb($title[0], $title[1]); ?>
          <span class="text-xs font-normal text-kma-muted ml-2"><?php echo $needsAsOf ? h('as of ' . date('d M Y', strtotime($asOf))) : ($needsRange ? h(date('d M Y', strtotime($from)) . ' – ' . date('d M Y', strtotime($to))) : h(date('d M Y'))); ?></span></h2>
        <?php if ($note): ?><span class="text-xs text-kma-muted"><?php echo h($note); ?></span><?php endif; ?>
      </div>
      <?php echo accReportTable($cols, $rows, $totals); ?>
    </div>
  </div>
</div>
<script src="<?php echo BASE_URL; ?>/assets/js/accounting.js"></script>
<?php require_once dirname(__DIR__) . '/includes/admin_footer.php'; ?>
