<?php
/*
 * registrations.php
 * Fetches all records from the database and displays them in a styled table,
 * with a few summary numbers at the top.
 */
require_once __DIR__ . '/includes/db.php';

$result = db()->query('SELECT id, full_name, email, phone, branch, year_of_study, target_roles,
                              focus_areas, session_mode, preferred_date, time_slot, resume_name,
                              resume_path, created_at
                       FROM registrations ORDER BY created_at DESC, id DESC');
$rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

// Simple stats computed from the fetched rows
$roleCounts = [];
$focusCounts = [];
foreach ($rows as $r) {
    foreach (split_list($r['target_roles']) as $x) { $roleCounts[$x] = ($roleCounts[$x] ?? 0) + 1; }
    foreach (split_list($r['focus_areas']) as $x)  { $focusCounts[$x] = ($focusCounts[$x] ?? 0) + 1; }
}
arsort($roleCounts);
arsort($focusCounts);
$topRole  = $roleCounts ? array_key_first($roleCounts) : '—';
$topFocus = $focusCounts ? array_key_first($focusCounts) : '—';

$pageTitle = 'Registrations';
$active = 'records';
include __DIR__ . '/includes/header.php';
?>

<main class="container py-5">
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
      <div class="eyebrow">COACHING ROSTER</div>
      <h1 class="section-title mb-0">All registrations<span class="period">.</span></h1>
    </div>
    <a href="index.php#register" class="btn btn-ic">Add a registration &#8599;</a>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-md-4"><div class="stat-tile"><span>Total students</span><strong><?= count($rows) ?></strong></div></div>
    <div class="col-md-4"><div class="stat-tile tile-coral"><span>Most wanted role</span><strong class="small-strong"><?= e($topRole) ?></strong></div></div>
    <div class="col-md-4"><div class="stat-tile tile-lilac"><span>Most requested area</span><strong class="small-strong"><?= e($topFocus) ?></strong></div></div>
  </div>

  <div class="card-ic p-0 overflow-hidden">
    <div class="table-toolbar">
      <input type="search" id="tableSearch" class="form-control" placeholder="Search by name, email, branch or role...">
      <select id="focusFilter" class="form-select">
        <option value="">All coaching areas</option>
        <?php foreach ($FOCUS_AREAS as $f): ?><option><?= e($f) ?></option><?php endforeach; ?>
      </select>
    </div>

    <?php if (!$rows): ?>
      <div class="text-center p-5">
        <p class="text-muted-ic mb-3">No one has registered yet.</p>
        <a href="index.php#register" class="btn btn-ic">Be the first</a>
      </div>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table ic-table align-middle mb-0" id="regTable">
        <thead>
          <tr>
            <th>#</th><th>Student</th><th>Branch &amp; year</th><th>Target roles</th>
            <th>Coaching areas</th><th>Session</th><th>Resume</th><th></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr data-focus="<?= e($r['focus_areas']) ?>">
            <td class="text-muted-ic"><?= (int) $r['id'] ?></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <span class="avatar-sm"><?= e(strtoupper(substr($r['full_name'], 0, 1))) ?></span>
                <div><strong><?= e($r['full_name']) ?></strong><br><small class="text-muted-ic"><?= e($r['email']) ?> &middot; <?= e($r['phone']) ?></small></div>
              </div>
            </td>
            <td><?= e($r['branch']) ?><br><small class="text-muted-ic"><?= e($r['year_of_study']) ?></small></td>
            <td><?php foreach (split_list($r['target_roles']) as $x): ?><span class="tag tag-lime tag-sm"><?= e($x) ?></span><?php endforeach; ?></td>
            <td><?php foreach (split_list($r['focus_areas']) as $x): ?><span class="tag tag-lilac tag-sm"><?= e($x) ?></span><?php endforeach; ?></td>
            <td><?= e($r['session_mode']) ?><br><small class="text-muted-ic"><?= e(date('j M Y', strtotime($r['preferred_date']))) ?> &middot; <?= e(strtok($r['time_slot'], ' ')) ?></small></td>
            <td><a href="uploads/<?= rawurlencode($r['resume_path']) ?>" target="_blank" rel="noopener" title="<?= e($r['resume_name']) ?>">View</a></td>
            <td><a href="success.php?id=<?= (int) $r['id'] ?>" class="btn btn-ic-outline btn-sm">Details</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="no-match text-center text-muted-ic p-4 mb-0" style="display:none">No registrations match your search.</p>
    <?php endif; ?>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
