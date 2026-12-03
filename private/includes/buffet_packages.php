<?php
function render_buffet_packages(): string {
    $packages = [
        [
            'name' => 'Essentials Buffet Package',
            'price' => '$20 - $24 per person',
            'inclusions' => ['One Salad', 'One Vegetable', 'Two Starches', 'One Protein'],
        ],
        [
            'name' => 'Premium Buffet Package',
            'price' => '$25 - $27 per person',
            'inclusions' => ['One Salad', 'Two Vegetables', 'Two Starches', 'Two Proteins'],
        ],
        [
            'name' => 'Luxury Buffet Package',
            'price' => '$42 - $50 per person',
            'inclusions' => [
                'Charcuterie Station',
                'Grilled Vegetable Platter',
                'One Salad',
                'Two Vegetables',
                'Two Starches',
                'Two Proteins',
            ],
        ],
    ];
    $escape = fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    ob_start();
    ?>
<div class="grid grid-3" style="max-width: 1200px; margin: 0 auto;">
    <?php foreach ($packages as $package): ?>
        <div class="card">
            <h3 class="card-title"><?php echo $escape($package['name']); ?></h3>
            <p style="font-size: 1.2rem; font-weight: bold; margin: 1rem 0;"><?php echo $escape($package['price']); ?></p>
            <ul style="margin-top: 1rem; padding-left: 1.5rem;">
                <?php foreach ($package['inclusions'] as $inclusion): ?>
                    <li><?php echo $escape($inclusion); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endforeach; ?>
</div>
<p style="text-align: center; margin-top: 2rem; font-style: italic; color: var(--medium-gray);">
    * Fish, Steak and Veal may cost more depending on market price<br>
    * Large events may receive lower pricing per person
</p>
    <?php
    return ob_get_clean();
}
