<?php
/**
 * KMA — config/inventory.php  |  PHP 7.2
 * Inventory engine. Valuation method: WEIGHTED AVERAGE COST.
 *  - inv_items.qty_on_hand / stock_value are updated ONLY by kmaInvApplyMovement(),
 *    which writes a traceable inv_stock_movements row for every change.
 *  - Items are locked (SELECT ... FOR UPDATE, ordered by id) before any change, so
 *    simultaneous purchases / issues cannot corrupt balances.
 *  - Quantities are integers in milli-units (3 decimals), money in cents.
 * Requires config/accounting.php.
 */

/* ═════════════ low-level stock ═════════════ */

function kmaInvLockItems(PDO $pdo, array $ids)
{
    $ids = array_values(array_unique(array_map('intval', $ids)));
    sort($ids);
    if (!$ids) { return []; }
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT i.*, c.item_type, c.inventory_account_id, c.is_active AS cat_active
                         FROM inv_items i JOIN inv_categories c ON c.id=i.category_id
                         WHERE i.id IN ($in) ORDER BY i.id FOR UPDATE");
    $st->execute($ids);
    $map = [];
    foreach ($st->fetchAll() as $r) {
        $r['qty_m'] = kmaAccMilli($r['qty_on_hand']);
        $r['val_c'] = kmaAccCents($r['stock_value']);
        $map[(int)$r['id']] = $r;
    }
    if (count($map) !== count($ids)) { throw new KmaAccException('An item in this document does not exist.'); }
    return $map;
}

/** Cost (cents) of taking $qty out of stock at weighted-average cost. */
function kmaInvIssueCost($qtyBefore, $valueBefore, $qty)
{
    if ($qty > $qtyBefore) { throw new KmaAccException('Insufficient stock.'); }
    if ($qty === $qtyBefore) { return $valueBefore; }
    return intdiv(2 * $qty * $valueBefore + $qtyBefore, 2 * $qtyBefore);
}

/** Apply one signed movement to a locked item (array $items updated in place). */
function kmaInvApplyMovement(PDO $pdo, array &$items, $itemId, $docId, $type, $date, $qtyChange, $valueChange, $voucherId, $note, $userId)
{
    $it = $items[$itemId];
    $q = $it['qty_m'] + $qtyChange;
    $v = $it['val_c'] + $valueChange;
    if ($q < 0) { throw new KmaAccException('Insufficient stock for "' . $it['name'] . '" (available ' . kmaAccFmtQty($it['qty_m'], true) . ' ' . $it['unit'] . ').'); }
    if ($v < 0) { throw new KmaAccException('Stock value of "' . $it['name'] . '" would become negative. Use a stock adjustment instead.'); }
    if ($q === 0 && $v !== 0) { throw new KmaAccException('Stock of "' . $it['name'] . '" would reach zero with residual value ' . kmaAccFmt($v) . '. Use a stock adjustment instead.'); }
    if ($q > 99999999 || $v > 9999999999) { throw new KmaAccException('Stock quantity / value limit exceeded for "' . $it['name'] . '".'); }
    $pdo->prepare('INSERT INTO inv_stock_movements (item_id, doc_id, movement_type, movement_date, qty_change, value_change, qty_after, value_after, voucher_id, note, created_by)
                   VALUES (?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$itemId, $docId, $type, $date, kmaAccDecQty($qtyChange), kmaAccDec($valueChange), kmaAccDecQty($q), kmaAccDec($v), $voucherId, $note, (int)$userId]);
    $pdo->prepare('UPDATE inv_items SET qty_on_hand=?, stock_value=? WHERE id=?')->execute([kmaAccDecQty($q), kmaAccDec($v), $itemId]);
    $items[$itemId]['qty_m'] = $q;
    $items[$itemId]['val_c'] = $v;
}

/** Create the document header row (voucher link set later). */
function kmaInvNewDoc(PDO $pdo, $type, $prefix, array $f, $userId)
{
    $no = kmaAccNextNo($pdo, 'inv_' . $type, $prefix);
    $pdo->prepare('INSERT INTO inv_documents (doc_no, doc_type, doc_date, supplier_id, student_id, party_name, ref_doc_id, reference_no, head_id, account_id,
                                              paid_amount, total_amount, reason, status, idempotency_key, created_by)
                   VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$no, $type, $f['date'], isset($f['supplier_id']) ? $f['supplier_id'] : null, isset($f['student_id']) ? $f['student_id'] : null,
                   isset($f['party_name']) ? kmaAccCleanText($f['party_name'], 150) : null, isset($f['ref_doc_id']) ? $f['ref_doc_id'] : null,
                   isset($f['reference_no']) ? kmaAccCleanText($f['reference_no'], 60) : null, isset($f['head_id']) ? $f['head_id'] : null,
                   isset($f['account_id']) ? $f['account_id'] : null, kmaAccDec(isset($f['paid']) ? $f['paid'] : 0), kmaAccDec($f['total']),
                   isset($f['reason']) ? kmaAccCleanText($f['reason'], 255) : null, 'posted',
                   isset($f['idem']) && preg_match('/^[a-f0-9]{32}$/', $f['idem']) ? $f['idem'] : null, (int)$userId]);
    return [(int)$pdo->lastInsertId(), $no];
}
function kmaInvDocByIdem(PDO $pdo, $idem)
{
    if (!$idem || !preg_match('/^[a-f0-9]{32}$/', $idem)) { return 0; }
    $st = $pdo->prepare('SELECT id FROM inv_documents WHERE idempotency_key=?');
    $st->execute([$idem]);
    return (int)$st->fetchColumn();
}
function kmaInvAssertSupplier(PDO $pdo, $id)
{
    $st = $pdo->prepare('SELECT * FROM inv_suppliers WHERE id=?'); $st->execute([(int)$id]); $s = $st->fetch();
    if (!$s || !$s['is_active']) { throw new KmaAccException('Select an active supplier.'); }
    return $s;
}
/** Items array [[item_id, qty(milli), ...]] sanity: no duplicates, 1..100 lines. */
function kmaInvCheckLines(array $lines)
{
    if (count($lines) < 1) { throw new KmaAccException('Add at least one item.'); }
    if (count($lines) > 100) { throw new KmaAccException('Too many lines.'); }
    $seen = [];
    foreach ($lines as $l) {
        $k = (int)$l['item_id'];
        if (isset($seen[$k])) { throw new KmaAccException('The same item is added twice.'); }
        $seen[$k] = true;
    }
}
function kmaInvAssertUsable(array $it)
{
    if (!$it['is_active'] || !$it['cat_active']) { throw new KmaAccException('"' . $it['name'] . '" (or its category) is disabled.'); }
}
/** Group [account_id => cents] helper. */
function kmaInvAdd(array &$m, $k, $v) { $m[$k] = (isset($m[$k]) ? $m[$k] : 0) + $v; }

