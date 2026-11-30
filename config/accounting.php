<?php
/**
 * KMA — config/accounting.php  |  PHP 7.2
 * Centralised accounting engine. EVERY financial write in the app goes
 * through the functions below — no page does its own arithmetic.
 *
 * Rules (documented in database/ACCOUNTING_MODULE.md):
 *  - Money is handled as INTEGER paisa (cents) in PHP, stored as DECIMAL(14,2).
 *  - Posted vouchers are immutable; corrections are reversal vouchers.
 *  - A voucher must have debit == credit; all writes are in one DB transaction.
 *  - Rounding: half-up to 2 decimals, applied once per line.
 * Functions take $pdo and $userId explicitly (no hidden globals) so they can
 * be unit-tested from the CLI.
 */

class KmaAccException extends Exception {}

/* ═════════════ Money / number helpers ═════════════ */

function kmaAccBnDigits($s)
{
    return strtr((string)$s, [
        '০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9',
    ]);
}

/** "1,234.50" -> 123450. Returns null when invalid / zero(unless allowed) / too large. */
function kmaAccParseMoney($s, $allowZero = false)
{
    $s = str_replace(',', '', trim(kmaAccBnDigits($s)));
    if (!preg_match('/^(\d{1,7})(?:\.(\d{1,2}))?$/', $s, $m)) { return null; }
    $frac = isset($m[2]) ? str_pad($m[2], 2, '0') : '00';
    $c = ((int)$m[1]) * 100 + (int)$frac;
    if ($c <= 0 && !$allowZero) { return null; }
    return $c;
}

/** "12.5" -> 12500 (milli-units). Max 99,999.999. */
function kmaAccParseQty($s, $allowZero = false)
{
    $s = str_replace(',', '', trim(kmaAccBnDigits($s)));
    if (!preg_match('/^(\d{1,5})(?:\.(\d{1,3}))?$/', $s, $m)) { return null; }
    $frac = isset($m[2]) ? str_pad($m[2], 3, '0') : '000';
    $q = ((int)$m[1]) * 1000 + (int)$frac;
    if ($q <= 0 && !$allowZero) { return null; }
    return $q;
}

/** DB decimal string ("-12.50") -> scaled integer. */
function kmaAccScaled($s, $scale)
{
    $s = trim((string)$s);
    if (!preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', $s, $m)) { return 0; }
    $frac = isset($m[3]) ? substr(str_pad($m[3], $scale, '0'), 0, $scale) : str_repeat('0', $scale);
    $v = ((int)$m[2]) * (int)pow(10, $scale) + (int)$frac;
    return $m[1] === '-' ? -$v : $v;
}
function kmaAccCents($s) { return kmaAccScaled($s, 2); }
function kmaAccMilli($s) { return kmaAccScaled($s, 3); }

function kmaAccDec($cents)
{
    $neg = $cents < 0; $c = abs((int)$cents);
    return ($neg ? '-' : '') . intdiv($c, 100) . '.' . str_pad((string)($c % 100), 2, '0', STR_PAD_LEFT);
}
function kmaAccDecQty($milli)
{
    $neg = $milli < 0; $q = abs((int)$milli);
    return ($neg ? '-' : '') . intdiv($q, 1000) . '.' . str_pad((string)($q % 1000), 3, '0', STR_PAD_LEFT);
}
/** Display: cents -> "1,234.50" */
function kmaAccFmt($cents) { return number_format(((int)$cents) / 100, 2); }
/** Display: DB decimal string -> "1,234.50" */
function kmaAccFmtDb($s) { return number_format(kmaAccCents($s) / 100, 2); }
/** Display quantity: strips needless zeros. */
function kmaAccFmtQty($dbOrMilli, $isMilli = false)
{
    $m = $isMilli ? (int)$dbOrMilli : kmaAccMilli($dbOrMilli);
    $s = rtrim(rtrim(kmaAccDecQty($m), '0'), '.');
    return $s === '' || $s === '-' ? '0' : $s;
}
/** qty(milli) * unit(cents) / 1000, rounded half-up -> cents. */
function kmaAccMulQtyCents($qtyMilli, $unitCents)
{
    return intdiv($qtyMilli * $unitCents + 500, 1000);
}

function kmaAccValidDate($s)
{
    $s = trim((string)$s);
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m)) { return false; }
    if (!checkdate((int)$m[2], (int)$m[3], (int)$m[1])) { return false; }
    return $s >= '2000-01-01' && $s <= date('Y-m-d', strtotime('+366 days'));
}

function kmaAccCleanText($s, $max)
{
    $s = trim(strip_tags((string)$s));
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);
    return mb_substr($s, 0, $max);
}

/* ═════════════ Infrastructure ═════════════ */

function kmaAccTransaction(PDO $pdo, $fn)
{
    if ($pdo->inTransaction()) { return $fn(); }
    $pdo->beginTransaction();
    try {
        $r = $fn();
        $pdo->commit();
        return $r;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $e;
    }
}

function kmaAccReady(PDO $pdo)
{
    try {
        $pdo->query('SELECT 1 FROM acc_vouchers LIMIT 1');
        $pdo->query('SELECT 1 FROM inv_items LIMIT 1');
        return true;
    } catch (Exception $e) { return false; }
}

function kmaAccAudit(PDO $pdo, $userId, $action, $entityType, $entityId, array $details = [])
{
    $ip = isset($_SERVER['REMOTE_ADDR']) ? substr($_SERVER['REMOTE_ADDR'], 0, 45) : 'cli';
    $pdo->prepare('INSERT INTO acc_audit_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (?,?,?,?,?,?)')
        ->execute([$userId ?: null, $action, $entityType, $entityId, json_encode($details, JSON_UNESCAPED_UNICODE), $ip]);
}

