<?php
session_start();
require_once "../config.php";
$page = "Home";

require_once INCLUDES_DIR . "/db/db.php";
require_once INCLUDES_DIR . "/db/crud-manager.php";
require_once INCLUDES_DIR . "/table-helpers.php";

$pdo = $pdo ?? "";
$crud = new CrudManager($pdo);

// --- Student autofill lookup (fetch from the visitor form). Read-only. ----
if (isset($_GET["lookup_student"])) {
  header("Content-Type: application/json");
  $studentId = trim($_GET["lookup_student"]);
  if (!preg_match('/^[0-9]{4}-[0-9]{5}-ST-[01]$/', $studentId)) {
    http_response_code(422);
    exit(json_encode(["error" => "Use the format 2024-00001-ST-0."]));
  }
  try {
    exit(json_encode(["student" => $crud->findStudent($studentId)]));
  } catch (PDOException $e) {
    http_response_code(500);
    exit(json_encode(["error" => "Can't reach the server right now. Try again."]));
  }
}

$flashSuccess = null;
$flashError = null;
$loginError = null;

// --- Log a visitor ---------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["visitor_submit"])) {
  try {
    $crud->logVisitor(
      trim($_POST["student_id"] ?? ""),
      trim($_POST["first_name"] ?? ""),
      trim($_POST["last_name"] ?? ""),
      trim($_POST["abbr"] ?? ""),
      trim($_POST["year_section"] ?? ""),
      trim($_POST["purpose"] ?? ""),
      trim($_POST["middle_name"] ?? "") ?: null,
      trim($_POST["suffix"] ?? "") ?: null,
      trim($_POST["student_email"] ?? "") ?: null,
    );
    $flashSuccess = "Visitor logged.";
  } catch (InvalidArgumentException | PDOException $e) {
    $flashError = $e->getMessage();
  }
}

// --- Admin login -----------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["login_submit"])) {
  $loginUser = trim($_POST["username"] ?? "");
  $loginPassword = $_POST["password"] ?? "";
  try {
    $adminUser = $crud->login($loginUser, $loginPassword);
    if ($adminUser !== null) {
      session_regenerate_id(true);
      $_SESSION["admin_user"] = $adminUser;
      header("Location: pages/admin.php");
      exit();
    }
    // Generic on purpose: naming which field is wrong lets attackers guess usernames.
    $loginError = $loginUser === "" || $loginPassword === ""
      ? "Enter both username and password."
      : "Incorrect username or password. Check spelling and make sure Caps Lock is off.";
  } catch (PDOException $e) {
    $loginError = "Can't reach the server right now. Try again in a moment.";
  }
}

$visitors = $crud->getRecentVisitors(tbl_get());
?>

