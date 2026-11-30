<?php
/**
 * KMA — admin/includes/acc_ui.php  |  PHP 7.2
 * Shared bootstrap + view helpers for the Accounts & Inventory pages.
 * Include AFTER config/db.php and config/app.php.
 */
require_once dirname(dirname(__DIR__)) . '/config/accounting.php';
require_once dirname(dirname(__DIR__)) . '/config/inventory.php';

/** Bilingual inline text (matches the admin EN/BN toggle). */
function accTb($en, $bn)
{
    return '<span data-i18n-en>' . h($en) . '</span><span data-i18n-bn>' . h($bn) . '</span>';
}

function accCsrf()
{
    return '<input type="hidden" name="csrf_token" value="' . h(generateCsrfToken()) . '"/>';
}

/* ── session flash (one-time message, no URL text injection) ── */
function accFlash($msg, $type = 'success')
{
    $_SESSION['acc_flash'] = ['m' => (string)$msg, 't' => $type === 'error' ? 'error' : 'success'];
    if ($type === 'error' && $_SERVER['REQUEST_METHOD'] === 'POST') { accRememberPost(); }
}
/** Keep what the user typed so a failed submit does not lose the form. */
function accRememberPost()
{
    $keep = $_POST;
    unset($keep['csrf_token'], $keep['idem'], $keep['post_action']);
    $_SESSION['acc_old'] = $keep;
}
function accOldLoad()
{
    static $old = null;
    if ($old === null) {
        $old = isset($_SESSION['acc_old']) && is_array($_SESSION['acc_old']) ? $_SESSION['acc_old'] : [];
        unset($_SESSION['acc_old']);
    }
    return $old;
}
function accOld($k, $default = '')
{
    $o = accOldLoad();
    return isset($o[$k]) && is_string($o[$k]) ? $o[$k] : $default;
}
/** Old repeater rows as a data attribute value (JSON), or ''. */
function accOldRowsAttr($k)
{
    $o = accOldLoad();
    if (!isset($o[$k]) || !is_array($o[$k])) { return ''; }
    $rows = [];
    foreach ($o[$k] as $r) { if (is_array($r)) { $rows[] = array_map(function ($x) { return is_string($x) ? $x : ''; }, $r); } }
    return h(json_encode(array_values($rows), JSON_UNESCAPED_UNICODE));
}
function accBanner($msg, $type = 'success')
{
    $err = $type === 'error';
    return '<div class="acc-banner ' . ($err ? 'is-error' : 'is-ok') . '" role="' . ($err ? 'alert' : 'status') . '"><i class="bi '
         . ($err ? 'bi-exclamation-octagon-fill' : 'bi-check-circle-fill') . '"></i><div class="acc-banner-msg">' . h($msg)
         . '</div><button type="button" class="acc-banner-x" data-dismiss aria-label="Close"><i class="bi bi-x-lg"></i></button></div>';
}
function accFlashHtml()
{
    if (empty($_SESSION['acc_flash'])) { return ''; }
    $f = $_SESSION['acc_flash']; unset($_SESSION['acc_flash']);
    return accBanner($f['m'], $f['t']);
}
function accRedirect($url, $msg = null, $type = 'success')
{
    if ($msg !== null) { accFlash($msg, $type); }
    header('Location: ' . $url);
    exit;
}

/* ── one-time form tokens (double-submit protection) ── */
function accIdemField()
{
    if (empty($_SESSION['acc_idem']) || !is_array($_SESSION['acc_idem'])) { $_SESSION['acc_idem'] = []; }
    if (count($_SESSION['acc_idem']) > 40) { $_SESSION['acc_idem'] = array_slice($_SESSION['acc_idem'], -20, null, true); }
    $tok = bin2hex(random_bytes(16));
    $_SESSION['acc_idem'][$tok] = time();
    return '<input type="hidden" name="idem" value="' . h($tok) . '"/>';
}
function accIdemValid($tok)
{
    return is_string($tok) && preg_match('/^[a-f0-9]{32}$/', $tok) && isset($_SESSION['acc_idem'][$tok]);
}
function accIdemBurn($tok) { unset($_SESSION['acc_idem'][$tok]); }

