<?php $max = max(1, ...array_column($days, 'total')); $today = end($days); ?>
<?php if ($lastRun < time() - 180 || $lastErr): ?>
    <div class="flash flash--bad">Automatic approval is not working: <?= e($lastErr ?: ($lastRun ? 'the worker has not run since ' . date('d M, H:i', $lastRun) : 'the worker has never run. Add it to cron')) ?>.</div>
<?php endif; ?>
<div class="frame">
    <header><h2>Overview</h2><span class="faint">last 30 days</span></header>
    <div class="sheet figures">
        <div><span>Today</span><b><?= e(money($today['total'])) ?></b><small><?= e($today['count']) ?> paid</small></div>
        <div><span>Collected</span><b><?= e(money($month)) ?></b><small><?= e($count) ?> paid</small></div>
        <div><span>Success rate</span><b><?= e($rate === null ? '–' : "{$rate}%") ?></b><small>paid against expired</small></div>
        <div><span>Open now</span><b><?= e(count($live)) ?></b><small><?= e(money(array_sum(array_column($live, 'amount_paise')))) ?> waiting</small></div>
    </div>
</div>
<div class="frame">
    <header><h2>Volume</h2><span class="faint">last 14 days</span></header>
    <div class="sheet chart" role="img" aria-label="Collected per day, last 14 days">
        <?php foreach ($days as $d): ?>
            <div class="bar" title="<?= e($d['label'] . ': ' . money($d['total']) . " ({$d['count']})") ?>"><i style="height: <?= (int) round($d['total'] / $max * 140) ?>px"></i><span><?= e($d['label']) ?></span></div>
        <?php endforeach; ?>
    </div>
</div>
<div class="frame">
    <header><h2>Recent payments</h2><a class="btn" href="<?= e($url('/payments')) ?>">View all</a></header>
    <div class="sheet"><?php $table($recent); ?></div>
</div>
