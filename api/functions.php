<?php

// --- HELPER FUNCTIONS ---
function send_json_response($data) {
    echo json_encode(['success' => true, 'data' => $data]);
}

function send_json_error($message, $code = 400) {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $message]);
}

function get_user_by_id($pdo, $user_id, $for_update = false) {
    $sql = "SELECT u.*, (SELECT GROUP_CONCAT(bonus_id) FROM user_claimed_bonuses WHERE user_id = u.id) as claimed_bonuses FROM users u WHERE u.id = ?";
    if ($for_update) {
        $sql .= " FOR UPDATE";
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    if ($user && $user['claimed_bonuses']) {
        $user['claimed_bonuses'] = array_map('intval', explode(',', $user['claimed_bonuses']));
    } else if ($user) {
        $user['claimed_bonuses'] = [];
    }
    return $user;
}

function generate_referral_code($pdo) {
    do {
        $code = 'LUX' . strtoupper(substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 1, 5));
        $stmt = $pdo->prepare("SELECT id FROM users WHERE referral_code = ?");
        $stmt->execute([$code]);
    } while ($stmt->fetch());
    return $code;
}

function update_user_vip_level($pdo, $user_id) {
    $user = get_user_by_id($pdo, $user_id, true);
    $stmt = $pdo->prepare("SELECT * FROM vip_levels WHERE points_required <= ? ORDER BY points_required DESC LIMIT 1");
    $stmt->execute([$user['loyalty_points']]);
    $new_level = $stmt->fetch();

    if ($new_level && $new_level['id'] != $user['vip_level_id']) {
        // Level up!
        $stmt = $pdo->prepare("UPDATE users SET vip_level_id = ? WHERE id = ?");
        $stmt->execute([$new_level['id'], $user_id]);

        // Add level-up reward to real balance and log it
        if ($new_level['reward_bonus_amount'] > 0) {
            $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
            $stmt->execute([$new_level['reward_bonus_amount'], $user_id]);

            $trans_sql = "INSERT INTO transactions (user_id, type, amount, status) VALUES (?, 'vip_reward', ?, 'approved')";
            $trans_stmt = $pdo->prepare($trans_sql);
            $trans_stmt->execute([$user_id, $new_level['reward_bonus_amount']]);
        }
    }
}


// --- AUTHENTICATION ---
function handle_login($pdo, $data) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$data['username']]);
    $user = $stmt->fetch();

    if ($user && password_verify($data['password'], $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_role'] = $user['role'];
        send_json_response(['message' => 'Login successful']);
    } else {
        send_json_error("Invalid credentials", 401);
    }
}

function handle_signup($pdo, $data) {
    $referral_code = $data['referralCode'] ?? null;
    $referrer_id = null;
    
    $pdo->beginTransaction();

    if ($referral_code) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE referral_code = ?");
        $stmt->execute([$referral_code]);
        $referrer = $stmt->fetch();
        if (!$referrer) {
            send_json_error("Invalid referral code.");
            $pdo->rollBack();
            return;
        }
        $referrer_id = $referrer['id'];
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$data['username'], $data['email']]);
    if ($stmt->fetch()) {
        send_json_error("Username or email already exists.");
        $pdo->rollBack();
        return;
    }

    $password_hash = password_hash($data['password'], PASSWORD_DEFAULT);
    $new_referral_code = generate_referral_code($pdo);

    $sql = "INSERT INTO users (username, password_hash, first_name, last_name, email, phone, payment_detail, referral_code, referred_by_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$data['username'], $password_hash, $data['firstName'], $data['lastName'], $data['email'], $data['phone'], $data['paymentDetail'], $new_referral_code, $referrer_id]);
    
    $user_id = $pdo->lastInsertId();

    if($referrer_id) {
        $settings_stmt = $pdo->query("SELECT * FROM referral_settings WHERE id = 1");
        $settings = $settings_stmt->fetch();
        if ($settings && $settings['is_enabled']) {
            // Give referrer sign-up bonus and loyalty points
            $stmt = $pdo->prepare("UPDATE users SET balance = balance + ?, loyalty_points = loyalty_points + ? WHERE id = ?");
            $stmt->execute([$settings['signup_bonus_amount'], $settings['loyalty_points_per_referral'], $referrer_id]);
            update_user_vip_level($pdo, $referrer_id);
        }
    }

    $pdo->commit();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user_id;
    $_SESSION['user_role'] = 'player';
    send_json_response(['message' => 'Signup successful']);
}

