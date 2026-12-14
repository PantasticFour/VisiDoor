<?php $recentVisitors = $crud->getRecentVisitors(); ?>
<div class="content-panel visitor-logs-section">

  <h2 class="panel-title">Visitor Logs</h2>

  <!-- Search Filters -->
  <div class="row g-2 filter-row">

    <div class="col-12 col-sm-4 col-md-3">
      <input
        type="search"
        class="form-control filter-control"
        placeholder="Search Name"
      />
    </div>

    <div class="col-12 col-sm-4 col-md-2">
      <input type="date" class="form-control filter-control" />
    </div>

    <div class="col-12 col-sm-4 col-md-2">
      <select class="form-select filter-control">
        <option selected disabled>Date & Time</option>
        <option>Newest First</option>
        <option>Oldest First</option>
      </select>
    </div>

  </div>

  <!-- Visitor Table -->
  <div class="table-responsive">
    <table class="table table-bordered visitor-table mb-0">
      <thead>
        <tr>
          <th>Name</th>
          <th>Program</th>
          <th>Section</th>
          <th>Reason for Visit</th>
          <th>Time In</th>
        </tr>
      </thead>

      <tbody>
        <?php foreach ($recentVisitors as $visitor): ?>
          <tr>
            <td><?= $visitor["full_name"] ?></td>
            <td><?= $visitor["program"] ?></td>
            <td><?= $visitor["section"] ?></td>
            <td><?= $visitor["purpose"] ?></td>
            <td><?= $visitor["time_in"] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination Placeholder -->
  <div class="table-footer">
    <span>Showing visitor records</span>

    <div class="pagination-controls">
      <button class="pagination-btn" type="button" disabled>
        &#9664;
      </button>

      <button class="pagination-btn" type="button" disabled>
        &#9654;
      </button>
    </div>
  </div>
</div>
