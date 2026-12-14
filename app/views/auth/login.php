<div class="auth-heading"><span class="eyebrow">WELCOME BACK</span><h2>Sign in to your account</h2><p>Use your registered mobile number and password.</p></div>
<form method="post" action="<?= e(url('login')) ?>" class="form-stack">
  <?= csrf_field() ?><input type="hidden" name="action" value="login">
  <label>Mobile number<input type="tel" name="mobile_number" inputmode="numeric" pattern="09[0-9]{9}" maxlength="11" placeholder="09XXXXXXXXX" required></label>
  <label>Password<input type="password" name="password" placeholder="Enter your password" required></label>
  <button class="btn primary full" type="submit">Sign in <span>→</span></button>
</form>
<p class="auth-switch">New customer? <a href="<?= e(url('register')) ?>">Create an account</a></p>
