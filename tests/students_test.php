<?php
/**
 * KMA — tests/students_test.php  (CLI ONLY)
 * php tests/students_test.php [dbname] [user] [pass] [host]   — run on a COPY of the database.
 */
if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }
define('UPLOAD_PDFS', sys_get_temp_dir() . '/kma_t_pdfs/'); define('UPLOAD_IMAGES', sys_get_temp_dir() . '/kma_t_img/');
define('MAX_PDF_SIZE', 5 * 1024 * 1024); define('MAX_IMG_SIZE', 2 * 1024 * 1024);
@mkdir(UPLOAD_PDFS); @mkdir(UPLOAD_IMAGES);
require __DIR__ . '/../config/accounting.php';
require __DIR__ . '/../config/students.php';
$db = isset($argv[1]) ? $argv[1] : 'kma_test'; $u = isset($argv[2]) ? $argv[2] : 'root'; $p = isset($argv[3]) ? $argv[3] : ''; $h = isset($argv[4]) ? $argv[4] : 'localhost';
$pdo = new PDO("mysql:host=$h;dbname=$db;charset=utf8mb4", $u, $p, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pass = 0; $fail = 0;
function ok($c, $m) { global $pass, $fail; if ($c) { $pass++; echo "  ok   $m\n"; } else { $fail++; echo "  FAIL $m\n"; } }
function throws($fn, $m, $needle = '') { try { $fn(); ok(false, "$m (no exception)"); } catch (KmaAccException $e) { ok($needle === '' || stripos($e->getMessage(), $needle) !== false, "$m [" . $e->getMessage() . "]"); } }
$uid = (int)$pdo->query('SELECT id FROM admin_users ORDER BY id LIMIT 1')->fetchColumn();
$mover = function ($tmp, $dest) { return copy($tmp, $dest); };
function tmpfile_with($bytes) { $f = tempnam(sys_get_temp_dir(), 'kt'); file_put_contents($f, $bytes); return $f; }

echo "== readiness / profiles\n";
ok(kmaStuReady($pdo), 'student tables exist');
$sid = (int)$pdo->query("SELECT id FROM admissions WHERE status='enrolled' ORDER BY id LIMIT 1")->fetchColumn();
ok($sid > 0, 'an enrolled student exists');
$s = kmaStuGet($pdo, $sid);
ok($s && preg_match('/^S-\d{4}-\d{4}$/', $s['student_code']), 'profile + student code present: ' . ($s ? $s['student_code'] : '-'));
$rej = (int)$pdo->query("SELECT id FROM admissions WHERE status<>'enrolled' LIMIT 1")->fetchColumn();
ok(kmaStuGet($pdo, $rej) === false, 'non-enrolled has no profile view');
ok(kmaStuEnsureProfile($pdo, $sid, $uid) === false, 'ensure is idempotent');

echo "== a second student (new enrolment gets next code)\n";
$pdo->prepare("INSERT INTO admissions (app_no, student_name_bn, student_name_en, dob, gender, religion, apply_class_id, birth_cert_no, father_name, mother_name, guardian_phone, father_nid, address, district, status)
               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute(['T-' . mt_rand(), 'টেস্ট', 'Test Kid', '2018-05-05', 'male', 'islam', 3, '12345678901234567', 'F', 'M', '01711111111', '1234567890', 'Village', 'Noakhali', 'enrolled']);
$sid2 = (int)$pdo->lastInsertId();
ok(kmaStuEnsureAll($pdo, $uid) >= 1, 'ensureAll created the missing profile');
$s2 = kmaStuGet($pdo, $sid2);
ok($s2['student_code'] !== $s['student_code'], 'unique code: ' . $s2['student_code']);

echo "== save + validation\n";
$base = ['student_name_bn' => 'নাম', 'student_name_en' => 'Test Kid', 'dob' => '2018-05-05', 'gender' => 'male', 'religion' => 'islam', 'blood_group' => 'B+', 'birth_cert_no' => '12345678901234567',
    'father_name' => 'Father', 'mother_name' => 'Mother', 'guardian_phone' => '01711111111', 'father_nid' => '1234567890', 'address' => 'Village road', 'district' => 'Noakhali',
    'class_id' => 3, 'section' => 'a', 'roll_no' => '5', 'session_year' => date('Y'), 'pstatus' => 'active'];
ok(kmaStuSave($pdo, $sid2, $base, $uid), 'valid save works');
$g = kmaStuGet($pdo, $sid2); ok($g['section'] === 'A' && (int)$g['roll_no'] === 5 && $g['blood_group'] === 'B+', 'section uppercased, roll saved, blood group saved');
$bad = function ($ov, $needle, $label) use ($pdo, $sid2, $uid, $base) { throws(function () use ($pdo, $sid2, $uid, $base, $ov) { kmaStuSave($pdo, $sid2, array_merge($base, $ov), $uid); }, $label, $needle); };
$bad(['student_name_en' => ''], 'English', 'empty English name rejected');
$bad(['dob' => '2035-01-01'], 'future', 'future DOB rejected');
$bad(['dob' => '1990-01-01'], 'age', 'adult DOB rejected');
$bad(['dob' => '2018-02-31'], 'valid date', 'impossible date rejected');
$bad(['guardian_phone' => '12345'], 'mobile', 'bad phone rejected');
$bad(['birth_cert_no' => '123'], '17 digits', 'bad birth reg rejected');
$bad(['father_nid' => 'abc'], 'NID', 'bad NID rejected');
$bad(['guardian_email' => 'nope'], 'email', 'bad email rejected');
$bad(['post_code' => '12'], 'Post code', 'bad post code rejected');
$bad(['roll_no' => '0'], 'Roll', 'roll 0 rejected');
$bad(['roll_no' => 'x'], 'Roll', 'roll text rejected');
$bad(['section' => 'A B'], 'Section', 'section with space rejected');
$bad(['class_id' => 9999], 'class', 'unknown class rejected');
$bad(['session_year' => '1999'], 'session', 'old session rejected');
$bad(['pstatus' => 'weird'], 'status', 'bad status rejected');
$bad(['emergency_phone' => '999'], 'Emergency', 'bad emergency phone rejected');
$bad(['gender' => 'robot'], 'gender', 'bad gender rejected');
ok(kmaStuSave($pdo, $sid2, array_merge($base, ['guardian_phone' => '০১৭১১১১১১১১', 'birth_cert_no' => '১২৩৪৫৬৭৮৯০১২৩৪৫৬৭']), $uid), 'Bengali digits accepted for phone / birth reg');

echo "== roll uniqueness / birth reg uniqueness\n";
$bad(['birth_cert_no' => $pdo->query("SELECT birth_cert_no FROM admissions WHERE id=$sid")->fetchColumn()], 'already belongs', 'duplicate birth reg across students rejected');
$sc = (int)$s['class_id'];
$pdo->prepare('UPDATE student_profiles SET class_id=3, section=?, roll_no=?, session_year=? WHERE student_id=?')->execute(['A', 9, (int)date('Y'), $sid]);
$bad(['roll_no' => '9'], 'already taken', 'same roll in same class/section/session rejected');
ok(kmaStuSave($pdo, $sid2, array_merge($base, ['roll_no' => '9', 'section' => 'B']), $uid), 'same roll allowed in another section');

echo "== class history\n";
$hc = (int)$pdo->query("SELECT COUNT(*) FROM student_class_history WHERE student_id=$sid2")->fetchColumn();
kmaStuSave($pdo, $sid2, array_merge($base, ['class_id' => 4, 'section' => 'B', 'roll_no' => '9', 'change_reason' => 'Promoted']), $uid);
ok((int)$pdo->query("SELECT COUNT(*) FROM student_class_history WHERE student_id=$sid2")->fetchColumn() === $hc + 1, 'class change adds a history row');
ok((int)$pdo->query("SELECT COUNT(*) FROM student_class_history WHERE student_id=$sid2 AND to_date IS NULL")->fetchColumn() === 1, 'exactly one open history row');
$hn = (int)$pdo->query("SELECT COUNT(*) FROM student_class_history WHERE student_id=$sid2")->fetchColumn();
kmaStuSave($pdo, $sid2, array_merge($base, ['class_id' => 4, 'section' => 'B', 'roll_no' => '9']), $uid);
ok((int)$pdo->query("SELECT COUNT(*) FROM student_class_history WHERE student_id=$sid2")->fetchColumn() === $hn, 'saving without class change adds no history');

echo "== notes\n";
throws(function () use ($pdo, $sid2, $uid) { kmaStuAddNote($pdo, $sid2, 'weird', 'hello there', $uid); }, 'bad note category rejected', 'category');
throws(function () use ($pdo, $sid2, $uid) { kmaStuAddNote($pdo, $sid2, 'general', 'a', $uid); }, 'too-short note rejected', 'note');
kmaStuAddNote($pdo, $sid2, 'health', '<b>Asthma</b> — carries inhaler', $uid);
$n = $pdo->query("SELECT * FROM student_notes WHERE student_id=$sid2")->fetch();
ok($n && strpos($n['note'], '<b>') === false, 'HTML stripped from note: ' . $n['note']);
kmaStuDeleteNote($pdo, $n['id'], $uid); ok((int)$pdo->query("SELECT COUNT(*) FROM student_notes WHERE student_id=$sid2")->fetchColumn() === 0, 'note deleted');

echo "== documents / uploads\n";
$pdf = tmpfile_with("%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");
$fake = tmpfile_with("<?php system('id'); ?>");
$jpg = tmpfile_with("\xFF\xD8\xFF\xE0" . str_repeat("\0", 200));
$mk = function ($tmp, $size = null) { return ['name' => 'x.bin', 'tmp_name' => $tmp, 'size' => $size === null ? filesize($tmp) : $size, 'error' => UPLOAD_ERR_OK, 'type' => 'application/pdf']; };
throws(function () use ($pdo, $sid2, $uid, $mk, $fake, $mover) { kmaStuAddDocument($pdo, $sid2, 'other', 'Evil', $mk($fake), $uid, $mover); }, 'PHP file disguised rejected', 'Only PDF');
throws(function () use ($pdo, $sid2, $uid, $mk, $pdf, $mover) { kmaStuAddDocument($pdo, $sid2, 'other', 'Big', $mk($pdf, 6 * 1024 * 1024), $uid, $mover); }, 'oversize rejected', 'smaller');
throws(function () use ($pdo, $sid2, $uid, $pdf, $mover) { kmaStuAddDocument($pdo, $sid2, 'other', 'NoFile', ['error' => UPLOAD_ERR_NO_FILE], $uid, $mover); }, 'missing file rejected', 'uploaded');
throws(function () use ($pdo, $sid2, $uid, $mk, $pdf, $mover) { kmaStuAddDocument($pdo, $sid2, 'bogus', 'T', $mk($pdf), $uid, $mover); }, 'bad doc type rejected', 'type');
throws(function () use ($pdo, $sid2, $uid, $mk, $pdf, $mover) { kmaStuAddDocument($pdo, $sid2, 'other', '', $mk($pdf), $uid, $mover); }, 'empty title rejected', 'title');
$did = kmaStuAddDocument($pdo, $sid2, 'report_card', 'Report 2026', $mk($pdf), $uid, $mover);
$doc = $pdo->query("SELECT * FROM student_documents WHERE id=$did")->fetch();
ok($doc && substr($doc['file_path'], -4) === '.pdf' && is_file(UPLOAD_PDFS . $doc['file_path']), 'pdf stored with server-chosen name ' . $doc['file_path']);
$did2 = kmaStuAddDocument($pdo, $sid2, 'other', 'Scan', $mk($jpg), $uid, $mover);
ok(substr($pdo->query("SELECT file_path FROM student_documents WHERE id=$did2")->fetchColumn(), -4) === '.jpg', 'jpeg detected by content');
kmaStuDeleteDocument($pdo, $did, $uid);
ok(!is_file(UPLOAD_PDFS . $doc['file_path']) && !$pdo->query("SELECT 1 FROM student_documents WHERE id=$did")->fetch(), 'delete removes file and row');
throws(function () use ($mk, $pdf, $mover) { kmaStuSavePhoto($mk($pdf), 1, $mover); }, 'pdf refused as photo', 'photo');
$pn = kmaStuSavePhoto($mk($jpg), $sid2, $mover); ok(is_file(UPLOAD_IMAGES . $pn), 'photo stored: ' . $pn);
kmaStuSave($pdo, $sid2, $base, $uid, $pn); ok($pdo->query("SELECT photo_path FROM admissions WHERE id=$sid2")->fetchColumn() === $pn, 'photo path saved on student');
kmaStuRemoveOldPhoto($pn); ok(!is_file(UPLOAD_IMAGES . $pn), 'old photo removed');

echo "== deletion guard and fee link\n";
ok(kmaAccPartyHasRecords($pdo, 'student', $sid) === kmaAccPartyHasRecords($pdo, 'student', $sid), 'party-record check runs');
$sum = kmaStuFeeSummary($pdo, $sid2); ok($sum !== null && $sum['due'] === 0, 'fee summary for new student is zero');

foreach (glob(UPLOAD_PDFS . '*') as $f) { @unlink($f); } foreach (glob(UPLOAD_IMAGES . '*') as $f) { @unlink($f); }
echo "\n$pass passed, $fail failed\n"; exit($fail ? 1 : 0);
