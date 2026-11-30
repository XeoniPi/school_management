<?php
/**
 * KMA — admin/views/student-profile.php  |  PHP 7.2
 * Student 360° profile: Overview · Fees · Documents · Notes · History, and the Edit form.
 */
require_once dirname(dirname(__DIR__)) . '/config/db.php';
require_once dirname(dirname(__DIR__)) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/acc_ui.php';
require_once dirname(dirname(__DIR__)) . '/config/students.php';

requireAdminLogin();
requirePermission('students', 'read');
$pdo = getDB();
$pageTitle = 'Student Profile | KMA Admin'; $currentAdminPage = 'students'; $pageCss = 'accounting.css,students.css';
$uid  = (int)$_SESSION['admin_id'];
$id   = (int)(isset($_GET['id']) ? $_GET['id'] : (isset($_POST['student_id']) ? $_POST['student_id'] : 0));
$list = BASE_URL . '/admin/views/students.php';
$self = BASE_URL . '/admin/views/student-profile.php';

if (!kmaAccReady($pdo) || !kmaStuReady($pdo)) { accRedirect($list); }
kmaStuEnsureProfile($pdo, $id, $uid);
$s = kmaStuGet($pdo, $id);
if (!$s) { accRedirect($list, 'Student not found (only enrolled students have a profile).', 'error'); }

$action = isset($_GET['action']) ? $_GET['action'] : '';
$tab    = isset($_GET['tab']) && in_array($_GET['tab'], ['overview', 'fees', 'docs', 'notes', 'history'], true) ? $_GET['tab'] : 'overview';
$me     = $self . '?id=' . $id;

/* ═══════════ POST ═══════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pa = isset($_POST['post_action']) ? $_POST['post_action'] : '';
    $need = $pa === 'save_student' ? 'edit' : (in_array($pa, ['delete_note', 'delete_doc'], true) ? 'delete' : 'insert');
    if (accPostGuard('students', $need) !== true) { accRedirect($me); }

    if ($pa === 'save_student') {
        $newPhoto = null; $oldPhoto = $s['photo_path'];
        $ok = accRun(function () use ($pdo, $id, $uid, &$newPhoto) {
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE && $_FILES['photo']['name'] !== '') { $newPhoto = kmaStuSavePhoto($_FILES['photo'], $id); }
            try { return kmaStuSave($pdo, $id, $_POST, $uid, $newPhoto); }
            catch (Throwable $e) { if ($newPhoto) { kmaStuRemoveOldPhoto($newPhoto); $newPhoto = null; } throw $e; }
        });
        if ($ok) { if ($newPhoto) { kmaStuRemoveOldPhoto($oldPhoto); } accRedirect($me, 'Student profile saved.'); }
        accRedirect($me . '&action=edit');
    }
    if ($pa === 'add_note') {
        $ok = accRun(function () use ($pdo, $id, $uid) { kmaStuAddNote($pdo, $id, isset($_POST['category']) ? $_POST['category'] : '', isset($_POST['note']) ? $_POST['note'] : '', $uid); return true; });
        accRedirect($me . '&tab=notes', $ok ? 'Note added.' : null);
    }
    if ($pa === 'delete_note') {
        $ok = accRun(function () use ($pdo, $uid) { kmaStuDeleteNote($pdo, (int)$_POST['note_id'], $uid); return true; });
        accRedirect($me . '&tab=notes', $ok ? 'Note deleted.' : null);
    }
    if ($pa === 'add_doc') {
        $file = isset($_FILES['doc_file']) ? $_FILES['doc_file'] : ['error' => UPLOAD_ERR_NO_FILE];
        $ok = accRun(function () use ($pdo, $id, $uid, $file) { return kmaStuAddDocument($pdo, $id, isset($_POST['doc_type']) ? $_POST['doc_type'] : '', isset($_POST['title']) ? $_POST['title'] : '', $file, $uid); });
        accRedirect($me . '&tab=docs', $ok ? 'Document uploaded.' : null);
    }
    if ($pa === 'delete_doc') {
        $ok = accRun(function () use ($pdo, $uid) { kmaStuDeleteDocument($pdo, (int)$_POST['doc_id'], $uid); return true; });
        accRedirect($me . '&tab=docs', $ok ? 'Document deleted.' : null);
    }
    accRedirect($me);
}

$stLb = kmaStuStatuses();
$nm = $s['student_name_en'] ?: $s['student_name_bn'];
$age = kmaStuAge($s['dob']);
$genderLb = ['male' => ['Male', 'ছেলে'], 'female' => ['Female', 'মেয়ে'], 'other' => ['Other', 'অন্যান্য']];
$relLb = ['islam' => 'Islam', 'hinduism' => 'Hinduism', 'christianity' => 'Christianity', 'buddhism' => 'Buddhism', 'other' => 'Other'];
$kv = function ($en, $bn, $val) { return '<dt>' . accTb($en, $bn) . '</dt><dd>' . ($val === null || $val === '' ? '<span class="text-kma-muted">—</span>' : h($val)) . '</dd>'; };

require_once dirname(__DIR__) . '/includes/admin_header.php';
echo accFlashHtml();
?>
<div class="mb-4 flex items-center justify-between flex-wrap gap-2 acc-noprint">
  <a href="<?php echo $list; ?>" class="text-sm text-kma-muted hover:text-accent"><i class="bi bi-arrow-left"></i> <?php echo accTb('All students', 'সব শিক্ষার্থী'); ?></a>
  <div class="flex gap-2 flex-wrap">
    <?php if (hasPermission('students', 'edit') && $action !== 'edit'): ?><a href="<?php echo $me; ?>&action=edit" class="btn-primary"><i class="bi bi-pencil-square"></i> <?php echo accTb('Edit profile', 'প্রোফাইল সম্পাদনা'); ?></a><?php endif; ?>
    <?php if (hasPermission('accounts', 'insert')): ?><a href="<?php echo BASE_URL; ?>/admin/views/accounts-fees.php?action=pay&student=<?php echo $id; ?>" class="btn-outline"><i class="bi bi-cash-coin"></i> <?php echo accTb('Collect fee', 'ফি আদায়'); ?></a><?php endif; ?>
    <button type="button" class="btn-outline" data-print><i class="bi bi-printer"></i> <?php echo accTb('Print', 'প্রিন্ট'); ?></button>
  </div>
</div>

<div class="admin-card p-5 mb-5">
  <div class="stu-hero">
    <?php if ($s['photo_path']): ?><img src="<?php echo h(UPLOAD_IMAGES_URL . $s['photo_path']); ?>" alt="" class="stu-photo"/>
    <?php else: ?><div class="stu-photo stu-photo-txt"><?php echo h(mb_strtoupper(mb_substr($nm, 0, 1))); ?></div><?php endif; ?>
    <div class="stu-hero-main">
      <div class="stu-name text-kma-dark dark:text-white"><?php echo h($nm); ?></div>
      <div class="stu-sub"><?php echo h($s['student_name_bn']); ?></div>
      <div class="stu-pills">
        <span class="stu-pill"><i class="bi bi-person-badge"></i> <?php echo h($s['student_code']); ?></span>
        <span class="stu-pill"><i class="bi bi-journal-bookmark"></i> <?php echo h($s['class_name'] ?: '—'); ?><?php echo $s['section'] !== '' ? ' · ' . h($s['section']) : ''; ?><?php echo $s['roll_no'] ? ' · ' . accTb('Roll', 'রোল') . ' ' . (int)$s['roll_no'] : ''; ?></span>
        <span class="stu-pill"><i class="bi bi-calendar3"></i> <?php echo accTb('Session', 'সেশন'); ?> <?php echo (int)$s['session_year']; ?></span>
        <?php if ($age !== null): ?><span class="stu-pill"><i class="bi bi-hourglass-split"></i> <?php echo (int)$age; ?> <?php echo accTb('years', 'বছর'); ?></span><?php endif; ?>
        <span class="stu-pill"><i class="bi bi-telephone"></i> <?php echo h($s['guardian_phone']); ?></span>
        <span class="badge stu-st-<?php echo h($s['pstatus']); ?>"><?php echo accTb($stLb[$s['pstatus']][0], $stLb[$s['pstatus']][1]); ?></span>
      </div>
    </div>
  </div>
</div>

<?php
/* ═══════════════════ EDIT FORM ═══════════════════ */
if ($action === 'edit' && hasPermission('students', 'edit')):
    $o = function ($k, $default = '') { return accOld($k, $default); };
    $classRows = []; foreach ($pdo->query('SELECT id, class_name, is_active FROM classes ORDER BY sort_order')->fetchAll() as $c) { if ($c['is_active'] || (int)$c['id'] === (int)$s['class_id']) { $classRows[] = [$c['id'], $c['class_name']]; } }
    $stRows = []; foreach ($stLb as $k => $lb) { $stRows[] = [$k, $lb[0]]; }
    $bloods = []; foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $b) { $bloods[] = [$b, $b]; }
    $incRows = [['low', 'Below ১ lakh'], ['medium', '১–৩ lakh'], ['high', '৩–৬ lakh'], ['higher', 'Above ৬ lakh']];
    $relRows = []; foreach ($relLb as $k => $lb) { $relRows[] = [$k, $lb]; }
