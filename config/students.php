<?php
/**
 * KMA — config/students.php  |  PHP 7.2
 * Student 360° profile engine (Step 1). Requires config/accounting.php (helpers, audit, sequences).
 * "Student" = an `admissions` row with status 'enrolled'. Extra data lives in student_profiles.
 */

function kmaStuReady(PDO $pdo)
{
    try { $pdo->query('SELECT 1 FROM student_profiles LIMIT 1'); $pdo->query('SELECT 1 FROM student_documents LIMIT 1'); return true; }
    catch (Exception $e) { return false; }
}

function kmaStuStatuses()
{
    return ['active' => ['Active', 'সক্রিয়'], 'inactive' => ['Inactive', 'নিষ্ক্রিয়'], 'transferred' => ['Transferred out', 'বদলি হয়েছে'],
            'passed_out' => ['Passed out', 'উত্তীর্ণ / পাস করেছে'], 'dropped' => ['Dropped out', 'ঝরে পড়েছে']];
}
function kmaStuDocTypes()
{
    return ['birth_certificate' => ['Birth certificate', 'জন্ম নিবন্ধন'], 'transfer_certificate' => ['Transfer certificate', 'ছাড়পত্র'],
            'report_card' => ['Report card', 'রিপোর্ট কার্ড'], 'medical' => ['Medical document', 'মেডিকেল কাগজ'],
            'guardian_id' => ['Guardian ID / NID', 'অভিভাবকের NID'], 'other' => ['Other', 'অন্যান্য']];
}
function kmaStuNoteCategories()
{
    return ['general' => ['General', 'সাধারণ'], 'academic' => ['Academic', 'একাডেমিক'], 'behavior' => ['Behaviour', 'আচরণ'],
            'health' => ['Health', 'স্বাস্থ্য'], 'achievement' => ['Achievement', 'কৃতিত্ব'], 'guardian' => ['Guardian contact', 'অভিভাবকের সাথে যোগাযোগ']];
}

/** Create missing profiles for all enrolled students (cheap; run before listing). Returns number created. */
function kmaStuEnsureAll(PDO $pdo, $userId = 0)
{
    $ids = $pdo->query("SELECT a.id FROM admissions a WHERE a.status='enrolled' AND NOT EXISTS (SELECT 1 FROM student_profiles p WHERE p.student_id=a.id) ORDER BY a.id")->fetchAll(PDO::FETCH_COLUMN);
    $n = 0;
    foreach ($ids as $id) { if (kmaStuEnsureProfile($pdo, (int)$id, $userId)) { $n++; } }
    return $n;
}

function kmaStuEnsureProfile(PDO $pdo, $studentId, $userId = 0)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $studentId, $userId) {
        $st = $pdo->prepare("SELECT id, apply_class_id, created_at FROM admissions WHERE id=? AND status='enrolled' FOR UPDATE");
        $st->execute([(int)$studentId]); $a = $st->fetch();
        if (!$a) { return false; }
        $ex = $pdo->prepare('SELECT COUNT(*) FROM student_profiles WHERE student_id=?'); $ex->execute([(int)$studentId]);
        if ((int)$ex->fetchColumn() > 0) { return false; }
        $code = kmaAccNextNo($pdo, 'student', 'S', 4);
        $year = (int)date('Y', strtotime($a['created_at']));
        $pdo->prepare("INSERT INTO student_profiles (student_id, student_code, class_id, session_year, status, joined_on, updated_by) VALUES (?,?,?,?,?,?,?)")
            ->execute([$a['id'], $code, $a['apply_class_id'], $year, 'active', date('Y-m-d', strtotime($a['created_at'])), $userId ?: null]);
        $pdo->prepare("INSERT INTO student_class_history (student_id, class_id, section, roll_no, session_year, from_date, reason, changed_by) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([$a['id'], $a['apply_class_id'], '', null, $year, date('Y-m-d', strtotime($a['created_at'])), 'Admitted', $userId ?: null]);
        return true;
    });
}

