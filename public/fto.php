<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = require_login();
$employeeId = (int) $user['id'];
$isFto = employee_is_fto($user);
$flash = '';
$error = '';
$tracks = fto_tracks();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');

    try {
        reject_view_only_write($user);
        if ($action === 'apply') {
            $track = (string) ($_POST['track'] ?? '');
            $statement = trim((string) ($_POST['statement'] ?? ''));

            if (!isset($tracks[$track])) {
                throw new RuntimeException('Choose a training track or certification.');
            }
            if (mb_strlen($statement) < 20) {
                throw new RuntimeException('Write at least 20 characters explaining why you are applying.');
            }
            if (employee_has_certification($user, $track)) {
                throw new RuntimeException('You already hold that certification.');
            }
            if (fto_active_application($employeeId, $track)) {
                throw new RuntimeException('You already have an application on file for that track.');
            }

            store_update('fto.json', static function (array $applications) use ($employeeId, $track, $statement): array {
                $applications[] = [
                    'id' => 'app_' . bin2hex(random_bytes(6)),
                    'employee_id' => $employeeId,
                    'track' => $track,
                    'statement' => $statement,
                    'submitted_at' => (new DateTimeImmutable('now'))->format('Y-m-d\TH:i:s'),
                    'status' => 'in_training',
                    'signoffs' => [],
                ];
                return $applications;
            });
            $flash = 'Application submitted. You are now listed for FTO sign-off.';
        }
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    }
}

$myApplications = array_values(array_filter(
    fto_applications_for_employee($employeeId),
    static fn(array $application): bool => ($application['status'] ?? '') !== 'withdrawn'
));
$board = array_values(array_filter(
    fto_applications(),
    static fn(array $application): bool => ($application['status'] ?? '') !== 'withdrawn'
));
usort($board, static fn(array $a, array $b): int => strcmp((string) ($b['submitted_at'] ?? ''), (string) ($a['submitted_at'] ?? '')));

render_header('FTO', 'fto', $user);
?>
<section class="page-hero">
  <div class="wrap">
    <p class="eyebrow">Field training</p>
    <h1>FTO applications and sign-off</h1>
    <p class="lead">Apply for FTO, Surgeon, Psych, Mountain Rescue, Dive Certification, or Flight Certification. After you submit, a current FTO signs off each required demonstration.</p>
  </div>
</section>

<section class="section">
  <div class="wrap fto-top">
    <?php if (employee_can_edit_portal($user)): ?>
    <form class="panel form" method="post">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="action" value="apply">
      <h2>Submit an application</h2>
      <?php if ($flash): ?><p class="form-status"><?= h($flash) ?></p><?php endif; ?>
      <?php if ($error): ?><p class="form-status error"><?= h($error) ?></p><?php endif; ?>
      <label>Track
        <select name="track" required>
          <option value="">Select a track or certification</option>
          <?php foreach ($tracks as $key => $label): ?>
            <option value="<?= h($key) ?>"><?= h($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Why are you applying?
        <textarea name="statement" required minlength="20" placeholder="Describe your experience and why you want this track."></textarea>
      </label>
      <button class="btn btn-primary" type="submit">Submit application</button>
    </form>
    <?php else: ?>
    <div class="panel">
      <h2>View only</h2>
      <p class="muted">Medical Board can review FTO applications and checklists. Applications and sign-offs stay with SAMC staff.</p>
      <?php if ($flash): ?><p class="form-status"><?= h($flash) ?></p><?php endif; ?>
      <?php if ($error): ?><p class="form-status error"><?= h($error) ?></p><?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="panel">
      <h2>Your training</h2>
      <?php if (!$myApplications): ?>
        <p class="muted">You have not submitted an application yet.</p>
      <?php else: ?>
        <div class="training-list">
          <?php foreach ($myApplications as $application): ?>
            <?php $progress = fto_progress($application); ?>
            <article class="training-card">
              <div class="staff-top">
                <strong><?= h($tracks[$application['track']] ?? $application['track']) ?></strong>
                <span class="duty-pill <?= $progress['complete'] ? 'on' : 'off' ?>">
                  <?= $progress['complete'] ? 'Complete' : 'In training' ?>
                </span>
              </div>
              <p><?= h($progress['done']) ?> of <?= h($progress['total']) ?> sign-offs</p>
              <a class="btn btn-secondary" href="fto-trainee.php?id=<?= h($application['id']) ?>">View checklist</a>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="wrap">
    <div class="section-head">
      <div>
        <p class="eyebrow">Trainee board</p>
        <h2>Submitted applications</h2>
      </div>
      <p><?= $isFto ? 'You can open a trainee and sign off demonstrated items.' : 'Current FTOs sign off the required demonstrations.' ?></p>
    </div>

    <?php if (!$board): ?>
      <p class="empty-note">No applications have been submitted yet.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="punch-table">
          <thead>
            <tr>
              <th>Trainee</th>
              <th>Track</th>
              <th>Submitted</th>
              <th>Progress</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($board as $application): ?>
              <?php
                $trainee = employee_by_id((int) $application['employee_id']);
                $progress = fto_progress($application);
              ?>
              <tr>
                <td>
                  <strong><?= h($trainee['name'] ?? 'Unknown') ?></strong><br>
                  <span class="muted"><?= h($trainee ? employee_identifier($trainee) : '—') ?></span>
                </td>
                <td><?= h($tracks[$application['track']] ?? $application['track']) ?></td>
                <td><?= h(format_stamp($application['submitted_at'] ?? null)) ?></td>
                <td class="hours-cell"><?= h($progress['done'] . ' / ' . $progress['total']) ?></td>
                <td>
                  <span class="duty-pill <?= $progress['complete'] ? 'on' : 'off' ?>">
                    <?= $progress['complete'] ? 'Complete' : 'In training' ?>
                  </span>
                </td>
                <td>
                  <a class="btn btn-secondary edit-toggle" href="fto-trainee.php?id=<?= h($application['id']) ?>">
                    <?= $isFto ? 'Review' : 'View' ?>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php
render_footer();
