<?php
/**
 * KMA — admin/views/inventory.php  |  PHP 7.2
 * Inventory: stock overview, items (add/edit/disable/delete), item movement history.
 * Stock quantities/values are NEVER edited here — they change only through documents (purchase, issue, ...).
 */
require_once dirname(dirname(__DIR__)) . '/config/db.php';
require_once dirname(dirname(__DIR__)) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/acc_ui.php';

$pdo = accBoot('inventory', 'inventory', 'Inventory');
if (!kmaAccReady($pdo)) { accNotReadyPage(); }

$uid    = (int)$_SESSION['admin_id'];
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id     = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$self   = BASE_URL . '/admin/views/inventory.php';
$typeLb = ['consumable' => ['Consumable', 'ব্যবহার্য'], 'resale' => ['Resale', 'পুনঃবিক্রয়'], 'fixed_asset' => ['Fixed asset', 'স্থায়ী সম্পদ']];

/* ═══════════ POST ═══════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pa = isset($_POST['post_action']) ? $_POST['post_action'] : '';
    $rid = (int)(isset($_POST['record_id']) ? $_POST['record_id'] : 0);
    $need = $pa === 'delete_item' ? 'delete' : ($pa === 'save_item' ? ($rid ? 'edit' : 'insert') : 'edit');
    if (accPostGuard('inventory', $need) !== true) { accRedirect($self); }

    if ($pa === 'save_item') {
        $res = accRun(function () use ($pdo, $rid, $uid) {
            return kmaInvSaveItem($pdo, $rid, [
                'category_id' => (int)(isset($_POST['category_id']) ? $_POST['category_id'] : 0), 'sku' => isset($_POST['sku']) ? $_POST['sku'] : '',
                'name' => isset($_POST['name']) ? $_POST['name'] : '', 'unit' => isset($_POST['unit']) ? $_POST['unit'] : '',
                'min_stock' => isset($_POST['min_stock']) ? $_POST['min_stock'] : '', 'sale_price' => isset($_POST['sale_price']) ? $_POST['sale_price'] : '',
                'description' => isset($_POST['description']) ? $_POST['description'] : '',
            ], $uid);
        });
        if ($res) { accRedirect($self, $rid ? 'Item updated.' : 'Item created.'); }
        accRedirect($self . '?action=' . ($rid ? 'edit&id=' . $rid : 'add'));
    }
    if ($pa === 'toggle_item') {
        $r = accRun(function () use ($pdo, $rid, $uid) { return kmaInvToggle($pdo, 'inv_items', $rid, $uid); });
        accRedirect($self, $r === false ? null : ($r ? 'Item enabled.' : 'Item disabled. Stock history is kept.'));
    }
    if ($pa === 'delete_item') {
        $r = accRun(function () use ($pdo, $rid, $uid) { kmaInvDelete($pdo, 'inv_items', $rid, $uid); return true; });
        accRedirect($self, $r ? 'Item deleted.' : null);
    }
    accRedirect($self);
}

require_once dirname(__DIR__) . '/includes/admin_header.php';
?>
<div class="flex items-center justify-between mb-5 flex-wrap gap-3">
  <div><h1 class="text-lg font-bold text-kma-dark dark:text-white"><?php echo t('nav_inventory'); ?></h1>
    <p class="text-kma-muted text-xs mt-0.5"><?php echo accTb('Stock changes only through purchases, issues, sales and adjustments — never by editing a number', 'স্টক শুধু ক্রয়, ইস্যু, বিক্রি ও সমন্বয়ের মাধ্যমে বদলায় — সংখ্যা সরাসরি এডিট করা যায় না'); ?></p></div>
  <?php if (hasPermission('inventory', 'insert')): ?><div class="flex gap-2 acc-noprint"><a href="<?php echo $self; ?>?action=add" class="btn-primary"><i class="bi bi-plus-lg"></i> <?php echo accTb('New item', 'নতুন আইটেম'); ?></a>
    <a href="<?php echo BASE_URL; ?>/admin/views/inventory-docs.php?action=new_purchase" class="btn-outline"><i class="bi bi-cart-plus"></i> <?php echo accTb('Purchase', 'ক্রয়'); ?></a></div><?php endif; ?>
</div>
<?php echo accFlashHtml(); echo accInventoryTabs('stock'); ?>

<?php /* ═══════════════ ADD / EDIT ═══════════════ */
if (($action === 'add' && hasPermission('inventory', 'insert')) || ($action === 'edit' && hasPermission('inventory', 'edit'))):
    $edit = $action === 'edit'; $it = ['category_id' => accOld('category_id'), 'sku' => accOld('sku'), 'name' => accOld('name'), 'unit' => accOld('unit', 'pcs'), 'min_stock' => accOld('min_stock'), 'sale_price' => accOld('sale_price'), 'description' => accOld('description')];
    $locked = false;
    if ($edit) {
        $st = $pdo->prepare('SELECT * FROM inv_items WHERE id=?'); $st->execute([$id]); $row = $st->fetch();
        if (!$row) { accRedirect($self, 'Item not found.', 'error'); }
        $it = $row; $it['min_stock'] = kmaAccFmtQty($row['min_stock']); $it['sale_price'] = $row['sale_price'] === null ? '' : $row['sale_price']; $locked = kmaInvItemHasMovements($pdo, $id);
    }
    $cats = []; foreach ($pdo->query('SELECT id, name, item_type, is_active FROM inv_categories ORDER BY name')->fetchAll() as $c) { if ($c['is_active'] || ($edit && (int)$c['id'] === (int)$it['category_id'])) { $cats[] = [$c['id'], $c['name'] . ' (' . $c['item_type'] . ')']; } } ?>
