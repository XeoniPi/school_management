<?php
/**
 * KMA — admin/views/invoice.php  |  PHP 7.2
 * Printable A4 documents (two copies per page: office + party, dashed cut line).
 *   ?type=voucher&id=      receipt / payment / journal / any ledger voucher
 *   ?type=fee_invoice&id=  student fee invoice
 *   ?type=fee_payment&id=  fee money receipt
 *   ?type=inv_doc&id=      stock document (purchase, issue, sale ...)
 *   ?id=                   (legacy link) = voucher id
 */
require_once dirname(dirname(__DIR__)) . '/config/db.php';
require_once dirname(dirname(__DIR__)) . '/config/app.php';
require_once dirname(dirname(__DIR__)) . '/config/accounting.php';
requireAdminLogin();

$pdo  = getDB();
$type = isset($_GET['type']) ? $_GET['type'] : 'voucher';
if (!in_array($type, ['voucher', 'fee_invoice', 'fee_payment', 'inv_doc'], true)) { $type = 'voucher'; }
requirePermission($type === 'inv_doc' ? 'inventory' : 'accounts', 'read');
if (!kmaAccReady($pdo)) { die('Accounting module is not installed.'); }
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$studentName = "COALESCE(NULLIF(s.student_name_en,''), s.student_name_bn)";
$doc = ['title' => '', 'no' => '', 'date' => '', 'rows' => [], 'amount_label' => 'Amount', 'amount' => '', 'back' => '/admin/views/accounts.php', 'void' => false];
$M = function ($c) { return '৳ ' . kmaAccFmt($c); };