/* ═════════════ Purchase ═════════════ */

/** $in: date, supplier_id, reference_no, items[[item_id, qty(milli), unit_cost(cents)]], paid(cents), account_id, reason, idem */
function kmaInvPurchase(PDO $pdo, array $in, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $in, $userId) {
        if ($ex = kmaInvDocByIdem($pdo, isset($in['idem']) ? $in['idem'] : '')) { return ['id' => $ex, 'duplicate' => true]; }
        kmaAccAssertDateOpen($pdo, $in['date']);
        $sup = kmaInvAssertSupplier($pdo, $in['supplier_id']);
        kmaInvCheckLines($in['items']);
        $items = kmaInvLockItems($pdo, array_column($in['items'], 'item_id'));
        $total = 0; $byAcc = []; $rows = [];
        foreach ($in['items'] as $l) {
            $it = $items[(int)$l['item_id']]; kmaInvAssertUsable($it);
            $qty = (int)$l['qty']; $uc = (int)$l['unit_cost'];
            if ($qty <= 0 || $uc <= 0) { throw new KmaAccException('Quantity and unit cost must be greater than zero.'); }
            $lt = kmaAccMulQtyCents($qty, $uc);
            if ($lt <= 0) { throw new KmaAccException('Line value is too small.'); }
            $total += $lt; kmaInvAdd($byAcc, $it['inventory_account_id'], $lt);
            $rows[] = [$it['id'], $qty, $uc, $lt];
        }
        $paid = isset($in['paid']) ? (int)$in['paid'] : 0;
        if ($paid < 0 || $paid > $total) { throw new KmaAccException('Paid amount must be between 0 and the purchase total.'); }
        $cash = null;
        if ($paid > 0) { $cash = kmaAccAssertCashAccount($pdo, $in['account_id']); }

        list($docId, $no) = kmaInvNewDoc($pdo, 'purchase', 'PUR', ['date' => $in['date'], 'supplier_id' => $sup['id'], 'reference_no' => isset($in['reference_no']) ? $in['reference_no'] : '',
            'account_id' => $cash ? $cash['id'] : null, 'paid' => $paid, 'total' => $total, 'reason' => isset($in['reason']) ? $in['reason'] : '', 'idem' => isset($in['idem']) ? $in['idem'] : null], $userId);
        $insI = $pdo->prepare('INSERT INTO inv_document_items (doc_id, item_id, qty, unit_cost, line_total) VALUES (?,?,?,?,?)');
        foreach ($rows as $r) { $insI->execute([$docId, $r[0], kmaAccDecQty($r[1]), kmaAccDec($r[2]), kmaAccDec($r[3])]); }

        $lines = [];
        foreach ($byAcc as $aid => $amt) { $lines[] = ['account_id' => $aid, 'head_id' => null, 'debit' => $amt, 'credit' => 0, 'narration' => $no]; }
        if ($total - $paid > 0) { $lines[] = ['account_id' => kmaAccSystemAccountId($pdo, 'supplier_payable'), 'head_id' => null, 'debit' => 0, 'credit' => $total - $paid, 'narration' => $no]; }
        if ($paid > 0) { $lines[] = ['account_id' => $cash['id'], 'head_id' => null, 'debit' => 0, 'credit' => $paid, 'narration' => $no]; }
        $vid = kmaAccPostVoucher($pdo, ['type' => 'purchase', 'date' => $in['date'], 'narration' => 'Purchase ' . $no . ' — ' . $sup['name'],
            'reference_no' => isset($in['reference_no']) ? $in['reference_no'] : $no, 'party_type' => 'supplier', 'supplier_id' => $sup['id'],
            'source_type' => 'inv_doc', 'source_id' => $docId], $lines, $userId);
        foreach ($rows as $r) {
            kmaInvApplyMovement($pdo, $items, $r[0], $docId, 'purchase', $in['date'], $r[1], $r[3], $vid, $no, $userId);
        }
        $pdo->prepare('UPDATE inv_documents SET voucher_id=? WHERE id=?')->execute([$vid, $docId]);
        kmaAccAudit($pdo, $userId, 'create', 'inv_doc', $docId, ['no' => $no, 'type' => 'purchase', 'total' => kmaAccDec($total)]);
        return ['id' => $docId, 'duplicate' => false];
    });
}

/** Opening stock: Dr inventory, Cr opening balance equity. $in: date, items[[item_id, qty, unit_cost]], reason, idem */
function kmaInvOpeningStock(PDO $pdo, array $in, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $in, $userId) {
        if ($ex = kmaInvDocByIdem($pdo, isset($in['idem']) ? $in['idem'] : '')) { return ['id' => $ex, 'duplicate' => true]; }
        kmaAccAssertDateOpen($pdo, $in['date']);
        kmaInvCheckLines($in['items']);
        $items = kmaInvLockItems($pdo, array_column($in['items'], 'item_id'));
        $total = 0; $byAcc = []; $rows = [];
        foreach ($in['items'] as $l) {
            $it = $items[(int)$l['item_id']]; kmaInvAssertUsable($it);
            $qty = (int)$l['qty']; $uc = (int)$l['unit_cost'];
            if ($qty <= 0 || $uc <= 0) { throw new KmaAccException('Quantity and unit cost must be greater than zero.'); }
            $lt = kmaAccMulQtyCents($qty, $uc);
            if ($lt <= 0) { throw new KmaAccException('Line value is too small.'); }
            $total += $lt; kmaInvAdd($byAcc, $it['inventory_account_id'], $lt);
            $rows[] = [$it['id'], $qty, $uc, $lt];
        }
        list($docId, $no) = kmaInvNewDoc($pdo, 'opening_stock', 'OPS', ['date' => $in['date'], 'total' => $total, 'reason' => isset($in['reason']) ? $in['reason'] : 'Opening stock', 'idem' => isset($in['idem']) ? $in['idem'] : null], $userId);
        $insI = $pdo->prepare('INSERT INTO inv_document_items (doc_id, item_id, qty, unit_cost, line_total) VALUES (?,?,?,?,?)');
        foreach ($rows as $r) { $insI->execute([$docId, $r[0], kmaAccDecQty($r[1]), kmaAccDec($r[2]), kmaAccDec($r[3])]); }
        $lines = [];
        foreach ($byAcc as $aid => $amt) { $lines[] = ['account_id' => $aid, 'head_id' => null, 'debit' => $amt, 'credit' => 0, 'narration' => $no]; }
        $lines[] = ['account_id' => kmaAccSystemAccountId($pdo, 'opening_equity'), 'head_id' => null, 'debit' => 0, 'credit' => $total, 'narration' => $no];
        $vid = kmaAccPostVoucher($pdo, ['type' => 'opening_stock', 'date' => $in['date'], 'narration' => 'Opening stock ' . $no, 'reference_no' => $no,
            'source_type' => 'inv_doc', 'source_id' => $docId], $lines, $userId);
        foreach ($rows as $r) { kmaInvApplyMovement($pdo, $items, $r[0], $docId, 'opening', $in['date'], $r[1], $r[3], $vid, $no, $userId); }
        $pdo->prepare('UPDATE inv_documents SET voucher_id=? WHERE id=?')->execute([$vid, $docId]);
        kmaAccAudit($pdo, $userId, 'create', 'inv_doc', $docId, ['no' => $no, 'type' => 'opening_stock', 'total' => kmaAccDec($total)]);
        return ['id' => $docId, 'duplicate' => false];
    });
}

