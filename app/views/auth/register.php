<div class="auth-heading"><span class="eyebrow">CUSTOMER REGISTRATION</span><h2>Create an account</h2><p>Register to place orders and check your deliveries.</p></div>
<form method="post" action="<?= e(url('register')) ?>" class="form-stack">
  <?= csrf_field() ?><input type="hidden" name="action" value="register">
  <label>Full name<input type="text" name="full_name" maxlength="120" placeholder="Your full name" required></label>
  <label>Mobile number<input type="tel" name="mobile_number" inputmode="numeric" pattern="09[0-9]{9}" maxlength="11" placeholder="09XXXXXXXXX" required></label>
  <label>Complete address<input type="text" name="address" maxlength="255" placeholder="House number, street, barangay" required></label>
  <label>Password<input type="password" name="password" minlength="8" placeholder="At least 8 characters" required></label>
  <button class="btn primary full" type="submit">Create account <span>→</span></button>
</form>
<p class="auth-switch">Already registered? <a href="<?= e(url('login')) ?>">Sign in</a></p>
