<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Models\PasswordResetModel;
use App\Models\UserModel;
use App\Services\MailService;

class ForgotPasswordController extends BaseController
{
    // Luôn phản hồi giống nhau để người lạ không dò được email nào có tài khoản.
    private const GENERIC_MESSAGE = 'Nếu email tồn tại trong hệ thống, mã xác thực đã được gửi. Vui lòng kiểm tra hộp thư.';

    public function forgot(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Chỉ nhận email hợp lệ trước khi truy vấn tài khoản.
            $emailInput = $_POST['email'] ?? '';
            if (!is_string($emailInput) || strlen(trim($emailInput)) > 150 || !filter_var(trim($emailInput), FILTER_VALIDATE_EMAIL)) {
                $this->setFlash('danger', 'Vui lòng nhập địa chỉ email hợp lệ.');
                $this->redirect('?route=forgot-password');
            }

            // Chuẩn hóa email và chỉ gửi OTP cho tài khoản đang hoạt động.
            $email = strtolower(trim($emailInput));
            $user = (new UserModel())->findByEmail($email);

            if ($user && ($user['status'] ?? '') === 'active') {
                try {
                    // random_int tạo mã an toàn; str_pad giữ đủ 6 chữ số kể cả khi mã bắt đầu bằng 0.
                    $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                    $resetModel = new PasswordResetModel();
                    // Model hash OTP, áp dụng giới hạn gửi lại và lưu thời hạn 5 phút.
                    $created = $resetModel->createRequest((int) $user['id'], $otp, 5);

                    if ($created['ok']) {
                        try {
                            // Chỉ gắn yêu cầu với session sau khi SMTP chấp nhận gửi email.
                            (new MailService())->sendPasswordResetOtp(
                                $email,
                                (string) ($user['name'] ?? ''),
                                $otp
                            );
                            $_SESSION['password_reset'] = [
                                'request_id' => (int) $created['request_id'],
                                'user_id' => (int) $user['id'],
                                'email' => $email,
                            ];
                        } catch (\Throwable $e) {
                            // Ghi lỗi vận chuyển, không ghi OTP; mã chưa gửi được phải bị vô hiệu hóa.
                            error_log('[CineNow password reset] OTP email send failed: ' . $e->getMessage());
                            $resetModel->invalidateRequest((int) $created['request_id']);
                            unset($_SESSION['password_reset']);
                        }
                    }
                } catch (\Throwable $e) {
                    // Không để lỗi nội bộ tiết lộ trạng thái tài khoản hoặc thông tin nhạy cảm.
                }
            }

            // Email tồn tại và không tồn tại đều nhận cùng phản hồi.
            $this->setFlash('info', self::GENERIC_MESSAGE);
            $this->redirect('?route=verify-reset-otp');
        }

