<?php
/**
 * KMA — admin/views/inventory-config.php  |  PHP 7.2
 * Item categories (type + accounting mapping) and suppliers.
 */
require_once dirname(dirname(__DIR__)) . '/config/db.php';
require_once dirname(dirname(__DIR__)) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/acc_ui.php';

$pdo = accBoot('inventory', 'inventory-config', 'Inventory Configuration');
requirePermission('inventory', 'edit');
if (!kmaAccReady($pdo)) { accNotReadyPage(); }

$uid    = (int)$_SESSION['admin_id'];
$tab    = isset($_GET['tab']) && $_GET['tab'] === 'suppliers' ? 'suppliers' : 'categories';
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id     = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$self   = BASE_URL . '/admin/views/inventory-config.php';
$typeLb = ['consumable' => 'Consumable (expensed when issued)', 'resale' => 'Resale (sold for income)', 'fixed_asset' => 'Fixed asset (stays on balance sheet)'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pa = isset($_POST['post_action']) ? $_POST['post_action'] : '';
    $rid = (int)(isset($_POST['record_id']) ? $_POST['record_id'] : 0);
    $need = strpos($pa, 'delete_') === 0 ? 'delete' : ($pa === 'save_category' || $pa === 'save_supplier' ? ($rid ? 'edit' : 'insert') : 'edit');
    if (accPostGuard('inventory', $need) !== true) { accRedirect($self . '?tab=' . $tab); }

    if ($pa === 'save_category') {
        $res = accRun(function () use ($pdo, $rid, $uid) {
            return kmaInvSaveCategory($pdo, $rid, [
                'code' => isset($_POST['code']) ? $_POST['code'] : '', 'name' => isset($_POST['name']) ? $_POST['name'] : '', 'item_type' => isset($_POST['item_type']) ? $_POST['item_type'] : '',
                'inventory_account_id' => (int)(isset($_POST['inventory_account_id']) ? $_POST['inventory_account_id'] : 0),
                'default_expense_head_id' => (int)(isset($_POST['default_expense_head_id']) ? $_POST['default_expense_head_id'] : 0),
                'default_income_head_id' => (int)(isset($_POST['default_income_head_id']) ? $_POST['default_income_head_id'] : 0),
                'description' => isset($_POST['description']) ? $_POST['description'] : '',
            ], $uid);
        });
        if ($res) { accRedirect($self . '?tab=categories', $rid ? 'Category updated.' : 'Category created.'); }
        accRedirect($self . '?tab=categories&action=' . ($rid ? 'edit&id=' . $rid : 'add'));
    }
    if ($pa === 'save_supplier') {
        $res = accRun(function () use ($pdo, $rid, $uid) {
            return kmaInvSaveSupplier($pdo, $rid, ['name' => isset($_POST['name']) ? $_POST['name'] : '', 'phone' => isset($_POST['phone']) ? $_POST['phone'] : '',
                'email' => isset($_POST['email']) ? $_POST['email'] : '', 'address' => isset($_POST['address']) ? $_POST['address'] : ''], $uid);
        });
        if ($res) { accRedirect($self . '?tab=suppliers', $rid ? 'Supplier updated.' : 'Supplier created.'); }
        accRedirect($self . '?tab=suppliers&action=' . ($rid ? 'edit&id=' . $rid : 'add'));
    }
    if ($pa === 'toggle_category' || $pa === 'toggle_supplier') {
        $tbl = $pa === 'toggle_category' ? 'inv_categories' : 'inv_suppliers';
        $r = accRun(function () use ($pdo, $tbl, $rid, $uid) { return kmaInvToggle($pdo, $tbl, $rid, $uid); });
        accRedirect($self . '?tab=' . $tab, $r === false ? null : ($r ? 'Enabled.' : 'Disabled. History is kept.'));
    }
    if ($pa === 'delete_category' || $pa === 'delete_supplier') {
        $tbl = $pa === 'delete_category' ? 'inv_categories' : 'inv_suppliers';
        $r = accRun(function () use ($pdo, $tbl, $rid, $uid) { kmaInvDelete($pdo, $tbl, $rid, $uid); return true; });
        accRedirect($self . '?tab=' . $tab, $r ? 'Deleted.' : null);
    }
    accRedirect($self);
}

require_once dirname(__DIR__) . '/includes/admin_header.php';
$tabs = ['categories' => [$self . '?tab=categories', 'Categories', 'ক্যাটাগরি', 'bi-tags-fill'], 'suppliers' => [$self . '?tab=suppliers', 'Suppliers', 'সরবরাহকারী', 'bi-truck']];
?>
<div class="mb-5"><h1 class="text-lg font-bold text-kma-dark dark:text-white"><?php echo accTb('Inventory Configuration', 'ইনভেন্টরি কনফিগারেশন'); ?></h1>
  <p class="text-kma-muted text-xs mt-0.5"><?php echo accTb('A category decides how its items are treated in the books.', 'ক্যাটাগরি ঠিক করে আইটেমগুলো হিসাবে কীভাবে ধরা হবে।'); ?></p></div>
