<?php $accent = $config['accent_color']; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Sign in · <?= e($config['business_name']) ?></title>
<?php require dirname(__DIR__) . '/theme.php'; require __DIR__ . '/style.php'; ?>
<style>.dh.login { min-height: 100vh; display: grid; place-items: center; background: var(--surface); padding: 16px; } .dh .box { width: min(320px, 100%); }</style>
</head>
<body>
<div class="dh login">
    <form class="frame box" method="post" action="<?= e($url('/login')) ?>">
        <header><h2><?= e($config['business_name']) ?></h2></header>
        <div class="sheet pad">
            <?php if ($error): ?><div class="flash flash--bad" role="alert"><?= e($error) ?></div><?php endif; ?>
            <label>Email (owner: leave blank)<input type="email" name="email" autocomplete="username"></label>
            <label>Password<input type="password" name="password" autocomplete="current-password" required autofocus></label>
            <button class="btn btn--accent">Sign in</button>
        </div>
    </form>
</div>
</body>
</html>