/** Next document number, e.g. FEE-2026-00007. Must run inside a transaction (row lock). */
function kmaAccNextNo(PDO $pdo, $key, $prefix, $pad = 5)
{
    $year = (int)date('Y');
    $pdo->prepare('INSERT INTO acc_sequences (seq_key, seq_year, last_no) VALUES (?,?,1)
                   ON DUPLICATE KEY UPDATE last_no = last_no + 1')->execute([$key, $year]);
    $st = $pdo->prepare('SELECT last_no FROM acc_sequences WHERE seq_key=? AND seq_year=?');
    $st->execute([$key, $year]);
    return $prefix . '-' . $year . '-' . str_pad((string)(int)$st->fetchColumn(), $pad, '0', STR_PAD_LEFT);
}

function kmaAccSetting(PDO $pdo, $key, $default = '')
{
    $st = $pdo->prepare('SELECT value FROM acc_settings WHERE key_name=?');
    $st->execute([$key]);
    $v = $st->fetchColumn();
    return ($v === false || $v === null) ? $default : $v;
}
function kmaAccSetSetting(PDO $pdo, $key, $value)
{
    $pdo->prepare('INSERT INTO acc_settings (key_name, value) VALUES (?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)')
        ->execute([$key, $value]);
}
function kmaAccAssertDateOpen(PDO $pdo, $date)
{
    if (!kmaAccValidDate($date)) { throw new KmaAccException('Invalid date.'); }
    $lock = kmaAccSetting($pdo, 'lock_date', '');
    if ($lock !== '' && $date <= $lock) {
        throw new KmaAccException('The books are closed up to ' . $lock . '. Posting on or before that date is not allowed.');
    }
}

/* ═════════════ Lookups ═════════════ */

function kmaAccAccount(PDO $pdo, $id)
{
    $st = $pdo->prepare('SELECT a.*, g.nature, g.name AS group_name FROM acc_accounts a JOIN acc_groups g ON g.id=a.group_id WHERE a.id=?');
    $st->execute([(int)$id]);
    return $st->fetch();
}
function kmaAccSystemAccountId(PDO $pdo, $key)
{
    $st = $pdo->prepare('SELECT id FROM acc_accounts WHERE system_key=? AND is_active=1');
    $st->execute([$key]);
    $id = $st->fetchColumn();
    if (!$id) { throw new KmaAccException('System account "' . $key . '" is missing or disabled.'); }
    return (int)$id;
}
function kmaAccHead(PDO $pdo, $id)
{
    $st = $pdo->prepare('SELECT h.*, a.name AS account_name, a.is_active AS account_active FROM acc_heads h JOIN acc_accounts a ON a.id=h.account_id WHERE h.id=?');
    $st->execute([(int)$id]);
    return $st->fetch();
}
/** Active heads of given kinds for form selectors (disabled never offered for NEW entries). */
function kmaAccActiveHeads(PDO $pdo, array $kinds)
{
    $in = implode(',', array_fill(0, count($kinds), '?'));
    $st = $pdo->prepare("SELECT h.id, h.code, h.name, h.head_kind FROM acc_heads h JOIN acc_accounts a ON a.id=h.account_id
                         WHERE h.is_active=1 AND a.is_active=1 AND h.head_kind IN ($in) ORDER BY h.head_kind, h.name");
    $st->execute($kinds);
    return $st->fetchAll();
}
/** Active cash/bank/mobile accounts for payment-method selectors. */
function kmaAccCashAccounts(PDO $pdo, $activeOnly = true)
{
    $sql = 'SELECT id, code, name, cash_type, is_active FROM acc_accounts WHERE cash_type IS NOT NULL'
         . ($activeOnly ? ' AND is_active=1' : '') . ' ORDER BY cash_type, name';
    return $pdo->query($sql)->fetchAll();
}
function kmaAccAssertCashAccount(PDO $pdo, $accountId)
{
    $a = kmaAccAccount($pdo, $accountId);
    if (!$a || !$a['cash_type'] || !$a['is_active']) { throw new KmaAccException('Select a valid cash / bank account.'); }
    return $a;
}
function kmaAccAssertStudent(PDO $pdo, $studentId)
{
    $st = $pdo->prepare("SELECT id, student_name_bn, app_no, status FROM admissions WHERE id=?");
    $st->execute([(int)$studentId]);
    $s = $st->fetch();
    if (!$s || $s['status'] !== 'enrolled') { throw new KmaAccException('Select an enrolled student.'); }
    return $s;
}
function kmaAccAssertFaculty(PDO $pdo, $facultyId)
{
    $st = $pdo->prepare('SELECT id, name_bn, is_active FROM faculty WHERE id=?');
    $st->execute([(int)$facultyId]);
    $f = $st->fetch();
    if (!$f || !$f['is_active']) { throw new KmaAccException('Select an active faculty / staff member.'); }
    return $f;
}

/** Does a student/faculty/supplier have any financial records? (blocks deletion elsewhere) */
function kmaAccPartyHasRecords(PDO $pdo, $type, $id)
{
    $col = $type === 'student' ? 'student_id' : ($type === 'faculty' ? 'faculty_id' : 'supplier_id');
    try {
        $st = $pdo->prepare("SELECT COUNT(*) FROM acc_vouchers WHERE $col=?");
        $st->execute([(int)$id]);
        if ((int)$st->fetchColumn() > 0) { return true; }
        if ($type === 'student') {
            $st = $pdo->prepare('SELECT COUNT(*) FROM fee_invoices WHERE student_id=?');
            $st->execute([(int)$id]);
            if ((int)$st->fetchColumn() > 0) { return true; }
        }
    } catch (Exception $e) { return false; }
    return false;
}

/* ═════════════ Core posting ═════════════ */

function kmaAccVoucherPrefix($type)
{
    $map = [
        'receipt'=>'RV','payment'=>'PV','journal'=>'JV','fee_invoice'=>'FV','fee_payment'=>'FR',
        'purchase'=>'PUV','purchase_payment'=>'SPV','purchase_return'=>'PRV','stock_issue'=>'SIV',
        'stock_sale'=>'SSV','stock_adjust'=>'SAV','opening_stock'=>'OSV','reversal'=>'REV',
    ];
    if (!isset($map[$type])) { throw new KmaAccException('Unknown voucher type.'); }
    return $map[$type];
}

/**
 * Post one balanced voucher. $lines: [account_id, head_id|null, debit(cents), credit(cents), narration]
 * Must be called inside a transaction. Returns voucher id.
 */
function kmaAccPostVoucher(PDO $pdo, array $v, array $lines, $userId)
{
    if (!$pdo->inTransaction()) { throw new KmaAccException('Internal error: posting requires a transaction.'); }
    $type = isset($v['type']) ? $v['type'] : '';
    $date = isset($v['date']) ? $v['date'] : '';
    $isReversal = $type === 'reversal';
    if (!$isReversal) { kmaAccAssertDateOpen($pdo, $date); } elseif (!kmaAccValidDate($date)) { throw new KmaAccException('Invalid date.'); }

    if (count($lines) < 2) { throw new KmaAccException('A voucher needs at least two lines.'); }
    if (count($lines) > 200) { throw new KmaAccException('Too many voucher lines.'); }

    $sumD = 0; $sumC = 0; $clean = [];
    $accIds = [];
    foreach ($lines as $l) { $accIds[(int)$l['account_id']] = true; }
    $in = implode(',', array_fill(0, count($accIds), '?'));
    $st = $pdo->prepare("SELECT id, is_active FROM acc_accounts WHERE id IN ($in)");
    $st->execute(array_keys($accIds));
    $accOk = [];
    foreach ($st->fetchAll() as $r) { $accOk[(int)$r['id']] = (int)$r['is_active']; }

    foreach ($lines as $l) {
        $aid = (int)$l['account_id'];
        $d = (int)$l['debit']; $c = (int)$l['credit'];
        if (!isset($accOk[$aid])) { throw new KmaAccException('A ledger account in this voucher does not exist.'); }
        if (!$accOk[$aid] && !$isReversal) { throw new KmaAccException('A ledger account in this voucher is disabled.'); }
        if ($d < 0 || $c < 0 || ($d > 0 && $c > 0) || ($d === 0 && $c === 0)) {
            throw new KmaAccException('Each line must have either a debit or a credit amount.');
        }
        $headId = !empty($l['head_id']) ? (int)$l['head_id'] : null;
        $headName = null;
        if ($headId) {
            $h = kmaAccHead($pdo, $headId);
            if (!$h) { throw new KmaAccException('A head in this voucher does not exist.'); }
            $headName = $h['name'];
        }
        $sumD += $d; $sumC += $c;
        $clean[] = [$aid, $headId, $headName, $d, $c, isset($l['narration']) ? kmaAccCleanText($l['narration'], 255) : null];
    }
    if ($sumD !== $sumC || $sumD <= 0) {
        throw new KmaAccException('Voucher is not balanced (debit ' . kmaAccFmt($sumD) . ' ≠ credit ' . kmaAccFmt($sumC) . ').');
    }

    $no = kmaAccNextNo($pdo, 'v_' . $type, kmaAccVoucherPrefix($type));
    $pdo->prepare(
        'INSERT INTO acc_vouchers (voucher_no, voucher_type, voucher_date, narration, reference_no, party_type, student_id, faculty_id,
                                   supplier_id, party_name, total_amount, status, reverses_voucher_id, source_type, source_id, created_by)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    )->execute([
        $no, $type, $date,
        isset($v['narration']) ? kmaAccCleanText($v['narration'], 255) : null,
        isset($v['reference_no']) ? kmaAccCleanText($v['reference_no'], 60) : null,
        isset($v['party_type']) ? $v['party_type'] : 'other',
        !empty($v['student_id']) ? (int)$v['student_id'] : null,
        !empty($v['faculty_id']) ? (int)$v['faculty_id'] : null,
        !empty($v['supplier_id']) ? (int)$v['supplier_id'] : null,
        isset($v['party_name']) ? kmaAccCleanText($v['party_name'], 150) : null,
        kmaAccDec($sumD), 'posted',
        !empty($v['reverses_voucher_id']) ? (int)$v['reverses_voucher_id'] : null,
        isset($v['source_type']) ? $v['source_type'] : null,
        !empty($v['source_id']) ? (int)$v['source_id'] : null,
        (int)$userId,
    ]);
    $vid = (int)$pdo->lastInsertId();

    $ins = $pdo->prepare('INSERT INTO acc_voucher_lines (voucher_id, line_no, account_id, head_id, head_name, debit, credit, narration) VALUES (?,?,?,?,?,?,?,?)');
    $n = 1;
    foreach ($clean as $c) {
        $ins->execute([$vid, $n++, $c[0], $c[1], $c[2], kmaAccDec($c[3]), kmaAccDec($c[4]), $c[5]]);
    }

    /* Post-write verification straight from the database */
    $chk = $pdo->prepare('SELECT COALESCE(SUM(debit),0), COALESCE(SUM(credit),0) FROM acc_voucher_lines WHERE voucher_id=?');
    $chk->execute([$vid]);
    $row = $chk->fetch(PDO::FETCH_NUM);
    if (kmaAccCents($row[0]) !== kmaAccCents($row[1]) || kmaAccCents($row[0]) !== $sumD) {
        throw new KmaAccException('Ledger verification failed; nothing was saved.');
    }
    kmaAccAudit($pdo, $userId, 'post', 'voucher', $vid, ['no' => $no, 'type' => $type, 'amount' => kmaAccDec($sumD)]);
    return $vid;
}

/**
 * Reverse a posted voucher with an exact mirror voucher.
 * Vouchers owned by a business document (fee invoice/payment, stock doc) can only be
 * reversed through that document's own function ($allowSourced = true there).
 */
function kmaAccReverseVoucher(PDO $pdo, $voucherId, $reason, $userId, $allowSourced = false)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $voucherId, $reason, $userId, $allowSourced) {
        $st = $pdo->prepare('SELECT * FROM acc_vouchers WHERE id=? FOR UPDATE');
        $st->execute([(int)$voucherId]);
        $v = $st->fetch();
        if (!$v) { throw new KmaAccException('Voucher not found.'); }
        if ($v['status'] !== 'posted' || $v['voucher_type'] === 'reversal' || $v['reverses_voucher_id']) {
            throw new KmaAccException('This voucher cannot be reversed (already reversed or is itself a reversal).');
        }
        if (!$allowSourced && in_array($v['source_type'], ['fee_invoice', 'fee_payment', 'inv_doc'], true)) {
            throw new KmaAccException('This voucher belongs to a fee / stock document. Reverse it from that document.');
        }
        $reason = kmaAccCleanText($reason, 150);
        if ($reason === '') { throw new KmaAccException('A reason is required for reversal.'); }
        $today = date('Y-m-d');
        kmaAccAssertDateOpen($pdo, $today);

        $ls = $pdo->prepare('SELECT account_id, head_id, debit, credit, narration FROM acc_voucher_lines WHERE voucher_id=? ORDER BY line_no');
        $ls->execute([(int)$voucherId]);
        $lines = [];
        foreach ($ls->fetchAll() as $l) {
            $lines[] = ['account_id' => $l['account_id'], 'head_id' => $l['head_id'],
                        'debit' => kmaAccCents($l['credit']), 'credit' => kmaAccCents($l['debit']), 'narration' => $l['narration']];
        }
        $rid = kmaAccPostVoucher($pdo, [
            'type' => 'reversal', 'date' => $today,
            'narration' => 'Reversal of ' . $v['voucher_no'] . ': ' . $reason,
            'party_type' => $v['party_type'], 'student_id' => $v['student_id'], 'faculty_id' => $v['faculty_id'],
            'supplier_id' => $v['supplier_id'], 'party_name' => $v['party_name'],
            'reverses_voucher_id' => $v['id'], 'source_type' => 'reversal', 'source_id' => $v['id'],
        ], $lines, $userId);
        $pdo->prepare("UPDATE acc_vouchers SET status='reversed', reversed_by_voucher_id=? WHERE id=?")->execute([$rid, $v['id']]);
        kmaAccAudit($pdo, $userId, 'reverse', 'voucher', (int)$v['id'], ['reversal_id' => $rid, 'reason' => $reason]);
        return $rid;
    });
}

