<?php
/**
 * KMA — admin/views/accounts-setup.php  |  PHP 7.2
 * System Check & Installer for the Accounts / Inventory module.
 * Works even when the module tables are missing (that is its job).
 * Shows exactly what is wrong and lets a super admin run the migration from the browser.
 */
require_once dirname(dirname(__DIR__)) . '/config/db.php';
require_once dirname(dirname(__DIR__)) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/acc_ui.php';

requireAdminLogin();
requirePermission('accounts', 'edit');
$pdo  = getDB();
$self = BASE_URL . '/admin/views/accounts-setup.php';
$pageTitle = 'System Check | KMA Admin'; $currentAdminPage = 'accounts-config'; $pageCss = 'accounting.css';
$isSuper = isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'super_admin';
$uid = (int)$_SESSION['admin_id'];
$migrationFiles = glob(dirname(dirname(__DIR__)) . '/database/migrations/*.sql'); sort($migrationFiles);

$tables = ['acc_groups', 'acc_accounts', 'acc_heads', 'acc_settings', 'acc_sequences', 'acc_audit_log', 'inv_suppliers', 'acc_vouchers', 'acc_voucher_lines',
           'fee_invoices', 'fee_invoice_items', 'fee_payments', 'fee_payment_allocations', 'inv_categories', 'inv_items', 'inv_documents', 'inv_document_items', 'inv_stock_movements',
           'student_profiles', 'student_class_history', 'student_notes', 'student_documents'];

/** Split a migration file into statements (comments removed). */
function setupStatements($file)
{
    $sql = file_get_contents($file);
    $lines = [];
    foreach (preg_split('/\r?\n/', $sql) as $l) { if (preg_match('/^\s*--/', $l)) { continue; } $lines[] = $l; }
    $parts = preg_split('/;\s*(\r?\n|$)/', implode("\n", $lines));
    $out = [];
    foreach ($parts as $p) { $p = trim($p); if ($p !== '') { $out[] = $p; } }
    return $out;
}

$result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) { accFlash('Security check failed.', 'error'); accRedirect($self); }
    if (!$isSuper) { accFlash('Only a super admin can install / repair the module.', 'error'); accRedirect($self); }
    if (isset($_POST['post_action']) && $_POST['post_action'] === 'install') {
        if (!$migrationFiles) { accRedirect($self, 'No migration files found in database/migrations.', 'error'); }
        $result = []; $okN = 0; $errN = 0;
        foreach ($migrationFiles as $mf) {
            foreach (setupStatements($mf) as $stmt) {
                try { $pdo->exec($stmt); $result[] = [true, $stmt, '']; $okN++; }
                catch (PDOException $e) { $result[] = [false, '[' . basename($mf) . '] ' . $stmt, $e->getMessage()]; $errN++; }
            }
        }
        $_SESSION['setup_result'] = ['ok' => $okN, 'err' => $errN, 'rows' => array_map(function ($r) { return [$r[0], mb_substr(preg_replace('/\s+/', ' ', $r[1]), 0, 110), mb_substr($r[2], 0, 400)]; }, array_filter($result, function ($r) { return !$r[0]; }))];
        accFlash($errN === 0 ? 'Installation finished: ' . $okN . ' steps completed, no errors.' : 'Installation finished with ' . $errN . ' error(s). See the list below and send it to your developer.', $errN === 0 ? 'success' : 'error');
        accRedirect($self);
    }
}
$setupResult = isset($_SESSION['setup_result']) ? $_SESSION['setup_result'] : null; unset($_SESSION['setup_result']);

