<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Models\BookingModel;
use App\Models\EngagementModel;
use App\Models\GroupBookingModel;
use App\Models\PaymentWalletModel;
use App\Models\ShowModel;
use PHPMailer\PHPMailer\PHPMailer;

// Nếu dùng Composer thì bật dòng này:
require_once __DIR__ . '/../../vendor/autoload.php';

class BookingController extends BaseController
{
    private function getEnvConfig(string $key, string $default = ''): string
    {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return (string) $val;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string) $_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return (string) $_SERVER[$key];
        }
        return $default;
    }

    public function selectSeats(): void
    {
        $user = $this->requireAuth();
        $showIdInput = $_GET['show_id'] ?? null;
        $showId = is_string($showIdInput) || is_int($showIdInput)
            ? filter_var($showIdInput, FILTER_VALIDATE_INT)
            : false;
        $showId = $showId === false ? 0 : (int) $showId;

        $showModel = new ShowModel();
        $bookingModel = new BookingModel();
        $engagementModel = new EngagementModel();

        $show = $showModel->findShowWithDetails($showId);
        if (
            !$show ||
            !in_array($show['status'], ['scheduled', 'selling'], true) ||
            strtotime($show['start_time']) <= time()
        ) {
            $this->setFlash('danger', 'Suất chiếu không tồn tại, đã bắt đầu hoặc đã đóng bán.');
            $this->redirect('?route=home');
        }

        $showModel->releaseExpiredHeldSeats($showId);
        $showSeats = $showModel->getShowSeats($showId);
        $activePendingBooking = $bookingModel->findActivePendingBooking((int) $user['id'], $showId);
        $concessions = $engagementModel->getActiveConcessions();
        $coupons = $engagementModel->getActiveCoupons();

        $this->view('booking/select_seats', [
            'pageTitle' => 'Chọn ghế - ' . $show['movie_title'],
            'show' => $show,
            'showSeats' => $showSeats,
            'activePendingBooking' => $activePendingBooking,
            'concessions' => $concessions,
            'coupons' => $coupons,
            'user' => $user,
        ]);
    }

    public function create(): void
    {
        $user = $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('?route=home');
        }

        $showIdInput = $_POST['show_id'] ?? null;
        $showId = is_string($showIdInput) || is_int($showIdInput)
            ? filter_var($showIdInput, FILTER_VALIDATE_INT)
            : false;
        $showId = $showId === false ? 0 : (int) $showId;
        $showSeatIds = $_POST['show_seat_ids'] ?? [];
        $showSeatIds = is_array($showSeatIds) ? $showSeatIds : [];
        $concessions = $_POST['concessions'] ?? [];
        $concessions = is_array($concessions) ? $concessions : [];
        $couponInput = $_POST['coupon_code'] ?? '';
        $noteInput = $_POST['note'] ?? '';
        $couponCode = is_string($couponInput) ? trim($couponInput) : '';
        $note = is_string($noteInput) ? trim($noteInput) : '';

        try {
            $bookingModel = new BookingModel();
            $booking = $bookingModel->createPendingBooking(
                (int) $user['id'],
                $showId,
                $showSeatIds,
                $concessions,
                $couponCode ?: null,
                $note ?: null
            );

            $this->redirect('?route=booking/checkout&id=' . $booking['id']);
        } catch (\Throwable $e) {
            $this->setFlash('danger', $e->getMessage());
            $this->redirect('?route=booking/seats&show_id=' . $showId);
        }
    }

    public function checkout(): void
    {
        $user = $this->requireAuth();
        $bookingIdInput = $_GET['id'] ?? null;
        $bookingId = is_string($bookingIdInput) || is_int($bookingIdInput)
            ? filter_var($bookingIdInput, FILTER_VALIDATE_INT)
            : false;
        $bookingId = $bookingId === false ? 0 : (int) $bookingId;

        $bookingModel = new BookingModel();
        $paymentWalletModel = new PaymentWalletModel();

        $booking = $bookingModel->findBookingFull($bookingId);
        $groupModel = new GroupBookingModel();
        $group = $booking ? $groupModel->getGroupForBooking($bookingId) : null;
        $isGroupMember = $group && $groupModel->isGroupMember((int) $group['id'], (int) $user['id']);
        if (!$booking || ((int) $booking['user_id'] !== (int) $user['id'] && !$isGroupMember)) {
            $this->setFlash('danger', 'Không tìm thấy đơn đặt vé.');
            $this->redirect('?route=booking/my');
        }
        if ($group && $group['payment_mode'] === 'split' && $group['status'] === 'pending_payment') {
            $this->redirect('?route=booking/group&code=' . urlencode($group['invite_code']));
        }
        if ($group && $group['status'] !== 'paid' && (int) $booking['user_id'] !== (int) $user['id']) {
            $this->redirect('?route=booking/group&code=' . urlencode($group['invite_code']));
        }

        if ($booking['status'] === 'pending') {
            (new ShowModel())->releaseExpiredHeldSeats((int) $booking['show_id']);
            $booking = $bookingModel->findBookingFull($bookingId);
        }

        $paymentMethods = $booking['status'] === 'pending'
            ? $paymentWalletModel->getActivePaymentMethods()
            : [];
        $wallet = $booking['status'] === 'pending'
            ? $paymentWalletModel->getOrCreateWallet((int) $user['id'])
            : null;

        $this->view('booking/checkout', [
            'pageTitle' => 'Thanh toán & Vé #' . $booking['booking_code'],
            'booking' => $booking,
            'paymentMethods' => $paymentMethods,
            'wallet' => $wallet,
        ]);
    }

    public function pay(): void
    {
        $user = $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('?route=booking/my');
        }

        $bookingIdInput = $_POST['booking_id'] ?? null;
        $bookingId = is_string($bookingIdInput) || is_int($bookingIdInput)
            ? filter_var($bookingIdInput, FILTER_VALIDATE_INT)
            : false;
        $bookingId = $bookingId === false ? 0 : (int) $bookingId;
        $paymentMethodInput = $_POST['payment_method_id'] ?? null;
        $paymentMethodId = is_string($paymentMethodInput) || is_int($paymentMethodInput)
            ? filter_var($paymentMethodInput, FILTER_VALIDATE_INT)
            : false;
        $paymentMethodId = $paymentMethodId === false ? 0 : (int) $paymentMethodId;

        $bookingModel = new BookingModel();

        $booking = $bookingModel->findBookingFull($bookingId);
        if (!$booking || (int) $booking['user_id'] !== (int) $user['id']) {
            $this->setFlash('danger', 'Đơn hàng không hợp lệ.');
            $this->redirect('?route=booking/my');
        }
        $group = (new GroupBookingModel())->getGroupForBooking($bookingId);
        if ($group && $group['payment_mode'] === 'split' && $group['status'] === 'pending_payment') {
            $this->redirect('?route=booking/group&code=' . urlencode($group['invite_code']));
        }

        try {
            $bookingModel->confirmBookingAndIssueTickets($bookingId, $paymentMethodId);
            (new GroupBookingModel())->markSharedGroupPaid($bookingId);

            $updatedBooking = $bookingModel->findBookingFull($bookingId);

            $mailSent = false;
            $smtpHost = $this->getEnvConfig('MAIL_SMTP_HOST');
            $smtpUsername = $this->getEnvConfig('MAIL_SMTP_USERNAME');
            $smtpPassword = $this->getEnvConfig('MAIL_SMTP_PASSWORD');
            $fromEmail = $this->getEnvConfig('MAIL_FROM_EMAIL', $smtpUsername);
            $recipientEmail = trim((string) ($user['email'] ?? ''));

            if (
                filter_var($recipientEmail, FILTER_VALIDATE_EMAIL) &&
                $smtpHost !== '' &&
                $smtpUsername !== '' &&
                $smtpPassword !== '' &&
                filter_var($fromEmail, FILTER_VALIDATE_EMAIL)
            ) {
                try {
                    $mail = new PHPMailer(true);
                    $mail->isSMTP();
                    $mail->Host = $smtpHost;
                    $mail->SMTPAuth = true;
                    $mail->Username = $smtpUsername;
                    $mail->Password = $smtpPassword;
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port = (int) ($this->getEnvConfig('MAIL_SMTP_PORT', '587'));
                    $mail->Timeout = 8;
                    $mail->CharSet = 'UTF-8';

                    $customerName = $user['name'] ?? $user['full_name'] ?? 'Khách hàng';
                    $mail->setFrom($fromEmail, $this->getEnvConfig('MAIL_FROM_NAME', 'CineNow Cinema'));
                    $mail->addAddress($recipientEmail, (string) $customerName);

                    $orderCode = (string) ($updatedBooking['booking_code'] ?? '');
                    $movieTitle = (string) ($updatedBooking['movie_title'] ?? '');
                    $roomName = (string) ($updatedBooking['room_name'] ?? '');
                    $showTime = (string) ($updatedBooking['start_time'] ?? '');
                    $ticketCode = $orderCode;
                    $seatNames = [];
                    foreach ($updatedBooking['seats'] ?? [] as $ticket) {
                        $seatNames[] = (string) ($ticket['seat_code'] ?? $ticket['seat_number'] ?? '');
                        $ticketCode = (string) ($ticket['ticket_code'] ?? $ticketCode);
                    }
                    $seatsText = $seatNames ? implode(', ', $seatNames) : 'Không có thông tin';
                    $totalAmount = number_format((float) ($updatedBooking['total_amount'] ?? 0), 0, ',', '.') . ' đ';
                    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

                    $mail->isHTML(true);
                    $mail->Subject = '[CineNow] Đặt vé thành công - Đơn hàng #' . $orderCode;
                    $mail->Body = '<h2>Đặt vé thành công — CineNow</h2>'
                        . '<p>Xin chào ' . $escape((string) $customerName) . ', đặt vé và thanh toán của bạn đã hoàn tất.</p>'
                        . '<p><strong>Mã đơn:</strong> ' . $escape($orderCode) . '<br>'
                        . '<strong>Phim:</strong> ' . $escape($movieTitle) . '<br>'
                        . '<strong>Phòng:</strong> ' . $escape($roomName) . '<br>'
                        . '<strong>Suất chiếu:</strong> ' . $escape($showTime) . '<br>'
                        . '<strong>Ghế:</strong> ' . $escape($seatsText) . '<br>'
                        . '<strong>Tổng thanh toán:</strong> ' . $escape($totalAmount) . '</p>'
                        . '<p>Mã vé: <strong>' . $escape($ticketCode) . '</strong></p>';
                    $mail->AltBody = "Đặt vé thành công!\nMã đơn: {$orderCode}\nPhim: {$movieTitle}\nPhòng: {$roomName}\nSuất chiếu: {$showTime}\nGhế: {$seatsText}\nTổng thanh toán: {$totalAmount}\nMã vé: {$ticketCode}";
                    $mail->send();
                    $mailSent = true;
                } catch (\Throwable $mailError) {
                    error_log('[CineNow mail] ' . $mailError->getMessage());
                }
            }

            $flashMessage = 'Đặt vé thành công! Vé điện tử và mã QR đã được phát hành.';
            if ($mailSent) {
                $flashMessage .= ' Email xác nhận đã được gửi về ' . $recipientEmail . '.';
            }

            $this->setFlash('success', $flashMessage);
            $this->redirect('?route=booking/checkout&id=' . $bookingId . '&just_paid=1');
        } catch (\Throwable $e) {
            $this->setFlash('danger', 'Lỗi thanh toán: ' . $e->getMessage());
            $this->redirect('?route=booking/checkout&id=' . $bookingId);
        }
    }

    public function myBookings(): void
    {
        $user = $this->requireAuth();
        $bookingModel = new BookingModel();
        $bookings = $bookingModel->getUserBookings((int) $user['id']);

        $this->view('booking/my_bookings', [
            'pageTitle' => 'Vé đã đặt của tôi',
            'bookings' => $bookings,
        ]);
    }
}