<div class="frame">
    <header><h2>Admin activity</h2><span class="faint">last 100</span></header>
    <div class="sheet">
        <table><thead><tr><th>Time</th><th>User</th><th>Action</th><th>Details</th><th>IP address</th></tr></thead><tbody>
            <?php foreach ($log as $row): ?><tr><td><?= e(date('d M, H:i:s', $row['created_at'])) ?></td><td><?= e($row['actor'] ?: '–') ?></td><td><?= e($row['action']) ?></td><td class="wrap"><?= e($row['detail'] ?: '–') ?></td><td><?= e($row['ip']) ?></td></tr><?php endforeach; ?>
        </tbody></table>
    </div>
</div>
