<?php
/**
 * KMA — admin/views/accounts-config.php  |  PHP 7.2
 * Configuration: heads (categories), ledger accounts, groups, books-closing date, audit trail.
 * Requires accounts "edit" permission (create/change); delete additionally needs "delete".
 */
require_once dirname(dirname(__DIR__)) . '/config/db.php';
require_once dirname(dirname(__DIR__)) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/acc_ui.php';

$pdo = accBoot('accounts', 'accounts-config', 'Accounts Configuration');
requirePermission('accounts', 'edit');
if (!kmaAccReady($pdo)) { accNotReadyPage(); }

$uid  = (int)$_SESSION['admin_id'];
$tab  = isset($_GET['tab']) && in_array($_GET['tab'], ['heads', 'accounts', 'groups', 'settings', 'audit'], true) ? $_GET['tab'] : 'heads';
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id   = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$self = BASE_URL . '/admin/views/accounts-config.php';
$isSuper = isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'super_admin';

/* ═══════════ POST ═══════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pa = isset($_POST['post_action']) ? $_POST['post_action'] : '';
    $need = strpos($pa, 'delete_') === 0 ? 'delete' : 'edit';
    if (accPostGuard('accounts', $need) !== true) { accRedirect($self . '?tab=' . $tab); }
    $rid = (int)(isset($_POST['record_id']) ? $_POST['record_id'] : 0);

    if ($pa === 'save_head') {
        $res = accRun(function () use ($pdo, $rid, $uid) {
            return kmaAccSaveHead($pdo, $rid, [
                'head_kind' => isset($_POST['head_kind']) ? $_POST['head_kind'] : '', 'code' => isset($_POST['code']) ? $_POST['code'] : '',
                'name' => isset($_POST['name']) ? $_POST['name'] : '', 'account_id' => (int)(isset($_POST['account_id']) ? $_POST['account_id'] : 0),
                'group_id' => (int)(isset($_POST['group_id']) ? $_POST['group_id'] : 0), 'description' => isset($_POST['description']) ? $_POST['description'] : '',
            ], $uid);
        });
        if ($res) { accRedirect($self . '?tab=heads', $rid ? 'Head updated.' : 'Head created.'); }
        accRedirect($self . '?tab=heads&action=' . ($rid ? 'edit&id=' . $rid : 'add'));
    }
    if ($pa === 'save_account') {
        $res = accRun(function () use ($pdo, $rid, $uid) {
            return kmaAccSaveAccount($pdo, $rid, [
                'group_id' => (int)(isset($_POST['group_id']) ? $_POST['group_id'] : 0), 'code' => isset($_POST['code']) ? $_POST['code'] : '',
                'name' => isset($_POST['name']) ? $_POST['name'] : '', 'cash_type' => isset($_POST['cash_type']) ? $_POST['cash_type'] : '',
                'description' => isset($_POST['description']) ? $_POST['description'] : '',
            ], $uid);
        });
        if ($res) { accRedirect($self . '?tab=accounts', $rid ? 'Account updated.' : 'Account created.'); }
        accRedirect($self . '?tab=accounts&action=' . ($rid ? 'edit&id=' . $rid : 'add'));
    }
    if ($pa === 'save_group') {
        $res = accRun(function () use ($pdo, $rid, $uid) {
            return kmaAccSaveGroup($pdo, $rid, [
                'code' => isset($_POST['code']) ? $_POST['code'] : '', 'name' => isset($_POST['name']) ? $_POST['name'] : '',
                'nature' => isset($_POST['nature']) ? $_POST['nature'] : '', 'parent_id' => (int)(isset($_POST['parent_id']) ? $_POST['parent_id'] : 0),
            ], $uid);
        });
        if ($res) { accRedirect($self . '?tab=groups', $rid ? 'Group updated.' : 'Group created.'); }
        accRedirect($self . '?tab=groups&action=' . ($rid ? 'edit&id=' . $rid : 'add'));
    }
    if (in_array($pa, ['toggle_head', 'toggle_account', 'toggle_group'], true)) {
        $tbl = ['toggle_head' => 'acc_heads', 'toggle_account' => 'acc_accounts', 'toggle_group' => 'acc_groups'][$pa];
        $r = accRun(function () use ($pdo, $tbl, $rid, $uid) { return kmaAccToggleActive($pdo, $tbl, $rid, $uid); });
        accRedirect($self . '?tab=' . $tab, $r === false ? null : ($r ? 'Enabled.' : 'Disabled. History is kept; it cannot be used for new entries.'));
    }
    if (in_array($pa, ['delete_head', 'delete_account', 'delete_group'], true)) {
        $tbl = ['delete_head' => 'acc_heads', 'delete_account' => 'acc_accounts', 'delete_group' => 'acc_groups'][$pa];
        $r = accRun(function () use ($pdo, $tbl, $rid, $uid) { kmaAccDeleteConfig($pdo, $tbl, $rid, $uid); return true; });
        accRedirect($self . '?tab=' . $tab, $r ? 'Deleted.' : null);
    }
    if ($pa === 'save_lock') {
        if (!$isSuper) { accRedirect($self . '?tab=settings', 'Only a super admin can change the books-closing date.', 'error'); }
        $d = trim(isset($_POST['lock_date']) ? $_POST['lock_date'] : '');
        if ($d !== '' && !kmaAccValidDate($d)) { accRedirect($self . '?tab=settings', 'Invalid date.', 'error'); }
        accRun(function () use ($pdo, $d, $uid) { kmaAccSetSetting($pdo, 'lock_date', $d); kmaAccAudit($pdo, $uid, 'update', 'setting', null, ['lock_date' => $d]); return true; });
        accRedirect($self . '?tab=settings', $d === '' ? 'Books reopened (no closing date).' : 'Books closed up to ' . $d . '.');
    }
    accRedirect($self . '?tab=' . $tab);
}

require_once dirname(__DIR__) . '/includes/admin_header.php';
$tabs = [
    'heads' => [$self . '?tab=heads', 'Categories', 'ক্যাটাগরি', 'bi-tags-fill'], 'accounts' => [$self . '?tab=accounts', 'Accounts (Advanced)', 'অ্যাকাউন্ট (অ্যাডভান্সড)', 'bi-journal-bookmark-fill'],
    'groups' => [$self . '?tab=groups', 'Groups (Advanced)', 'গ্রুপ (অ্যাডভান্সড)', 'bi-diagram-3-fill'], 'settings' => [$self . '?tab=settings', 'Books Closing', 'হিসাব বন্ধ', 'bi-lock-fill'],
    'audit' => [$self . '?tab=audit', 'Audit Trail', 'অডিট ট্রেইল', 'bi-clock-history'],
];
$natureLabel = ['asset' => 'Asset', 'liability' => 'Liability', 'equity' => 'Equity', 'income' => 'Income', 'expense' => 'Expense'];
$kindLabel = ['fee' => 'Fee', 'income' => 'Income', 'expense' => 'Expense'];
$groupRows = $pdo->query('SELECT id, code, name, nature, is_active FROM acc_groups ORDER BY code')->fetchAll();
?>
<div class="mb-5"><h1 class="text-lg font-bold text-kma-dark dark:text-white"><?php echo accTb('Accounts Configuration', 'অ্যাকাউন্টস কনফিগারেশন'); ?></h1>
  <p class="text-kma-muted text-xs mt-0.5"><?php echo accTb('A head is what staff pick (e.g. Monthly Fee). Each head maps to one ledger account that carries the balance.', 'হেড হলো যা কর্মীরা বাছাই করেন (যেমন: মাসিক ফি)। প্রতিটি হেড একটি লেজার অ্যাকাউন্টে যুক্ত থাকে।'); ?></p></div>
<?php echo accFlashHtml(); echo accAccountsTabs('config'); echo accTabs($tabs, $tab); ?>

<?php /* ═══════════════ HEADS ═══════════════ */
if ($tab === 'heads'):
  if ($action === 'add' || $action === 'edit'):
    $h = ['head_kind' => accOld('head_kind', 'expense'), 'code' => accOld('code'), 'name' => accOld('name'), 'account_id' => accOld('account_id'), 'description' => accOld('description')];
    $usage = null; $edit = false;
    if ($action === 'edit') { $row = kmaAccHead($pdo, $id); if (!$row) { accRedirect($self . '?tab=heads', 'Head not found.', 'error'); } $h = $row; $usage = kmaAccHeadUsage($pdo, $id); $edit = true; }
    $locked = $edit && $usage['total'] > 0;
    $accs = []; foreach ($pdo->query("SELECT a.id, a.code, a.name, g.nature FROM acc_accounts a JOIN acc_groups g ON g.id=a.group_id WHERE a.is_active=1 AND a.cash_type IS NULL AND a.is_control=0 AND g.nature IN ('income','expense') ORDER BY a.code")->fetchAll() as $a) { $accs[] = [$a['id'], $a['code'] . ' — ' . $a['name'] . ' (' . $a['nature'] . ')']; }
    $grps = []; foreach ($groupRows as $g) { if (in_array($g['nature'], ['income', 'expense'], true) && $g['is_active']) { $grps[] = [$g['id'], $g['code'] . ' — ' . $g['name'] . ' (' . $g['nature'] . ')']; } }