/* ── checks ── */
$checks = [];
$checks[] = [version_compare(PHP_VERSION, '7.2.0', '>='), 'PHP version', PHP_VERSION . ' (needs 7.2+)'];
foreach (['pdo_mysql', 'mbstring', 'json'] as $ext) { $checks[] = [extension_loaded($ext), 'PHP extension: ' . $ext, extension_loaded($ext) ? 'loaded' : 'MISSING — enable it in php.ini']; }
$dbv = ''; $mode = '';
try { $dbv = (string)$pdo->query('SELECT VERSION()')->fetchColumn(); $mode = (string)$pdo->query('SELECT @@sql_mode')->fetchColumn(); } catch (Exception $e) { }
$checks[] = [$dbv !== '', 'Database server', $dbv ?: 'cannot read version'];
$missing = [];
foreach ($tables as $t) { try { $pdo->query("SELECT 1 FROM `$t` LIMIT 1"); } catch (Exception $e) { $missing[] = $t; } }
$checks[] = [!$missing, 'Module tables (' . count($tables) . ')', $missing ? 'MISSING: ' . implode(', ', $missing) : 'all present'];
$ready = !$missing;
$ver = '';
if ($ready) { try { $ver = kmaAccSetting($pdo, 'schema_version', ''); } catch (Exception $e) { } }
$checks[] = [!$ready || $ver !== '', 'Schema version', $ver ?: ($ready ? 'not recorded — run Install / Repair once' : 'n/a')];
if ($ready) {
    $n = (int)$pdo->query('SELECT COUNT(*) FROM acc_accounts')->fetchColumn(); $checks[] = [$n > 0, 'Chart of accounts', $n . ' ledger accounts'];
    $n = (int)$pdo->query('SELECT COUNT(*) FROM acc_heads WHERE is_active=1')->fetchColumn(); $checks[] = [$n > 0, 'Categories (fee / income / expense)', $n . ' active'];
    $n = (int)$pdo->query("SELECT COUNT(*) FROM acc_accounts WHERE cash_type IS NOT NULL AND is_active=1")->fetchColumn(); $checks[] = [$n > 0, 'Cash / bank accounts', $n . ' active'];
    foreach (['cash', 'student_receivable', 'inventory_stock', 'fixed_assets', 'supplier_payable', 'opening_equity', 'fee_discount', 'stock_adjustment', 'cogs'] as $k) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM acc_accounts WHERE system_key=? AND is_active=1'); $st->execute([$k]);
        if ((int)$st->fetchColumn() === 0) { $checks[] = [false, 'System account "' . $k . '"', 'missing — run Install / Repair']; }
    }
    $n = (int)$pdo->query("SELECT COUNT(*) FROM admissions WHERE status='enrolled'")->fetchColumn(); $checks[] = [$n > 0, 'Enrolled students', $n . ' (fees can only be billed to enrolled students)'];
    $np = (int)$pdo->query("SELECT COUNT(*) FROM admissions a WHERE a.status='enrolled' AND NOT EXISTS (SELECT 1 FROM student_profiles p WHERE p.student_id=a.id)")->fetchColumn();
    $checks[] = [true, 'Students without a profile row', $np . ' (created automatically when the Students page opens)'];
    foreach (kmaAccIntegrityCheck($pdo) as $c) { $checks[] = [$c[1], 'Books check: ' . $c[0], $c[2]]; }
    /* real write test, rolled back — proves the DB accepts our inserts */
    try {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO acc_settings (key_name, value) VALUES (?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)')->execute(['_selftest', 'x']);
        $pdo->prepare('INSERT INTO acc_sequences (seq_key, seq_year, last_no) VALUES (?,?,1) ON DUPLICATE KEY UPDATE last_no = last_no + 1')->execute(['_selftest', 2000]);
        $pdo->rollBack();
        $checks[] = [true, 'Database write test', 'OK (rolled back)'];
    } catch (Exception $e) { if ($pdo->inTransaction()) { $pdo->rollBack(); } $checks[] = [false, 'Database write test', $e->getMessage()]; }
}
$allOk = true; foreach ($checks as $c) { if (!$c[0]) { $allOk = false; } }

