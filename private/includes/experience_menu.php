<?php
/**
 * Experience menu fragments for the BBQ and Caribbean pages.
 * Dish facts and presentation stay private to this module.
 *
 * @throws InvalidArgumentException for an unsupported protein selection.
 */
function render_experience_serving(): string {
    $yields = [
        ['Full Half Pan:', '10 - 12 people'],
        ['Full Shallow Pan:', '18 - 20 people'],
        ['Full Deep Pan:', '30 - 35 people'],
    ];
    $portions = [
        ['Protein per person:', '6 - 8 ounces (depending on the event)'],
        ['Multiple proteins:', '4 - 5 ounces per person of each'],
    ];

    $cells = '';
    foreach ($yields as [$label, $people]) {
        $cells .= '<div>' . "\n"
            . '<p><strong>' . experience_escape($label) . '</strong> ' . experience_escape($people) . '</p>' . "\n"
            . '</div>' . "\n";
    }
    $portionLines = [];
    foreach ($portions as [$label, $amount]) {
        $portionLines[] = '<strong>' . experience_escape($label) . '</strong> ' . experience_escape($amount);
    }

    return '<div style="margin-top: 3rem; padding: 2rem; background-color: var(--light-gray); border-radius: 8px;">' . "\n"
        . '<h2 class="section-subtitle">Serving Information</h2>' . "\n"
        . '<div class="grid grid-3" style="margin-top: 1.5rem;">' . "\n"
        . $cells
        . '</div>' . "\n"
        . '<p style="margin-top: 1rem; font-style: italic;">' . "\n"
        . implode('<br>' . "\n", $portionLines) . "\n"
        . '</p>' . "\n"
        . '</div>' . "\n";
}

function render_experience_proteins(string $selection): string {
    if ($selection !== 'bbq' && $selection !== 'caribbean') {
        throw new InvalidArgumentException('Unsupported protein selection: ' . $selection);
    }

    $dishes = [
        'smoke-brisket' => [
            'name' => 'Smoke Brisket',
            'lines' => ['$29 per lb. (minimum 10lbs)'],
        ],
        'bbq-ribs' => [
            'name' => 'BBQ Ribs',
            'lines' => ['$26.50 per rack'],
        ],
        'jerk-ribs' => [
            'name' => 'Jerk Ribs',
            'lines' => ['$26.50 per rack'],
        ],
        'bbq-chicken-legs' => [
            'name' => 'BBQ Chicken Legs',
            'lines' => ['10 people - $80', '20 people - $160', '50 people - $350'],
        ],
        'jerk-chicken-legs' => [
            'name' => 'Jerk Chicken Legs',
            'lines' => ['10 people - $80', '20 people - $160', '50 people - $350'],
        ],
        'airline-bbq-chicken-breast' => [
            'name' => 'Airline BBQ Chicken Breast',
            'lines' => ['10 people - $100', '20 people - $200', '50 people - $450'],
        ],
        'airline-jerk-chicken-breast' => [
            'name' => 'Airline Jerk Chicken Breast',
            'lines' => ['10 people - $100', '20 people - $200', '50 people - $450'],
        ],
        'pulled-pork' => [
            'name' => 'Slow Smoke Pulled Pork',
            'lines' => ['$17.99 per pound (minimum 10lbs)'],
        ],
        'pulled-chicken' => [
            'name' => 'Slow Smoke Pulled Chicken',
            'lines' => ['$16.99 per pound (minimum 10lbs)'],
        ],
        'wings' => [
            'name' => 'Smoke Kissed & Grilled Wings',
            'lines' => ['2 dozen - $48', '4 dozen - $96', '5 dozen - $110'],
        ],
        'tilapia' => [
            'name' => 'Wadadli Style Tilapia',
            'lines' => ['Full Shallow Pan - $140 (20-25 portions)'],
            'note' => 'With onions, peppers, herbs, tomatoes, olive oil & vinegar',
        ],
        'snapper' => [
            'name' => 'Wadadli Style Snapper',
            'lines' => ['Market price'],
        ],
        'other-fish' => [
            'name' => 'Other Fish',
            'lines' => ['Market price'],
        ],
    ];
    $selections = [
        'bbq' => [
            'smoke-brisket', 'bbq-ribs', 'jerk-ribs', 'bbq-chicken-legs', 'jerk-chicken-legs',
            'airline-bbq-chicken-breast', 'airline-jerk-chicken-breast', 'pulled-pork',
            'pulled-chicken', 'wings',
        ],
        'caribbean' => [
            'jerk-chicken-legs', 'airline-jerk-chicken-breast', 'jerk-ribs', 'tilapia',
            'snapper', 'other-fish',
        ],
    ];

    $html = '';
    foreach ($selections[$selection] as $dishKey) {
        $dish = $dishes[$dishKey];
        $html .= experience_priced_card($dish['name'], $dish['lines'], $dish['note'] ?? null);
    }
    return $html;
}

