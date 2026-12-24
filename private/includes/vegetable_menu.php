<?php
/** The site bootstrap supplies BASE_URL for the two event links. */
function render_event_vegetable_options(): string {
    return VegetableMenu::eventOptions();
}

function render_vegetable_menu(): string {
    return VegetableMenu::pricing();
}

function vegetable_platter_price(): string {
    return '$4.50 - $5.00 per person';
}

final class VegetableMenu {
    private const ALSO_AVAILABLE = [
        'Stuffed Polenta with Smoked Tomato Sauce',
        'Pasta Primavera',
        'Curried Vegetable Stew',
    ];
    private const PRICED_ENTREE = [
        'name' => 'Eggplant Parmesan',
        'prices' => ['Full Shallow Pan' => 120, 'Full Deep Pan' => 160],
    ];
    private const SIDES = [
        [
            'name' => 'Garlic Asparagus with Lemon Zest',
            'prices' => ['Half Pan' => 60, 'Full Shallow Pan' => 120, 'Full Deep Pan' => 150],
        ],
        [
            'name' => 'Roasted Seasonal Veg Medley',
            'prices' => ['Half Pan' => 50, 'Full Shallow Pan' => 120],
        ],
        [
            'name' => 'Ratatouille',
            'note' => 'Zucchini, yellow squash, eggplant, onion, tomato, garlic, herbs, and olive oil',
            'prices' => ['Half Pan' => 60, 'Full Shallow Pan' => 120, 'Full Deep Pan' => 150],
        ],
        [
            'name' => 'Green Beans Almondine',
            'prices' => ['Half Pan' => 55, 'Full Shallow Pan' => 115, 'Full Deep Pan' => 140],
        ],
        [
            'name' => 'Citrus Glazed Carrots with Fresh Thyme',
            'prices' => ['Half Pan' => 50, 'Full Shallow Pan' => 110, 'Full Deep Pan' => 140],
        ],
        [
            'name' => 'Sautéed Broccoli, Carrots, Red Onion & Peppers',
            'prices' => ['Half Pan' => 50, 'Full Shallow Pan' => 100, 'Full Deep Pan' => 140],
        ],
        [
            'name' => 'Stir Fry Vegetables',
            'note' => 'Broccoli, bell peppers, and mushrooms with soy, ginger, garlic, and sesame oil',
            'prices' => ['Half Pan' => 55, 'Full Shallow Pan' => 120],
        ],
    ];
    private const PLATTER = 'Grilled Vegetable Platter';

    private static function escape(string $text): string {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function dishList(array $names): string {
        $html = '<ul style="padding-left: 1.5rem; line-height: 1.8;">';
        foreach ($names as $name) {
            $html .= '<li>' . self::escape($name) . '</li>';
        }
        return $html . '</ul>';
    }

    public static function eventOptions(): string {
        $entrees = [...self::ALSO_AVAILABLE, self::PRICED_ENTREE['name']];
        $sides = [...array_column(self::SIDES, 'name'), self::PLATTER];
        $pricingUrl = BASE_URL . 'vegetables.php';

        ob_start();
        ?>
<div class="menu-section" style="margin-top: 2rem;">
    <h3 style="color: var(--primary-green); margin-bottom: 1rem; font-size: 1.3rem;">Vegetarian Options</h3>
    <div class="card">
        <?php echo self::dishList($entrees); ?>
    </div>
    <p style="text-align: center; margin-top: 1rem;">
        <a href="<?php echo self::escape($pricingUrl . '#vegetarian-options'); ?>">See vegetarian options</a>
    </p>
</div>

<div class="menu-section" style="margin-top: 2rem;">
    <h3 style="color: var(--primary-green); margin-bottom: 1rem; font-size: 1.3rem;">Vegetables</h3>
    <div class="grid grid-2">
        <?php foreach (array_chunk($sides, 4) as $group): ?>
            <div class="card">
                <?php echo self::dishList($group); ?>
            </div>
        <?php endforeach; ?>
    </div>
    <p style="text-align: center; margin-top: 1rem;">
        <a href="<?php echo self::escape($pricingUrl); ?>">See vegetable pan pricing</a>
    </p>
</div>
        <?php
        return ob_get_clean();
    }

    private static function pricedCard(array $dish): string {
        $prices = [];
        foreach ($dish['prices'] as $size => $price) {
            $prices[] = self::escape($size . ' - $' . $price);
        }
        $html = '<div class="card">'
            . '<h3 class="card-title">' . self::escape($dish['name']) . '</h3>';
        if (isset($dish['note'])) {
            $html .= '<p style="margin-bottom: 0.75rem; font-size: 0.95rem; color: var(--medium-gray);">'
                . self::escape($dish['note']) . '</p>';
        }
        return $html . '<p>' . implode('<br>', $prices) . '</p></div>';
    }

    public static function pricing(): string {
        ob_start();
        ?>
<div style="margin-top: 3rem;">
    <h2 class="section-subtitle">Vegetable Dishes</h2>
    <div class="grid grid-2">
        <?php foreach (self::SIDES as $dish): ?>
            <?php echo self::pricedCard($dish); ?>
        <?php endforeach; ?>
    </div>
</div>

<div style="margin-top: 3rem;">
    <h2 class="section-subtitle"><?php echo self::escape(self::PLATTER); ?></h2>
    <div class="card" style="max-width: 700px; margin: 0 auto;">
        <p>A colorful grilled vegetable platter priced by the guest. Price depends on the vegetable selection.</p>
        <p style="font-size: 1.1rem; font-weight: bold; color: var(--primary-red); margin-top: 1rem;"><?php echo self::escape(vegetable_platter_price()); ?></p>
    </div>
</div>

<div id="vegetarian-options" style="margin-top: 3rem; scroll-margin-top: 6rem;">
    <h2 class="section-subtitle">Vegetarian Options</h2>
    <p style="text-align: center; max-width: 700px; margin: 0 auto 1.5rem;">
        Vegetarian entrees for guests who want a main dish, not a vegetable side.
    </p>
    <div class="grid grid-2">
        <?php echo self::pricedCard(self::PRICED_ENTREE); ?>
        <div class="card">
            <h3 class="card-title">Also Available</h3>
            <?php echo self::dishList(self::ALSO_AVAILABLE); ?>
        </div>
    </div>
</div>
        <?php
        return ob_get_clean();
    }
}
