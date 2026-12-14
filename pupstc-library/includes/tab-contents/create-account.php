<?php if ($accountSuccess): ?>
    <div class="alert alert-success"><?= htmlspecialchars($accountSuccess, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($accountError): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($accountError, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="content-panel account-section">
    <div class="account-header">
        <div>
            <h2 class="panel-title">Create Account</h2>
            <p class="text-muted">
                Register a new library personnel account.
            </p>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-12 col-lg-8 col-xl-6">

            <div class="account-form-card">
                <div class="account-form-icon">
                    <i class="fa-solid fa-user-plus"></i>
                </div>

                <h3 class="text-center mb-1">New User Account</h3>
                <p class="text-muted text-center mb-4">
                    Enter the account details below.
                </p>

                <form method="POST" action="">
                    <input
                        type="hidden"
                        name="action"
                        value="create_account"
                    >

                    <div class="mb-3">
                        <label for="username" class="form-label">
                            Username
                        </label>

                        <input
                            type="text"
                            class="form-control account-input"
                            id="username"
                            name="username"
                            placeholder="Enter username"
                            autocomplete="username"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">
                            Email Address
                        </label>

                        <input
                            type="email"
                            class="form-control account-input"
                            id="email"
                            name="email"
                            placeholder="Enter email address"
                            autocomplete="email"
                            required
                        >
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">
                            Password
                        </label>

                        <input
                            type="password"
                            class="form-control account-input"
                            id="password"
                            name="password"
                            placeholder="Enter password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                        <div class="form-text">
                            Password must contain at least 8 characters.
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="btn create-account-btn w-100"
                    >
                        <i class="fa-solid fa-user-plus me-2"></i>
                        Create Account
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