/** Descriptive-only edit of a posted voucher. */
function kmaAccUpdateVoucherNotes(PDO $pdo, $voucherId, $narration, $reference, $userId)
{
    $pdo->prepare('UPDATE acc_vouchers SET narration=?, reference_no=? WHERE id=?')
        ->execute([kmaAccCleanText($narration, 255), kmaAccCleanText($reference, 60), (int)$voucherId]);
    kmaAccAudit($pdo, $userId, 'edit_notes', 'voucher', (int)$voucherId, []);
}

/* ═════════════ Receipts, payments, journals ═════════════ */

/** kind: 'income' (money in) or 'expense' (money out). $in amounts in cents. */
function kmaAccPostSimple(PDO $pdo, $kind, array $in, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $kind, $in, $userId) {
        if (!in_array($kind, ['income', 'expense'], true)) { throw new KmaAccException('Invalid type.'); }
        $amount = (int)$in['amount'];
        if ($amount <= 0) { throw new KmaAccException('Amount must be greater than zero.'); }
        $h = kmaAccHead($pdo, $in['head_id']);
        if (!$h || !$h['is_active'] || !$h['account_active']) { throw new KmaAccException('Select an active head.'); }
        $kindOk = $kind === 'income' ? in_array($h['head_kind'], ['fee', 'income'], true) : $h['head_kind'] === 'expense';
        if (!$kindOk) { throw new KmaAccException('This head cannot be used for ' . $kind . '.'); }
        $cash = kmaAccAssertCashAccount($pdo, $in['account_id']);

        $partyType = isset($in['party_type']) ? $in['party_type'] : 'other';
        $v = ['type' => $kind === 'income' ? 'receipt' : 'payment', 'date' => $in['date'],
              'narration' => isset($in['narration']) ? $in['narration'] : '',
              'reference_no' => isset($in['reference_no']) ? $in['reference_no'] : '', 'party_type' => 'other',
              'source_type' => 'voucher'];
        if ($partyType === 'student') {
            kmaAccAssertStudent($pdo, $in['student_id']); $v['party_type'] = 'student'; $v['student_id'] = (int)$in['student_id'];
        } elseif ($partyType === 'faculty') {
            kmaAccAssertFaculty($pdo, $in['faculty_id']); $v['party_type'] = 'faculty'; $v['faculty_id'] = (int)$in['faculty_id'];
        } else {
            $v['party_name'] = isset($in['party_name']) ? $in['party_name'] : '';
        }
        $headLine = ['account_id' => $h['account_id'], 'head_id' => $h['id']];
        $cashLine = ['account_id' => $cash['id'], 'head_id' => null];
        if ($kind === 'income') {
            $cashLine['debit'] = $amount; $cashLine['credit'] = 0; $headLine['debit'] = 0; $headLine['credit'] = $amount;
        } else {
            $headLine['debit'] = $amount; $headLine['credit'] = 0; $cashLine['debit'] = 0; $cashLine['credit'] = $amount;
        }
        return kmaAccPostVoucher($pdo, $v, [$cashLine, $headLine], $userId);
    });
}

