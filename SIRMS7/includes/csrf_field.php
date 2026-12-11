<?php // includes/csrf_field.php — include INSIDE every form that uses POST ?>
<input type="hidden" name="csrf_token"
       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">