/**
 * Common POST guard. Returns the validated POST array or null (after flashing) on CSRF/permission failure.
 */
function accPostGuard($module, $action)
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { return null; }
    if (!verifyCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
        accFlash('Security check failed. Please try again.', 'error'); return false;
    }
    if (!hasPermission($module, $action)) {
        accFlash('You do not have permission to do this.', 'error'); return false;
    }
    return true;
}

/** Run a write; turn engine exceptions into a flash. Returns result or false. */
function accRun($fn)
{
    try {
        return $fn();
    } catch (KmaAccException $e) {
        accFlash($e->getMessage(), 'error');
    } catch (PDOException $e) {
        error_log('KMA accounting DB error: ' . $e->getMessage());
        $detail = (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'super_admin') ? ' [Technical detail: ' . mb_substr($e->getMessage(), 0, 300) . ']' : '';
        if ($e->getCode() === '23000') { accFlash('This record conflicts with existing data (duplicate or in use). Nothing was saved.' . $detail, 'error'); }
        else { accFlash('A database error occurred. Nothing was saved. Open Accounts → System Check.' . $detail, 'error'); }
    } catch (Throwable $e) {
        error_log('KMA accounting error: ' . $e->getMessage());
        $detail = (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'super_admin') ? ' [Technical detail: ' . mb_substr($e->getMessage(), 0, 300) . ']' : '';
        accFlash('Unexpected error. Nothing was saved.' . $detail, 'error');
    }
    return false;
}

/** Shared page prologue: login, permission, DB, migration check. Returns $pdo. */
function accBoot($module, $page, $title)
{
    global $pageTitle, $currentAdminPage, $pageCss;
    requireAdminLogin();
    requirePermission($module, 'read');
    $pdo = getDB();
    $pageTitle = $title . ' | KMA Admin';
    $currentAdminPage = $page;
    $pageCss = 'accounting.css';
    return $pdo;
}

function accNotReadyPage()
{
    require_once dirname(__FILE__) . '/admin_header.php';
    echo '<div class="admin-card p-8 text-center"><i class="bi bi-database-exclamation text-4xl text-amber-500 block mb-3"></i>'
       . '<h1 class="text-lg font-bold text-kma-dark dark:text-white mb-2">' . accTb('Accounting database not installed', 'অ্যাকাউন্টিং ডাটাবেজ ইনস্টল করা হয়নি') . '</h1>'
       . '<p class="text-sm text-kma-muted max-w-xl mx-auto">' . accTb('Import database/migrations/2026_11_07_001_accounting_inventory.sql in phpMyAdmin (after taking a backup), then reload this page.',
            'ব্যাকআপ নেওয়ার পর phpMyAdmin-এ database/migrations/2026_11_07_001_accounting_inventory.sql ইমপোর্ট করুন, তারপর পেজ রিলোড করুন।') . '</p></div>';
    require_once dirname(__FILE__) . '/admin_footer.php';
    exit;
}

/** Sub-navigation tabs, same look as the Settings tabs. $tabs: [key => [url, en, bn, icon]] */
function accTabs(array $tabs, $active)
{
    $o = '<div class="flex gap-0 mb-5 bg-white dark:bg-gray-800 rounded-xl overflow-x-auto shadow-sm border border-kma-border dark:border-gray-700 acc-tabs">';
    foreach ($tabs as $k => $t) {
        $on = $k === $active;
        $o .= '<a href="' . h($t[0]) . '" class="flex-1 min-w-[110px] flex items-center justify-center gap-1.5 py-3 px-2 text-xs font-semibold transition-colors border-b-[3px] whitespace-nowrap '
            . ($on ? 'border-accent text-accent bg-accent-light dark:bg-accent/10' : 'border-transparent text-kma-muted hover:text-accent') . '">'
            . '<i class="bi ' . h($t[3]) . '"></i><span>' . accTb($t[1], $t[2]) . '</span></a>';
    }
    return $o . '</div>';
}
function accAccountsTabs($active)
{
    $b = BASE_URL . '/admin/views/';
    $tabs = [
        'vouchers' => [$b . 'accounts.php', 'Home', 'হোম', 'bi-house-fill'],
        'fees'     => [$b . 'accounts-fees.php', 'Student Fees', 'শিক্ষার্থী ফি', 'bi-receipt'],
        'reports'  => [$b . 'accounts-reports.php', 'Reports', 'রিপোর্ট', 'bi-bar-chart-line-fill'],
        'config'   => [$b . 'accounts-config.php', 'Settings', 'সেটিংস', 'bi-sliders'],
    ];
    if (!hasPermission('accounts', 'edit')) { unset($tabs['config']); }
    return accTabs($tabs, $active);
}
function accInventoryTabs($active)
{
    $b = BASE_URL . '/admin/views/';
    $tabs = [
        'stock'   => [$b . 'inventory.php', 'Stock & Items', 'স্টক ও আইটেম', 'bi-box-seam'],
        'docs'    => [$b . 'inventory-docs.php', 'Purchases & Stock Moves', 'ক্রয় ও স্টক মুভমেন্ট', 'bi-arrow-left-right'],
        'reports' => [$b . 'inventory-reports.php', 'Reports', 'রিপোর্ট', 'bi-bar-chart-line-fill'],
        'config'  => [$b . 'inventory-config.php', 'Categories & Suppliers', 'ক্যাটাগরি ও সরবরাহকারী', 'bi-sliders'],
    ];
    return accTabs($tabs, $active);
}

