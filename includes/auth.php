<?php
declare(strict_types=1);

function current_user(): ?array
{
    $id = $_SESSION['employee_id'] ?? null;
    if (!is_int($id) && !ctype_digit((string) $id)) {
        return null;
    }
    return employee_by_id((int) $id);
}

function current_patient(): ?array
{
    $id = $_SESSION['patient_id'] ?? null;
    if (!is_int($id) && !ctype_digit((string) $id)) {
        return null;
    }
    $patient = psych_patient_by_id((int) $id);
    if ($patient === null || empty($patient['active'])) {
        return null;
    }
    return $patient;
}

function require_login(): array
{
    if (current_patient() !== null && current_user() === null) {
        header('Location: patient.php');
        exit;
    }
    $user = current_user();
    if ($user === null || empty($user['active'])) {
        header('Location: index.php');
        exit;
    }
    return $user;
}

function require_patient(): array
{
    if (current_user() !== null && current_patient() === null) {
        header('Location: dashboard.php');
        exit;
    }
    $patient = current_patient();
    if ($patient === null) {
        header('Location: index.php');
        exit;
    }
    return $patient;
}

function require_psych_staff(): array
{
    $user = require_login();
    if (!employee_is_psych_provider($user)) {
        header('Location: dashboard.php');
        exit;
    }
    return $user;
}

function require_command(): array
{
    $user = require_login();
    if (!employee_is_command($user)) {
        header('Location: dashboard.php');
        exit;
    }
    return $user;
}

function attempt_login(string $badge, string $password): bool
{
    $employee = employee_by_badge(trim($badge));
    if ($employee === null || empty($employee['active'])) {
        return false;
    }
    if (!password_verify($password, (string) $employee['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    unset($_SESSION['patient_id']);
    $_SESSION['employee_id'] = (int) $employee['id'];
    return true;
}

function attempt_patient_login(string $username, string $password): bool
{
    $patient = psych_patient_by_username($username);
    if ($patient === null || empty($patient['active'])) {
        return false;
    }
    if (!password_verify($password, (string) $patient['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    unset($_SESSION['employee_id']);
    $_SESSION['patient_id'] = (int) $patient['id'];
    return true;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool) $params['secure'], (bool) $params['httponly']);
    }
    session_destroy();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void
{
    $sent = (string) ($_POST['csrf'] ?? '');
    if (!hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Invalid session token. Refresh the page and try again.');
    }
}

function h(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