/* ═════════════ Purchase return ═════════════ */

function kmaInvPurchaseReturnable(PDO $pdo, $purchaseDocId)
{
    $st = $pdo->prepare("SELECT x.id, x.item_id, x.qty, x.unit_cost, x.line_total, i.name, i.sku, i.unit,
              COALESCE((SELECT SUM(r.qty) FROM inv_document_items r JOIN inv_documents d ON d.id=r.doc_id
                        WHERE r.ref_item_id=x.id AND d.status='posted' AND d.doc_type='purchase_return'),0) AS ret_qty,
              COALESCE((SELECT SUM(r.line_total) FROM inv_document_items r JOIN inv_documents d ON d.id=r.doc_id
                        WHERE r.ref_item_id=x.id AND d.status='posted' AND d.doc_type='purchase_return'),0) AS ret_val
           FROM inv_document_items x JOIN inv_items i ON i.id=x.item_id WHERE x.doc_id=? ORDER BY x.id");
    $st->execute([(int)$purchaseDocId]);
    return $st->fetchAll();
}

/** $in: date, purchase_id, items[[purchase_item_id, qty(milli)]], reason, idem */
function kmaInvPurchaseReturn(PDO $pdo, array $in, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $in, $userId) {
        if ($ex = kmaInvDocByIdem($pdo, isset($in['idem']) ? $in['idem'] : '')) { return ['id' => $ex, 'duplicate' => true]; }
        kmaAccAssertDateOpen($pdo, $in['date']);
        $st = $pdo->prepare('SELECT * FROM inv_documents WHERE id=? FOR UPDATE'); $st->execute([(int)$in['purchase_id']]); $pur = $st->fetch();
        if (!$pur || $pur['doc_type'] !== 'purchase' || $pur['status'] !== 'posted') { throw new KmaAccException('Select a valid posted purchase.'); }
        if ($in['date'] < $pur['doc_date']) { throw new KmaAccException('Return date cannot be before the purchase date.'); }
        $avail = [];
        foreach (kmaInvPurchaseReturnable($pdo, $pur['id']) as $r) { $avail[(int)$r['id']] = $r; }
        $reqLines = [];
        foreach ($in['items'] as $l) { $reqLines[] = ['item_id' => isset($avail[(int)$l['purchase_item_id']]) ? $avail[(int)$l['purchase_item_id']]['item_id'] : 0] + $l; }
        kmaInvCheckLines($reqLines);
        $items = kmaInvLockItems($pdo, array_column($reqLines, 'item_id'));
        $total = 0; $byAcc = []; $rows = [];
        foreach ($in['items'] as $l) {
            $pi = isset($avail[(int)$l['purchase_item_id']]) ? $avail[(int)$l['purchase_item_id']] : null;
            if (!$pi) { throw new KmaAccException('A returned line does not belong to this purchase.'); }
            $qty = (int)$l['qty']; if ($qty <= 0) { throw new KmaAccException('Return quantity must be greater than zero.'); }
            $boughtM = kmaAccMilli($pi['qty']); $retM = kmaAccMilli($pi['ret_qty']);
            if ($qty > $boughtM - $retM) { throw new KmaAccException('Return quantity for "' . $pi['name'] . '" exceeds what can still be returned.'); }
            $uc = kmaAccCents($pi['unit_cost']);
            $val = ($qty === $boughtM - $retM) ? kmaAccCents($pi['line_total']) - kmaAccCents($pi['ret_val']) : kmaAccMulQtyCents($qty, $uc);
            if ($val <= 0) { throw new KmaAccException('Return value is too small.'); }
            $it = $items[(int)$pi['item_id']];
            $total += $val; kmaInvAdd($byAcc, $it['inventory_account_id'], $val);
            $rows[] = [(int)$pi['item_id'], $qty, $uc, $val, (int)$pi['id']];
        }
        list($docId, $no) = kmaInvNewDoc($pdo, 'purchase_return', 'PRT', ['date' => $in['date'], 'supplier_id' => $pur['supplier_id'], 'ref_doc_id' => $pur['id'],
            'total' => $total, 'reason' => isset($in['reason']) ? $in['reason'] : '', 'idem' => isset($in['idem']) ? $in['idem'] : null], $userId);
        $insI = $pdo->prepare('INSERT INTO inv_document_items (doc_id, item_id, qty, unit_cost, line_total, ref_item_id) VALUES (?,?,?,?,?,?)');
        foreach ($rows as $r) { $insI->execute([$docId, $r[0], kmaAccDecQty($r[1]), kmaAccDec($r[2]), kmaAccDec($r[3]), $r[4]]); }
        $lines = [['account_id' => kmaAccSystemAccountId($pdo, 'supplier_payable'), 'head_id' => null, 'debit' => $total, 'credit' => 0, 'narration' => $no]];
        foreach ($byAcc as $aid => $amt) { $lines[] = ['account_id' => $aid, 'head_id' => null, 'debit' => 0, 'credit' => $amt, 'narration' => $no]; }
        $vid = kmaAccPostVoucher($pdo, ['type' => 'purchase_return', 'date' => $in['date'], 'narration' => 'Purchase return ' . $no . ' (of ' . $pur['doc_no'] . ')',
            'reference_no' => $pur['doc_no'], 'party_type' => 'supplier', 'supplier_id' => $pur['supplier_id'], 'source_type' => 'inv_doc', 'source_id' => $docId], $lines, $userId);
        foreach ($rows as $r) { kmaInvApplyMovement($pdo, $items, $r[0], $docId, 'purchase_return', $in['date'], -$r[1], -$r[3], $vid, $no, $userId); }
        $pdo->prepare('UPDATE inv_documents SET voucher_id=? WHERE id=?')->execute([$vid, $docId]);
        kmaAccAudit($pdo, $userId, 'create', 'inv_doc', $docId, ['no' => $no, 'type' => 'purchase_return', 'total' => kmaAccDec($total)]);
        return ['id' => $docId, 'duplicate' => false];
    });
}