?>
<form method="POST" action="<?php echo $self; ?>?tab=heads" class="admin-card p-6 max-w-2xl">
  <?php echo accCsrf(); ?><input type="hidden" name="post_action" value="save_head"/><input type="hidden" name="record_id" value="<?php echo $edit ? (int)$id : 0; ?>"/>
  <h2 class="text-sm font-bold text-kma-dark dark:text-white mb-4"><?php echo $edit ? accTb('Edit head', 'হেড সম্পাদনা') : accTb('New head', 'নতুন হেড'); ?></h2>
  <?php if ($locked): ?><div class="acc-banner is-warn"><i class="bi bi-lock-fill"></i> <?php echo accTb('Used in ' . $usage['total'] . ' record(s): type, code and ledger mapping are locked. You can still rename it.', $usage['total'] . 'টি রেকর্ডে ব্যবহৃত: ধরন, কোড ও লেজার ম্যাপিং লক। শুধু নাম বদলানো যাবে।'); ?></div><?php endif; ?>
  <div class="grid sm:grid-cols-2 gap-4">
    <div><label class="form-label"><?php echo accTb('Type', 'ধরন'); ?> *</label>
      <select name="head_kind" class="form-input" <?php echo $edit ? 'disabled' : ''; ?>><?php foreach ($kindLabel as $k => $lb) { echo '<option value="' . $k . '"' . ($h['head_kind'] === $k ? ' selected' : '') . '>' . $lb . '</option>'; } ?></select>
      <div class="acc-help"><?php echo accTb('Fee = billed to students. Income / Expense = direct receipts and payments.', 'ফি = শিক্ষার্থীকে বিল। আয়/ব্যয় = সরাসরি প্রাপ্তি/পরিশোধ।'); ?></div></div>
    <div><label class="form-label"><?php echo accTb('Code', 'কোড'); ?> *</label><input type="text" name="code" class="form-input" maxlength="30" required <?php echo $locked ? 'readonly' : ''; ?> value="<?php echo h($h['code']); ?>" placeholder="LAB-FEE"/></div>
    <div class="sm:col-span-2"><label class="form-label"><?php echo accTb('Name', 'নাম'); ?> *</label><input type="text" name="name" class="form-input" maxlength="100" required value="<?php echo h($h['name']); ?>"/></div>
    <div class="sm:col-span-2"><label class="form-label"><?php echo accTb('Ledger account', 'লেজার অ্যাকাউন্ট'); ?></label>
      <select name="account_id" class="form-input" <?php echo $locked ? 'disabled' : ''; ?>>
        <?php if (!$edit): ?><option value="">+ Create a new ledger account automatically</option><?php endif; ?>
        <?php echo accOptions($accs, $h['account_id']); ?></select></div>
    <?php if (!$edit): ?><div class="sm:col-span-2"><label class="form-label"><?php echo accTb('Group for the new ledger account', 'নতুন অ্যাকাউন্টের গ্রুপ'); ?></label>
      <select name="group_id" class="form-input"><?php echo accOptions($grps, accOld('group_id')); ?></select><div class="acc-help"><?php echo accTb('Only used when creating a new account. Pick an Income group for fee/income heads, an Expense group for expense heads.', 'নতুন অ্যাকাউন্ট তৈরি হলে ব্যবহৃত। আয়/ফি হেডে Income গ্রুপ, ব্যয় হেডে Expense গ্রুপ।'); ?></div></div><?php endif; ?>
    <div class="sm:col-span-2"><label class="form-label"><?php echo accTb('Description', 'বিবরণ'); ?></label><input type="text" name="description" class="form-input" maxlength="255" value="<?php echo h($h['description']); ?>"/></div>
  </div>
  <div class="flex gap-3 mt-5 pt-4 border-t border-kma-border dark:border-gray-700"><button type="submit" class="btn-primary"><i class="bi bi-check-lg"></i> <?php echo accTb('Save', 'সংরক্ষণ'); ?></button><a href="<?php echo $self; ?>?tab=heads" class="btn-outline"><?php echo accTb('Cancel', 'বাতিল'); ?></a></div>
