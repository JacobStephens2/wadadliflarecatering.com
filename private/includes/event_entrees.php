<?php
/**
 * Return the selected Event entrée menu, including its heading and four cards.
 *
 * @throws InvalidArgumentException for an unsupported event selection.
 */
function render_event_entrees(string $selection): string {
    $dishes = [
        'chicken-marsala' => 'Chicken Marsala',
        'chicken-cacciatore' => 'Chicken Cacciatore',
        'tuscan-chicken' => 'Tuscan Style Chicken',
        'sundried-tomato-chicken' => 'Sundried Tomato Chicken',
        'hunter-chicken' => 'Chicken Hunter Style',
        'chicken-piccata' => 'Chicken Piccata',
        'chicken-caprese' => 'Chicken Caprese',
        'supreme-chicken' => 'Chicken in a Supreme Sauce',
        'butter-chicken' => 'Indian Butter Chicken',
        'general-tso-chicken' => 'General Tso Chicken',
        'southwest-chicken' => 'Southwest Chicken Casserole',
        'stuffed-chicken' => 'Date & Apricot Stuffed Chicken',
        'salmon-leek' => 'Pan Seared Salmon with Leek',
        'salmon-dill' => 'Salmon with Dill White Wine Sauce',
        'salmon-maple-ginger' => 'Maple & Ginger Glaze Salmon',
        'thai-curry-salmon' => 'Thai Curry Salmon',
        'herb-crusted-salmon' => 'Herb Crusted Salmon Fillet',
        'creole-tilapia' => 'Creole Tilapia',
        'wadadli-tilapia' => 'Wadadli Style Tilapia',
        'garlic-butter-tilapia' => 'Garlic Butter Tilapia',
        'cajun-tilapia' => 'Pan Seared Tilapia with Cajun Cream',
        'cranberry-pork' => 'Smoked Pork Loin with Cranberry Apple Gravy',
        'herb-stuffed-pork' => 'Herb Stuffed Pork Loin with Rosemary Jus',
        'cherry-pork' => 'Smoked Pork Loin with Sour Cherry Glaze',
        'pork-chop' => 'Boneless Pork Loin Chop with Port Wine Mushroom Sauce',
        'pineapple-pork' => 'Sweet & Sour Pineapple Pork Loin',
        'curry-beef' => 'Curry Beef',
        'beef-stew' => 'Red Wine Beef Stew',
        'spinach-steak' => 'Flat Iron Steak with Spinach, Sundried Tomato and Mushroom',
        'chimichurri-steak' => 'Grilled Flat Iron Steak with Chimichurri',
        'bourbon-steak' => 'Grilled Flat Iron with Cracked Black Pepper and Bourbon Cream',
        'veal-marsala' => 'Veal Marsala',
        'veal-piccata' => 'Veal Piccata',
        'veal-milanese' => 'Veal Milanese',
        'mustard-veal' => 'Veal with Mustard-Sage Crust',
        'mushroom-veal' => 'Veal with Mushroom & Wine',
    ];

    $menus = [
        'weddings' => [
            'heading' => 'Elegant Entrees',
            'cards' => [
                'Chicken Entrees' => [
                    'chicken-marsala', 'chicken-piccata', 'chicken-caprese', 'tuscan-chicken',
                    'sundried-tomato-chicken', 'stuffed-chicken',
                ],
                'Fish Entrees' => [
                    'salmon-leek', 'salmon-dill', 'salmon-maple-ginger', 'herb-crusted-salmon',
                    'cajun-tilapia',
                ],
                'Beef & Veal Entrees' => [
                    'chimichurri-steak', 'spinach-steak', 'veal-marsala', 'veal-piccata',
                    'veal-milanese',
                ],
                'Pork Entrees' => [
                    'cranberry-pork', 'herb-stuffed-pork', 'cherry-pork', 'pork-chop',
                ],
            ],
        ],
        'corporate' => [
            'heading' => 'Popular Entrees',
            'cards' => [
                'Chicken Entrees' => [
                    'chicken-marsala', 'chicken-cacciatore', 'tuscan-chicken', 'chicken-piccata',
                    'general-tso-chicken', 'butter-chicken',
                ],
                'Fish Entrees' => [
                    'salmon-leek', 'salmon-dill', 'salmon-maple-ginger', 'herb-crusted-salmon',
                    'garlic-butter-tilapia',
                ],
                'Beef Entrees' => [
                    'curry-beef', 'beef-stew', 'chimichurri-steak', 'bourbon-steak',
                ],
                'Pork Entrees' => [
                    'cranberry-pork', 'herb-stuffed-pork', 'pineapple-pork',
                ],
            ],
        ],
        'private-events' => [
            'heading' => 'Entree Options',
            'cards' => [
                'Chicken Entrees' => [
                    'chicken-marsala', 'chicken-cacciatore', 'tuscan-chicken',
                    'sundried-tomato-chicken', 'hunter-chicken', 'chicken-piccata', 'chicken-caprese',
                    'supreme-chicken', 'butter-chicken', 'general-tso-chicken', 'southwest-chicken',
                    'stuffed-chicken',
                ],
                'Fish Entrees' => [
                    'salmon-leek', 'salmon-dill', 'salmon-maple-ginger', 'thai-curry-salmon',
                    'herb-crusted-salmon', 'creole-tilapia', 'wadadli-tilapia',
                    'garlic-butter-tilapia', 'cajun-tilapia',
                ],
                'Pork Entrees' => [
                    'cranberry-pork', 'herb-stuffed-pork', 'cherry-pork', 'pork-chop',
                    'pineapple-pork',
                ],
                'Beef & Veal Entrees' => [
                    'curry-beef', 'beef-stew', 'spinach-steak', 'chimichurri-steak', 'bourbon-steak',
                    'veal-marsala', 'veal-piccata', 'veal-milanese', 'mustard-veal', 'mushroom-veal',
                ],
            ],
        ],
    ];
    if (!isset($menus[$selection])) {
        throw new InvalidArgumentException('Unsupported event selection: ' . $selection);
    }

    $menu = $menus[$selection];
    $escape = fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $html = '<div class="menu-section">' . "\n"
        . '<h3 style="color: var(--primary-green); margin-bottom: 1rem; font-size: 1.3rem;">'
        . $escape($menu['heading']) . '</h3>' . "\n"
        . '<div class="grid grid-2">' . "\n";
    foreach ($menu['cards'] as $title => $ids) {
        $html .= '<div class="card">' . "\n"
            . '<h4 class="card-title" style="font-size: 1.2rem;">' . $escape($title) . '</h4>' . "\n"
            . '<ul style="margin-top: 0.5rem; padding-left: 1.5rem; line-height: 1.8;">' . "\n";
        foreach ($ids as $id) {
            $html .= '<li>' . $escape($dishes[$id]) . '</li>' . "\n";
        }
        $html .= "</ul>\n</div>\n";
    }
    return $html . "</div>\n</div>\n";
}
