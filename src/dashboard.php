<?php

/** Data for the dashboard view. Expects $gateway and $config. */
$since = strtotime('-29 days midnight');
$paid = $gateway->paidSince($since);
$sum = fn (array $rows, string $key = 'amount_paise') => array_sum(array_column($rows, $key)) / 100;

$days = [];
for ($i = 13; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-{$i} days"));
    $rows = array_values(array_filter($paid, fn ($p) => date('Y-m-d', $p['updated_at']) === $day));
    $days[] = ['label' => date('d M', strtotime($day)), 'total' => $sum($rows), 'count' => count($rows)];
}

$live = $gateway->live();
$expired = $gateway->expiredSince($since);
$settled = count($paid) + $expired;

$slots = [];
foreach ($live as $p) {
    $offset = $p['amount_paise'] - $p['base_paise'];
    $slots[number_format($p['base_paise'] / 100, 2, '.', '')][] = $offset;
}

$payments = array_map(fn ($p) => [
    'invoice'  => $p['reference'],
    'url'      => null,
    'customer' => $p['customer'] ?: 'Unknown',
    'email'    => '',
    'amount'   => $p['amount_paise'] / 100,
    'base'     => $p['base_paise'] / 100,
    'offset'   => $p['amount_paise'] - $p['base_paise'],
    'status'   => $p['status'] === 'paid' ? 'approved' : ($p['status'] === 'pending' && $p['expires_at'] <= time() ? 'expired' : $p['status']),
    'utr'      => $p['utr'],
    'ip'       => $p['ip'] ?: '–',
    'created'  => date('d M, H:i', $p['created_at']),
    'updated'  => date('d M, H:i', $p['updated_at']),
], $gateway->recent());

return [
    'accent'   => $config['accent_color'],
    'bizName'  => $config['business_name'],
    'logoUrl'  => $config['logo_url'],
    'timezone' => $config['timezone'],
    'stats'    => [
        'today'       => end($days)['total'],
        'todayCount'  => end($days)['count'],
        'month'       => $sum($paid),
        'monthCount'  => count($paid),
        'liveCount'   => count($live),
        'liveAmount'  => $sum($live),
        'successRate' => $settled ? (int) round(count($paid) / $settled * 100) : null,
        'expired'     => $expired,
    ],
    'days'     => $days,
    'payments' => $payments,
    'slots'    => $slots,
    'limit'    => 500,
];