</form>
<?php else:
    $fk = isset($_GET['kind']) && isset($kindLabel[$_GET['kind']]) ? $_GET['kind'] : '';
    $st = $pdo->prepare('SELECT h.*, a.code AS acode, a.name AS aname FROM acc_heads h JOIN acc_accounts a ON a.id=h.account_id' . ($fk ? ' WHERE h.head_kind=?' : '') . ' ORDER BY h.head_kind, h.name');
    $st->execute($fk ? [$fk] : []); $rows = $st->fetchAll(); ?>
<div class="flex flex-wrap items-center justify-between gap-3 mb-3 acc-noprint">
  <div class="flex gap-2"><a href="<?php echo $self; ?>?tab=heads" class="btn-outline <?php echo $fk === '' ? 'font-bold' : ''; ?>">All</a>
    <?php foreach ($kindLabel as $k => $lb) { echo '<a href="' . $self . '?tab=heads&kind=' . $k . '" class="btn-outline">' . $lb . '</a>'; } ?></div>
  <a href="<?php echo $self; ?>?tab=heads&action=add" class="btn-primary"><i class="bi bi-plus-lg"></i> <?php echo accTb('New head', 'নতুন হেড'); ?></a></div>
<div class="admin-card overflow-hidden"><div class="overflow-x-auto"><table><thead><tr><th><?php echo accTb('Code', 'কোড'); ?></th><th><?php echo accTb('Name', 'নাম'); ?></th><th><?php echo accTb('Type', 'ধরন'); ?></th><th><?php echo accTb('Ledger account', 'লেজার অ্যাকাউন্ট'); ?></th><th><?php echo accTb('Used', 'ব্যবহার'); ?></th><th><?php echo accTb('Status', 'অবস্থা'); ?></th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): $u = kmaAccHeadUsage($pdo, (int)$r['id']); ?>
  <tr><td class="font-mono text-xs"><?php echo h($r['code']); ?></td><td class="text-xs font-semibold"><?php echo h($r['name']); ?></td><td class="text-xs"><?php echo h($kindLabel[$r['head_kind']]); ?></td>
    <td class="text-xs"><span class="font-mono text-kma-muted"><?php echo h($r['acode']); ?></span> <?php echo h($r['aname']); ?></td><td class="text-xs"><?php echo (int)$u['total']; ?></td><td><?php echo accActiveBadge($r['is_active']); ?></td>
    <td class="whitespace-nowrap"><a href="<?php echo $self; ?>?tab=heads&action=edit&id=<?php echo (int)$r['id']; ?>" class="text-accent text-xs"><i class="bi bi-pencil-fill"></i></a>
      <form method="POST" action="<?php echo $self; ?>?tab=heads" class="inline ml-2" data-confirm="<?php echo $r['is_active'] ? 'Disable this head? History is kept.' : 'Enable this head?'; ?>"><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="toggle_head"/><input type="hidden" name="record_id" value="<?php echo (int)$r['id']; ?>"/>
        <button type="submit" class="text-xs <?php echo $r['is_active'] ? 'text-amber-600' : 'text-green-600'; ?>" title="Enable/Disable"><i class="bi <?php echo $r['is_active'] ? 'bi-eye-slash-fill' : 'bi-eye-fill'; ?>"></i></button></form>
      <?php if ($u['total'] === 0 && hasPermission('accounts', 'delete')): ?><form method="POST" action="<?php echo $self; ?>?tab=heads" class="inline ml-2" data-confirm="Delete this unused head permanently?"><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="delete_head"/><input type="hidden" name="record_id" value="<?php echo (int)$r['id']; ?>"/><button type="submit" class="text-red-500 text-xs"><i class="bi bi-trash-fill"></i></button></form><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php endif;