?>
<form method="POST" action="<?php echo $me; ?>&action=edit" enctype="multipart/form-data" class="admin-card p-6 max-w-4xl acc-bigform" data-once>
  <?php echo accCsrf(); ?><input type="hidden" name="post_action" value="save_student"/><input type="hidden" name="student_id" value="<?php echo $id; ?>"/>
  <?php echo accHelpBox('Change only what is wrong and press Save at the bottom. Fields marked * are required. If you change the class, section or roll, the change is saved in the History tab automatically.', 'যেটা ভুল শুধু সেটা বদলে নিচে Save চাপুন। * চিহ্নিত ঘর আবশ্যক। ক্লাস, শাখা বা রোল বদলালে সেটা হিস্ট্রি ট্যাবে নিজে নিজেই জমা হবে।'); ?>

  <div class="stu-form-sec"><i class="bi bi-person-fill"></i> <?php echo accTb('Student', 'শিক্ষার্থী'); ?></div>
  <div class="grid sm:grid-cols-2 gap-4">
    <div><label class="form-label"><?php echo accTb('Name (Bangla)', 'নাম (বাংলায়)'); ?> <span class="acc-req">*</span></label><input type="text" name="student_name_bn" class="form-input" maxlength="120" required value="<?php echo h($o('student_name_bn', $s['student_name_bn'])); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Name (English)', 'নাম (ইংরেজিতে)'); ?> <span class="acc-req">*</span></label><input type="text" name="student_name_en" class="form-input" maxlength="120" required value="<?php echo h($o('student_name_en', $s['student_name_en'])); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Date of birth', 'জন্ম তারিখ'); ?> <span class="acc-req">*</span></label><input type="date" name="dob" class="form-input" required value="<?php echo h($o('dob', $s['dob'])); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Gender', 'লিঙ্গ'); ?> <span class="acc-req">*</span></label><select name="gender" class="form-input" required><?php echo accOptions([['male', 'Male / ছেলে'], ['female', 'Female / মেয়ে'], ['other', 'Other']], $o('gender', $s['gender'])); ?></select></div>
    <div><label class="form-label"><?php echo accTb('Religion', 'ধর্ম'); ?></label><select name="religion" class="form-input"><?php echo accOptions($relRows, $o('religion', $s['religion'])); ?></select></div>
    <div><label class="form-label"><?php echo accTb('Blood group', 'রক্তের গ্রুপ'); ?></label><select name="blood_group" class="form-input"><?php echo accOptions($bloods, $o('blood_group', $s['blood_group']), '— unknown —'); ?></select></div>
    <div><label class="form-label"><?php echo accTb('Birth registration no. (17 digits)', 'জন্ম নিবন্ধন নং (১৭ সংখ্যা)'); ?> <span class="acc-req">*</span></label><input type="text" inputmode="numeric" name="birth_cert_no" class="form-input" maxlength="20" required value="<?php echo h($o('birth_cert_no', $s['birth_cert_no'])); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Previous school', 'পূর্ববর্তী বিদ্যালয়'); ?></label><input type="text" name="prev_school" class="form-input" maxlength="200" value="<?php echo h($o('prev_school', $s['prev_school'])); ?>"/></div>
  </div>

  <div class="stu-form-sec"><i class="bi bi-journal-bookmark-fill"></i> <?php echo accTb('Class & roll', 'ক্লাস ও রোল'); ?></div>
  <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div><label class="form-label"><?php echo accTb('Class', 'শ্রেণি'); ?> <span class="acc-req">*</span></label><select name="class_id" class="form-input" required><?php echo accOptions($classRows, $o('class_id', $s['class_id'])); ?></select></div>
    <div><label class="form-label"><?php echo accTb('Section', 'শাখা'); ?></label><input type="text" name="section" class="form-input" maxlength="10" placeholder="A" value="<?php echo h($o('section', $s['section'])); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Roll no.', 'রোল নং'); ?></label><input type="text" inputmode="numeric" name="roll_no" class="form-input" maxlength="4" value="<?php echo h($o('roll_no', $s['roll_no'])); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Session (year)', 'সেশন (সাল)'); ?> <span class="acc-req">*</span></label><input type="text" inputmode="numeric" name="session_year" class="form-input" maxlength="4" required value="<?php echo h($o('session_year', $s['session_year'])); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Student status', 'শিক্ষার্থীর অবস্থা'); ?></label><select name="pstatus" class="form-input"><?php echo accOptions($stRows, $o('pstatus', $s['pstatus'])); ?></select></div>
    <div class="lg:col-span-3"><label class="form-label"><?php echo accTb('Reason for class / roll change (optional)', 'ক্লাস/রোল বদলের কারণ (ঐচ্ছিক)'); ?></label><input type="text" name="change_reason" class="form-input" maxlength="150" placeholder="e.g. Promoted to next class" value="<?php echo h($o('change_reason')); ?>"/></div>
  </div>

  <div class="stu-form-sec"><i class="bi bi-people-fill"></i> <?php echo accTb('Guardian', 'অভিভাবক'); ?></div>
  <div class="grid sm:grid-cols-2 gap-4">
    <div><label class="form-label"><?php echo accTb('Father\'s name', 'পিতার নাম'); ?> <span class="acc-req">*</span></label><input type="text" name="father_name" class="form-input" maxlength="120" required value="<?php echo h($o('father_name', $s['father_name'])); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Mother\'s name', 'মাতার নাম'); ?> <span class="acc-req">*</span></label><input type="text" name="mother_name" class="form-input" maxlength="120" required value="<?php echo h($o('mother_name', $s['mother_name'])); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Father\'s occupation', 'পিতার পেশা'); ?></label><input type="text" name="father_occupation" class="form-input" maxlength="80" value="<?php echo h($o('father_occupation', $s['father_occupation'])); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Mother\'s occupation', 'মাতার পেশা'); ?></label><input type="text" name="mother_occupation" class="form-input" maxlength="80" value="<?php echo h($o('mother_occupation', $s['mother_occupation'])); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Guardian mobile (01XXXXXXXXX)', 'অভিভাবকের মোবাইল (01XXXXXXXXX)'); ?> <span class="acc-req">*</span></label><input type="tel" name="guardian_phone" class="form-input" maxlength="11" required value="<?php echo h($o('guardian_phone', $s['guardian_phone'])); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Guardian email', 'অভিভাবকের ইমেইল'); ?></label><input type="email" name="guardian_email" class="form-input" maxlength="120" value="<?php echo h($o('guardian_email', $s['guardian_email'])); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Father\'s NID', 'পিতার NID'); ?> <span class="acc-req">*</span></label><input type="text" inputmode="numeric" name="father_nid" class="form-input" maxlength="17" required value="<?php echo h($o('father_nid', $s['father_nid'])); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Family yearly income', 'পারিবারিক বার্ষিক আয়'); ?></label><select name="annual_income" class="form-input"><?php echo accOptions($incRows, $o('annual_income', $s['annual_income']), '— not told —'); ?></select></div>
  </div>

  <div class="stu-form-sec"><i class="bi bi-geo-alt-fill"></i> <?php echo accTb('Address', 'ঠিকানা'); ?></div>
  <div class="grid sm:grid-cols-3 gap-4">
    <div class="sm:col-span-3"><label class="form-label"><?php echo accTb('Address', 'ঠিকানা'); ?> <span class="acc-req">*</span></label><input type="text" name="address" class="form-input" maxlength="500" required value="<?php echo h($o('address', $s['address'])); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('District', 'জেলা'); ?> <span class="acc-req">*</span></label><input type="text" name="district" class="form-input" maxlength="60" required value="<?php echo h($o('district', $s['district'])); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Upazila', 'উপজেলা'); ?></label><input type="text" name="upazila" class="form-input" maxlength="60" value="<?php echo h($o('upazila', $s['upazila'])); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Post code', 'পোস্ট কোড'); ?></label><input type="text" inputmode="numeric" name="post_code" class="form-input" maxlength="4" value="<?php echo h($o('post_code', $s['post_code'])); ?>"/></div>
  </div>

  <div class="stu-form-sec"><i class="bi bi-heart-pulse-fill"></i> <?php echo accTb('Emergency contact & health', 'জরুরি যোগাযোগ ও স্বাস্থ্য'); ?></div>
  <div class="grid sm:grid-cols-3 gap-4">
    <div><label class="form-label"><?php echo accTb('Emergency contact name', 'জরুরি যোগাযোগের নাম'); ?></label><input type="text" name="emergency_name" class="form-input" maxlength="120" value="<?php echo h($o('emergency_name', $s['emergency_name'])); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Relation', 'সম্পর্ক'); ?></label><input type="text" name="emergency_relation" class="form-input" maxlength="40" placeholder="Uncle, Neighbour…" value="<?php echo h($o('emergency_relation', $s['emergency_relation'])); ?>"/></div>
    <div><label class="form-label"><?php echo accTb('Emergency phone', 'জরুরি ফোন'); ?></label><input type="tel" name="emergency_phone" class="form-input" maxlength="11" value="<?php echo h($o('emergency_phone', $s['emergency_phone'])); ?>"/></div>
    <div class="sm:col-span-3"><label class="form-label"><?php echo accTb('Medical notes / allergies', 'স্বাস্থ্য সংক্রান্ত তথ্য / অ্যালার্জি'); ?></label><input type="text" name="medical_notes" class="form-input" maxlength="500" value="<?php echo h($o('medical_notes', $s['medical_notes'])); ?>"/></div>
  </div>

  <div class="stu-form-sec"><i class="bi bi-image-fill"></i> <?php echo accTb('Photo', 'ছবি'); ?></div>
  <div class="stu-photo-edit">
    <?php if ($s['photo_path']): ?><img src="<?php echo h(UPLOAD_IMAGES_URL . $s['photo_path']); ?>" alt="" class="stu-avatar stu-avatar-lg"/><?php endif; ?>
    <div><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="form-input"/><div class="acc-help"><?php echo accTb('Optional. JPG, PNG or WEBP, up to 2 MB. Leave empty to keep the current photo.', 'ঐচ্ছিক। JPG/PNG/WEBP, সর্বোচ্চ ২ MB। খালি রাখলে আগের ছবি থাকবে।'); ?></div></div>
  </div>

  <div class="flex gap-3 mt-6 pt-4 border-t border-kma-border dark:border-gray-700">
    <button type="submit" class="btn-primary"><i class="bi bi-check-lg"></i> <?php echo accTb('Save changes', 'পরিবর্তন সংরক্ষণ'); ?></button>
    <a href="<?php echo $me; ?>" class="btn-outline"><?php echo accTb('Cancel', 'বাতিল'); ?></a>
  </div>
