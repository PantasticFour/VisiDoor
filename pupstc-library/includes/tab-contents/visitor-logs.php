<?php
$p = "v_";
$hash = "visitor-logs";
$f = tbl_get();
$vl = $crud->getRecentVisitors($f, $p);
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
    <input type="hidden" name="<?= $p ?>sort" value="<?= h($vl["sort"]) ?>" />
    <input type="hidden" name="<?= $p ?>dir" value="<?= h($vl["dir"]) ?>" />

    <div class="col-12 col-sm-4 col-md-3">
      <input
        type="search"
        name="<?= $p ?>q"
        value="<?= h($f[$p . "q"] ?? "") ?>"
        class="form-control filter-control"
        placeholder="Search Name"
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

    <?php foreach (["program" => "All Programs", "section" => "All Sections", "purpose" => "All Purposes"] as $col => $all): ?>
    <div class="col-6 col-sm-4 col-md-2">
      <select name="<?= $p . $col ?>" class="form-select filter-control" onchange="this.form.submit()">
        <option value=""><?= $all ?></option>
        <?php foreach ($crud->getVisitorOptions($col) as $opt): ?>
          <option value="<?= h($opt) ?>" <?= ($f[$p . $col] ?? "") === $opt ? "selected" : "" ?>><?= h($opt) ?></option>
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
          <?= tbl_th("Name", "full_name", $vl, $p, $hash) ?>
          <?= tbl_th("Program", "program", $vl, $p, $hash) ?>
          <?= tbl_th("Section", "section", $vl, $p, $hash) ?>
          <?= tbl_th("Reason for Visit", "purpose", $vl, $p, $hash) ?>
          <?= tbl_th("Time In", "time_in", $vl, $p, $hash) ?>
        </tr>
      </thead>

      <tbody>
        <?php foreach ($vl["rows"] as $visitor): ?>
        <tr>
          <td><?= h($visitor["full_name"]) ?></td>
          <td><?= h($visitor["program"]) ?></td>
          <td><?= h($visitor["section"]) ?></td>
          <td><?= h($visitor["purpose"]) ?></td>
          <td><?= h($visitor["time_in"]) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$vl["rows"]): ?>
        <tr><td colspan="5" class="text-center text-muted">No records found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?= tbl_pager($vl, $p, $hash, "visitors") ?>
</div>