/* ═══════════════ ACCOUNTS ═══════════════ */
elseif ($tab === 'accounts'):
  if ($action === 'add' || $action === 'edit'):
    $a = ['group_id' => accOld('group_id'), 'code' => accOld('code'), 'name' => accOld('name'), 'cash_type' => accOld('cash_type'), 'description' => accOld('description')]; $edit = false; $usage = null;
    if ($action === 'edit') { $row = kmaAccAccount($pdo, $id); if (!$row) { accRedirect($self . '?tab=accounts', 'Account not found.', 'error'); } $a = $row; $edit = true; $usage = kmaAccAccountUsage($pdo, $id); }
    $gopts = []; foreach ($groupRows as $g) { if ($g['is_active']) { $gopts[] = [$g['id'], $g['code'] . ' — ' . $g['name'] . ' (' . $g['nature'] . ')']; } } ?>
<form method="POST" action="<?php echo $self; ?>?tab=accounts" class="admin-card p-6 max-w-2xl">
  <?php echo accCsrf(); ?><input type="hidden" name="post_action" value="save_account"/><input type="hidden" name="record_id" value="<?php echo $edit ? (int)$id : 0; ?>"/>
  <h2 class="text-sm font-bold text-kma-dark dark:text-white mb-4"><?php echo $edit ? accTb('Edit ledger account', 'লেজার অ্যাকাউন্ট সম্পাদনা') : accTb('New ledger account', 'নতুন লেজার অ্যাকাউন্ট'); ?></h2>
  <?php if ($edit): ?><p class="acc-help mb-3"><?php echo accTb('Code, group and cash/bank type are fixed after creation. Name and description can change.', 'কোড, গ্রুপ ও ক্যাশ/ব্যাংক ধরন তৈরির পর বদলানো যায় না।'); ?></p><?php endif; ?>
  <div class="grid sm:grid-cols-2 gap-4">
    <div><label class="form-label"><?php echo accTb('Group', 'গ্রুপ'); ?> *</label><select name="group_id" class="form-input" <?php echo $edit ? 'disabled' : 'required'; ?>><?php echo accOptions($gopts, $a['group_id'], '— select —'); ?></select></div>
    <div><label class="form-label"><?php echo accTb('Code', 'কোড'); ?> *</label><input type="text" name="code" class="form-input" maxlength="30" required <?php echo $edit ? 'readonly' : ''; ?> value="<?php echo h($a['code']); ?>"/></div>
    <div class="sm:col-span-2"><label class="form-label"><?php echo accTb('Name', 'নাম'); ?> *</label><input type="text" name="name" class="form-input" maxlength="100" required value="<?php echo h($a['name']); ?>"/></div>
    <?php if (!$edit): ?><div class="sm:col-span-2"><label class="form-label"><?php echo accTb('Cash / bank type', 'ক্যাশ / ব্যাংক ধরন'); ?></label>
      <select name="cash_type" class="form-input"><option value="">Not a cash/bank account</option><option value="cash" <?php echo $a['cash_type'] === 'cash' ? 'selected' : ''; ?>>Cash</option><option value="bank" <?php echo $a['cash_type'] === 'bank' ? 'selected' : ''; ?>>Bank</option><option value="mobile" <?php echo $a['cash_type'] === 'mobile' ? 'selected' : ''; ?>>Mobile banking</option></select>
      <div class="acc-help"><?php echo accTb('Cash/bank accounts appear as payment methods (asset groups only).', 'ক্যাশ/ব্যাংক অ্যাকাউন্ট পেমেন্ট পদ্ধতি হিসেবে দেখাবে (শুধু অ্যাসেট গ্রুপে)।'); ?></div></div><?php endif; ?>
    <div class="sm:col-span-2"><label class="form-label"><?php echo accTb('Description', 'বিবরণ'); ?></label><input type="text" name="description" class="form-input" maxlength="255" value="<?php echo h($a['description']); ?>"/></div>
  </div>
  <div class="flex gap-3 mt-5 pt-4 border-t border-kma-border dark:border-gray-700"><button type="submit" class="btn-primary"><i class="bi bi-check-lg"></i> <?php echo accTb('Save', 'সংরক্ষণ'); ?></button><a href="<?php echo $self; ?>?tab=accounts" class="btn-outline"><?php echo accTb('Cancel', 'বাতিল'); ?></a></div>
