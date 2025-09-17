<?php
// --- Robust Error Handling ---
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');
error_reporting(E_ALL);

set_error_handler(function($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) return;
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(function($exception) {
    http_response_code(500);
    header("Content-Type: application/json");
    echo json_encode([
        'success' => false,
        'message' => 'A critical server error occurred. Please check the server logs.',
        'error' => $exception->getMessage(),
        'file' => $exception->getFile(),
        'line' => $exception->getLine()
    ]);
});

// --- Main Application Logic ---
header("Content-Type: application/json");
session_start();

try {
    require_once 'db.php';
    require_once 'functions.php';

    $action = $_GET['action'] ?? '';
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Unprotected routes
    switch ($action) {
        case 'login': handle_login($pdo, $data); exit;
        case 'signup': handle_signup($pdo, $data); exit;
        case 'checkSession': handle_check_session($pdo); exit;
        case 'logout': handle_logout(); exit;
    }

    // Protected Routes
    if (!isset($_SESSION['user_id'])) {
        send_json_error("Authentication required.", 401);
        exit;
    }

    $user_id = $_SESSION['user_id'];
    $is_admin = $_SESSION['user_role'] === 'admin';

    switch ($action) {
        // Player actions
        case 'getGames': handle_get_games($pdo); break;
        case 'getBonuses': handle_get_bonuses($pdo); break;
        case 'getPaymentGateways': handle_get_payment_gateways($pdo); break;
        case 'claimBonus': handle_claim_bonus($pdo, $user_id, $data); break;
        case 'createTransaction': handle_create_transaction($pdo, $user_id, $data); break;
        case 'simulatePlay': handle_simulate_play($pdo, $user_id, $data); break;
        case 'getReferralSettings': handle_get_referral_settings($pdo); break;
        case 'getVipLevels': handle_get_vip_levels($pdo); break;
        case 'getReferralAndVipStats': handle_get_referral_and_vip_stats($pdo, $user_id); break;
        
        // Admin actions
        case 'getUsers': if ($is_admin) handle_get_users($pdo); else send_json_error("Forbidden", 403); break;
        case 'getTransactions': if ($is_admin) handle_get_transactions($pdo); else send_json_error("Forbidden", 403); break;
        case 'saveGame': if ($is_admin) handle_save_game($pdo, $data); else send_json_error("Forbidden", 403); break;
        case 'toggleGameStatus': if ($is_admin) handle_toggle_game_status($pdo, $data); else send_json_error("Forbidden", 403); break;
        case 'deleteGame': if ($is_admin) handle_delete_game($pdo, $data); else send_json_error("Forbidden", 403); break;
        case 'saveBonus': if ($is_admin) handle_save_bonus($pdo, $data); else send_json_error("Forbidden", 403); break;
        case 'toggleBonusStatus': if ($is_admin) handle_toggle_bonus_status($pdo, $data); else send_json_error("Forbidden", 403); break;
        case 'deleteBonus': if ($is_admin) handle_delete_bonus($pdo, $data); else send_json_error("Forbidden", 403); break;
        case 'updateGateway': if ($is_admin) handle_update_gateway($pdo, $data); else send_json_error("Forbidden", 403); break;
        case 'updateTransactionStatus': if ($is_admin) handle_update_transaction_status($pdo, $data); else send_json_error("Forbidden", 403); break;
        case 'scanAndSyncGames': if ($is_admin) handle_scan_and_sync_games($pdo); else send_json_error("Forbidden", 403); break;
        case 'testGameHealth': if ($is_admin) handle_test_game_health($pdo); else send_json_error("Forbidden", 403); break;
        case 'updateReferralSettings': if ($is_admin) handle_update_referral_settings($pdo, $data); else send_json_error("Forbidden", 403); break;
        case 'saveVipLevel': if ($is_admin) handle_save_vip_level($pdo, $data); else send_json_error("Forbidden", 403); break;
        case 'deleteVipLevel': if ($is_admin) handle_delete_vip_level($pdo, $data); else send_json_error("Forbidden", 403); break;

        default: send_json_error("Invalid action: " . htmlspecialchars($action)); break;
    }

} catch (Exception $e) {
    throw $e;
}

restore_error_handler();
restore_exception_handler();
?>

