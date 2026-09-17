<?php
declare(strict_types=1);


function e($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function currency_code(): string { global $config; return $config['currency'] ?? 'PHP'; }

function currency_symbol(): string { global $config; return $config['currency_symbol'] ?? '₱'; }

// Amounts are stored as integer centavos.
function money($value): string { return currency_symbol() . number_format((float)$value / 100, 2); }

function timezone_label(): string { return date_default_timezone_get() === 'Asia/Manila' ? 'PHT' : date('T'); }

function url(string $page = 'dashboard', array $params = []): string { return 'index.php?' . http_build_query(array_merge(['page'=>$page], array_filter($params, fn($v)=>$v !== '' && $v !== null))); }

function redirect_to(string $url): void { header('Location: ' . $url, true, 303); exit; }

function query_text(string $key, string $default = ''): string { return isset($_GET[$key]) && is_string($_GET[$key]) ? mb_substr(trim($_GET[$key]),0,200) : $default; }

function flash(string $message, string $type = 'success'): void { $_SESSION['flash'] = ['message'=>$message,'type'=>$type]; }

function old(string $name, $default = '') { global $old; return isset($old[$name]) && is_scalar($old[$name]) ? $old[$name] : $default; }

function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">'; }

function action_field(string $action): string { return csrf_field() . '<input type="hidden" name="action" value="'.e($action).'">'; }

function is_manager(): bool { global $user; return ($user['role'] ?? '') === 'Admin'; }

function can_sell(): bool { global $user; return in_array($user['role'] ?? '', ['Admin','Cashier'], true); }

function can_stock(): bool { global $user; return in_array($user['role'] ?? '', ['Admin','Stock Associate'], true); }

function role_home(string $role): string {
    return match($role) { 'Cashier'=>'pos', 'Stock Associate'=>'products', default=>'dashboard' };
}

function can_access_page(?array $account, string $page): bool {
    if(!$account) return in_array($page,['login','forgot','setup'],true);
    $pages = match($account['role'] ?? '') {
        'Admin'=>['dashboard','pos','payment','products','orders','inventory','reports','staff','settings','receipt','export'],
        'Cashier'=>['pos','payment','receipt'],
        'Stock Associate'=>['products','inventory','export'],
        default=>[],
    };
    return in_array($page,$pages,true);
}

function total(array $items, $key): int { $n=0; foreach($items as $i) $n+=(int)(is_string($key)?($i[$key]??0):$key($i)); return $n; }

function stock_status(array $p): string { return (int)$p['stock']===0?'Out of Stock':((int)$p['stock']<=(int)$p['reorder_level']?'Low Stock':'In Stock'); }

function product_status(array $p): string { return !(int)$p['active']?'Inactive':((int)$p['stock']<=(int)$p['reorder_level']?'Low Stock':'Active'); }

function matches(string $value, string $query): bool { return $query==='' || mb_stripos($value,$query)!==false; }

function date_label(string $value): string { return date('M j, Y',strtotime($value)); }

function date_time(?string $value): string { return $value ? e(date('M j, Y  g:i A',strtotime($value)).' '.timezone_label()) : 'Never signed in'; }

function report_anchor(): DateTimeImmutable {
    $value = query_text('date');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) return new DateTimeImmutable('today');
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value && (int)$date->format('Y') >= 1000 && (int)$date->format('Y') <= 9998
        ? $date : new DateTimeImmutable('today');
}

/** Calendar ranges in the store timezone; the end is exclusive. */
function period_bounds(int $period, ?DateTimeImmutable $anchor = null): array {
    $anchor = ($anchor ?? report_anchor())->setTime(0, 0);
    if ($period === 365) {
        $start = $anchor->setDate((int)$anchor->format('Y'), 1, 1);
        return [$start, $start->modify('+1 year')];
    }
    if ($period === 30) {
        $start = $anchor->modify('first day of this month');
        return [$start, $start->modify('+1 month')];
    }
    if ($period === 1) return [$anchor, $anchor->modify('+1 day')];
    $start = $anchor->modify('-'.((int)$anchor->format('N') - 1).' days');
    return [$start, $start->modify('+7 days')];
}

function period_label(int $period): string {
    [$start, $end] = period_bounds($period);
    if ($period === 365) return $start->format('Y');
    if ($period === 30) return $start->format('F Y');
    return $start->format('M j, Y').' – '.$end->modify('-1 day')->format('M j, Y');
}

function in_period(string $date, int $days, ?DateTimeImmutable $anchor = null): bool {
    if ($days === 0) return true;
    [$start, $end] = period_bounds($days, $anchor);
    $timestamp = strtotime($date);
    return $timestamp !== false && $timestamp >= $start->getTimestamp() && $timestamp < $end->getTimestamp();
}

function completed(array $orders, int $days): array { return array_values(array_filter($orders,fn($o)=>$o['status']==='Completed' && in_period($o['created_at'],$days))); }