/** Manual journal. Control accounts (receivable/payable/inventory) are blocked — they are fed by their modules. */
function kmaAccPostJournal(PDO $pdo, $date, $narration, $reference, array $lines, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $date, $narration, $reference, $lines, $userId) {
        $clean = [];
        foreach ($lines as $l) {
            $a = kmaAccAccount($pdo, $l['account_id']);
            if (!$a || !$a['is_active']) { throw new KmaAccException('Select valid ledger accounts.'); }
            if ($a['is_control']) {
                throw new KmaAccException('"' . $a['name'] . '" is a control account and cannot be posted manually.');
            }
            $clean[] = ['account_id' => $a['id'], 'head_id' => null, 'debit' => (int)$l['debit'], 'credit' => (int)$l['credit'], 'narration' => isset($l['narration']) ? $l['narration'] : ''];
        }
        return kmaAccPostVoucher($pdo, ['type' => 'journal', 'date' => $date, 'narration' => $narration,
            'reference_no' => $reference, 'source_type' => 'voucher'], $clean, $userId);
    });
}

/* ═════════════ Student fees ═════════════ */

/** Paid so far for one invoice (posted payments only), in cents. */
function kmaAccInvoicePaid(PDO $pdo, $invoiceId)
{
    $st = $pdo->prepare("SELECT COALESCE(SUM(a.amount),0) FROM fee_payment_allocations a JOIN fee_payments p ON p.id=a.payment_id
                         WHERE a.invoice_id=? AND p.status='posted'");
    $st->execute([(int)$invoiceId]);
    return kmaAccCents($st->fetchColumn());
}

/**
 * $in: student_id, invoice_date, due_date|'', period_label, items[[head_id, amount(cents), description]],
 *      discount(cents), remark, idem(32 hex)
 * Returns ['id'=>, 'duplicate'=>bool]
 */
function kmaAccCreateFeeInvoice(PDO $pdo, array $in, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $in, $userId) {
        $idem = isset($in['idem']) && preg_match('/^[a-f0-9]{32}$/', $in['idem']) ? $in['idem'] : null;
        if ($idem) {
            $st = $pdo->prepare('SELECT id FROM fee_invoices WHERE idempotency_key=?');
            $st->execute([$idem]);
            if ($ex = $st->fetchColumn()) { return ['id' => (int)$ex, 'duplicate' => true]; }
        }
        $student = kmaAccAssertStudent($pdo, $in['student_id']);
        if (!kmaAccValidDate($in['invoice_date'])) { throw new KmaAccException('Invalid invoice date.'); }
        kmaAccAssertDateOpen($pdo, $in['invoice_date']);
        $due = isset($in['due_date']) ? trim($in['due_date']) : '';
        if ($due !== '') {
            if (!kmaAccValidDate($due)) { throw new KmaAccException('Invalid due date.'); }
            if ($due < $in['invoice_date']) { throw new KmaAccException('Due date cannot be before the invoice date.'); }
        }
        $items = isset($in['items']) ? $in['items'] : [];
        if (count($items) < 1) { throw new KmaAccException('Add at least one fee item.'); }
        if (count($items) > 30) { throw new KmaAccException('Too many fee items.'); }
        $period = kmaAccCleanText(isset($in['period_label']) ? $in['period_label'] : '', 40);

        $subtotal = 0; $seen = []; $rows = [];
        foreach ($items as $it) {
            $hid = (int)$it['head_id'];
            if (isset($seen[$hid])) { throw new KmaAccException('The same fee head is added twice.'); }
            $seen[$hid] = true;
            $h = kmaAccHead($pdo, $hid);
            if (!$h || $h['head_kind'] !== 'fee' || !$h['is_active'] || !$h['account_active']) { throw new KmaAccException('Select active fee heads only.'); }
            $amt = (int)$it['amount'];
            if ($amt <= 0) { throw new KmaAccException('Each fee amount must be greater than zero.'); }
            $subtotal += $amt;
            $rows[] = [$h, $amt, kmaAccCleanText(isset($it['description']) ? $it['description'] : '', 150)];
        }
        $discount = isset($in['discount']) ? (int)$in['discount'] : 0;
        if ($discount < 0 || $discount >= $subtotal) { throw new KmaAccException('Discount must be less than the invoice subtotal.'); }
        $total = $subtotal - $discount;

        if ($period !== '') {
            $ph = implode(',', array_fill(0, count($seen), '?'));
            $st = $pdo->prepare("SELECT COUNT(*) FROM fee_invoices i JOIN fee_invoice_items x ON x.invoice_id=i.id
                                 WHERE i.student_id=? AND i.status='open' AND i.period_label=? AND x.head_id IN ($ph)");
            $st->execute(array_merge([(int)$student['id'], $period], array_keys($seen)));
            if ((int)$st->fetchColumn() > 0) { throw new KmaAccException('This student is already billed for one of these heads in "' . $period . '".'); }
        }

        $no = kmaAccNextNo($pdo, 'fee_invoice', 'FEE');
        $pdo->prepare('INSERT INTO fee_invoices (invoice_no, student_id, invoice_date, due_date, period_label, subtotal, discount, total, status, remark, idempotency_key, created_by)
                       VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$no, $student['id'], $in['invoice_date'], $due !== '' ? $due : null, $period !== '' ? $period : null,
                       kmaAccDec($subtotal), kmaAccDec($discount), kmaAccDec($total), 'open',
                       kmaAccCleanText(isset($in['remark']) ? $in['remark'] : '', 255), $idem, (int)$userId]);
        $iid = (int)$pdo->lastInsertId();

        $insItem = $pdo->prepare('INSERT INTO fee_invoice_items (invoice_id, head_id, head_name, description, amount) VALUES (?,?,?,?,?)');
        $lines = [['account_id' => kmaAccSystemAccountId($pdo, 'student_receivable'), 'head_id' => null, 'debit' => $total, 'credit' => 0, 'narration' => $no]];
        if ($discount > 0) {
            $lines[] = ['account_id' => kmaAccSystemAccountId($pdo, 'fee_discount'), 'head_id' => null, 'debit' => $discount, 'credit' => 0, 'narration' => 'Discount / waiver'];
        }
        foreach ($rows as $r) {
            $insItem->execute([$iid, $r[0]['id'], $r[0]['name'], $r[2] !== '' ? $r[2] : null, kmaAccDec($r[1])]);
            $lines[] = ['account_id' => $r[0]['account_id'], 'head_id' => $r[0]['id'], 'debit' => 0, 'credit' => $r[1], 'narration' => $r[0]['name']];
        }
        $vid = kmaAccPostVoucher($pdo, [
            'type' => 'fee_invoice', 'date' => $in['invoice_date'], 'narration' => 'Fee invoice ' . $no . ($period !== '' ? ' (' . $period . ')' : ''),
            'reference_no' => $no, 'party_type' => 'student', 'student_id' => $student['id'],
            'source_type' => 'fee_invoice', 'source_id' => $iid,
        ], $lines, $userId);
        $pdo->prepare('UPDATE fee_invoices SET voucher_id=? WHERE id=?')->execute([$vid, $iid]);
        kmaAccAudit($pdo, $userId, 'create', 'fee_invoice', $iid, ['no' => $no, 'student_id' => (int)$student['id'], 'total' => kmaAccDec($total)]);
        return ['id' => $iid, 'duplicate' => false];
    });
}

