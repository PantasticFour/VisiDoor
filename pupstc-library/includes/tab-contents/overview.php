<?php
$metrics = $crud->getMetrics();
$totalVisitors = (int) $metrics["total_visitors"];
$totalUniqueVisitors = (int) $metrics["total_unique_visitors"];
$monthlyVisits = (int) $metrics["monthly_visits"];
$academicYears = $crud->getAcademicYears();
?>

<!-- Statistics Cards -->
<div class="row g-3 summary-section">
  <div class="col-6 col-lg-4">
    <div class="summary-card">
      <h2>Total Visitors</h2>
      <p><?= $totalVisitors ?></p>
    </div>
  </div>

  <div class="col-6 col-lg-4">
    <div class="summary-card">
      <h2>Total Unique Visitors</h2>
      <p><?= $totalUniqueVisitors ?></p>
    </div>
  </div>

  <div class="col-6 col-lg-4">
    <div class="summary-card">
      <h2>Monthly Visits</h2>
      <p><?= $monthlyVisits ?></p>
    </div>
  </div>
</div>

<!-- Academic Year -->
<div class="content-panel academic-year-section">
  <h2 class="panel-title">Academic Year</h2>

  <?php if ($yearSuccess): ?>
  <div class="alert alert-success mt-2 mb-0 py-2"><?= escapeHtml($yearSuccess) ?></div>
  <?php endif; ?>
  <?php if ($yearError): ?>
  <div class="alert alert-danger mt-2 mb-0 py-2"><?= escapeHtml($yearError) ?></div>
  <?php endif; ?>

  <div class="table-responsive mt-3">
    <table class="table table-bordered visitor-table mb-0">
      <thead>
        <tr>
          <th>Academic Year</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($academicYears as $year): ?>
        <tr>
          <td><?= escapeHtml($year["academic_year"]) ?></td>
          <td><?= $year["is_current"] ? "Current" : "" ?></td>
          <td>
            <?php if (!$year["is_current"]): ?>
            <form
              method="POST"
              action=""
              class="m-0"
              onsubmit="return confirm('New visits will be logged under <?= escapeHtml($year["academic_year"]) ?>. Continue?')"
            >
              <input type="hidden" name="action" value="set_year" />
              <input type="hidden" name="academic_year_id" value="<?= (int) $year["academic_year_id"] ?>" />
              <button type="submit" class="year-btn">Set as current</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <form method="POST" action="" class="row g-2 filter-row mb-0">
    <input type="hidden" name="action" value="add_year" />
    <div class="col-12 col-sm-6 col-md-3">
      <input
        type="text"
        name="academic_year"
        class="form-control filter-control"
        placeholder="Add year (e.g. 2027-2028)"
        pattern="\d{4}-\d{4}"
        required
      />
    </div>
    <div class="col-12 col-sm-6 col-md-2">
      <button type="submit" class="year-btn w-100">Add</button>
    </div>
  </form>
</div>
