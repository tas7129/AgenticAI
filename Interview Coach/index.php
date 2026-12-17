<?php
require_once __DIR__ . '/includes/db.php';
session_start();

// Errors and old input come back from register.php when server-side validation fails
$errors = $_SESSION['errors'] ?? [];
$old    = $_SESSION['old'] ?? [];
unset($_SESSION['errors'], $_SESSION['old']);

function old($key, $default = '') { global $old; return e($old[$key] ?? $default); }
function checked_in($key, $value) { global $old; return in_array($value, (array) ($old[$key] ?? []), true) ? 'checked' : ''; }
function selected($key, $value) { global $old; return (($old[$key] ?? '') === $value) ? 'selected' : ''; }
function radio($key, $value) { global $old; return (($old[$key] ?? '') === $value) ? 'checked' : ''; }

$total = 0;
$res = db()->query('SELECT COUNT(*) AS c FROM registrations');
if ($res) { $total = (int) $res->fetch_assoc()['c']; }

$pageTitle = 'Register for coaching';
$active = 'home';
include __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<header class="ic-hero">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6 hero-text">
        <div class="eyebrow">YOUR PREP STARTS HERE <span class="spark">&#10035;</span></div>
        <h1>Walk into every interview <em>ready</em><span class="period">.</span></h1>
        <p class="lead-copy">Register for one-on-one mock interview coaching built for engineering students. Pick the roles you are aiming for, the areas you want to sharpen, and a slot that suits you.</p>
        <div class="d-flex flex-wrap gap-3 mt-4">
          <a href="#register" class="btn btn-ic btn-lg">Start registration &#8599;</a>
          <a href="practice.html" class="btn btn-ic-outline btn-lg">Try practice questions</a>
        </div>
        <div class="hero-stats mt-5">
          <div><strong class="count-up" data-target="<?= $total ?>">0</strong><span>students registered</span></div>
          <div><strong>4</strong><span>practice tracks</span></div>
          <div><strong>23</strong><span>practice questions</span></div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="art-panel">
          <div class="orbit orbit-one"></div><div class="orbit orbit-two"></div>
          <div class="art-card">
            <span class="spark">&#10035;</span>
            <small>YOUR NEXT CHAPTER</small>
            <h2>Build confidence<br>one question<br>at a <em>time.</em></h2>
            <div class="art-progress"><i></i></div>
            <p>Mock interviews &middot; Feedback &middot; Resume review</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</header>

<!-- Tracks -->
<section class="container py-5">
  <div class="eyebrow">A WELL-ROUNDED PREP PLAN</div>
  <h2 class="section-title">Four ways to get interview-ready</h2>
  <div class="row g-4 mt-1">
    <?php
    $tracks = [
      ['fundamentals', '01 &middot; THE KNOW-HOW', 'CS fundamentals', 'DSA, operating systems, databases, networks and OOP.'],
      ['problem', '02 &middot; THE THINKING', 'Problem solving', 'Coding patterns, algorithm choices and calm debugging.'],
      ['practical', '03 &middot; THE EXPERIENCE', 'Practical exposure', 'Make your projects, internships and GitHub shine.'],
      ['behavioral', '04 &middot; THE HUMAN SIDE', 'Behavioral fit', 'Clear, authentic stories about teamwork and growth.'],
    ];
    foreach ($tracks as $t): ?>
      <div class="col-sm-6 col-lg-3">
        <div class="track-card track-<?= $t[0] ?> h-100">
          <div class="track-kicker"><?= $t[1] ?></div>
          <h3><?= $t[2] ?></h3>
          <p><?= $t[3] ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Registration form -->