/* ═════════════ Issue (consumption) and Sale ═════════════ */

/** $in: date, head_id (expense head), items[[item_id, qty]], party_name, reason, idem */
function kmaInvIssue(PDO $pdo, array $in, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $in, $userId) {
        if ($ex = kmaInvDocByIdem($pdo, isset($in['idem']) ? $in['idem'] : '')) { return ['id' => $ex, 'duplicate' => true]; }
        kmaAccAssertDateOpen($pdo, $in['date']);
        $h = kmaAccHead($pdo, $in['head_id']);
        if (!$h || $h['head_kind'] !== 'expense' || !$h['is_active'] || !$h['account_active']) { throw new KmaAccException('Select an active expense head.'); }
        kmaInvCheckLines($in['items']);
        $items = kmaInvLockItems($pdo, array_column($in['items'], 'item_id'));
        $total = 0; $byAcc = []; $rows = [];
        foreach ($in['items'] as $l) {
            $it = $items[(int)$l['item_id']]; kmaInvAssertUsable($it);
            if ($it['item_type'] === 'fixed_asset') { throw new KmaAccException('"' . $it['name'] . '" is a fixed asset; use a stock adjustment to write it off.'); }
            $qty = (int)$l['qty']; if ($qty <= 0) { throw new KmaAccException('Quantity must be greater than zero.'); }
            $cost = kmaInvIssueCost($it['qty_m'], $it['val_c'], $qty);
            if ($cost <= 0) { throw new KmaAccException('"' . $it['name'] . '" has no stock value to issue.'); }
            $total += $cost; kmaInvAdd($byAcc, $it['inventory_account_id'], $cost);
            $rows[] = [$it['id'], $qty, $cost];
        }
        list($docId, $no) = kmaInvNewDoc($pdo, 'issue', 'ISS', ['date' => $in['date'], 'head_id' => $h['id'], 'party_name' => isset($in['party_name']) ? $in['party_name'] : '',
            'total' => $total, 'reason' => isset($in['reason']) ? $in['reason'] : '', 'idem' => isset($in['idem']) ? $in['idem'] : null], $userId);
        $insI = $pdo->prepare('INSERT INTO inv_document_items (doc_id, item_id, qty, unit_cost, line_total) VALUES (?,?,?,?,?)');
        foreach ($rows as $r) { $insI->execute([$docId, $r[0], kmaAccDecQty($r[1]), kmaAccDec(intdiv($r[2] * 1000 + intdiv($r[1], 2), max(1, $r[1]))), kmaAccDec($r[2])]); }
        $lines = [['account_id' => $h['account_id'], 'head_id' => $h['id'], 'debit' => $total, 'credit' => 0, 'narration' => $no]];
        foreach ($byAcc as $aid => $amt) { $lines[] = ['account_id' => $aid, 'head_id' => null, 'debit' => 0, 'credit' => $amt, 'narration' => $no]; }
        $vid = kmaAccPostVoucher($pdo, ['type' => 'stock_issue', 'date' => $in['date'], 'narration' => 'Stock issue ' . $no, 'reference_no' => $no,
            'party_name' => isset($in['party_name']) ? $in['party_name'] : '', 'source_type' => 'inv_doc', 'source_id' => $docId], $lines, $userId);
        foreach ($rows as $r) { kmaInvApplyMovement($pdo, $items, $r[0], $docId, 'issue', $in['date'], -$r[1], -$r[2], $vid, $no, $userId); }
        $pdo->prepare('UPDATE inv_documents SET voucher_id=? WHERE id=?')->execute([$vid, $docId]);
        kmaAccAudit($pdo, $userId, 'create', 'inv_doc', $docId, ['no' => $no, 'type' => 'issue', 'cost' => kmaAccDec($total)]);
        return ['id' => $docId, 'duplicate' => false];
    });
}

