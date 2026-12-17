<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/../private/includes/experience_menu.php';
require_once __DIR__ . '/../private/includes/pan_menu.php';
$pageTitle = 'BBQ Experience';
$pageDescription = 'Authentic BBQ catering with smoked meats, traditional sides, and classic barbecue flavors. Perfect for summer BBQs and special events.';
include __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <h1 class="section-title">BBQ Experience</h1>

        <div style="max-width: 800px; margin: 2rem auto; text-align: center;">
            <p style="font-size: 1.1rem;">
                All our meats are slow-smoked to perfection, creating that authentic BBQ flavor your guests will remember. Perfect for summer BBQs, family gatherings, and any occasion that calls for great barbecue.
            </p>
        </div>

        <?php echo render_experience_serving(); ?>

        <div style="margin-top: 3rem;">
            <h2 class="section-subtitle">Smoked Meats & BBQ Proteins</h2>
            <div class="grid grid-2">
                <?php echo render_experience_proteins('bbq'); ?>
            </div>
        </div>

        <div style="margin-top: 3rem;">
            <h2 class="section-subtitle">Sauce Flavors</h2>
            <div class="grid grid-3" style="max-width: 800px; margin: 0 auto;">
                <div class="card">
                    <p>Jerk</p>
                </div>
                <div class="card">
                    <p>BBQ</p>
                </div>
                <div class="card">
                    <p>Buffalo</p>
                </div>
                <div class="card">
                    <p>Parmesan Garlic</p>
                </div>
                <div class="card">
                    <p>Sweet & Spicy</p>
                </div>
                <div class="card">
                    <p>Mango Habanero & Mexican Achiote</p>
                </div>
            </div>
            <p style="text-align: center; margin-top: 1.5rem;">
                <strong>Extra sauce on the side:</strong> 4oz - $2.50 | 8oz - $5.00 | 12oz - $8.00
            </p>
        </div>

        <div style="margin-top: 3rem;">
            <h2 class="section-subtitle">Hot Sides</h2>
            <div class="grid grid-2">
                <?php echo render_pan_menu('hot-sides'); ?>
            </div>
        </div>

        <?php echo render_experience_addons(); ?>

        <div style="margin-top: 3rem; padding: 2rem; background-color: var(--very-dark-mustard-yellow); color: var(--white); border-radius: 8px; text-align: center;">
            <p style="font-style: italic; margin-bottom: 1rem; font-size: 1.1rem;">
                "Let us take some work out of your summer BBQ so you have more time to chill."
            </p>
            <p style="font-style: italic; margin-top: 1rem;">
                * Prices will depend on the quality
            </p>
        </div>

        <div style="margin-top: 3rem; text-align: center;">
            <a href="<?php echo BASE_URL; ?>quote-request.php" class="btn">Request a Quote</a>
            <a href="<?php echo BASE_URL; ?>contact.php" class="btn btn-secondary" style="margin-left: 1rem;">Contact Us</a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
