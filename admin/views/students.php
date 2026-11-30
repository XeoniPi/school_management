<?php
/**
 * KMA — admin/views/students.php  |  PHP 7.2
 * Student directory: search, filter by class / status, quick actions, CSV export.
 */
require_once dirname(dirname(__DIR__)) . '/config/db.php';
require_once dirname(dirname(__DIR__)) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/acc_ui.php';
require_once dirname(dirname(__DIR__)) . '/config/students.php';

requireAdminLogin();
requirePermission('students', 'read');
$pdo = getDB();
$pageTitle = 'Students | KMA Admin'; $currentAdminPage = 'students'; $pageCss = 'accounting.css,students.css';
$self = BASE_URL . '/admin/views/students.php';
$uid  = (int)$_SESSION['admin_id'];

if (!kmaAccReady($pdo) || !kmaStuReady($pdo)) {
    require_once dirname(__DIR__) . '/includes/admin_header.php';
    echo '<div class="admin-card p-8 text-center"><i class="bi bi-database-exclamation text-4xl text-amber-500 block mb-3"></i><h1 class="text-lg font-bold mb-2">' . accTb('Student module is not installed yet', 'শিক্ষার্থী মডিউল এখনো ইনস্টল হয়নি') . '</h1>'
       . '<p class="text-sm text-kma-muted max-w-xl mx-auto mb-4">' . accTb('Open System Check and press "Install / Repair" (super admin), or import the two SQL files in database/migrations.', 'সিস্টেম চেক খুলে "Install / Repair" চাপুন (সুপার অ্যাডমিন), অথবা database/migrations-এর দুটি SQL ফাইল ইমপোর্ট করুন।') . '</p>'
       . '<a href="' . BASE_URL . '/admin/views/accounts-setup.php" class="btn-primary inline-flex"><i class="bi bi-tools"></i> ' . accTb('Open System Check', 'সিস্টেম চেক খুলুন') . '</a></div>';
    require_once dirname(__DIR__) . '/includes/admin_footer.php'; exit;
}
kmaStuEnsureAll($pdo, $uid);

$q      = isset($_GET['q']) ? kmaAccCleanText($_GET['q'], 60) : '';
$cls    = (int)(isset($_GET['cls']) ? $_GET['cls'] : 0);
$stat   = isset($_GET['st']) && isset(kmaStuStatuses()[$_GET['st']]) ? $_GET['st'] : (isset($_GET['st']) && $_GET['st'] === 'all' ? 'all' : 'active');
$gender = isset($_GET['g']) && in_array($_GET['g'], ['male', 'female'], true) ? $_GET['g'] : '';
$page   = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1)); $perPage = 25; $offset = ($page - 1) * $perPage;

$where = "a.status='enrolled'"; $params = [];
if ($stat !== 'all') { $where .= ' AND p.status=?'; $params[] = $stat; }
if ($cls) { $where .= ' AND p.class_id=?'; $params[] = $cls; }
if ($gender !== '') { $where .= ' AND a.gender=?'; $params[] = $gender; }
if ($q !== '') {
    $where .= ' AND (a.student_name_en LIKE ? OR a.student_name_bn LIKE ? OR p.student_code LIKE ? OR a.guardian_phone LIKE ? OR a.app_no LIKE ? OR a.father_name LIKE ?'
            . (ctype_digit($q) ? ' OR p.roll_no = ' . (int)$q : '') . ')';
    $lk = '%' . $q . '%'; array_push($params, $lk, $lk, $lk, $lk, $lk, $lk);
}
$from = 'FROM admissions a JOIN student_profiles p ON p.student_id=a.id LEFT JOIN classes c ON c.id=p.class_id';

/* CSV export */
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $st = $pdo->prepare("SELECT p.student_code, a.student_name_en, a.student_name_bn, c.class_name, p.section, p.roll_no, p.session_year, p.status, a.gender, a.dob, a.guardian_phone, a.father_name, a.mother_name $from WHERE $where ORDER BY c.sort_order, p.section, p.roll_no, a.student_name_en");
    $st->execute($params); $out = [];
    foreach ($st->fetchAll() as $r) { $out[] = [$r['student_code'], $r['student_name_en'], $r['student_name_bn'], $r['class_name'], $r['section'], $r['roll_no'], $r['session_year'], $r['status'], $r['gender'], $r['dob'], $r['guardian_phone'], $r['father_name'], $r['mother_name']]; }
    accCsv('kma_students_' . date('Ymd') . '.csv', ['Student ID', 'Name (EN)', 'Name (BN)', 'Class', 'Section', 'Roll', 'Session', 'Status', 'Gender', 'Date of birth', 'Guardian phone', 'Father', 'Mother'], $out);
}