/** Sale of resale items for cash/bank. $in: date, head_id (income head), account_id, items[[item_id, qty, unit_price(cents)]], student_id|0, party_name, idem */
function kmaInvSale(PDO $pdo, array $in, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $in, $userId) {
        if ($ex = kmaInvDocByIdem($pdo, isset($in['idem']) ? $in['idem'] : '')) { return ['id' => $ex, 'duplicate' => true]; }
        kmaAccAssertDateOpen($pdo, $in['date']);
        $h = kmaAccHead($pdo, $in['head_id']);
        if (!$h || !in_array($h['head_kind'], ['income', 'fee'], true) || !$h['is_active'] || !$h['account_active']) { throw new KmaAccException('Select an active income head.'); }
        $cash = kmaAccAssertCashAccount($pdo, $in['account_id']);
        $studentId = !empty($in['student_id']) ? (int)kmaAccAssertStudent($pdo, $in['student_id'])['id'] : null;
        kmaInvCheckLines($in['items']);
        $items = kmaInvLockItems($pdo, array_column($in['items'], 'item_id'));
        $saleTotal = 0; $cogs = 0; $byAcc = []; $rows = [];
        foreach ($in['items'] as $l) {
            $it = $items[(int)$l['item_id']]; kmaInvAssertUsable($it);
            if ($it['item_type'] !== 'resale') { throw new KmaAccException('"' . $it['name'] . '" is not a resale item.'); }
            $qty = (int)$l['qty']; $price = (int)$l['unit_price'];
            if ($qty <= 0 || $price <= 0) { throw new KmaAccException('Quantity and sale price must be greater than zero.'); }
            $cost = kmaInvIssueCost($it['qty_m'], $it['val_c'], $qty);
            $sale = kmaAccMulQtyCents($qty, $price);
            if ($sale <= 0 || $cost <= 0) { throw new KmaAccException('Line value is too small.'); }
            $saleTotal += $sale; $cogs += $cost; kmaInvAdd($byAcc, $it['inventory_account_id'], $cost);
            $rows[] = [$it['id'], $qty, $cost, $price, $sale];
        }
        list($docId, $no) = kmaInvNewDoc($pdo, 'sale', 'SAL', ['date' => $in['date'], 'head_id' => $h['id'], 'account_id' => $cash['id'], 'student_id' => $studentId,
            'party_name' => $studentId ? null : (isset($in['party_name']) ? $in['party_name'] : ''), 'paid' => $saleTotal, 'total' => $cogs,
            'reason' => isset($in['reason']) ? $in['reason'] : '', 'idem' => isset($in['idem']) ? $in['idem'] : null], $userId);
        $insI = $pdo->prepare('INSERT INTO inv_document_items (doc_id, item_id, qty, unit_cost, line_total, sale_unit_price, sale_total) VALUES (?,?,?,?,?,?,?)');
        foreach ($rows as $r) { $insI->execute([$docId, $r[0], kmaAccDecQty($r[1]), kmaAccDec(intdiv($r[2] * 1000 + intdiv($r[1], 2), max(1, $r[1]))), kmaAccDec($r[2]), kmaAccDec($r[3]), kmaAccDec($r[4])]); }
        $lines = [
            ['account_id' => $cash['id'], 'head_id' => null, 'debit' => $saleTotal, 'credit' => 0, 'narration' => $no],
            ['account_id' => $h['account_id'], 'head_id' => $h['id'], 'debit' => 0, 'credit' => $saleTotal, 'narration' => $no],
            ['account_id' => kmaAccSystemAccountId($pdo, 'cogs'), 'head_id' => null, 'debit' => $cogs, 'credit' => 0, 'narration' => $no],
        ];
        foreach ($byAcc as $aid => $amt) { $lines[] = ['account_id' => $aid, 'head_id' => null, 'debit' => 0, 'credit' => $amt, 'narration' => $no]; }
        $vid = kmaAccPostVoucher($pdo, ['type' => 'stock_sale', 'date' => $in['date'], 'narration' => 'Stock sale ' . $no, 'reference_no' => $no,
            'party_type' => $studentId ? 'student' : 'other', 'student_id' => $studentId, 'party_name' => $studentId ? null : (isset($in['party_name']) ? $in['party_name'] : ''),
            'source_type' => 'inv_doc', 'source_id' => $docId], $lines, $userId);
        foreach ($rows as $r) { kmaInvApplyMovement($pdo, $items, $r[0], $docId, 'sale', $in['date'], -$r[1], -$r[2], $vid, $no, $userId); }
        $pdo->prepare('UPDATE inv_documents SET voucher_id=? WHERE id=?')->execute([$vid, $docId]);
        kmaAccAudit($pdo, $userId, 'create', 'inv_doc', $docId, ['no' => $no, 'type' => 'sale', 'sale' => kmaAccDec($saleTotal), 'cogs' => kmaAccDec($cogs)]);
        return ['id' => $docId, 'duplicate' => false];
    });
}

/* ═════════════ Physical count / adjustment ═════════════ */

/** $in: date, items[[item_id, counted(milli >=0), unit_cost(cents|0, only used when stock has no value)]], reason (required), idem */
function kmaInvAdjust(PDO $pdo, array $in, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $in, $userId) {
        if ($ex = kmaInvDocByIdem($pdo, isset($in['idem']) ? $in['idem'] : '')) { return ['id' => $ex, 'duplicate' => true]; }
        kmaAccAssertDateOpen($pdo, $in['date']);
        $reason = kmaAccCleanText(isset($in['reason']) ? $in['reason'] : '', 255);
        if ($reason === '') { throw new KmaAccException('A reason is required for stock adjustment.'); }
        kmaInvCheckLines($in['items']);
        $items = kmaInvLockItems($pdo, array_column($in['items'], 'item_id'));
        $rows = []; $gain = 0; $loss = 0; $byAccDr = []; $byAccCr = [];
        foreach ($in['items'] as $l) {
            $it = $items[(int)$l['item_id']]; kmaInvAssertUsable($it);
            $counted = (int)$l['counted']; $diff = $counted - $it['qty_m'];
            if ($diff === 0) { continue; }
            if ($diff < 0) {
                $val = kmaInvIssueCost($it['qty_m'], $it['val_c'], -$diff);
                $loss += $val; kmaInvAdd($byAccCr, $it['inventory_account_id'], $val);
                $rows[] = [$it['id'], $diff, -$val, $it['qty_m'], $counted, 0];
            } else {
                if ($it['qty_m'] > 0 && $it['val_c'] > 0) { $val = intdiv(2 * $diff * $it['val_c'] + $it['qty_m'], 2 * $it['qty_m']); $uc = 0; }
                else { $uc = (int)$l['unit_cost']; if ($uc <= 0) { throw new KmaAccException('Enter a unit cost for "' . $it['name'] . '" (it has no stock value yet).'); } $val = kmaAccMulQtyCents($diff, $uc); }
                if ($val <= 0) { throw new KmaAccException('Adjustment value is too small for "' . $it['name'] . '".'); }
                $gain += $val; kmaInvAdd($byAccDr, $it['inventory_account_id'], $val);
                $rows[] = [$it['id'], $diff, $val, $it['qty_m'], $counted, $uc];
            }
        }
        if (!$rows) { throw new KmaAccException('Counted quantities match the system: nothing to adjust.'); }
        list($docId, $no) = kmaInvNewDoc($pdo, 'adjustment', 'ADJ', ['date' => $in['date'], 'total' => $gain + $loss, 'reason' => $reason, 'idem' => isset($in['idem']) ? $in['idem'] : null], $userId);
        $insI = $pdo->prepare('INSERT INTO inv_document_items (doc_id, item_id, qty, unit_cost, line_total, system_qty, counted_qty) VALUES (?,?,?,?,?,?,?)');
        foreach ($rows as $r) { $insI->execute([$docId, $r[0], kmaAccDecQty($r[1]), kmaAccDec($r[5]), kmaAccDec(abs($r[2])), kmaAccDecQty($r[3]), kmaAccDecQty($r[4])]); }
        $adjAcc = kmaAccSystemAccountId($pdo, 'stock_adjustment');
        $lines = [];
        foreach ($byAccDr as $aid => $amt) { $lines[] = ['account_id' => $aid, 'head_id' => null, 'debit' => $amt, 'credit' => 0, 'narration' => $no]; }
        foreach ($byAccCr as $aid => $amt) { $lines[] = ['account_id' => $aid, 'head_id' => null, 'debit' => 0, 'credit' => $amt, 'narration' => $no]; }
        if ($gain > 0) { $lines[] = ['account_id' => $adjAcc, 'head_id' => null, 'debit' => 0, 'credit' => $gain, 'narration' => $no]; }
        if ($loss > 0) { $lines[] = ['account_id' => $adjAcc, 'head_id' => null, 'debit' => $loss, 'credit' => 0, 'narration' => $no]; }
        $vid = kmaAccPostVoucher($pdo, ['type' => 'stock_adjust', 'date' => $in['date'], 'narration' => 'Stock adjustment ' . $no . ': ' . $reason, 'reference_no' => $no,
            'source_type' => 'inv_doc', 'source_id' => $docId], $lines, $userId);
        foreach ($rows as $r) { kmaInvApplyMovement($pdo, $items, $r[0], $docId, 'adjustment', $in['date'], $r[1], $r[2], $vid, $reason, $userId); }
        $pdo->prepare('UPDATE inv_documents SET voucher_id=? WHERE id=?')->execute([$vid, $docId]);
        kmaAccAudit($pdo, $userId, 'create', 'inv_doc', $docId, ['no' => $no, 'type' => 'adjustment', 'gain' => kmaAccDec($gain), 'loss' => kmaAccDec($loss)]);
        return ['id' => $docId, 'duplicate' => false];
    });
}

