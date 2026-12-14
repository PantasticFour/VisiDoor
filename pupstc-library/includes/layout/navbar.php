<?php $page = $page ?? ""; ?>

<style>
  .navbar {
    background-color: #a52222;
    min-height: 65px;
}

  .school-logo {
    display: flex;
    align-items: center;
    justify-content: center;
}

  .admin-btn {
    background-color: #fff;
    color: #a52222;
    border: none;
    border-radius: 0;
    font-size: 18px;
    width: 45px;
    height: 38px;
}

  .admin-btn:hover {
    background-color: #e9e9e9;
    color: #811919;
}
</style>

<div class="navbar navbar-expand">
  <div class="container-fluid px-4">
    <a
      class="navbar-brand m-0"
      href="<?= BASE_URL ?>/index.php"
      aria-label="PUPSTC Library Home"
    >
      <img
        class="school-logo"
        src="<?= ASSETS_DIR ?>/img/pup-logo.svg"
        alt="PUP"
        width="65"
        height="65"
      />
    </a>

    <?php if ($page === "Home" && !isset($_SESSION["admin_user"])): ?>
    <button
      class="btn admin-btn rounded"
      type="button"
      data-bs-toggle="modal"
      data-bs-target="#adminLoginModal"
      aria-label="Admin Login"
    >
      <i class="fa-solid fa-user-shield"></i>
    </button>

    <!-- Admin / Librarian Login Modal -->
    <div
      class="modal fade"
      id="adminLoginModal"
      tabindex="-1"
      aria-labelledby="adminLoginLabel"
      aria-hidden="true"
    >
      <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="adminLoginLabel">
              Admin / Librarian Login
            </h5>
            <button
              type="button"
              class="btn-close"
              data-bs-dismiss="modal"
              aria-label="Close"
            ></button>
          </div>

          <div class="modal-body">
            <?php if (!empty($loginError)): ?>
            <div class="alert alert-danger py-2 small" role="alert">
              <?= htmlspecialchars($loginError, ENT_QUOTES, "UTF-8") ?>
            </div>
            <?php endif; ?>

            <form
              id="loginForm"
              method="POST"
            >
              <div class="mb-3">
                <label for="adminUsername" class="form-label"
                  >Username</label
                >
                <input
                  type="text"
                  class="form-control"
                  id="adminUsername"
                  placeholder="Enter username"
                  name="username"
                  value="<?= htmlspecialchars($loginUser ?? "", ENT_QUOTES, "UTF-8") ?>"
                  required
                />
              </div>

              <div class="mb-3">
                <label for="adminPassword" class="form-label">Password</label>
                <input
                  type="password"
                  class="form-control"
                  id="adminPassword"
                  placeholder="Enter password"
                  name="password"
                  autocomplete="current-password"
                  required
                />
              </div>

              <button
                type="submit"
                class="btn login-btn w-100"
                name="login_submit"
              >LOGIN
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($page == "Admin Dashboard" && isset($_SESSION["admin_user"])): ?>
    <form method="POST" action="<?= BASE_URL ?>/pages/logout.php" class="m-0">
      <button class="btn admin-btn rounded" type="submit" aria-label="Logout">
        <i class="fa-solid fa-right-from-bracket"></i>
      </button>
    </form>
    <?php endif; ?>
  </div>
</div>