<form method="POST" action="<?php echo $self; ?>" class="admin-card p-6 max-w-3xl">
  <?php echo accCsrf(); ?><input type="hidden" name="post_action" value="save_item"/><input type="hidden" name="record_id" value="<?php echo $edit ? (int)$id : 0; ?>"/>
  <h2 class="text-sm font-bold text-kma-dark dark:text-white mb-4"><?php echo $edit ? accTb('Edit item', 'আইটেম সম্পাদনা') : accTb('New item', 'নতুন আইটেম'); ?></h2>
  <?php if ($locked): ?><div class="acc-banner is-warn"><i class="bi bi-lock-fill"></i> <?php echo accTb('This item has stock history: SKU, category and unit are locked.', 'এই আইটেমের স্টক ইতিহাস আছে: SKU, ক্যাটাগরি ও ইউনিট লক।'); ?></div><?php endif; ?>
  <div class="grid sm:grid-cols-2 gap-4">
    <div><label class="form-label"><?php echo accTb('Category', 'ক্যাটাগরি'); ?> *</label>
      <?php if ($locked): ?><input type="hidden" name="category_id" value="<?php echo (int)$it['category_id']; ?>"/><?php endif; ?>
      <select name="category_id" class="form-input" <?php echo $locked ? 'disabled' : 'required'; ?>><?php echo accOptions($cats, $it['category_id'], '— select —'); ?></select></div>
    <div><label class="form-label">SKU *</label><input type="text" name="sku" class="form-input" maxlength="40" required <?php echo $locked ? 'readonly' : ''; ?> value="<?php echo h($it['sku']); ?>" placeholder="PEN-BLUE"/></div>
    <div class="sm:col-span-2"><label class="form-label"><?php echo accTb('Item name', 'আইটেমের নাম'); ?> *</label><input type="text" name="name" class="form-input" maxlength="150" required value="<?php echo h($it['name']); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Unit', 'ইউনিট'); ?> *</label><input type="text" name="unit" class="form-input" maxlength="20" required <?php echo $locked ? 'readonly' : ''; ?> value="<?php echo h($it['unit']); ?>" list="unitList"/>
      <datalist id="unitList"><option>pcs</option><option>box</option><option>packet</option><option>kg</option><option>litre</option><option>set</option><option>ream</option></datalist></div>
    <div><label class="form-label"><?php echo accTb('Minimum stock (alert level)', 'ন্যূনতম স্টক (সতর্কতা)'); ?></label><input type="text" inputmode="decimal" name="min_stock" class="form-input" value="<?php echo h($it['min_stock']); ?>" placeholder="0"/></div>
    <div><label class="form-label"><?php echo accTb('Default sale price (৳, resale items)', 'ডিফল্ট বিক্রয়মূল্য (৳)'); ?></label><input type="text" inputmode="decimal" name="sale_price" class="form-input" value="<?php echo h($it['sale_price']); ?>"/></div>
    <div class="sm:col-span-2"><label class="form-label"><?php echo accTb('Description', 'বিবরণ'); ?></label><input type="text" name="description" class="form-input" maxlength="255" value="<?php echo h($it['description']); ?>"/></div>
  </div>
  <div class="flex gap-3 mt-5 pt-4 border-t border-kma-border dark:border-gray-700"><button type="submit" class="btn-primary"><i class="bi bi-check-lg"></i> <?php echo accTb('Save', 'সংরক্ষণ'); ?></button><a href="<?php echo $self; ?>" class="btn-outline"><?php echo accTb('Cancel', 'বাতিল'); ?></a></div>
