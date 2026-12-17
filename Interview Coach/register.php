<?php
/*
 * register.php
 * Receives the registration form (POST), validates every field on the server,
 * stores the uploaded resume, saves the record in MySQL and redirects to the
 * confirmation page that displays the submitted details.
 */
require_once __DIR__ . '/includes/db.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Helper: read and trim a text field
function input($key) {
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : '';
}

// Helper: read a checkbox group, keeping only values from the allowed list
function input_list($key, array $allowed) {
    $values = isset($_POST[$key]) && is_array($_POST[$key]) ? $_POST[$key] : [];
    return array_values(array_intersect($allowed, array_map('strval', $values)));
}

function valid_date($value) {
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return $d && $d->format('Y-m-d') === $value;
}

$errors = [];

$full_name      = input('full_name');
$email          = input('email');
$phone          = input('phone');
$dob            = input('dob');
$gender         = input('gender');
$college        = input('college');
$branch         = input('branch');
$year_of_study  = input('year_of_study');
$target_roles   = input_list('target_roles', $ROLES);
$focus_areas    = input_list('focus_areas', $FOCUS_AREAS);
$session_mode   = input('session_mode');
$preferred_date = input('preferred_date');
$time_slot      = input('time_slot');
$profile_link   = input('profile_link');
$goals          = input('goals');
$agree          = input('agree');

// ---------- Server-side validation ----------
if (!preg_match("/^[A-Za-z][A-Za-z .'-]{1,99}$/", $full_name)) {
    $errors[] = 'Full name should be 2 to 100 letters (spaces, dots and hyphens allowed).';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Enter a valid email address.';
}
if (!preg_match('/^[6-9][0-9]{9}$/', $phone)) {
    $errors[] = 'Mobile number must be 10 digits and start with 6, 7, 8 or 9.';
}
if (!valid_date($dob)) {
    $errors[] = 'Enter a valid date of birth.';
} else {
    $age = (new DateTime($dob))->diff(new DateTime('today'))->y;
    if ($age < 16 || $age > 60) {
        $errors[] = 'You must be between 16 and 60 years old to register.';
    }
}
if (!in_array($gender, $GENDERS, true))        { $errors[] = 'Select your gender.'; }
if (strlen($college) < 3 || strlen($college) > 150) { $errors[] = 'Enter your college or university name.'; }
if (!in_array($branch, $BRANCHES, true))       { $errors[] = 'Select your branch.'; }
if (!in_array($year_of_study, $YEARS, true))   { $errors[] = 'Select your year of study.'; }
if (count($target_roles) === 0)                { $errors[] = 'Choose at least one target role.'; }
if (count($focus_areas) === 0)                 { $errors[] = 'Choose at least one coaching area.'; }
if (strlen($goals) < 10 || strlen($goals) > 500) {
    $errors[] = 'Tell us your coaching goals in 10 to 500 characters.';
}
if (!in_array($session_mode, $MODES, true))    { $errors[] = 'Select a session mode.'; }
if (!valid_date($preferred_date) || $preferred_date < date('Y-m-d')) {
    $errors[] = 'Preferred start date must be today or later.';
}
if (!in_array($time_slot, $SLOTS, true))       { $errors[] = 'Select a time slot.'; }
if ($profile_link !== '' && (!filter_var($profile_link, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $profile_link))) {
    $errors[] = 'Profile link must be a full URL starting with http:// or https://';
}
if ($agree !== '1') { $errors[] = 'Please accept the confirmation checkbox.'; }

// Duplicate email check
if (!$errors) {
    $stmt = db()->prepare('SELECT id FROM registrations WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    if ($stmt->get_result()->fetch_assoc()) {
        $errors[] = 'This email is already registered. Use a different email address.';
    }
    $stmt->close();
}

// ---------- File upload (resume) ----------
$file = $_FILES['resume'] ?? null;
$ext = '';
if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
    $errors[] = 'Upload your resume.';
} elseif ($file['error'] !== UPLOAD_ERR_OK) {
    $errors[] = 'The resume could not be uploaded (error code ' . (int) $file['error'] . '). Files must be under 2 MB.';
} else {
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $ALLOWED_RESUME_EXT, true)) {
        $errors[] = 'Resume must be a PDF, DOC or DOCX file.';
    } elseif ($file['size'] > MAX_UPLOAD_BYTES) {
        $errors[] = 'Resume must be 2 MB or smaller.';
    } else {
        // Check the real file contents, not just the extension
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowedMimes = [
            'application/pdf', 'application/msword', 'application/octet-stream', 'application/zip',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/CDFV2', 'application/x-ole-storage',
        ];
        if (!in_array($mime, $allowedMimes, true)) {
            $errors[] = 'The uploaded file does not look like a PDF or Word document.';
        }
    }
}

if ($errors) {
    $_SESSION['errors'] = $errors;
    $old = $_POST;
    unset($old['agree']);
    $_SESSION['old'] = $old;
    header('Location: index.php#register');
    exit;
}

// Save the file with a unique name so uploads never overwrite each other
if (!is_dir(UPLOAD_DIR)) { mkdir(UPLOAD_DIR, 0755, true); }
$storedName   = 'resume_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$originalName = substr(preg_replace('/[^A-Za-z0-9._ -]/', '_', basename($file['name'])), 0, 255);

if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $storedName)) {
    $_SESSION['errors'] = ['The server could not save your resume. Please try again.'];
    $_SESSION['old'] = $_POST;
    header('Location: index.php#register');
    exit;
}

// Multiple checkbox selections are stored as comma separated text
$rolesStr = implode(', ', $target_roles);
$focusStr = implode(', ', $focus_areas);
$linkVal  = $profile_link !== '' ? $profile_link : null;

// ---------- Insert into the database ----------
$sql = 'INSERT INTO registrations
        (full_name, email, phone, dob, gender, college, branch, year_of_study,
         target_roles, focus_areas, session_mode, preferred_date, time_slot,
         profile_link, goals, resume_name, resume_path)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
$stmt = db()->prepare($sql);
$stmt->bind_param(
    'sssssssssssssssss',
    $full_name, $email, $phone, $dob, $gender, $college, $branch, $year_of_study,
    $rolesStr, $focusStr, $session_mode, $preferred_date, $time_slot,
    $linkVal, $goals, $originalName, $storedName
);

if (!$stmt->execute()) {
    @unlink(UPLOAD_DIR . $storedName);
    $_SESSION['errors'] = ['Could not save your registration: ' . $stmt->error];
    $_SESSION['old'] = $_POST;
    header('Location: index.php#register');
    exit;
}

$newId = $stmt->insert_id;
$stmt->close();

// Remember which record this visitor just created, then show it
$_SESSION['just_registered'] = $newId;
header('Location: success.php?id=' . $newId);
exit;