function accPager($page, $pages, $baseUrl)
{
    if ($pages <= 1) { return ''; }
    $sep = strpos($baseUrl, '?') === false ? '?' : '&';
    $o = '<div class="flex items-center justify-between px-5 py-3 border-t border-kma-border dark:border-gray-700"><span class="text-xs text-kma-muted">'
       . accTb('Page', 'পৃষ্ঠা') . ' ' . (int)$page . ' / ' . (int)$pages . '</span><div class="flex gap-1">';
    for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++) {
        $o .= '<a href="' . h($baseUrl . $sep . 'page=' . $p) . '" class="w-8 h-8 flex items-center justify-center rounded-lg text-xs font-bold transition-colors '
            . ($p === $page ? 'bg-accent text-white' : 'bg-kma-bg dark:bg-gray-700 text-kma-muted hover:bg-accent hover:text-white') . '">' . $p . '</a>';
    }
    return $o . '</div></div>';
}

function accStatCard($icon, $color, $value, $labelEn, $labelBn)
{
    return '<div class="admin-stat-card"><div class="flex items-center gap-3"><div class="w-11 h-11 rounded-xl ' . $color
         . ' flex items-center justify-center text-lg flex-shrink-0"><i class="bi ' . h($icon) . '"></i></div><div class="min-w-0">'
         . '<div class="text-lg font-bold text-kma-dark dark:text-white truncate">' . $value . '</div>'
         . '<div class="text-xs text-kma-muted">' . accTb($labelEn, $labelBn) . '</div></div></div></div>';
}

function accStatusBadge($status)
{
    $map = ['posted' => ['bg-green-100 text-green-700', 'Posted', 'পোস্টেড'], 'reversed' => ['bg-gray-200 text-gray-600', 'Reversed', 'রিভার্স'],
            'open' => ['bg-green-100 text-green-700', 'Open', 'চালু'], 'cancelled' => ['bg-gray-200 text-gray-600', 'Cancelled', 'বাতিল']];
    $m = isset($map[$status]) ? $map[$status] : ['bg-gray-100 text-gray-600', $status, $status];
    return '<span class="badge ' . $m[0] . '">' . accTb($m[1], $m[2]) . '</span>';
}
function accFeeStatusBadge($st)
{
    $map = ['paid' => ['bg-green-100 text-green-700', 'Paid', 'পরিশোধিত'], 'partial' => ['bg-amber-100 text-amber-700', 'Partial', 'আংশিক'],
            'unpaid' => ['bg-blue-100 text-blue-700', 'Unpaid', 'অপরিশোধিত'], 'overdue' => ['bg-red-100 text-red-700', 'Overdue', 'মেয়াদোত্তীর্ণ'],
            'cancelled' => ['bg-gray-200 text-gray-600', 'Cancelled', 'বাতিল']];
    $m = isset($map[$st]) ? $map[$st] : $map['unpaid'];
    return '<span class="badge ' . $m[0] . '">' . accTb($m[1], $m[2]) . '</span>';
}
function accActiveBadge($on)
{
    return $on ? '<span class="badge bg-green-100 text-green-700">' . accTb('Active', 'সক্রিয়') . '</span>'
               : '<span class="badge bg-gray-100 text-gray-500">' . accTb('Disabled', 'নিষ্ক্রিয়') . '</span>';
}

