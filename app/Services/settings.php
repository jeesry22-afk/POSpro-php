<?php
declare(strict_types=1);


function save_settings(PDO $db, array $user, array $data): void {
    require_role($user, ['Store Manager']);
    $settings = [];
    foreach (['store_name','email','address','phone','receipt_message','printer','paper'] as $key) $settings[$key] = input_text($data, $key, 500, !in_array($key, ['email','address','phone'], true));
    if ($settings['email'] !== '' && !filter_var($settings['email'], FILTER_VALIDATE_EMAIL)) throw new ValidationError('Enter a valid store email address.');
    if (!is_numeric($data['tax_rate'] ?? null) || $data['tax_rate'] < 0 || $data['tax_rate'] > 100) throw new ValidationError('Tax rate must be between 0 and 100.');
    $settings['tax_rate'] = round((float)$data['tax_rate'], 2);
    foreach (['show_logo','show_items','show_thanks','print_barcode','cash','card','gcash'] as $key) $settings[$key] = !empty($data[$key]);
    if (!$settings['cash'] && !$settings['card'] && !$settings['gcash']) throw new ValidationError('Keep at least one payment method enabled.');
    if (!in_array($settings['paper'], ['58mm','80mm','A4'], true)) throw new ValidationError('Choose a supported paper size.');
    $db->prepare('UPDATE settings SET value=? WHERE id=1')->execute([json_encode($settings, JSON_THROW_ON_ERROR)]);
}