</form>
<?php else:
    $rows = $pdo->query('SELECT a.*, g.name AS gname, g.nature FROM acc_accounts a JOIN acc_groups g ON g.id=a.group_id ORDER BY a.code')->fetchAll(); ?>
<div class="flex justify-end mb-3 acc-noprint"><a href="<?php echo $self; ?>?tab=accounts&action=add" class="btn-primary"><i class="bi bi-plus-lg"></i> <?php echo accTb('New account', 'নতুন অ্যাকাউন্ট'); ?></a></div>
<div class="admin-card overflow-hidden"><div class="overflow-x-auto"><table><thead><tr><th><?php echo accTb('Code', 'কোড'); ?></th><th><?php echo accTb('Name', 'নাম'); ?></th><th><?php echo accTb('Group', 'গ্রুপ'); ?></th><th class="text-right"><?php echo accTb('Balance (Dr−Cr)', 'ব্যালান্স'); ?></th><th><?php echo accTb('Status', 'অবস্থা'); ?></th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): $u = kmaAccAccountUsage($pdo, (int)$r['id']); $bal = kmaAccAccountBalance($pdo, (int)$r['id']); ?>
  <tr><td class="font-mono text-xs"><?php echo h($r['code']); ?></td><td class="text-xs font-semibold"><?php echo h($r['name']); ?><?php if ($r['cash_type']) { echo ' <span class="badge bg-blue-100 text-blue-700">' . h($r['cash_type']) . '</span>'; } if ($r['is_control']) { echo ' <span class="badge bg-purple-100 text-purple-700">control</span>'; } ?></td>
    <td class="text-xs"><?php echo h($r['gname']); ?> <span class="text-kma-muted">(<?php echo h($r['nature']); ?>)</span></td><td class="text-right font-mono text-xs"><?php echo kmaAccFmt($bal); ?></td><td><?php echo accActiveBadge($r['is_active']); ?></td>
    <td class="whitespace-nowrap"><a href="<?php echo $self; ?>?tab=accounts&action=edit&id=<?php echo (int)$r['id']; ?>" class="text-accent text-xs"><i class="bi bi-pencil-fill"></i></a>
      <?php if (!$r['system_key']): ?><form method="POST" action="<?php echo $self; ?>?tab=accounts" class="inline ml-2" data-confirm="Change enabled state?"><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="toggle_account"/><input type="hidden" name="record_id" value="<?php echo (int)$r['id']; ?>"/><button type="submit" class="text-xs <?php echo $r['is_active'] ? 'text-amber-600' : 'text-green-600'; ?>"><i class="bi <?php echo $r['is_active'] ? 'bi-eye-slash-fill' : 'bi-eye-fill'; ?>"></i></button></form>
      <?php if ($u['total'] === 0 && hasPermission('accounts', 'delete')): ?><form method="POST" action="<?php echo $self; ?>?tab=accounts" class="inline ml-2" data-confirm="Delete this unused account?"><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="delete_account"/><input type="hidden" name="record_id" value="<?php echo (int)$r['id']; ?>"/><button type="submit" class="text-red-500 text-xs"><i class="bi bi-trash-fill"></i></button></form><?php endif; else: ?><span class="text-[0.65rem] text-kma-muted ml-2">system</span><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php endif;