</form>

<?php else:
/* ═══════════════════ TABS ═══════════════════ */
    echo accTabs([
        'overview' => [$me . '&tab=overview', 'Overview', 'সারসংক্ষেপ', 'bi-person-lines-fill'],
        'fees'     => [$me . '&tab=fees', 'Fees', 'ফি', 'bi-cash-coin'],
        'docs'     => [$me . '&tab=docs', 'Documents', 'ডকুমেন্ট', 'bi-folder2-open'],
        'notes'    => [$me . '&tab=notes', 'Notes', 'নোট', 'bi-journal-text'],
        'history'  => [$me . '&tab=history', 'History', 'ইতিহাস', 'bi-clock-history'],
    ], $tab);

    /* ─── OVERVIEW ─── */
    if ($tab === 'overview'): ?>
<div class="stu-grid two">
  <div class="admin-card p-5"><div class="stu-card-title"><i class="bi bi-person-fill"></i> <?php echo accTb('Student', 'শিক্ষার্থী'); ?></div><dl class="acc-kv">
    <?php echo $kv('Name (EN)', 'নাম (ইংরেজি)', $s['student_name_en']) . $kv('Name (BN)', 'নাম (বাংলা)', $s['student_name_bn']) . $kv('Date of birth', 'জন্ম তারিখ', date('d M Y', strtotime($s['dob'])) . ($age !== null ? ' (' . $age . ' y)' : ''))
        . $kv('Gender', 'লিঙ্গ', $genderLb[$s['gender']][0]) . $kv('Religion', 'ধর্ম', $relLb[$s['religion']]) . $kv('Blood group', 'রক্তের গ্রুপ', $s['blood_group']) . $kv('Birth reg. no.', 'জন্ম নিবন্ধন', $s['birth_cert_no']); ?></dl></div>
  <div class="admin-card p-5"><div class="stu-card-title"><i class="bi bi-journal-bookmark-fill"></i> <?php echo accTb('School', 'বিদ্যালয়'); ?></div><dl class="acc-kv">
    <?php echo $kv('Student ID', 'স্টুডেন্ট আইডি', $s['student_code']) . $kv('Class', 'শ্রেণি', $s['class_name']) . $kv('Section', 'শাখা', $s['section']) . $kv('Roll', 'রোল', $s['roll_no'] ? (string)$s['roll_no'] : '')
        . $kv('Session', 'সেশন', (string)$s['session_year']) . $kv('Joined on', 'ভর্তির তারিখ', $s['joined_on'] ? date('d M Y', strtotime($s['joined_on'])) : '') . $kv('Application no.', 'আবেদন নং', $s['app_no']) . $kv('Previous school', 'পূর্ববর্তী বিদ্যালয়', $s['prev_school']); ?></dl></div>
  <div class="admin-card p-5"><div class="stu-card-title"><i class="bi bi-people-fill"></i> <?php echo accTb('Guardian', 'অভিভাবক'); ?></div><dl class="acc-kv">
    <?php echo $kv("Father", 'পিতা', $s['father_name']) . $kv('Father\'s job', 'পিতার পেশা', $s['father_occupation']) . $kv('Mother', 'মাতা', $s['mother_name']) . $kv('Mother\'s job', 'মাতার পেশা', $s['mother_occupation'])
        . $kv('Mobile', 'মোবাইল', $s['guardian_phone']) . $kv('Email', 'ইমেইল', $s['guardian_email']) . $kv('Father\'s NID', 'পিতার NID', $s['father_nid']); ?></dl></div>
  <div class="admin-card p-5"><div class="stu-card-title"><i class="bi bi-geo-alt-fill"></i> <?php echo accTb('Address', 'ঠিকানা'); ?></div><dl class="acc-kv">
    <?php echo $kv('Address', 'ঠিকানা', $s['address']) . $kv('District', 'জেলা', $s['district']) . $kv('Upazila', 'উপজেলা', $s['upazila']) . $kv('Post code', 'পোস্ট কোড', $s['post_code']); ?></dl></div>
  <div class="admin-card p-5 md:col-span-2"><div class="stu-card-title"><i class="bi bi-heart-pulse-fill"></i> <?php echo accTb('Emergency & health', 'জরুরি যোগাযোগ ও স্বাস্থ্য'); ?></div><dl class="acc-kv">
    <?php echo $kv('Contact', 'যোগাযোগ', trim($s['emergency_name'] . ($s['emergency_relation'] ? ' (' . $s['emergency_relation'] . ')' : ''))) . $kv('Phone', 'ফোন', $s['emergency_phone']) . $kv('Medical notes', 'স্বাস্থ্য তথ্য', $s['medical_notes']); ?></dl></div>
