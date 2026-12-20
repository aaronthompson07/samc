<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (current_user()) {
    header('Location: dashboard.php');
    exit;
}
if (staff_google_identity()) {
    header('Location: claim.php');
    exit;
}
if (current_patient()) {
    $patient = current_patient();
    header('Location: ' . (empty($patient['profile_complete']) ? 'patient-profile.php' : 'patient.php'));
    exit;
}

$error = trim((string) ($_GET['error'] ?? ''));
$googleReady = google_configured();
$googleClientId = $googleReady ? (string) google_config()['client_id'] : '';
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
    <?php if ($error !== ''): ?>
      <p class="form-status error login-error"><?= h($error) ?></p>
    <?php endif; ?>
    <section class="login-card">
      <img class="login-logo" src="assets/logo@2x.png" alt="SAMC Central Hospital logo">
      <p class="eyebrow">San Andreas Medical Center</p>
      <h1>Staff portal</h1>
      <p class="lead">Sign in with your gmail.com account. If you have not claimed a roster person yet, you can view the roster and SOPs, then link yourself.</p>
      <?php if ($googleReady): ?>
        <button class="btn btn-primary google-btn" type="button" data-google-role="staff">Sign in with Google</button>
      <?php else: ?>
        <p class="form-status error">Google sign-in is not set up yet. Add the Google client ID and secret in config.php.</p>
      <?php endif; ?>
    </section>

    <section class="login-card login-card-patient">
      <img class="login-logo" src="assets/logo@2x.png" alt="SAMC Central Hospital logo">
      <p class="eyebrow">Patient care</p>
      <h1>Patient portal</h1>
      <p class="lead">Sign in with your gmail.com account. First-time patients create a psych profile after Google sign-in.</p>
      <?php if ($googleReady): ?>
        <button class="btn btn-pink google-btn" type="button" data-google-role="patient">Sign in with Google</button>
      <?php else: ?>
        <p class="form-status error">Google sign-in is not set up yet. Add the Google client ID and secret in config.php.</p>
      <?php endif; ?>
    </section>
  </main>
  <?php if ($googleReady): ?>
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <script>
      const googleClientId = <?= json_encode($googleClientId, JSON_UNESCAPED_SLASHES) ?>;
      const googleCsrf = <?= json_encode(csrf_token(), JSON_UNESCAPED_SLASHES) ?>;

      function googleSignInError(message) {
        window.location = "index.php?error=" + encodeURIComponent(message);
      }

      function submitGoogleCode(role, code) {
        const form = document.createElement("form");
        form.method = "POST";
        form.action = "oauth.php";
        [["csrf", googleCsrf], ["role", role], ["code", code]].forEach(([name, value]) => {
          const input = document.createElement("input");
          input.type = "hidden";
          input.name = name;
          input.value = value;
          form.appendChild(input);
        });
        document.body.appendChild(form);
        form.submit();
      }

      function startGoogleSignIn(role) {
        if (!window.google || !google.accounts || !google.accounts.oauth2) {
          googleSignInError("Google sign-in is still loading. Try again.");
          return;
        }
        const client = google.accounts.oauth2.initCodeClient({
          client_id: googleClientId,
          scope: "openid email profile",
          ux_mode: "popup",
          select_account: true,
          callback: (response) => {
            if (!response || response.error || !response.code) {
              googleSignInError("Google sign-in was cancelled.");
              return;
            }
            submitGoogleCode(role, response.code);
          },
          error_callback: () => {
            googleSignInError("Google sign-in was cancelled.");
          },
        });
        client.requestCode();
      }

      document.querySelectorAll("[data-google-role]").forEach((button) => {
        button.addEventListener("click", () => startGoogleSignIn(button.dataset.googleRole || ""));
      });
    </script>
  <?php endif; ?>
</body>
</html>
