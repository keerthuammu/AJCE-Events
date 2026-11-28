</main>
<?php if (empty($isLanding)): ?>
<footer class="site-footer">
        <div>
            <strong><?= e(APP_NAME) ?></strong>
            <p><?= e(COLLEGE_NAME) ?><br><?= e(COLLEGE_PLACE) ?></p>
        </div>
        <div>
            <p>The programme is visible after sign-in. Personal records stay on your dashboard.</p>
        </div>
        <div>
            <?php if (!empty($viewer)): ?>
                <a href="<?= e(url($viewer['audience'] === 'teacher' ? 'frontend/teacher/explore.php' : 'frontend/student/explore.php')) ?>">Browse events</a>
            <?php else: ?>
                <a href="<?= e(url('frontend/auth/login.php')) ?>">Login</a>
            <?php endif; ?>
        </div>
</footer>
<?php endif; ?>

<?php if (!empty($isLanding) && empty($viewer)): ?>
<div class="modal fade" id="loginAccessModal" tabindex="-1" aria-labelledby="loginAccessTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content login-access-modal">
      <div class="modal-header">
        <h5 class="modal-title" id="loginAccessTitle">Login to Access</h5>
        <button type="button" class="btn-close login-access-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?php render_flashes(); ?>
        <form class="login-access-form" method="post" action="<?= e(url('frontend/auth/login.php')) ?>" data-login-modal-form data-auth-form>
          <?= csrf_field() ?>
          <input type="hidden" name="from" value="landing">
          <input type="hidden" name="origin" value="internal">

          <div class="choice-row choice-row-quiet login-access-origin" role="tablist" aria-label="Sign-in type">
            <button class="is-active" type="button" data-set-origin="internal">AES login</button>
            <button type="button" data-set-origin="external">Other college login</button>
          </div>

          <div class="login-access-card">
            <h6 class="login-access-card-title">Sign in with email</h6>
            <div class="login-access-field" data-login-step="email">
              <input id="modal_email" name="email" type="email" inputmode="email" autocomplete="username" required maxlength="190" placeholder="Email">
            </div>
            <div class="login-access-field" data-login-step="password" hidden>
              <input id="modal_password" name="password" type="password" autocomplete="current-password" minlength="8" placeholder="Password">
            </div>
            <div class="login-access-actions">
              <button class="btn login-access-next" type="button" data-login-next>NEXT</button>
              <button class="btn login-access-next" type="submit" data-login-submit hidden>SIGN IN</button>
            </div>
          </div>

          <div class="login-access-sso" data-show-for="internal">
            <button type="button" class="sso-btn sso-google" data-sso-provider="google">
              <span class="sso-icon" aria-hidden="true">G</span>
              <span>google</span>
            </button>
            <button type="button" class="sso-btn sso-microsoft" data-sso-provider="microsoft">
              <span class="sso-icon sso-ms" aria-hidden="true"></span>
              <span>microsoft</span>
            </button>
          </div>

          <p class="login-access-register" data-show-for="external" hidden>
            New here? <a href="<?= e(url('frontend/auth/register.php')) ?>">Register</a> for other-college access.
          </p>
        </form>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<script src="<?= e(url('frontend/assets/vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
<script>
window.AJCE_AUTH = {
    socialLoginUrl: <?= json_encode(url('frontend/auth/social_login.php')) ?>,
    firebase: {
        apiKey: <?= json_encode(FIREBASE_API_KEY) ?>,
        authDomain: <?= json_encode(FIREBASE_AUTH_DOMAIN) ?>
    }
};
</script>
<script src="<?= e(url('frontend/assets/js/app.js?v=8')) ?>"></script>
</body>
</html>
