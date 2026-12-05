<div class="container py-4">
    <nav aria-label="breadcrumb" class="mb-3 small">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="?route=home" class="text-decoration-none">Trang chủ</a></li>
            <li class="breadcrumb-item"><a href="?route=movie/detail&id=<?= (int) $show['movie_id'] ?>" class="text-decoration-none"><?= htmlspecialchars($show['movie_title']) ?></a></li>
            <li class="breadcrumb-item active">Chọn ghế & Combo</li>
        </ol>
    </nav>

    <form method="POST" action="?route=booking/create" id="bookingForm">
        <input type="hidden" name="_token" value="<?= htmlspecialchars($_SESSION['_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="show_id" value="<?= (int) $show['id'] ?>">
        <input type="hidden" name="client_token" id="clientTokenInput" value="">

        <div class="row g-4">
            <!-- CỘT TRÁI: SƠ ĐỒ GHẾ PHONG CÁCH BETA CINEMAS -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm p-4 text-center bg-white rounded-4">
                    <h5 class="oswald-font fw-bold text-uppercase mb-3" style="color: var(--beta-blue);">
                        SƠ ĐỒ GHẾ — <?= htmlspecialchars(strtoupper($show['room_name'])) ?>
                    </h5>
                    <div id="seatConflictAlert" class="alert alert-danger py-2 px-3 small text-start d-none mb-2"></div>
                    <div class="text-muted small text-uppercase fw-semibold mb-1">MÀN HÌNH CHIẾU (SCREEN)</div>
                    <div class="screen-bar"></div>

                    <?php
                    $groupedRows = [];
                    $hasOwnHeldSeats = false;
                    foreach ($showSeats as $ss) {
                        $groupedRows[$ss['row_label']][] = $ss;
                        if ($ss['status'] === 'held' && (int) $ss['held_by_user_id'] === (int) $user['id']) {
                            $hasOwnHeldSeats = true;
                        }
                    }
                    ?>

                    <?php if ($hasOwnHeldSeats): ?>
                        <div class="alert alert-info text-start">
                            Bạn đang có ghế được giữ tạm thời. Bạn có thể tiếp tục chọn/bỏ chọn bên dưới hoặc
                            <a href="?route=booking/my" class="alert-link">Mở đơn đặt vé</a> để thanh toán đơn đã tạo.
                        </div>
                    <?php endif; ?>

                    <?php if (empty($groupedRows)): ?>
                        <div class="alert alert-warning">Suất chiếu này chưa có sơ đồ ghế.</div>
                    <?php else: ?>
                        <?php foreach ($groupedRows as $rowLabel => $seatsInRow): ?>
                            <div class="d-flex justify-content-center align-items-center mb-1">
                                <span class="me-2 fw-bold text-secondary" style="width:24px;"><?= htmlspecialchars($rowLabel) ?></span>
                                <?php foreach ($seatsInRow as $seat): ?>
                                    <?php
                                    $status = $seat['status'];
                                    $isOwnHeld = ($status === 'held' && (int) $seat['held_by_user_id'] === (int) $user['id'] && empty($seat['held_by_token']));
                                    $isSelectable = ($status === 'available') || $isOwnHeld;
                                    $isCouple = stripos($seat['seat_type_name'], 'Couple') !== false;
                                    $isVip = stripos($seat['seat_type_name'], 'VIP') !== false;

                                    $cssClass = 'seat-available';
                                    if (!$isSelectable) {
                                        $cssClass = ($status === 'held') ? 'seat-held' : 'seat-booked';
                                    } elseif ($isCouple) {
                                        $cssClass = 'seat-couple';
                                    } elseif ($isVip) {
                                        $cssClass = 'seat-vip';
                                    }
                                    if ($isCouple && !$isSelectable) {
                                        $cssClass .= ' seat-couple';
                                    }
                                    if ($isOwnHeld) {
                                        $cssClass .= ' seat-selected';
                                    }
                                    $seatTitle = $seat['seat_code'] . ' (' . $seat['seat_type_name'] . ') - ' . number_format((float) $seat['price']) . 'đ';
                                    if ($isOwnHeld) {
                                        $seatTitle .= ' - Đang được bạn chọn giữ';
                                    } elseif ($status === 'held') {
                                        $seatTitle .= ' - Đang được người khác chọn';
                                    } elseif ($status === 'booked') {
                                        $seatTitle .= ' - Đã bán';
                                    }
                                    ?>
                                    <label class="seat-box <?= $cssClass ?>"
                                        data-seat-box="<?= (int) $seat['id'] ?>"
                                        data-seat-type="<?= htmlspecialchars($seat['seat_type_name']) ?>"
                                        title="<?= htmlspecialchars($seatTitle) ?>">
                                        <input type="checkbox"
                                            name="show_seat_ids[]"
                                            value="<?= (int) $seat['id'] ?>"
                                            data-code="<?= htmlspecialchars($seat['seat_code']) ?>"
                                            data-price="<?= (float) $seat['price'] ?>"
                                            data-type="<?= htmlspecialchars($seat['seat_type_name']) ?>"
                                            class="d-none seat-checkbox"
                                            <?= $isOwnHeld ? 'checked' : '' ?>
                                            <?= !$isSelectable ? 'disabled' : '' ?>>
                                        <?= htmlspecialchars($seat['seat_code']) ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <div class="d-flex justify-content-center flex-wrap gap-3 mt-4 pt-3 border-top small">
                        <span><span class="seat-box seat-available" style="width:20px;height:20px;cursor:default;"></span> Ghế thường</span>
                        <span><span class="seat-box seat-vip" style="width:20px;height:20px;cursor:default;"></span> Ghế VIP</span>
                        <span><span class="seat-box seat-couple" style="width:32px;height:20px;cursor:default;"></span> Ghế đôi (Couple)</span>
                        <span><span class="seat-box seat-selected" style="width:20px;height:20px;cursor:default;"></span> Ghế đang chọn</span>
                        <span><span class="seat-box seat-held" style="width:20px;height:20px;cursor:default;"></span> Ghế đang được giữ</span>
                        <span><span class="seat-box seat-booked" style="width:20px;height:20px;cursor:default;"></span> Ghế đã bán</span>
                    </div>
                </div>

                <!-- CHỌN COMBO BẮP NƯỚC BETA -->
                <div class="card border-0 shadow-sm mt-4 p-4 bg-white rounded-4">
                    <h5 class="oswald-font fw-bold text-uppercase mb-3" style="color: var(--beta-blue);">
                        <i class="bi bi-cup-straw text-warning me-1"></i> CHỌN BẮP &amp; NƯỚC (MUA RIÊNG HOẶC COMBO)
                    </h5>
                    <div class="row g-3">
                        <?php foreach ($concessions as $con): ?>
                            <?php
                            $img = !empty($con['image_url'])
                                ? $con['image_url']
                                : 'https://placehold.co/120x120/f8f1e3/8b7355?text=' . rawurlencode(mb_substr($con['name'], 0, 12));
                            $cat = strtolower((string)($con['category'] ?? ''));
                            $categoryLabel = match (true) {
                                str_contains($cat, 'popcorn') || str_contains($cat, 'bắp') => 'Bắp rang',
                                str_contains($cat, 'drink') || str_contains($cat, 'nước') => 'Nước uống',
                                str_contains($cat, 'combo') => 'Combo',
                                default => $con['category'] ?: 'Khác',
                            };
                            ?>
                            <div class="col-6 col-md-4 col-lg-3">
                                <div class="border rounded-3 bg-light h-100 d-flex flex-column overflow-hidden">
                                    <div class="text-center bg-white p-2 border-bottom">
                                        <img src="<?= htmlspecialchars($img) ?>"
                                            alt="<?= htmlspecialchars($con['name']) ?>"
                                            class="rounded"
                                            style="width:90px;height:90px;object-fit:cover;"
                                            onerror="this.onerror=null;this.src='https://placehold.co/120x120/f8f1e3/8b7355?text=Snack';">
                                    </div>
                                    <div class="p-2 flex-grow-1 d-flex flex-column">
                                        <span class="badge bg-secondary mb-1 align-self-start" style="font-size:.65rem;"><?= htmlspecialchars($categoryLabel) ?></span>
                                        <div class="fw-bold small" style="color: var(--beta-blue); line-height:1.3;"><?= htmlspecialchars($con['name']) ?></div>
                                        <?php if (!empty($con['description'])): ?>
                                            <div class="text-muted" style="font-size:.7rem;line-height:1.25;"><?= htmlspecialchars(mb_strimwidth($con['description'], 0, 55, '…')) ?></div>
                                        <?php endif; ?>
                                        <div class="text-danger small fw-bold mt-1 mb-2"><?= number_format((float) $con['price']) ?> VNĐ</div>
                                        <div class="mt-auto">
                                            <input type="number"
                                                name="concessions[<?= (int) $con['id'] ?>]"
                                                value="0" min="0" max="<?= (int) $con['stock'] ?>"
                                                data-price="<?= (float) $con['price'] ?>"
                                                class="form-control form-control-sm text-center concession-input"
                                                aria-label="Số lượng <?= htmlspecialchars($con['name']) ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle me-1"></i> Bạn có thể mua bắp riêng, nước riêng hoặc chọn combo tiết kiệm.</p>
                </div>
            </div>

            <!-- CỘT PHẢI: CUỐNG VÉ TÓM TẮT KIỂU BETA CINEMAS -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm sticky-top bg-white rounded-4 overflow-hidden" style="top: 85px;">
                    <div class="p-3 text-white oswald-font fs-5 text-uppercase" style="background: var(--beta-gradient);">
                        <i class="bi bi-ticket-perforated-fill me-1"></i> THÔNG TIN VÉ ĐẶT
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex gap-3 mb-3 pb-3 border-bottom">
                            <img src="<?= htmlspecialchars($show['poster_path'] ?: 'public/images/posters/dune-part-two.svg') ?>"
                                style="width:70px;height:100px;object-fit:cover;" class="rounded-3"
                                onerror="this.onerror=null;this.src='public/images/posters/dune-part-two.svg';">
                            <div>
                                <h6 class="fw-bold mb-1" style="color: var(--beta-blue);"><?= htmlspecialchars($show['title_vi'] ?: $show['movie_title']) ?></h6>
                                <span class="badge bg-warning text-dark mb-1"><?= htmlspecialchars($show['age_rating'] ?: 'P') ?></span>
                                <div class="small text-muted">2D Phụ đề • <?= (int) $show['runtime'] ?> phút</div>
                            </div>
                        </div>

                        <div class="small mb-3 pb-3 border-bottom" style="border-style: dashed !important;">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Phòng chiếu:</span>
                                <strong><?= htmlspecialchars($show['room_name']) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Suất chiếu:</span>
                                <strong class="text-primary"><?= date('H:i - d/m/Y', strtotime($show['start_time'])) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Ghế đã chọn:</span>
                                <strong id="selectedSeatList" class="text-danger">Chưa chọn</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Tiền ghế:</span>
                                <strong id="seatSubtotalText">0đ</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Combo bắp nước:</span>
                                <strong id="concessionTotalText">0đ</strong>
                            </div>
                            <div class="d-flex justify-content-between text-success" id="discountRow" style="display:none !important;">
                                <span>Giảm giá Coupon:</span>
                                <strong id="discountAmountText">-0đ</strong>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Mã giảm giá (Voucher / Coupon)</label>
                            <div class="input-group input-group-sm">
                                <input type="text" name="coupon_code" id="couponCodeInput" class="form-control" placeholder="Nhập WELCOME20 hoặc GIAM30K">
                                <button type="button" class="btn btn-outline-primary fw-semibold" id="btnCheckCoupon">Áp dụng</button>
                            </div>
                            <div id="couponFeedback" class="small mt-1"></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small">Ghi chú</label>
                            <input type="text" name="note" class="form-control form-control-sm" placeholder="Ghi chú thêm...">
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3 pt-2 border-top">
                            <span class="oswald-font fs-5 text-uppercase">TỔNG TIỀN:</span>
                            <span class="fs-4 fw-bold text-danger" id="grandTotalText">0đ</span>
                        </div>

                        <button type="submit" class="btn btn-beta-buy w-100 py-2">
                            TIẾP TỤC THANH TOÁN <i class="bi bi-arrow-right-circle ms-1"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const bookingForm = document.getElementById('bookingForm');
        const csrfToken = bookingForm ? (bookingForm.querySelector('input[name="_token"]')?.value || '') : '';
        const showId = bookingForm ? parseInt(bookingForm.querySelector('input[name="show_id"]')?.value || '0', 10) : 0;
        const seatCheckboxes = document.querySelectorAll('.seat-checkbox');
        const concessionInputs = document.querySelectorAll('.concession-input');
        const selectedSeatList = document.getElementById('selectedSeatList');
        const seatSubtotalText = document.getElementById('seatSubtotalText');
        const concessionTotalText = document.getElementById('concessionTotalText');
        const grandTotalText = document.getElementById('grandTotalText');
        const couponCodeInput = document.getElementById('couponCodeInput');
        const btnCheckCoupon = document.getElementById('btnCheckCoupon');
        const couponFeedback = document.getElementById('couponFeedback');
        const discountRow = document.getElementById('discountRow');
        const discountAmountText = document.getElementById('discountAmountText');
        const lastSyncTimeText = document.getElementById('lastSyncTimeText');
        const seatConflictAlert = document.getElementById('seatConflictAlert');

        let currentDiscount = 0;
        let isTogglingSeat = false;
        let conflictTimer = null;

        // Sinh mã định danh riêng cho từng tab trình duyệt (lưu trong sessionStorage của riêng tab đó)
        // Nhờ đó kể cả khi mở 2 tab cùng 1 tài khoản hoặc 2 trình duyệt khác nhau, ghế chọn ở Tab 1 sẽ khóa ngay ở Tab 2
        let clientToken = sessionStorage.getItem('cinenow_seat_tab_token');
        if (!clientToken) {
            clientToken = 'tab_' + Date.now() + '_' + Math.random().toString(36).substring(2, 11);
            sessionStorage.setItem('cinenow_seat_tab_token', clientToken);
        }
        const clientTokenInput = document.getElementById('clientTokenInput');
        if (clientTokenInput) {
            clientTokenInput.value = clientToken;
        }

        function showConflictAlert(message) {
            if (!seatConflictAlert) return;
            seatConflictAlert.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i>' + message;
            seatConflictAlert.classList.remove('d-none');
            if (conflictTimer) clearTimeout(conflictTimer);
            conflictTimer = setTimeout(() => {
                seatConflictAlert.classList.add('d-none');
            }, 5000);
        }

        function computeSeatCssClass(seatTypeName, isSelectable, status, isChecked) {
            const typeStr = String(seatTypeName || '');
            const isCouple = /couple/i.test(typeStr);
            const isVip = /vip/i.test(typeStr);
            let cls = 'seat-box ';

            if (!isSelectable) {
                cls += (status === 'held') ? 'seat-held' : 'seat-booked';
                if (isCouple) cls += ' seat-couple';
            } else {
                if (isCouple) cls += 'seat-couple';
                else if (isVip) cls += 'seat-vip';
                else cls += 'seat-available';

                if (isChecked) {
                    cls += ' seat-selected';
                }
            }
            return cls;
        }

        function getOrderBeforeDiscount() {
            let seatSum = 0;
            let codes = [];
            seatCheckboxes.forEach(cb => {
                const label = cb.closest('.seat-box');
                const seatType = cb.dataset.type || label?.dataset.seatType || 'Standard';
                if (cb.disabled) {
                    cb.checked = false;
                }
                if (cb.checked) {
                    label?.classList.add('seat-selected');
                    codes.push(cb.dataset.code);
                    seatSum += parseFloat(cb.dataset.price || 0);
                } else {
                    label?.classList.remove('seat-selected');
                }
            });

            let conSum = 0;
            concessionInputs.forEach(inp => {
                const qty = parseInt(inp.value || '0', 10);
                if (qty > 0) {
                    conSum += qty * parseFloat(inp.dataset.price || 0);
                }
            });

            return {
                codes,
                seatSum,
                conSum,
                totalBefore: seatSum + conSum
            };
        }

        function recalc() {
            const {
                codes,
                seatSum,
                conSum,
                totalBefore
            } = getOrderBeforeDiscount();
            const finalTotal = Math.max(0, totalBefore - currentDiscount);

            selectedSeatList.textContent = codes.length ? codes.join(', ') : 'Chưa chọn';
            seatSubtotalText.textContent = seatSum.toLocaleString('vi-VN') + 'đ';
            concessionTotalText.textContent = conSum.toLocaleString('vi-VN') + 'đ';

            if (discountRow && discountAmountText) {
                if (currentDiscount > 0) {
                    discountRow.style.setProperty('display', 'flex', 'important');
                    discountAmountText.textContent = '-' + currentDiscount.toLocaleString('vi-VN') + 'đ';
                } else {
                    discountRow.style.setProperty('display', 'none', 'important');
                }
            }

            grandTotalText.textContent = finalTotal.toLocaleString('vi-VN') + 'đ';
        }

        // Áp dụng dữ liệu đồng bộ ghế thời gian thực từ Server lên giao diện
        function applyRealtimeSeats(seats, serverTime) {
            if (lastSyncTimeText && serverTime) {
                lastSyncTimeText.textContent = serverTime;
            }
            if (!Array.isArray(seats)) return;

            let lostSeats = [];
            seats.forEach(seat => {
                const label = document.querySelector(`[data-seat-box="${seat.id}"]`);
                if (!label) return;
                const cb = label.querySelector('.seat-checkbox');
                if (!cb) return;

                const isSelectable = (seat.status === 'available') || (seat.status === 'held' && seat.is_mine);

                // Nếu tab hiện tại đang tích chọn ghế này nhưng người khác vừa nhanh tay đặt/giữ mất
                if (cb.checked && !isSelectable) {
                    cb.checked = false;
                    lostSeats.push(seat.seat_code);
                } else if (!cb.checked && seat.status === 'held' && seat.is_mine) {
                    cb.checked = true;
                }

                cb.disabled = !isSelectable;
                label.className = computeSeatCssClass(seat.seat_type_name, isSelectable, seat.status, cb.checked);

                let titleText = `${seat.seat_code} (${seat.seat_type_name}) - ${Number(seat.price).toLocaleString('vi-VN')}đ`;
                if (seat.status === 'held' && seat.is_mine) {
                    titleText += ' - Đang được bạn chọn giữ';
                } else if (seat.status === 'held') {
                    titleText += ' - Đang được người khác chọn';
                } else if (seat.status === 'booked') {
                    titleText += ' - Đã bán';
                }
                label.title = titleText;
            });

            if (lostSeats.length > 0) {
                showConflictAlert(`Ghế <strong>${lostSeats.join(', ')}</strong> vừa được người khác chọn hoặc đặt chỗ!`);
            }

            recalc();
        }

        // Gửi yêu cầu khóa/nhả ghế tức thời ngay khi người dùng click chọn ghế
        function toggleSeatOnServer(cb) {
            if (!showId) return;
            const seatId = parseInt(cb.value, 10);
            const action = cb.checked ? 'select' : 'release';
            isTogglingSeat = true;

            fetch('?route=api/seats/toggle&_t=' + Date.now(), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        _token: csrfToken,
                        show_id: showId,
                        show_seat_id: seatId,
                        action: action,
                        client_token: clientToken
                    })
                })
                .then(res => res.json())
                .then(json => {
                    if (!json.success) {
                        cb.checked = false;
                        showConflictAlert(json.message || `Ghế ${cb.dataset.code} vừa có người chọn.`);
                    }
                    if (json.seats) {
                        applyRealtimeSeats(json.seats, json.server_time);
                    } else {
                        recalc();
                    }
                })
                .catch(() => {
                    recalc();
                })
                .finally(() => {
                    isTogglingSeat = false;
                });
        }

        // Tự động đồng bộ trạng thái ghế liên tục mỗi 1.5 giây (kể cả khi đặt 2 cửa sổ cạnh nhau)
        function pollSeatStatuses() {
            if (!showId || isTogglingSeat) return;
            fetch(`?route=api/seats/status&show_id=${showId}&client_token=${encodeURIComponent(clientToken)}&_t=${Date.now()}`, {
                    cache: 'no-store'
                })
                .then(res => res.json())
                .then(json => {
                    if (json && json.success && Array.isArray(json.seats)) {
                        applyRealtimeSeats(json.seats, json.server_time);
                    }
                })
                .catch(() => {});
        }

        if (showId > 0) {
            pollSeatStatuses();
            setInterval(pollSeatStatuses, 1500);
            window.addEventListener('focus', pollSeatStatuses);
            document.addEventListener('visibilitychange', function() {
                if (!document.hidden) pollSeatStatuses();
            });
        }

        if (btnCheckCoupon && couponCodeInput) {
            btnCheckCoupon.addEventListener('click', function() {
                const code = couponCodeInput.value.trim();
                const {
                    totalBefore
                } = getOrderBeforeDiscount();
                if (!code) {
                    currentDiscount = 0;
                    couponFeedback.className = 'small mt-1 text-danger';
                    couponFeedback.textContent = 'Vui lòng nhập mã giảm giá.';
                    recalc();
                    return;
                }

                btnCheckCoupon.disabled = true;
                fetch('?route=api/coupon/check', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            code: code,
                            order_amount: totalBefore
                        })
                    })
                    .then(res => res.json())
                    .then(json => {
                        if (json.success) {
                            currentDiscount = parseFloat(json.discount_amount || 0);
                            couponFeedback.className = 'small mt-1 text-success fw-semibold';
                            couponFeedback.textContent = json.message;
                        } else {
                            currentDiscount = 0;
                            couponFeedback.className = 'small mt-1 text-danger';
                            couponFeedback.textContent = json.message || 'Mã không hợp lệ.';
                        }
                        recalc();
                    })
                    .catch(() => {
                        couponFeedback.className = 'small mt-1 text-danger';
                        couponFeedback.textContent = 'Không thể kiểm tra mã lúc này.';
                    })
                    .finally(() => {
                        btnCheckCoupon.disabled = false;
                    });
            });
        }

        if (bookingForm) {
            bookingForm.addEventListener('submit', function(e) {
                const {
                    codes
                } = getOrderBeforeDiscount();
                if (codes.length === 0) {
                    e.preventDefault();
                    alert('Vui lòng chọn ít nhất 1 ghế trên sơ đồ trước khi tiếp tục thanh toán.');
                }
            });
        }

        seatCheckboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                if (cb.disabled) {
                    cb.checked = false;
                    return;
                }
                recalc();
                toggleSeatOnServer(cb);
            });
        });
        concessionInputs.forEach(inp => inp.addEventListener('input', recalc));
        recalc();
    });
</script>