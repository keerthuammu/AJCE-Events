        <p class="auth-mark">AJCE • Event Management</p>
    </section>
    </div>
</div>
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
