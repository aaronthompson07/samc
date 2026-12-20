<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (current_user()) {
    header('Location: dashboard.php');
    exit;
}

$identity = staff_google_identity();
if ($identity === null) {
    header('Location: index.php');
    exit;
}

$error = '';
$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $employee = claim_roster_employee((int) ($_POST['employee_id'] ?? 0), $identity);
        $_SESSION['employee_id'] = (int) $employee['id'];
        unset($_SESSION['staff_google']);
        header('Location: dashboard.php');
        exit;
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    }
}

$groups = roster_groups();
$unclaimed = unclaimed_roster_employees();
$user = unclaimed_staff_user($identity);
render_header('Claim roster', 'claim', $user);
?>
<section class="page-hero">
  <div class="wrap">
    <p class="eyebrow">Staff portal</p>
    <h1>Claim your roster spot</h1>
    <p class="lead">You are signed in as <?= h($identity['email']) ?>. Choose the unclaimed roster person that belongs to you. After you claim them, that callsign stays linked to this Google account.</p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <?php if ($flash): ?><p class="form-status"><?= h($flash) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="form-status error"><?= h($error) ?></p><?php endif; ?>

    <?php if (!$unclaimed): ?>
      <div class="panel">
        <p>There are no unclaimed roster spots right now. Ask High Command to add you to the roster, then come back and claim that person.</p>
      </div>
    <?php else: ?>
      <div class="claim-stack">
        <?php foreach ($groups as $key => $label): ?>
          <?php
            $members = array_values(array_filter(
                $unclaimed,
                static fn(array $employee): bool => ($employee['group'] ?? '') === $key
            ));
            if (!$members) {
                continue;
            }
          ?>
          <section class="panel">
            <h2><?= h($label) ?></h2>
            <div class="claim-grid">
              <?php foreach ($members as $employee): ?>
                <form method="post" class="claim-card">
                  <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                  <input type="hidden" name="employee_id" value="<?= h((string) $employee['id']) ?>">
                  <strong><?= h($employee['name']) ?></strong>
                  <span><?= h(employee_identifier($employee)) ?></span>
                  <?php $title = employee_roster_title($employee); ?>
                  <?php if ($title !== ''): ?>
                    <span><?= h($title) ?></span>
                  <?php endif; ?>
                  <button class="btn btn-primary" type="submit">Claim this person</button>
                </form>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php render_footer(); ?>
