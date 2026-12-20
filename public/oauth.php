<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

function finish_google_login(array $identity, string $role): void
{
    if ($role === 'staff') {
        complete_staff_google_login($identity);
        if (current_user()) {
            header('Location: dashboard.php');
            exit;
        }
        header('Location: claim.php');
        exit;
    }
    if ($role === 'patient') {
        complete_patient_google_login($identity);
        $patient = current_patient();
        if ($patient && empty($patient['profile_complete'])) {
            header('Location: patient-profile.php');
            exit;
        }
        header('Location: patient.php');
        exit;
    }

    throw new RuntimeException('Choose staff or patient sign-in.');
}

$error = '';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $role = (string) ($_POST['role'] ?? '');
        $code = trim((string) ($_POST['code'] ?? ''));
        if ($code === '') {
            throw new RuntimeException('Google sign-in was cancelled.');
        }
        $identity = google_exchange_code($code, 'postmessage');
        finish_google_login($identity, $role);
    }

    if (isset($_GET['error'])) {
        throw new RuntimeException('Google sign-in was cancelled.');
    }

    if (!isset($_GET['code'])) {
        header('Location: index.php');
        exit;
    }

    $state = (string) ($_GET['state'] ?? '');
    $expected = (string) ($_SESSION['oauth_state'] ?? '');
    $role = (string) ($_SESSION['oauth_role'] ?? '');
    unset($_SESSION['oauth_state'], $_SESSION['oauth_role']);
    if ($expected === '' || !hash_equals($expected, $state)) {
        throw new RuntimeException('Google sign-in could not be verified. Try again.');
    }

    $identity = google_exchange_code((string) $_GET['code']);
    finish_google_login($identity, $role);
} catch (Throwable $exception) {
    $error = $exception->getMessage();
}

header('Location: index.php?error=' . rawurlencode($error !== '' ? $error : 'Google sign-in failed.'));
exit;
