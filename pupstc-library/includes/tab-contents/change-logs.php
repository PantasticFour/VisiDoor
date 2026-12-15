<?php
$prefix = "c_";
$hash = "change-log";
$filters = tbl_get();
$changeLogs = $crud->getChangeLogs($filters, $prefix);
$operationLabels = ["INSERT" => "Created", "UPDATE" => "Updated", "DELETE" => "Deleted"];
?>
<div class="content-panel change-log-section">

  <h2 class="panel-title">Change Log</h2>

  <!-- Change Log Filters (GET; keeps current sort) -->
  <form method="GET" action="?#<?= $hash ?>" class="row g-2 filter-row">
    <input type="hidden" name="<?= $prefix ?>sort" value="<?= escapeHtml($changeLogs["sort"]) ?>" />
    <input type="hidden" name="<?= $prefix ?>dir" value="<?= escapeHtml($changeLogs["dir"]) ?>" />

    <div class="col-12 col-sm-4 col-md-3">
      <input
        type="search"
        name="<?= $prefix ?>q"
        value="<?= escapeHtml($filters[$prefix . "q"] ?? "") ?>"
        class="form-control filter-control"
        placeholder="Search Activity"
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

    <div class="col-12 col-sm-4 col-md-3">
      <select name="<?= $prefix ?>op" class="form-select filter-control" onchange="this.form.submit()">
        <option value="">All Activity Types</option>
        <?php foreach ($operationLabels as $operation => $label): ?>
        <option value="<?= $operation ?>" <?= ($filters[$prefix . "op"] ?? "") === $operation
  ? "selected"
  : "" ?>><?= $label ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </form>

  <!-- Change Log Table -->
  <div class="table-responsive">
    <table class="table table-bordered visitor-table mb-0">
      <thead>
        <tr>
          <?= tbl_th("Date & Time", "changed_at", $changeLogs, $prefix, $hash) ?>
          <?= tbl_th("Table", "table_name", $changeLogs, $prefix, $hash) ?>
          <?= tbl_th("Activity", "operation", $changeLogs, $prefix, $hash) ?>
          <th>User</th>
          <?= tbl_th("Description", "action", $changeLogs, $prefix, $hash) ?>
        </tr>
      </thead>

      <tbody>
        <?php foreach ($changeLogs["rows"] as $log): ?>
        <?php preg_match('/^\[by (.*?)\] (.*)$/s', $log["action"], $actionParts); ?>
        <tr>
          <td><?= escapeHtml(
            (new DateTime($log["changed_at"]))->format("F j, Y - g:i A"),
          ) ?></td>
          <td><?= escapeHtml($log["table_name"]) ?></td>
          <td><?= escapeHtml($operationLabels[$log["operation"]] ?? $log["operation"]) ?></td>
          <td><?= escapeHtml($actionParts[1] ?? "—") ?></td>
          <td class="text-break"><?= escapeHtml($actionParts[2] ?? $log["action"]) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$changeLogs["rows"]): ?>
        <tr><td colspan="5" class="text-center text-muted">No records found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?= tbl_pager($changeLogs, $prefix, $hash, "changes") ?>
</div>