/** Full student row (admission + profile + class name) or false. */
function kmaStuGet(PDO $pdo, $studentId)
{
    $st = $pdo->prepare("SELECT a.*, p.id AS profile_id, p.student_code, p.class_id, p.section, p.roll_no, p.session_year, p.status AS pstatus, p.joined_on,
                                p.emergency_name, p.emergency_phone, p.emergency_relation, p.medical_notes,
                                c.class_name, ac.class_name AS apply_class_name
                         FROM admissions a LEFT JOIN student_profiles p ON p.student_id=a.id
                         LEFT JOIN classes c ON c.id=p.class_id LEFT JOIN classes ac ON ac.id=a.apply_class_id
                         WHERE a.id=? AND a.status='enrolled'");
    $st->execute([(int)$studentId]);
    return $st->fetch();
}

function kmaStuAge($dob)
{
    if (!$dob) { return null; }
    try { return (int)(new DateTime($dob))->diff(new DateTime('today'))->y; } catch (Exception $e) { return null; }
}

/** Validate + save admission fields and profile fields together. Returns true. */
function kmaStuSave(PDO $pdo, $studentId, array $in, $userId, $newPhotoName = null)
{
    return kmaAccTransaction($pdo, function () use ($pdo, $studentId, $in, $userId, $newPhotoName) {
        $cur = $pdo->prepare("SELECT * FROM admissions WHERE id=? AND status='enrolled' FOR UPDATE"); $cur->execute([(int)$studentId]); $a = $cur->fetch();
        if (!$a) { throw new KmaAccException('Student not found (only enrolled students have a profile).'); }
        kmaStuEnsureProfile($pdo, (int)$studentId, $userId);
        $pr = $pdo->prepare('SELECT * FROM student_profiles WHERE student_id=? FOR UPDATE'); $pr->execute([(int)$studentId]); $p = $pr->fetch();

        $t = function ($k, $max) use ($in) { return kmaAccCleanText(isset($in[$k]) ? $in[$k] : '', $max); };
        $nameBn = $t('student_name_bn', 120); $nameEn = $t('student_name_en', 120);
        if (mb_strlen($nameBn) < 2) { throw new KmaAccException('Enter the student\'s name in Bangla.'); }
        if (mb_strlen($nameEn) < 2) { throw new KmaAccException('Enter the student\'s name in English.'); }
        $dob = trim(isset($in['dob']) ? $in['dob'] : '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob) || !checkdate((int)substr($dob, 5, 2), (int)substr($dob, 8, 2), (int)substr($dob, 0, 4))) { throw new KmaAccException('Enter a valid date of birth.'); }
        if ($dob > date('Y-m-d')) { throw new KmaAccException('Date of birth cannot be in the future.'); }
        $age = kmaStuAge($dob); if ($age < 2 || $age > 25) { throw new KmaAccException('Date of birth looks wrong (age must be between 2 and 25).'); }
        $gender = isset($in['gender']) ? $in['gender'] : '';
        if (!in_array($gender, ['male', 'female', 'other'], true)) { throw new KmaAccException('Select gender.'); }
        $religion = isset($in['religion']) ? $in['religion'] : 'islam';
        if (!in_array($religion, ['islam', 'hinduism', 'christianity', 'buddhism', 'other'], true)) { throw new KmaAccException('Select a valid religion.'); }
        $blood = $t('blood_group', 5);
        if ($blood !== '' && !in_array($blood, ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], true)) { throw new KmaAccException('Invalid blood group.'); }
        $birthCert = $t('birth_cert_no', 20);
        if (!preg_match('/^\d{17}$/', kmaAccBnDigits($birthCert))) { throw new KmaAccException('Birth registration number must be 17 digits.'); }
        $birthCert = kmaAccBnDigits($birthCert);
        $dup = $pdo->prepare("SELECT student_name_en FROM admissions WHERE birth_cert_no=? AND id<>? AND status='enrolled' LIMIT 1"); $dup->execute([$birthCert, (int)$studentId]);
        if ($d = $dup->fetchColumn()) { throw new KmaAccException('This birth registration number already belongs to another student (' . $d . ').'); }
        $father = $t('father_name', 120); $mother = $t('mother_name', 120);
        if (mb_strlen($father) < 2 || mb_strlen($mother) < 2) { throw new KmaAccException('Father\'s and mother\'s names are required.'); }
        $phone = kmaAccBnDigits($t('guardian_phone', 15));
        if (!preg_match('/^01[3-9]\d{8}$/', $phone)) { throw new KmaAccException('Guardian mobile number must look like 01XXXXXXXXX.'); }
        $email = $t('guardian_email', 120);
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { throw new KmaAccException('Guardian email is not valid.'); }
        $nid = kmaAccBnDigits($t('father_nid', 17));
        if (!preg_match('/^\d{10,17}$/', $nid)) { throw new KmaAccException('Father\'s NID must be 10–17 digits.'); }
        $addr = $t('address', 500); if (mb_strlen($addr) < 5) { throw new KmaAccException('Enter the address.'); }
        $district = $t('district', 60); if (mb_strlen($district) < 2) { throw new KmaAccException('Enter the district.'); }
        $post = kmaAccBnDigits($t('post_code', 10)); if ($post !== '' && !preg_match('/^\d{4}$/', $post)) { throw new KmaAccException('Post code must be 4 digits.'); }
        $income = isset($in['annual_income']) && in_array($in['annual_income'], ['low', 'medium', 'high', 'higher'], true) ? $in['annual_income'] : null;

        /* profile */
        $classId = (int)(isset($in['class_id']) ? $in['class_id'] : 0);
        $cs = $pdo->prepare('SELECT id, is_active FROM classes WHERE id=?'); $cs->execute([$classId]); $cl = $cs->fetch();
        if (!$cl || (!$cl['is_active'] && $classId !== (int)$p['class_id'])) { throw new KmaAccException('Select a valid class.'); }
        $section = strtoupper($t('section', 10));
        if ($section !== '' && !preg_match('/^[A-Z0-9]{1,10}$/', $section)) { throw new KmaAccException('Section may contain only letters and digits (e.g. A, B, Red).'); }
        $rollRaw = kmaAccBnDigits(trim(isset($in['roll_no']) ? $in['roll_no'] : ''));
        $roll = null;
        if ($rollRaw !== '') { if (!preg_match('/^\d{1,4}$/', $rollRaw) || (int)$rollRaw < 1) { throw new KmaAccException('Roll number must be a positive number (1–9999).'); } $roll = (int)$rollRaw; }
        $sessRaw = kmaAccBnDigits(trim(isset($in['session_year']) ? $in['session_year'] : ''));
        if (!preg_match('/^\d{4}$/', $sessRaw) || (int)$sessRaw < 2000 || (int)$sessRaw > (int)date('Y') + 1) { throw new KmaAccException('Enter a valid session year (e.g. ' . date('Y') . ').'); }
        $session = (int)$sessRaw;
        $status = isset($in['pstatus']) ? $in['pstatus'] : 'active';
        if (!isset(kmaStuStatuses()[$status])) { throw new KmaAccException('Select a valid status.'); }
        if ($roll !== null) {
            $rc = $pdo->prepare('SELECT s.student_name_en FROM student_profiles sp JOIN admissions s ON s.id=sp.student_id WHERE sp.class_id=? AND sp.session_year=? AND sp.section=? AND sp.roll_no=? AND sp.student_id<>? LIMIT 1');
            $rc->execute([$classId, $session, $section, $roll, (int)$studentId]);
            if ($o = $rc->fetchColumn()) { throw new KmaAccException('Roll ' . $roll . ' is already taken in this class/section/session by ' . $o . '.'); }
        }
        $ephone = kmaAccBnDigits($t('emergency_phone', 15));
        if ($ephone !== '' && !preg_match('/^01[3-9]\d{8}$/', $ephone)) { throw new KmaAccException('Emergency phone must look like 01XXXXXXXXX.'); }

        $photo = $newPhotoName !== null ? $newPhotoName : $a['photo_path'];
        $pdo->prepare('UPDATE admissions SET student_name_bn=?, student_name_en=?, dob=?, gender=?, religion=?, blood_group=?, birth_cert_no=?, father_name=?, mother_name=?,
                       father_occupation=?, mother_occupation=?, guardian_phone=?, guardian_email=?, father_nid=?, annual_income=?, address=?, district=?, upazila=?, post_code=?, prev_school=?, photo_path=? WHERE id=?')
            ->execute([$nameBn, $nameEn, $dob, $gender, $religion, $blood ?: null, $birthCert, $father, $mother, $t('father_occupation', 80) ?: null, $t('mother_occupation', 80) ?: null,
                       $phone, $email ?: null, $nid, $income, $addr, $district, $t('upazila', 60) ?: null, $post ?: null, $t('prev_school', 200) ?: null, $photo, (int)$studentId]);

        $changedClass = ((int)$p['class_id'] !== $classId) || $p['section'] !== $section || (int)$p['roll_no'] !== (int)$roll || (int)$p['session_year'] !== $session;
        $pdo->prepare('UPDATE student_profiles SET class_id=?, section=?, roll_no=?, session_year=?, status=?, emergency_name=?, emergency_phone=?, emergency_relation=?, medical_notes=?, updated_by=? WHERE student_id=?')
            ->execute([$classId, $section, $roll, $session, $status, $t('emergency_name', 120) ?: null, $ephone ?: null, $t('emergency_relation', 40) ?: null, $t('medical_notes', 500) ?: null, (int)$userId, (int)$studentId]);
        if ($changedClass) {
            $pdo->prepare('UPDATE student_class_history SET to_date=CURDATE() WHERE student_id=? AND to_date IS NULL')->execute([(int)$studentId]);
            $reason = $t('change_reason', 150); if ($reason === '') { $reason = ((int)$p['class_id'] !== $classId) ? 'Class changed' : 'Section / roll updated'; }
            $pdo->prepare('INSERT INTO student_class_history (student_id, class_id, section, roll_no, session_year, from_date, reason, changed_by) VALUES (?,?,?,?,?,CURDATE(),?,?)')
                ->execute([(int)$studentId, $classId, $section, $roll, $session, $reason, (int)$userId]);
        }
        kmaAccAudit($pdo, $userId, 'update', 'student', (int)$studentId, ['class_changed' => $changedClass]);
        return true;
    });
}

/* ── notes ── */
function kmaStuAddNote(PDO $pdo, $studentId, $category, $note, $userId)
{
    if (!isset(kmaStuNoteCategories()[$category])) { throw new KmaAccException('Select a note category.'); }
    $note = kmaAccCleanText($note, 2000);
    if (mb_strlen($note) < 3) { throw new KmaAccException('Write the note (at least 3 characters).'); }
    kmaAccTransaction($pdo, function () use ($pdo, $studentId, $category, $note, $userId) {
        if (!kmaStuGet($pdo, $studentId)) { throw new KmaAccException('Student not found.'); }
        $pdo->prepare('INSERT INTO student_notes (student_id, category, note, created_by) VALUES (?,?,?,?)')->execute([(int)$studentId, $category, $note, (int)$userId]);
        kmaAccAudit($pdo, $userId, 'note', 'student', (int)$studentId, ['category' => $category]);
    });
}
function kmaStuDeleteNote(PDO $pdo, $noteId, $userId)
{
    $st = $pdo->prepare('SELECT student_id FROM student_notes WHERE id=?'); $st->execute([(int)$noteId]); $sid = $st->fetchColumn();
    if (!$sid) { throw new KmaAccException('Note not found.'); }
    $pdo->prepare('DELETE FROM student_notes WHERE id=?')->execute([(int)$noteId]);
    kmaAccAudit($pdo, $userId, 'delete_note', 'student', (int)$sid, ['note_id' => (int)$noteId]);
}

/* ── files ── */
function kmaStuDetectMime($tmp)
{
    if (!is_readable($tmp)) { return ''; }
    if (function_exists('finfo_open')) {
        $f = finfo_open(FILEINFO_MIME_TYPE);
        if ($f) { $m = finfo_file($f, $tmp); finfo_close($f); return (string)$m; }
    }
    $h = file_get_contents($tmp, false, null, 0, 12);
    if (strncmp($h, '%PDF', 4) === 0) { return 'application/pdf'; }
    if (strncmp($h, "\xFF\xD8\xFF", 3) === 0) { return 'image/jpeg'; }
    if (strncmp($h, "\x89PNG", 4) === 0) { return 'image/png'; }
    if (strncmp($h, 'RIFF', 4) === 0 && substr($h, 8, 4) === 'WEBP') { return 'image/webp'; }
    return '';
}
/** Returns [extension, mime] or throws. Decides by REAL content, never by the client's name/type. */
function kmaStuCheckUpload(array $file, $maxBytes)
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) { throw new KmaAccException('The file could not be uploaded (error code ' . (isset($file['error']) ? (int)$file['error'] : '?') . ').'); }
    if ($file['size'] <= 0 || $file['size'] > $maxBytes) { throw new KmaAccException('File must be smaller than ' . round($maxBytes / 1048576) . ' MB.'); }
    $mime = kmaStuDetectMime($file['tmp_name']);
    $map = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($map[$mime])) { throw new KmaAccException('Only PDF, JPG, PNG or WEBP files are allowed.'); }
    return [$map[$mime], $mime];
}