        // GET chỉ hiển thị biểu mẫu yêu cầu OTP.
        $this->view('auth/forgot-password', [
            'pageTitle' => 'Quên mật khẩu',
        ]);
    }

    public function resend(): void
    {
        // Danh tính tài khoản và request lấy từ session server, không tin user_id gửi từ client.
        if (($_SESSION['password_reset']['user_id'] ?? 0) <= 0) {
            $this->setFlash('warning', 'Vui lòng nhập email để bắt đầu đặt lại mật khẩu.');
            $this->redirect('?route=forgot-password');
        }

        $userId = (int) $_SESSION['password_reset']['user_id'];
        $requestId = (int) ($_SESSION['password_reset']['request_id'] ?? 0);
        $resetModel = new PasswordResetModel();

        // Bảo đảm cách nhau ít nhất 60 giây giữa hai lần gửi mã.
        if ($requestId > 0) {
            $wait = $resetModel->getResendWait($requestId);
            if ($wait > 0) {
                $this->setFlash('warning', 'Vui lòng chờ ' . $wait . ' giây trước khi gửi lại mã.');
                $this->redirect('?route=verify-reset-otp');
            }
        }

        // Đối chiếu request trong database với tài khoản đã gắn vào session.
        $user = (new UserModel())->findByEmail((string) ($_SESSION['password_reset']['email'] ?? ''));
        $request = $requestId > 0 ? $resetModel->getRequestById($requestId) : null;
        if (!$user || !$request || (int) $request['user_id'] !== $userId) {
            $this->setFlash('warning', 'Phiên đặt lại mật khẩu đã hết hiệu lực. Vui lòng bắt đầu lại.');
            unset($_SESSION['password_reset']);
            $this->redirect('?route=forgot-password');
        }

        try {
            // Request mới sẽ thay thế các request còn hiệu lực trước đó.
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $created = $resetModel->createRequest($userId, $otp, 5);
            if (!$created['ok']) {
                $this->setFlash('warning', 'Vui lòng chờ ' . (int) $created['wait_seconds'] . ' giây trước khi gửi lại mã.');
                $this->redirect('?route=verify-reset-otp');
            }

            try {
                // Gửi đến email đọc từ database; không cho client đổi địa chỉ nhận mã.
                (new MailService())->sendPasswordResetOtp(
                    (string) $user['email'],
                    (string) ($user['name'] ?? ''),
                    $otp
                );
                $_SESSION['password_reset']['request_id'] = (int) $created['request_id'];
                $this->setFlash('success', 'Đã gửi lại mã xác thực mới.');
            } catch (\Throwable $e) {
                // Không giữ request có OTP chưa gửi được; không ghi mã vào log.
                error_log('[CineNow password reset] OTP resend failed: ' . $e->getMessage());
                $resetModel->invalidateRequest((int) $created['request_id']);
                unset($_SESSION['password_reset']);
                $this->setFlash('danger', 'Không thể gửi email lúc này. Vui lòng thử lại sau.');
            }
        } catch (\Throwable $e) {
            $this->setFlash('danger', 'Không thể gửi lại mã lúc này. Vui lòng thử lại sau.');
        }

        $this->redirect(isset($_SESSION['password_reset']) ? '?route=verify-reset-otp' : '?route=forgot-password');
    }

    public function verifyOtp(): void
    {
        // Chỉ xác minh request được tạo trong session hiện tại.
        $resetSession = $_SESSION['password_reset'] ?? null;
        if (!is_array($resetSession) || ($resetSession['request_id'] ?? 0) <= 0) {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $this->setFlash('warning', 'Phiên xác thực đã hết hiệu lực. Vui lòng yêu cầu mã mới.');
            }
            $this->view('auth/verify-reset-otp', [
                'pageTitle' => 'Xác thực mã OTP',
                'pending' => $_SERVER['REQUEST_METHOD'] !== 'POST',
                'waitSeconds' => 0,
            ]);
            return;
        }

        $requestId = (int) $resetSession['request_id'];
        $resetModel = new PasswordResetModel();
        $waitSeconds = $resetModel->getResendWait($requestId);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Kiểm tra hình dạng đầu vào trước khi thực hiện so khớp hash trong model.
            $otpInput = $_POST['otp'] ?? '';
            if (!is_string($otpInput) || !preg_match('/^\d{6}$/', $otpInput)) {
                $this->setFlash('danger', 'Vui lòng nhập đúng 6 chữ số của mã OTP.');
                $this->redirect('?route=verify-reset-otp');
            }

            try {
                // Model khóa bản ghi và kiểm tra hạn dùng, trạng thái, số lần thử và OTP.
                $result = $resetModel->verifyOtp($requestId, $otpInput);
                if ($result['ok']) {
                    // Token thô chỉ tồn tại trong session; database chỉ lưu hash của token.
                    $_SESSION['password_reset']['reset_token'] = $result['token'];
                    $_SESSION['password_reset']['reset_user_id'] = (int) $result['user_id'];
                    $_SESSION['password_reset']['verified'] = true;
                    $this->setFlash('success', 'Xác thực OTP thành công.');
                    $this->redirect('?route=reset-password');
                }

                // Chuyển kết quả kiểm tra thành thông báo phù hợp, không hiển thị chi tiết database.
                if (($result['reason'] ?? '') === 'wrong') {
                    $remaining = 5 - (int) ($result['attempts'] ?? 0);
                    $this->setFlash('danger', 'Mã OTP không chính xác. Còn ' . max(0, $remaining) . ' lần thử.');
                } elseif (($result['reason'] ?? '') === 'locked') {
                    unset($_SESSION['password_reset']);
                    $this->setFlash('danger', 'Bạn đã nhập sai quá 5 lần. Vui lòng yêu cầu mã OTP mới.');
                } elseif (($result['reason'] ?? '') === 'expired') {
                    $this->setFlash('warning', 'Mã OTP đã hết hạn. Vui lòng gửi lại mã mới.');
                } else {
                    unset($_SESSION['password_reset']);
                    $this->setFlash('warning', 'Mã OTP không còn hiệu lực. Vui lòng bắt đầu lại.');
                }
            } catch (\Throwable $e) {
                $this->setFlash('danger', 'Không thể xác thực mã lúc này. Vui lòng thử lại.');
            }

            $this->redirect('?route=verify-reset-otp');
        }

        $this->view('auth/verify-reset-otp', [
            'pageTitle' => 'Xác thực mã OTP',
            'pending' => true,
            'waitSeconds' => $waitSeconds,
        ]);
    }

    public function resetPassword(): void
    {
        // Chặn truy cập trực tiếp: cần có trạng thái OTP đã xác thực và reset token trong session.
        $resetSession = $_SESSION['password_reset'] ?? null;
        if (
            !is_array($resetSession)
            || empty($resetSession['verified'])
            || empty($resetSession['reset_token'])
            || (int) ($resetSession['request_id'] ?? 0) <= 0
        ) {
            $this->setFlash('warning', 'Bạn cần xác thực OTP thành công trước khi đặt lại mật khẩu.');
            $this->redirect('?route=forgot-password');
        }

        $requestId = (int) $resetSession['request_id'];
        $resetToken = (string) $resetSession['reset_token'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $password = $_POST['password'] ?? '';
            $confirmation = $_POST['password_confirmation'] ?? '';
            if (!is_string($password) || !is_string($confirmation)) {
                $this->setFlash('danger', 'Thông tin mật khẩu không hợp lệ.');
                $this->redirect('?route=reset-password');
            }

            // Kiểm tra phía server các điều kiện mật khẩu, không dựa riêng vào validation trình duyệt.
            $length = preg_match_all('/./us', $password);
            $valid = $length !== false
                && $length >= 8
                && preg_match('/[A-Z]/u', $password) === 1
                && preg_match('/[a-z]/u', $password) === 1
                && preg_match('/\d/u', $password) === 1
                && $password === $confirmation;

            if (!$valid) {
                $this->setFlash('danger', 'Mật khẩu cần ít nhất 8 ký tự, gồm chữ hoa, chữ thường, số và hai mật khẩu phải trùng khớp.');
                $this->redirect('?route=reset-password');
            }

            // Tạo hash trước khi chuyển model cập nhật trong transaction.
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            if ($passwordHash === false) {
                $this->setFlash('danger', 'Không thể mã hóa mật khẩu lúc này.');
                $this->redirect('?route=reset-password');
            }

            try {
                // Model xác thực token một lần, cập nhật mật khẩu và vô hiệu hóa các request liên quan.
                $result = (new PasswordResetModel())->resetPassword($requestId, $resetToken, $passwordHash);
                if (!$result['ok']) {
                    unset($_SESSION['password_reset']);
                    $message = ($result['reason'] ?? '') === 'expired'
                        ? 'Phiên đặt lại mật khẩu đã hết hạn. Vui lòng bắt đầu lại.'
                        : 'Phiên đặt lại mật khẩu không còn hiệu lực. Vui lòng bắt đầu lại.';
                    $this->setFlash('warning', $message);
                    $this->redirect('?route=forgot-password');
                }

                unset($_SESSION['password_reset']);
                // Không giữ phiên đăng nhập đang mở sau khi mật khẩu đã thay đổi.
                if (!empty($_SESSION['user'])) {
                    unset($_SESSION['user']);
                    session_regenerate_id(true);
                }
                $this->setFlash('success', 'Đổi mật khẩu thành công!');
                $this->redirect('?route=auth/login');
            } catch (\Throwable $e) {
                $this->setFlash('danger', 'Không thể đặt lại mật khẩu lúc này. Vui lòng thử lại.');
                $this->redirect('?route=reset-password');
            }
        }

        // GET chỉ được hiển thị form khi bước xác thực OTP đã hoàn tất.
        $this->view('auth/reset-password', [
            'pageTitle' => 'Đặt lại mật khẩu',
        ]);
    }
}
