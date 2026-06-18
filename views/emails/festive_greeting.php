<?php
$greetings = [
    'christmas' => [
        'title' => '🎄 Merry Christmas! 🎄',
        'message' => 'May this Christmas bring you peace, joy, and wonderful moments with your loved ones.',
        'color' => '#c41e3a',
        'icon' => '🎅'
    ],
    'new_year' => [
        'title' => '🎆 Happy New Year ' . ($year ?? date('Y')) . '! 🎆',
        'message' => 'Wishing you a year filled with new opportunities, successful transfers, and personal growth.',
        'color' => '#ffd700',
        'icon' => '🥳'
    ],
    'easter' => [
        'title' => '🐣 Happy Easter! 🐣',
        'message' => 'May this Easter bring renewal, hope, and happiness to you and your family.',
        'color' => '#9b59b6',
        'icon' => '🌷'
    ],
    'independence' => [
        'title' => '🇳🇦 Happy Independence Day, Namibia! 🇳🇦',
        'message' => 'Celebrating our beautiful nation and the dedicated educators who shape its future.',
        'color' => '#009639',
        'icon' => '🎉'
    ],
    'heroes' => [
        'title' => "Heroes' Day Greetings",
        'message' => 'Honoring the heroes who built our nation and the teachers who continue their legacy.',
        'color' => '#003580',
        'icon' => '🏆'
    ],
    'africa' => [
        'title' => '🌍 Happy Africa Day! 🌍',
        'message' => 'Celebrating our rich African heritage and the unity of our great continent.',
        'color' => '#009639',
        'icon' => '✨'
    ]
];

$current = $greetings[$occasion ?? 'christmas'] ?? $greetings['christmas'];
?>

<h2 style="color: <?= $current['color'] ?>; text-align: center;">
    <?= $current['title'] ?>
</h2>

<div style="text-align: center; font-size: 60px; padding: 20px 0;">
    <?= $current['icon'] ?>
</div>

<p style="font-size: 16px; text-align: center;">
    Dear <?= htmlspecialchars($name) ?>,
</p>

<div style="background: <?= $current['color'] ?>15; border-left: 4px solid <?= $current['color'] ?>; padding: 20px; margin: 25px 0; border-radius: 0 8px 8px 0;">
    <p style="margin: 0; font-size: 16px; color: #333;">
        <?= $current['message'] ?>
    </p>
</div>

<p style="text-align: center;">
    From all of us at iTransfer Namibia, we extend our warmest wishes to you and your loved ones during this special time.
</p>

<p style="text-align: center;">
    Thank you for being part of our community of dedicated educators working to improve education across Namibia.
</p>

<p style="text-align: center; margin: 30px 0;">
    <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/dashboard" 
       style="display: inline-block; background: <?= $current['color'] ?>; color: white; padding: 14px 40px; border-radius: 8px; text-decoration: none; font-weight: bold; font-size: 16px;">
        Visit Your Dashboard
    </a>
</p>

<p style="text-align: center;">
    Warm regards,<br>
    <strong>The iTransfer Namibia Team</strong>
</p>