/* ═════════════ Supplier payments ═════════════ */

/** Supplier ledger balance (cents): positive = we owe the supplier. */
function kmaInvSupplierBalance(PDO $pdo, $supplierId)
{
    $st = $pdo->prepare('SELECT COALESCE(SUM(l.credit),0) - COALESCE(SUM(l.debit),0) FROM acc_voucher_lines l JOIN acc_vouchers v ON v.id=l.voucher_id
                         WHERE l.account_id=? AND v.supplier_id=?');
    $st->execute([kmaAccSystemAccountId($pdo, 'supplier_payable'), (int)$supplierId]);
    return kmaAccCents($st->fetchColumn());
}

/** $in: date, supplier_id, account_id, amount(cents), direction 'pay'|'refund', reference_no, narration */
function kmaInvSupplierPayment(PDO $pdo, array $in, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $in, $userId) {
        $st = $pdo->prepare('SELECT * FROM inv_suppliers WHERE id=? FOR UPDATE'); $st->execute([(int)$in['supplier_id']]); $sup = $st->fetch();
        if (!$sup) { throw new KmaAccException('Select a supplier.'); }
        $cash = kmaAccAssertCashAccount($pdo, $in['account_id']);
        $amount = (int)$in['amount']; if ($amount <= 0) { throw new KmaAccException('Amount must be greater than zero.'); }
        $bal = kmaInvSupplierBalance($pdo, $sup['id']);
        $pay = (isset($in['direction']) ? $in['direction'] : 'pay') === 'pay';
        if ($pay && $amount > $bal) { throw new KmaAccException('Payment exceeds the payable balance (' . kmaAccFmt($bal) . ').'); }
        if (!$pay && $amount > -$bal) { throw new KmaAccException('Refund exceeds the supplier credit balance (' . kmaAccFmt(max(0, -$bal)) . ').'); }
        $payable = kmaAccSystemAccountId($pdo, 'supplier_payable');
        $lines = $pay
            ? [['account_id' => $payable, 'head_id' => null, 'debit' => $amount, 'credit' => 0], ['account_id' => $cash['id'], 'head_id' => null, 'debit' => 0, 'credit' => $amount]]
            : [['account_id' => $cash['id'], 'head_id' => null, 'debit' => $amount, 'credit' => 0], ['account_id' => $payable, 'head_id' => null, 'debit' => 0, 'credit' => $amount]];
        return kmaAccPostVoucher($pdo, ['type' => 'purchase_payment', 'date' => $in['date'],
            'narration' => ($pay ? 'Payment to ' : 'Refund from ') . $sup['name'] . (!empty($in['narration']) ? ' — ' . $in['narration'] : ''),
            'reference_no' => isset($in['reference_no']) ? $in['reference_no'] : '', 'party_type' => 'supplier', 'supplier_id' => $sup['id'],
            'source_type' => 'supplier_payment'], $lines, $userId);
    });
}

/* ═════════════ Reverse a stock document ═════════════ */

function kmaInvReverseDoc(PDO $pdo, $docId, $reason, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $docId, $reason, $userId) {
        $st = $pdo->prepare('SELECT * FROM inv_documents WHERE id=? FOR UPDATE'); $st->execute([(int)$docId]); $d = $st->fetch();
        if (!$d) { throw new KmaAccException('Document not found.'); }
        if ($d['status'] !== 'posted') { throw new KmaAccException('This document is already reversed.'); }
        if ($d['doc_type'] === 'purchase') {
            $c = $pdo->prepare("SELECT COUNT(*) FROM inv_documents WHERE ref_doc_id=? AND doc_type='purchase_return' AND status='posted'");
            $c->execute([$d['id']]);
            if ((int)$c->fetchColumn() > 0) { throw new KmaAccException('This purchase has returns. Reverse the returns first.'); }
        }
        kmaAccAssertDateOpen($pdo, date('Y-m-d'));
        $ms = $pdo->prepare('SELECT * FROM inv_stock_movements WHERE doc_id=? AND movement_type <> ? ORDER BY id DESC');
        $ms->execute([$d['id'], 'reversal']);
        $moves = $ms->fetchAll();
        $items = kmaInvLockItems($pdo, array_column($moves, 'item_id'));
        $rid = kmaAccReverseVoucher($pdo, $d['voucher_id'], $reason, $userId, true);
        foreach ($moves as $m) {
            kmaInvApplyMovement($pdo, $items, (int)$m['item_id'], (int)$d['id'], 'reversal', date('Y-m-d'),
                -kmaAccMilli($m['qty_change']), -kmaAccCents($m['value_change']), $rid, 'Reversal of ' . $d['doc_no'], $userId);
        }
        $pdo->prepare("UPDATE inv_documents SET status='reversed', reversal_voucher_id=? WHERE id=?")->execute([$rid, $d['id']]);
        kmaAccAudit($pdo, $userId, 'reverse', 'inv_doc', (int)$d['id'], ['reason' => kmaAccCleanText($reason, 150)]);
        return $rid;
    });
}

/* ═════════════ Items / categories / suppliers lifecycle ═════════════ */

function kmaInvItemHasMovements(PDO $pdo, $itemId)
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM inv_stock_movements WHERE item_id=?'); $st->execute([(int)$itemId]);
    return (int)$st->fetchColumn() > 0;
}