/* ═══════════════ GROUPS ═══════════════ */
elseif ($tab === 'groups'):
  if ($action === 'add' || $action === 'edit'):
    $g = ['code' => accOld('code'), 'name' => accOld('name'), 'nature' => accOld('nature', 'expense'), 'parent_id' => accOld('parent_id')]; $edit = false;
    if ($action === 'edit') { $st = $pdo->prepare('SELECT * FROM acc_groups WHERE id=?'); $st->execute([$id]); $row = $st->fetch(); if (!$row) { accRedirect($self . '?tab=groups', 'Group not found.', 'error'); } $g = $row; $edit = true; }
    $popts = []; foreach ($groupRows as $x) { $popts[] = [$x['id'], $x['code'] . ' — ' . $x['name']]; } ?>
<form method="POST" action="<?php echo $self; ?>?tab=groups" class="admin-card p-6 max-w-xl">
  <?php echo accCsrf(); ?><input type="hidden" name="post_action" value="save_group"/><input type="hidden" name="record_id" value="<?php echo $edit ? (int)$id : 0; ?>"/>
  <h2 class="text-sm font-bold text-kma-dark dark:text-white mb-4"><?php echo $edit ? accTb('Edit group', 'গ্রুপ সম্পাদনা') : accTb('New group', 'নতুন গ্রুপ'); ?></h2>
  <div class="grid sm:grid-cols-2 gap-4">
    <div><label class="form-label"><?php echo accTb('Code', 'কোড'); ?> *</label><input type="text" name="code" class="form-input" maxlength="20" required <?php echo $edit ? 'readonly' : ''; ?> value="<?php echo h($g['code']); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Name', 'নাম'); ?> *</label><input type="text" name="name" class="form-input" maxlength="100" required value="<?php echo h($g['name']); ?>"/></div>
    <?php if (!$edit): ?>
    <div><label class="form-label"><?php echo accTb('Nature', 'প্রকৃতি'); ?></label><select name="nature" class="form-input"><?php foreach ($natureLabel as $k => $lb) { echo '<option value="' . $k . '"' . ($g['nature'] === $k ? ' selected' : '') . '>' . $lb . '</option>'; } ?></select></div>
    <div><label class="form-label"><?php echo accTb('Parent group (overrides nature)', 'প্যারেন্ট গ্রুপ'); ?></label><select name="parent_id" class="form-input"><?php echo accOptions($popts, $g['parent_id'], '— none —'); ?></select></div>
    <?php endif; ?>
  </div>
  <div class="flex gap-3 mt-5 pt-4 border-t border-kma-border dark:border-gray-700"><button type="submit" class="btn-primary"><i class="bi bi-check-lg"></i> <?php echo accTb('Save', 'সংরক্ষণ'); ?></button><a href="<?php echo $self; ?>?tab=groups" class="btn-outline"><?php echo accTb('Cancel', 'বাতিল'); ?></a></div>