</div>

<?php /* ─── FEES ─── */
    elseif ($tab === 'fees'):
        $sum = kmaStuFeeSummary($pdo, $id); $canAcc = hasPermission('accounts', 'read');
        $fb = BASE_URL . '/admin/views/accounts-fees.php';
        $inv = $pdo->prepare("SELECT i.id, i.invoice_no, i.invoice_date, i.due_date, i.period_label, i.total, i.status,
                COALESCE((SELECT SUM(a.amount) FROM fee_payment_allocations a JOIN fee_payments p ON p.id=a.payment_id WHERE a.invoice_id=i.id AND p.status='posted'),0) AS paid
                FROM fee_invoices i WHERE i.student_id=? ORDER BY i.invoice_date DESC, i.id DESC LIMIT 60"); $inv->execute([$id]); $invoices = $inv->fetchAll();
        $py = $pdo->prepare("SELECT p.id, p.receipt_no, p.payment_date, p.amount, p.status, a.name AS aname FROM fee_payments p JOIN acc_accounts a ON a.id=p.account_id WHERE p.student_id=? ORDER BY p.payment_date DESC, p.id DESC LIMIT 40"); $py->execute([$id]); $payments = $py->fetchAll(); ?>
<div class="grid grid-cols-2 lg:grid-cols-3 gap-4 mb-5">
  <?php echo accStatCard('bi-receipt', 'bg-blue-100 text-blue-600', '৳ ' . kmaAccFmt($sum['billed']), 'Billed (open invoices)', 'বিল করা হয়েছে'); ?>
  <?php echo accStatCard('bi-cash-stack', 'bg-green-100 text-green-600', '৳ ' . kmaAccFmt($sum['paid']), 'Paid', 'পরিশোধিত'); ?>
  <?php echo accStatCard('bi-hourglass-split', 'bg-red-100 text-red-600', '৳ ' . kmaAccFmt($sum['due']), 'Due now', 'এখন বকেয়া'); ?>
</div>
<?php if ($canAcc): ?><div class="flex gap-2 flex-wrap mb-4 acc-noprint">
  <?php if (hasPermission('accounts', 'insert')): ?><a href="<?php echo $fb; ?>?action=pay&student=<?php echo $id; ?>" class="btn-primary"><i class="bi bi-cash-coin"></i> <?php echo accTb('Collect fee', 'ফি আদায়'); ?></a>
  <a href="<?php echo $fb; ?>?action=new" class="btn-outline"><i class="bi bi-receipt"></i> <?php echo accTb('New bill', 'নতুন বিল'); ?></a><?php endif; ?>
  <a href="<?php echo BASE_URL; ?>/admin/views/profile-ledger.php?type=student&id=<?php echo $id; ?>" class="btn-outline"><i class="bi bi-journal-text"></i> <?php echo accTb('Full ledger', 'পূর্ণ খতিয়ান'); ?></a></div><?php endif; ?>
<div class="admin-card overflow-hidden mb-5"><div class="px-5 py-3 border-b border-kma-border dark:border-gray-700 font-bold text-sm"><?php echo accTb('Fee bills', 'ফি বিল'); ?></div>
  <?php if (!$invoices): ?><div class="py-8 text-center text-sm text-kma-muted"><?php echo accTb('No fee bills yet.', 'এখনো কোনো ফি বিল নেই।'); ?></div><?php else: ?>
  <div class="overflow-x-auto"><table class="acc-report"><thead><tr><th><?php echo accTb('Invoice', 'ইনভয়েস'); ?></th><th><?php echo accTb('Period', 'সময়'); ?></th><th><?php echo accTb('Due date', 'শেষ তারিখ'); ?></th><th class="text-right"><?php echo accTb('Total', 'মোট'); ?></th><th class="text-right"><?php echo accTb('Paid', 'পরিশোধ'); ?></th><th class="text-right"><?php echo accTb('Due', 'বকেয়া'); ?></th><th><?php echo accTb('Status', 'অবস্থা'); ?></th></tr></thead><tbody>
  <?php foreach ($invoices as $i):
      $t = kmaAccCents($i['total']); $pd = kmaAccCents($i['paid']); $due = $t - $pd;
      $stt = $i['status'] === 'cancelled' ? 'cancelled' : ($due <= 0 ? 'paid' : ($i['due_date'] && $i['due_date'] < date('Y-m-d') ? 'overdue' : ($pd > 0 ? 'partial' : 'unpaid'))); ?>
    <tr class="<?php echo $i['status'] === 'cancelled' ? 'acc-row-reversed' : ''; ?>"><td class="font-mono text-xs"><?php echo $canAcc ? '<a class="text-accent hover:underline" href="' . $fb . '?action=invoice&id=' . (int)$i['id'] . '">' . h($i['invoice_no']) . '</a>' : h($i['invoice_no']); ?></td>
      <td class="text-xs"><?php echo h($i['period_label'] ?: '—'); ?></td><td class="text-xs"><?php echo $i['due_date'] ? h(date('d/m/Y', strtotime($i['due_date']))) : '—'; ?></td>
      <td class="text-right font-mono"><?php echo kmaAccFmt($t); ?></td><td class="text-right font-mono"><?php echo kmaAccFmt($pd); ?></td><td class="text-right font-mono <?php echo $due > 0 && $i['status'] === 'open' ? 'acc-money-out' : ''; ?>"><?php echo kmaAccFmt($i['status'] === 'open' ? $due : 0); ?></td><td><?php echo accFeeStatusBadge($stt); ?></td></tr>
  <?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<div class="admin-card overflow-hidden"><div class="px-5 py-3 border-b border-kma-border dark:border-gray-700 font-bold text-sm"><?php echo accTb('Payments received', 'আদায়কৃত পেমেন্ট'); ?></div>
  <?php if (!$payments): ?><div class="py-8 text-center text-sm text-kma-muted"><?php echo accTb('No payments yet.', 'এখনো কোনো পেমেন্ট নেই।'); ?></div><?php else: ?>
  <div class="overflow-x-auto"><table class="acc-report"><thead><tr><th><?php echo accTb('Receipt', 'রসিদ'); ?></th><th><?php echo accTb('Date', 'তারিখ'); ?></th><th><?php echo accTb('Into', 'জমা'); ?></th><th class="text-right"><?php echo accTb('Amount', 'পরিমাণ'); ?></th><th><?php echo accTb('Status', 'অবস্থা'); ?></th></tr></thead><tbody>
  <?php foreach ($payments as $p): ?><tr class="<?php echo $p['status'] === 'reversed' ? 'acc-row-reversed' : ''; ?>"><td class="font-mono text-xs"><?php echo $canAcc ? '<a class="text-accent hover:underline" href="' . $fb . '?action=payment&id=' . (int)$p['id'] . '">' . h($p['receipt_no']) . '</a>' : h($p['receipt_no']); ?></td>
    <td class="text-xs"><?php echo h(date('d/m/Y', strtotime($p['payment_date']))); ?></td><td class="text-xs"><?php echo h($p['aname']); ?></td><td class="text-right font-mono acc-money-in"><?php echo kmaAccFmtDb($p['amount']); ?></td><td><?php echo accStatusBadge($p['status']); ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<?php /* ─── DOCUMENTS ─── */
    elseif ($tab === 'docs'):
        $docs = $pdo->prepare('SELECT d.*, u.full_name FROM student_documents d LEFT JOIN admin_users u ON u.id=d.uploaded_by WHERE d.student_id=? ORDER BY d.id DESC'); $docs->execute([$id]); $docs = $docs->fetchAll();
        $types = kmaStuDocTypes(); $typeRows = []; foreach ($types as $k => $lb) { $typeRows[] = [$k, $lb[0] . ' / ' . $lb[1]]; } ?>
<div class="grid lg:grid-cols-3 gap-5">
  <div class="lg:col-span-2">
    <?php if ($s['photo_path']): ?><div class="stu-doc"><span class="stu-doc-ico img"><i class="bi bi-image"></i></span><div class="flex-1 min-w-0"><div class="font-semibold text-sm"><?php echo accTb('Student photo', 'শিক্ষার্থীর ছবি'); ?></div><div class="text-xs text-kma-muted"><?php echo accTb('From admission', 'ভর্তির সময়ের'); ?></div></div><a class="btn-outline" target="_blank" href="<?php echo h(UPLOAD_IMAGES_URL . $s['photo_path']); ?>"><i class="bi bi-eye"></i> <?php echo accTb('View', 'দেখুন'); ?></a></div><?php endif; ?>
    <?php if ($s['birth_cert_path']): ?><div class="stu-doc"><span class="stu-doc-ico"><i class="bi bi-file-earmark-text"></i></span><div class="flex-1 min-w-0"><div class="font-semibold text-sm"><?php echo accTb('Birth certificate', 'জন্ম নিবন্ধন সনদ'); ?></div><div class="text-xs text-kma-muted"><?php echo accTb('From admission', 'ভর্তির সময়ের'); ?></div></div><a class="btn-outline" target="_blank" rel="noopener" href="<?php echo h(UPLOAD_PDFS_URL . $s['birth_cert_path']); ?>"><i class="bi bi-eye"></i> <?php echo accTb('View', 'দেখুন'); ?></a></div><?php endif; ?>
    <?php foreach ($docs as $d): $isImg = strpos((string)$d['mime'], 'image/') === 0; ?>
    <div class="stu-doc"><span class="stu-doc-ico <?php echo $isImg ? 'img' : ''; ?>"><i class="bi <?php echo $isImg ? 'bi-image' : 'bi-file-earmark-pdf'; ?>"></i></span>
      <div class="flex-1 min-w-0"><div class="font-semibold text-sm truncate"><?php echo h($d['title']); ?></div><div class="text-xs text-kma-muted"><?php echo accTb($types[$d['doc_type']][0], $types[$d['doc_type']][1]); ?> · <?php echo h(round($d['file_size'] / 1024)); ?> KB · <?php echo h(date('d M Y', strtotime($d['created_at']))); ?> · <?php echo h($d['full_name']); ?></div></div>
      <a class="btn-outline" target="_blank" rel="noopener" href="<?php echo h(UPLOAD_PDFS_URL . $d['file_path']); ?>"><i class="bi bi-eye"></i></a>
      <?php if (hasPermission('students', 'delete')): ?><form method="POST" action="<?php echo $me; ?>&tab=docs" data-confirm="Delete this document permanently?"><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="delete_doc"/><input type="hidden" name="student_id" value="<?php echo $id; ?>"/><input type="hidden" name="doc_id" value="<?php echo (int)$d['id']; ?>"/><button type="submit" class="btn-danger"><i class="bi bi-trash-fill"></i></button></form><?php endif; ?></div>
    <?php endforeach; ?>
    <?php if (!$docs && !$s['photo_path'] && !$s['birth_cert_path']): ?><div class="admin-card py-10 text-center text-sm text-kma-muted"><i class="bi bi-folder2-open text-3xl block mb-2 opacity-30"></i><?php echo accTb('No documents yet.', 'এখনো কোনো ডকুমেন্ট নেই।'); ?></div><?php endif; ?>
  </div>
  <?php if (hasPermission('students', 'insert')): ?>
  <form method="POST" action="<?php echo $me; ?>&tab=docs" enctype="multipart/form-data" class="admin-card p-5 h-fit acc-noprint" data-once><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="add_doc"/><input type="hidden" name="student_id" value="<?php echo $id; ?>"/>
    <div class="stu-card-title"><i class="bi bi-cloud-arrow-up-fill"></i> <?php echo accTb('Upload a document', 'ডকুমেন্ট আপলোড'); ?></div>
    <div class="space-y-3">
      <div><label class="form-label"><?php echo accTb('Type', 'ধরন'); ?></label><select name="doc_type" class="form-input"><?php echo accOptions($typeRows, accOld('doc_type')); ?></select></div>
      <div><label class="form-label"><?php echo accTb('Title', 'শিরোনাম'); ?> <span class="acc-req">*</span></label><input type="text" name="title" class="form-input" maxlength="150" required value="<?php echo h(accOld('title')); ?>" placeholder="e.g. Transfer certificate 2025"/></div>
      <div><label class="form-label"><?php echo accTb('File', 'ফাইল'); ?> <span class="acc-req">*</span></label><input type="file" name="doc_file" class="form-input" accept="application/pdf,image/jpeg,image/png,image/webp" required/><div class="acc-help"><?php echo accTb('PDF, JPG, PNG or WEBP, up to 5 MB.', 'PDF/JPG/PNG/WEBP, সর্বোচ্চ ৫ MB।'); ?></div></div>
      <button type="submit" class="btn-primary w-full justify-center"><i class="bi bi-upload"></i> <?php echo accTb('Upload', 'আপলোড'); ?></button>
    </div></form>
  <?php endif; ?>
</div>

<?php /* ─── NOTES ─── */
    elseif ($tab === 'notes'):
        $ns = $pdo->prepare('SELECT n.*, u.full_name FROM student_notes n LEFT JOIN admin_users u ON u.id=n.created_by WHERE n.student_id=? ORDER BY n.id DESC LIMIT 200'); $ns->execute([$id]); $notes = $ns->fetchAll();
        $cats = kmaStuNoteCategories(); $catRows = []; foreach ($cats as $k => $lb) { $catRows[] = [$k, $lb[0] . ' / ' . $lb[1]]; } ?>
<div class="grid lg:grid-cols-3 gap-5">
  <div class="lg:col-span-2">
    <?php if (!$notes): ?><div class="admin-card py-10 text-center text-sm text-kma-muted"><i class="bi bi-journal-text text-3xl block mb-2 opacity-30"></i><?php echo accTb('No notes yet. Write down anything worth remembering about this student.', 'এখনো কোনো নোট নেই। এই শিক্ষার্থী সম্পর্কে মনে রাখার মতো কিছু লিখে রাখুন।'); ?></div><?php endif; ?>
    <?php foreach ($notes as $n): ?>
    <div class="stu-note <?php echo h($n['category']); ?>"><div class="stu-note-meta flex items-center justify-between gap-2"><span><b><?php echo accTb($cats[$n['category']][0], $cats[$n['category']][1]); ?></b> · <?php echo h($n['full_name'] ?: '—'); ?> · <?php echo h(date('d M Y, h:i A', strtotime($n['created_at']))); ?></span>
      <?php if (hasPermission('students', 'delete')): ?><form method="POST" action="<?php echo $me; ?>&tab=notes" data-confirm="Delete this note?" class="acc-noprint"><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="delete_note"/><input type="hidden" name="student_id" value="<?php echo $id; ?>"/><input type="hidden" name="note_id" value="<?php echo (int)$n['id']; ?>"/><button type="submit" class="text-red-500 text-xs"><i class="bi bi-trash-fill"></i></button></form><?php endif; ?></div>
      <div class="stu-note-body"><?php echo h($n['note']); ?></div></div>
    <?php endforeach; ?>
  </div>
  <?php if (hasPermission('students', 'insert')): ?>
  <form method="POST" action="<?php echo $me; ?>&tab=notes" class="admin-card p-5 h-fit acc-noprint" data-once><?php echo accCsrf(); ?><input type="hidden" name="post_action" value="add_note"/><input type="hidden" name="student_id" value="<?php echo $id; ?>"/>
    <div class="stu-card-title"><i class="bi bi-plus-circle-fill"></i> <?php echo accTb('Add a note', 'নোট যোগ করুন'); ?></div>
    <div class="space-y-3"><div><label class="form-label"><?php echo accTb('Category', 'ক্যাটাগরি'); ?></label><select name="category" class="form-input"><?php echo accOptions($catRows, accOld('category', 'general')); ?></select></div>
      <div><label class="form-label"><?php echo accTb('Note', 'নোট'); ?> <span class="acc-req">*</span></label><textarea name="note" rows="5" class="form-input" maxlength="2000" required><?php echo h(accOld('note')); ?></textarea></div>
      <button type="submit" class="btn-primary w-full justify-center"><i class="bi bi-check-lg"></i> <?php echo accTb('Save note', 'নোট সংরক্ষণ'); ?></button></div></form>
  <?php endif; ?>
</div>

<?php /* ─── HISTORY ─── */
    else:
        $hs = $pdo->prepare('SELECT h.*, c.class_name, u.full_name FROM student_class_history h LEFT JOIN classes c ON c.id=h.class_id LEFT JOIN admin_users u ON u.id=h.changed_by WHERE h.student_id=? ORDER BY h.id DESC'); $hs->execute([$id]); $hist = $hs->fetchAll();
        $ev = [];
        $ev[] = [strtotime($s['created_at']), 'bi-file-earmark-person', 'Admission application received (' . $s['app_no'] . ')'];
        foreach ($hist as $h) { $ev[] = [strtotime($h['created_at']), 'bi-journal-bookmark', ($h['reason'] ?: 'Class update') . ': ' . ($h['class_name'] ?: '—') . ($h['section'] !== '' ? ' · ' . $h['section'] : '') . ($h['roll_no'] ? ' · roll ' . $h['roll_no'] : '') . ' (' . (int)$h['session_year'] . ')']; }
        foreach ($pdo->query('SELECT created_at, invoice_no, total FROM fee_invoices WHERE student_id=' . (int)$id)->fetchAll() as $x) { $ev[] = [strtotime($x['created_at']), 'bi-receipt', 'Fee bill ' . $x['invoice_no'] . ' — ৳ ' . kmaAccFmtDb($x['total'])]; }
        foreach ($pdo->query('SELECT created_at, receipt_no, amount, status FROM fee_payments WHERE student_id=' . (int)$id)->fetchAll() as $x) { $ev[] = [strtotime($x['created_at']), 'bi-cash-coin', 'Payment ' . $x['receipt_no'] . ' — ৳ ' . kmaAccFmtDb($x['amount']) . ($x['status'] === 'reversed' ? ' (undone)' : '')]; }
        foreach ($pdo->query('SELECT created_at, category FROM student_notes WHERE student_id=' . (int)$id)->fetchAll() as $x) { $ev[] = [strtotime($x['created_at']), 'bi-journal-text', 'Note added (' . $x['category'] . ')']; }
        foreach ($pdo->query('SELECT created_at, title FROM student_documents WHERE student_id=' . (int)$id)->fetchAll() as $x) { $ev[] = [strtotime($x['created_at']), 'bi-folder2-open', 'Document uploaded: ' . $x['title']]; }
        usort($ev, function ($a, $b) { return $b[0] - $a[0]; }); $ev = array_slice($ev, 0, 80); ?>
<div class="grid lg:grid-cols-2 gap-5">
  <div class="admin-card overflow-hidden"><div class="px-5 py-3 border-b border-kma-border dark:border-gray-700 font-bold text-sm"><?php echo accTb('Class history', 'ক্লাসের ইতিহাস'); ?></div>
    <div class="overflow-x-auto"><table class="acc-report"><thead><tr><th><?php echo accTb('From', 'থেকে'); ?></th><th><?php echo accTb('To', 'পর্যন্ত'); ?></th><th><?php echo accTb('Class', 'শ্রেণি'); ?></th><th><?php echo accTb('Sec', 'শাখা'); ?></th><th><?php echo accTb('Roll', 'রোল'); ?></th><th><?php echo accTb('Session', 'সেশন'); ?></th><th><?php echo accTb('Reason', 'কারণ'); ?></th></tr></thead><tbody>
    <?php foreach ($hist as $h): ?><tr><td class="text-xs"><?php echo h(date('d/m/Y', strtotime($h['from_date']))); ?></td><td class="text-xs"><?php echo $h['to_date'] ? h(date('d/m/Y', strtotime($h['to_date']))) : '<span class="badge stu-st-active">' . accTb('Current', 'বর্তমান') . '</span>'; ?></td>
      <td class="text-xs"><?php echo h($h['class_name'] ?: '—'); ?></td><td class="text-xs"><?php echo h($h['section'] ?: '—'); ?></td><td class="text-xs"><?php echo $h['roll_no'] ? (int)$h['roll_no'] : '—'; ?></td><td class="text-xs"><?php echo (int)$h['session_year']; ?></td><td class="text-xs"><?php echo h($h['reason']); ?></td></tr><?php endforeach; ?></tbody></table></div></div>
  <div class="admin-card p-5"><div class="stu-card-title"><i class="bi bi-activity"></i> <?php echo accTb('Activity timeline', 'কার্যকলাপের টাইমলাইন'); ?></div>
    <div class="stu-tl"><?php foreach ($ev as $e): ?><div class="stu-tl-item"><div class="stu-tl-date"><?php echo h(date('d M Y, h:i A', $e[0])); ?></div><div class="stu-tl-text"><i class="bi <?php echo h($e[1]); ?> text-accent"></i> <?php echo h($e[2]); ?></div></div><?php endforeach; ?></div></div>
</div>
<?php endif; ?>
<?php endif; /* edit / tabs */ ?>
<script src="<?php echo BASE_URL; ?>/assets/js/accounting.js"></script>
<?php require_once dirname(__DIR__) . '/includes/admin_footer.php'; ?>
