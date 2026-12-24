<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/../private/includes/vegetable_menu.php';
$pageTitle = 'Vegetables';
$pageDescription = 'Vegetable sides from Wadadli Flare: garlic asparagus, ratatouille, stir fry vegetables, grilled vegetable platters, and more. Pan pricing for pick up and drop off.';
include __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <h1 class="section-title">Vegetables</h1>

        <div style="max-width: 800px; margin: 2rem auto; text-align: center;">
            <p style="font-size: 1.1rem;">
                Fresh vegetable sides for buffets, pick up, and drop off. Choose a pan size that fits your guest count, or add a grilled vegetable platter to any event. Vegetarian entrees are listed separately.
            </p>
        </div>

        <div style="max-width: 800px; margin: 2rem auto; border-radius: 8px; overflow: hidden;">
            <img src="<?php echo GALLERY_URL; ?>grilled_vegetables.webp" alt="Grilled vegetables prepared by Wadadli Flare Catering">
        </div>

        <div style="margin-top: 3rem; padding: 2rem; background-color: var(--light-gray); border-radius: 8px;">
            <h2 class="section-subtitle">Serving Information</h2>
            <div class="grid grid-3" style="margin-top: 1.5rem;">
                <div>
                    <p><strong>Half Pan:</strong> 10 - 12 people</p>
                </div>
                <div>
                    <p><strong>Full Shallow Pan:</strong> 20 - 25 people</p>
                </div>
                <div>
                    <p><strong>Full Deep Pan:</strong> 30 - 35 people</p>
                </div>
            </div>
        </div>

        <?php echo render_vegetable_menu(); ?>

        <div style="margin-top: 3rem;">
            <h2 class="section-subtitle">Charcuterie Station</h2>
            <div class="card" style="max-width: 700px; margin: 0 auto;">
                <p>Beautifully arranged assortment of 4 cheeses and 4 meats, plus breads, crackers, preserves &amp; jams, dried fruits, hummus, and crisps.</p>
                <ul style="margin-top: 1rem; padding-left: 1.5rem; line-height: 1.8;">
                    <li><strong>$16 per person</strong></li>
                    <li>25 person minimum</li>
                    <li>$50 setup fee</li>
                </ul>
            </div>
        </div>

        <div style="margin-top: 3rem; text-align: center;">
            <a href="<?php echo BASE_URL; ?>quote-request.php" class="btn">Request a Quote</a>
            <a href="<?php echo BASE_URL; ?>contact.php" class="btn btn-secondary" style="margin-left: 1rem;">Contact Us</a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