function kmaInvSaveCategory(PDO $pdo, $id, array $in, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $id, $in, $userId) {
        $name = kmaAccValidName($in['name']);
        if (!$name) { throw new KmaAccException('Category name must be 2–100 characters.'); }
        $desc = kmaAccCleanText(isset($in['description']) ? $in['description'] : '', 255);
        $exp = !empty($in['default_expense_head_id']) ? (int)$in['default_expense_head_id'] : null;
        $inc = !empty($in['default_income_head_id']) ? (int)$in['default_income_head_id'] : null;
        if ($exp) { $h = kmaAccHead($pdo, $exp); if (!$h || $h['head_kind'] !== 'expense') { throw new KmaAccException('Default expense head is invalid.'); } }
        if ($inc) { $h = kmaAccHead($pdo, $inc); if (!$h || !in_array($h['head_kind'], ['income', 'fee'], true)) { throw new KmaAccException('Default income head is invalid.'); } }
        if ($id) {
            $st = $pdo->prepare('SELECT * FROM inv_categories WHERE id=? FOR UPDATE'); $st->execute([(int)$id]); $c = $st->fetch();
            if (!$c) { throw new KmaAccException('Category not found.'); }
            $used = $pdo->prepare('SELECT COUNT(*) FROM inv_stock_movements m JOIN inv_items i ON i.id=m.item_id WHERE i.category_id=?'); $used->execute([(int)$id]);
            $isUsed = (int)$used->fetchColumn() > 0;
            $type = $c['item_type']; $accId = (int)$c['inventory_account_id']; $code = $c['code'];
            if (!$isUsed) {
                $code = kmaAccValidCode($in['code']); if (!$code) { throw new KmaAccException('Code: 2–30 chars, A–Z 0–9 . _ - only.'); }
                $type = $in['item_type']; $accId = (int)$in['inventory_account_id'];
            } elseif (strtoupper(trim($in['code'])) !== $c['code'] || $in['item_type'] !== $c['item_type'] || (int)$in['inventory_account_id'] !== (int)$c['inventory_account_id']) {
                throw new KmaAccException('This category already has stock movements: code, type and inventory account are locked.');
            }
            kmaInvAssertCategoryAccount($pdo, $type, $accId);
            $dup = $pdo->prepare('SELECT COUNT(*) FROM inv_categories WHERE id<>? AND (code=? OR name=?)'); $dup->execute([(int)$id, $code, $name]);
            if ((int)$dup->fetchColumn() > 0) { throw new KmaAccException('Another category already uses this code or name.'); }
            $pdo->prepare('UPDATE inv_categories SET code=?, name=?, item_type=?, inventory_account_id=?, default_expense_head_id=?, default_income_head_id=?, description=? WHERE id=?')
                ->execute([$code, $name, $type, $accId, $exp, $inc, $desc ?: null, (int)$id]);
            kmaAccAudit($pdo, $userId, 'update', 'inv_category', (int)$id, ['name' => $name]);
            return (int)$id;
        }
        $code = kmaAccValidCode($in['code']); if (!$code) { throw new KmaAccException('Code: 2–30 chars, A–Z 0–9 . _ - only.'); }
        if (!in_array($in['item_type'], ['consumable', 'resale', 'fixed_asset'], true)) { throw new KmaAccException('Select an item type.'); }
        kmaInvAssertCategoryAccount($pdo, $in['item_type'], (int)$in['inventory_account_id']);
        $dup = $pdo->prepare('SELECT COUNT(*) FROM inv_categories WHERE code=? OR name=?'); $dup->execute([$code, $name]);
        if ((int)$dup->fetchColumn() > 0) { throw new KmaAccException('A category with this code or name already exists.'); }
        $pdo->prepare('INSERT INTO inv_categories (code, name, item_type, inventory_account_id, default_expense_head_id, default_income_head_id, description, created_by) VALUES (?,?,?,?,?,?,?,?)')
            ->execute([$code, $name, $in['item_type'], (int)$in['inventory_account_id'], $exp, $inc, $desc ?: null, (int)$userId]);
        $nid = (int)$pdo->lastInsertId();
        kmaAccAudit($pdo, $userId, 'create', 'inv_category', $nid, ['code' => $code, 'name' => $name]);
        return $nid;
    });
}
function kmaInvAssertCategoryAccount(PDO $pdo, $type, $accountId)
{
    $a = kmaAccAccount($pdo, $accountId);
    if (!$a || !$a['is_active'] || $a['nature'] !== 'asset' || $a['cash_type']) { throw new KmaAccException('Select an active asset ledger account (not cash / bank).'); }
    if ($type === 'fixed_asset' && !$a['is_control']) { /* allowed: any asset account */ }
}

function kmaInvSaveItem(PDO $pdo, $id, array $in, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $id, $in, $userId) {
        $name = kmaAccCleanText($in['name'], 150);
        if (mb_strlen($name) < 2) { throw new KmaAccException('Item name must be at least 2 characters.'); }
        $unit = kmaAccCleanText($in['unit'], 20); if ($unit === '') { throw new KmaAccException('Unit is required (e.g. pcs, box).'); }
        $min = kmaAccParseQty(isset($in['min_stock']) && $in['min_stock'] !== '' ? $in['min_stock'] : '0', true);
        if ($min === null) { throw new KmaAccException('Minimum stock is invalid.'); }
        $price = null;
        if (isset($in['sale_price']) && trim($in['sale_price']) !== '') {
            $price = kmaAccParseMoney($in['sale_price']);
            if ($price === null) { throw new KmaAccException('Sale price is invalid.'); }
        }
        $desc = kmaAccCleanText(isset($in['description']) ? $in['description'] : '', 255);
        $catId = (int)$in['category_id'];
        $sku = strtoupper(trim((string)$in['sku']));
        if (!preg_match('/^[A-Z0-9][A-Z0-9._-]{1,39}$/', $sku)) { throw new KmaAccException('SKU: 2–40 chars, A–Z 0–9 . _ - only.'); }
        $cat = $pdo->prepare('SELECT * FROM inv_categories WHERE id=?'); $cat->execute([$catId]); $c = $cat->fetch();
        if (!$c) { throw new KmaAccException('Select a category.'); }
        if ($id) {
            $st = $pdo->prepare('SELECT * FROM inv_items WHERE id=? FOR UPDATE'); $st->execute([(int)$id]); $it = $st->fetch();
            if (!$it) { throw new KmaAccException('Item not found.'); }
            if (kmaInvItemHasMovements($pdo, $id) && ($sku !== $it['sku'] || $catId !== (int)$it['category_id'] || $unit !== $it['unit'])) {
                throw new KmaAccException('This item has stock movements: SKU, category and unit are locked.');
            }
            $dup = $pdo->prepare('SELECT COUNT(*) FROM inv_items WHERE sku=? AND id<>?'); $dup->execute([$sku, (int)$id]);
            if ((int)$dup->fetchColumn() > 0) { throw new KmaAccException('This SKU already exists.'); }
            $pdo->prepare('UPDATE inv_items SET category_id=?, sku=?, name=?, unit=?, min_stock=?, sale_price=?, description=? WHERE id=?')
                ->execute([$catId, $sku, $name, $unit, kmaAccDecQty($min), $price === null ? null : kmaAccDec($price), $desc ?: null, (int)$id]);
            kmaAccAudit($pdo, $userId, 'update', 'inv_item', (int)$id, ['name' => $name]);
            return (int)$id;
        }
        if (!$c['is_active']) { throw new KmaAccException('The selected category is disabled.'); }
        $dup = $pdo->prepare('SELECT COUNT(*) FROM inv_items WHERE sku=?'); $dup->execute([$sku]);
        if ((int)$dup->fetchColumn() > 0) { throw new KmaAccException('This SKU already exists.'); }
        $pdo->prepare('INSERT INTO inv_items (category_id, sku, name, unit, min_stock, sale_price, description, created_by) VALUES (?,?,?,?,?,?,?,?)')
            ->execute([$catId, $sku, $name, $unit, kmaAccDecQty($min), $price === null ? null : kmaAccDec($price), $desc ?: null, (int)$userId]);
        $nid = (int)$pdo->lastInsertId();
        kmaAccAudit($pdo, $userId, 'create', 'inv_item', $nid, ['sku' => $sku, 'name' => $name]);
        return $nid;
    });
}

