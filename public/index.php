<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (current_user()) {
    header('Location: dashboard.php');
    exit;
}
if (current_patient()) {
    header('Location: patient.php');
    exit;
}

$staffError = '';
$patientError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if ($action === 'staff_login') {
        $badge = trim((string) ($_POST['badge'] ?? ''));
        if (attempt_login($badge, $password)) {
            header('Location: dashboard.php');
            exit;
        }
        $staffError = 'Callsign or password was not recognized.';
    } elseif ($action === 'patient_login') {
        $username = trim((string) ($_POST['username'] ?? ''));
        if (attempt_patient_login($username, $password)) {
            header('Location: patient.php');
            exit;
        }
        $patientError = 'Patient login or password was not recognized.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign in | SAMC Internal</title>
  <link rel="icon" href="assets/logo@2x.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&family=Sora:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/app.css">
</head>
<body class="login-body">
  <main class="login-shell login-shell-split">
    <section class="login-card">
      <img class="login-logo" src="assets/logo@2x.png" alt="SAMC Central Hospital logo">
      <p class="eyebrow">San Andreas Medical Center</p>
      <h1>Staff portal</h1>
      <p class="lead">Sign in with your callsign to open the roster, SOP book, and timeclock.</p>
      <?php if ($staffError): ?>
        <p class="form-status error"><?= h($staffError) ?></p>
      <?php endif; ?>
      <form method="post" class="form">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="staff_login">
        <label>Callsign
          <input name="badge" type="text" autocomplete="username" required>
        </label>
        <label>Password
          <input name="password" type="password" autocomplete="current-password" required>
        </label>
        <button class="btn btn-primary" type="submit">Staff sign in</button>
      </form>
      <p class="demo-note">Local demo access: callsign <strong>ER-1</strong>, password <strong>samc</strong>.</p>
    </section>

    <section class="login-card login-card-patient">
      <img class="login-logo" src="assets/logo@2x.png" alt="SAMC Central Hospital logo">
      <p class="eyebrow">Patient care</p>
      <h1>Patient portal</h1>
      <p class="lead">Sign in to choose your provider, send notes, and request or view appointments.</p>
      <?php if ($patientError): ?>
        <p class="form-status error"><?= h($patientError) ?></p>
      <?php endif; ?>
      <form method="post" class="form">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="patient_login">
        <label>Patient login
          <input name="username" type="text" autocomplete="username" required>
        </label>
        <label>Password
          <input name="password" type="password" autocomplete="current-password" required>
        </label>
        <button class="btn btn-pink" type="submit">Patient sign in</button>
      </form>
      <p class="demo-note">Local demo access: login <strong>PT-1</strong>, password <strong>samc</strong>.</p>
    </section>
  </main>
</body>
</html>
