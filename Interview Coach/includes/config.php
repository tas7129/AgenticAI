<?php
/*
 * Database configuration.
 * Shared hosting (e.g. InfinityFree): replace the default values below with the
 * MySQL details shown in your hosting control panel.
 * Docker / Render / Railway: set the DB_* environment variables instead.
 *
 * Recommended: copy config.local.example.php to config.local.php and put your real
 * hosting details there. config.local.php is ignored by git, so your database
 * password never ends up in the public GitHub repository.
 */
if (file_exists(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'interview_coach');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024); // 2 MB
$ALLOWED_RESUME_EXT = ['pdf', 'doc', 'docx'];

// Choices shown on the form. The same lists are used for server-side validation.
$BRANCHES = ['Computer Science (CSE)', 'Information Technology', 'AI & Data Science',
             'Electronics & Communication', 'Electrical', 'Mechanical', 'Other'];
$YEARS = ['1st year', '2nd year', '3rd year', '4th year', 'Graduate'];
$GENDERS = ['Female', 'Male', 'Other', 'Prefer not to say'];
$ROLES = ['Software Engineer', 'Web Developer', 'Data Analyst', 'Data Scientist',
          'ML Engineer', 'DevOps / Cloud', 'Cybersecurity', 'Product / Business Analyst'];
$FOCUS_AREAS = ['CS fundamentals', 'Problem solving', 'Practical exposure', 'Behavioral fit'];
$MODES = ['Video call', 'Audio call', 'Chat based'];
$SLOTS = ['Morning (9 AM - 12 PM)', 'Afternoon (12 PM - 4 PM)', 'Evening (4 PM - 8 PM)', 'Weekend only'];
