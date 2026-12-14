<?php
$metrics = $crud->getMetrics();
$totalVisitors = (int) $metrics["total_visitors"];
$totalUniqueVisitors = (int) $metrics["total_unique_visitors"];
$monthlyVisits = (int) $metrics["monthly_visits"];
?>

<!-- Statistics Cards -->
<div class="row g-3 summary-section">
  <div class="col-6 col-lg-3">
    <div class="summary-card">
      <h2>Total Visitors</h2>
      <p><?= $totalVisitors ?></p>
    </div>
  </div>

  <div class="col-6 col-lg-3">
    <div class="summary-card">
      <h2>Total Unique Visitors</h2>
      <p><?= $totalUniqueVisitors ?></p>
    </div>
  </div>

  <div class="col-6 col-lg-3">
    <div class="summary-card">
      <h2>Monthly Visits</h2>
      <p><?= $monthlyVisits ?></p>
    </div>
  </div>

  <div class="col-6 col-lg-3">
    <div class="summary-card">
      <h2>Satisfaction Rate</h2>
      <p>0%</p>
    </div>
  </div>
</div>

<!-- Dashboard Charts Static Codes for Placeholder Display -->
<div class="row g-4 chart-section">
  <!-- Monthly Visits -->
  <div class="col-12 col-md-6">
    <div class="content-panel chart-panel">
      <h2 class="panel-title">Monthly Visits</h2>

      <div class="chart-container">
        <!-- Static SVG Line Chart -->
        <svg
          viewBox="0 0 400 220"
          class="line-chart"
          preserveAspectRatio="none"
          xmlns="http://www.w3.org/2000/svg"
        >
          <polyline
            points="0,190 70,115 155,165 250,55 315,105 400,75"
            fill="none"
            stroke="#555555"
            stroke-width="1.5"
          />
        </svg>
      </div>
    </div>
  </div>

  <!-- Monthly Satisfaction -->
  <div class="col-12 col-md-6">
    <div class="content-panel chart-panel">
      <h2 class="panel-title">Monthly Satisfaction</h2>

      <div class="chart-container satisfaction-chart">
        <!-- Static Chart Placeholder -->
        <div class="satisfaction-placeholder"></div>
      </div>
    </div>
  </div>
</div>
