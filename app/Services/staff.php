<?php
declare(strict_types=1);


function save_staff(PDO $db, array $user, array $data): void {
    require_role($user, ['Store Manager']);
    $id = input_int($data['id'] ?? 0);
    $name = input_text($data, 'name');
    $email = strtolower(input_text($data, 'email'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new ValidationError('Enter a valid email address.');
    $role = input_text($data, 'role');
    if (!in_array($role, ['Store Manager','Cashier','Stock Associate'], true)) throw new ValidationError('Choose a valid role.');
    $active = empty($data['active']) ? 0 : 1;
    if ($id === (int)$user['id'] && (!$active || $role !== 'Store Manager')) throw new ValidationError('You cannot deactivate or remove your own manager access.');
    $password = input_text($data, 'password', 1000, false);
    if ((!$id || $password !== '') && strlen($password) < 10) throw new ValidationError('Use a password with at least 10 characters.');
    transaction($db, function () use ($db,$id,$name,$email,$role,$active,$password) {
        if ($id) {
            if (!fetch_one($db, 'SELECT id FROM users WHERE id=?', [$id])) throw new ValidationError('Staff member not found.');
            $db->prepare('UPDATE users SET name=?,email=?,role=?,active=? WHERE id=?')->execute([$name,$email,$role,$active,$id]);
            if ($password !== '') $db->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$id]);
        } else {
            $db->prepare('INSERT INTO users(name,email,password,role,active) VALUES(?,?,?,?,?)')->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$role,$active]);
        }
    });
}
