<?php $query = fn (int $page) => '?' . http_build_query(array_filter(['q' => $q, 'status' => $status, 'p' => $page])); ?>
<?php if ($can('payments.manage')): ?>
<div class="frame">
    <header><h2>New payment link</h2></header>
    <form class="sheet pad row" method="post" action="<?= e($url('/payments/new')) ?>">
        <?= $token() ?>
        <label>Amount (₹)<input type="number" name="amount" min="1" max="100000" step="0.01" required></label>
        <label>Reference<input name="reference" maxlength="100" placeholder="INV-204" required></label>
        <label>Customer<input name="customer" maxlength="190"></label>
        <button class="btn btn--accent">Create link</button>
    </form>
</div>
<?php endif; ?>
<form class="row" method="get" action="<?= e($url('/payments')) ?>">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Reference, customer or UTR" aria-label="Search">
    <select name="status" aria-label="Status">
        <?php foreach (['' => 'All statuses', 'paid' => 'Paid', 'pending' => 'Open', 'expired' => 'Expired', 'cancelled' => 'Cancelled'] as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= $value === $status ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn">Search</button>
    <?php if ($can('payments.export')): ?><a class="btn" href="<?= e($url('/payments.csv') . $query(0)) ?>">Export CSV</a><?php endif; ?>
</form>
<div class="frame">
    <header><h2>Transactions</h2><span class="faint"><?= e($total) ?> records, page <?= e($n) ?> of <?= e($pages) ?></span></header>
    <div class="sheet"><?php $table($rows); ?></div>
</div>
<div class="row">
    <?php if ($n > 1): ?><a class="btn" href="<?= e($url('/payments') . $query($n - 1)) ?>">Newer</a><?php endif; ?>
    <?php if ($n < $pages): ?><a class="btn" href="<?= e($url('/payments') . $query($n + 1)) ?>">Older</a><?php endif; ?>
</div>
