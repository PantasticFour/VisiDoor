<?php
// TODO: session thingie

require_once "../../config.php";
$page = "Admin Dashboard";

require_once INCLUDES_DIR . "/db/db.php";
require_once INCLUDES_DIR . "/db/crud-manager.php";

$pdo = $pdo ?? "";
$crud = new CrudManager($pdo);

// FIXME: name after login system is working
$name = "bob";
?>

<!doctype html>
<html lang="en">
  <head>
    <?php include INCLUDES_DIR . "/layout/head.php"; ?>
    <link rel="stylesheet" href="<?= ASSETS_DIR ?>/css/admin.css" />
  </head>

  <body>
    <?php include INCLUDES_DIR . "/layout/navbar.php"; ?>

    <div class="container-fluid dashboard-container">
      <div class="welcome-section">
        <!--FIXME: name after login system is working-->
        <h1>Welcome <?= $name ?></h1>
      </div>

      <!-- Dashboard Navigation Tabs -->
      <ul class="nav nav-tabs dashboard-tabs mb-4" id="dashboardTabs" role="tablist">

        <li class="nav-item" role="presentation">
          <button
            class="nav-link active"
            id="overview-tab"
            data-bs-toggle="tab"
            data-bs-target="#overview"
            type="button"
            role="tab"
            aria-controls="overview"
            aria-selected="true"
          >
            Overview
          </button>
        </li>

        <li class="nav-item" role="presentation">
          <button
            class="nav-link"
            id="visitor-logs-tab"
            data-bs-toggle="tab"
            data-bs-target="#visitor-logs"
            type="button"
            role="tab"
            aria-controls="visitor-logs"
            aria-selected="false"
          >
            Visitor Logs
          </button>
        </li>

        <li class="nav-item" role="presentation">
          <button
            class="nav-link"
            id="change-log-tab"
            data-bs-toggle="tab"
            data-bs-target="#change-log"
            type="button"
            role="tab"
            aria-controls="change-log"
            aria-selected="false"
          >
            Change Log
          </button>
        </li>
      </ul>

        <div class="tab-content" id="dashboardTabsContent">

        <!-- OVERVIEW TAB -->
        <div
          class="tab-pane fade show active"
          id="overview"
          role="tabpanel"
          aria-labelledby="overview-tab"
          tabindex="0"
        >
          <?php include INCLUDES_DIR . "/tab-contents/overview.php"; ?>
        </div>

        <!-- VISITOR LOGS TAB -->
        <div
          class="tab-pane fade"
          id="visitor-logs"
          role="tabpanel"
          aria-labelledby="visitor-logs-tab"
          tabindex="0"
        >
          <?php include INCLUDES_DIR . "/tab-contents/visitor-logs.php"; ?>
        </div>

        <!-- CHANGE LOGS TAB -->
        <div
          class="tab-pane fade"
          id="change-log"
          role="tabpanel"
          aria-labelledby="change-log-tab"
          tabindex="0"
        >
          <?php include INCLUDES_DIR . "/tab-contents/change-logs.php"; ?>
        </div>
      </div>
    </div>

    <script src="<?= BS_JS ?>" ></script>
  </body>
</html>