/** Open invoices of a student with computed paid/due (cents). Lock rows when $lock. */
function kmaAccStudentOpenInvoices(PDO $pdo, $studentId, $lock = false)
{
    $st = $pdo->prepare("SELECT i.id, i.invoice_no, i.invoice_date, i.due_date, i.period_label, i.total
                         FROM fee_invoices i WHERE i.student_id=? AND i.status='open'
                         ORDER BY i.invoice_date, i.id" . ($lock ? ' FOR UPDATE' : ''));
    $st->execute([(int)$studentId]);
    $out = [];
    foreach ($st->fetchAll() as $r) {
        $paid = kmaAccInvoicePaid($pdo, $r['id']);
        $total = kmaAccCents($r['total']);
        $r['total_c'] = $total; $r['paid_c'] = $paid; $r['due_c'] = $total - $paid;
        $out[] = $r;
    }
    return $out;
}

/**
 * $in: student_id, payment_date, account_id, amount(cents), mode 'auto'|'manual', alloc[invoice_id=>cents],
 *      reference_no, remark, idem
 */
function kmaAccReceiveFeePayment(PDO $pdo, array $in, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $in, $userId) {
        $idem = isset($in['idem']) && preg_match('/^[a-f0-9]{32}$/', $in['idem']) ? $in['idem'] : null;
        if ($idem) {
            $st = $pdo->prepare('SELECT id FROM fee_payments WHERE idempotency_key=?');
            $st->execute([$idem]);
            if ($ex = $st->fetchColumn()) { return ['id' => (int)$ex, 'duplicate' => true]; }
        }
        $student = kmaAccAssertStudent($pdo, $in['student_id']);
        kmaAccAssertDateOpen($pdo, $in['payment_date']);
        $cash = kmaAccAssertCashAccount($pdo, $in['account_id']);
        $amount = (int)$in['amount'];
        if ($amount <= 0) { throw new KmaAccException('Amount must be greater than zero.'); }

        $open = kmaAccStudentOpenInvoices($pdo, $student['id'], true);
        $totalDue = 0; $byId = [];
        foreach ($open as $o) { if ($o['due_c'] > 0) { $totalDue += $o['due_c']; $byId[(int)$o['id']] = $o; } }
        if ($totalDue <= 0) { throw new KmaAccException('This student has no outstanding dues.'); }
        if ($amount > $totalDue) { throw new KmaAccException('Amount (' . kmaAccFmt($amount) . ') exceeds total due (' . kmaAccFmt($totalDue) . ').'); }

        $alloc = [];
        if (isset($in['mode']) && $in['mode'] === 'manual') {
            $sum = 0;
            foreach ($in['alloc'] as $iid => $amt) {
                $iid = (int)$iid; $amt = (int)$amt;
                if ($amt <= 0) { continue; }
                if (!isset($byId[$iid])) { throw new KmaAccException('An allocated invoice is not open for this student.'); }
                if ($amt > $byId[$iid]['due_c']) { throw new KmaAccException('Allocation for ' . $byId[$iid]['invoice_no'] . ' exceeds its due amount.'); }
                $alloc[$iid] = $amt; $sum += $amt;
            }
            if ($sum !== $amount) { throw new KmaAccException('Allocated total (' . kmaAccFmt($sum) . ') must equal the payment amount (' . kmaAccFmt($amount) . ').'); }
        } else {
            $left = $amount;
            foreach ($byId as $iid => $o) {
                if ($left <= 0) { break; }
                $take = min($left, $o['due_c']);
                $alloc[$iid] = $take; $left -= $take;
            }
        }

        $no = kmaAccNextNo($pdo, 'fee_payment', 'MR');
        $pdo->prepare('INSERT INTO fee_payments (receipt_no, student_id, payment_date, account_id, amount, reference_no, remark, status, idempotency_key, created_by)
                       VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([$no, $student['id'], $in['payment_date'], $cash['id'], kmaAccDec($amount),
                       kmaAccCleanText(isset($in['reference_no']) ? $in['reference_no'] : '', 60) ?: null,
                       kmaAccCleanText(isset($in['remark']) ? $in['remark'] : '', 255) ?: null, 'posted', $idem, (int)$userId]);
        $pid = (int)$pdo->lastInsertId();
        $insA = $pdo->prepare('INSERT INTO fee_payment_allocations (payment_id, invoice_id, amount) VALUES (?,?,?)');
        foreach ($alloc as $iid => $amt) { $insA->execute([$pid, $iid, kmaAccDec($amt)]); }

        $vid = kmaAccPostVoucher($pdo, [
            'type' => 'fee_payment', 'date' => $in['payment_date'], 'narration' => 'Fee payment ' . $no,
            'reference_no' => $no, 'party_type' => 'student', 'student_id' => $student['id'],
            'source_type' => 'fee_payment', 'source_id' => $pid,
        ], [
            ['account_id' => $cash['id'], 'head_id' => null, 'debit' => $amount, 'credit' => 0, 'narration' => $no],
            ['account_id' => kmaAccSystemAccountId($pdo, 'student_receivable'), 'head_id' => null, 'debit' => 0, 'credit' => $amount, 'narration' => $no],
        ], $userId);
        $pdo->prepare('UPDATE fee_payments SET voucher_id=? WHERE id=?')->execute([$vid, $pid]);
        kmaAccAudit($pdo, $userId, 'create', 'fee_payment', $pid, ['no' => $no, 'student_id' => (int)$student['id'], 'amount' => kmaAccDec($amount)]);
        return ['id' => $pid, 'duplicate' => false];
    });
}

/** Reverse / refund a whole payment: dues return to the invoices. */
function kmaAccReverseFeePayment(PDO $pdo, $paymentId, $reason, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $paymentId, $reason, $userId) {
        $st = $pdo->prepare('SELECT * FROM fee_payments WHERE id=? FOR UPDATE');
        $st->execute([(int)$paymentId]);
        $p = $st->fetch();
        if (!$p) { throw new KmaAccException('Payment not found.'); }
        if ($p['status'] !== 'posted') { throw new KmaAccException('This payment is already reversed.'); }
        $rid = kmaAccReverseVoucher($pdo, $p['voucher_id'], $reason, $userId, true);
        $pdo->prepare("UPDATE fee_payments SET status='reversed', reversal_voucher_id=? WHERE id=?")->execute([$rid, $p['id']]);
        kmaAccAudit($pdo, $userId, 'reverse', 'fee_payment', (int)$p['id'], ['reason' => kmaAccCleanText($reason, 150)]);
        return $rid;
    });
}

/** Cancel an invoice that has no active payments. */
function kmaAccCancelFeeInvoice(PDO $pdo, $invoiceId, $reason, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $invoiceId, $reason, $userId) {
        $st = $pdo->prepare('SELECT * FROM fee_invoices WHERE id=? FOR UPDATE');
        $st->execute([(int)$invoiceId]);
        $i = $st->fetch();
        if (!$i) { throw new KmaAccException('Invoice not found.'); }
        if ($i['status'] !== 'open') { throw new KmaAccException('Invoice is already cancelled.'); }
        if (kmaAccInvoicePaid($pdo, $i['id']) > 0) { throw new KmaAccException('This invoice has payments. Reverse the payments first.'); }
        $rid = kmaAccReverseVoucher($pdo, $i['voucher_id'], $reason, $userId, true);
        $pdo->prepare("UPDATE fee_invoices SET status='cancelled' WHERE id=?")->execute([$i['id']]);
        kmaAccAudit($pdo, $userId, 'cancel', 'fee_invoice', (int)$i['id'], ['reason' => kmaAccCleanText($reason, 150)]);
        return $rid;
    });
}

/* ═════════════ Balances & integrity ═════════════ */

