<div class="container py-5 auth-page">
    <div class="text-center mb-4">
        <div class="cine-kicker"><i class="bi bi-person-badge-fill me-1"></i>CINENOW STAFF &amp; OPERATIONS PORTAL</div>
        <h1 class="fw-bold mb-2" style="color:#262116; letter-spacing:-.04em;">Cổng Đăng Nhập Nhân Viên Rạp</h1>
        <p class="text-muted mb-0">Dành riêng cho Nhân viên soát vé, Nhân sự ca trực, Kỹ thuật bảo trì &amp; Quản trị viên.</p>
    </div>
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card border-0 shadow-sm bg-white rounded-4 overflow-hidden auth-card">
                <div class="p-3 text-center text-white oswald-font fs-4 text-uppercase" style="background:linear-gradient(135deg,#1e293b,#0f172a); border-bottom:2px solid #d7b56d; letter-spacing:.08em;">
                    <i class="bi bi-qr-code-scan text-warning me-2"></i>ĐĂNG NHẬP CA TRỰC &amp; VẬN HÀNH
                </div>
                <div class="card-body p-4 p-md-5">
                    <div class="alert alert-warning small py-2 px-3 mb-4 border-0" style="background:rgba(215,181,109,.15); color:#5a4622;">
                        <div class="fw-bold mb-1"><i class="bi bi-info-circle-fill me-1"></i>Phân hệ nghiệp vụ nhân viên:</div>
                        <div class="d-flex flex-wrap gap-2">
                            <span class="badge bg-dark"><i class="bi bi-qr-code-scan me-1"></i>Soát vé QR</span>
                            <span class="badge bg-dark"><i class="bi bi-calendar2-check me-1"></i>Ca trực</span>
                            <span class="badge bg-dark"><i class="bi bi-tools me-1"></i>Báo cáo sự cố</span>
                            <span class="badge bg-dark"><i class="bi bi-chat-square-text me-1"></i>Xử lý khiếu nại</span>
                        </div>
                    </div>

                    <form method="POST" action="?route=staff/login">
                        <input type="hidden" name="_token" value="<?= htmlspecialchars($_SESSION['_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <div class="mb-4">
                            <label for="staff-login-email" class="form-label fw-semibold">Email nhân viên hoặc mã đăng nhập</label>
                            <input
                                type="text"
                                id="staff-login-email"
                                name="email"
                                class="form-control form-control-lg"
                                value="<?= htmlspecialchars($oldInput['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                autocomplete="username"
                                autocapitalize="none"
                                spellcheck="false"
                                required
                                autofocus
                                placeholder="staff@cinema.vn hoặc staff"
                            >
                        </div>
                        <div class="mb-4">
                            <label for="staff-login-password" class="form-label fw-semibold">Mật khẩu nhân sự</label>
                            <div class="input-group input-group-lg">
                                <input
                                    type="password"
                                    id="staff-login-password"
                                    name="password"
                                    class="form-control"
                                    autocomplete="current-password"
                                    required
                                    placeholder="Nhập mật khẩu ca trực"
                                >
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary"
                                    data-password-toggle
                                    data-password-label="mật khẩu"
                                    aria-controls="staff-login-password"
                                    aria-label="Hiện mật khẩu"
                                    aria-pressed="false"
                                >Hiện</button>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-beta-buy w-100 py-3 fw-semibold">
                            <i class="bi bi-box-arrow-in-right me-1"></i>VÀO KHU VỰC VẬN HÀNH RẠP
                        </button>
                    </form>

                    <div class="mt-3 p-3 rounded-3 bg-light border small text-secondary">
                        <div class="fw-bold text-dark mb-1"><i class="bi bi-key-fill text-warning me-1"></i>Tài khoản nhân sự mẫu (Demo):</div>
                        <div>• Nhân viên soát vé: <code>staff@cinema.vn</code> (hoặc <code>staff</code>) / MK: <code>password</code></div>
                        <div>• Quản trị viên: <code>admin@cinema.vn</code> (hoặc <code>admin</code>) / MK: <code>admin123</code></div>
                    </div>

                    <hr class="my-4">
                    <p class="small text-muted text-center mb-0">
                        Bạn là khách hàng đặt vé xem phim?
                        <a href="?route=auth/login" class="fw-bold text-decoration-none" style="color: var(--beta-orange);">Đăng nhập khách hàng</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
