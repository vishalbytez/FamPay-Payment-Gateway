<?php
$titles = ['home' => 'Home', 'payments' => 'Payments', 'verification' => 'Verification', 'services' => 'Services', 'developers' => 'Developers', 'settings' => 'Settings', 'users' => 'Users', 'activity' => 'Activity', 'account' => 'My account'];
$needs = ['services' => 'services', 'developers' => 'developers', 'settings' => 'settings', 'users' => 'users', 'activity' => 'activity'];
$menu = array_filter($titles, fn ($key) => $can($needs[$key] ?? 'view') && ($key !== 'account' || $user['id']), ARRAY_FILTER_USE_KEY);
$current = $page === 'payment' ? 'payments' : $page;
$paths = ['home' => ''];
$accent = $config['accent_color'];
$token = fn () => '<input type="hidden" name="csrf" value="' . e($csrf) . '">';
$badge = function (array $p): string {
    $status = $p['status'] === 'pending' && $p['expires_at'] <= time() ? 'expired' : $p['status'];
    $style = ['paid' => 'badge--green', 'pending' => 'badge--accent'][$status] ?? '';

    return '<span class="badge ' . $style . '">' . e(['paid' => 'Paid', 'pending' => 'Open', 'expired' => 'Expired', 'cancelled' => 'Cancelled'][$status] ?? $status) . '</span>';
};
$table = function (array $rows) use ($url, $badge): void {
    if (!$rows) {
        echo '<div class="empty">Payments will appear here.</div>';

        return;
    }
    echo '<table><thead><tr><th>Reference</th><th>Customer</th><th>Status</th><th>Created</th><th class="num">Amount</th></tr></thead><tbody>';
    foreach ($rows as $p) {
        echo '<tr><td><a class="link" href="' . e($url('/payments/' . $p['token'])) . '">' . e($p['reference']) . '</a></td><td>' . e($p['customer'] ?: '–') . '</td><td>' . $badge($p)
            . '</td><td class="faint">' . e(date('d M, H:i', $p['created_at'])) . '</td><td class="num">' . e(money($p['amount_paise'])) . '</td></tr>';
    }
    echo '</tbody></table>';
};
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($titles[$current]) ?> · <?= e($config['business_name']) ?></title>
<?php require dirname(__DIR__) . '/theme.php'; require __DIR__ . '/style.php'; ?>
</head>
<body>
<div class="dh app">
    <aside class="side">
        <div class="brand"><?php if ($config['logo_url']): ?><img src="<?= e($config['logo_url']) ?>" alt=""><?php endif; ?><?= e($config['business_name']) ?></div>
        <nav class="nav" aria-label="Sections">
            <?php foreach ($menu as $key => $title): ?>
                <a href="<?= e($url($key === 'home' ? '' : "/{$key}")) ?>"<?= $key === $current ? ' aria-current="page"' : '' ?>><?= e($title) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="foot">
            <div class="faint" style="width: 100%; padding: 0 4px"><?= e($user['id'] ? $user['name'] . ' · ' . ucfirst($user['role']) : 'Owner') ?></div>
            <button type="button" class="btn" id="theme">Theme</button>
            <form method="post" action="<?= e($url('/logout')) ?>"><?= $token() ?><button class="btn">Sign out</button></form>
        </div>
    </aside>
    <main>
        <div class="hero">
            <?php $h = 150; $solid = 88; require dirname(__DIR__) . '/wave.php'; ?>
            <div class="copy"><h1><?= e($titles[$current]) ?></h1></div>
        </div>
        <div class="page">
            <?php if ($flash): ?><div class="flash<?= $flash[1] ? '' : ' flash--bad' ?>" role="status"><?= e($flash[0]) ?></div><?php endif; ?>
            <?php require __DIR__ . "/pages/{$page}.php"; ?>
        </div>
    </main>
</div>
<script>
document.getElementById('theme').onclick = function () {
    var next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = next;
    try { localStorage.setItem('dh-theme', next); } catch (e) {}
};
</script>
</body>
</html>