<?php echo accFlashHtml(); echo accInventoryTabs('config'); echo accTabs($tabs, $tab); ?>

<?php if ($tab === 'categories'):
  if ($action === 'add' || $action === 'edit'):
    $c = ['code' => accOld('code'), 'name' => accOld('name'), 'item_type' => accOld('item_type', 'consumable'), 'inventory_account_id' => accOld('inventory_account_id'), 'default_expense_head_id' => accOld('default_expense_head_id'), 'default_income_head_id' => accOld('default_income_head_id'), 'description' => accOld('description')];
    $edit = false; $locked = false;
    if ($action === 'edit') { $st = $pdo->prepare('SELECT * FROM inv_categories WHERE id=?'); $st->execute([$id]); $row = $st->fetch(); if (!$row) { accRedirect($self, 'Category not found.', 'error'); } $c = $row; $edit = true;
        $u = $pdo->prepare('SELECT COUNT(*) FROM inv_stock_movements m JOIN inv_items i ON i.id=m.item_id WHERE i.category_id=?'); $u->execute([$id]); $locked = (int)$u->fetchColumn() > 0; }
    $accs = []; foreach ($pdo->query("SELECT a.id, a.code, a.name FROM acc_accounts a JOIN acc_groups g ON g.id=a.group_id WHERE a.is_active=1 AND g.nature='asset' AND a.cash_type IS NULL ORDER BY a.code")->fetchAll() as $a) { $accs[] = [$a['id'], $a['code'] . ' — ' . $a['name']]; }
    $exp = []; foreach (kmaAccActiveHeads($pdo, ['expense']) as $x) { $exp[] = [$x['id'], $x['name']]; }
    $inc = []; foreach (kmaAccActiveHeads($pdo, ['income', 'fee']) as $x) { $inc[] = [$x['id'], $x['name']]; } ?>
<form method="POST" action="<?php echo $self; ?>?tab=categories" class="admin-card p-6 max-w-2xl"><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="save_category"/><input type="hidden" name="record_id" value="<?php echo $edit ? (int)$id : 0; ?>"/>
  <h2 class="text-sm font-bold mb-4 text-kma-dark dark:text-white"><?php echo $edit ? accTb('Edit category', 'ক্যাটাগরি সম্পাদনা') : accTb('New category', 'নতুন ক্যাটাগরি'); ?></h2>
  <?php if ($locked): ?><div class="acc-banner is-warn"><i class="bi bi-lock-fill"></i> <?php echo accTb('Stock has moved in this category: code, type and inventory account are locked.', 'এই ক্যাটাগরিতে স্টক মুভমেন্ট আছে: কোড, ধরন ও ইনভেন্টরি অ্যাকাউন্ট লক।'); ?></div><?php endif; ?>
  <div class="grid sm:grid-cols-2 gap-4">
    <div><label class="form-label"><?php echo accTb('Code', 'কোড'); ?> *</label><input type="text" name="code" class="form-input" maxlength="30" required <?php echo $locked ? 'readonly' : ''; ?> value="<?php echo h($c['code']); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Name', 'নাম'); ?> *</label><input type="text" name="name" class="form-input" maxlength="100" required value="<?php echo h($c['name']); ?>"/></div>
    <div class="sm:col-span-2"><label class="form-label"><?php echo accTb('Type', 'ধরন'); ?> *</label>
      <?php if ($locked): ?><input type="hidden" name="item_type" value="<?php echo h($c['item_type']); ?>"/><?php endif; ?>
      <select name="item_type" class="form-input" <?php echo $locked ? 'disabled' : ''; ?>><?php foreach ($typeLb as $k => $lb) { echo '<option value="' . $k . '"' . ($c['item_type'] === $k ? ' selected' : '') . '>' . h($lb) . '</option>'; } ?></select></div>
    <div class="sm:col-span-2"><label class="form-label"><?php echo accTb('Inventory ledger account (asset)', 'ইনভেন্টরি লেজার অ্যাকাউন্ট (সম্পদ)'); ?> *</label>
      <?php if ($locked): ?><input type="hidden" name="inventory_account_id" value="<?php echo (int)$c['inventory_account_id']; ?>"/><?php endif; ?>
      <select name="inventory_account_id" class="form-input" <?php echo $locked ? 'disabled' : 'required'; ?>><?php echo accOptions($accs, $c['inventory_account_id'], '— select —'); ?></select>
      <div class="acc-help"><?php echo accTb('Use "Inventory – Stock in Hand" for consumables/resale and "Fixed Assets" for furniture & equipment.', 'ব্যবহার্য/পুনঃবিক্রয়ের জন্য "Inventory – Stock in Hand", আসবাব ও যন্ত্রপাতির জন্য "Fixed Assets"।'); ?></div></div>
    <div><label class="form-label"><?php echo accTb('Default expense head (issues)', 'ডিফল্ট ব্যয় হেড'); ?></label><select name="default_expense_head_id" class="form-input"><?php echo accOptions($exp, $c['default_expense_head_id'], '— none —'); ?></select></div>
    <div><label class="form-label"><?php echo accTb('Default income head (sales)', 'ডিফল্ট আয় হেড'); ?></label><select name="default_income_head_id" class="form-input"><?php echo accOptions($inc, $c['default_income_head_id'], '— none —'); ?></select></div>
    <div class="sm:col-span-2"><label class="form-label"><?php echo accTb('Description', 'বিবরণ'); ?></label><input type="text" name="description" class="form-input" maxlength="255" value="<?php echo h($c['description']); ?>"/></div>
  </div>
  <div class="flex gap-3 mt-5 pt-4 border-t border-kma-border dark:border-gray-700"><button type="submit" class="btn-primary"><i class="bi bi-check-lg"></i> <?php echo accTb('Save', 'সংরক্ষণ'); ?></button><a href="<?php echo $self; ?>?tab=categories" class="btn-outline"><?php echo accTb('Cancel', 'বাতিল'); ?></a></div></form>
