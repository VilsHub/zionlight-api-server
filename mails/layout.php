<?php /* Around every message. $content is the message, $subject its subject */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($subject) ?></title>
</head>
<body style="margin: 0; padding: 24px; background: #f4f5f7; font-family: Arial, sans-serif; color: #1f2933">
    <div style="max-width: 560px; margin: 0 auto; padding: 32px; background: #ffffff; border-radius: 8px; line-height: 1.5">
        <?= $content ?>
    </div>
</body>
</html>