function render_experience_addons(): string {
    $sections = [
        [
            'heading' => 'Cold Sides',
            'class' => 'grid grid-2',
            'style' => 'max-width: 800px; margin: 0 auto;',
            'items' => [
                ['Coleslaw', ['$3 per person']],
                ['Roasted Potato Salad', ['$3.50 per person']],
                ['Macaroni Salad', ['$3 per person']],
                ['Wadadli Salad with Passion Fruit Vinaigrette', [
                    '10 people - $50', '20 people - $100', '30 people - $150', '50 people - $200',
                ]],
            ],
        ],
        [
            'heading' => 'Drinks (Gallon Size)',
            'class' => 'grid grid-4',
            'style' => 'max-width: 900px; margin: 0 auto;',
            'items' => [
                ['Tamarind', ['$10 per gallon']],
                ['Passion Fruit', ['$15 per gallon']],
                ['Fresh Ginger Beer', ['$15 per gallon']],
                ['Hibiscus Drink', ['$15 per gallon']],
            ],
        ],
        [
            'heading' => 'Other Items',
            'class' => 'grid grid-2',
            'style' => 'max-width: 600px; margin: 0 auto;',
            'items' => [
                ['Cornbread', ['$1.00 per piece']],
                ['Dinner Rolls', ['$0.50 each']],
            ],
        ],
    ];

    $html = '';
    foreach ($sections as $section) {
        $cards = '';
        foreach ($section['items'] as [$name, $lines]) {
            $cards .= experience_priced_card($name, $lines);
        }
        $html .= '<div style="margin-top: 3rem;">' . "\n"
            . '<h2 class="section-subtitle">' . experience_escape($section['heading']) . '</h2>' . "\n"
            . '<div class="' . experience_escape($section['class']) . '" style="' . experience_escape($section['style']) . '">' . "\n"
            . $cards
            . '</div>' . "\n"
            . '</div>' . "\n";
    }

    $html .= '<div style="margin-top: 3rem; padding: 2rem; background-color: var(--light-gray); border-radius: 8px;">' . "\n"
        . '<h2 class="section-subtitle">Catering Supplies</h2>' . "\n"
        . '<p style="margin-bottom: 1rem;">' . "\n"
        . '<strong>' . experience_escape('Disposable Tableware') . '</strong> '
        . experience_escape('available upon request – includes plates, bowls, cups, napkins and utensils') . "\n"
        . '</p>' . "\n"
        . '<p>' . "\n"
        . '<strong>' . experience_escape('Disposable wire chafing racks, sternos and serving utensils kits') . '</strong> '
        . experience_escape('available. Price is $25 per set') . "\n"
        . '</p>' . "\n"
        . '</div>' . "\n";
    return $html;
}

function experience_priced_card(string $name, array $lines, ?string $note = null): string {
    $prices = [];
    foreach ($lines as $line) {
        $prices[] = experience_escape($line);
    }
    $html = '<div class="card">' . "\n"
        . '<h3 class="card-title">' . experience_escape($name) . '</h3>' . "\n"
        . '<p style="font-size: 1.1rem; font-weight: bold; color: var(--primary-red);">'
        . implode('<br>', $prices) . '</p>' . "\n";
    if ($note !== null) {
        $html .= '<p style="margin-top: 0.5rem; font-size: 0.9rem;">' . experience_escape($note) . '</p>' . "\n";
    }
    return $html . '</div>' . "\n";
}

function experience_escape(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
