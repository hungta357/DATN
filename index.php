<?php

// Session an toàn hơn: hạn chế session fixation và truy cập cookie từ JavaScript.
$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
session_start();

if (empty($_SESSION['_token'])) {
    $_SESSION['_token'] = bin2hex(random_bytes(32));
}

// Bảo vệ mọi biểu mẫu POST khỏi CSRF. Các form trong Views đều có trường _token.
// Hỗ trợ cả JSON payload hoặc header X-CSRF-TOKEN cho các API call.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $routeCheck = $_GET['route'] ?? '';
    $submittedToken = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($submittedToken === '' && str_starts_with((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
        $jsonInput = json_decode(file_get_contents('php://input') ?: '', true);
        if (is_array($jsonInput) && isset($jsonInput['_token'])) {
            $submittedToken = $jsonInput['_token'];
        }
    }
    $isExemptApi = in_array($routeCheck, ['api/coupon/check'], true);
    if (!$isExemptApi && (!is_string($submittedToken) || !hash_equals($_SESSION['_token'], $submittedToken))) {
        if (str_starts_with($routeCheck, 'api/')) {
            http_response_code(419);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        http_response_code(419);
        exit('Phiên làm việc đã hết hạn hoặc yêu cầu không hợp lệ. Vui lòng tải lại trang và thử lại.');
    }
}

$config = require __DIR__ . '/config/config.php';
date_default_timezone_set($config['app']['timezone'] ?? 'Asia/Ho_Chi_Minh');

// PSR-4 style autoloader cho namespace App\
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/app/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

use App\Controllers\AdminController;
use App\Controllers\ApiController;
use App\Controllers\AuthController;
use App\Controllers\BookingController;
use App\Controllers\HomeController;
use App\Controllers\GroupBookingController;
use App\Controllers\MaintenanceController;
use App\Controllers\IncidentController;
use App\Controllers\StaffShiftController;
use App\Controllers\TicketSecurityController;
use App\Controllers\WalletController;
use App\Controllers\ForgotPasswordController;

$route = $_GET['route'] ?? 'home';
$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '';
$prettyRoutes = [
    '/forgot-password' => 'forgot-password',
    '/verify-reset-otp' => 'verify-reset-otp',
    '/reset-password' => 'reset-password',
];
if (empty($_GET['route']) && isset($prettyRoutes[$requestPath])) {
    $route = $prettyRoutes[$requestPath];
}

switch ($route) {
    // --- NHÁNH 1: AUTH / USERS ---
    case 'auth/login':
        (new AuthController())->login();
        break;
    case 'auth/register':
        (new AuthController())->register();
        break;
    case 'auth/account':
        (new AuthController())->account();
        break;
    case 'auth/logout':
        (new AuthController())->logout();
        break;
    case 'forgot-password':
        (new ForgotPasswordController())->forgot();
        break;
    case 'auth/password/resend':
        (new ForgotPasswordController())->resend();
        break;
    case 'verify-reset-otp':
        (new ForgotPasswordController())->verifyOtp();
        break;
    case 'reset-password':
        (new ForgotPasswordController())->resetPassword();
        break;

    // --- NHÁNH 2 & 7: TRANG CHỦ BETA CINEMA / LỊCH CHIẾU / GIÁ VÉ / ƯU ĐÃI / THÔNG TIN RẠP ---
    case 'home':
        (new HomeController())->index();
        break;
    case 'schedule':
        (new HomeController())->schedule();
        break;
    case 'prices':
        (new HomeController())->prices();
        break;
    case 'promotions':
        (new HomeController())->promotions();
        break;
    case 'about':
        (new HomeController())->about();
        break;
    case 'movie/detail':
        (new HomeController())->movieDetail();
        break;
    case 'movie/review':
        (new HomeController())->submitReview();
        break;
    case 'wishlist/toggle':
        (new HomeController())->toggleWishlist();
        break;
    case 'wishlist':
        (new HomeController())->wishlist();
        break;
    case 'notifications':
        (new HomeController())->notifications();
        break;

    // --- NHÁNH 3, 4, 5, 6, 7: SHOWS / SEATS / BOOKINGS / PAYMENTS / TICKETS ---
    case 'booking/seats':
        (new BookingController())->selectSeats();
        break;
    case 'booking/create':
        (new BookingController())->create();
        break;
    case 'booking/checkout':
        (new BookingController())->checkout();
        break;
    case 'booking/pay':
        (new BookingController())->pay();
        break;
    case 'booking/my':
        (new BookingController())->myBookings();
        break;
    case 'booking/group':
        (new GroupBookingController())->index();
        break;
    case 'booking/group/create':
        (new GroupBookingController())->create();
        break;
    case 'booking/group/join':
        (new GroupBookingController())->join();
        break;
    case 'booking/group/seat':
        (new GroupBookingController())->assignSeat();
        break;
    case 'booking/group/finalize':
        (new GroupBookingController())->finalize();
        break;
    case 'booking/group/pay-share':
        (new GroupBookingController())->payShare();
        break;
    case 'incidents':
        (new IncidentController())->index();
        break;
    case 'incidents/create':
        (new IncidentController())->create();
        break;

    // --- NHÁNH 6: WALLET (VÍ NỘI BỘ) ---
    case 'wallet':
        (new WalletController())->index();
        break;
    case 'wallet/deposit':
        (new WalletController())->deposit();
        break;

    // --- QUẢN TRỊ TỔNG HỢP 7 NHÁNH (ADMIN & STAFF) ---
    case 'admin/login':
        (new AuthController())->adminLogin();
        break;
    case 'admin/logout':
        (new AuthController())->adminLogout();
        break;
    case 'admin':
        (new AdminController())->dashboard();
        break;
    case 'admin/password/change':
        (new AdminController())->changeAdminPassword();
        break;
    case 'admin/cinema/save':
        (new AdminController())->saveCinemaInfo();
        break;
    case 'admin/user/status':
        (new AdminController())->updateUserStatus();
        break;
    case 'admin/movie/save':
        (new AdminController())->saveMovie();
        break;
    case 'admin/movie/status':
        (new AdminController())->updateMovieStatus();
        break;
    case 'admin/movie/delete':
        (new AdminController())->deleteMovie();
        break;
    case 'admin/room/save':
        (new AdminController())->saveRoom();
        break;
    case 'admin/room/update':
        (new AdminController())->updateRoom();
        break;
    case 'admin/room/delete':
        (new AdminController())->deleteRoom();
        break;
    case 'admin/room/generate-seats':
        (new AdminController())->generateSeats();
        break;
    case 'admin/show/save':
        (new AdminController())->saveShow();
        break;
    case 'admin/show/update':
        (new AdminController())->updateShow();
        break;
    case 'admin/show/delete':
        (new AdminController())->deleteShow();
        break;
    case 'admin/show/auto-generate':
        (new AdminController())->autoGenerateShows();
        break;
    case 'admin/ticket/checkin':
        (new TicketSecurityController())->checkIn();
        break;
    case 'admin/incidents/assign':
        (new IncidentController())->assign();
        break;
    case 'admin/incidents/update':
        (new IncidentController())->update();
        break;
    case 'admin/shifts':
        (new StaffShiftController())->index();
        break;
    case 'admin/shifts/create':
        (new StaffShiftController())->create();
        break;
    case 'admin/shifts/status':
        (new StaffShiftController())->updateStatus();
        break;
    case 'admin/concession/save':
        (new AdminController())->saveConcession();
        break;
    case 'admin/concession/delete':
        (new AdminController())->deleteConcession();
        break;
    case 'admin/coupon/save':
        (new AdminController())->saveCoupon();
        break;
    case 'admin/maintenance/create':
        (new MaintenanceController())->create();
        break;
    case 'admin/maintenance/assign':
        (new MaintenanceController())->assign();
        break;
    case 'admin/maintenance/progress':
        (new MaintenanceController())->updateProgress();
        break;
    case 'admin/maintenance/confirm':
        (new MaintenanceController())->confirm();
        break;
    case 'admin/coupon/delete':
        (new AdminController())->deleteCoupon();
        break;

    // --- REST API & FRONTEND ASSETS ---
    case 'api/movies':
        (new ApiController())->movies();
        break;
    case 'api/coupon/check':
        (new ApiController())->checkCoupon();
        break;
    case 'api/admin/stats':
        (new ApiController())->adminStats();
        break;
    case 'api/admin/checkin':
        (new ApiController())->adminCheckIn();
        break;
    case 'frontend/js':
        (new ApiController())->serveFrontendJs();
        break;

    default:
        http_response_code(404);
        echo '404 - Route không tồn tại.';
        break;
}
