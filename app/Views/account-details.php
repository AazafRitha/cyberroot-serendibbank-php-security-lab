<div class="container portal-shell">
    <div class="portal-topline"><a href="/dashboard?customer=<?= $escape($data['account']['customer_id']) ?>">← Back to my banking</a><span>Account details</span></div>
    <section class="portal-header"><div><span class="eyebrow">Your accounts</span><h1><?= $escape($data['account']['account_type']) ?>.</h1><p>Review the details held for this account.</p></div><span class="status-pill"><?= $escape(ucfirst((string) $data['account']['status'])) ?></span></section>
    <section class="portal-section" aria-labelledby="account-information"><div class="portal-section-heading"><div><span class="eyebrow">Account information</span><h2 id="account-information">Details</h2></div><a class="text-link" href="/statement?account=<?= $escape($data['account']['id']) ?>">View statement ↗</a></div><div class="table-wrap"><table><tbody>
        <tr><th scope="row">Account holder</th><td><?= $escape($data['account']['display_name']) ?></td></tr>
        <tr><th scope="row">Email</th><td><?= $escape($data['account']['email'] ?? 'Not provided') ?></td></tr>
        <tr><th scope="row">Account number</th><td><?= $escape($data['account']['account_number']) ?></td></tr>
        <tr><th scope="row">Account type</th><td><?= $escape($data['account']['account_type']) ?></td></tr>
        <tr><th scope="row">Available balance</th><td><?= $escape($data['account']['currency']) ?> <?= $escape($data['account']['balance']) ?></td></tr>
        <tr><th scope="row">Status</th><td><?= $escape(ucfirst((string) $data['account']['status'])) ?></td></tr>
    </tbody></table></div></section>
</div>
