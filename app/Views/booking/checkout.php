<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm bg-white rounded-4 mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <span class="oswald-font fs-5 fw-bold" style="color: var(--beta-blue);">
                        <i class="bi bi-ticket-detailed text-danger me-1"></i> ĐƠN ĐẶT VÉ #<?= htmlspecialchars($booking['booking_code']) ?>
                    </span>
                    <span class="badge <?= $booking['status'] === 'confirmed' ? 'bg-success' : ($booking['status'] === 'pending' ? 'bg-warning text-dark' : 'bg-secondary') ?>">
                        <?= strtoupper($booking['status']) ?>
                    </span>
                </div>
                <div class="card-body p-4">
                    <?php
                    $walletBalance = (float) ($wallet['balance'] ?? 0);
                    $totalAmount = (float) ($booking['total_amount'] ?? 0);
                    $needMore = max(0, $totalAmount - $walletBalance);
                    ?>
                    <div class="alert alert-info small mb-3">
                        Số dư <strong>Ví Thành Viên CineNow</strong> của bạn:
                        <strong class="text-danger"><?= number_format($walletBalance) ?> <?= htmlspecialchars($wallet['currency'] ?? 'VND') ?></strong>
                        <?php if ($needMore > 0): ?>
                            <div class="mt-2 text-danger fw-semibold">
                                <i class="bi bi-exclamation-triangle me-1"></i>
                                Số dư chưa đủ. Cần nạp thêm khoảng <strong><?= number_format($needMore) ?>đ</strong>.
                            </div>
                            <div class="mt-1">
                                <a href="?route=wallet" class="btn btn-sm btn-outline-primary me-1">
                                    <i class="bi bi-wallet2 me-1"></i> Nạp thêm vào ví
                                </a>
                                <span class="badge bg-secondary">hoặc chọn thanh toán tại quầy (POS)</span>
                            </div>
                        <?php else: ?>
                            <a href="?route=wallet" class="ms-2 fw-bold">[Nạp thêm]</a>
                        <?php endif; ?>
                    </div>

                    <form method="POST" action="?route=booking/pay" id="checkoutPayForm">
                        <input type="hidden" name="_token" value="<?= htmlspecialchars($_SESSION['_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                        <?php foreach ($paymentMethods as $idx => $pm): ?>
                            <?php
                            $code = strtoupper((string) ($pm['code'] ?? ''));
                            $isWallet = str_contains($code, 'WALLET') || str_contains(strtoupper($pm['name'] ?? ''), 'VÍ');
                            $isPos = str_contains($code, 'POS') || str_contains($code, 'CASH') || str_contains(strtoupper($pm['name'] ?? ''), 'QUẦY');
                            $disabledWallet = $isWallet && $needMore > 0;
                            ?>
                            <div class="form-check mb-2 p-3 border rounded-3 <?= $disabledWallet ? 'bg-light opacity-75' : 'bg-light' ?>">
                                <input class="form-check-input ms-1" type="radio"
                                    name="payment_method_id"
                                    id="pm_<?= (int) $pm['id'] ?>"
                                    value="<?= (int) $pm['id'] ?>"
                                    data-is-wallet="<?= $isWallet ? '1' : '0' ?>"
                                    <?= $disabledWallet ? 'disabled' : ($idx === 0 && !$disabledWallet ? 'checked' : '') ?>>
                                <label class="form-check-label ms-2" for="pm_<?= (int) $pm['id'] ?>">
                                    <strong style="color: var(--beta-blue);"><?= htmlspecialchars($pm['name']) ?></strong>
                                    (<code><?= htmlspecialchars($pm['code']) ?></code>)
                                    <div class="small text-muted"><?= htmlspecialchars($pm['description'] ?? '') ?></div>
                                    <?php if ($disabledWallet): ?>
                                        <div class="small text-danger mt-1"><i class="bi bi-lock me-1"></i> Số dư ví không đủ – vui lòng nạp thêm hoặc chọn POS/quầy.</div>
                                    <?php elseif ($isPos): ?>
                                        <div class="small text-success mt-1"><i class="bi bi-shop me-1"></i> Thanh toán tại quầy (POS) – phù hợp khi chưa nạp đủ ví.</div>
                                    <?php endif; ?>
                                </label>
                            </div>
                        <?php endforeach; ?>

                        <button type="submit" class="btn btn-beta-buy w-100 py-2 mt-3">
                            <i class="bi bi-check2-circle me-1"></i> XÁC NHẬN THANH TOÁN & NHẬN VÉ QR
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <?php if ($booking['status'] === 'pending'): ?>
                <div class="card border-0 shadow-sm bg-white rounded-4 overflow-hidden">
                    <div class="p-3 text-white oswald-font fs-5 text-uppercase" style="background: var(--beta-gradient);">
                        <i class="bi bi-credit-card me-1"></i> CHỌN PHƯƠNG THỨC THANH TOÁN
                    </div>
                    <div class="card-body p-4">
                        <div class="alert alert-info small mb-3">
                            Số dư <strong>Ví Thành Viên CineNow</strong> của bạn:
                            <strong class="text-danger"><?= number_format((float) $wallet['balance']) ?> <?= htmlspecialchars($wallet['currency']) ?></strong>
                            <a href="?route=wallet" class="ms-2 fw-bold">[Nạp thêm]</a>
                        </div>

                        <form method="POST" action="?route=booking/pay">
                            <input type="hidden" name="_token" value="<?= htmlspecialchars($_SESSION['_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                            <?php foreach ($paymentMethods as $idx => $pm): ?>
                                <div class="form-check mb-2 p-3 border rounded-3 bg-light">
                                    <input class="form-check-input ms-1" type="radio"
                                        name="payment_method_id"
                                        id="pm_<?= (int) $pm['id'] ?>"
                                        value="<?= (int) $pm['id'] ?>"
                                        <?= $idx === 0 ? 'checked' : '' ?>>
                                    <label class="form-check-label ms-2" for="pm_<?= (int) $pm['id'] ?>">
                                        <strong style="color: var(--beta-blue);"><?= htmlspecialchars($pm['name']) ?></strong> (<code><?= htmlspecialchars($pm['code']) ?></code>)
                                        <div class="small text-muted"><?= htmlspecialchars($pm['description'] ?? '') ?></div>
                                    </label>
                                </div>
                            <?php endforeach; ?>

                            <button type="submit" class="btn btn-beta-buy w-100 py-2 mt-3">
                                <i class="bi bi-check2-circle me-1"></i> XÁC NHẬN THANH TOÁN & NHẬN VÉ QR
                            </button>
                        </form>
                    </div>
                </div>
            <?php elseif ($booking['status'] === 'confirmed'): ?>
                <div class="card border-0 shadow-sm bg-white rounded-4 overflow-hidden">
                    <div class="card-header bg-success text-white oswald-font fs-5 text-uppercase d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-qr-code-scan me-1"></i> VÉ ĐIỆN TỬ QR CODE ĐÃ PHÁT HÀNH</span>
                        <button type="button" class="btn btn-sm btn-light text-dark fw-bold" onclick="window.print()">
                            <i class="bi bi-printer-fill me-1"></i> In vé
                        </button>
                    </div>
                    <div class="card-body p-4">
                        <?php foreach ($booking['seats'] as $s): ?>
                            <div class="p-3 mb-3 border rounded-3 text-center bg-light">
                                <div class="fw-bold fs-5" style="color: var(--beta-blue);">Ghế <?= htmlspecialchars($s['seat_code']) ?> — <?= htmlspecialchars($s['seat_type_name']) ?></div>
                                <div class="small mb-2">Mã vé: <code><?= htmlspecialchars($s['ticket_code'] ?? '') ?></code></div>
                                <?php if (!empty($s['qr_code'])): ?>
                                    <img src="<?= htmlspecialchars($s['qr_code']) ?>" alt="QR Code" class="bg-white p-2 border rounded mb-2" style="width:145px;height:145px;">
                                <?php endif; ?>
                                <div>
                                    <span class="badge <?= ($s['ticket_status'] === 'valid') ? 'bg-success' : 'bg-secondary' ?>">
                                        Trạng thái vé: <?= htmlspecialchars($s['ticket_status'] ?? 'valid') ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="card border-0 shadow-sm bg-white rounded-4">
                    <div class="card-body p-4 text-center">
                        <div class="display-6 text-secondary mb-2"><i class="bi bi-clock-history"></i></div>
                        <h5 class="fw-bold">Đơn đặt vé đã <?= htmlspecialchars($booking['status'] === 'expired' ? 'hết hạn' : 'đóng') ?></h5>
                        <p class="text-muted mb-4">Ghế đã được trả lại để khách khác có thể đặt. Vui lòng chọn một suất chiếu khác.</p>
                        <a href="?route=schedule" class="btn btn-beta-buy">XEM LỊCH CHIẾU</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>