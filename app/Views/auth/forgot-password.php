<div class="container py-5 auth-page">
    <div class="text-center mb-4">
        <div class="cine-kicker">CINENOW MEMBERS</div>
        <h1 class="fw-bold mb-2" style="color:#262116; letter-spacing:-.04em;">Quên mật khẩu?</h1>
        <p class="text-muted mb-0">Nhập email đã đăng ký để nhận mã xác thực đặt lại mật khẩu.</p>
    </div>
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden auth-card">
                <div class="p-3 text-center text-white oswald-font fs-4 text-uppercase" style="background:linear-gradient(135deg,#292720,#171613);border-bottom:1px solid rgba(215,181,109,.4);letter-spacing:.08em;">
                    KHÔI PHỤC MẬT KHẨU
                </div>
                <div class="card-body p-4 p-md-5">
                    <form method="POST" action="?route=forgot-password" data-loading-submit>
                        <input type="hidden" name="_token" value="<?= htmlspecialchars($_SESSION['_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <div class="mb-4">
                            <label for="reset-email" class="form-label fw-semibold">Email đã đăng ký</label>
                            <input type="email" id="reset-email" name="email" class="form-control form-control-lg"
                                   maxlength="150" autocomplete="email" placeholder="name@example.com" required autofocus>
                        </div>
                        <button type="submit" class="btn btn-beta-buy w-100 py-3 fw-semibold">Gửi mã xác thực</button>
                    </form>
                    <hr class="my-4">
                    <p class="small text-muted text-center mb-0">
                        <a href="?route=auth/login" class="fw-bold text-decoration-none" style="color:var(--beta-orange);">Quay lại đăng nhập</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
