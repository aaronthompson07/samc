<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = require_fto_signoff_view();
$isFto = employee_is_fto($user);
$tracks = fto_tracks();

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
    <h1>FTO sign-off</h1>
    <p class="lead">Review submitted certification requests and sign off each required demonstration.</p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section-head">
      <div>
        <p class="eyebrow">Trainee board</p>
        <h2>Submitted requests</h2>
      </div>
      <p><?= $isFto ? 'You can open a trainee and sign off demonstrated items.' : 'Medical Board can review requests and checklists. Sign-offs stay with current FTOs.' ?></p>
    </div>

    <?php if (!$board): ?>
      <p class="empty-note">No certification requests have been submitted yet.</p>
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