<?php else: $rows = $pdo->query('SELECT c.*, a.name AS aname, (SELECT COUNT(*) FROM inv_items i WHERE i.category_id=c.id) AS n FROM inv_categories c JOIN acc_accounts a ON a.id=c.inventory_account_id ORDER BY c.name')->fetchAll(); ?>
<div class="flex justify-end mb-3 acc-noprint"><a href="<?php echo $self; ?>?tab=categories&action=add" class="btn-primary"><i class="bi bi-plus-lg"></i> <?php echo accTb('New category', 'নতুন ক্যাটাগরি'); ?></a></div>
<div class="admin-card overflow-hidden"><div class="overflow-x-auto"><table><thead><tr><th><?php echo accTb('Code', 'কোড'); ?></th><th><?php echo accTb('Name', 'নাম'); ?></th><th><?php echo accTb('Type', 'ধরন'); ?></th><th><?php echo accTb('Ledger account', 'লেজার অ্যাকাউন্ট'); ?></th><th><?php echo accTb('Items', 'আইটেম'); ?></th><th><?php echo accTb('Status', 'অবস্থা'); ?></th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td class="font-mono text-xs"><?php echo h($r['code']); ?></td><td class="text-xs font-semibold"><?php echo h($r['name']); ?></td><td class="text-xs"><?php echo h($r['item_type']); ?></td><td class="text-xs"><?php echo h($r['aname']); ?></td><td class="text-xs"><?php echo (int)$r['n']; ?></td><td><?php echo accActiveBadge($r['is_active']); ?></td>
  <td class="whitespace-nowrap"><a href="<?php echo $self; ?>?tab=categories&action=edit&id=<?php echo (int)$r['id']; ?>" class="text-accent text-xs"><i class="bi bi-pencil-fill"></i></a>
    <form method="POST" action="<?php echo $self; ?>?tab=categories" class="inline ml-2" data-confirm="Change enabled state?"><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="toggle_category"/><input type="hidden" name="record_id" value="<?php echo (int)$r['id']; ?>"/><button type="submit" class="text-xs <?php echo $r['is_active'] ? 'text-amber-600' : 'text-green-600'; ?>"><i class="bi <?php echo $r['is_active'] ? 'bi-eye-slash-fill' : 'bi-eye-fill'; ?>"></i></button></form>
    <?php if ((int)$r['n'] === 0 && hasPermission('inventory', 'delete')): ?><form method="POST" action="<?php echo $self; ?>?tab=categories" class="inline ml-2" data-confirm="Delete this category?"><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="delete_category"/><input type="hidden" name="record_id" value="<?php echo (int)$r['id']; ?>"/><button type="submit" class="text-red-500 text-xs"><i class="bi bi-trash-fill"></i></button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php endif;
else:
  if ($action === 'add' || $action === 'edit'):
    $s = ['name' => accOld('name'), 'phone' => accOld('phone'), 'email' => accOld('email'), 'address' => accOld('address')]; $edit = false;
    if ($action === 'edit') { $st = $pdo->prepare('SELECT * FROM inv_suppliers WHERE id=?'); $st->execute([$id]); $row = $st->fetch(); if (!$row) { accRedirect($self . '?tab=suppliers', 'Supplier not found.', 'error'); } $s = $row; $edit = true; } ?>