</form>

<?php /* ═══════════════ ITEM HISTORY ═══════════════ */
elseif ($action === 'view'):
    $st = $pdo->prepare('SELECT i.*, c.name AS cname, c.item_type FROM inv_items i JOIN inv_categories c ON c.id=i.category_id WHERE i.id=?'); $st->execute([$id]); $it = $st->fetch();
    if (!$it) { accRedirect($self, 'Item not found.', 'error'); }
    $ms = $pdo->prepare('SELECT m.*, d.doc_no FROM inv_stock_movements m JOIN inv_documents d ON d.id=m.doc_id WHERE m.item_id=? ORDER BY m.id DESC LIMIT 200'); $ms->execute([$id]); $moves = $ms->fetchAll();
    $q = kmaAccMilli($it['qty_on_hand']); $v = kmaAccCents($it['stock_value']); ?>
<div class="grid lg:grid-cols-3 gap-5">
  <div class="admin-card p-5"><div class="font-mono text-xs text-accent font-bold"><?php echo h($it['sku']); ?></div><div class="font-bold text-kma-dark dark:text-white mb-3"><?php echo h($it['name']); ?></div>
    <dl class="acc-kv"><dt><?php echo accTb('Category', 'ক্যাটাগরি'); ?></dt><dd><?php echo h($it['cname']); ?></dd><dt><?php echo accTb('Type', 'ধরন'); ?></dt><dd><?php echo accTb($typeLb[$it['item_type']][0], $typeLb[$it['item_type']][1]); ?></dd>
      <dt><?php echo accTb('On hand', 'মজুদ'); ?></dt><dd><?php echo kmaAccFmtQty($it['qty_on_hand']) . ' ' . h($it['unit']); ?></dd><dt><?php echo accTb('Stock value', 'স্টক মূল্য'); ?></dt><dd>৳ <?php echo kmaAccFmt($v); ?></dd>
      <dt><?php echo accTb('Avg cost', 'গড় ব্যয়'); ?></dt><dd>৳ <?php echo $q > 0 ? kmaAccFmt(intdiv(2 * $v * 1000 + $q, 2 * $q)) : '0.00'; ?></dd></dl>
    <a href="<?php echo $self; ?>" class="btn-outline justify-center w-full mt-4"><i class="bi bi-arrow-left"></i> <?php echo accTb('Back', 'ফিরুন'); ?></a></div>
  <div class="admin-card overflow-hidden lg:col-span-2"><div class="px-5 py-3 border-b border-kma-border dark:border-gray-700 font-bold text-sm"><?php echo accTb('Stock movements (latest 200)', 'স্টক মুভমেন্ট (সর্বশেষ ২০০)'); ?></div>
    <div class="overflow-x-auto"><table class="acc-report"><thead><tr><th><?php echo accTb('Date', 'তারিখ'); ?></th><th><?php echo accTb('Document', 'ডকুমেন্ট'); ?></th><th><?php echo accTb('Type', 'ধরন'); ?></th><th class="text-right"><?php echo accTb('Qty ±', 'পরিমাণ ±'); ?></th><th class="text-right"><?php echo accTb('Value ±', 'মূল্য ±'); ?></th><th class="text-right"><?php echo accTb('Qty after', 'পরে মজুদ'); ?></th></tr></thead><tbody>
    <?php foreach ($moves as $m): ?><tr><td class="text-xs"><?php echo h(date('d/m/Y', strtotime($m['movement_date']))); ?></td><td class="font-mono text-xs"><a class="text-accent hover:underline" href="<?php echo BASE_URL; ?>/admin/views/inventory-docs.php?action=view&id=<?php echo (int)$m['doc_id']; ?>"><?php echo h($m['doc_no']); ?></a></td>
      <td class="text-xs"><?php echo h($m['movement_type']); ?></td><td class="text-right font-mono <?php echo kmaAccMilli($m['qty_change']) >= 0 ? 'acc-money-in' : 'acc-money-out'; ?>"><?php echo kmaAccFmtQty($m['qty_change']); ?></td>
      <td class="text-right font-mono"><?php echo kmaAccFmtDb($m['value_change']); ?></td><td class="text-right font-mono"><?php echo kmaAccFmtQty($m['qty_after']); ?></td></tr><?php endforeach; ?>
    <?php if (!$moves): ?><tr><td colspan="6" class="text-center text-kma-muted py-8 text-sm"><?php echo accTb('No movements yet', 'কোনো মুভমেন্ট নেই'); ?></td></tr><?php endif; ?></tbody></table></div></div>
