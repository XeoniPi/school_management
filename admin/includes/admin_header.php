<?php
/**
 * KMA admin layout header — included by every admin page.
 * Requires: $pageTitle (string), session already checked via requireAdminLogin().
 */
require_once __DIR__ . '/i18n.php';

$adminName = isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : 'Admin';
$adminRole = isset($_SESSION['admin_role']) ? $_SESSION['admin_role'] : '';
$currentAdminPage = isset($currentAdminPage) ? $currentAdminPage : '';

/* Nav items: [key, url, icon, i18n key, module_key for permission check (null = always visible)] */
$navItems = [
  ['dashboard',  BASE_URL.'/admin/dashboard.php',        'bi-speedometer2',      'nav_dashboard',  null],
  ['notices',    BASE_URL.'/admin/views/notices.php',    'bi-bell-fill',         'nav_notices',    'notices'],
  ['admissions', BASE_URL.'/admin/views/admissions.php', 'bi-person-plus-fill',  'nav_admissions', 'admissions'],
  ['students',   BASE_URL.'/admin/views/students.php',   'bi-mortarboard-fill',  'nav_students',   'students'],
  ['classes',    BASE_URL.'/admin/views/classes.php',    'bi-grid-3x3-gap-fill','nav_classes',     'classes'],
  ['faculty',    BASE_URL.'/admin/views/faculty.php',    'bi-person-vcard-fill','nav_faculty',     'faculty'],
  ['holidays',   BASE_URL.'/admin/views/holidays.php',   'bi-calendar3',         'nav_holidays',   'holidays'],
  ['downloads',  BASE_URL.'/admin/views/downloads.php',  'bi-download',          'nav_downloads',  'downloads'],
  ['gallery',    BASE_URL.'/admin/views/gallery.php',    'bi-images',            'nav_gallery',    'gallery'],
  ['messages',   BASE_URL.'/admin/views/messages.php',   'bi-chat-dots-fill',    'nav_messages',   null],
  ['accounts',   BASE_URL.'/admin/views/accounts.php',   'bi-cash-coin',         'nav_accounts',   'accounts'],
  ['inventory',  BASE_URL.'/admin/views/inventory.php',  'bi-box-seam-fill',     'nav_inventory',  'inventory'],
  ['users',      BASE_URL.'/admin/views/users.php',      'bi-people-fill',       'nav_users',      'users'],
  ['error-log',  BASE_URL.'/admin/views/error-log.php',  'bi-bug-fill',          'nav_error_log',  'users'],
  ['backup',     BASE_URL.'/admin/views/backup.php',     'bi-database-fill-down','nav_backup',     'users'],
  ['settings',   BASE_URL.'/admin/views/settings.php',   'bi-gear-fill',         'nav_settings',   'settings'],
];

/* Collapsible groups: item key => pages that open it + [url, icon, EN, BN, required action|null, page key] */
$kmaNavGroups = [
  'accounts' => ['pages' => ['accounts','accounts-fees','accounts-reports','accounts-config','profile-ledger'], 'links' => [
    ['/admin/views/accounts.php',         'bi-journal-text',        'Accounts Home',   'অ্যাকাউন্টস হোম',            null,   'accounts'],
    ['/admin/views/accounts-fees.php',    'bi-receipt',             'Student Fees',   'শিক্ষার্থী ফি',      null,   'accounts-fees'],
    ['/admin/views/accounts-reports.php', 'bi-bar-chart-line-fill', 'Reports',        'রিপোর্ট',           null,   'accounts-reports'],
    ['/admin/views/accounts-config.php',  'bi-sliders',             'Settings',  'সেটিংস',        'edit', 'accounts-config'],
  ]],
  'inventory' => ['pages' => ['inventory','inventory-docs','inventory-reports','inventory-config'], 'links' => [
    ['/admin/views/inventory.php',         'bi-box-seam',            'Stock & Items',           'স্টক ও আইটেম',          null,   'inventory'],
    ['/admin/views/inventory-docs.php',    'bi-arrow-left-right',    'Purchases & Stock Moves', 'ক্রয় ও স্টক মুভমেন্ট', null,   'inventory-docs'],
    ['/admin/views/inventory-reports.php', 'bi-bar-chart-line-fill', 'Reports',                 'রিপোর্ট',               null,   'inventory-reports'],
    ['/admin/views/inventory-config.php',  'bi-sliders',             'Categories & Suppliers',  'ক্যাটাগরি ও সরবরাহকারী', 'edit', 'inventory-config'],
  ]],
];

