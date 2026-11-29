<?php
/**
 * @var string $csrfToken
 * @var bool $isLoggedIn
 * @var string $title
 */
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?? 'DLE Games Daily'?></title>
    
    <?php if(isset($css) && is_array($css)): ?>
        <?php foreach($css as $sheet): ?>
            <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/<?= htmlspecialchars($sheet) ?>">
        <?php endforeach; ?>
    <?php endif; ?>

    <script id="app-config" type="application/json">
        <?= json_encode([
            'baseUrl' => BASE_URL,
            'isLoggedIn' => (bool)($isLoggedIn ?? false),
            'csrfToken' => $csrfToken ?? '',
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?>
    </script>
</head>
<body>
    <?php require BASE_PATH . 'templates/layout/alerts.php' ?>