</div>

<?php /* ═══════════════ LIST ═══════════════ */
else:
    $page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1)); $perPage = 25; $offset = ($page - 1) * $perPage;
    $q = isset($_GET['q']) ? kmaAccCleanText($_GET['q'], 60) : ''; $cat = (int)(isset($_GET['cat']) ? $_GET['cat'] : 0);
    $low = !empty($_GET['low']); $showOff = !empty($_GET['all']);
    $where = '1=1'; $p = [];
    if (!$showOff) { $where .= ' AND i.is_active=1'; }
    if ($q !== '') { $where .= ' AND (i.sku LIKE ? OR i.name LIKE ?)'; $lk = '%' . $q . '%'; $p[] = $lk; $p[] = $lk; }
    if ($cat) { $where .= ' AND i.category_id=?'; $p[] = $cat; }
    if ($low) { $where .= " AND c.item_type<>'fixed_asset' AND i.qty_on_hand <= i.min_stock AND i.min_stock > 0"; }
    $c = $pdo->prepare("SELECT COUNT(*) FROM inv_items i JOIN inv_categories c ON c.id=i.category_id WHERE $where"); $c->execute($p);
    $total = (int)$c->fetchColumn(); $pages = max(1, (int)ceil($total / $perPage));
    $st = $pdo->prepare("SELECT i.*, c.name AS cname, c.item_type FROM inv_items i JOIN inv_categories c ON c.id=i.category_id WHERE $where ORDER BY i.name LIMIT " . (int)$perPage . ' OFFSET ' . (int)$offset);
    $st->execute($p); $rows = $st->fetchAll();
    $sv = $pdo->query("SELECT COALESCE(SUM(i.stock_value),0) FROM inv_items i JOIN inv_categories c ON c.id=i.category_id WHERE c.item_type<>'fixed_asset'")->fetchColumn();
    $fa = $pdo->query("SELECT COALESCE(SUM(i.stock_value),0) FROM inv_items i JOIN inv_categories c ON c.id=i.category_id WHERE c.item_type='fixed_asset'")->fetchColumn();
    $lowN = (int)$pdo->query("SELECT COUNT(*) FROM inv_items i JOIN inv_categories c ON c.id=i.category_id WHERE i.is_active=1 AND c.item_type<>'fixed_asset' AND i.min_stock>0 AND i.qty_on_hand<=i.min_stock")->fetchColumn();
    $itemN = (int)$pdo->query('SELECT COUNT(*) FROM inv_items WHERE is_active=1')->fetchColumn();
    $catRows = []; foreach ($pdo->query('SELECT id, name FROM inv_categories ORDER BY name')->fetchAll() as $x) { $catRows[] = [$x['id'], $x['name']]; }
    $qs = http_build_query(array_filter(['q' => $q, 'cat' => $cat, 'low' => $low ? 1 : 0, 'all' => $showOff ? 1 : 0])); ?>
