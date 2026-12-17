<?php
/*
 * success.php
 * Fetches one registration by id and displays it in a formatted summary.
 * Shown right after a successful submission, and from the Registrations list.
 */
require_once __DIR__ . '/includes/db.php';
session_start();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$row = null;
if ($id) {
    $stmt = db()->prepare('SELECT * FROM registrations WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$isNew = $row && (($_SESSION['just_registered'] ?? null) === (int) $id);
unset($_SESSION['just_registered']);

$pageTitle = $row ? $row['full_name'] : 'Registration not found';
$active = $isNew ? 'home' : 'records';
include __DIR__ . '/includes/header.php';

function fmt_date($d) { return date('j F Y', strtotime($d)); }
?>

<main class="container py-5">
<?php if (!$row): ?>
  <div class="card-ic text-center p-5">
    <h1 class="section-title">We couldn&rsquo;t find that registration.</h1>
    <p class="text-muted-ic">It may have been removed, or the link is incorrect.</p>
    <a href="registrations.php" class="btn btn-ic mt-2">See all registrations</a>
  </div>
<?php else: ?>

  <?php if ($isNew): ?>
    <div class="success-banner card-ic mb-4" id="successBanner">
      <div class="success-check">&#10003;</div>
      <div>
        <div class="eyebrow">REGISTRATION RECEIVED</div>
        <h1 class="mb-1">You&rsquo;re in, <?= e(strtok($row['full_name'], ' ')) ?><span class="period">.</span></h1>
        <p class="mb-0 text-muted-ic">Your details were saved successfully. Here is a copy of what you submitted. Your coach will reach out at <strong><?= e($row['email']) ?></strong> before <?= e(fmt_date($row['preferred_date'])) ?>.</p>
      </div>
    </div>
  <?php else: ?>
    <div class="mb-4">
      <a href="registrations.php" class="back-link">&larr; All registrations</a>
      <h1 class="section-title mt-2"><?= e($row['full_name']) ?><span class="period">.</span></h1>
    </div>
  <?php endif; ?>

  <div class="row g-4 detail-grid">
    <div class="col-lg-4">
      <div class="card-ic profile-card h-100">
        <div class="avatar-lg"><?= e(strtoupper(substr($row['full_name'], 0, 1))) ?></div>
        <h2><?= e($row['full_name']) ?></h2>
        <p class="text-muted-ic mb-3"><?= e($row['branch']) ?> &middot; <?= e($row['year_of_study']) ?></p>
        <span class="badge-id">Registration #<?= str_pad($row['id'], 4, '0', STR_PAD_LEFT) ?></span>
        <ul class="info-list mt-4">
          <li><span>Email</span><strong><?= e($row['email']) ?></strong></li>
          <li><span>Mobile</span><strong><?= e($row['phone']) ?></strong></li>
          <li><span>Date of birth</span><strong><?= e(fmt_date($row['dob'])) ?></strong></li>
          <li><span>Gender</span><strong><?= e($row['gender']) ?></strong></li>
          <li><span>College</span><strong><?= e($row['college']) ?></strong></li>
        </ul>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card-ic mb-4">
        <div class="eyebrow">CAREER GOALS</div>
        <h3 class="card-heading">Target roles</h3>
        <div class="tag-row"><?php foreach (split_list($row['target_roles']) as $r): ?><span class="tag tag-lime"><?= e($r) ?></span><?php endforeach; ?></div>
        <h3 class="card-heading mt-4">Coaching areas</h3>
        <div class="tag-row"><?php foreach (split_list($row['focus_areas']) as $f): ?><span class="tag tag-lilac"><?= e($f) ?></span><?php endforeach; ?></div>
        <h3 class="card-heading mt-4">What they want from coaching</h3>
        <blockquote class="goal-quote"><?= nl2br(e($row['goals'])) ?></blockquote>
      </div>

      <div class="row g-4">
        <div class="col-md-6">
          <div class="card-ic h-100">
            <div class="eyebrow">SESSION PLAN</div>
            <ul class="info-list mt-3">
              <li><span>Mode</span><strong><?= e($row['session_mode']) ?></strong></li>
              <li><span>Start date</span><strong><?= e(fmt_date($row['preferred_date'])) ?></strong></li>
              <li><span>Time slot</span><strong><?= e($row['time_slot']) ?></strong></li>
            </ul>
          </div>
        </div>
        <div class="col-md-6">
          <div class="card-ic h-100">
            <div class="eyebrow">DOCUMENTS &amp; LINKS</div>
            <ul class="info-list mt-3">
              <li><span>Resume</span><strong><a href="uploads/<?= rawurlencode($row['resume_path']) ?>" target="_blank" rel="noopener"><?= e($row['resume_name']) ?></a></strong></li>
              <li><span>Profile</span><strong><?php if ($row['profile_link']): ?><a href="<?= e($row['profile_link']) ?>" target="_blank" rel="noopener noreferrer"><?= e(preg_replace('#^https?://#', '', $row['profile_link'])) ?></a><?php else: ?>Not provided<?php endif; ?></strong></li>
              <li><span>Registered on</span><strong><?= e(date('j M Y, g:i A', strtotime($row['created_at']))) ?></strong></li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="d-flex flex-wrap gap-3 mt-4">
    <?php if ($isNew): ?>
      <a href="practice.html" class="btn btn-ic" id="startPractice">Start practising now &#8599;</a>
    <?php endif; ?>
    <a href="registrations.php" class="btn btn-ic-outline">View all registrations</a>
    <button type="button" class="btn btn-ic-outline" onclick="window.print()">Print this page</button>
  </div>
<?php endif; ?>
</main>

<?php
if ($isNew) {
    // Sign the student straight into the practice room (it keeps its profile in localStorage)
    $profile = json_encode(['name' => $row['full_name'], 'email' => $row['email']], JSON_HEX_TAG | JSON_HEX_AMP);
    $extraScript = "<script>try{localStorage.setItem('interviewCoachUser', JSON.stringify($profile));}catch(e){}</script>";
}
include __DIR__ . '/includes/footer.php';