/** Debit-minus-credit (cents) for one account up to and including $asOf (null = all). */
function kmaAccAccountBalance(PDO $pdo, $accountId, $asOf = null)
{
    $sql = 'SELECT COALESCE(SUM(l.debit),0) - COALESCE(SUM(l.credit),0) FROM acc_voucher_lines l JOIN acc_vouchers v ON v.id=l.voucher_id WHERE l.account_id=?';
    $p = [(int)$accountId];
    if ($asOf) { $sql .= ' AND v.voucher_date <= ?'; $p[] = $asOf; }
    $st = $pdo->prepare($sql);
    $st->execute($p);
    return kmaAccCents($st->fetchColumn());
}

/** Income / expense totals from the ledger (cents). Optional date range. */
function kmaAccIncomeExpenseTotals(PDO $pdo, $from = null, $to = null)
{
    $sql = "SELECT g.nature, COALESCE(SUM(l.credit),0) - COALESCE(SUM(l.debit),0) AS net
            FROM acc_voucher_lines l JOIN acc_vouchers v ON v.id=l.voucher_id
            JOIN acc_accounts a ON a.id=l.account_id JOIN acc_groups g ON g.id=a.group_id
            WHERE g.nature IN ('income','expense')";
    $p = [];
    if ($from) { $sql .= ' AND v.voucher_date >= ?'; $p[] = $from; }
    if ($to)   { $sql .= ' AND v.voucher_date <= ?'; $p[] = $to; }
    $sql .= ' GROUP BY g.nature';
    $st = $pdo->prepare($sql);
    $st->execute($p);
    $r = ['income' => 0, 'expense' => 0];
    foreach ($st->fetchAll() as $row) {
        $n = kmaAccCents($row['net']);
        if ($row['nature'] === 'income') { $r['income'] = $n; } else { $r['expense'] = -$n; }
    }
    return $r;
}

/** Cross-checks that must always hold. Returns [[label, ok(bool), detail], ...] */
function kmaAccIntegrityCheck(PDO $pdo)
{
    $out = [];
    $r = $pdo->query('SELECT COALESCE(SUM(debit),0), COALESCE(SUM(credit),0) FROM acc_voucher_lines')->fetch(PDO::FETCH_NUM);
    $out[] = ['Total debits = total credits', kmaAccCents($r[0]) === kmaAccCents($r[1]), kmaAccFmtDb($r[0]) . ' / ' . kmaAccFmtDb($r[1])];

    $n = (int)$pdo->query('SELECT COUNT(*) FROM acc_vouchers v WHERE
            (SELECT COALESCE(SUM(debit),0) FROM acc_voucher_lines WHERE voucher_id=v.id)
         <> (SELECT COALESCE(SUM(credit),0) FROM acc_voucher_lines WHERE voucher_id=v.id)')->fetchColumn();
    $out[] = ['Every voucher is balanced', $n === 0, $n . ' unbalanced'];

    try {
        $recvId = kmaAccSystemAccountId($pdo, 'student_receivable');
        $ledger = kmaAccAccountBalance($pdo, $recvId);
        $due = 0;
        foreach ($pdo->query("SELECT id, total FROM fee_invoices WHERE status='open'")->fetchAll() as $i) {
            $due += kmaAccCents($i['total']) - kmaAccInvoicePaid($pdo, $i['id']);
        }
        $out[] = ['Student receivable ledger = sum of invoice dues', $ledger === $due, kmaAccFmt($ledger) . ' / ' . kmaAccFmt($due)];
    } catch (Exception $e) { $out[] = ['Student receivable check', false, $e->getMessage()]; }

    try {
        $rows = $pdo->query('SELECT a.id, a.name FROM acc_accounts a WHERE a.id IN (SELECT DISTINCT inventory_account_id FROM inv_categories)')->fetchAll();
        foreach ($rows as $a) {
            $ledger = kmaAccAccountBalance($pdo, $a['id']);
            $st = $pdo->prepare('SELECT COALESCE(SUM(i.stock_value),0) FROM inv_items i JOIN inv_categories c ON c.id=i.category_id WHERE c.inventory_account_id=?');
            $st->execute([$a['id']]);
            $stock = kmaAccCents($st->fetchColumn());
            $out[] = ['Stock value = ledger: ' . $a['name'], $ledger === $stock, kmaAccFmt($ledger) . ' / ' . kmaAccFmt($stock)];
        }
        $n = (int)$pdo->query('SELECT COUNT(*) FROM inv_items i WHERE i.qty_on_hand <>
            (SELECT COALESCE(SUM(qty_change),0) FROM inv_stock_movements WHERE item_id=i.id)
            OR i.stock_value <> (SELECT COALESCE(SUM(value_change),0) FROM inv_stock_movements WHERE item_id=i.id)')->fetchColumn();
        $out[] = ['Item stock = sum of its movements', $n === 0, $n . ' mismatches'];
    } catch (Exception $e) { $out[] = ['Inventory check', false, $e->getMessage()]; }

    try {
        $payId = kmaAccSystemAccountId($pdo, 'supplier_payable');
        $st = $pdo->query('SELECT COUNT(*) FROM acc_voucher_lines l JOIN acc_vouchers v ON v.id=l.voucher_id WHERE l.account_id=' . (int)$payId . ' AND v.supplier_id IS NULL');
        $n = (int)$st->fetchColumn();
        $out[] = ['Every payable line has a supplier', $n === 0, $n . ' without supplier'];
    } catch (Exception $e) { }
    return $out;
}

/* ═════════════ Configuration lifecycle (groups / accounts / heads) ═════════════ */

function kmaAccValidCode($code)
{
    $code = strtoupper(trim((string)$code));
    return preg_match('/^[A-Z0-9][A-Z0-9._-]{1,29}$/', $code) ? $code : null;
}
function kmaAccValidName($name)
{
    $name = kmaAccCleanText($name, 100);
    return mb_strlen($name) >= 2 ? $name : null;
}

function kmaAccHeadUsage(PDO $pdo, $headId)
{
    $u = ['voucher_lines' => 0, 'invoice_items' => 0, 'categories' => 0, 'documents' => 0];
    $q = [
        'voucher_lines' => 'SELECT COUNT(*) FROM acc_voucher_lines WHERE head_id=?',
        'invoice_items' => 'SELECT COUNT(*) FROM fee_invoice_items WHERE head_id=?',
        'categories'    => 'SELECT COUNT(*) FROM inv_categories WHERE default_expense_head_id=? OR default_income_head_id=?',
        'documents'     => 'SELECT COUNT(*) FROM inv_documents WHERE head_id=?',
    ];
    foreach ($q as $k => $sql) {
        $st = $pdo->prepare($sql);
        $st->execute(substr_count($sql, '?') === 2 ? [$headId, $headId] : [$headId]);
        $u[$k] = (int)$st->fetchColumn();
    }
    $u['total'] = array_sum($u);
    return $u;
}
function kmaAccAccountUsage(PDO $pdo, $accountId)
{
    $u = ['voucher_lines' => 0, 'heads' => 0, 'categories' => 0, 'payments' => 0];
    $map = [
        'voucher_lines' => 'SELECT COUNT(*) FROM acc_voucher_lines WHERE account_id=?',
        'heads'         => 'SELECT COUNT(*) FROM acc_heads WHERE account_id=?',
        'categories'    => 'SELECT COUNT(*) FROM inv_categories WHERE inventory_account_id=?',
        'payments'      => 'SELECT COUNT(*) FROM fee_payments WHERE account_id=?',
    ];
    foreach ($map as $k => $sql) { $st = $pdo->prepare($sql); $st->execute([$accountId]); $u[$k] = (int)$st->fetchColumn(); }
    $u['total'] = array_sum($u);
    return $u;
}
function kmaAccGroupUsage(PDO $pdo, $groupId)
{
    $a = $pdo->prepare('SELECT COUNT(*) FROM acc_accounts WHERE group_id=?'); $a->execute([$groupId]);
    $c = $pdo->prepare('SELECT COUNT(*) FROM acc_groups WHERE parent_id=?');  $c->execute([$groupId]);
    $u = ['accounts' => (int)$a->fetchColumn(), 'children' => (int)$c->fetchColumn()];
    $u['total'] = $u['accounts'] + $u['children'];
    return $u;
}

function kmaAccNextAccountCode(PDO $pdo, $groupId)
{
    $st = $pdo->prepare("SELECT MAX(CAST(code AS UNSIGNED)) FROM acc_accounts WHERE group_id=? AND code REGEXP '^[0-9]+$'");
    $st->execute([(int)$groupId]);
    $max = (int)$st->fetchColumn();
    if ($max <= 0) {
        $g = $pdo->prepare('SELECT code FROM acc_groups WHERE id=?'); $g->execute([(int)$groupId]);
        $max = (int)$g->fetchColumn();
    }
    $code = $max + 1;
    $chk = $pdo->prepare('SELECT COUNT(*) FROM acc_accounts WHERE code=?');
    for ($i = 0; $i < 500; $i++, $code++) {
        $chk->execute([(string)$code]);
        if ((int)$chk->fetchColumn() === 0) { return (string)$code; }
    }
    throw new KmaAccException('Could not generate an account code.');
}

function kmaAccSaveGroup(PDO $pdo, $id, array $in, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $id, $in, $userId) {
        $name = kmaAccValidName($in['name']);
        if (!$name) { throw new KmaAccException('Group name must be 2–100 characters.'); }
        if ($id) {
            $cur = $pdo->prepare('SELECT * FROM acc_groups WHERE id=? FOR UPDATE'); $cur->execute([(int)$id]); $g = $cur->fetch();
            if (!$g) { throw new KmaAccException('Group not found.'); }
            $pdo->prepare('UPDATE acc_groups SET name=? WHERE id=?')->execute([$name, (int)$id]);
            kmaAccAudit($pdo, $userId, 'update', 'acc_group', (int)$id, ['name' => $name]);
            return (int)$id;
        }
        $code = kmaAccValidCode($in['code']);
        if (!$code) { throw new KmaAccException('Code: 2–30 chars, A–Z 0–9 . _ - only.'); }
        $parentId = !empty($in['parent_id']) ? (int)$in['parent_id'] : null;
        $nature = isset($in['nature']) ? $in['nature'] : '';
        if ($parentId) {
            $p = $pdo->prepare('SELECT nature FROM acc_groups WHERE id=?'); $p->execute([$parentId]);
            $nature = $p->fetchColumn();
            if (!$nature) { throw new KmaAccException('Parent group not found.'); }
        }
        if (!in_array($nature, ['asset', 'liability', 'equity', 'income', 'expense'], true)) { throw new KmaAccException('Select a nature.'); }
        $dup = $pdo->prepare('SELECT COUNT(*) FROM acc_groups WHERE code=?'); $dup->execute([$code]);
        if ((int)$dup->fetchColumn() > 0) { throw new KmaAccException('A group with this code already exists.'); }
        $pdo->prepare('INSERT INTO acc_groups (parent_id, code, name, nature, created_by) VALUES (?,?,?,?,?)')->execute([$parentId, $code, $name, $nature, (int)$userId]);
        $nid = (int)$pdo->lastInsertId();
        kmaAccAudit($pdo, $userId, 'create', 'acc_group', $nid, ['code' => $code, 'name' => $name]);
        return $nid;
    });
}