<!doctype html>
<html lang="en" data-bs-theme="light">
  <head>
    <?php include INCLUDES_DIR . "/layout/head.php"; ?>
    <link rel="stylesheet" href="<?= ASSETS_DIR ?>/css/style.css" />
    <link rel="stylesheet" href="<?= FA_CSS ?>" />
  </head>

  <body>
    <?php include INCLUDES_DIR . "/layout/navbar.php"; ?>

    <!--TODO: maybe use a json and loop over data here-->
    <div class="container-fluid px-4 px-md-5">
      <h1 class="page-title">Welcome to PUPSTC Library</h1>
      <div class="row justify-content-center g-4">
        <!-- Visitor registration -->
        <div
          class="col-12 col-md-6 col-lg-5"
          aria-labelledby="visitor-form-title"
        >
          <div class="content-panel">
            <h2 class="panel-title" id="visitor-form-title">
              Library Visitor Log
            </h2>

            <?php if ($flashSuccess): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
              <?= escapeHtml($flashSuccess) ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php endif; ?>

            <?php if ($flashError): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <?= escapeHtml($flashError) ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php endif; ?>

            <form id="visitorForm" method="POST" action="">
              <div class="mb-3">
                <label for="studentID" class="form-label">
                  Student Number <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                  <input
                    type="text"
                    class="form-control"
                    id="studentID"
                    name="student_id"
                    placeholder="2024-00001-ST-0"
                    required
                  />
                  <button type="button" class="btn btn-outline-secondary" id="lookupBtn">
                    Check
                  </button>
                </div>
                <div id="lookupMsg" class="form-text" role="status"></div>
              </div>

              <div class="row g-2">
                <div class="col-md-6">
                  <label for="firstName" class="form-label">
                    First Name <span class="text-danger">*</span>
                  </label>
                  <input
                    type="text"
                    class="form-control"
                    id="firstName"
                    name="first_name"
                    placeholder="First Name"
                    required>
                </div>

                <div class="col-md-6">
                  <label for="middleName" class="form-label">
                    Middle Name
                  </label>
                  <input
                    type="text"
                    class="form-control"
                    id="middleName"
                    name="middle_name"
                    placeholder="Middle Name (Optional)">
                </div>

                <div class="col-md-8">
                  <label for="lastName" class="form-label">
                    Last Name <span class="text-danger">*</span>
                  </label>
                  <input
                    type="text"
                    class="form-control"
                    id="lastName"
                    name="last_name"
                    placeholder="Last Name"
                    required>
                </div>

                <div class="col-md-4">
                  <label for="suffix" class="form-label">
                    Suffix
                  </label>
                  <select
                    class="form-select"
                    id="suffix"
                    name="suffix">

                      <option value="" selected>None</option>
                      <option value="Jr.">Jr.</option>
                      <option value="Sr.">Sr.</option>
                      <option value="II">II</option>
                      <option value="III">III</option>
                      <option value="IV">IV</option>
                      <option value="V">V</option>
                    </select>
                </div>
              </div>

              <div class="mb-3">
                <label for="purpose" class="form-label">
                  Purpose <span class="text-danger">*</span>
                </label>
                <select
                  class="form-select"
                  id="purpose"
                  name="purpose"
                  required
                >
                  <option value="" selected disabled>Select Purpose</option>
                  <option value="Research">Research</option>
                  <option value="Reading">Study</option>
                  <option value="Borrowing">Clearance</option>
                  <option value="Computer Usage">Computer Usage</option>
                  <option value="Computer Usage">Photoshoot</option>
                  <option value="Computer Usage">Videoshoot</option>
                  <option value="Other">Other</option>
                </select>
              </div>

              <div class="row g-2">
                <div class="col-6 mb-3">
                  <label for="program" class="form-label">
                    Program <span class="text-danger">*</span>
                  </label>
                  <select
                    class="form-select"
                    id="program"
                    name="abbr"
                    required>
                    <option value="" selected disabled>Select</option>
                    <option value="BSIT">BSIT</option>
                    <option value="BSIE">BSIE</option>
                    <option value="BSEE">BSEE</option>
                    <option value="BSECE">BSECE</option>
                    <option value="BSP">BSP</option>
                    <option value="BSENTREP">BSENTREP</option>
                    <option value="BPA">BPA</option>
                    <option value="BTLEd">BTLEd</option>
                    <option value="BSEd">BSEd</option>
                    <option value="DOMT">DOMT</option>
                    <option value="DIT">DIT</option>
                  </select>
                </div>

                <div class="col-6 mb-3">
                  <label for="section" class="form-label">
                    Section <span class="text-danger">*</span>
                  </label>
                  <select
                    class="form-select"
                    id="section"
                    name="year_section"
                    required>
                    <option value="" selected disabled>Select</option>
                    <option value="1-1">1-1</option>
                    <option value="1-2">1-2</option>
                    <option value="2-1">2-1</option>
                    <option value="2-2">2-2</option>
                    <option value="3-1">3-1</option>
                    <option value="3-2">3-2</option>
                    <option value="4-1">4-1</option>
                    <option value="4-2">4-2</option>
                  </select>
                </div>
              </div>

              <div class="mb-4">
                <label for="email" class="form-label">Email (optional)</label>
                <input type="email" class="form-control" id="email" name="student_email" />
              </div>

              <div class="text-center">
                <button
                  type="submit"
                  class="btn submit-btn"
                  name="visitor_submit"
                >SUBMIT</button>
              </div>
            </form>
          </div>
        </div>

        <!-- Recent visitors -->
        <div
          class="col-12 col-md-6 col-lg-5"
          aria-labelledby="recent-visitors-title"
        >
          <div class="content-panel">
            <h2 class="panel-title text-start" id="recent-visitors-title">
              Recent Visitors
            </h2>

            <div class="table-responsive">
              <table class="table table-bordered visitor-table mb-0">
                <thead>
                  <tr>
                    <?= tbl_th(
                      "Name",
                      "full_name",
                      $visitors,
                      "",
                      "recent-visitors-title",
                    ) ?>
                    <?= tbl_th(
                      "Program",
                      "program",
                      $visitors,
                      "",
                      "recent-visitors-title",
                    ) ?>
                    <?= tbl_th(
                      "Section",
                      "section",
                      $visitors,
                      "",
                      "recent-visitors-title",
                    ) ?>
                    <?= tbl_th(
                      "Time In",
                      "time_in",
                      $visitors,
                      "",
                      "recent-visitors-title",
                    ) ?>
                  </tr>
                </thead>
                <tbody id="visitorTableBody">
                  <?php foreach ($visitors["rows"] as $visitor): ?>
                  <tr>
                    <td><?= escapeHtml($visitor["full_name"]) ?></td>
                    <td><?= escapeHtml($visitor["program"]) ?></td>
                    <td><?= escapeHtml($visitor["section"]) ?></td>
                    <td><?= escapeHtml($visitor["time_in"]) ?></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <?= tbl_pager($visitors, "", "recent-visitors-title", "visitors") ?>
          </div>
        </div>
      </div>

      <!-- Feedback QR -->
      <div class="text-center my-4">
        <p class="fw-semibold mb-2">Scan here to give us feedback!</p>
        <img
          src="<?= ASSETS_DIR ?>/img/qr.png"
          alt="QR code for the library feedback form"
          width="160"
          height="160"
        />
      </div>
    </div>

    <script src="<?= BS_JS ?>" ></script>
    <script>
      const byId = (id) => document.getElementById(id);

      // Student lookup field -> form input id
      const autofillFields = {
        first_name: "firstName",
        middle_name: "middleName",
        last_name: "lastName",
        suffix: "suffix",
        student_email: "email",
        abbr: "program",
        year_section: "section",
      };

      byId("lookupBtn").addEventListener("click", async () => {
        const status = byId("lookupMsg");
        const studentId = byId("studentID").value.trim();
        status.className = "form-text";
        status.textContent = "Checking...";

        try {
          const response = await fetch("?lookup_student=" + encodeURIComponent(studentId));
          const data = await response.json();
          if (!response.ok) throw new Error(data.error);

          if (!data.student) {
            status.textContent = "No record yet. Fill in the form to register.";
            return;
          }
          for (const [field, inputId] of Object.entries(autofillFields)) {
            byId(inputId).value = data.student[field] ?? "";
          }
          status.className = "form-text text-success";
          status.textContent = "Welcome back! Details filled in. Check them, then pick a purpose.";
        } catch (error) {
          status.className = "form-text text-danger";
          status.textContent = error.message || "Lookup failed. Try again.";
        }
      });
    </script>
    <?php if ($loginError): ?>
    <script>
      new bootstrap.Modal("#adminLoginModal").show();
      document.getElementById("adminPassword").focus();
    </script>
    <?php endif; ?>
  </body>
</html>