<?php if (hasPermission('inventory', 'insert')): $dv = BASE_URL . '/admin/views/inventory-docs.php'; ?>
<h2 class="acc-section-title"><?php echo accTb('What do you want to do?', 'আপনি কী করতে চান?'); ?></h2>
<div class="acc-tiles">
  <?php echo accTile($self . '?action=add', 'bi-plus-circle-fill', 'bg-blue-100 text-blue-600', 'Add a New Item', 'নতুন আইটেম যোগ', 'Pen, book, chair…', 'কলম, বই, চেয়ার…'); ?>
  <?php echo accTile($dv . '?action=new_purchase', 'bi-cart-plus-fill', 'bg-green-100 text-green-600', 'Stock In (Buy)', 'স্টক ইন (কেনা)', 'Items bought from a supplier', 'সরবরাহকারী থেকে কেনা'); ?>
  <?php echo accTile($dv . '?action=new_issue', 'bi-box-arrow-right', 'bg-amber-100 text-amber-600', 'Stock Out (Use)', 'স্টক আউট (ব্যবহার)', 'Items used by school', 'স্কুলে ব্যবহার হলো'); ?>
  <?php echo accTile($dv . '?action=new_sale', 'bi-bag-check-fill', 'bg-emerald-100 text-emerald-600', 'Sell an Item', 'আইটেম বিক্রি', 'e.g. books to students', 'যেমন ছাত্রদের বই'); ?>
  <?php echo accTile($dv . '?action=new_adjust', 'bi-clipboard-check-fill', 'bg-purple-100 text-purple-600', 'Stock Check', 'স্টক গণনা মেলানো', 'Fix count differences', 'গণনার পার্থক্য ঠিক করুন'); ?>
  <?php echo accTile($dv . '?action=supplier_payment', 'bi-cash-coin', 'bg-red-100 text-red-600', 'Pay a Supplier', 'সরবরাহকারীকে পেমেন্ট', 'Settle what you owe', 'বাকি পরিশোধ'); ?>
</div>
<?php if ($itemN === 0): ?><?php echo accHelpBox('Start here: 1) Add your items. 2) Use "Stock In" when you buy them. Stock numbers go up and down by themselves after that — you never type stock numbers by hand.', 'এখানে শুরু: ১) আইটেম যোগ করুন। ২) কিনলে "স্টক ইন" করুন। এরপর স্টক নিজে নিজেই বাড়ে-কমে — হাতে স্টকের সংখ্যা লিখতে হয় না।'); ?><?php endif; ?>
<?php endif; ?>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
  <?php echo accStatCard('bi-box-seam', 'bg-blue-100 text-blue-600', $itemN, 'Active Items', 'সক্রিয় আইটেম'); ?>
  <?php echo accStatCard('bi-cash-stack', 'bg-green-100 text-green-600', '৳ ' . kmaAccFmtDb($sv), 'Stock Value (consumable + resale)', 'স্টকের মূল্য'); ?>
  <?php echo accStatCard('bi-building', 'bg-purple-100 text-purple-600', '৳ ' . kmaAccFmtDb($fa), 'Fixed Assets Value', 'স্থায়ী সম্পদ'); ?>
  <?php echo accStatCard('bi-exclamation-triangle', 'bg-red-100 text-red-600', $lowN, 'Low Stock Items', 'কম স্টক'); ?>
</div>
<form method="GET" class="admin-card p-4 mb-4 flex flex-wrap items-end gap-3 acc-noprint">
  <div class="flex-1 min-w-[160px]"><label class="form-label"><?php echo accTb('Search', 'খুঁজুন'); ?></label><input type="text" name="q" class="form-input" value="<?php echo h($q); ?>" placeholder="SKU or name"/></div>
  <div><label class="form-label"><?php echo accTb('Category', 'ক্যাটাগরি'); ?></label><select name="cat" class="form-input"><?php echo accOptions($catRows, $cat ?: null, 'All'); ?></select></div>
  <label class="flex items-center gap-2 text-sm pb-2"><input type="checkbox" name="low" value="1" class="accent-accent" <?php echo $low ? 'checked' : ''; ?>/> <?php echo accTb('Low stock only', 'শুধু কম স্টক'); ?></label>
  <label class="flex items-center gap-2 text-sm pb-2"><input type="checkbox" name="all" value="1" class="accent-accent" <?php echo $showOff ? 'checked' : ''; ?>/> <?php echo accTb('Include disabled', 'নিষ্ক্রিয়সহ'); ?></label>
  <button type="submit" class="btn-primary"><i class="bi bi-search"></i> <?php echo accTb('Filter', 'ফিল্টার'); ?></button><a href="<?php echo $self; ?>" class="btn-outline"><?php echo accTb('Reset', 'রিসেট'); ?></a>