function handle_check_session($pdo) {
    if (isset($_SESSION['user_id'])) {
        $user = get_user_by_id($pdo, $_SESSION['user_id']);
        if ($user) {
            send_json_response(['user' => $user]);
        } else {
            session_destroy();
            send_json_error("No active session", 401);
        }
    } else {
        send_json_error("No active session", 401);
    }
}

function handle_logout() {
    session_destroy();
    send_json_response(['message' => 'Logout successful']);
}

// --- PLAYER-FACING DATA ---
function handle_get_games($pdo) {
    $stmt = $pdo->query("SELECT * FROM games ORDER BY name ASC");
    send_json_response($stmt->fetchAll());
}
function handle_get_bonuses($pdo) {
    $stmt = $pdo->query("SELECT * FROM bonuses ORDER BY id DESC");
    send_json_response($stmt->fetchAll());
}
function handle_get_payment_gateways($pdo) {
    $stmt = $pdo->query("SELECT * FROM payment_gateways");
    send_json_response($stmt->fetchAll());
}
function handle_get_referral_settings($pdo) {
    $stmt = $pdo->query("SELECT * FROM referral_settings WHERE id=1");
    send_json_response($stmt->fetch());
}
function handle_get_vip_levels($pdo) {
    $stmt = $pdo->query("SELECT * FROM vip_levels ORDER BY points_required ASC");
    send_json_response($stmt->fetchAll());
}
function handle_get_referral_and_vip_stats($pdo, $user_id) {
    $user = get_user_by_id($pdo, $user_id);
    
    // Get referral stats
    $stmt = $pdo->prepare("SELECT COUNT(*) as referral_count, COALESCE(SUM(rc.commission_amount), 0) as total_commission FROM users u LEFT JOIN referral_commissions rc ON u.id = rc.referee_id WHERE u.referred_by_id = ?");
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch();

    // Get VIP info
    $stmt = $pdo->prepare("SELECT * FROM vip_levels WHERE id = ?");
    $stmt->execute([$user['vip_level_id']]);
    $current_level = $stmt->fetch();

    $stmt = $pdo->prepare("SELECT * FROM vip_levels WHERE points_required > ? ORDER BY points_required ASC LIMIT 1");
    $stmt->execute([$user['loyalty_points']]);
    $next_level = $stmt->fetch();

    send_json_response(['user' => $user, 'stats' => $stats, 'current_level' => $current_level, 'next_level' => $next_level]);
}

