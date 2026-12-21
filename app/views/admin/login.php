<?php
$restaurant = Helpers::restaurantConfig();

usort($profiles, function ($a, $b) {
    $order = [
        'Owner'   => 1,
        'Manager' => 2,
        'Staff'   => 3
    ];

    return ($order[$a['role']] ?? 99) <=> ($order[$b['role']] ?? 99);
});
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Helpers::e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::asset('assets/css/tokens.css')) ?>" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::asset('assets/css/admin.css')) ?>" rel="stylesheet">
</head>
<body class="pb-login-page">
    <?= Helpers::logoFilterSvg() ?>
    <div class="pb-login-card">
        <div class="mb-4">
            <div class="mb-3">
                <?= Helpers::logoHtml() ?>
            </div>
            <p class="kicker">Staff portal</p>
            <h1 class="h4 fw-bold mb-1">Sign in to Admin</h1>
        </div>

        <?php if (!empty($expired)): ?>
            <div class="alert alert-warning py-2 px-3 small rounded-0">
                Your session expired after 15 minutes of inactivity. Please sign in again.
            </div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 px-3 small rounded-0"><?= Helpers::e($error) ?></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="alert alert-success py-2 px-3 small rounded-0"><?= Helpers::e($success) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= Helpers::e(Helpers::url('/admin/login')) ?>" id="pbAdminLoginForm">
            <?= Csrf::field() ?>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Select Account Profile</label>
                <div class="d-grid gap-2">
                    <?php foreach ($profiles as $idx => $profile): ?>
                        <label class="pb-profile-option">
                            <input type="radio" name="user_id" value="<?= (int) $profile['id'] ?>" <?= $idx === 0 ? 'checked' : '' ?> required>
                            <div class="pb-profile-avatar"><?= Helpers::e(strtoupper(substr($profile['display_name'], 0, 1))) ?></div>
                            <div class="flex-grow-1">
                                <div class="fw-semibold small text-dark"><?= Helpers::e($profile['display_name']) ?></div>
                                <div class="text-secondary" style="font-size: 0.75rem;"><?= Helpers::e($profile['role']) ?></div>
                            </div>
                            <span class="pb-role-pill <?= $profile['role'] === 'Owner' ? 'is-owner' : 'is-staff' ?>">
                                <?= Helpers::e($profile['role']) ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="mb-4">
                <label for="adminPinInput" class="form-label small fw-semibold">PIN</label>
                <input type="password" id="adminPinInput" name="pin" class="form-control form-control-lg text-center fw-bold pb-pin-input"
                       inputmode="numeric" autocomplete="current-password" maxlength="12" placeholder="••••••" required>
            </div>

            <button type="submit" class="btn pb-btn-primary w-100 py-2 fw-semibold">Sign in</button>
        </form>

        <div class="text-center mt-4 pt-3 border-top">
            <a href="<?= Helpers::e(Helpers::url('/')) ?>" class="small text-secondary text-decoration-none">
                &larr; Back
            </a>
        </div>
    </div>
</body>
</html>
