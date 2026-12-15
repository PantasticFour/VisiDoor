<?php if ($manageSuccess): ?>
<div class="alert alert-success"><?= escapeHtml($manageSuccess) ?></div>
<?php endif; ?>
<?php if ($manageError): ?>
<div class="alert alert-danger"><?= escapeHtml($manageError) ?></div>
<?php endif; ?>

<?php foreach ($accounts as $account):
  $isCurrentUser = (int) $account["account_id"] === $_SESSION["admin_user"]["account_id"];
  $safeUsername = escapeHtml($account["username"]);
  $safeEmail = escapeHtml($account["email"]);
?>
<div class="border rounded p-3 mb-3">
  <strong><?= $safeUsername ?></strong><?= $isCurrentUser ? " (you)" : "" ?> &middot; <?= $safeEmail ?>

  <details class="mt-2">
    <summary>Edit</summary>
    <form method="POST" action="#manage-accounts" class="mt-2">
      <input type="hidden" name="action" value="update_account">
      <input type="hidden" name="account_id" value="<?= (int) $account["account_id"] ?>">
      <input class="form-control mb-2" type="text" name="username" value="<?= $safeUsername ?>" required>
      <input class="form-control mb-2" type="email" name="email" value="<?= $safeEmail ?>" required>
      <input class="form-control mb-2" type="password" name="current_password" placeholder="Current password" autocomplete="current-password" required>
      <input class="form-control mb-2" type="password" name="new_password" placeholder="New password (leave blank to keep)" minlength="8" autocomplete="new-password">
      <input class="form-control mb-2" type="password" name="confirm_password" placeholder="Confirm new password" autocomplete="new-password">
      <button class="btn btn-primary" type="submit">Save</button>
    </form>
  </details>

  <?php if (!$isCurrentUser): ?>
  <details class="mt-2">
    <summary class="text-danger">Delete</summary>
    <form method="POST" action="#manage-accounts" class="mt-2"
          data-msg="Delete account <?= $safeUsername ?>? This cannot be undone."
          onsubmit="return confirm(this.dataset.msg)">
      <input type="hidden" name="action" value="delete_account">
      <input type="hidden" name="account_id" value="<?= (int) $account["account_id"] ?>">
      <input class="form-control mb-2" type="password" name="current_password" placeholder="Current password of this account" autocomplete="off" required>
      <button class="btn btn-danger" type="submit">Delete account</button>
    </form>
  </details>
  <?php endif; ?>
</div>
<?php endforeach; ?>
