<div class="container py-5 auth-page">
    <div class="text-center mb-4">
        <div class="cine-kicker">CINENOW SECURITY</div>
        <h1 class="fw-bold mb-2" style="color:#262116;letter-spacing:-.04em;">Đặt lại mật khẩu</h1>
        <p class="text-muted mb-0">Tạo mật khẩu mới có ít nhất 8 ký tự.</p>
    </div>
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden auth-card">
                <div class="p-3 text-center text-white oswald-font fs-4 text-uppercase" style="background:linear-gradient(135deg,#292720,#171613);border-bottom:1px solid rgba(215,181,109,.4);letter-spacing:.08em;">ĐẶT LẠI MẬT KHẨU</div>
                <div class="card-body p-4 p-md-5">
                    <form method="POST" action="?route=reset-password" data-password-confirm data-loading-submit>
                        <input type="hidden" name="_token" value="<?= htmlspecialchars($_SESSION['_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <div class="mb-4">
                            <label for="new-password" class="form-label fw-semibold">Mật khẩu mới</label>
                            <div class="input-group input-group-lg">
                                <input type="password" id="new-password" name="password" class="form-control"
                                       minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}"
                                       title="Ít nhất 8 ký tự, gồm chữ hoa, chữ thường và số"
                                       autocomplete="new-password" required>
                                <button type="button" class="btn btn-outline-secondary" data-password-toggle
                                        data-password-label="mật khẩu mới" aria-controls="new-password"
                                        aria-label="Hiện mật khẩu mới" aria-pressed="false">Hiện</button>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label for="confirm-password" class="form-label fw-semibold">Xác nhận mật khẩu mới</label>
                            <div class="input-group input-group-lg">
                                <input type="password" id="confirm-password" name="password_confirmation" class="form-control"
                                       minlength="8" autocomplete="new-password" required>
                                <button type="button" class="btn btn-outline-secondary" data-password-toggle
                                        data-password-label="xác nhận mật khẩu" aria-controls="confirm-password"
                                        aria-label="Hiện xác nhận mật khẩu" aria-pressed="false">Hiện</button>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-beta-buy w-100 py-3 fw-semibold">Xác nhận đặt lại mật khẩu</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