/** Save an uploaded document. $mover(tmp, dest) defaults to move_uploaded_file (injectable for tests). */
function kmaStuAddDocument(PDO $pdo, $studentId, $type, $title, array $file, $userId, $mover = null)
{
    if (!isset(kmaStuDocTypes()[$type])) { throw new KmaAccException('Select a document type.'); }
    $title = kmaAccCleanText($title, 150);
    if (mb_strlen($title) < 2) { throw new KmaAccException('Give the document a short title.'); }
    if (!kmaStuGet($pdo, $studentId)) { throw new KmaAccException('Student not found.'); }
    list($ext, $mime) = kmaStuCheckUpload($file, MAX_PDF_SIZE);
    $name = 'sd_' . (int)$studentId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = UPLOAD_PDFS . $name;
    $ok = $mover ? call_user_func($mover, $file['tmp_name'], $dest) : move_uploaded_file($file['tmp_name'], $dest);
    if (!$ok) { throw new KmaAccException('Could not save the file on the server. Check folder permissions of uploads/pdfs.'); }
    try {
        $pdo->prepare('INSERT INTO student_documents (student_id, doc_type, title, file_path, file_size, mime, uploaded_by) VALUES (?,?,?,?,?,?,?)')
            ->execute([(int)$studentId, $type, $title, $name, (int)$file['size'], $mime, (int)$userId]);
    } catch (Exception $e) { @unlink($dest); throw $e; }
    $docId = (int)$pdo->lastInsertId();
    kmaAccAudit($pdo, $userId, 'upload_doc', 'student', (int)$studentId, ['title' => $title, 'type' => $type]);
    return $docId;
}
function kmaStuDeleteDocument(PDO $pdo, $docId, $userId)
{
    $st = $pdo->prepare('SELECT * FROM student_documents WHERE id=?'); $st->execute([(int)$docId]); $d = $st->fetch();
    if (!$d) { throw new KmaAccException('Document not found.'); }
    $pdo->prepare('DELETE FROM student_documents WHERE id=?')->execute([(int)$docId]);
    $fp = UPLOAD_PDFS . basename($d['file_path']);
    if (is_file($fp)) { @unlink($fp); }
    kmaAccAudit($pdo, $userId, 'delete_doc', 'student', (int)$d['student_id'], ['title' => $d['title']]);
}