<section id="register" class="py-5 form-section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-10 col-xl-9">
        <div class="text-center mb-4">
          <div class="eyebrow">COACHING REGISTRATION</div>
          <h2 class="section-title">Book your mock interview programme<span class="period">.</span></h2>
          <p class="text-muted-ic">Fields marked <span class="req">*</span> are required. Your resume helps your coach tailor the questions.</p>
        </div>

        <?php if ($errors): ?>
          <div class="alert alert-danger ic-alert" id="serverErrors">
            <strong>Please fix the following:</strong>
            <ul class="mb-0 mt-2"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
          </div>
        <?php endif; ?>

        <form id="regForm" class="ic-form card-ic" action="register.php" method="post" enctype="multipart/form-data" novalidate>

          <!-- Step indicator -->
          <div class="steps mb-4">
            <div class="step active" data-step="1"><span>1</span> About you</div>
            <div class="step" data-step="2"><span>2</span> Academics &amp; goals</div>
            <div class="step" data-step="3"><span>3</span> Session &amp; resume</div>
          </div>

          <!-- Step 1 -->
          <fieldset class="form-step" data-step="1">
            <legend>Personal details</legend>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label" for="full_name">Full name <span class="req">*</span></label>
                <input type="text" class="form-control" id="full_name" name="full_name" value="<?= old('full_name') ?>" placeholder="e.g. Alex Morgan">
                <div class="invalid-feedback"></div>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="email">Email address <span class="req">*</span></label>
                <input type="email" class="form-control" id="email" name="email" value="<?= old('email') ?>" placeholder="you@university.edu">
                <div class="invalid-feedback"></div>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="phone">Mobile number <span class="req">*</span></label>
                <input type="tel" class="form-control" id="phone" name="phone" value="<?= old('phone') ?>" placeholder="10 digit number" maxlength="10">
                <div class="invalid-feedback"></div>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="dob">Date of birth <span class="req">*</span></label>
                <input type="date" class="form-control" id="dob" name="dob" value="<?= old('dob') ?>">
                <div class="invalid-feedback"></div>
              </div>
              <div class="col-12">
                <label class="form-label d-block">Gender <span class="req">*</span></label>
                <div class="radio-group" data-name="gender">
                  <?php foreach ($GENDERS as $i => $g): ?>
                    <input type="radio" class="btn-check" name="gender" id="gender<?= $i ?>" value="<?= e($g) ?>" <?= radio('gender', $g) ?>>
                    <label class="btn btn-chip" for="gender<?= $i ?>"><?= e($g) ?></label>
                  <?php endforeach; ?>
                </div>
                <div class="group-error"></div>
              </div>
            </div>
            <div class="step-nav"><span></span><button type="button" class="btn btn-ic next-step">Continue &#8599;</button></div>
          </fieldset>

          <!-- Step 2 -->
          <fieldset class="form-step" data-step="2">
            <legend>Academics &amp; goals</legend>
            <div class="row g-3">
              <div class="col-12">
                <label class="form-label" for="college">College / University <span class="req">*</span></label>
                <input type="text" class="form-control" id="college" name="college" value="<?= old('college') ?>" placeholder="Name of your institution">
                <div class="invalid-feedback"></div>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="branch">Branch <span class="req">*</span></label>
                <select class="form-select" id="branch" name="branch">
                  <option value="">Choose your branch</option>
                  <?php foreach ($BRANCHES as $b): ?><option <?= selected('branch', $b) ?>><?= e($b) ?></option><?php endforeach; ?>
                </select>
                <div class="invalid-feedback"></div>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="year_of_study">Year of study <span class="req">*</span></label>
                <select class="form-select" id="year_of_study" name="year_of_study">
                  <option value="">Choose your year</option>
                  <?php foreach ($YEARS as $y): ?><option <?= selected('year_of_study', $y) ?>><?= e($y) ?></option><?php endforeach; ?>
                </select>
                <div class="invalid-feedback"></div>
              </div>
              <div class="col-12">
                <label class="form-label d-block">Roles you are targeting <span class="req">*</span> <small class="text-muted-ic">(choose one or more)</small></label>
                <div class="check-grid" data-name="target_roles">
                  <?php foreach ($ROLES as $i => $r): ?>
                    <input type="checkbox" class="btn-check" name="target_roles[]" id="role<?= $i ?>" value="<?= e($r) ?>" <?= checked_in('target_roles', $r) ?>>
                    <label class="btn btn-chip" for="role<?= $i ?>"><?= e($r) ?></label>
                  <?php endforeach; ?>
                </div>
                <div class="group-error"></div>
              </div>
              <div class="col-12">
                <label class="form-label d-block">Areas you want coaching in <span class="req">*</span> <small class="text-muted-ic">(choose one or more)</small></label>
                <div class="check-grid" data-name="focus_areas">
                  <?php foreach ($FOCUS_AREAS as $i => $f): ?>
                    <input type="checkbox" class="btn-check" name="focus_areas[]" id="focus<?= $i ?>" value="<?= e($f) ?>" <?= checked_in('focus_areas', $f) ?>>
                    <label class="btn btn-chip" for="focus<?= $i ?>"><?= e($f) ?></label>
                  <?php endforeach; ?>
                </div>
                <div class="group-error"></div>
              </div>
              <div class="col-12">
                <label class="form-label" for="goals">What do you want from coaching? <span class="req">*</span></label>
                <textarea class="form-control" id="goals" name="goals" rows="3" maxlength="500" placeholder="e.g. I freeze in coding rounds and want to practise explaining my approach out loud."><?= old('goals') ?></textarea>
                <div class="d-flex justify-content-between"><div class="invalid-feedback d-block"></div><small class="text-muted-ic"><span id="goalsCount">0</span>/500</small></div>
              </div>
            </div>
            <div class="step-nav"><button type="button" class="btn btn-ic-outline prev-step">&larr; Back</button><button type="button" class="btn btn-ic next-step">Continue &#8599;</button></div>
          </fieldset>

          <!-- Step 3 -->
          <fieldset class="form-step" data-step="3">
            <legend>Session preferences &amp; resume</legend>
            <div class="row g-3">
              <div class="col-12">
                <label class="form-label d-block">Session mode <span class="req">*</span></label>
                <div class="radio-group" data-name="session_mode">
                  <?php foreach ($MODES as $i => $m): ?>
                    <input type="radio" class="btn-check" name="session_mode" id="mode<?= $i ?>" value="<?= e($m) ?>" <?= radio('session_mode', $m) ?>>
                    <label class="btn btn-chip" for="mode<?= $i ?>"><?= e($m) ?></label>
                  <?php endforeach; ?>
                </div>
                <div class="group-error"></div>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="preferred_date">Preferred start date <span class="req">*</span></label>
                <input type="date" class="form-control" id="preferred_date" name="preferred_date" value="<?= old('preferred_date') ?>">
                <div class="invalid-feedback"></div>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="time_slot">Preferred time slot <span class="req">*</span></label>
                <select class="form-select" id="time_slot" name="time_slot">
                  <option value="">Choose a slot</option>
                  <?php foreach ($SLOTS as $s): ?><option <?= selected('time_slot', $s) ?>><?= e($s) ?></option><?php endforeach; ?>
                </select>
                <div class="invalid-feedback"></div>
              </div>
              <div class="col-12">
                <label class="form-label" for="profile_link">LinkedIn or GitHub profile <small class="text-muted-ic">(optional)</small></label>
                <input type="url" class="form-control" id="profile_link" name="profile_link" value="<?= old('profile_link') ?>" placeholder="https://github.com/your-name">
                <div class="invalid-feedback"></div>
              </div>
              <div class="col-12">
                <label class="form-label" for="resume">Upload your resume <span class="req">*</span> <small class="text-muted-ic">(PDF, DOC or DOCX, up to 2 MB)</small></label>
                <label class="drop-zone" for="resume" id="dropZone">
                  <span class="drop-icon">&#8679;</span>
                  <span id="fileLabel">Click to choose a file</span>
                </label>
                <input type="file" class="d-none" id="resume" name="resume" accept=".pdf,.doc,.docx">
                <div class="group-error" id="resumeError"></div>
              </div>
              <div class="col-12">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="agree" name="agree" value="1">
                  <label class="form-check-label" for="agree">I confirm these details are correct and agree to be contacted about my sessions. <span class="req">*</span></label>
                  <div class="group-error"></div>
                </div>
              </div>
            </div>
            <div class="step-nav"><button type="button" class="btn btn-ic-outline prev-step">&larr; Back</button><button type="submit" class="btn btn-ic" id="submitBtn">Submit registration &#8599;</button></div>
          </fieldset>
        </form>
      </div>
    </div>
  </div>
</section>

<?php
$extraScript = '<script src="assets/js/register.js"></script>';
include __DIR__ . '/includes/footer.php';
