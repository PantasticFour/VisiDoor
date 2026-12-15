<?php
$prefix = "v_";
$hash = "visitor-logs";
$filters = tbl_get();
$visitorLogs = $crud->getRecentVisitors($filters, $prefix);
?>
<div class="content-panel visitor-logs-section">

  <div class="d-flex justify-content-between align-items-center">
    <h2 class="panel-title">Visitor Logs</h2>
    <a class="btn btn-outline-secondary btn-sm" href="?export=visitors">
      <i class="fa-solid fa-file-excel"></i> Export this month
    </a>
  </div>

  <!-- Filters (GET; keeps current sort) -->
  <form method="GET" action="?#<?= $hash ?>" class="row g-2 filter-row">
    <input type="hidden" name="<?= $prefix ?>sort" value="<?= escapeHtml($visitorLogs["sort"]) ?>" />
    <input type="hidden" name="<?= $prefix ?>dir" value="<?= escapeHtml($visitorLogs["dir"]) ?>" />

    <div class="col-12 col-sm-4 col-md-3">
      <input
        type="search"
        name="<?= $prefix ?>q"
        value="<?= escapeHtml($filters[$prefix . "q"] ?? "") ?>"
        class="form-control filter-control"
        placeholder="Search Name"
        onsearch="this.form.submit()"
      />
    </div>

    <div class="col-12 col-sm-4 col-md-2">
      <input
        type="date"
        name="<?= $prefix ?>date"
        value="<?= escapeHtml($filters[$prefix . "date"] ?? "") ?>"
        class="form-control filter-control"
        onchange="this.form.submit()"
      />
    </div>

    <?php foreach (["program" => "All Programs", "section" => "All Sections", "purpose" => "All Purposes"] as $column => $allLabel): ?>
    <div class="col-6 col-sm-4 col-md-2">
      <select name="<?= $prefix . $column ?>" class="form-select filter-control" onchange="this.form.submit()">
        <option value=""><?= $allLabel ?></option>
        <?php foreach ($crud->getVisitorOptions($column) as $option): ?>
          <option value="<?= escapeHtml($option) ?>" <?= ($filters[$prefix . $column] ?? "") === $option ? "selected" : "" ?>><?= escapeHtml($option) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php endforeach; ?>
  </form>

  <!-- Visitor Table -->
  <div class="table-responsive">
    <table class="table table-bordered visitor-table mb-0">
      <thead>
        <tr>
          <?= tbl_th("Name", "full_name", $visitorLogs, $prefix, $hash) ?>
          <?= tbl_th("Program", "program", $visitorLogs, $prefix, $hash) ?>
          <?= tbl_th("Section", "section", $visitorLogs, $prefix, $hash) ?>
          <?= tbl_th("Reason for Visit", "purpose", $visitorLogs, $prefix, $hash) ?>
          <?= tbl_th("Time In", "time_in", $visitorLogs, $prefix, $hash) ?>
        </tr>
      </thead>

      <tbody>
        <?php foreach ($visitorLogs["rows"] as $visitor): ?>
        <tr>
          <td><?= escapeHtml($visitor["full_name"]) ?></td>
          <td><?= escapeHtml($visitor["program"]) ?></td>
          <td><?= escapeHtml($visitor["section"]) ?></td>
          <td><?= escapeHtml($visitor["purpose"]) ?></td>
          <td><?= escapeHtml($visitor["time_in"]) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$visitorLogs["rows"]): ?>
        <tr><td colspan="5" class="text-center text-muted">No records found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?= tbl_pager($visitorLogs, $prefix, $hash, "visitors") ?>
</div>