function kmaInvSaveSupplier(PDO $pdo, $id, array $in, $userId)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $id, $in, $userId) {
        $name = kmaAccCleanText($in['name'], 150);
        if (mb_strlen($name) < 2) { throw new KmaAccException('Supplier name must be at least 2 characters.'); }
        $phone = kmaAccCleanText(isset($in['phone']) ? $in['phone'] : '', 30);
        $email = kmaAccCleanText(isset($in['email']) ? $in['email'] : '', 120);
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { throw new KmaAccException('Enter a valid email.'); }
        $addr = kmaAccCleanText(isset($in['address']) ? $in['address'] : '', 255);
        $dup = $pdo->prepare('SELECT COUNT(*) FROM inv_suppliers WHERE name=? AND id<>?'); $dup->execute([$name, (int)$id]);
        if ((int)$dup->fetchColumn() > 0) { throw new KmaAccException('A supplier with this name already exists.'); }
        if ($id) {
            $pdo->prepare('UPDATE inv_suppliers SET name=?, phone=?, email=?, address=? WHERE id=?')->execute([$name, $phone ?: null, $email ?: null, $addr ?: null, (int)$id]);
            kmaAccAudit($pdo, $userId, 'update', 'inv_supplier', (int)$id, ['name' => $name]);
            return (int)$id;
        }
        $pdo->prepare('INSERT INTO inv_suppliers (name, phone, email, address, created_by) VALUES (?,?,?,?,?)')->execute([$name, $phone ?: null, $email ?: null, $addr ?: null, (int)$userId]);
        $nid = (int)$pdo->lastInsertId();
        kmaAccAudit($pdo, $userId, 'create', 'inv_supplier', $nid, ['name' => $name]);
        return $nid;
    });
}

function kmaInvToggle(PDO $pdo, $table, $id, $userId)
{
    if (!in_array($table, ['inv_items', 'inv_categories', 'inv_suppliers'], true)) { throw new KmaAccException('Invalid target.'); }
    return kmaAccTransaction($pdo, function () use ($pdo, $table, $id, $userId) {
        $st = $pdo->prepare("SELECT * FROM $table WHERE id=? FOR UPDATE"); $st->execute([(int)$id]); $r = $st->fetch();
        if (!$r) { throw new KmaAccException('Record not found.'); }
        $new = $r['is_active'] ? 0 : 1;
        if ($new === 1 && $table === 'inv_items') {
            $c = $pdo->prepare('SELECT is_active FROM inv_categories WHERE id=?'); $c->execute([$r['category_id']]);
            if (!(int)$c->fetchColumn()) { throw new KmaAccException('Enable the item category first.'); }
        }
        $pdo->prepare("UPDATE $table SET is_active=? WHERE id=?")->execute([$new, (int)$id]);
        kmaAccAudit($pdo, $userId, $new ? 'enable' : 'disable', $table, (int)$id, []);
        return $new;
    });
}

function kmaInvDelete(PDO $pdo, $table, $id, $userId)
{
    if (!in_array($table, ['inv_items', 'inv_categories', 'inv_suppliers'], true)) { throw new KmaAccException('Invalid target.'); }
    kmaAccTransaction($pdo, function () use ($pdo, $table, $id, $userId) {
        $st = $pdo->prepare("SELECT * FROM $table WHERE id=? FOR UPDATE"); $st->execute([(int)$id]); $r = $st->fetch();
        if (!$r) { throw new KmaAccException('Record not found.'); }
        $refs = 0;
        if ($table === 'inv_items') {
            $refs = (int)kmaInvCount($pdo, 'SELECT COUNT(*) FROM inv_document_items WHERE item_id=?', [$id]) + (int)kmaInvCount($pdo, 'SELECT COUNT(*) FROM inv_stock_movements WHERE item_id=?', [$id]);
        } elseif ($table === 'inv_categories') {
            $refs = (int)kmaInvCount($pdo, 'SELECT COUNT(*) FROM inv_items WHERE category_id=?', [$id]);
        } else {
            $refs = (int)kmaInvCount($pdo, 'SELECT COUNT(*) FROM inv_documents WHERE supplier_id=?', [$id]) + (int)kmaInvCount($pdo, 'SELECT COUNT(*) FROM acc_vouchers WHERE supplier_id=?', [$id]);
        }
        if ($refs > 0) { throw new KmaAccException('Cannot delete: it is referenced by existing records. Disable it instead.'); }
        $pdo->prepare("DELETE FROM $table WHERE id=?")->execute([(int)$id]);
        kmaAccAudit($pdo, $userId, 'delete', $table, (int)$id, []);
    });
}
function kmaInvCount(PDO $pdo, $sql, array $p)
{
    $st = $pdo->prepare($sql); $st->execute($p); return (int)$st->fetchColumn();
}