/** Fee summary (cents) or null when the accounting module is not installed. */
function kmaStuFeeSummary(PDO $pdo, $studentId)
{
    if (!kmaAccReady($pdo)) { return null; }
    $billed = 0; $paid = 0;
    foreach (kmaAccStudentOpenInvoices($pdo, (int)$studentId) as $i) { $billed += $i['total_c']; $paid += $i['paid_c']; }
    return ['billed' => $billed, 'paid' => $paid, 'due' => $billed - $paid];
}

/** Save a new student photo (images only). Returns the new file name; caller stores it via kmaStuSave and removes the old one. */
function kmaStuSavePhoto(array $file, $studentId, $mover = null)
{
    list($ext, $mime) = kmaStuCheckUpload($file, MAX_IMG_SIZE);
    if (strpos($mime, 'image/') !== 0) { throw new KmaAccException('The photo must be a JPG, PNG or WEBP image.'); }
    $name = 'photo_' . (int)$studentId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $ok = $mover ? call_user_func($mover, $file['tmp_name'], UPLOAD_IMAGES . $name) : move_uploaded_file($file['tmp_name'], UPLOAD_IMAGES . $name);
    if (!$ok) { throw new KmaAccException('Could not save the photo. Check folder permissions of uploads/images.'); }
    return $name;
}
function kmaStuRemoveOldPhoto($old)
{
    if ($old === null || $old === '') { return; }
    $fp = UPLOAD_IMAGES . basename($old);
    if (is_file($fp)) { @unlink($fp); }
}