function kmaAccSaveAccount(PDO $pdo, $id, array $in, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $id, $in, $userId) {
        $name = kmaAccValidName($in['name']);
        if (!$name) { throw new KmaAccException('Account name must be 2–100 characters.'); }
        $desc = kmaAccCleanText(isset($in['description']) ? $in['description'] : '', 255);
        if ($id) {
            $st = $pdo->prepare('SELECT * FROM acc_accounts WHERE id=? FOR UPDATE'); $st->execute([(int)$id]); $a = $st->fetch();
            if (!$a) { throw new KmaAccException('Account not found.'); }
            $pdo->prepare('UPDATE acc_accounts SET name=?, description=? WHERE id=?')->execute([$name, $desc ?: null, (int)$id]);
            kmaAccAudit($pdo, $userId, 'update', 'acc_account', (int)$id, ['name' => $name]);
            return (int)$id;
        }
        $g = $pdo->prepare('SELECT * FROM acc_groups WHERE id=? AND is_active=1'); $g->execute([(int)$in['group_id']]); $grp = $g->fetch();
        if (!$grp) { throw new KmaAccException('Select a group.'); }
        $code = kmaAccValidCode($in['code']);
        if (!$code) { throw new KmaAccException('Code: 2–30 chars, A–Z 0–9 . _ - only.'); }
        $dup = $pdo->prepare('SELECT COUNT(*) FROM acc_accounts WHERE code=?'); $dup->execute([$code]);
        if ((int)$dup->fetchColumn() > 0) { throw new KmaAccException('An account with this code already exists.'); }
        $cashType = isset($in['cash_type']) && in_array($in['cash_type'], ['cash', 'bank', 'mobile'], true) ? $in['cash_type'] : null;
        if ($cashType && $grp['nature'] !== 'asset') { throw new KmaAccException('Cash / bank accounts must be in an asset group.'); }
        $pdo->prepare('INSERT INTO acc_accounts (group_id, code, name, cash_type, description, created_by) VALUES (?,?,?,?,?,?)')
            ->execute([$grp['id'], $code, $name, $cashType, $desc ?: null, (int)$userId]);
        $nid = (int)$pdo->lastInsertId();
        kmaAccAudit($pdo, $userId, 'create', 'acc_account', $nid, ['code' => $code, 'name' => $name]);
        return $nid;
    });
}

