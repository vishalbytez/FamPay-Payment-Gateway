<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($service['name']) ?> · <?= e($bizName) ?></title>
<?php require __DIR__ . '/theme.php'; require __DIR__ . '/admin/style.php'; ?>
<style>.dh.login { min-height: 100vh; display: grid; place-items: center; background: var(--surface); padding: 16px; } .dh .box { width: min(360px, 100%); } .dh .big { font-size: 32px; line-height: 38px; letter-spacing: -.03em; }</style>
</head>
<body>
<div class="dh login">
    <form class="frame box" method="post">
        <header><h2><?= e($bizName) ?></h2></header>
        <div class="sheet pad">
            <?php if ($error): ?><div class="flash flash--bad" role="alert"><?= e($error) ?></div><?php endif; ?>
            <div><h1><?= e($service['name']) ?></h1><p class="faint"><?= e($service['description']) ?></p></div>
            <?php if ($service['price_paise']): ?>
                <div class="big"><?= e(money($service['price_paise'])) ?></div>
            <?php else: ?>
                <label>Amount (₹)<input type="number" name="amount" min="1" max="100000" step="0.01" required></label>
            <?php endif; ?>
            <label>Your name<input name="customer" maxlength="100" required></label>
            <button class="btn btn--accent">Continue to pay</button>
        </div>
    </form>
</div>
</body>
</html>
