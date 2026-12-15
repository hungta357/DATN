<div class="container py-5 auth-page">
    <div class="text-center mb-4">
        <div class="cine-kicker">CINENOW SECURITY</div>
        <h1 class="fw-bold mb-2" style="color:#262116;letter-spacing:-.04em;">Xác thực mã OTP</h1>
        <p class="text-muted mb-0">Kiểm tra email đã đăng ký và nhập mã gồm 6 chữ số.</p>
    </div>
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden auth-card">
                <div class="p-3 text-center text-white oswald-font fs-4 text-uppercase" style="background:linear-gradient(135deg,#292720,#171613);border-bottom:1px solid rgba(215,181,109,.4);letter-spacing:.08em;">XÁC THỰC MÃ OTP</div>
                <div class="card-body p-4 p-md-5">
                    <?php if (!$pending): ?>
                        <div class="alert alert-warning">Phiên xác thực không tồn tại hoặc đã hết hiệu lực.</div>
                        <a href="?route=forgot-password" class="btn btn-beta-buy w-100 py-3 fw-semibold">Yêu cầu mã mới</a>
                    <?php else: ?>
                        <form method="POST" action="?route=verify-reset-otp" data-loading-submit>
                            <input type="hidden" name="_token" value="<?= htmlspecialchars($_SESSION['_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <div class="mb-4">
                                <label for="reset-otp" class="form-label fw-semibold">Mã OTP 6 chữ số</label>
                                <input type="text" id="reset-otp" name="otp" class="form-control form-control-lg text-center"
                                       inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required
                                       placeholder="------" style="letter-spacing:.7rem;font-size:1.5rem;">
                            </div>
                            <button type="submit" class="btn btn-beta-buy w-100 py-3 fw-semibold">Xác nhận mã</button>
                        </form>
                        <form method="POST" action="?route=auth/password/resend" class="mt-3" data-loading-submit>
                            <input type="hidden" name="_token" value="<?= htmlspecialchars($_SESSION['_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" id="resend-otp" class="btn btn-outline-primary w-100 py-2" data-wait="<?= (int) $waitSeconds ?>">
                                Gửi lại mã OTP
                            </button>
                        </form>
                        <p class="small text-muted text-center mt-3 mb-0" id="otp-status">Mã OTP có hiệu lực trong 5 phút.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
(() => {
    const button = document.getElementById('resend-otp');
    if (!button) return;
    let remaining = Number(button.dataset.wait || 0);
    const timer = setInterval(() => {
        if (remaining <= 0) {
            button.disabled = false;
            button.textContent = 'Gửi lại mã OTP';
            clearInterval(timer);
            return;
        }
        button.disabled = true;
        button.textContent = `Gửi lại sau ${remaining} giây`;
        remaining--;
    }, 1000);
})();
</script>