// --- PLAYER ACTIONS ---
function handle_claim_bonus($pdo, $user_id, $data) {
    $bonus_id = $data['bonusId'];
    $pdo->beginTransaction();
    $user = get_user_by_id($pdo, $user_id, true);
    
    if ($user['bonus_balance'] > 0) {
        send_json_error("You already have an active bonus.");
        $pdo->rollBack();
        return;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM bonuses WHERE id = ? AND is_active = 1");
    $stmt->execute([$bonus_id]);
    $bonus = $stmt->fetch();

    if (!$bonus) {
        send_json_error("Bonus not found or is not active.");
        $pdo->rollBack();
        return;
    }
    
    $claimed_check = $pdo->prepare("SELECT * FROM user_claimed_bonuses WHERE user_id = ? AND bonus_id = ?");
    $claimed_check->execute([$user_id, $bonus_id]);
    if($claimed_check->fetch()){
        send_json_error("Bonus already claimed.");
        $pdo->rollBack();
        return;
    }

    $stmt = $pdo->prepare("INSERT INTO user_claimed_bonuses (user_id, bonus_id) VALUES (?, ?)");
    $stmt->execute([$user_id, $bonus_id]);

    if ($bonus['type'] === 'fixed') {
        $new_bonus_balance = $user['bonus_balance'] + $bonus['value'];
        $wagering_req = $bonus['value'] * $bonus['wagering_requirement'];
        
        $stmt = $pdo->prepare("UPDATE users SET bonus_balance = ?, wagering_requirement = ?, wager_progress = 0 WHERE id = ?");
        $stmt->execute([$new_bonus_balance, $wagering_req, $user_id]);

        $user = get_user_by_id($pdo, $user_id);
        $pdo->commit();
        send_json_response(['message' => 'Bonus claimed!', 'user' => $user]);
    } else {
        $pdo->commit();
        send_json_response(['message' => 'Deposit match bonus is ready. It will apply to your next approved deposit.', 'user' => get_user_by_id($pdo, $user_id)]);
    }
}
function handle_create_transaction($pdo, $user_id, $data) {
    $amount = filter_var($data['amount'], FILTER_VALIDATE_FLOAT);
    $type = $data['type'];
    if (!$amount || $amount <= 0 || !in_array($type, ['deposit', 'withdrawal'])) {
        send_json_error("Invalid transaction data.");
        return;
    }

    if ($type === 'withdrawal') {
        $user = get_user_by_id($pdo, $user_id);
        if ($amount > $user['balance']) {
            send_json_error("Withdrawal amount exceeds withdrawable balance.");
            return;
        }
    }

    $sql = "INSERT INTO transactions (user_id, type, amount, status) VALUES (?, ?, ?, 'pending')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $type, $amount]);
    send_json_response(['message' => 'Transaction request submitted.']);
}

function handle_simulate_play($pdo, $user_id, $data){
    $wagerAmount = filter_var($data['amount'], FILTER_VALIDATE_FLOAT);
    if(!$wagerAmount || $wagerAmount <= 0) { send_json_error("Invalid wager amount."); return; }

    $pdo->beginTransaction();
    
    $user = get_user_by_id($pdo, $user_id, true);
    
    $totalBalance = $user['balance'] + $user['bonus_balance'];
    if ($totalBalance < $wagerAmount) { send_json_error("Insufficient funds."); $pdo->rollBack(); return; }

    $real_deduction = min($user['balance'], $wagerAmount);
    $bonus_deduction = $wagerAmount - $real_deduction;

    $user['balance'] -= $real_deduction;
    $user['bonus_balance'] -= $bonus_deduction;
    
    if ($user['wagering_requirement'] > 0) {
        $user['wager_progress'] += $wagerAmount;
    }
    
    $winAmount = (rand(0, 100) > 70) ? (rand(1, 20) * $wagerAmount * 0.5) : 0;
    $user['balance'] += $winAmount;
    
    $message = "You wagered $$wagerAmount. " . ($winAmount > 0 ? "You won $$winAmount!" : "Better luck next time.");

    if ($user['wagering_requirement'] > 0 && $user['wager_progress'] >= $user['wagering_requirement']) {
        $message .= " Wagering complete! Bonus funds converted to real balance.";
        $user['balance'] += $user['bonus_balance'];
        $user['bonus_balance'] = 0;
        $user['wager_progress'] = 0;
        $user['wagering_requirement'] = 0;
    }
    
    $sql = "UPDATE users SET balance = ?, bonus_balance = ?, wager_progress = ?, wagering_requirement = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user['balance'], $user['bonus_balance'], $user['wager_progress'], $user['wagering_requirement'], $user_id]);

    $pdo->commit();
    send_json_response(['message' => $message, 'user' => get_user_by_id($pdo, $user_id)]);
}

// --- ADMIN FUNCTIONS ---
function handle_get_users($pdo) {
    $stmt = $pdo->query("SELECT id, username, first_name, last_name, email, role, balance, bonus_balance FROM users ORDER BY username ASC");
    send_json_response($stmt->fetchAll());
}
function handle_get_transactions($pdo) {
    $sql = "SELECT t.*, u.username FROM transactions t JOIN users u ON t.user_id = u.id ORDER BY t.created_at DESC";
    $stmt = $pdo->query($sql);
    send_json_response($stmt->fetchAll());
}
function handle_save_game($pdo, $data) {
    $id = $data['id'] ?? null;
    $name = $data['name'];
    $url = $data['url'];
    $thumbnail = $data['thumbnail'];
    
    if ($id) { // Update existing
        $sql = "UPDATE games SET name = ?, url = ?, thumbnail = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $url, $thumbnail, $id]);
    } else { // Insert new
        $sql = "INSERT INTO games (name, url, thumbnail) VALUES (?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $url, $thumbnail]);
    }
    send_json_response(['message' => 'Game saved.']);
}
function handle_toggle_game_status($pdo, $data) {
    $sql = "UPDATE games SET is_active = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$data['is_active'] ? 1 : 0, $data['id']]);
    send_json_response(['message' => 'Status updated.']);
}
function handle_delete_game($pdo, $data) {
    $sql = "DELETE FROM games WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$data['id']]);
    send_json_response(['message' => 'Game deleted.']);
}
function handle_save_bonus($pdo, $data) {
    $id = $data['id'] ?? null;
    $name = trim($data['name']);
    $type = in_array($data['type'], ['fixed', 'percentage']) ? $data['type'] : 'fixed';
    $value = floatval($data['value']);
    $wagering = intval($data['wagering_requirement']);
    $code = strtoupper(trim($data['code']));

    if ($id) {
        $sql = "UPDATE bonuses SET name=?, type=?, value=?, wagering_requirement=?, code=? WHERE id=?";
        $stmt= $pdo->prepare($sql);
        $stmt->execute([$name, $type, $value, $wagering, $code, $id]);
    } else {
        $sql = "INSERT INTO bonuses (name, type, value, wagering_requirement, code) VALUES (?, ?, ?, ?, ?)";
        $stmt= $pdo->prepare($sql);
        $stmt->execute([$name, $type, $value, $wagering, $code]);
    }
    send_json_response(['message' => 'Bonus saved.']);
}
function handle_toggle_bonus_status($pdo, $data) {
    $sql = "UPDATE bonuses SET is_active = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$data['is_active'] ? 1 : 0, $data['id']]);
    send_json_response(['message' => 'Status updated.']);
}
function handle_delete_bonus($pdo, $data) {
    $sql = "DELETE FROM bonuses WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$data['id']]);
    send_json_response(['message' => 'Bonus deleted.']);
}
function handle_update_gateway($pdo, $data) {
    $id = $data['id'];
    $stmt = $pdo->prepare("SELECT * from payment_gateways WHERE id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetch();
    if(!$current) { send_json_error("Gateway not found."); return; }

    $isEnabled = isset($data['is_enabled']) ? ($data['is_enabled'] ? 1 : 0) : $current['is_enabled'];
    $details = $data['details'] ?? $current['details'];
    
    $sql = "UPDATE payment_gateways SET details = ?, is_enabled = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$details, $isEnabled, $id]);
    send_json_response(['message' => 'Gateway updated.']);
}

function handle_update_transaction_status($pdo, $data) {
    $id = $data['id'];
    $action = $data['action'];
    
    $pdo->beginTransaction();
    $transaction = $pdo->prepare("SELECT * FROM transactions WHERE id = ? FOR UPDATE");
    $transaction->execute([$id]);
    $transaction = $transaction->fetch();
    if (!$transaction) { send_json_error("Transaction not found."); $pdo->rollBack(); return; }

    $user = get_user_by_id($pdo, $transaction['user_id'], true);
    if (!$user) { send_json_error("User not found."); $pdo->rollBack(); return; }

    $newStatus = $transaction['status'];

    if ($action === 'approve' && $transaction['status'] === 'pending') {
        $newStatus = 'approved';
        if ($transaction['type'] == 'deposit') {
            $pdo->prepare("UPDATE users SET balance = balance + ?, loyalty_points = loyalty_points + ? WHERE id = ?")->execute([$transaction['amount'], floor($transaction['amount']), $user['id']]);
            
            if($user['referred_by_id']){
                $settings = $pdo->query("SELECT * FROM referral_settings WHERE id=1")->fetch();
                if($settings && $settings['is_enabled']){
                    $commission = $transaction['amount'] * ($settings['deposit_commission_rate'] / 100);
                    if ($commission > 0) {
                        $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?")->execute([$commission, $user['referred_by_id']]);
                        $pdo->prepare("INSERT INTO referral_commissions (referrer_id, referee_id, deposit_transaction_id, commission_amount) VALUES (?, ?, ?, ?)")->execute([$user['referred_by_id'], $user['id'], $id, $commission]);
                        $pdo->prepare("INSERT INTO transactions (user_id, type, amount, status) VALUES (?, 'referral_commission', ?, 'approved')")->execute([$user['referred_by_id'], $commission]);
                        update_user_vip_level($pdo, $user['referred_by_id']);
                    }
                }
            }
            update_user_vip_level($pdo, $user['id']);

        } else { // withdrawal
            if ($user['balance'] < $transaction['amount']) {
                $newStatus = 'denied';
            } else {
                 $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?")->execute([$transaction['amount'], $user['id']]);
            }
        }
    } elseif ($action === 'deny' && $transaction['status'] === 'pending') {
        $newStatus = 'denied';
    } elseif ($action === 'markPaid' && $transaction['status'] === 'approved') {
        $newStatus = 'paid';
    } else {
        $pdo->rollBack(); send_json_error("Invalid action for current transaction status."); return;
    }
    
    if ($newStatus === 'denied' && $transaction['type'] === 'withdrawal' && $action === 'approve') {
        send_json_error("User has insufficient funds. Transaction denied.");
    }

    $pdo->prepare("UPDATE transactions SET status = ? WHERE id = ?")->execute([$newStatus, $id]);
    $pdo->commit();
    send_json_response(['message' => 'Transaction status updated.']);
}


// --- ADMIN GAME MANAGEMENT ---
function handle_scan_and_sync_games($pdo) {
    $games_dir = __DIR__ . '/../../Games';
    $public_ico_dir = __DIR__ . '/../../public/ico';
    $server_games_dir = '/Games';
    $server_ico_dir = '/public/ico';

    if (!is_dir($games_dir)) { send_json_error("'/Games' directory not found on the server."); return; }

    $folders = array_filter(scandir($games_dir), fn($item) => is_dir($games_dir . '/' . $item) && !in_array($item, ['.', '..']));

    $stmt = $pdo->query("SELECT name FROM games");
    $db_games = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $db_games_lower = array_map(fn($name) => strtolower(str_replace(' ', '', $name)), $db_games);

    $added_count = 0; $skipped_count = 0;

    foreach ($folders as $folder) {
        $game_name = preg_replace('/(?<!^)([A-Z])/', ' $1', $folder);
        
        if (in_array(strtolower(str_replace(' ', '', $game_name)), $db_games_lower)) {
            $skipped_count++; continue;
        }
        
        $url = $server_games_dir . '/' . $folder . '/index.html';
        
        $thumbnail_path = null;
        $thumbnail_extensions = ['png', 'jpg', 'jpeg', 'webp'];
        foreach ($thumbnail_extensions as $ext) {
            if (file_exists($public_ico_dir . '/' . $folder . '.' . $ext)) {
                $thumbnail_path = $server_ico_dir . '/' . $folder . '.' . $ext; break;
            }
            if (file_exists($public_ico_dir . '/' . $folder . 'M.' . $ext)) {
                $thumbnail_path = $server_ico_dir . '/' . $folder . 'M.' . $ext; break;
            }
        }
        $thumbnail_path = $thumbnail_path ?: '/public/ico/default.png';

        $sql = "INSERT INTO games (name, url, thumbnail, is_active, requires_backend, health_status) VALUES (?, ?, ?, 0, 1, 'Untested')";
        $pdo->prepare($sql)->execute([$game_name, $url, $thumbnail_path]);
        $added_count++;
    }

    send_json_response(['message' => "Scan complete. Added $added_count new games. Skipped $skipped_count existing games."]);
}

function handle_test_game_health($pdo) {
    $stmt = $pdo->query("SELECT id, url FROM games");
    $games = $stmt->fetchAll();

    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $base_url = $protocol . $_SERVER['HTTP_HOST'];

    $updated_count = 0;
    foreach ($games as $game) {
        $full_url = $base_url . $game['url'];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $full_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        $status = ($http_code >= 200 && $http_code < 400) ? 'Working' : 'Error';

        $pdo->prepare("UPDATE games SET health_status = ? WHERE id = ?")->execute([$status, $game['id']]);
        $updated_count++;
    }

    send_json_response(['message' => "Health check complete. Tested $updated_count games."]);
}
// --- ADMIN REFERRAL/VIP MANAGEMENT ---
function handle_update_referral_settings($pdo, $data) {
    $sql = "UPDATE referral_settings SET is_enabled = ?, signup_bonus_amount = ?, deposit_commission_rate = ?, loyalty_points_per_referral = ? WHERE id = 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $data['is_enabled'] ? 1 : 0,
        floatval($data['signup_bonus_amount']),
        floatval($data['deposit_commission_rate']),
        intval($data['loyalty_points_per_referral'])
    ]);
    $settings = $pdo->query("SELECT * FROM referral_settings WHERE id = 1")->fetch();
    send_json_response($settings);
}

function handle_save_vip_level($pdo, $data) {
    $sql = "INSERT INTO vip_levels (level_name, points_required, reward_bonus_amount) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $data['level_name'],
        intval($data['points_required']),
        floatval($data['reward_bonus_amount'])
    ]);
    send_json_response(['message' => 'VIP level created.']);
}

function handle_delete_vip_level($pdo, $data) {
    if ($data['id'] <= 1) { 
        send_json_error("Cannot delete the base VIP level."); return;
    }
    
    $pdo->beginTransaction();
    $pdo->prepare("UPDATE users SET vip_level_id = 1 WHERE vip_level_id = ?")->execute([$data['id']]);
    $pdo->prepare("DELETE FROM vip_levels WHERE id = ?")->execute([$data['id']]);
    $pdo->commit();

    send_json_response(['message' => 'VIP level deleted.']);
}
?>