if ($type === 'voucher') {
    $st = $pdo->prepare("SELECT v.*, COALESCE($studentName, f.name_bn, sp.name, v.party_name) AS party FROM acc_vouchers v LEFT JOIN admissions s ON s.id=v.student_id
        LEFT JOIN faculty f ON f.id=v.faculty_id LEFT JOIN inv_suppliers sp ON sp.id=v.supplier_id WHERE v.id=?");
    $st->execute([$id]); $v = $st->fetch();
    if (!$v) { die('Voucher not found.'); }
    $ls = $pdo->prepare('SELECT l.*, a.name AS aname, a.cash_type FROM acc_voucher_lines l JOIN acc_accounts a ON a.id=l.account_id WHERE l.voucher_id=? ORDER BY l.line_no');
    $ls->execute([$id]); $lines = $ls->fetchAll();
    $isIn = $v['voucher_type'] === 'receipt'; $isOut = $v['voucher_type'] === 'payment';
    $doc['title'] = $isIn ? 'Money Receipt' : ($isOut ? 'Payment Voucher' : 'Voucher');
    $doc['no'] = $v['voucher_no']; $doc['date'] = $v['voucher_date']; $doc['void'] = $v['status'] === 'reversed';
    $doc['rows'][] = ['Type', ucwords(str_replace('_', ' ', $v['voucher_type']))];
    if ($isIn || $isOut) {
        $hl = ''; $cash = '';
        foreach ($lines as $l) { if ($l['head_name']) { $hl = $l['head_name']; } if ($l['cash_type']) { $cash = $l['aname']; } }
        $doc['rows'][] = ['Category', $hl];
        $doc['rows'][] = [$isIn ? 'Received From' : 'Paid To', $v['party'] ?: '—'];
        $doc['rows'][] = ['Payment Method', $cash];
    } else {
        if ($v['party']) { $doc['rows'][] = ['Party', $v['party']]; }
        foreach ($lines as $l) { $doc['rows'][] = [$l['aname'], (kmaAccCents($l['debit']) ? 'Dr ' . kmaAccFmtDb($l['debit']) : 'Cr ' . kmaAccFmtDb($l['credit']))]; }
    }
    if ($v['reference_no']) { $doc['rows'][] = ['Reference', $v['reference_no']]; }
    if ($v['narration']) { $doc['rows'][] = ['Remark', $v['narration']]; }
    $doc['amount'] = '৳ ' . kmaAccFmtDb($v['total_amount']);
} elseif ($type === 'fee_invoice') {
    $st = $pdo->prepare("SELECT i.*, $studentName AS sname, s.app_no, c.class_name FROM fee_invoices i JOIN admissions s ON s.id=i.student_id LEFT JOIN classes c ON c.id=s.apply_class_id WHERE i.id=?");
    $st->execute([$id]); $i = $st->fetch();
    if (!$i) { die('Invoice not found.'); }
    $it = $pdo->prepare('SELECT head_name, description, amount FROM fee_invoice_items WHERE invoice_id=? ORDER BY id'); $it->execute([$id]);
    $paid = kmaAccInvoicePaid($pdo, $id); $total = kmaAccCents($i['total']);
    $doc['title'] = 'Fee Invoice'; $doc['no'] = $i['invoice_no']; $doc['date'] = $i['invoice_date']; $doc['void'] = $i['status'] === 'cancelled'; $doc['back'] = '/admin/views/accounts-fees.php';
    $doc['rows'][] = ['Student', $i['sname'] . ' (' . $i['app_no'] . ')']; $doc['rows'][] = ['Class', $i['class_name']];
    if ($i['period_label']) { $doc['rows'][] = ['Period', $i['period_label']]; }
    if ($i['due_date']) { $doc['rows'][] = ['Due Date', date('d M Y', strtotime($i['due_date']))]; }
    foreach ($it->fetchAll() as $x) { $doc['rows'][] = [$x['head_name'], '৳ ' . kmaAccFmtDb($x['amount'])]; }
    if (kmaAccCents($i['discount'])) { $doc['rows'][] = ['Discount / Waiver', '− ৳ ' . kmaAccFmtDb($i['discount'])]; }
    $doc['rows'][] = ['Paid So Far', $M($paid)]; $doc['rows'][] = ['Balance Due', $M($i['status'] === 'open' ? $total - $paid : 0)];
    $doc['amount_label'] = 'Invoice Total'; $doc['amount'] = '৳ ' . kmaAccFmtDb($i['total']);
} elseif ($type === 'fee_payment') {
    $st = $pdo->prepare("SELECT p.*, $studentName AS sname, s.app_no, c.class_name, a.name AS aname FROM fee_payments p JOIN admissions s ON s.id=p.student_id LEFT JOIN classes c ON c.id=s.apply_class_id JOIN acc_accounts a ON a.id=p.account_id WHERE p.id=?");
    $st->execute([$id]); $p = $st->fetch();
    if (!$p) { die('Receipt not found.'); }
    $al = $pdo->prepare('SELECT a.amount, i.invoice_no, i.period_label FROM fee_payment_allocations a JOIN fee_invoices i ON i.id=a.invoice_id WHERE a.payment_id=? ORDER BY i.invoice_date, i.id'); $al->execute([$id]);
    $doc['title'] = 'Fee Money Receipt'; $doc['no'] = $p['receipt_no']; $doc['date'] = $p['payment_date']; $doc['void'] = $p['status'] === 'reversed'; $doc['back'] = '/admin/views/accounts-fees.php?action=payments';
    $doc['rows'][] = ['Received From', $p['sname'] . ' (' . $p['app_no'] . ')']; $doc['rows'][] = ['Class', $p['class_name']];
    foreach ($al->fetchAll() as $x) { $doc['rows'][] = ['Against ' . $x['invoice_no'] . ($x['period_label'] ? ' (' . $x['period_label'] . ')' : ''), '৳ ' . kmaAccFmtDb($x['amount'])]; }
    $doc['rows'][] = ['Payment Method', $p['aname']]; if ($p['reference_no']) { $doc['rows'][] = ['Reference', $p['reference_no']]; }
    $doc['amount_label'] = 'Amount Received'; $doc['amount'] = '৳ ' . kmaAccFmtDb($p['amount']);
} else {
    $st = $pdo->prepare("SELECT d.*, sp.name AS sname, COALESCE(NULLIF(s.student_name_en,''), s.student_name_bn) AS stn FROM inv_documents d LEFT JOIN inv_suppliers sp ON sp.id=d.supplier_id LEFT JOIN admissions s ON s.id=d.student_id WHERE d.id=?");
    $st->execute([$id]); $d = $st->fetch();
    if (!$d) { die('Document not found.'); }
    $it = $pdo->prepare('SELECT x.qty, x.unit_cost, x.line_total, x.sale_total, i.name, i.unit FROM inv_document_items x JOIN inv_items i ON i.id=x.item_id WHERE x.doc_id=? ORDER BY x.id'); $it->execute([$id]);
    $doc['title'] = ucwords(str_replace('_', ' ', $d['doc_type'])); $doc['no'] = $d['doc_no']; $doc['date'] = $d['doc_date']; $doc['void'] = $d['status'] === 'reversed'; $doc['back'] = '/admin/views/inventory-docs.php';
    if ($d['sname']) { $doc['rows'][] = ['Supplier', $d['sname']]; } if ($d['stn']) { $doc['rows'][] = ['Student', $d['stn']]; } elseif ($d['party_name']) { $doc['rows'][] = ['Party', $d['party_name']]; }
    foreach ($it->fetchAll() as $x) { $doc['rows'][] = [$x['name'] . ' × ' . kmaAccFmtQty($x['qty']) . ' ' . $x['unit'], '৳ ' . kmaAccFmtDb($d['doc_type'] === 'sale' ? $x['sale_total'] : $x['line_total'])]; }
    if ($d['reference_no']) { $doc['rows'][] = ['Reference', $d['reference_no']]; } if ($d['reason']) { $doc['rows'][] = ['Remark', $d['reason']]; }
    $doc['amount_label'] = $d['doc_type'] === 'sale' ? 'Sale Total' : 'Total Value'; $doc['amount'] = '৳ ' . kmaAccFmtDb($d['doc_type'] === 'sale' ? $d['paid_amount'] : $d['total_amount']);
    $doc['back'] = '/admin/views/inventory-docs.php?action=view&id=' . $id;
}

$site      = getSiteSettings();
$schoolBn  = isset($site['school_name_bn']) ? $site['school_name_bn'] : 'খলিলুল্লাহ মেমোরিয়াল একাডেমি';
$schoolEn  = isset($site['school_name_en']) ? $site['school_name_en'] : 'Khalilullah Memorial Academy';
$phone     = isset($site['school_phone'])   ? $site['school_phone']   : '+880 1866-751015';
$email     = isset($site['school_email'])   ? $site['school_email']   : 'info@kma.edu.bd';
$address   = isset($site['school_address']) ? $site['school_address'] : '';
$website   = 'kma.edu.bd';

function renderInvoiceCopy($copyLabel, $doc, $schoolBn, $schoolEn, $phone, $email, $address, $website)
{
    ?>
    <div class="inv-copy">
      <div class="inv-head">
        <div class="inv-brand">
          <?php $invLogo = kmaUploadedLogoUrl(); ?>
          <?php if ($invLogo !== ''): ?>
          <img src="<?php echo h($invLogo); ?>" alt="Logo" class="inv-logo-img">
          <?php else: ?>
          <div class="inv-logo">KMA</div>
          <?php endif; ?>
          <div>
            <div class="inv-school-bn"><?php echo h($schoolBn); ?></div>
            <div class="inv-school-en"><?php echo h($schoolEn); ?></div>
            <div class="inv-contact">
              <?php if ($address): ?><span><i class="bi bi-geo-alt-fill"></i> <?php echo h($address); ?></span><?php endif; ?>
              <span><i class="bi bi-telephone-fill"></i> <?php echo h($phone); ?></span>
              <span><i class="bi bi-envelope-fill"></i> <?php echo h($email); ?></span>
              <span><i class="bi bi-globe2"></i> <?php echo h($website); ?></span>
            </div>
          </div>
        </div>
        <div class="inv-meta">
          <div class="inv-copy-tag"><?php echo h($copyLabel); ?></div>
          <div class="inv-no"><?php echo h($doc['title']); ?>: <?php echo h($doc['no']); ?></div>
          <div class="inv-date">Date: <?php echo date('d M Y', strtotime($doc['date'])); ?></div>
          <?php if ($doc['void']): ?><div class="inv-copy-tag">VOID / REVERSED</div><?php endif; ?>
        </div>
      </div>

      <table class="inv-table">
        <?php foreach ($doc['rows'] as $r): ?>
        <tr><th><?php echo h($r[0]); ?></th><td><?php echo h($r[1]); ?></td></tr>
        <?php endforeach; ?>
        <tr class="inv-amount-row"><th><?php echo h($doc['amount_label']); ?></th><td><?php echo h($doc['amount']); ?></td></tr>
      </table>

      <div class="inv-sign-row">
        <div class="inv-sign"><div class="inv-sign-line"></div>Received/Paid by</div>
        <div class="inv-sign"><div class="inv-sign-line"></div>Authorized Signature</div>
      </div>

      <p class="inv-note">
        <i class="bi bi-info-circle-fill"></i>
        এটি একটি কম্পিউটার-জেনারেটেড ইনভয়েস, তাই কোনো স্বাক্ষরের প্রয়োজন নেই। এই ইনভয়েসে কোনো সমস্যা থাকলে অনুগ্রহ করে <strong>৭ (সাত) দিনের মধ্যে</strong> অফিসে যোগাযোগ করুন। এই সময়ের পর কোনো অভিযোগ গ্রহণযোগ্য হবে না।
      </p>
    </div>
    <?php
}

$pageTitle = $doc['title'] . ' ' . $doc['no'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<title><?php echo h($pageTitle); ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=Hind+Siliguri:wght@400;600;700&display=swap" rel="stylesheet"/>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"/>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/invoice.css"/>
</head>
<body>

<div class="inv-toolbar no-print">
  <button type="button" data-print><i class="bi bi-printer-fill"></i> Print</button>
  <a href="<?php echo BASE_URL . h($doc['back']); ?>"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<div class="inv-page">
  <?php renderInvoiceCopy('OFFICE COPY', $doc, $schoolBn, $schoolEn, $phone, $email, $address, $website); ?>

  <div class="inv-cut-line"><span><i class="bi bi-scissors"></i> cut here</span></div>

  <?php renderInvoiceCopy('CUSTOMER COPY', $doc, $schoolBn, $schoolEn, $phone, $email, $address, $website); ?>
</div>

<script>document.addEventListener('click',function(e){if(e.target.closest&&e.target.closest('[data-print]')){window.print();}});</script>
</body>
</html>
