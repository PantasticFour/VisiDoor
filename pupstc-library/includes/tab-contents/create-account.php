<?php if ($accountSuccess): ?>
    <div class="alert alert-success"><?= htmlspecialchars($accountSuccess, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($accountError): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($accountError, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<form method="POST" action="">
    <input type="hidden" name="action" value="create_account">
    <input type="text" name="username" required>
    <input type="email" name="email" required>
    <input type="password" name="password" minlength="8" required>
    <button type="submit">Create Account</button>
</form>