/** Head create / update. account_id = 0 on create => auto-create a ledger account in $in['group_id']. */
function kmaAccSaveHead(PDO $pdo, $id, array $in, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $id, $in, $userId) {
        $name = kmaAccValidName($in['name']);
        if (!$name) { throw new KmaAccException('Head name must be 2–100 characters.'); }
        $desc = kmaAccCleanText(isset($in['description']) ? $in['description'] : '', 255);

        if ($id) {
            $st = $pdo->prepare('SELECT * FROM acc_heads WHERE id=? FOR UPDATE'); $st->execute([(int)$id]); $h = $st->fetch();
            if (!$h) { throw new KmaAccException('Head not found.'); }
            $usage = kmaAccHeadUsage($pdo, (int)$id);
            $code = $h['code']; $accountId = (int)$h['account_id'];
            if ($usage['total'] === 0) {
                $c = kmaAccValidCode($in['code']);
                if (!$c) { throw new KmaAccException('Code: 2–30 chars, A–Z 0–9 . _ - only.'); }
                $code = $c;
                if (!empty($in['account_id'])) { $accountId = (int)$in['account_id']; }
            } elseif ((isset($in['code']) && strtoupper(trim($in['code'])) !== $h['code'])
                   || (!empty($in['account_id']) && (int)$in['account_id'] !== (int)$h['account_id'])) {
                throw new KmaAccException('This head is already used in transactions: its code and ledger mapping are locked. Only name and description can change.');
            }
            $acc = kmaAccAccount($pdo, $accountId);
            kmaAccAssertHeadAccountNature($h['head_kind'], $acc);
            $dup = $pdo->prepare('SELECT COUNT(*) FROM acc_heads WHERE id<>? AND (code=? OR (head_kind=? AND name=?))');
            $dup->execute([(int)$id, $code, $h['head_kind'], $name]);
            if ((int)$dup->fetchColumn() > 0) { throw new KmaAccException('Another head already uses this code or name.'); }
            $pdo->prepare('UPDATE acc_heads SET code=?, name=?, account_id=?, description=? WHERE id=?')->execute([$code, $name, $accountId, $desc ?: null, (int)$id]);
            kmaAccAudit($pdo, $userId, 'update', 'acc_head', (int)$id, ['code' => $code, 'name' => $name, 'old_name' => $h['name'], 'account_id' => $accountId]);
            return (int)$id;
        }

        $kind = isset($in['head_kind']) ? $in['head_kind'] : '';
        if (!in_array($kind, ['fee', 'income', 'expense'], true)) { throw new KmaAccException('Select a head type.'); }
        $code = kmaAccValidCode($in['code']);
        if (!$code) { throw new KmaAccException('Code: 2–30 chars, A–Z 0–9 . _ - only.'); }
        $dup = $pdo->prepare('SELECT COUNT(*) FROM acc_heads WHERE code=? OR (head_kind=? AND name=?)');
        $dup->execute([$code, $kind, $name]);
        if ((int)$dup->fetchColumn() > 0) { throw new KmaAccException('A head with this code or name already exists.'); }

        $accountId = !empty($in['account_id']) ? (int)$in['account_id'] : 0;
        if (!$accountId) {
            $gid = (int)(isset($in['group_id']) ? $in['group_id'] : 0);
            $g = $pdo->prepare('SELECT * FROM acc_groups WHERE id=? AND is_active=1'); $g->execute([$gid]); $grp = $g->fetch();
            $need = $kind === 'expense' ? 'expense' : 'income';
            if (!$grp || $grp['nature'] !== $need) { throw new KmaAccException('Select a ' . $need . ' group for the new ledger account, or choose an existing account.'); }
            $accountId = kmaAccSaveAccount($pdo, 0, ['group_id' => $gid, 'code' => kmaAccNextAccountCode($pdo, $gid), 'name' => $name, 'description' => 'Auto-created for head ' . $code], $userId);
        }
        $acc = kmaAccAccount($pdo, $accountId);
        kmaAccAssertHeadAccountNature($kind, $acc);
        $pdo->prepare('INSERT INTO acc_heads (head_kind, code, name, account_id, description, created_by) VALUES (?,?,?,?,?,?)')
            ->execute([$kind, $code, $name, $accountId, $desc ?: null, (int)$userId]);
        $nid = (int)$pdo->lastInsertId();
        kmaAccAudit($pdo, $userId, 'create', 'acc_head', $nid, ['kind' => $kind, 'code' => $code, 'name' => $name, 'account_id' => $accountId]);
        return $nid;
    });
}
function kmaAccAssertHeadAccountNature($kind, $acc)
{
    if (!$acc || !$acc['is_active']) { throw new KmaAccException('Select an active ledger account.'); }
    $need = $kind === 'expense' ? 'expense' : 'income';
    if ($acc['nature'] !== $need) { throw new KmaAccException('A ' . $kind . ' head must map to an ' . $need . ' ledger account.'); }
    if ($acc['cash_type'] || $acc['is_control']) { throw new KmaAccException('This ledger account cannot be used for a head.'); }
}

/** Enable/disable. Disable blocks only NEW use; history stays intact. */
function kmaAccToggleActive(PDO $pdo, $table, $id, $userId)
{
    $allowed = ['acc_groups', 'acc_accounts', 'acc_heads'];
    if (!in_array($table, $allowed, true)) { throw new KmaAccException('Invalid target.'); }
    return kmaAccTransaction($pdo, function () use ($pdo, $table, $id, $userId) {
        $st = $pdo->prepare("SELECT * FROM $table WHERE id=? FOR UPDATE"); $st->execute([(int)$id]); $r = $st->fetch();
        if (!$r) { throw new KmaAccException('Record not found.'); }
        $new = $r['is_active'] ? 0 : 1;
        if ($new === 0) {
            if ($table === 'acc_accounts') {
                if ($r['system_key']) { throw new KmaAccException('System accounts cannot be disabled.'); }
                $c = $pdo->prepare('SELECT COUNT(*) FROM acc_heads WHERE account_id=? AND is_active=1'); $c->execute([(int)$id]);
                $d = $pdo->prepare('SELECT COUNT(*) FROM inv_categories WHERE inventory_account_id=? AND is_active=1'); $d->execute([(int)$id]);
                if ((int)$c->fetchColumn() > 0 || (int)$d->fetchColumn() > 0) { throw new KmaAccException('Disable the active heads / categories mapped to this account first.'); }
                if (kmaAccAccountBalance($pdo, (int)$id) !== 0) { throw new KmaAccException('Account has a non-zero balance and cannot be disabled.'); }
            }
            if ($table === 'acc_groups') {
                if ($r['is_system']) { throw new KmaAccException('System groups cannot be disabled.'); }
                $c = $pdo->prepare('SELECT COUNT(*) FROM acc_accounts WHERE group_id=? AND is_active=1'); $c->execute([(int)$id]);
                if ((int)$c->fetchColumn() > 0) { throw new KmaAccException('Disable the accounts in this group first.'); }
            }
        } else {
            if ($table === 'acc_heads') {
                $a = kmaAccAccount($pdo, $r['account_id']);
                if (!$a || !$a['is_active']) { throw new KmaAccException('Enable the mapped ledger account first.'); }
            }
            if ($table === 'acc_accounts') {
                $g = $pdo->prepare('SELECT is_active FROM acc_groups WHERE id=?'); $g->execute([$r['group_id']]);
                if (!(int)$g->fetchColumn()) { throw new KmaAccException('Enable the account group first.'); }
            }
        }
        $pdo->prepare("UPDATE $table SET is_active=? WHERE id=?")->execute([$new, (int)$id]);
        kmaAccAudit($pdo, $userId, $new ? 'enable' : 'disable', $table, (int)$id, []);
        return $new;
    });
}

/** Delete only never-used, non-system configuration. */
function kmaAccDeleteConfig(PDO $pdo, $table, $id, $userId)
{
    $allowed = ['acc_groups', 'acc_accounts', 'acc_heads'];
    if (!in_array($table, $allowed, true)) { throw new KmaAccException('Invalid target.'); }
    kmaAccTransaction($pdo, function () use ($pdo, $table, $id, $userId) {
        $st = $pdo->prepare("SELECT * FROM $table WHERE id=? FOR UPDATE"); $st->execute([(int)$id]); $r = $st->fetch();
        if (!$r) { throw new KmaAccException('Record not found.'); }
        if ($table === 'acc_heads')    { $u = kmaAccHeadUsage($pdo, (int)$id); }
        elseif ($table === 'acc_accounts') { $u = kmaAccAccountUsage($pdo, (int)$id); if ($r['system_key']) { throw new KmaAccException('System accounts cannot be deleted.'); } }
        else { $u = kmaAccGroupUsage($pdo, (int)$id); if ($r['is_system']) { throw new KmaAccException('System groups cannot be deleted.'); } }
        if ($u['total'] > 0) { throw new KmaAccException('Cannot delete: it is referenced by existing records. Disable it instead.'); }
        $pdo->prepare("DELETE FROM $table WHERE id=?")->execute([(int)$id]);
        kmaAccAudit($pdo, $userId, 'delete', $table, (int)$id, ['code' => $r['code']]);
    });
}