<form method="POST" action="<?php echo $self; ?>?tab=suppliers" class="admin-card p-6 max-w-2xl"><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="save_supplier"/><input type="hidden" name="record_id" value="<?php echo $edit ? (int)$id : 0; ?>"/>
  <h2 class="text-sm font-bold mb-4 text-kma-dark dark:text-white"><?php echo $edit ? accTb('Edit supplier', 'সরবরাহকারী সম্পাদনা') : accTb('New supplier', 'নতুন সরবরাহকারী'); ?></h2>
  <div class="grid sm:grid-cols-2 gap-4"><div class="sm:col-span-2"><label class="form-label"><?php echo accTb('Name', 'নাম'); ?> *</label><input type="text" name="name" class="form-input" maxlength="150" required value="<?php echo h($s['name']); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Phone', 'ফোন'); ?></label><input type="text" name="phone" class="form-input" maxlength="30" value="<?php echo h($s['phone']); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Email', 'ইমেইল'); ?></label><input type="email" name="email" class="form-input" maxlength="120" value="<?php echo h($s['email']); ?>"/></div>
    <div class="sm:col-span-2"><label class="form-label"><?php echo accTb('Address', 'ঠিকানা'); ?></label><input type="text" name="address" class="form-input" maxlength="255" value="<?php echo h($s['address']); ?>"/></div></div>
  <div class="flex gap-3 mt-5 pt-4 border-t border-kma-border dark:border-gray-700"><button type="submit" class="btn-primary"><i class="bi bi-check-lg"></i> <?php echo accTb('Save', 'সংরক্ষণ'); ?></button><a href="<?php echo $self; ?>?tab=suppliers" class="btn-outline"><?php echo accTb('Cancel', 'বাতিল'); ?></a></div></form>
<?php else: $rows = $pdo->query('SELECT s.*, (SELECT COUNT(*) FROM acc_vouchers v WHERE v.supplier_id=s.id) AS n FROM inv_suppliers s ORDER BY s.name')->fetchAll(); ?>
<div class="flex justify-end mb-3 acc-noprint"><a href="<?php echo $self; ?>?tab=suppliers&action=add" class="btn-primary"><i class="bi bi-plus-lg"></i> <?php echo accTb('New supplier', 'নতুন সরবরাহকারী'); ?></a></div>
<div class="admin-card overflow-hidden"><div class="overflow-x-auto"><table><thead><tr><th><?php echo accTb('Name', 'নাম'); ?></th><th><?php echo accTb('Phone', 'ফোন'); ?></th><th class="text-right"><?php echo accTb('We owe', 'আমাদের দেনা'); ?></th><th><?php echo accTb('Status', 'অবস্থা'); ?></th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): $b = kmaInvSupplierBalance($pdo, (int)$r['id']); ?><tr><td class="text-xs font-semibold"><?php echo h($r['name']); ?></td><td class="text-xs"><?php echo h($r['phone'] ?: '—'); ?></td><td class="text-right font-mono text-xs <?php echo $b > 0 ? 'acc-money-out' : ''; ?>"><?php echo kmaAccFmt($b); ?></td><td><?php echo accActiveBadge($r['is_active']); ?></td>
  <td class="whitespace-nowrap"><a href="<?php echo $self; ?>?tab=suppliers&action=edit&id=<?php echo (int)$r['id']; ?>" class="text-accent text-xs"><i class="bi bi-pencil-fill"></i></a>
    <form method="POST" action="<?php echo $self; ?>?tab=suppliers" class="inline ml-2" data-confirm="Change enabled state?"><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="toggle_supplier"/><input type="hidden" name="record_id" value="<?php echo (int)$r['id']; ?>"/><button type="submit" class="text-xs <?php echo $r['is_active'] ? 'text-amber-600' : 'text-green-600'; ?>"><i class="bi <?php echo $r['is_active'] ? 'bi-eye-slash-fill' : 'bi-eye-fill'; ?>"></i></button></form>
    <?php if ((int)$r['n'] === 0 && hasPermission('inventory', 'delete')): ?><form method="POST" action="<?php echo $self; ?>?tab=suppliers" class="inline ml-2" data-confirm="Delete this supplier?"><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="delete_supplier"/><input type="hidden" name="record_id" value="<?php echo (int)$r['id']; ?>"/><button type="submit" class="text-red-500 text-xs"><i class="bi bi-trash-fill"></i></button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php endif; endif; ?>
<script src="<?php echo BASE_URL; ?>/assets/js/accounting.js"></script>
<?php require_once dirname(__DIR__) . '/includes/admin_footer.php'; ?>
