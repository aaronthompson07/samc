<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';

if (!app_config_is_local()) {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$employee = employee_by_id(1);
if ($employee === null || empty($employee['active']) || !employee_is_high_command($employee)) {
    $employee = null;
    foreach (employees_all() as $row) {
        if (!empty($row['active']) && employee_is_high_command($row)) {
            $employee = $row;
            break;
        }
    }
}

if ($employee === null) {
    header('Location: index.php?error=' . rawurlencode('No active Department Head account is available for the local demo.'));
    exit;
}

session_regenerate_id(true);
unset($_SESSION['patient_id'], $_SESSION['staff_google']);
$_SESSION['employee_id'] = (int) $employee['id'];

header('Location: dashboard.php');
exit;
