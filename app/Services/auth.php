<?php
declare(strict_types=1);


function set_up_store(PDO $db, array $data): void {
    $name = input_text($data, 'name', 200);
    $storeName = input_text($data, 'store_name', 200);
    $email = strtolower(input_text($data, 'email', 200));
    $password = input_text($data, 'password', 1000);
    $confirmation = input_text($data, 'password_confirmation', 1000);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new ValidationError('Enter a valid email address.');
    if (strlen($password) < 10) throw new ValidationError('Use a password with at least 10 characters.');
    if ($password !== $confirmation) throw new ValidationError('The passwords do not match.');
    transaction($db, function() use ($db, $name, $storeName, $email, $password): void {
        if ((int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn()) throw new ValidationError('This store is already set up. Please sign in.');
        $db->prepare('INSERT INTO users(name,email,password,role,active) VALUES(?,?,?,?,1)')->execute([
            $name, $email, password_hash($password, PASSWORD_DEFAULT), 'Admin',
        ]);
        $settings = json_decode($db->query('SELECT value FROM settings WHERE id=1')->fetchColumn(), true, 512, JSON_THROW_ON_ERROR);
        $settings['store_name'] = $storeName;
        $settings['email'] = $email;
        $db->prepare('UPDATE settings SET value=? WHERE id=1')->execute([json_encode($settings, JSON_THROW_ON_ERROR)]);
    });
}

function sign_in(PDO $db, array $data): array {
    $email = strtolower(input_text($data, 'email'));
    $identity = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . $email);
    $attempt = fetch_one($db, 'SELECT * FROM login_attempts WHERE identity=?', [$identity]);
    if ($attempt && (int)$attempt['attempts'] >= 8 && (int)$attempt['started'] > time() - 900) throw new ValidationError('Too many attempts. Try again in 15 minutes.');
    $account = fetch_one($db, 'SELECT * FROM users WHERE email=? AND active=1', [$email]);
    $password = input_text($data, 'password', 1000);
    if (!$account || !password_verify($password, $account['password'])) {
        $db->prepare('INSERT INTO login_attempts VALUES(?,1,?) ON CONFLICT(identity) DO UPDATE SET attempts=CASE WHEN started < ? THEN 1 ELSE attempts+1 END, started=CASE WHEN started < ? THEN excluded.started ELSE started END')->execute([$identity, time(), time()-900, time()-900]);
        throw new ValidationError('The email or password is incorrect.');
    }
    $db->prepare('DELETE FROM login_attempts WHERE identity=?')->execute([$identity]);
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$account['id'];
    $_SESSION['cart'] = [];
    unset($_SESSION['payment'], $_SESSION['cart_token']);
    setcookie(session_name(), session_id(), [
        'expires' => empty($data['remember']) ? 0 : time()+604800,
        'path' => '/', 'httponly' => true, 'samesite' => 'Strict',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    $db->prepare('UPDATE users SET last_login=? WHERE id=?')->execute([date('c'), $account['id']]);
    return $account;
}