</form>
<?php else: ?>
<div class="flex justify-end mb-3 acc-noprint"><a href="<?php echo $self; ?>?tab=groups&action=add" class="btn-primary"><i class="bi bi-plus-lg"></i> <?php echo accTb('New group', 'নতুন গ্রুপ'); ?></a></div>
<div class="admin-card overflow-hidden"><div class="overflow-x-auto"><table><thead><tr><th><?php echo accTb('Code', 'কোড'); ?></th><th><?php echo accTb('Name', 'নাম'); ?></th><th><?php echo accTb('Nature', 'প্রকৃতি'); ?></th><th><?php echo accTb('Status', 'অবস্থা'); ?></th><th></th></tr></thead><tbody>
<?php foreach ($groupRows as $r): $u = kmaAccGroupUsage($pdo, (int)$r['id']); $sys = (int)$pdo->query('SELECT is_system FROM acc_groups WHERE id=' . (int)$r['id'])->fetchColumn(); ?>
  <tr><td class="font-mono text-xs"><?php echo h($r['code']); ?></td><td class="text-xs font-semibold"><?php echo h($r['name']); ?></td><td class="text-xs"><?php echo h($natureLabel[$r['nature']]); ?></td><td><?php echo accActiveBadge($r['is_active']); ?></td>
    <td class="whitespace-nowrap"><a href="<?php echo $self; ?>?tab=groups&action=edit&id=<?php echo (int)$r['id']; ?>" class="text-accent text-xs"><i class="bi bi-pencil-fill"></i></a>
    <?php if (!$sys): ?><form method="POST" action="<?php echo $self; ?>?tab=groups" class="inline ml-2" data-confirm="Change enabled state?"><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="toggle_group"/><input type="hidden" name="record_id" value="<?php echo (int)$r['id']; ?>"/><button type="submit" class="text-xs text-amber-600"><i class="bi bi-eye-slash-fill"></i></button></form>
      <?php if ($u['total'] === 0 && hasPermission('accounts', 'delete')): ?><form method="POST" action="<?php echo $self; ?>?tab=groups" class="inline ml-2" data-confirm="Delete this unused group?"><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="delete_group"/><input type="hidden" name="record_id" value="<?php echo (int)$r['id']; ?>"/><button type="submit" class="text-red-500 text-xs"><i class="bi bi-trash-fill"></i></button></form><?php endif; else: ?><span class="text-[0.65rem] text-kma-muted ml-2">system</span><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php endif;