$cnt = $pdo->prepare("SELECT COUNT(*) $from WHERE $where"); $cnt->execute($params);
$total = (int)$cnt->fetchColumn(); $pages = max(1, (int)ceil($total / $perPage));
$st = $pdo->prepare("SELECT a.id, a.student_name_en, a.student_name_bn, a.gender, a.guardian_phone, a.photo_path, p.student_code, p.section, p.roll_no, p.status, p.session_year, c.class_name $from WHERE $where
                     ORDER BY c.sort_order, p.section, p.roll_no, a.student_name_en LIMIT " . (int)$perPage . ' OFFSET ' . (int)$offset);
$st->execute($params); $rows = $st->fetchAll();

/* counters for chips + cards (active students only, independent of the filters) */
$tot = $pdo->query("SELECT COUNT(*) n, SUM(a.gender='male') b, SUM(a.gender='female') g FROM admissions a JOIN student_profiles p ON p.student_id=a.id WHERE a.status='enrolled' AND p.status='active'")->fetch();
$perClass = []; foreach ($pdo->query("SELECT c.id, c.class_name, COUNT(p.id) n FROM classes c LEFT JOIN student_profiles p ON p.class_id=c.id AND p.status='active' LEFT JOIN admissions a ON a.id=p.student_id AND a.status='enrolled' WHERE c.is_active=1 GROUP BY c.id, c.class_name, c.sort_order ORDER BY c.sort_order")->fetchAll() as $x) { $perClass[] = $x; }
$dues = [];
if (kmaAccReady($pdo) && $rows) {
    foreach ($rows as $r) { $s = kmaStuFeeSummary($pdo, (int)$r['id']); $dues[(int)$r['id']] = $s ? $s['due'] : 0; }
}
$qsBase = ['q' => $q, 'st' => $stat, 'g' => $gender]; $qs = http_build_query(array_filter(['q' => $q, 'cls' => $cls, 'st' => $stat !== 'active' ? $stat : '', 'g' => $gender]));
$stLb = kmaStuStatuses();

require_once dirname(__DIR__) . '/includes/admin_header.php';
?>
<div class="flex items-center justify-between mb-5 flex-wrap gap-3">
  <div><h1 class="text-lg font-bold text-kma-dark dark:text-white"><?php echo accTb('Students', 'শিক্ষার্থী'); ?></h1>
    <p class="text-kma-muted text-xs mt-0.5"><?php echo accTb('Everything about each student in one place: profile, class, fees, documents and notes.', 'প্রতিটি শিক্ষার্থীর সব তথ্য এক জায়গায়: প্রোফাইল, ক্লাস, ফি, ডকুমেন্ট ও নোট।'); ?></p></div>
  <div class="flex gap-2 flex-wrap acc-noprint">
    <?php if (hasPermission('admissions', 'insert')): ?><a href="<?php echo BASE_URL; ?>/admin/views/admission-form.php" class="btn-primary"><i class="bi bi-person-plus-fill"></i> <?php echo accTb('Admit new student', 'নতুন ভর্তি'); ?></a><?php endif; ?>
    <a href="<?php echo h($self . '?' . http_build_query(array_filter(['q' => $q, 'cls' => $cls, 'st' => $stat, 'g' => $gender, 'export' => 'csv']))); ?>" class="btn-outline"><i class="bi bi-filetype-csv"></i> CSV</a>
  </div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
  <?php echo accStatCard('bi-mortarboard-fill', 'bg-green-100 text-green-600', (int)$tot['n'], 'Active students', 'সক্রিয় শিক্ষার্থী'); ?>
  <?php echo accStatCard('bi-gender-male', 'bg-blue-100 text-blue-600', (int)$tot['b'], 'Boys', 'ছেলে'); ?>
  <?php echo accStatCard('bi-gender-female', 'bg-pink-100 text-pink-600', (int)$tot['g'], 'Girls', 'মেয়ে'); ?>
  <?php echo accStatCard('bi-grid-3x3-gap-fill', 'bg-amber-100 text-amber-600', count($perClass), 'Classes', 'শ্রেণি'); ?>
</div>

<div class="stu-chips acc-noprint">
  <a href="<?php echo h($self . '?' . http_build_query(array_filter(['q' => $q, 'st' => $stat !== 'active' ? $stat : '', 'g' => $gender]))); ?>" class="stu-chip <?php echo !$cls ? 'on' : ''; ?>"><?php echo accTb('All classes', 'সব শ্রেণি'); ?></a>
  <?php foreach ($perClass as $pc): ?><a href="<?php echo h($self . '?' . http_build_query(array_filter(['q' => $q, 'cls' => $pc['id'], 'st' => $stat !== 'active' ? $stat : '', 'g' => $gender]))); ?>" class="stu-chip <?php echo $cls === (int)$pc['id'] ? 'on' : ''; ?>"><?php echo h($pc['class_name']); ?> <b><?php echo (int)$pc['n']; ?></b></a><?php endforeach; ?>
</div>

<form method="GET" class="admin-card p-4 mb-4 flex flex-wrap items-end gap-3 acc-noprint">
  <?php if ($cls): ?><input type="hidden" name="cls" value="<?php echo (int)$cls; ?>"/><?php endif; ?>
  <div class="flex-1 min-w-[200px]"><label class="form-label"><?php echo accTb('Search', 'খুঁজুন'); ?></label><input type="text" name="q" class="form-input" value="<?php echo h($q); ?>" placeholder="Name, student ID, roll, guardian phone…"/></div>
  <div><label class="form-label"><?php echo accTb('Status', 'অবস্থা'); ?></label><select name="st" class="form-input"><option value="active" <?php echo $stat === 'active' ? 'selected' : ''; ?>>Active</option><option value="all" <?php echo $stat === 'all' ? 'selected' : ''; ?>>All</option>
    <?php foreach ($stLb as $k => $lb) { if ($k !== 'active') { echo '<option value="' . $k . '"' . ($stat === $k ? ' selected' : '') . '>' . h($lb[0]) . '</option>'; } } ?></select></div>
  <div><label class="form-label"><?php echo accTb('Gender', 'লিঙ্গ'); ?></label><select name="g" class="form-input"><option value="">All</option><option value="male" <?php echo $gender === 'male' ? 'selected' : ''; ?>>Boys</option><option value="female" <?php echo $gender === 'female' ? 'selected' : ''; ?>>Girls</option></select></div>
  <button type="submit" class="btn-primary"><i class="bi bi-search"></i> <?php echo accTb('Search', 'খুঁজুন'); ?></button>
  <a href="<?php echo $self; ?>" class="btn-outline"><i class="bi bi-x-lg"></i> <?php echo accTb('Reset', 'রিসেট'); ?></a>
</form>

<div class="admin-card overflow-hidden">
  <?php if (!$rows): ?>
  <div class="py-14 text-center text-kma-muted text-sm"><i class="bi bi-people text-3xl block mb-2 opacity-30"></i><?php echo accTb('No students found. Try a different search, or admit a new student.', 'কোনো শিক্ষার্থী পাওয়া যায়নি। অন্যভাবে খুঁজুন অথবা নতুন ভর্তি করুন।'); ?></div>
  <?php else: ?>
  <div class="overflow-x-auto"><table>
    <thead><tr><th><?php echo accTb('Student', 'শিক্ষার্থী'); ?></th><th><?php echo accTb('ID', 'আইডি'); ?></th><th><?php echo accTb('Class · Section · Roll', 'শ্রেণি · শাখা · রোল'); ?></th><th><?php echo accTb('Guardian phone', 'অভিভাবকের ফোন'); ?></th><th class="text-right"><?php echo accTb('Fee due', 'ফি বকেয়া'); ?></th><th><?php echo accTb('Status', 'অবস্থা'); ?></th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $due = isset($dues[(int)$r['id']]) ? $dues[(int)$r['id']] : 0; $nm = $r['student_name_en'] ?: $r['student_name_bn']; ?>
      <tr>
        <td><a href="<?php echo BASE_URL; ?>/admin/views/student-profile.php?id=<?php echo (int)$r['id']; ?>" class="flex items-center gap-3 hover:text-accent">
          <?php if ($r['photo_path']): ?><img src="<?php echo h(UPLOAD_IMAGES_URL . $r['photo_path']); ?>" alt="" class="stu-avatar" loading="lazy"/><?php else: ?><span class="stu-avatar stu-avatar-txt"><?php echo h(mb_strtoupper(mb_substr($nm, 0, 1))); ?></span><?php endif; ?>
          <span><span class="font-semibold text-sm block"><?php echo h($nm); ?></span><span class="text-xs text-kma-muted"><?php echo h($r['student_name_bn']); ?></span></span></a></td>
        <td class="font-mono text-xs"><?php echo h($r['student_code']); ?></td>
        <td class="text-xs"><?php echo h($r['class_name'] ?: '—'); ?><?php echo $r['section'] !== '' ? ' · ' . h($r['section']) : ''; ?><?php echo $r['roll_no'] ? ' · #' . (int)$r['roll_no'] : ''; ?></td>
        <td class="text-xs font-mono"><?php echo h($r['guardian_phone']); ?></td>
        <td class="text-right font-mono text-xs <?php echo $due > 0 ? 'acc-money-out' : ''; ?>"><?php echo $due > 0 ? '৳ ' . kmaAccFmt($due) : '—'; ?></td>
        <td><span class="badge stu-st-<?php echo h($r['status']); ?>"><?php echo accTb($stLb[$r['status']][0], $stLb[$r['status']][1]); ?></span></td>
        <td class="whitespace-nowrap"><a href="<?php echo BASE_URL; ?>/admin/views/student-profile.php?id=<?php echo (int)$r['id']; ?>" class="text-accent text-xs font-semibold hover:underline"><i class="bi bi-person-lines-fill"></i> <?php echo accTb('Profile', 'প্রোফাইল'); ?></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php echo accPager($page, $pages, $self . ($qs ? '?' . $qs : '')); endif; ?>
</div>
<script src="<?php echo BASE_URL; ?>/assets/js/accounting.js"></script>
<?php require_once dirname(__DIR__) . '/includes/admin_footer.php'; ?>