/* 'messages' has no dedicated module — visible to super_admin/admin/editor only (not accounts/moderator) */
function kmaNavAllowed($moduleKey, $navKey, $role)
{
    if ($moduleKey === null) {
        if ($navKey === 'messages') { return kmaIsSuperRole($role) || $role === 'editor'; }
        return true;
    }
    if ($moduleKey === 'users' || $moduleKey === 'settings') {
        return kmaIsSuperRole($role);
    }
    return hasPermission($moduleKey, 'read');
}
?>
<!DOCTYPE html>
<html lang="en" class="light">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title><?php echo h(isset($pageTitle) ? $pageTitle : 'Admin | KMA'); ?></title>
<script>
try {
  if (localStorage.getItem('kma_theme') === 'dark') { document.documentElement.classList.replace('light', 'dark'); }
} catch (e) {}
</script>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = { darkMode: 'class', theme: { extend: {
  colors: { accent: '#2e6b3e', gold: '#c9a227', 'kma-dark': '#1a1a2e', 'kma-muted': '#6b7280', 'kma-bg': '#f8faf8', 'kma-border': '#e5e7eb' },
  fontFamily: { bn: ['"Hind Siliguri"', 'sans-serif'], sans: ['Inter', '"Hind Siliguri"', 'sans-serif'] }
}}};
</script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;600;700&display=swap" rel="stylesheet"/>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"/>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/admin.css"/>
<?php if (!empty($pageCss)): foreach (explode(',', $pageCss) as $kmaCssFile): $kmaCssFile = trim($kmaCssFile);
  if (preg_match('/^[a-z0-9_-]+\.css$/', $kmaCssFile)): ?>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/<?php echo h($kmaCssFile); ?>"/>
