<div class="frame">
    <header><h2>Add a service</h2><span class="faint">each one gets a public payment page</span></header>
    <form class="sheet pad" method="post" action="<?= e($url('/services/save')) ?>">
        <?= $token() ?>
        <div class="fields">
            <label>Name<input name="name" maxlength="100" placeholder="VPS 4 GB, monthly" required></label>
            <label>Price (₹), blank lets the customer choose<input type="number" name="price" min="1" max="100000" step="0.01"></label>
            <label>Link name, optional<input name="slug" maxlength="60" placeholder="vps-4gb"></label>
            <label>Description<input name="description" maxlength="500"></label>
        </div>
        <div><button class="btn btn--accent">Add service</button></div>
    </form>
</div>
<div class="frame">
    <header><h2>Services</h2></header>
    <div class="sheet">
        <?php if (!$services): ?><div class="empty">Add a service to get a payment page you can share.</div><?php else: ?>
        <table><thead><tr><th>Name</th><th>Price</th><th>Payment page</th><th>State</th><th></th></tr></thead><tbody>
            <?php foreach ($services as $s): $link = $config['base_url'] . '/s/' . $s['slug']; ?>
                <tr>
                    <td><?= e($s['name']) ?></td>
                    <td><?= e($s['price_paise'] ? money($s['price_paise']) : 'Customer chooses') ?></td>
                    <td><a class="link" href="<?= e($link) ?>" target="_blank" rel="noopener"><?= e($link) ?></a></td>
                    <td><span class="badge <?= $s['active'] ? 'badge--green' : '' ?>"><?= $s['active'] ? 'Live' : 'Off' ?></span></td>
                    <td><div class="row">
                        <form method="post" action="<?= e($url("/services/{$s['id']}/toggle")) ?>"><?= $token() ?><button class="btn"><?= $s['active'] ? 'Turn off' : 'Turn on' ?></button></form>
                        <form method="post" action="<?= e($url("/services/{$s['id']}/delete")) ?>" onsubmit="return confirm('Delete this service? Its link stops working.')"><?= $token() ?><button class="btn">Delete</button></form>
                    </div></td>
                </tr>
            <?php endforeach; ?>
        </tbody></table><?php endif; ?>
    </div>
</div>
