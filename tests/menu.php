<?php
define('BASE_URL', '/menu-test/');

function expect(bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function menu_document(string $html): DOMXPath {
    $document = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    try {
        expect($document->loadHTML('<meta charset="UTF-8">' . $html, LIBXML_NONET), 'Menu HTML must parse');
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
    }
    return new DOMXPath($document);
}

function php_output(string $code, array $arguments = []): string {
    $process = proc_open([
        PHP_BINARY, '-d', 'allow_url_fopen=0', '-d', 'allow_url_include=0',
        '-d', 'disable_functions=mail,curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client',
        '-r', $code, ...$arguments,
    ], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, []);
    expect(is_resource($process), 'PHP subprocess must start');
    $output = stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    expect(proc_close($process) === 0 && $errors === '', 'PHP subprocess must succeed without warnings: ' . $errors);
    return $output;
}

function expect_menu(DOMXPath $xpath, DOMElement $grid, array $expected, string $heading, array $expectedLinks = []): void {
    $cards = $xpath->query('./div', $grid);
    expect($cards->length === count($expected), 'Complete card count');
    $links = [];
    foreach ($expected as $index => [$name, $prices]) {
        $card = $cards->item($index);
        expect($card->getAttribute('class') === 'card', "$name card class");
        $titles = $xpath->query('./h1 | ./h2 | ./h3 | ./h4 | ./h5 | ./h6', $card);
        expect($titles->length === 1, "$name has one heading");
        $title = $titles->item(0);
        expect($title->tagName === $heading && $title->getAttribute('class') === 'card-title', "$name heading hierarchy and class");
        expect(trim($title->textContent) === $name, "Card $index must be $name");
        $actualPrices = [];
        foreach ($xpath->query('./p[1]/text()', $card) as $price) {
            $line = trim(preg_replace('/\s+/', ' ', $price->textContent));
            if ($line !== '') {
                $actualPrices[] = $line;
            }
        }
        expect($actualPrices === $prices, "$name offered pan sizes and prices");
        foreach ($xpath->query('.//a', $card) as $link) {
            expect($link->parentNode->getAttribute('style') === 'margin-top: 0.75rem;', "$name related link spacing");
            $links[] = [$name, trim($link->textContent), $link->getAttribute('href')];
        }
    }
    expect($links === $expectedLinks, 'Related menu link cards, order, text and destinations');
}

function style_declarations(string $style): array {
    $style = preg_replace('/\s+/', ' ', trim($style));
    $style = preg_replace('/\s*([:;])\s*/', '$1', $style);
    $declarations = explode(';', rtrim($style, ';'));
    sort($declarations);
    return $declarations;
}

function expect_buffet_packages(DOMXPath $xpath, ?DOMNode $grid, array $packages, array $notes, string $context): void {
    expect(
        $grid instanceof DOMElement && $grid->tagName === 'div' && $grid->getAttribute('class') === 'grid grid-3',
        "$context has a three-column Buffet package grid"
    );
    expect(
        style_declarations($grid->getAttribute('style')) === style_declarations('max-width: 1200px; margin: 0 auto;'),
        "$context grid width and centering"
    );
    $cards = $xpath->query('./*', $grid);
    expect($cards->length === count($packages), "$context has exactly one set of Buffet packages");
    foreach ($packages as $index => [$name, $price, $inclusions]) {
        $card = $cards->item($index);
        expect($card->tagName === 'div' && $card->getAttribute('class') === 'card', "$context $name card");
        $elements = $xpath->query('./*', $card);
        expect($elements->length === 3, "$context $name has a heading, price and inclusion list");
        [$heading, $priceLine, $list] = iterator_to_array($elements);
        expect(
            $heading->tagName === 'h3' && $heading->getAttribute('class') === 'card-title'
                && $xpath->evaluate('normalize-space(.)', $heading) === $name,
            "$context card $index has the $name heading"
        );
        expect(
            $priceLine->tagName === 'p' && $xpath->evaluate('normalize-space(.)', $priceLine) === $price,
            "$context $name per-person price"
        );
        expect($list->tagName === 'ul', "$context $name uses an unordered list");
        $items = [];
        foreach ($xpath->query('./*', $list) as $item) {
            expect($item->tagName === 'li', "$context $name inclusion is a list item");
            $items[] = $xpath->evaluate('normalize-space(.)', $item);
        }
        expect($items === $inclusions, "$context $name complete inclusions in order");
    }

    $pricingNotes = $xpath->query('following-sibling::*[1][self::p]', $grid)->item(0);
    expect($pricingNotes instanceof DOMElement, "$context pricing notes follow the grid");
    expect($xpath->query('./*', $pricingNotes)->length === 1, "$context pricing notes have one separator");
    $breaks = $xpath->query('./br', $pricingNotes);
    expect($breaks->length === 1, "$context pricing notes are separated by a line break");
    $break = $breaks->item(0);
    expect([
        $xpath->evaluate('normalize-space(preceding-sibling::text()[1])', $break),
        $xpath->evaluate('normalize-space(following-sibling::text()[1])', $break),
    ] === $notes, "$context complete pricing notes in order");
}

$starches = [
    ['Jasmine Rice', ['Half Pan - $30', 'Full Shallow Pan - $60', 'Full Deep Pan - $120']],
    ['Yellow Rice', ['Half Pan - $30', 'Full Shallow Pan - $60', 'Full Deep Pan - $120']],
    ['Spinach Rice', ['Half Pan - $30', 'Full Shallow Pan - $60', 'Full Deep Pan - $120']],
    ['Brown Rice', ['Half Pan - $35', 'Full Shallow Pan - $70', 'Full Deep Pan - $140']],
    ['Blended Rice', ['Half Pan - $40', 'Full Shallow Pan - $75', 'Full Deep Pan - $150']],
    ['Herb Roasted Potatoes', ['Half Pan - $25', 'Full Shallow Pan - $45', 'Full Deep Pan - $100']],
    ['Creamy Garlic Potatoes', ['Half Pan - $40', 'Full Shallow Pan - $60', 'Full Deep Pan - $120']],
    ['Rustic Mashed Potatoes', ['Half Pan - $40', 'Full Shallow Pan - $60', 'Full Deep Pan - $120']],
    ['Scalloped Potatoes', ['Half Pan - $40', 'Full Shallow Pan - $60', 'Full Deep Pan - $120']],
    ['Mac & Cheese', ['Half Pan - $50', 'Full Shallow Pan - $100', 'Full Deep Pan - $140']],
    ['Baked Ziti', ['Half Pan - $50', 'Full Shallow Pan - $100', 'Full Deep Pan - $140']],
];
$hotSides = [
    ['Mac & Cheese', ['Half Pan - $50', 'Full Shallow Pan - $100', 'Full Deep Pan - $140']],
    ['Rice (Jasmine / Bean / Yellow)', ['Half Pan - $30', 'Full Shallow Pan - $60', 'Full Deep Pan - $120']],
    ['Herb Roasted Potatoes', ['Half Pan - $25', 'Full Shallow Pan - $45', 'Full Deep Pan - $100']],
    ['BBQ Beans', ['Full Shallow Pan - $70', 'Full Deep Pan - $100']],
    ['Fried Plantain', ['Half Pan - $50', 'Full Shallow Pan - $100', 'Full Deep Pan - $150']],
    ['Cabbage & Carrot', ['Half Pan - $45', 'Full Shallow Pan - $80', 'Full Deep Pan - $120']],
    ['Vegetable Medley', ['Half Pan - $40', 'Full Shallow Pan - $85', 'Full Deep Pan - $140']],
];
$relatedLinks = [
    ['Herb Roasted Potatoes', 'See all starch options', BASE_URL . 'starches.php'],
    ['Vegetable Medley', 'See all vegetable options', BASE_URL . 'vegetables.php'],
];

expect(is_file(__DIR__ . '/../private/includes/pan_menu.php'), 'Pan menu rendering module must exist');
require __DIR__ . '/../private/includes/pan_menu.php';
foreach (['starches' => [$starches, 'h2', []], 'hot-sides' => [$hotSides, 'h3', $relatedLinks]] as $menu => [$expected, $heading, $links]) {
    ob_start();
    try {
        $html = render_pan_menu($menu);
    } finally {
        $output = ob_get_clean();
    }
    expect($output === '', "$menu rendering returns HTML without output");
    $xpath = menu_document('<div id="pan-menu">' . $html . '</div>');
    expect_menu($xpath, $xpath->query('//*[@id="pan-menu"]')->item(0), $expected, $heading, $links);
    expect(str_contains($html, 'Mac &amp; Cheese') && !str_contains($html, 'Mac & Cheese'), "$menu ampersand escaping");
    if ($menu === 'hot-sides') {
        expect(str_contains($html, 'Cabbage &amp; Carrot'), 'Hot Sides ampersand escaping');
    }
    echo "PASS $menu rendering: complete order, headings, pan sizes, prices, escaping and links\n";
}

foreach (['', 'vegetables', 'Hot Sides', 'starches '] as $menu) {
    $rejected = false;
    ob_start();
    try {
        render_pan_menu($menu);
    } catch (InvalidArgumentException $error) {
        $rejected = true;
    } finally {
        $output = ob_get_clean();
    }
    expect($rejected && $output === '', 'Unsupported menu keys must throw before any output');
}
echo "PASS unsupported menu keys throw before output\n";

$escapedHtml = php_output(
    'define("BASE_URL", "/menu-test/&\"\'<\xFF>/"); require $argv[1]; echo render_pan_menu("hot-sides");',
    [__DIR__ . '/../private/includes/pan_menu.php']
);
expect(str_contains($escapedHtml, 'href="/menu-test/&amp;&quot;&#039;&lt;�&gt;/starches.php"'), 'Link attributes escape quotes, ampersands and invalid UTF-8');
$xpath = menu_document($escapedHtml);
expect($xpath->query('//a')->length === 2, 'Escaping must preserve exactly two related links');
foreach ($xpath->query('//a') as $link) {
    expect($link->attributes->length === 1, 'BASE_URL must remain inside the href attribute');
}
echo "PASS related link attributes use UTF-8 quote and invalid-character escaping\n";

foreach (['starches.php', 'bbq-experience.php', 'caribbean-experience.php'] as $page) {
    $html = php_output('define("ENV_LOADED", true); require $argv[1];', [__DIR__ . '/../public/' . $page]);
    $xpath = menu_document($html);
    if ($page === 'starches.php') {
        $grids = $xpath->query('//main//div[@class="grid grid-2"]');
        expect($grids->length === 1, 'Starches keeps its enclosing grid');
        $grid = $grids->item(0);
        expect($grid->getAttribute('style') === 'margin-top: 3rem;', 'Starches grid spacing');
        expect_menu($xpath, $grid, $starches, 'h2');
    } else {
        $headings = $xpath->query('//main//h2[@class="section-subtitle" and normalize-space(.)="Hot Sides"]');
        expect($headings->length === 1, "$page retains the Hot Sides section heading");
        $heading = $headings->item(0);
        expect($heading->parentNode->getAttribute('style') === 'margin-top: 3rem;', "$page Hot Sides section spacing");
        $grid = $xpath->query('following-sibling::*[1]', $heading)->item(0);
        expect($grid instanceof DOMElement && $grid->getAttribute('class') === 'grid grid-2', "$page keeps its enclosing grid");
        expect_menu($xpath, $grid, $hotSides, 'h3', [
            ['Herb Roasted Potatoes', 'See all starch options', '/starches.php'],
            ['Vegetable Medley', 'See all vegetable options', '/vegetables.php'],
        ]);
        expect(str_contains($html, 'Cabbage &amp; Carrot'), "$page escapes Hot Sides dish names");
    }
    expect(str_contains($html, 'Mac &amp; Cheese'), "$page escapes the shared dish name");
    echo "PASS $page: credential-free output, complete Pan menu and shared offerings\n";
}

$buffetPackages = [
    ['Essentials Buffet Package', '$20 - $24 per person', ['One Salad', 'One Vegetable', 'Two Starches', 'One Protein']],
    ['Premium Buffet Package', '$25 - $27 per person', ['One Salad', 'Two Vegetables', 'Two Starches', 'Two Proteins']],
    ['Luxury Buffet Package', '$42 - $50 per person', [
        'Charcuterie Station', 'Grilled Vegetable Platter', 'One Salad', 'Two Vegetables', 'Two Starches', 'Two Proteins',
    ]],
];
$buffetNotes = [
    '* Fish, Steak and Veal may cost more depending on market price',
    '* Large events may receive lower pricing per person',
];

$buffetModule = __DIR__ . '/../private/includes/buffet_packages.php';
expect(is_file($buffetModule), 'Buffet package rendering module must exist');
$html = php_output('
    ob_start();
    require $argv[1];
    $html = render_buffet_packages();
    if (ob_get_clean() !== "") {
        throw new RuntimeException("Buffet package rendering must return HTML without output");
    }
    echo $html;
', [$buffetModule]);
$xpath = menu_document('<div id="buffet-packages">' . $html . '</div>');
$fragment = $xpath->query('//*[@id="buffet-packages"]/*');
expect($fragment->length === 2, 'Buffet package fragment contains the grid and pricing notes');
expect_buffet_packages($xpath, $fragment->item(0), $buffetPackages, $buffetNotes, 'Buffet package fragment');
echo "PASS Buffet package rendering: complete tiers, prices, ordered inclusions and pricing notes\n";

function expect_vegetable_list(DOMXPath $xpath, DOMElement $card, array $expected): void {
    expect($card->getAttribute('class') === 'card', 'Vegetable list has its own card');
    $list = $xpath->query('./ul', $card)->item(0);
    expect($list instanceof DOMElement && $xpath->query('./ul', $card)->length === 1
        && !str_contains($card->textContent, '$'), 'One unpriced list per card');
    expect(style_declarations($list->getAttribute('style')) === style_declarations('padding-left: 1.5rem; line-height: 1.8;'),
        'Vegetable list spacing');
    $names = [];
    foreach ($xpath->query('./li', $list) as $item) {
        $names[] = trim($item->textContent);
    }
    expect($names === $expected, 'Expected ordered list starting with ' . $expected[0]);
}

function expect_event_vegetables(DOMXPath $xpath, DOMElement $menu, string $base): void {
    $sections = $xpath->query('./div[@class="menu-section"][h3="Vegetarian Options" or h3="Vegetables"]', $menu);
    expect($sections->length === 2, 'One vegetarian and one vegetable section');
    [$vegetarian, $sides] = iterator_to_array($sections);
    expect($vegetarian->nextElementSibling === $sides, 'Vegetables immediately follow Vegetarian Options');
    expect($xpath->query('./div', $vegetarian)->length === 1, 'One vegetarian card');
    expect_vegetable_list($xpath, $xpath->query('./div', $vegetarian)->item(0), [
        'Stuffed Polenta with Smoked Tomato Sauce', 'Pasta Primavera', 'Curried Vegetable Stew', 'Eggplant Parmesan',
    ]);
    $cards = $xpath->query('./div[@class="grid grid-2"]/div', $sides);
    expect($cards->length === 2, 'Two vegetable cards in a two-column grid');
    expect_vegetable_list($xpath, $cards->item(0), [
        'Garlic Asparagus with Lemon Zest', 'Roasted Seasonal Veg Medley', 'Ratatouille', 'Green Beans Almondine',
    ]);
    expect_vegetable_list($xpath, $cards->item(1), [
        'Citrus Glazed Carrots with Fresh Thyme', 'Sautéed Broccoli, Carrots, Red Onion & Peppers',
        'Stir Fry Vegetables', 'Grilled Vegetable Platter',
    ]);
    foreach ([
        [$vegetarian, 'Vegetarian Options', 'See vegetarian options', 'vegetables.php#vegetarian-options'],
        [$sides, 'Vegetables', 'See vegetable pan pricing', 'vegetables.php'],
    ] as [$section, $heading, $label, $destination]) {
        $title = $section->firstElementChild;
        expect($title->tagName === 'h3' && $title->textContent === $heading, "$heading section order");
        expect(style_declarations($title->getAttribute('style'))
            === style_declarations('color: var(--primary-green); margin-bottom: 1rem; font-size: 1.3rem;'),
            "$heading title style");
        expect(style_declarations($section->getAttribute('style')) === ['margin-top:2rem']
            && style_declarations($section->lastElementChild->getAttribute('style'))
                === style_declarations('text-align: center; margin-top: 1rem;'), "$heading section and link spacing");
        expect($xpath->query('.//a', $section)->length === 1, "One $heading link");
        $links = $xpath->query('./*[last()][self::p]/a', $section);
        expect($links->length === 1 && $links->item(0)->textContent === $label
            && $links->item(0)->getAttribute('href') === $base . $destination, "$heading closing link");
    }
}

require __DIR__ . '/../private/includes/vegetable_menu.php';
ob_start();
$eventOptions = render_event_vegetable_options();
expect(ob_get_clean() === '', 'Event vegetable options return without output');
$xpath = menu_document('<div id="suggestions">' . $eventOptions . '</div>');
expect_event_vegetables($xpath, $xpath->query('//*[@id="suggestions"]')->item(0), BASE_URL);
expect(str_contains($eventOptions, 'Sautéed Broccoli, Carrots, Red Onion &amp; Peppers'), 'Event dish escaped once');
$escapedOptions = php_output(
    'define("BASE_URL", "/menu-test/&\"\'<\xFF>/"); require $argv[1]; echo render_event_vegetable_options();',
    [__DIR__ . '/../private/includes/vegetable_menu.php']
);
foreach (['vegetables.php#vegetarian-options', 'vegetables.php'] as $destination) {
    expect(str_contains($escapedOptions, 'href="/menu-test/&amp;&quot;&#039;&lt;�&gt;/' . $destination . '"'),
        "Event link escapes the full URL for $destination");
}
echo "PASS Vegetable menu event suggestions: cards, order, escaping and links\n";

function expect_vegetable_card(DOMXPath $xpath, DOMElement $card, string $name, string $prices, ?string $note = null): void {
    expect($card->getAttribute('class') === 'card', "$name card");
    expect($xpath->evaluate('string(./h3[@class="card-title"])', $card) === $name, "$name card title");
    $paragraphs = $xpath->query('./p', $card);
    expect($paragraphs->length === ($note === null ? 1 : 2), "$name paragraph count");
    if ($note !== null) {
        $ingredients = $paragraphs->item(0);
        expect($ingredients->textContent === $note && style_declarations($ingredients->getAttribute('style'))
            === style_declarations('margin-bottom: 0.75rem; font-size: 0.95rem; color: var(--medium-gray);'),
            "$name ingredient note");
    }
    $price = $paragraphs->item($paragraphs->length - 1);
    expect($price->ownerDocument->saveHTML($price) === "<p>$prices</p>", "$name pan sizes, prices and line breaks");
}

function expect_vegetable_menu(DOMXPath $xpath, DOMElement $container): void {
    $sections = $xpath->query('./div[h2[@class="section-subtitle"]]', $container);
    expect($sections->length === 3, 'Three Vegetable menu sections');
    [$dishes, $platter, $vegetarian] = iterator_to_array($sections);
    expect($xpath->evaluate('string(./h2)', $dishes) === 'Vegetable Dishes', 'Vegetable Dishes first');
    $cards = $xpath->query('./div[@class="grid grid-2"]/div', $dishes);
    expect($cards->length === 7, 'Seven vegetable sides in a two-column grid');
    $expected = [
        ['Garlic Asparagus with Lemon Zest', 'Half Pan - $60<br>Full Shallow Pan - $120<br>Full Deep Pan - $150'],
        ['Roasted Seasonal Veg Medley', 'Half Pan - $50<br>Full Shallow Pan - $120'],
        ['Ratatouille', 'Half Pan - $60<br>Full Shallow Pan - $120<br>Full Deep Pan - $150',
            'Zucchini, yellow squash, eggplant, onion, tomato, garlic, herbs, and olive oil'],
        ['Green Beans Almondine', 'Half Pan - $55<br>Full Shallow Pan - $115<br>Full Deep Pan - $140'],
        ['Citrus Glazed Carrots with Fresh Thyme', 'Half Pan - $50<br>Full Shallow Pan - $110<br>Full Deep Pan - $140'],
        ['Sautéed Broccoli, Carrots, Red Onion & Peppers', 'Half Pan - $50<br>Full Shallow Pan - $100<br>Full Deep Pan - $140'],
        ['Stir Fry Vegetables', 'Half Pan - $55<br>Full Shallow Pan - $120',
            'Broccoli, bell peppers, and mushrooms with soy, ginger, garlic, and sesame oil'],
    ];
    foreach ($expected as $index => $dish) {
        expect_vegetable_card($xpath, $cards->item($index), ...$dish);
    }

    expect($xpath->evaluate('string(./h2)', $platter) === 'Grilled Vegetable Platter', 'Platter follows the sides');
    expect($xpath->evaluate('string(./div[@class="card"]/p[1])', $platter)
        === 'A colorful grilled vegetable platter priced by the guest. Price depends on the vegetable selection.',
        'Platter description');
    expect($xpath->evaluate('string(./div/p[2])', $platter) === '$4.50 - $5.00 per person', 'Platter price');
    $rate = $xpath->query('./div/p[2]', $platter)->item(0);
    expect(style_declarations($rate->getAttribute('style')) === style_declarations(
        'font-size: 1.1rem; font-weight: bold; color: var(--primary-red); margin-top: 1rem;'
    ), 'Platter price emphasis');

    expect($xpath->query('//*[@id="vegetarian-options"]')->length === 1
        && $vegetarian->getAttribute('id') === 'vegetarian-options'
        && $xpath->evaluate('string(./h2)', $vegetarian) === 'Vegetarian Options'
        && in_array('scroll-margin-top:6rem', style_declarations($vegetarian->getAttribute('style')), true),
        'Unique vegetarian target and scroll offset');
    expect($xpath->evaluate('normalize-space(./p)', $vegetarian)
        === 'Vegetarian entrees for guests who want a main dish, not a vegetable side.', 'Vegetarian introduction');
    $cards = $xpath->query('./div[@class="grid grid-2"]/div', $vegetarian);
    expect($cards->length === 2, 'Two vegetarian cards');
    expect_vegetable_card($xpath, $cards->item(0), 'Eggplant Parmesan', 'Full Shallow Pan - $120<br>Full Deep Pan - $160');
    $also = $cards->item(1);
    expect($xpath->evaluate('string(./h3[@class="card-title"])', $also) === 'Also Available', 'Also Available title');
    expect_vegetable_list($xpath, $also, [
        'Stuffed Polenta with Smoked Tomato Sauce', 'Pasta Primavera', 'Curried Vegetable Stew',
    ]);
}

ob_start();
$vegetableMenu = render_vegetable_menu();
$platterPrice = vegetable_platter_price();
expect(ob_get_clean() === '', 'Vegetable menu and platter price return without output');
expect($platterPrice === '$4.50 - $5.00 per person', 'Plain platter price');
expect(str_contains($vegetableMenu, 'Sautéed Broccoli, Carrots, Red Onion &amp; Peppers'), 'Pricing dish escaped once');
$xpath = menu_document('<div id="pricing">' . $vegetableMenu . '</div>');
expect_vegetable_menu($xpath, $xpath->query('//*[@id="pricing"]')->item(0));
echo "PASS Vegetable menu pricing: sides, notes, pan sizes, platter and vegetarian options\n";

$eventPackageSections = [
    'weddings.php' => [
        'Wedding Menu Packages',
        'We offer flexible menu packages. Pricing (prices may vary based on selections and market prices):',
        'margin-top: 3rem;',
        'text-align: center; margin-bottom: 2rem;',
    ],
    'corporate.php' => [
        'Corporate Menu Packages',
        'Flexible pricing options to fit your corporate budget:',
        'margin-top: 3rem; padding: 2rem; background-color: var(--light-gray); border-radius: 8px;',
        'margin-bottom: 1.5rem; text-align: center;',
    ],
    'private-events.php' => [
        'Private Event Menu',
        'Flexible menu packages to fit your event and budget. Pricing (prices may vary based on selections and market prices):',
        'margin-top: 3rem; padding: 2rem; background-color: var(--light-gray); border-radius: 8px;',
        'margin-bottom: 1.5rem; text-align: center;',
    ],
];

function expect_event_entrees(DOMXPath $xpath, DOMElement $section, array $expected, string $html): void {
    $heading = $expected['heading'];
    expect($section->tagName === 'div' && $section->getAttribute('class') === 'menu-section'
        && $xpath->query('./*', $section)->length === 2, "$heading section contains only the heading and grid");
    $title = $section->firstElementChild;
    expect($title->tagName === 'h3' && $title->textContent === $heading
        && style_declarations($title->getAttribute('style'))
            === style_declarations('color: var(--primary-green); margin-bottom: 1rem; font-size: 1.3rem;'),
        "$heading section title and style");
    $grid = $section->lastElementChild;
    $cards = $xpath->query('./*', $grid);
    expect($grid->tagName === 'div' && $grid->getAttribute('class') === 'grid grid-2'
        && $cards->length === count($expected['cards']), "$heading four cards in a two-column grid");
    foreach (array_keys($expected['cards']) as $index => $name) {
        $card = $cards->item($index);
        expect($card->tagName === 'div' && $card->getAttribute('class') === 'card'
            && $xpath->query('./*', $card)->length === 2, "$heading card $index contains a title and list");
        $label = $card->firstElementChild;
        expect($label->tagName === 'h4' && $label->getAttribute('class') === 'card-title'
            && $label->textContent === $name && $label->getAttribute('style') === 'font-size: 1.2rem;',
            "$heading card $index is $name");
        $list = $card->lastElementChild;
        expect($list->tagName === 'ul' && style_declarations($list->getAttribute('style'))
            === style_declarations('margin-top: 0.5rem; padding-left: 1.5rem; line-height: 1.8;'),
            "$heading $name list and spacing");
        $dishes = [];
        foreach ($xpath->query('./*', $list) as $item) {
            expect($item->tagName === 'li', "$heading $name list item");
            $dishes[] = trim($item->textContent);
        }
        expect($dishes === $expected['cards'][$name], "$heading $name ordered dishes");
        foreach ([$name, ...$dishes] as $text) {
            if (str_contains($text, '&')) {
                expect(str_contains($html, str_replace('&', '&amp;', $text)), "$heading escapes $text once");
            }
        }
    }
}

$eventEntrees = [
    'weddings' => [
        'intro' => 'Suggested Wedding Options',
        'heading' => 'Elegant Entrees',
        'cards' => [
            'Chicken Entrees' => [
                'Chicken Marsala',
                'Chicken Piccata',
                'Chicken Caprese',
                'Tuscan Style Chicken',
                'Sundried Tomato Chicken',
                'Date & Apricot Stuffed Chicken',
            ],
            'Fish Entrees' => [
                'Pan Seared Salmon with Leek',
                'Salmon with Dill White Wine Sauce',
                'Maple & Ginger Glaze Salmon',
                'Herb Crusted Salmon Fillet',
                'Pan Seared Tilapia with Cajun Cream',
            ],
            'Beef & Veal Entrees' => [
                'Grilled Flat Iron Steak with Chimichurri',
                'Flat Iron Steak with Spinach, Sundried Tomato and Mushroom',
                'Veal Marsala',
                'Veal Piccata',
                'Veal Milanese',
            ],
            'Pork Entrees' => [
                'Smoked Pork Loin with Cranberry Apple Gravy',
                'Herb Stuffed Pork Loin with Rosemary Jus',
                'Smoked Pork Loin with Sour Cherry Glaze',
                'Boneless Pork Loin Chop with Port Wine Mushroom Sauce',
            ],
        ],
    ],
    'corporate' => [
        'intro' => 'Suggested Corporate Event Options',
        'heading' => 'Popular Entrees',
        'cards' => [
            'Chicken Entrees' => [
                'Chicken Marsala',
                'Chicken Cacciatore',
                'Tuscan Style Chicken',
                'Chicken Piccata',
                'General Tso Chicken',
                'Indian Butter Chicken',
            ],
            'Fish Entrees' => [
                'Pan Seared Salmon with Leek',
                'Salmon with Dill White Wine Sauce',
                'Maple & Ginger Glaze Salmon',
                'Herb Crusted Salmon Fillet',
                'Garlic Butter Tilapia',
            ],
            'Beef Entrees' => [
                'Curry Beef',
                'Red Wine Beef Stew',
                'Grilled Flat Iron Steak with Chimichurri',
                'Grilled Flat Iron with Cracked Black Pepper and Bourbon Cream',
            ],
            'Pork Entrees' => [
                'Smoked Pork Loin with Cranberry Apple Gravy',
                'Herb Stuffed Pork Loin with Rosemary Jus',
                'Sweet & Sour Pineapple Pork Loin',
            ],
        ],
    ],
    'private-events' => [
        'intro' => 'Suggested Private Event Menu',
        'heading' => 'Entree Options',
        'cards' => [
            'Chicken Entrees' => [
                'Chicken Marsala',
                'Chicken Cacciatore',
                'Tuscan Style Chicken',
                'Sundried Tomato Chicken',
                'Chicken Hunter Style',
                'Chicken Piccata',
                'Chicken Caprese',
                'Chicken in a Supreme Sauce',
                'Indian Butter Chicken',
                'General Tso Chicken',
                'Southwest Chicken Casserole',
                'Date & Apricot Stuffed Chicken',
            ],
            'Fish Entrees' => [
                'Pan Seared Salmon with Leek',
                'Salmon with Dill White Wine Sauce',
                'Maple & Ginger Glaze Salmon',
                'Thai Curry Salmon',
                'Herb Crusted Salmon Fillet',
                'Creole Tilapia',
                'Wadadli Style Tilapia',
                'Garlic Butter Tilapia',
                'Pan Seared Tilapia with Cajun Cream',
            ],
            'Pork Entrees' => [
                'Smoked Pork Loin with Cranberry Apple Gravy',
                'Herb Stuffed Pork Loin with Rosemary Jus',
                'Smoked Pork Loin with Sour Cherry Glaze',
                'Boneless Pork Loin Chop with Port Wine Mushroom Sauce',
                'Sweet & Sour Pineapple Pork Loin',
            ],
            'Beef & Veal Entrees' => [
                'Curry Beef',
                'Red Wine Beef Stew',
                'Flat Iron Steak with Spinach, Sundried Tomato and Mushroom',
                'Grilled Flat Iron Steak with Chimichurri',
                'Grilled Flat Iron with Cracked Black Pepper and Bourbon Cream',
                'Veal Marsala',
                'Veal Piccata',
                'Veal Milanese',
                'Veal with Mustard-Sage Crust',
                'Veal with Mushroom & Wine',
            ],
        ],
    ],
];
ob_start();
require __DIR__ . '/../private/includes/event_entrees.php';
expect(ob_get_clean() === '', 'Loading the Event entrée menu emits nothing');
foreach ($eventEntrees as $selection => $expected) {
    ob_start();
    $html = render_event_entrees($selection);
    expect(ob_get_clean() === '', "$selection returns its entrée section silently");
    $xpath = menu_document('<div id="entrees">' . $html . '</div>');
    $sections = $xpath->query('//*[@id="entrees"]/node()[self::* or normalize-space(.) != ""]');
    expect($sections->length === 1 && $sections->item(0) instanceof DOMElement, "$selection returns one section");
    expect_event_entrees($xpath, $sections->item(0), $expected, $html);
    echo "PASS Event entrée menu $selection: complete ordered cards, styles and escaping\n";
}

foreach (['', 'Weddings', 'corporate ', 'private_events', 'bbq'] as $selection) {
    ob_start();
    try {
        render_event_entrees($selection);
        throw new RuntimeException("Accepted unsupported event selection '$selection'");
    } catch (InvalidArgumentException $error) {
        expect(ob_get_clean() === '', "Rejected '$selection' before any output");
    }
}
echo "PASS unsupported event selections throw before output\n";

foreach ($eventPackageSections as $page => [$title, $intro, $sectionStyle, $introStyle]) {
    $html = php_output('define("ENV_LOADED", true); require $argv[1];', [__DIR__ . '/../public/' . $page]);
    $xpath = menu_document($html);
    $headings = $xpath->query(
        '//main/section[@class="section"]/div[@class="container"]/div/h2'
        . '[@class="section-subtitle" and normalize-space(.)="' . $title . '"]'
    );
    expect($headings->length === 1, "$page retains its Buffet package section heading and outer layout");
    $heading = $headings->item(0);
    expect(
        style_declarations($heading->parentNode->getAttribute('style')) === style_declarations($sectionStyle),
        "$page retains its section styles"
    );
    $introduction = $xpath->query('following-sibling::*[1][self::p]', $heading)->item(0);
    expect(
        $introduction instanceof DOMElement && $xpath->evaluate('normalize-space(.)', $introduction) === $intro
            && style_declarations($introduction->getAttribute('style')) === style_declarations($introStyle),
        "$page retains its introductory copy and styles"
    );
    $grid = $xpath->query('following-sibling::*[1]', $introduction)->item(0);
    expect_buffet_packages($xpath, $grid, $buffetPackages, $buffetNotes, $page);
    $expected = $eventEntrees[basename($page, '.php')];
    $menu = $heading->parentNode->previousElementSibling;
    expect($xpath->evaluate('string(./h2)', $menu) === $expected['intro'], "$page suggestions precede Buffet packages");
    $sections = $xpath->query('./div[@class="menu-section"]', $menu);
    expect($sections->length === 3 && $xpath->query('//h3[.="' . $expected['heading'] . '"]')->length === 1,
        "$page shows its entrée section once");
    $entrees = $sections->item(0);
    expect($entrees->previousElementSibling->tagName === 'p'
        && $entrees->previousElementSibling->previousElementSibling === $menu->firstElementChild
        && $entrees->nextElementSibling === $sections->item(1)
        && $xpath->evaluate('string(./h3)', $sections->item(1)) === 'Vegetarian Options',
        "$page places entrées between its introduction and Vegetarian Options");
    expect_event_entrees($xpath, $entrees, $expected, $html);
    expect_event_vegetables($xpath, $menu, '/');
    if ($page === 'weddings.php') {
        $promo = $xpath->query('//main//div[@class="card"][h2="Grilled Vegetable Platters"]');
        expect($promo->length === 1, 'Separate wedding platter promotion');
        $card = $promo->item(0);
        expect($xpath->evaluate('string(./p[1])', $card)
            === 'Fresh, colorful, and beautifully presented grilled vegetables that add elegance to any wedding buffet.',
            'Wedding platter description');
        expect($xpath->evaluate('string(./p/strong)', $card) === '$4.50 - $5.00 per person'
            && $xpath->evaluate('string(./p[2])', $card) === '$4.50 - $5.00 per person, depending on vegetable selection.',
            'Wedding platter price and qualifier');
        expect($xpath->evaluate('string(./a[@href="/vegetables.php"])', $card) === 'View Vegetable Menu',
            'Wedding platter link');
    }
    expect(
        $xpath->query('//h3[contains(normalize-space(.), " Buffet Package")]')->length === count($buffetPackages),
        "$page shows only one set of Buffet packages"
    );
    echo "PASS $page: ordered Event entrée menu, Vegetable menu and complete Buffet packages\n";
}

function expect_experience_serving(DOMXPath $xpath, ?DOMNode $box): void {
    expect(
        $box instanceof DOMElement
            && $box->tagName === 'div'
            && style_declarations($box->getAttribute('style')) === style_declarations(
                'margin-top: 3rem; padding: 2rem; background-color: var(--light-gray); border-radius: 8px;'
            ),
        'Serving portions keep the serving box'
    );
    $children = $xpath->query('./*', $box);
    expect($children->length === 3, 'Serving box has a heading, yield grid and protein note');
    $heading = $children->item(0);
    expect(
        $heading->tagName === 'h2'
            && $heading->getAttribute('class') === 'section-subtitle'
            && $xpath->evaluate('normalize-space(.)', $heading) === 'Serving Information',
        'Serving portions include the Serving Information heading'
    );
    $grid = $children->item(1);
    expect(
        $grid->tagName === 'div'
            && $grid->getAttribute('class') === 'grid grid-3'
            && style_declarations($grid->getAttribute('style')) === style_declarations('margin-top: 1.5rem;'),
        'Serving yields stay in a three-column grid'
    );
    $yields = [
        ['Full Half Pan:', '10 - 12 people'],
        ['Full Shallow Pan:', '18 - 20 people'],
        ['Full Deep Pan:', '30 - 35 people'],
    ];
    $cells = $xpath->query('./*', $grid);
    expect($cells->length === count($yields), 'Serving yields list three pans');
    foreach ($yields as $index => [$label, $people]) {
        $cell = $cells->item($index);
        expect($cell->tagName === 'div', 'Serving yield cell');
        $paragraphs = $xpath->query('./*', $cell);
        expect($paragraphs->length === 1 && $paragraphs->item(0)->tagName === 'p', 'Serving yield is one paragraph');
        $strong = $xpath->query('./p/strong', $cell)->item(0);
        expect(
            $strong instanceof DOMElement && $xpath->evaluate('normalize-space(.)', $strong) === $label,
            "Serving label $label"
        );
        $text = '';
        foreach ($xpath->query('./p/text()', $cell) as $node) {
            $text .= $node->textContent;
        }
        expect(trim(preg_replace('/\s+/', ' ', $text)) === $people, "Serving yield $people");
    }
    $note = $children->item(2);
    expect(
        $note->tagName === 'p'
            && style_declarations($note->getAttribute('style')) === style_declarations('margin-top: 1rem; font-style: italic;'),
        'Protein portion note stays italic under the yields'
    );
    $break = $xpath->query('./br', $note)->item(0);
    expect($break instanceof DOMElement, 'Protein portion lines are separated by one line break');
    expect($xpath->query('./br', $note)->length === 1, 'Protein portion note has one line break');
    $portions = [
        ['Protein per person:', '6 - 8 ounces (depending on the event)'],
        ['Multiple proteins:', '4 - 5 ounces per person of each'],
    ];
    $actual = [];
    foreach ($xpath->query('./strong', $note) as $strong) {
        $following = '';
        for ($node = $strong->nextSibling; $node !== null && $node->nodeName !== 'strong'; $node = $node->nextSibling) {
            if ($node->nodeType === XML_TEXT_NODE) {
                $following .= $node->textContent;
            }
        }
        $actual[] = [
            $xpath->evaluate('normalize-space(.)', $strong),
            trim(preg_replace('/\s+/', ' ', $following)),
        ];
    }
    expect($actual === $portions, 'Protein portion copy');
    expect(
        $xpath->evaluate('normalize-space(preceding-sibling::node()[1])', $break) !== '',
        'The line break sits between the two protein portion lines'
    );
}

$experienceModule = __DIR__ . '/../private/includes/experience_menu.php';
expect(is_file($experienceModule), 'Experience menu module must exist');
$servingHtml = php_output('
    ob_start();
    require $argv[1];
    $html = render_experience_serving();
    if (ob_get_clean() !== "") {
        throw new RuntimeException("Serving portions must return HTML without output");
    }
    echo $html;
', [$experienceModule]);
$xpath = menu_document('<div id="experience-serving">' . $servingHtml . '</div>');
$servingBoxes = $xpath->query('//*[@id="experience-serving"]/*');
expect($servingBoxes->length === 1, 'Serving portions return one box');
expect_experience_serving($xpath, $servingBoxes->item(0));
echo "PASS Experience menu serving portions: yields, protein portions and box\n";

function expect_priced_cards(DOMXPath $xpath, DOMElement $container, array $expected): void {
    $cards = $xpath->query('./div', $container);
    expect($cards->length === count($expected), 'Complete priced card count');
    foreach ($expected as $index => $cardExpected) {
        [$name, $lines] = $cardExpected;
        $note = $cardExpected[2] ?? null;
        $card = $cards->item($index);
        expect($card instanceof DOMElement && $card->getAttribute('class') === 'card', "$name card class");
        $children = $xpath->query('./*', $card);
        expect($children->length === ($note === null ? 2 : 3), "$name card elements");
        $title = $children->item(0);
        expect(
            $title->tagName === 'h3'
                && $title->getAttribute('class') === 'card-title'
                && $xpath->evaluate('normalize-space(.)', $title) === $name,
            "Card $index must be $name"
        );
        $price = $children->item(1);
        expect(
            $price->tagName === 'p'
                && style_declarations($price->getAttribute('style')) === style_declarations(
                    'font-size: 1.1rem; font-weight: bold; color: var(--primary-red);'
                ),
            "$name price line is one bold paragraph"
        );
        expect($xpath->query('./br', $price)->length === max(0, count($lines) - 1), "$name joins price lines with a line break");
        $actual = [];
        foreach ($xpath->query('./text()', $price) as $text) {
            $line = trim(preg_replace('/\s+/', ' ', $text->textContent));
            if ($line !== '') {
                $actual[] = $line;
            }
        }
        expect($actual === $lines, "$name prices");
        if ($note !== null) {
            $noteNode = $children->item(2);
            expect(
                $noteNode->tagName === 'p'
                    && style_declarations($noteNode->getAttribute('style')) === style_declarations(
                        'margin-top: 0.5rem; font-size: 0.9rem;'
                    )
                    && $xpath->evaluate('normalize-space(.)', $noteNode) === $note,
                "$name note"
            );
        }
    }
}

$sharedProteinPrices = [
    'Jerk Ribs' => ['$26.50 per rack'],
    'Jerk Chicken Legs' => ['10 people - $80', '20 people - $160', '50 people - $350'],
    'Airline Jerk Chicken Breast' => ['10 people - $100', '20 people - $200', '50 people - $450'],
];
$bbqProteins = [
    ['Smoke Brisket', ['$29 per lb. (minimum 10lbs)']],
    ['BBQ Ribs', ['$26.50 per rack']],
    ['Jerk Ribs', $sharedProteinPrices['Jerk Ribs']],
    ['BBQ Chicken Legs', ['10 people - $80', '20 people - $160', '50 people - $350']],
    ['Jerk Chicken Legs', $sharedProteinPrices['Jerk Chicken Legs']],
    ['Airline BBQ Chicken Breast', ['10 people - $100', '20 people - $200', '50 people - $450']],
    ['Airline Jerk Chicken Breast', $sharedProteinPrices['Airline Jerk Chicken Breast']],
    ['Slow Smoke Pulled Pork', ['$17.99 per pound (minimum 10lbs)']],
    ['Slow Smoke Pulled Chicken', ['$16.99 per pound (minimum 10lbs)']],
    ['Smoke Kissed & Grilled Wings', ['2 dozen - $48', '4 dozen - $96', '5 dozen - $110']],
];
$caribbeanProteins = [
    ['Jerk Chicken Legs', $sharedProteinPrices['Jerk Chicken Legs']],
    ['Airline Jerk Chicken Breast', $sharedProteinPrices['Airline Jerk Chicken Breast']],
    ['Jerk Ribs', $sharedProteinPrices['Jerk Ribs']],
    ['Wadadli Style Tilapia', ['Full Shallow Pan - $140 (20-25 portions)'], 'With onions, peppers, herbs, tomatoes, olive oil & vinegar'],
    ['Wadadli Style Snapper', ['Market price']],
    ['Other Fish', ['Market price']],
];
$proteinHtml = [];
foreach (['bbq' => $bbqProteins, 'caribbean' => $caribbeanProteins] as $selection => $expected) {
    $html = php_output('
        ob_start();
        require $argv[1];
        $html = render_experience_proteins($argv[2]);
        if (ob_get_clean() !== "") {
            throw new RuntimeException("Protein selections must return HTML without output");
        }
        echo $html;
    ', [$experienceModule, $selection]);
    $proteinHtml[$selection] = $html;
    $xpath = menu_document('<div id="proteins">' . $html . '</div>');
    expect_priced_cards($xpath, $xpath->query('//*[@id="proteins"]')->item(0), $expected);
    echo "PASS Experience menu $selection proteins: order, prices and shared dishes\n";
}
expect(
    str_contains($proteinHtml['bbq'], 'Smoke Kissed &amp; Grilled Wings')
        && !str_contains($proteinHtml['bbq'], 'Smoke Kissed & Grilled Wings'),
    'Wings name is escaped at rendering'
);
expect(
    str_contains($proteinHtml['caribbean'], 'olive oil &amp; vinegar')
        && !str_contains($proteinHtml['caribbean'], 'olive oil & vinegar'),
    'Tilapia note is escaped at rendering'
);
echo "PASS Experience menu protein escaping\n";

foreach (['', 'BBQ', 'bbq ', 'starches'] as $selection) {
    $result = php_output('
        require $argv[1];
        ob_start();
        try {
            render_experience_proteins($argv[2]);
            ob_end_clean();
            echo "ACCEPTED";
        } catch (InvalidArgumentException $error) {
            $output = ob_get_clean();
            echo $output === "" ? "REJECTED" : "LEAKED";
        }
    ', [$experienceModule, $selection]);
    expect($result === 'REJECTED', 'Unsupported protein selection must throw before any output: ' . $result);
}
echo "PASS unsupported protein selections throw before output\n";

function paragraph_label_and_text(DOMXPath $xpath, DOMElement $paragraph): array {
    $strong = $xpath->query('./strong', $paragraph);
    expect($strong->length === 1, 'Labeled paragraph has one strong label');
    $rest = '';
    foreach ($xpath->query('./text()', $paragraph) as $text) {
        $rest .= $text->textContent;
    }
    return [
        $xpath->evaluate('normalize-space(.)', $strong->item(0)),
        trim(preg_replace('/\s+/', ' ', $rest)),
    ];
}

function expect_experience_addons(DOMXPath $xpath, ?DOMNode $root): void {
    expect($root instanceof DOMElement, 'Add-ons return a fragment');
    $sections = $xpath->query('./*', $root);
    expect($sections->length === 4, 'Add-ons are cold sides, drinks, other items and catering supplies');
    $cardSections = [
        ['Cold Sides', 'grid grid-2', 'max-width: 800px; margin: 0 auto;', [
            ['Coleslaw', ['$3 per person']],
            ['Roasted Potato Salad', ['$3.50 per person']],
            ['Macaroni Salad', ['$3 per person']],
            ['Wadadli Salad with Passion Fruit Vinaigrette', [
                '10 people - $50', '20 people - $100', '30 people - $150', '50 people - $200',
            ]],
        ]],
        ['Drinks (Gallon Size)', 'grid grid-4', 'max-width: 900px; margin: 0 auto;', [
            ['Tamarind', ['$10 per gallon']],
            ['Passion Fruit', ['$15 per gallon']],
            ['Fresh Ginger Beer', ['$15 per gallon']],
            ['Hibiscus Drink', ['$15 per gallon']],
        ]],
        ['Other Items', 'grid grid-2', 'max-width: 600px; margin: 0 auto;', [
            ['Cornbread', ['$1.00 per piece']],
            ['Dinner Rolls', ['$0.50 each']],
        ]],
    ];
    foreach ($cardSections as $index => [$heading, $class, $style, $cards]) {
        $section = $sections->item($index);
        expect(
            $section->tagName === 'div'
                && style_declarations($section->getAttribute('style')) === style_declarations('margin-top: 3rem;'),
            "$heading section spacing"
        );
        $children = $xpath->query('./*', $section);
        expect($children->length === 2, "$heading has a heading and a grid");
        $title = $children->item(0);
        expect(
            $title->tagName === 'h2'
                && $title->getAttribute('class') === 'section-subtitle'
                && $xpath->evaluate('normalize-space(.)', $title) === $heading,
            "$heading heading"
        );
        $grid = $children->item(1);
        expect(
            $grid instanceof DOMElement
                && $grid->tagName === 'div'
                && $grid->getAttribute('class') === $class
                && style_declarations($grid->getAttribute('style')) === style_declarations($style),
            "$heading grid class and max width"
        );
        expect_priced_cards($xpath, $grid, $cards);
    }

    $supplies = $sections->item(3);
    expect(
        $supplies->tagName === 'div'
            && style_declarations($supplies->getAttribute('style')) === style_declarations(
                'margin-top: 3rem; padding: 2rem; background-color: var(--light-gray); border-radius: 8px;'
            ),
        'Catering supplies keep their box'
    );
    $children = $xpath->query('./*', $supplies);
    expect($children->length === 3, 'Catering supplies has a heading and two paragraphs');
    $title = $children->item(0);
    expect(
        $title->tagName === 'h2'
            && $title->getAttribute('class') === 'section-subtitle'
            && $xpath->evaluate('normalize-space(.)', $title) === 'Catering Supplies',
        'Catering supplies heading'
    );
    $tableware = $children->item(1);
    $kits = $children->item(2);
    expect(
        $tableware->tagName === 'p'
            && style_declarations($tableware->getAttribute('style')) === style_declarations('margin-bottom: 1rem;'),
        'Tableware paragraph spacing'
    );
    expect($kits->tagName === 'p' && $kits->getAttribute('style') === '', 'Supplies kit paragraph keeps no extra style');
    expect(paragraph_label_and_text($xpath, $tableware) === [
        'Disposable Tableware',
        'available upon request – includes plates, bowls, cups, napkins and utensils',
    ], 'Tableware prose keeps the en dash');
    expect(paragraph_label_and_text($xpath, $kits) === [
        'Disposable wire chafing racks, sternos and serving utensils kits',
        'available. Price is $25 per set',
    ], 'Chafing kit price');
}

$addonsHtml = php_output('
    ob_start();
    require $argv[1];
    $html = render_experience_addons();
    if (ob_get_clean() !== "") {
        throw new RuntimeException("Add-ons must return HTML without output");
    }
    echo $html;
', [$experienceModule]);
$xpath = menu_document('<div id="experience-addons">' . $addonsHtml . '</div>');
expect_experience_addons($xpath, $xpath->query('//*[@id="experience-addons"]')->item(0));
echo "PASS Experience menu add-ons: order, prices, grids and supplies\n";

function experience_heading_names(DOMXPath $xpath): array {
    $names = [];
    foreach ($xpath->query('//main//h2[@class="section-subtitle"]') as $heading) {
        $names[] = $xpath->evaluate('normalize-space(.)', $heading);
    }
    return $names;
}

function menu_sibling_fragment(DOMXPath $xpath, DOMElement $first, int $count): array {
    $document = new DOMDocument();
    $wrapper = $document->createElement('div');
    $document->appendChild($wrapper);
    $node = $first;
    for ($index = 0; $index < $count; $index++) {
        expect($node instanceof DOMElement, 'Expected menu section ' . ($index + 1));
        $wrapper->appendChild($document->importNode($node, true));
        $node = $xpath->query('following-sibling::*[1]', $node)->item(0);
    }
    return [$document, $wrapper];
}

$experiencePages = [
    'bbq-experience.php' => [
        'selection' => 'bbq',
        'proteins' => $bbqProteins,
        'proteinHeading' => 'Smoked Meats & BBQ Proteins',
        'intro' => 'All our meats are slow-smoked to perfection, creating that authentic BBQ flavor your guests will remember. Perfect for summer BBQs, family gatherings, and any occasion that calls for great barbecue.',
        'headings' => [
            'Serving Information',
            'Smoked Meats & BBQ Proteins',
            'Sauce Flavors',
            'Hot Sides',
            'Cold Sides',
            'Drinks (Gallon Size)',
            'Other Items',
            'Catering Supplies',
        ],
        'tagline' => 'Let us take some work out of your summer BBQ so you have more time to chill.',
    ],
    'caribbean-experience.php' => [
        'selection' => 'caribbean',
        'proteins' => $caribbeanProteins,
        'proteinHeading' => 'Caribbean Proteins',
        'intro' => 'Experience the vibrant flavors of the Caribbean with our authentic jerk specialties, curry dishes, and traditional island cuisine. While we offer diverse cuisines, our Caribbean roots shine through in these signature dishes.',
        'headings' => [
            'Serving Information',
            'Caribbean Proteins',
            'Hot Sides',
            'Cold Sides',
            'Drinks (Gallon Size)',
            'Other Items',
            'Catering Supplies',
        ],
        'tagline' => null,
    ],
];
$copiedFacts = [
    '18 - 20 people',
    '$26.50 per rack',
    'minimum 10lbs',
    'Smoke Kissed',
    'Wadadli Salad',
    '$25 per set',
    'olive oil',
    'Serving Information',
    'Cold Sides',
    '<h3 class="card-title">',
];
$pageHtml = [];
foreach ($experiencePages as $page => $spec) {
    $source = file_get_contents(__DIR__ . '/../public/' . $page);
    expect(str_contains($source, "render_experience_proteins('" . $spec['selection'] . "')"), "$page calls its protein selection");
    expect(str_contains($source, 'render_experience_serving()'), "$page calls serving portions");
    expect(str_contains($source, 'render_experience_addons()'), "$page calls shared add-ons");
    foreach ($copiedFacts as $fact) {
        expect(!str_contains($source, $fact), "$page must not copy \"$fact\"");
    }

    $html = php_output('define("ENV_LOADED", true); require $argv[1];', [__DIR__ . '/../public/' . $page]);
    $pageHtml[$page] = $html;
    $xpath = menu_document($html);
    expect(experience_heading_names($xpath) === $spec['headings'], "$page section order");
    $intro = $xpath->query('//main//h1[@class="section-title"]/following-sibling::div[1]/p')->item(0);
    expect(
        $intro instanceof DOMElement && $xpath->evaluate('normalize-space(.)', $intro) === $spec['intro'],
        "$page keeps its introduction"
    );
    $servingHeading = $xpath->query('//main//h2[@class="section-subtitle" and normalize-space(.)="Serving Information"]')->item(0);
    expect_experience_serving($xpath, $servingHeading->parentNode);
    $proteinHeading = $xpath->query(
        '//main//h2[@class="section-subtitle" and normalize-space(.)="' . $spec['proteinHeading'] . '"]'
    )->item(0);
    expect(
        $proteinHeading->parentNode->getAttribute('style') === 'margin-top: 3rem;',
        "$page protein section spacing"
    );
    $proteinGrid = $xpath->query('following-sibling::*[1]', $proteinHeading)->item(0);
    expect(
        $proteinGrid instanceof DOMElement && $proteinGrid->getAttribute('class') === 'grid grid-2',
        "$page keeps its protein grid"
    );
    expect_priced_cards($xpath, $proteinGrid, $spec['proteins']);
    $coldHeading = $xpath->query('//main//h2[@class="section-subtitle" and normalize-space(.)="Cold Sides"]')->item(0);
    [$addonDocument, $addonRoot] = menu_sibling_fragment($xpath, $coldHeading->parentNode, 4);
    expect_experience_addons(new DOMXPath($addonDocument), $addonRoot);
    $hotHeading = $xpath->query('//main//h2[@class="section-subtitle" and normalize-space(.)="Hot Sides"]')->item(0);
    $afterHot = $xpath->query('following::h2[@class="section-subtitle"][1]', $hotHeading)->item(0);
    expect($xpath->evaluate('normalize-space(.)', $afterHot) === 'Cold Sides', "$page places Cold Sides after Hot Sides");
    expect(str_contains($html, 'Mac &amp; Cheese'), "$page still escapes Hot Sides through the Pan menu");
    expect(str_contains($html, '* Prices will depend on the quality'), "$page keeps its closing quality note");
    $quality = $xpath->query('//main//p[contains(normalize-space(.), "Prices will depend on the quality")]')->item(0);
    expect($quality instanceof DOMElement, "$page closing note is on the page");
    if ($spec['tagline'] === null) {
        expect($xpath->query('//main//h2[normalize-space(.)="Sauce Flavors"]')->length === 0, "$page has no sauce-flavor section");
        expect(!str_contains($html, 'summer BBQ'), "$page has no BBQ tagline");
        expect($xpath->query('./p', $quality->parentNode)->length === 1, "$page closing box is only the quality note");
    } else {
        expect(str_contains($html, $spec['tagline']), "$page keeps its tagline");
        $flavors = [];
        $sauceHeading = $xpath->query('//main//h2[@class="section-subtitle" and normalize-space(.)="Sauce Flavors"]')->item(0);
        expect(
            $xpath->evaluate('normalize-space(.)', $xpath->query('preceding::h2[@class="section-subtitle"][1]', $sauceHeading)->item(0))
                === $spec['proteinHeading'],
            "$page places sauce flavors after proteins"
        );
        expect(
            $xpath->evaluate('normalize-space(.)', $xpath->query('following::h2[@class="section-subtitle"][1]', $sauceHeading)->item(0))
                === 'Hot Sides',
            "$page places sauce flavors before Hot Sides"
        );
        foreach ($xpath->query('following-sibling::*[1]/div[@class="card"]/p', $sauceHeading) as $flavor) {
            $flavors[] = $xpath->evaluate('normalize-space(.)', $flavor);
        }
        expect($flavors === ['Jerk', 'BBQ', 'Buffalo', 'Parmesan Garlic', 'Sweet & Spicy', 'Mango Habanero & Mexican Achiote'], "$page sauce flavors");
        $extraSauce = $xpath->query('following-sibling::p[1]', $sauceHeading)->item(0);
        expect(
            $extraSauce instanceof DOMElement
                && $xpath->evaluate('normalize-space(.)', $extraSauce)
                    === 'Extra sauce on the side: 4oz - $2.50 | 8oz - $5.00 | 12oz - $8.00',
            "$page extra sauce line"
        );
    }
    echo "PASS $page: Experience menu placement, page-owned sections and no copied facts\n";
}
expect(str_contains($pageHtml['bbq-experience.php'], 'Smoke Kissed &amp; Grilled Wings'), 'BBQ page escapes the wings name');
expect(!str_contains($pageHtml['bbq-experience.php'], 'Smoke Kissed & Grilled Wings'), 'BBQ page does not leave the wings ampersand raw');
$caribbeanHtml = $pageHtml['caribbean-experience.php'];
expect(str_contains($caribbeanHtml, 'olive oil &amp; vinegar'), 'Caribbean page escapes the tilapia note');
expect(!str_contains($caribbeanHtml, 'olive oil & vinegar'), 'Caribbean page does not leave the tilapia ampersand raw');
echo "PASS experience pages escape dish text\n";

$vegetables = php_output('define("ENV_LOADED", true); require $argv[1];', [__DIR__ . '/../public/vegetables.php']);
$xpath = menu_document($vegetables);
$container = $xpath->query('//main/section/div[@class="container"]')->item(0);
expect($xpath->query('./div/h2', $container)->length === 5, 'Serving, three menu sections and Charcuterie Station');
$serving = $xpath->query('./div[h2="Serving Information"]', $container)->item(0);
expect($serving instanceof DOMElement, 'Vegetable serving information precedes pricing');
[$document, $sections] = menu_sibling_fragment($xpath, $serving->nextElementSibling, 3);
expect_vegetable_menu(new DOMXPath($document), $sections);
expect($xpath->query('//*[@id="vegetarian-options"]')->length === 1
    && $xpath->query('//*[@id="vegetarian-options"]/following-sibling::*[1][h2="Charcuterie Station"]')->length === 1,
    'Event links target one section immediately before Charcuterie Station');
echo "PASS vegetables.php: complete Vegetable menu between serving information and charcuterie\n";
expect(str_contains($vegetables, '<strong>Half Pan:</strong> 10 - 12 people'), 'Vegetable page keeps Half Pan at 10 - 12 people');
expect(str_contains($vegetables, '<strong>Full Shallow Pan:</strong> 20 - 25 people'), 'Vegetable page keeps Full Shallow Pan at 20 - 25 people');
expect(str_contains($vegetables, '<strong>Full Deep Pan:</strong> 30 - 35 people'), 'Vegetable page keeps Full Deep Pan at 30 - 35 people');
expect(!str_contains($vegetables, '18 - 20 people'), 'Vegetable page does not take the experience shallow-pan yield');
$pickup = php_output('define("ENV_LOADED", true); require $argv[1];', [__DIR__ . '/../public/pickup-dropoff.php']);
expect(str_contains($pickup, 'Full shallow pan: 20-25 people'), 'Pick-up page keeps its shallow-pan yield');
expect(!str_contains($pickup, '18 - 20'), 'Pick-up page does not take the experience shallow-pan yield');
echo "PASS vegetable and pick-up pages keep their own serving copy\n";