<?php endif; endforeach; endif; ?>
<style>
::-webkit-scrollbar{width:5px}::-webkit-scrollbar-thumb{background:#2e6b3e;border-radius:3px}
.form-input{width:100%;padding:.65rem .9rem;border:1.5px solid #e5e7eb;border-radius:.5rem;font-size:.875rem;background:white;color:#1a1a2e;transition:border-color .2s,box-shadow .2s}
.form-input:focus{outline:none;border-color:#2e6b3e;box-shadow:0 0 0 3px rgba(46,107,62,.12)}
.dark .form-input{background:#1f2937;border-color:#374151;color:#f3f4f6}
.dark .form-input:focus{border-color:#2e6b3e}
.form-label{display:block;font-size:.78rem;font-weight:700;color:#374151;margin-bottom:.3rem}
.dark .form-label{color:#d1d5db}
.btn-primary{display:inline-flex;align-items:center;gap:.4rem;padding:.6rem 1.2rem;background:#2e6b3e;color:white;font-weight:700;border-radius:.5rem;font-size:.85rem;transition:background .2s,transform .15s;border:none;cursor:pointer}
.btn-primary:hover{background:#1a4a2a;transform:translateY(-1px)}
.btn-danger{display:inline-flex;align-items:center;gap:.4rem;padding:.5rem 1rem;background:#dc2626;color:white;font-weight:700;border-radius:.5rem;font-size:.8rem;transition:background .2s;border:none;cursor:pointer}
.btn-danger:hover{background:#b91c1c}
.btn-outline{display:inline-flex;align-items:center;gap:.4rem;padding:.5rem 1rem;border:1.5px solid #e5e7eb;color:#6b7280;font-weight:600;border-radius:.5rem;font-size:.8rem;transition:all .2s;background:white;cursor:pointer}
.btn-outline:hover{border-color:#2e6b3e;color:#2e6b3e}
.dark .btn-outline{background:#1f2937;border-color:#374151;color:#9ca3af}
.dark .btn-outline:hover{border-color:#2e6b3e;color:#4ade80}
.badge{display:inline-block;padding:.2rem .6rem;border-radius:999px;font-size:.7rem;font-weight:700}
.admin-card{background:white;border-radius:.9rem;box-shadow:0 1px 3px rgba(0,0,0,.06);border:1px solid #e5e7eb}
.dark .admin-card{background:#1a2230;border-color:#29313d}
table{width:100%;border-collapse:collapse}
thead th{padding:.7rem 1rem;text-align:left;font-size:.73rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;background:#f8faf8;border-bottom:2px solid #e5e7eb;color:#374151}
.dark thead th{background:#111827;border-color:#374151;color:#9ca3af}
tbody tr{border-bottom:1px solid #f3f4f6;transition:background .15s}
tbody tr:hover{background:#f8faf8}
.dark tbody tr{border-color:#1f2937}
.dark tbody tr:hover{background:#111827}
tbody td{padding:.7rem 1rem;font-size:.83rem;color:#374151;vertical-align:middle}
.dark tbody td{color:#d1d5db}
.alert{padding:.75rem 1rem;border-radius:.6rem;margin-bottom:1rem;font-size:.875rem;display:flex;align-items:center;gap:.5rem}
.alert-success{background:#d1fae5;border:1px solid #6ee7b7;color:#065f46}
.alert-error{background:#fee2e2;border:1px solid #fca5a5;color:#991b1b}
.dark .alert-success{background:#064e3b;border-color:#065f46;color:#6ee7b7}
.dark .alert-error{background:#7f1d1d;border-color:#991b1b;color:#fca5a5}
</style>
</head>
<body class="admin-body bg-kma-bg dark:bg-gray-900">

<!-- Top bar -->
<header class="admin-topbar">
  <div class="flex items-center justify-between w-full">
    <div class="flex items-center gap-3">
      <button id="sidebarToggle" aria-label="Toggle menu" class="text-white/80 hover:text-white w-9 h-9 rounded-lg hover:bg-white/10 flex items-center justify-center transition-colors">
        <i class="bi bi-list text-xl"></i>
      </button>
      <a href="<?php echo BASE_URL; ?>/admin/dashboard.php" class="flex items-center gap-2">
        <div class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
          <i class="bi bi-shield-check text-white text-sm"></i>
        </div>
        <span class="text-white font-bold text-sm hidden sm:block">KMA Admin</span>
      </a>
    </div>
    <div class="flex items-center gap-2">
      <!-- Language toggle: English default, Bangla optional -->
      <div class="lang-toggle" role="group" aria-label="Language">
        <button type="button" data-lang="en">EN</button>
        <button type="button" data-lang="bn">বাং</button>
      </div>
      <button data-admin-theme-toggle class="w-9 h-9 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors">
        <i class="bi bi-moon-fill dark:hidden text-sm"></i>
        <i class="bi bi-sun-fill hidden dark:block text-sm"></i>
      </button>
      <a href="<?php echo BASE_URL; ?>/index.php" target="_blank"
         class="hidden sm:flex w-9 h-9 rounded-lg bg-white/10 hover:bg-white/20 items-center justify-center text-white transition-colors" title="View site">
        <i class="bi bi-box-arrow-up-right text-sm"></i>
      </a>
      <div class="relative" id="userMenuWrap">
        <button id="userMenuBtn" class="flex items-center gap-2 bg-white/15 hover:bg-white/25 transition-colors rounded-lg px-3 py-1.5">
          <div class="w-7 h-7 rounded-full bg-gold flex items-center justify-center text-kma-dark font-bold text-xs">
            <?php echo strtoupper(mb_substr($adminName,0,1)); ?>
          </div>
          <span class="text-white text-sm font-semibold hidden sm:block"><?php echo h($adminName); ?></span>
          <i class="bi bi-chevron-down text-white/60 text-xs"></i>
        </button>
        <div id="userMenuDrop" class="hidden absolute right-0 top-full mt-1.5 w-48 bg-white dark:bg-gray-800 rounded-xl shadow-xl border border-kma-border dark:border-gray-700 overflow-hidden z-50">
          <div class="px-4 py-3 border-b border-kma-border dark:border-gray-700">
            <div class="text-xs font-bold text-kma-dark dark:text-white"><?php echo h($adminName); ?></div>
            <div class="text-xs text-kma-muted capitalize"><?php echo h($adminRole); ?></div>
          </div>
          <a href="<?php echo BASE_URL; ?>/admin/views/profile.php" class="flex items-center gap-2 px-4 py-2.5 text-sm text-kma-muted hover:bg-kma-bg dark:hover:bg-gray-700 hover:text-accent transition-colors">
            <i class="bi bi-person-circle"></i> <?php echo t('my_profile'); ?>
          </a>
          <?php if (kmaIsSuperRole($adminRole)): ?>
          <a href="<?php echo BASE_URL; ?>/admin/views/settings.php" class="flex items-center gap-2 px-4 py-2.5 text-sm text-kma-muted hover:bg-kma-bg dark:hover:bg-gray-700 hover:text-accent transition-colors">
            <i class="bi bi-gear-fill"></i> <?php echo t('nav_settings'); ?>
          </a>
          <?php endif; ?>
          <a href="<?php echo BASE_URL; ?>/admin/logout.php" class="flex items-center gap-2 px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors border-t border-kma-border dark:border-gray-700">
            <i class="bi bi-box-arrow-right"></i> <?php echo t('nav_logout'); ?>
          </a>
        </div>
      </div>
    </div>
  </div>
</header>

<div class="admin-sidebar-overlay" id="adminSidebarOverlay"></div>

<aside id="adminSidebar" class="admin-sidebar">
  <nav class="admin-nav">
    <?php foreach ($navItems as $item):
      if (!kmaNavAllowed($item[4], $item[0], $adminRole)) { continue; }
      if (isset($kmaNavGroups[$item[0]])):
        $grp = $kmaNavGroups[$item[0]];
        $grpOpen = in_array($currentAdminPage, $grp['pages'], true);
    ?>
    <div class="admin-nav-group">
      <button type="button" class="admin-nav-link admin-nav-group-toggle <?php echo $grpOpen ? 'active' : ''; ?>" data-nav-group="<?php echo h($item[0]); ?>-group" aria-expanded="<?php echo $grpOpen?'true':'false'; ?>">
        <i class="bi <?php echo h($item[2]); ?>"></i>
        <span class="flex-1 text-left"><?php echo t($item[3]); ?></span>
        <i class="bi bi-chevron-down admin-nav-caret"></i>
      </button>
      <div class="admin-nav-subgroup" id="<?php echo h($item[0]); ?>-group" style="<?php echo $grpOpen ? '' : 'display:none'; ?>">
        <?php foreach ($grp['links'] as $lk):
          if ($lk[4] !== null && !hasPermission($item[4], $lk[4])) { continue; } ?>
        <a href="<?php echo BASE_URL . h($lk[0]); ?>" class="admin-nav-sublink <?php echo $currentAdminPage === $lk[5] ? 'active' : ''; ?>">
          <i class="bi <?php echo h($lk[1]); ?>"></i> <span data-i18n-en><?php echo h($lk[2]); ?></span><span data-i18n-bn><?php echo h($lk[3]); ?></span>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
      <?php continue; endif;
      if ($item[0] === 'admissions'):
        $admActive = $currentAdminPage === 'admissions';
        $subStatus = isset($_GET['status']) ? $_GET['status'] : '';
        $isRequestView = $admActive && $subStatus === 'pending';
        $isFormView = $currentAdminPage === 'admission-form';
        $groupOpen = $admActive || $isFormView;
    ?>
    <div class="admin-nav-group">
      <button type="button" class="admin-nav-link admin-nav-group-toggle <?php echo ($admActive && !$isRequestView) || $isFormView ? 'active' : ''; ?>" data-nav-group="admissions-group" aria-expanded="<?php echo $groupOpen?'true':'false'; ?>">
        <i class="bi <?php echo h($item[2]); ?>"></i>
        <span class="flex-1 text-left"><?php echo t($item[3]); ?></span>
        <i class="bi bi-chevron-down admin-nav-caret"></i>
      </button>
      <div class="admin-nav-subgroup" id="admissions-group" style="<?php echo $groupOpen ? '' : 'display:none'; ?>">
        <a href="<?php echo BASE_URL; ?>/admin/views/admissions.php" class="admin-nav-sublink <?php echo ($admActive && !$isRequestView) ? 'active' : ''; ?>">
          <i class="bi bi-list-ul"></i> <span data-i18n-en>Admission List</span><span data-i18n-bn>ভর্তি তালিকা</span>
        </a>
        <a href="<?php echo BASE_URL; ?>/admin/views/admissions.php?status=pending" class="admin-nav-sublink <?php echo $isRequestView ? 'active' : ''; ?>">
          <i class="bi bi-hourglass-split"></i> <span data-i18n-en>Admission Requests</span><span data-i18n-bn>ভর্তির অনুরোধ</span>
        </a>
        <?php if (hasPermission('admissions', 'insert')): ?>
        <a href="<?php echo BASE_URL; ?>/admin/views/admission-form.php" class="admin-nav-sublink <?php echo $isFormView ? 'active' : ''; ?>">
          <i class="bi bi-plus-circle"></i> <span data-i18n-en>New Admission Form</span><span data-i18n-bn>নতুন ভর্তি ফর্ম</span>
        </a>
        <?php endif; ?>
      </div>
    </div>
      <?php continue; endif; ?>
    <a href="<?php echo h($item[1]); ?>" class="admin-nav-link <?php echo $currentAdminPage===$item[0]?'active':''; ?>">
      <i class="bi <?php echo h($item[2]); ?>"></i>
      <?php echo t($item[3]); ?>
    </a>
    <?php endforeach; ?>
    <div class="admin-nav-divider"></div>
    <a href="<?php echo BASE_URL; ?>/admin/logout.php" class="admin-nav-link" style="color:#dc2626">
      <i class="bi bi-box-arrow-right"></i> <?php echo t('nav_logout'); ?>
    </a>
  </nav>
</aside>

<div class="admin-content-wrap" id="adminContentWrap">
<main class="admin-main">