/** <option> list. $rows: [[value, label], ...] */
function accOptions(array $rows, $selected = null, $placeholder = null)
{
    $o = $placeholder !== null ? '<option value="">' . h($placeholder) . '</option>' : '';
    foreach ($rows as $r) {
        $o .= '<option value="' . h($r[0]) . '"' . ((string)$selected === (string)$r[0] ? ' selected' : '') . '>' . h($r[1]) . '</option>';
    }
    return $o;
}
function accCashOptions(PDO $pdo, $selected = null)
{
    $rows = [];
    foreach (kmaAccCashAccounts($pdo) as $a) { $rows[] = [$a['id'], $a['name'] . ' (' . ucfirst($a['cash_type']) . ')']; }
    return accOptions($rows, $selected);
}
function accStudentRows(PDO $pdo)
{
    $rows = [];
    foreach ($pdo->query("SELECT a.id, a.app_no, a.student_name_bn, a.student_name_en, c.class_name FROM admissions a
                          LEFT JOIN classes c ON c.id=a.apply_class_id WHERE a.status='enrolled' ORDER BY c.sort_order, a.student_name_en")->fetchAll() as $s) {
        $rows[] = [$s['id'], ($s['student_name_en'] ?: $s['student_name_bn']) . ' — ' . ($s['class_name'] ?: '') . ' (' . $s['app_no'] . ')'];
    }
    return $rows;
}

/** Valid Y-m-d from GET/POST or default. */
function accDateParam($v, $default)
{
    $v = trim((string)$v);
    return kmaAccValidDate($v) ? $v : $default;
}

/** Stream a CSV and exit. Cells starting with = + - @ are neutralised (formula injection). */
function accCsv($filename, array $headers, array $rows)
{
    $filename = preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $clean = function ($c) {
        $c = (string)$c;
        return ($c !== '' && strpos('=+-@', $c[0]) !== false && !preg_match('/^-?[\d.,]+$/', $c)) ? "'" . $c : $c;
    };
    fputcsv($out, array_map($clean, $headers));
    foreach ($rows as $r) { fputcsv($out, array_map($clean, $r)); }
    fclose($out);
    exit;
}

/** Render a generic report table. $cols: [[key, en, bn, align('l'|'r'), type('t'|'m'|'q')]] ; $rows: assoc arrays. $totals: assoc|null */
function accReportTable(array $cols, array $rows, $totals = null)
{
    if (!$rows) {
        return '<div class="py-12 text-center text-kma-muted text-sm"><i class="bi bi-inbox text-3xl block mb-2 opacity-30"></i>' . accTb('No data for this selection', 'এই নির্বাচনে কোনো তথ্য নেই') . '</div>';
    }
    $fmt = function ($c, $v) {
        if ($c[4] === 'm') { return $v === null || $v === '' ? '' : number_format((float)$v / 100, 2); }
        if ($c[4] === 'q') { return kmaAccFmtQty($v, true); }
        return h($v);
    };
    $o = '<div class="overflow-x-auto"><table class="acc-report"><thead><tr>';
    foreach ($cols as $c) { $o .= '<th class="' . ($c[3] === 'r' ? 'text-right' : '') . '">' . accTb($c[1], $c[2]) . '</th>'; }
    $o .= '</tr></thead><tbody>';
    foreach ($rows as $r) {
        $o .= '<tr>';
        foreach ($cols as $c) { $o .= '<td class="' . ($c[3] === 'r' ? 'text-right font-mono' : '') . '">' . $fmt($c, isset($r[$c[0]]) ? $r[$c[0]] : '') . '</td>'; }
        $o .= '</tr>';
    }
    if ($totals) {
        $o .= '<tr class="acc-total-row">';
        foreach ($cols as $c) { $o .= '<td class="' . ($c[3] === 'r' ? 'text-right font-mono' : '') . ' font-bold">' . (isset($totals[$c[0]]) ? $fmt($c, $totals[$c[0]]) : '') . '</td>'; }
        $o .= '</tr>';
    }
    return $o . '</tbody></table></div>';
}
/** CSV rows for accReportTable data (money/qty cells converted to plain decimals). */
function accReportCsv($filename, array $cols, array $rows, $totals = null)
{
    $heads = []; foreach ($cols as $c) { $heads[] = $c[1]; }
    $conv = function ($c, $v) {
        if ($c[4] === 'm') { return $v === null || $v === '' ? '' : kmaAccDec((int)$v); }
        if ($c[4] === 'q') { return kmaAccFmtQty($v, true); }
        return (string)$v;
    };
    $out = [];
    foreach ($rows as $r) { $line = []; foreach ($cols as $c) { $line[] = $conv($c, isset($r[$c[0]]) ? $r[$c[0]] : ''); } $out[] = $line; }
    if ($totals) { $line = []; foreach ($cols as $c) { $line[] = isset($totals[$c[0]]) ? $conv($c, $totals[$c[0]]) : ''; } $out[] = $line; }
    accCsv($filename, $heads, $out);
}

/** Item <option> rows: [id, "SKU — Name (qty unit)"] for active items; $types optional filter on item_type. */
function accItemRows(PDO $pdo, array $types = [], $withStock = true)
{
    $sql = 'SELECT i.id, i.sku, i.name, i.unit, i.qty_on_hand, c.item_type FROM inv_items i JOIN inv_categories c ON c.id=i.category_id WHERE i.is_active=1 AND c.is_active=1';
    $p = [];
    if ($types) { $sql .= ' AND c.item_type IN (' . implode(',', array_fill(0, count($types), '?')) . ')'; $p = $types; }
    $st = $pdo->prepare($sql . ' ORDER BY i.name');
    $st->execute($p);
    $rows = [];
    foreach ($st->fetchAll() as $i) { $rows[] = [$i['id'], $i['sku'] . ' — ' . $i['name'] . ($withStock ? ' (' . kmaAccFmtQty($i['qty_on_hand']) . ' ' . $i['unit'] . ')' : '')]; }
    return $rows;
}
/** Parse a "qty" repeater: rows[n][item_id, qty, price?]. Returns [rows, error|null]. */
function accParseItemRows($rows, $needPrice)
{
    $out = [];
    if (!is_array($rows)) { return [[], 'Add at least one item.']; }
    foreach ($rows as $r) {
        if (!is_array($r)) { continue; }
        $iid = (int)(isset($r['item_id']) ? $r['item_id'] : 0); $q = trim(isset($r['qty']) ? $r['qty'] : ''); $p = trim(isset($r['price']) ? $r['price'] : '');
        if ($iid === 0 && $q === '' && $p === '') { continue; }
        $qm = kmaAccParseQty($q);
        if ($iid === 0 || $qm === null) { return [[], 'Each row needs an item and a valid quantity (up to 3 decimals).']; }
        $row = ['item_id' => $iid, 'qty' => $qm];
        if ($needPrice) {
            $pc = kmaAccParseMoney($p);
            if ($pc === null) { return [[], 'Each row needs a valid price greater than zero.']; }
            $row['price'] = $pc;
        }
        $out[] = $row;
    }
    return [$out, $out ? null : 'Add at least one item.'];
}


/** Big friendly action tile. */
function accTile($href, $icon, $color, $en, $bn, $subEn = '', $subBn = '')
{
    return '<a href="' . h($href) . '" class="acc-tile"><span class="acc-tile-ico ' . $color . '"><i class="bi ' . h($icon) . '"></i></span>'
         . '<span class="acc-tile-txt"><span class="acc-tile-title">' . accTb($en, $bn) . '</span>'
         . ($subEn !== '' ? '<span class="acc-tile-sub">' . accTb($subEn, $subBn) . '</span>' : '') . '</span></a>';
}
/** Plain-language help box. */
function accHelpBox($en, $bn)
{
    return '<div class="acc-helpbox"><i class="bi bi-lightbulb-fill"></i><div>' . accTb($en, $bn) . '</div></div>';
}