require_once dirname(__DIR__) . '/includes/admin_header.php';
?>
<div class="mb-5"><h1 class="text-lg font-bold text-kma-dark dark:text-white"><?php echo accTb('System Check', 'সিস্টেম চেক'); ?></h1>
  <p class="text-kma-muted text-xs mt-0.5"><?php echo accTb('If anything does not save or look right, this page shows exactly why.', 'কিছু সেভ না হলে বা ঠিক না দেখালে এই পেজে কারণ দেখা যাবে।'); ?></p></div>
<?php echo accFlashHtml(); ?>
<?php if ($setupResult && $setupResult['err']): ?>
<div class="admin-card p-4 mb-4"><h2 class="text-sm font-bold mb-2 text-kma-dark dark:text-white"><?php echo accTb('Installation errors', 'ইনস্টলেশন ত্রুটি'); ?></h2>
  <?php foreach ($setupResult['rows'] as $r): ?><div class="text-xs mb-2"><div class="font-mono text-kma-muted"><?php echo h($r[1]); ?></div><div class="text-red-600"><?php echo h($r[2]); ?></div></div><?php endforeach; ?></div>
<?php endif; ?>

<div class="acc-banner <?php echo $allOk ? 'is-ok' : 'is-warn'; ?>"><i class="bi <?php echo $allOk ? 'bi-patch-check-fill' : 'bi-exclamation-triangle-fill'; ?>"></i>
  <div class="acc-banner-msg"><?php echo $allOk ? accTb('Everything looks good. The module is installed and working.', 'সব ঠিক আছে। মডিউল ইনস্টল ও চালু আছে।') : accTb('Some checks need attention (marked in red below).', 'কিছু বিষয় ঠিক করতে হবে (নিচে লাল চিহ্নিত)।'); ?></div></div>

<div class="admin-card overflow-hidden mb-5"><div class="overflow-x-auto"><table><thead><tr><th><?php echo accTb('Check', 'যাচাই'); ?></th><th><?php echo accTb('Result', 'ফলাফল'); ?></th><th></th></tr></thead><tbody>
<?php foreach ($checks as $c): ?><tr><td class="text-xs font-semibold"><?php echo h($c[1]); ?></td><td class="text-xs"><?php echo h($c[2]); ?></td><td><?php echo $c[0] ? '<span class="badge bg-green-100 text-green-700">OK</span>' : '<span class="badge bg-red-100 text-red-700">Problem</span>'; ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<div class="admin-card p-4 mb-5"><div class="text-xs text-kma-muted break-all"><strong>sql_mode:</strong> <?php echo h($mode ?: '—'); ?></div></div>

<div class="admin-card p-5 max-w-2xl">
  <h2 class="text-sm font-bold mb-1 text-kma-dark dark:text-white"><?php echo accTb('Install / Repair', 'ইনস্টল / মেরামত'); ?></h2>
  <p class="acc-help mb-3"><?php echo accTb('Creates any missing tables and starter data. It never deletes data and is safe to run again. Take a database backup first.', 'যা নেই সেই টেবিল ও শুরুর ডেটা তৈরি করে। কোনো ডেটা মোছে না, আবার চালালেও সমস্যা নেই। আগে ব্যাকআপ নিন।'); ?></p>
  <?php if ($isSuper): ?>
  <form method="POST" action="<?php echo $self; ?>" data-confirm="Run the installation / repair now? (Take a backup first.)"><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="install"/>
    <button type="submit" class="btn-primary"><i class="bi bi-tools"></i> <?php echo accTb('Run Install / Repair', 'ইনস্টল / মেরামত চালান'); ?></button></form>
  <?php else: ?><p class="acc-help"><?php echo accTb('Only a super admin can run this.', 'শুধু সুপার অ্যাডমিন চালাতে পারবেন।'); ?></p><?php endif; ?>
</div>
<script src="<?php echo BASE_URL; ?>/assets/js/accounting.js"></script>
<?php require_once dirname(__DIR__) . '/includes/admin_footer.php'; ?>
