<?php $pageTitle = $pageTitle ?? 'Interview Coach'; $active = $active ?? ''; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f6f4ef">
  <title><?= e($pageTitle) ?> | Interview Coach</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link href="assets/vendor/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/theme.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg ic-nav sticky-top">
  <div class="container">
    <a class="navbar-brand ic-brand" href="index.php"><span class="ic-mark">ic<span>.</span></span> interview<span class="ic-light">coach</span></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#icNav" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="icNav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <li class="nav-item"><a class="nav-link <?= $active === 'home' ? 'active' : '' ?>" href="index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link <?= $active === 'records' ? 'active' : '' ?>" href="registrations.php">Registrations</a></li>
        <li class="nav-item"><a class="nav-link" href="practice.html">Practice room</a></li>
        <li class="nav-item"><a class="btn btn-ic btn-sm ms-lg-2" href="index.php#register">Register now &#8599;</a></li>
      </ul>
    </div>
  </div>
</nav>
