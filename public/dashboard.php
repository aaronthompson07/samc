<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = require_login();
$open = open_punch((int) $user['id']);
$month = (new DateTimeImmutable('now'))->format('Y-m');
$previousMonth = previous_month_key($month);
$previousWinners = eom_results_for_month($previousMonth);
$monthEntries = array_filter(
    timeclock_for_employee((int) $user['id']),
    static fn(array $entry): bool => str_starts_with((string) $entry['clock_in'], $month)
);
$monthHours = 0.0;
foreach ($monthEntries as $entry) {
    $monthHours += hours_between($entry['clock_in'] ?? null, $entry['clock_out'] ?? null);
}

render_header('Home', 'dashboard', $user);
?>
<section class="page-hero">
  <div class="wrap">
    <p class="eyebrow">Staff home</p>
    <h1>Welcome back, <?= h(explode(' ', $user['name'])[0]) ?></h1>
    <p class="lead">Internal tools for Central Hospital staff. More sections can be added here as the portal grows.</p>
  </div>
</section>

<section class="section">
  <div class="wrap dash-grid">
    <a class="dash-card" href="roster.php">
      <span class="icon-badge">01</span>
      <h2>Staff Roster</h2>
      <p>High Command, Attending MD, Fellow MD, Resident MD, and every clinical group.</p>
    </a>
    <a class="dash-card" href="sops.php">
      <span class="icon-badge pink">02</span>
      <h2>SOPs</h2>
      <p>The operations book. Flip through each section like a bound manual.</p>
    </a>
    <a class="dash-card" href="timeclock.php">
      <span class="icon-badge">03</span>
      <h2>Timeclock</h2>
      <p>Clock in and out, review the month, and correct punches with a reason.</p>
    </a>
    <a class="dash-card" href="calendar.php">
      <span class="icon-badge pink">04</span>
      <h2>Calendar</h2>
      <p>See hospital events and meetings for the month.</p>
    </a>
    <a class="dash-card" href="meetings.php">
      <span class="icon-badge">05</span>
      <h2>Meeting notes</h2>
      <p>Read the notes from SAMC monthly meetings.</p>
    </a>
    <a class="dash-card" href="vote.php">
      <span class="icon-badge pink">06</span>
      <h2>Employee of the Month</h2>
      <p>Vote once this month. The previous month’s winner is posted here.</p>
    </a>
    <a class="dash-card" href="fto.php">
      <span class="icon-badge">07</span>
      <h2>FTO</h2>
      <p>Apply for specialty tracks and certifications, then complete FTO sign-offs.</p>
    </a>
    <a class="dash-card" href="reports.php">
      <span class="icon-badge pink">08</span>
      <h2>Reports</h2>
      <p>Paste a report and have Gemini fix spelling, grammar, and clarity.</p>
    </a>
    <?php if (employee_can_view_psych($user)): ?>
      <a class="dash-card" href="psych.php">
        <span class="icon-badge">09</span>
        <h2>Psych</h2>
        <p><?= employee_is_medical_board($user) ? 'View every psych chart, note, condition, and appointment.' : 'See your patients, write notes, record conditions, and manage appointments.' ?></p>
      </a>
    <?php endif; ?>
    <?php if (employee_can_view_admin($user)): ?>
      <a class="dash-card" href="admin.php">
        <span class="icon-badge pink">10</span>
        <h2>Admin</h2>
        <p><?= employee_is_medical_board($user) ? 'View track tasks, hours, certifications, roster notes, meeting notes, SOPs, and Reports AI status.' : 'Edit track tasks, run hours reports, manage certifications, update the roster, post meeting notes, and edit SOPs and the Gemini key.' ?></p>
      </a>
    <?php endif; ?>
  </div>
  <?php if ($previousWinners): ?>
    <div class="wrap eom-banner">
      <p class="eyebrow"><?= h(format_month_label($previousMonth)) ?> Employee of the Month</p>
      <h2>
        <?php foreach ($previousWinners as $index => $winner): ?>
          <?= $index > 0 ? ' and ' : '' ?><?= h((string) $winner['name']) ?><?= $winner['callsign'] !== '' ? ' · ' . h((string) $winner['callsign']) : '' ?>
        <?php endforeach; ?>
      </h2>
      <p><a href="vote.php">See the vote page</a></p>
    </div>
  <?php endif; ?>
  <div class="wrap stat-row">
    <div class="stat"><strong><?= $open ? 'On duty' : 'Off duty' ?></strong><span>Current status</span></div>
    <div class="stat"><strong><?= h(number_format($monthHours, 2)) ?></strong><span>Hours this month</span></div>
    <div class="stat"><strong><?= count($monthEntries) ?></strong><span>Punches this month</span></div>
    <div class="stat"><strong><?= h($user['callsign']) ?></strong><span>Assigned callsign</span></div>
  </div>
</section>
<?php
render_footer();
