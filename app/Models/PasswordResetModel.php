<?php

namespace App\Models;

use App\Core\BaseModel;

class PasswordResetModel extends BaseModel
{
    protected string $table = 'password_resets';

    /**
     * Tạo yêu cầu OTP mới trong transaction, đồng thời áp dụng cooldown và vô hiệu hóa mã cũ.
     */
    public function createRequest(int $userId, string $otp, int $otpMinutes = 5): array
    {
        $this->db->beginTransaction();
        try {
            // Khóa yêu cầu mới nhất để tuần tự hóa việc gửi lại cho cùng một tài khoản.
            $stmt = $this->db->prepare(
                'SELECT id, last_sent_at
                 FROM password_resets
                 WHERE user_id = :user_id
                 ORDER BY id DESC
                 LIMIT 1
                 FOR UPDATE'
            );
            $stmt->execute(['user_id' => $userId]);
            $latest = $stmt->fetch();

            if ($latest) {
                // Chặn gửi lại nếu chưa đủ 60 giây kể từ lần gửi gần nhất.
                $secondsSinceSent = time() - strtotime((string) $latest['last_sent_at']);
                if ($secondsSinceSent >= 0 && $secondsSinceSent < 60) {
                    $this->db->rollBack();
                    return ['ok' => false, 'wait_seconds' => 60 - $secondsSinceSent];
                }

                // Mã cũ không còn được dùng sau khi yêu cầu mới được tạo.
                $invalidate = $this->db->prepare(
                    'UPDATE password_resets
                     SET used_at = COALESCE(used_at, NOW()), updated_at = NOW()
                     WHERE user_id = :user_id AND used_at IS NULL'
                );
                $invalidate->execute(['user_id' => $userId]);
            }

            // Chỉ lưu password hash của OTP; không lưu mã gốc vào database.
            $otpHash = password_hash($otp, PASSWORD_DEFAULT);
            if ($otpHash === false) {
                throw new \RuntimeException('Could not hash OTP.');
            }

            // CSDL tự tính thời điểm hết hạn để lưu cùng một mốc thời gian nhất quán.
            $insert = $this->db->prepare(
                'INSERT INTO password_resets
                    (user_id, otp_hash, expires_at, used_at, attempts, last_sent_at, created_at, updated_at)
                 VALUES
                    (:user_id, :otp_hash, DATE_ADD(NOW(), INTERVAL :otp_minutes MINUTE), NULL, 0, NOW(), NOW(), NOW())'
            );
            $insert->bindValue(':user_id', $userId, \PDO::PARAM_INT);
            $insert->bindValue(':otp_hash', $otpHash);
            $insert->bindValue(':otp_minutes', $otpMinutes, \PDO::PARAM_INT);
            $insert->execute();
            $requestId = (int) $this->db->lastInsertId();
            $this->db->commit();

            return ['ok' => true, 'request_id' => $requestId, 'wait_seconds' => 60];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // Tìm một request theo cả ID và user ID để ràng buộc với đúng tài khoản.
    public function findRequest(int $requestId, int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM password_resets
             WHERE id = :id AND user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute(['id' => $requestId, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // Lấy request theo ID nội bộ đã lưu trong session để kiểm tra resend.
    public function getRequestById(int $requestId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM password_resets WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $requestId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Kiểm tra OTP một lần dưới row lock để tránh hai request đồng thời vượt giới hạn thử.
     * Khi OTP đúng, sinh reset token thô để controller giữ trong session và chỉ lưu hash ở DB.
     */
    public function verifyOtp(int $requestId, string $otp): array
    {
        $this->db->beginTransaction();
        try {
            // FOR UPDATE làm cho việc kiểm tra và tăng số lần thử diễn ra tuần tự.
            $stmt = $this->db->prepare(
                'SELECT * FROM password_resets WHERE id = :id FOR UPDATE'
            );
            $stmt->execute(['id' => $requestId]);
            $request = $stmt->fetch();
            // Từ chối request không tồn tại, đã bị vô hiệu hóa, quá hạn hoặc vượt giới hạn thử.
            if (!$request) {
                $this->db->rollBack();
                return ['ok' => false, 'reason' => 'missing'];
            }
            if ($request['used_at'] !== null) {
                $this->db->rollBack();
                return ['ok' => false, 'reason' => 'used'];
            }
            if (strtotime((string) $request['expires_at']) <= time()) {
                $this->db->rollBack();
                return ['ok' => false, 'reason' => 'expired'];
            }
            if ((int) $request['attempts'] >= 5) {
                $this->db->rollBack();
                return ['ok' => false, 'reason' => 'locked'];
            }
            if (!password_verify($otp, (string) $request['otp_hash'])) {
                // Ghi nhận OTP sai; lần sai thứ năm sẽ khóa request hiện tại.
                $attempts = (int) $request['attempts'] + 1;
                $isLocked = $attempts >= 5;
                $update = $this->db->prepare(
                    'UPDATE password_resets
                     SET attempts = :attempts,
                         used_at = ' . ($isLocked ? 'COALESCE(used_at, NOW())' : 'used_at') . ',
                         updated_at = NOW()
                     WHERE id = :id'
                );
                $update->execute(['attempts' => $attempts, 'id' => $requestId]);
                $this->db->commit();
                return [
                    'ok' => false,
                    'reason' => $isLocked ? 'locked' : 'wrong',
                    'attempts' => $attempts,
                ];
            }

            // Token 256-bit dùng riêng cho bước đổi mật khẩu; chỉ hash của nó được lưu lại.
            $resetToken = bin2hex(random_bytes(32));
            $resetTokenHash = hash('sha256', $resetToken);
            $update = $this->db->prepare(
                'UPDATE password_resets
                 SET verified_at = NOW(),
                     reset_token_hash = :token_hash,
                     reset_token_expires_at = DATE_ADD(NOW(), INTERVAL 10 MINUTE),
                     updated_at = NOW()
                 WHERE id = :id'
            );
            $update->execute(['token_hash' => $resetTokenHash, 'id' => $requestId]);
            $this->db->commit();

            return [
                'ok' => true,
                'token' => $resetToken,
                'user_id' => (int) $request['user_id'],
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // Vô hiệu hóa request khi email gửi thất bại để OTP chưa được nhận không thể dùng.
    public function invalidateRequest(int $requestId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE password_resets
             SET used_at = COALESCE(used_at, NOW()), updated_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute(['id' => $requestId]);
    }

    // Tính thời gian còn phải chờ trước khi cho phép gửi lại OTP.
    public function getResendWait(int $requestId): int
    {
        $stmt = $this->db->prepare(
            'SELECT GREATEST(0, 60 - TIMESTAMPDIFF(SECOND, last_sent_at, NOW()))
             FROM password_resets
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $requestId]);
        return (int) ($stmt->fetchColumn() ?: 0);
    }

    /**
     * Đổi mật khẩu trong một transaction sau khi xác thực token, thời hạn và trạng thái sử dụng.
     */
    public function resetPassword(int $requestId, string $resetToken, string $passwordHash): array
    {
        $this->db->beginTransaction();
        try {
            // So sánh bằng hash và khóa request để không thể sử dụng token đồng thời hai lần.
            $tokenHash = hash('sha256', $resetToken);
            $stmt = $this->db->prepare(
                'SELECT * FROM password_resets
                 WHERE id = :id AND reset_token_hash = :token_hash
                 FOR UPDATE'
            );
            $stmt->execute(['id' => $requestId, 'token_hash' => $tokenHash]);
            $request = $stmt->fetch();
            if (!$request) {
                $this->db->rollBack();
                return ['ok' => false, 'reason' => 'invalid'];
            }
            if ($request['used_at'] !== null) {
                $this->db->rollBack();
                return ['ok' => false, 'reason' => 'used'];
            }
            if ($request['verified_at'] === null) {
                $this->db->rollBack();
                return ['ok' => false, 'reason' => 'unverified'];
            }
            if (strtotime((string) $request['reset_token_expires_at']) <= time()) {
                $this->db->rollBack();
                return ['ok' => false, 'reason' => 'expired'];
            }

            // Cập nhật đúng tài khoản và xóa remember token cũ trong cùng transaction.
            $userId = (int) $request['user_id'];
            $updateUser = $this->db->prepare(
                'UPDATE users
                 SET password = :password, remember_token = NULL, updated_at = NOW()
                 WHERE id = :id'
            );
            $updateUser->execute(['password' => $passwordHash, 'id' => $userId]);

            $consume = $this->db->prepare(
                'UPDATE password_resets
                 SET used_at = NOW(), updated_at = NOW()
                 WHERE id = :id'
            );
            $consume->execute(['id' => $requestId]);

            // Thu hồi mọi yêu cầu reset khác còn hiệu lực của cùng tài khoản.
            $invalidate = $this->db->prepare(
                'UPDATE password_resets
                 SET used_at = COALESCE(used_at, NOW()), updated_at = NOW()
                 WHERE user_id = :user_id AND used_at IS NULL'
            );
            $invalidate->execute(['user_id' => $userId]);

            $this->db->commit();
            return ['ok' => true, 'user_id' => $userId];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
