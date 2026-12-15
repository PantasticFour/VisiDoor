<?php
session_start();

if (empty($_SESSION["admin_user"])) {
  header("Location: ../index.php");
  exit();
}

require_once "../../config.php";
$page = "Admin Dashboard";

require_once INCLUDES_DIR . "/db/db.php";
require_once INCLUDES_DIR . "/db/crud-manager.php";
require_once INCLUDES_DIR . "/table-helpers.php";

$pdo = $pdo ?? "";
$crud = new CrudManager($pdo);
$pdo->prepare("SELECT set_config('app.username', ?, false)")
    ->execute([$_SESSION["admin_user"]["username"]]);

$currentUser = $_SESSION["admin_user"];
$isPost = $_SERVER["REQUEST_METHOD"] === "POST";
$action = $_POST["action"] ?? "";

// --- Export this month's visitor log as CSV (opens in Excel) --------------
if (($_GET["export"] ?? "") === "visitors") {
  $monthly = $crud->getMonthlyVisitors();

  header("Content-Type: text/csv; charset=utf-8");
  header("Content-Disposition: attachment; filename=\"visitor-log-{$monthly["month"]}.csv\"");
  echo "\xEF\xBB\xBF"; // BOM so Excel reads UTF-8

  $output = fopen("php://output", "w");
  // Explicit escape argument: PHP 8.4 notices would corrupt the file.
  $writeRow = fn(array $row) => fputcsv($output, $row, ",", '"', "");
  // Visitors type these names, so stop Excel running "=..." cells as formulas.
  $neutralizeFormula = fn($cell) => preg_match('/^[=+\-@\t\r]/', (string) $cell)
    ? "'" . $cell
    : $cell;

  $writeRow(["Visitor Log", $monthly["month"]]);
  $writeRow(["Total visits this month", count($monthly["rows"])]);
  $writeRow([]);
  $writeRow(["Name", "Program", "Section", "Reason for Visit", "Time In"]);
  foreach ($monthly["rows"] as $visit) {
    $writeRow(array_map($neutralizeFormula, array_values($visit)));
  }
  exit();
}

// --- Create account -------------------------------------------------------
$accountSuccess = null;
$accountError = null;

if ($isPost && $action === "create_account") {
  try {
    $crud->createAccount(
      trim($_POST["username"] ?? ""),
      trim($_POST["email"] ?? ""),
      $_POST["password"] ?? "",
    );
    $accountSuccess = "Account created.";
  } catch (Throwable $e) {
    $accountError = $e->getMessage();
  }
}

// --- Edit / delete account ------------------------------------------------
$manageSuccess = null;
$manageError = null;

if ($isPost && in_array($action, ["update_account", "delete_account"], true)) {
  $accountId = (int) ($_POST["account_id"] ?? 0);
  $isOwnAccount = $accountId === $currentUser["account_id"];

  try {
    if ($action === "update_account") {
      $newUsername = trim($_POST["username"] ?? "");
      $crud->updateAccount(
        $accountId,
        $_POST["current_password"] ?? "",
        $newUsername,
        trim($_POST["email"] ?? ""),
        $_POST["new_password"] ?? "",
        $_POST["confirm_password"] ?? "",
      );
      if ($isOwnAccount) {
        $_SESSION["admin_user"]["username"] = $newUsername;
      }
      $manageSuccess = "Account updated.";
    } else {
      if ($isOwnAccount) {
        throw new InvalidArgumentException(
          "You can't delete the account you're logged in with.",
        );
      }
      $crud->deleteAccount($accountId, $_POST["current_password"] ?? "");
      $manageSuccess = "Account deleted.";
    }
  } catch (InvalidArgumentException $e) {
    $manageError = $e->getMessage();
  } catch (Throwable $e) {
    $manageError = "Could not update accounts.";
  }
}
$accounts = $crud->getAccounts();

// --- Academic years -------------------------------------------------------
$yearSuccess = null;
$yearError = null;

if ($isPost && in_array($action, ["set_year", "add_year"], true)) {
  try {
    if ($action === "set_year") {
      $crud->setCurrentAcademicYear((int) ($_POST["academic_year_id"] ?? 0));
      $yearSuccess = "Current academic year updated.";
    } else {
      $crud->addAcademicYear(trim($_POST["academic_year"] ?? ""));
      $yearSuccess = "Academic year added.";
    }
  } catch (InvalidArgumentException $e) {
    $yearError = $e->getMessage();
  } catch (Throwable $e) {
    $yearError = "Could not update academic years.";
  }
}

$adminName = $_SESSION["admin_user"]["username"];
?>

<!doctype html>
<html lang="en">
  <head>
    <?php include INCLUDES_DIR . "/layout/head.php"; ?>
    <link rel="stylesheet" href="<?= ASSETS_DIR ?>/css/admin.css" />
    <link rel="stylesheet" href="<?= FA_CSS ?>" />
  </head>

  <body>
    <?php include INCLUDES_DIR . "/layout/navbar.php"; ?>

    <div class="container-fluid dashboard-container">
      <div class="welcome-section">
        <h1>Welcome <?= escapeHtml($adminName) ?></h1>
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

        <li class="nav-item" role="presentation">
          <button
            class="nav-link"
            id="create-account-tab"
            data-bs-toggle="tab"
            data-bs-target="#create-account"
            type="button"
            role="tab"
            aria-controls="create-account"
            aria-selected="false"
          >
            Create Account
          </button>
        </li>

        <li class="nav-item" role="presentation">
          <button
            class="nav-link"
            id="manage-accounts-tab"
            data-bs-toggle="tab"
            data-bs-target="#manage-accounts"
            type="button"
            role="tab"
            aria-controls="manage-accounts"
            aria-selected="false"
          >
            Manage Accounts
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

        <!-- CREATE ACCOUNT TAB -->
        <div
          class="tab-pane fade"
          id="create-account"
          role="tabpanel"
          aria-labelledby="create-account-tab"
          tabindex="0"
        >
          <?php include INCLUDES_DIR . "/tab-contents/create-account.php"; ?>
        </div>

        <!-- MANAGE ACCOUNTS TAB -->
        <div
          class="tab-pane fade"
          id="manage-accounts"
          role="tabpanel"
          aria-labelledby="manage-accounts-tab"
          tabindex="0"
        >
          <?php include INCLUDES_DIR . "/tab-contents/manage-accounts.php"; ?>
        </div>

      </div>
    </div>

    <script src="<?= BS_JS ?>" ></script>
    <script>
      // Reopen the tab named in the URL hash (sort/filter/page links carry it).
      const tab = [...document.querySelectorAll("[data-bs-target]")].find(
        (b) => b.dataset.bsTarget === location.hash,
      );
      if (tab) bootstrap.Tab.getOrCreateInstance(tab).show();
    </script>
  </body>
</html>