/* ═══════════════ SETTINGS ═══════════════ */
elseif ($tab === 'settings'): $lock = kmaAccSetting($pdo, 'lock_date', ''); ?>
<form method="POST" action="<?php echo $self; ?>?tab=settings" class="admin-card p-6 max-w-xl">
  <?php echo accCsrf(); ?><input type="hidden" name="post_action" value="save_lock"/>
  <h2 class="text-sm font-bold text-kma-dark dark:text-white mb-1"><?php echo accTb('Books-closing date', 'হিসাব বন্ধের তারিখ'); ?></h2>
  <p class="acc-help mb-4"><?php echo accTb('Nothing can be posted or reversed on or before this date. Use it after a month/year is audited. Only a super admin can change it. Leave empty to keep the books open.', 'এই তারিখ বা তার আগে কোনো পোস্ট/রিভার্স করা যাবে না। অডিট শেষে ব্যবহার করুন। শুধু সুপার অ্যাডমিন বদলাতে পারবেন। ফাঁকা রাখলে হিসাব খোলা থাকবে।'); ?></p>
  <label class="form-label"><?php echo accTb('Closed up to', 'যতদিন পর্যন্ত বন্ধ'); ?></label>
  <input type="date" name="lock_date" class="form-input max-w-xs" value="<?php echo h($lock); ?>" <?php echo $isSuper ? '' : 'disabled'; ?>/>
  <?php if ($isSuper): ?><div class="mt-4"><button type="submit" class="btn-primary"><i class="bi bi-lock-fill"></i> <?php echo accTb('Save', 'সংরক্ষণ'); ?></button></div>
  <?php else: ?><p class="acc-help mt-3"><?php echo accTb('Only a super admin can change this.', 'শুধু সুপার অ্যাডমিন বদলাতে পারবেন।'); ?></p><?php endif; ?>
</form>

<?php /* ═══════════════ AUDIT ═══════════════ */
else:
    $ent = isset($_GET['entity']) ? preg_replace('/[^a-z_]/', '', $_GET['entity']) : '';
    $page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1)); $perPage = 30; $offset = ($page - 1) * $perPage;
    $cnt = $pdo->prepare('SELECT COUNT(*) FROM acc_audit_log' . ($ent ? ' WHERE entity_type=?' : '')); $cnt->execute($ent ? [$ent] : []);
    $total = (int)$cnt->fetchColumn(); $pages = max(1, (int)ceil($total / $perPage));
    $st = $pdo->prepare('SELECT l.*, u.full_name FROM acc_audit_log l LEFT JOIN admin_users u ON u.id=l.user_id' . ($ent ? ' WHERE l.entity_type=?' : '') . ' ORDER BY l.id DESC LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset);
    $st->execute($ent ? [$ent] : []); $rows = $st->fetchAll();
    $ents = $pdo->query('SELECT DISTINCT entity_type FROM acc_audit_log ORDER BY entity_type')->fetchAll(PDO::FETCH_COLUMN); ?>
<form method="GET" class="admin-card p-4 mb-4 flex items-end gap-3 acc-noprint"><input type="hidden" name="tab" value="audit"/>
  <div><label class="form-label"><?php echo accTb('Entity', 'এন্টিটি'); ?></label><select name="entity" class="form-input" data-autosubmit><option value="">All</option><?php foreach ($ents as $e) { echo '<option value="' . h($e) . '"' . ($ent === $e ? ' selected' : '') . '>' . h($e) . '</option>'; } ?></select></div></form>
<div class="admin-card overflow-hidden"><div class="overflow-x-auto"><table><thead><tr><th><?php echo accTb('Time', 'সময়'); ?></th><th><?php echo accTb('User', 'ব্যবহারকারী'); ?></th><th><?php echo accTb('Action', 'কাজ'); ?></th><th><?php echo accTb('Entity', 'এন্টিটি'); ?></th><th><?php echo accTb('Details', 'বিবরণ'); ?></th><th>IP</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td class="text-xs whitespace-nowrap"><?php echo h(date('d/m/Y H:i', strtotime($r['created_at']))); ?></td><td class="text-xs"><?php echo h($r['full_name'] ?: '—'); ?></td><td class="text-xs font-semibold"><?php echo h($r['action']); ?></td>
  <td class="text-xs"><?php echo h($r['entity_type']) . ($r['entity_id'] ? ' #' . (int)$r['entity_id'] : ''); ?></td><td class="text-xs text-kma-muted max-w-[320px] truncate" title="<?php echo h($r['details']); ?>"><?php echo h($r['details']); ?></td><td class="text-xs font-mono"><?php echo h($r['ip_address']); ?></td></tr><?php endforeach; ?></tbody></table></div>
  <?php echo accPager($page, $pages, $self . '?tab=audit' . ($ent ? '&entity=' . urlencode($ent) : '')); ?></div>
<?php endif; ?>

<script src="<?php echo BASE_URL; ?>/assets/js/accounting.js"></script>
<?php require_once dirname(__DIR__) . '/includes/admin_footer.php'; ?>
