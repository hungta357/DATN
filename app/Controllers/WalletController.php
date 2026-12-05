<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Models\PaymentWalletModel;

class WalletController extends BaseController
{
    public function index(): void
    {
        $user = $this->requireAuth();
        $walletModel = new PaymentWalletModel();

        $wallet = $walletModel->getOrCreateWallet((int) $user['id']);
        $transactions = $walletModel->getWalletTransactions((int) $wallet['id']);

        $this->view('wallet/index', [
            'pageTitle' => 'Ví nội bộ của tôi',
            'wallet' => $wallet,
            'transactions' => $transactions,
        ]);
    }

    public function deposit(): void
    {
        $user = $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $amount = (float) ($_POST['amount'] ?? 0);
            $note = trim($_POST['note'] ?? 'Nạp tiền vào ví nội bộ');
            $gatewayVerified = (string) ($_POST['gateway_verified'] ?? '0');
            $gatewayRef = trim((string) ($_POST['gateway_ref'] ?? ''));
            $paymentChannel = trim((string) ($_POST['payment_channel'] ?? 'VIETQR'));

            try {
                // Bắt buộc phải quét / xác nhận giao dịch thành công trước khi nạp
                if ($gatewayVerified !== '1' || $gatewayRef === '') {
                    throw new \Exception('Vui lòng quét mã QR và nhấn "Kiểm tra & xác nhận đã chuyển khoản" trước khi nạp tiền vào ví.');
                }

                if (!preg_match('/^TX[A-Z0-9]{8,}$/i', $gatewayRef)) {
                    throw new \Exception('Mã giao dịch không hợp lệ. Vui lòng tạo lại mã QR và xác nhận lại.');
                }

                $walletModel = new PaymentWalletModel();
                $fullNote = $note . ' | Kênh: ' . $paymentChannel . ' | Mã GD: ' . $gatewayRef;
                $walletModel->deposit((int) $user['id'], $amount, $fullNote);
                $this->setFlash('success', 'Xác nhận quét thành công! Đã nạp ' . number_format($amount) . 'đ vào Ví nội bộ.');
            } catch (\Throwable $e) {
                $this->setFlash('danger', $e->getMessage());
            }
        }
        $this->redirect('?route=wallet');
    }
}
