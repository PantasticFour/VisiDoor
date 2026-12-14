<?php
$p = "c_";
$hash = "change-log";
$f = tbl_get();
$cl = $crud->getChangeLogs($f, $p);
$ops = ["INSERT" => "Created", "UPDATE" => "Updated", "DELETE" => "Deleted"];
?>
<div class="content-panel change-log-section">

  <h2 class="panel-title">Change Log</h2>

  <!-- Change Log Filters (GET; keeps current sort) -->
  <form method="GET" action="?#<?= $hash ?>" class="row g-2 filter-row">
    <input type="hidden" name="<?= $p ?>sort" value="<?= h($cl["sort"]) ?>" />
    <input type="hidden" name="<?= $p ?>dir" value="<?= h($cl["dir"]) ?>" />

    <div class="col-12 col-sm-4 col-md-3">
      <input
        type="search"
        name="<?= $p ?>q"
        value="<?= h($f[$p . "q"] ?? "") ?>"
        class="form-control filter-control"
        placeholder="Search Activity"
        onsearch="this.form.submit()"
      />
    </div>

    <div class="col-12 col-sm-4 col-md-2">
      <input
        type="date"
        name="<?= $p ?>date"
        value="<?= h($f[$p . "date"] ?? "") ?>"
        class="form-control filter-control"
        onchange="this.form.submit()"
      />
    </div>

    <div class="col-12 col-sm-4 col-md-3">
      <select name="<?= $p ?>op" class="form-select filter-control" onchange="this.form.submit()">
        <option value="">All Activity Types</option>
        <?php foreach ($ops as $val => $label): ?>
        <option value="<?= $val ?>" <?= ($f[$p . "op"] ?? "") === $val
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
          <?= tbl_th("Date & Time", "changed_at", $cl, $p, $hash) ?>
          <?= tbl_th("Table", "table_name", $cl, $p, $hash) ?>
          <?= tbl_th("Activity", "operation", $cl, $p, $hash) ?>
          <th>User</th>
          <?= tbl_th("Description", "action", $cl, $p, $hash) ?>
        </tr>
      </thead>

      <tbody>
        <?php foreach ($cl["rows"] as $log): ?>
        <?php preg_match('/^\[by (.*?)\] (.*)$/s', $log["action"], $m); ?>
        <tr>
          <td><?= h(
            (new DateTime($log["changed_at"]))->format("F j, Y - g:i A"),
          ) ?></td>
          <td><?= h($log["table_name"]) ?></td>
          <td><?= h($ops[$log["operation"]] ?? $log["operation"]) ?></td>
          <td><?= h($m[1] ?? "—") ?></td>
          <td class="text-break"><?= h($m[2] ?? $log["action"]) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$cl["rows"]): ?>
        <tr><td colspan="5" class="text-center text-muted">No records found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?= tbl_pager($cl, $p, $hash, "changes") ?>
</div>
