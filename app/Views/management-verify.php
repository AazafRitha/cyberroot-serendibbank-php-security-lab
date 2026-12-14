<div class="management-auth-shell">
    <section class="management-auth-story"><span class="management-eyebrow">SerendibBank operations</span><h1>One more<br><em>step.</em></h1><p>Confirm your sign in to enter the management workspace.</p><div class="management-story-line"></div><small>Authorized personnel access</small></section>
    <section class="management-auth-card" aria-labelledby="management-verify-title"><span class="management-eyebrow">Account verification</span><h2 id="management-verify-title">Check your inbox.</h2><p>Enter the six-digit code sent to <?= $escape($data['email']) ?>. It expires in five minutes.</p>
        <?php if (!empty($data['error'])): ?><div class="management-alert" role="alert"><?= $escape($data['error']) ?></div><?php endif; ?>
        <?php if (!empty($data['notice'])): ?><div class="management-success" role="status"><?= $escape($data['notice']) ?></div><?php endif; ?>
        <form method="post" action="/verify" class="management-form"><input type="hidden" name="_csrf" value="<?= $escape($data['csrfToken']) ?>"><label for="management-code">Verification code</label><input id="management-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" required><button class="management-button" type="submit">Open workspace <span aria-hidden="true">→</span></button></form>
        <div class="management-resend"><strong>Need a new code?</strong><p>Request another code for your registered email address.</p>
            <?php if (empty($data['resendLimitReached'])): ?><form method="post" action="/verify/resend"><input type="hidden" name="_csrf" value="<?= $escape($data['csrfToken']) ?>"><button type="submit" data-resend-button data-resend-seconds="<?= $escape((int) ($data['retrySeconds'] ?? 0)) ?>">Resend code</button></form><?php endif; ?>
            <a href="/login">Return to sign in <span aria-hidden="true">↗</span></a>
        </div>
    </section>
</div>