</form>
<div class="admin-card overflow-hidden"><?php if (!$rows): ?><div class="py-14 text-center text-kma-muted text-sm"><i class="bi bi-box-seam text-3xl block mb-2 opacity-30"></i><?php echo accTb('No items found', 'কোনো আইটেম নেই'); ?></div><?php else: ?>
  <div class="overflow-x-auto"><table><thead><tr><th>SKU</th><th><?php echo accTb('Item', 'আইটেম'); ?></th><th><?php echo accTb('Category', 'ক্যাটাগরি'); ?></th><th class="text-right"><?php echo accTb('On hand', 'মজুদ'); ?></th><th class="text-right"><?php echo accTb('Value', 'মূল্য'); ?></th><th><?php echo accTb('Status', 'অবস্থা'); ?></th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): $isLow = $r['item_type'] !== 'fixed_asset' && kmaAccMilli($r['min_stock']) > 0 && kmaAccMilli($r['qty_on_hand']) <= kmaAccMilli($r['min_stock']); ?>
    <tr><td class="font-mono text-xs"><?php echo h($r['sku']); ?></td><td class="text-xs font-semibold"><a class="hover:text-accent" href="<?php echo $self; ?>?action=view&id=<?php echo (int)$r['id']; ?>"><?php echo h($r['name']); ?></a></td>
      <td class="text-xs"><?php echo h($r['cname']); ?> <span class="badge bg-gray-100 text-gray-600"><?php echo accTb($typeLb[$r['item_type']][0], $typeLb[$r['item_type']][1]); ?></span></td>
      <td class="text-right font-mono text-xs <?php echo $isLow ? 'acc-money-out' : ''; ?>"><?php echo kmaAccFmtQty($r['qty_on_hand']) . ' ' . h($r['unit']); echo $isLow ? ' <i class="bi bi-exclamation-triangle-fill"></i>' : ''; ?></td>
      <td class="text-right font-mono text-xs"><?php echo kmaAccFmtDb($r['stock_value']); ?></td><td><?php echo accActiveBadge($r['is_active']); ?></td>
      <td class="whitespace-nowrap"><a href="<?php echo $self; ?>?action=view&id=<?php echo (int)$r['id']; ?>" class="text-kma-muted hover:text-accent text-xs" title="History"><i class="bi bi-clock-history"></i></a>
        <?php if (hasPermission('inventory', 'edit')): ?><a href="<?php echo $self; ?>?action=edit&id=<?php echo (int)$r['id']; ?>" class="text-accent text-xs ml-2"><i class="bi bi-pencil-fill"></i></a>
        <form method="POST" action="<?php echo $self; ?>" class="inline ml-2" data-confirm="Change enabled state?"><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="toggle_item"/><input type="hidden" name="record_id" value="<?php echo (int)$r['id']; ?>"/><button type="submit" class="text-xs <?php echo $r['is_active'] ? 'text-amber-600' : 'text-green-600'; ?>"><i class="bi <?php echo $r['is_active'] ? 'bi-eye-slash-fill' : 'bi-eye-fill'; ?>"></i></button></form><?php endif; ?>
        <?php if (hasPermission('inventory', 'delete') && !kmaInvItemHasMovements($pdo, (int)$r['id'])): ?><form method="POST" action="<?php echo $self; ?>" class="inline ml-2" data-confirm="Delete this unused item?"><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="delete_item"/><input type="hidden" name="record_id" value="<?php echo (int)$r['id']; ?>"/><button type="submit" class="text-red-500 text-xs"><i class="bi bi-trash-fill"></i></button></form><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php echo accPager($page, $pages, $self . ($qs ? '?' . $qs : '')); endif; ?></div>
<?php endif; ?>
<script src="<?php echo BASE_URL; ?>/assets/js/accounting.js"></script>
<?php require_once dirname(__DIR__) . '/includes/admin_footer.php'; ?>
