<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = require_login();
$isFto = employee_is_fto($user);
$applicationId = (string) ($_GET['id'] ?? '');
$application = fto_application_by_id($applicationId);
$canViewSignoff = employee_can_view_fto_signoff($user);
$isOwner = $application !== null && (int) ($application['employee_id'] ?? 0) === (int) $user['id'];

if ($application === null || ($application['status'] ?? '') === 'withdrawn') {
    header('Location: ' . ($canViewSignoff ? 'fto.php' : 'cert-request.php'));
    exit;
}
if (!$isOwner && !$canViewSignoff) {
    header('Location: cert-request.php');
    exit;
}

$flash = '';
$error = '';
$tracks = fto_tracks();
$checklist = fto_checklist((string) $application['track']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');

    try {
        reject_view_only_write($user);
        if ($action !== 'signoff') {
            throw new RuntimeException('Unknown action.');
        }
        if (!$isFto) {
            throw new RuntimeException('Only a current FTO can sign off training items.');
        }
        if ((int) $application['employee_id'] === (int) $user['id']) {
            throw new RuntimeException('You cannot sign off your own application.');
        }

        $item = (string) ($_POST['item'] ?? '');
        $note = trim((string) ($_POST['note'] ?? ''));
        if (!isset($checklist[$item])) {
            throw new RuntimeException('That checklist item was not found.');
        }

        store_update('fto.json', static function (array $applications) use ($applicationId, $item, $note, $user, $checklist): array {
            foreach ($applications as &$entry) {
                if (($entry['id'] ?? '') !== $applicationId) {
                    continue;
                }
                $entry['signoffs'][$item] = [
                    'signed_by' => (int) $user['id'],
                    'signed_at' => (new DateTimeImmutable('now'))->format('Y-m-d\TH:i:s'),
                    'note' => $note,
                ];
                $progress = fto_progress($entry);
                $entry['status'] = $progress['complete'] ? 'complete' : 'in_training';
                if ($progress['complete']) {
                    store_update('employees.json', static function (array $employees) use ($entry): array {
                        foreach ($employees as &$employee) {
                            if ((int) $employee['id'] !== (int) $entry['employee_id']) {
                                continue;
                            }
                            $track = (string) ($entry['track'] ?? '');
                            $certs = $employee['certs'] ?? [];
                            if ($track !== '' && !in_array($track, $certs, true)) {
                                $certs[] = $track;
                            }
                            $employee['certs'] = array_values($certs);
                            if ($track === 'fto') {
                                $employee['is_fto'] = true;
                            }
                        }
                        unset($employee);
                        return $employees;
                    });
                }
            }
            unset($entry);
            return $applications;
        });

        $application = fto_application_by_id($applicationId) ?? $application;
        $flash = 'Sign-off recorded.';
        $traineeLog = employee_by_id((int) $application['employee_id']);
        audit_log('FTO sign-off', 'Signed off ' . (string) ($checklist[$item] ?? $item) . ' for ' . audit_staff_label($traineeLog) . '.');
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    }
}

$trainee = employee_by_id((int) $application['employee_id']);
$progress = fto_progress($application);
$signoffs = $application['signoffs'] ?? [];

render_header('Training checklist', $canViewSignoff ? 'fto' : 'cert-request', $user);
?>
<section class="page-hero">
  <div class="wrap">
    <p class="eyebrow"><?= h($tracks[$application['track']] ?? 'Training') ?> track</p>
    <h1><?= h($trainee['name'] ?? 'Trainee') ?></h1>
    <p class="lead">
      <?= h($trainee ? employee_identifier($trainee) : '—') ?><?php $traineeTitle = $trainee ? employee_roster_title($trainee) : ''; ?><?= $traineeTitle !== '' ? ' · ' . h($traineeTitle) : '' ?> ·
      <?= h($progress['done']) ?> of <?= h($progress['total']) ?> demonstrations signed off
    </p>
    <p><a href="<?= $canViewSignoff ? 'fto.php' : 'cert-request.php' ?>"><?= $canViewSignoff ? 'Back to FTO board' : 'Back to Cert Request' ?></a></p>
  </div>
</section>

<section class="section">
  <div class="wrap split-fto">
    <div class="panel">
      <h2>Application</h2>
      <p class="muted">Submitted <?= h(format_stamp($application['submitted_at'] ?? null)) ?></p>
      <p><?= h($application['statement'] ?? '') ?></p>
      <?php if ($flash): ?><p class="form-status"><?= h($flash) ?></p><?php endif; ?>
      <?php if ($error): ?><p class="form-status error"><?= h($error) ?></p><?php endif; ?>
      <?php if (!$isFto): ?>
        <p class="notice">Only a current FTO can sign off these items.</p>
      <?php elseif ((int) $application['employee_id'] === (int) $user['id']): ?>
        <p class="notice">A different FTO must sign off your own training.</p>
      <?php endif; ?>
    </div>

    <div class="checklist">
      <?php foreach ($checklist as $key => $label): ?>
        <?php
          $signed = $signoffs[$key] ?? null;
          $signer = $signed ? employee_by_id((int) $signed['signed_by']) : null;
        ?>
        <article class="check-card <?= $signed ? 'done' : '' ?>">
          <div class="staff-top">
            <h3><?= h($label) ?></h3>
            <span class="duty-pill <?= $signed ? 'on' : 'off' ?>"><?= $signed ? 'Signed off' : 'Pending' ?></span>
          </div>
          <?php if ($signed): ?>
            <p>Signed by <?= h($signer['name'] ?? 'FTO') ?> on <?= h(format_stamp($signed['signed_at'] ?? null)) ?></p>
            <?php if (!empty($signed['note'])): ?>
              <p class="muted"><?= h($signed['note']) ?></p>
            <?php endif; ?>
          <?php elseif ($isFto && (int) $application['employee_id'] !== (int) $user['id']): ?>
            <form method="post" class="form">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="action" value="signoff">
              <input type="hidden" name="item" value="<?= h($key) ?>">
              <label>Sign-off note
                <input type="text" name="note" placeholder="Optional note about the demonstration">
              </label>
              <button class="btn btn-primary" type="submit">Sign off</button>
            </form>
          <?php else: ?>
            <p class="muted">Waiting for an FTO to observe and sign off.</p>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php
render_footer();
