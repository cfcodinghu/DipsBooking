<?php
/**
 * Team invitation landing page.
 *
 * Variables (all from InvitationController; no queries here):
 *   $csrfToken, $error (?string), $token (string),
 *   $invitation (?array{email: string, business: string})
 */
$csrfToken = $csrfToken ?? '';
$error = $error ?? null;
$token = $token ?? '';
$invitation = $invitation ?? null;
?>
<!DOCTYPE html>
<html lang="<?= \App\Engine\Locale::getLocale() ?>" dir="<?= \App\Engine\Locale::direction() ?>">
<head>
    <script src="/js/theme.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title><?= __('auth.invitation_heading') ?> · <?= e(app_name()) ?></title>
    <?php include dirname(__DIR__) . '/partials/admin-head.php'; ?>
    <link rel="stylesheet" href="/assets/css/admin-css.css?v=<?= filemtime(dirname(__DIR__, 2) . '/public/assets/css/admin-css.css') ?>">
    <style>body { background: var(--vb-bg-base); min-height: 100vh; display: flex; overflow: hidden; }</style>
</head>
<body>
    <div class="login-env">
        <svg class="login-env-voxel" width="240" height="260" viewBox="0 0 48 52" xmlns="http://www.w3.org/2000/svg">
            <polygon points="24,2 46,14 24,26 2,14" fill="currentColor" opacity="1.0"/>
            <polygon points="2,14 24,26 24,50 2,38" fill="currentColor" opacity="0.7"/>
            <polygon points="46,14 24,26 24,50 46,38" fill="currentColor" opacity="0.4"/>
        </svg>
    </div>

    <div class="login-panel">
        <div class="login-inner">
            <a href="/" class="login-hero">
                <svg class="login-hero-cube" width="56" height="60" viewBox="0 0 48 52" xmlns="http://www.w3.org/2000/svg">
                    <polygon points="24,2 46,14 24,26 2,14" fill="var(--vb-accent)" opacity="1.0"/>
                    <polygon points="2,14 24,26 24,50 2,38" fill="var(--vb-accent)" opacity="0.7"/>
                    <polygon points="46,14 24,26 24,50 46,38" fill="var(--vb-accent)" opacity="0.4"/>
                </svg>
                <span class="login-hero-name"><?= e(app_name()) ?></span>
            </a>

            <div class="login-form-card">
                <h2><?= __('auth.invitation_heading') ?></h2>

                <?php if ($error !== null): ?>
                    <div class="vb-alert vb-alert-error login-error" role="alert" data-invitation-state="invalid">
                        <?= e($error) ?>
                    </div>
                <?php elseif (is_array($invitation)): ?>
                    <p style="color: var(--vb-text-muted); font-size: 14px; margin-bottom: 20px;">
                        <?= e(__('auth.invitation_sub', ['business' => $invitation['business'], 'email' => $invitation['email']])) ?>
                    </p>
                    <form method="POST" action="/admin/invitation" data-invitation-state="pending">
                        <input type="hidden" name="_csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="token" value="<?= e($token) ?>">
                        <button type="submit" class="vb-btn vb-btn-primary login-submit"><?= __('auth.invitation_button') ?></button>
                    </form>
                <?php endif; ?>

                <div style="text-align: center; margin-top: 16px;">
                    <a href="/admin/login" style="color: var(--vb-text-muted); font-size: 13px; text-decoration: none;"><?= __('auth.back_to_login') ?></a>
                </div>
            </div>

            <div class="login-footer">
                <?= __('auth.footer', ['app_name' => app_name()]) ?>
            </div>
        </div>
    </div>
</body>
</html>
