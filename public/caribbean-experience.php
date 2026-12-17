<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/../private/includes/experience_menu.php';
require_once __DIR__ . '/../private/includes/pan_menu.php';
$pageTitle = 'Caribbean Experience';
$pageDescription = 'Authentic Caribbean catering with jerk specialties, curry dishes, and traditional island flavors.';
include __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <h1 class="section-title">Caribbean Experience</h1>

        <div style="max-width: 800px; margin: 2rem auto; text-align: center;">
            <p style="font-size: 1.1rem;">
                Experience the vibrant flavors of the Caribbean with our authentic jerk specialties, curry dishes, and traditional island cuisine. While we offer diverse cuisines, our Caribbean roots shine through in these signature dishes.
            </p>
        </div>

        <?php echo render_experience_serving(); ?>

        <div style="margin-top: 3rem;">
            <h2 class="section-subtitle">Caribbean Proteins</h2>
            <div class="grid grid-2">
                <?php echo render_experience_proteins('caribbean'); ?>
            </div>
        </div>

        <div style="margin-top: 3rem;">
            <h2 class="section-subtitle">Hot Sides</h2>
            <div class="grid grid-2">
                <?php echo render_pan_menu('hot-sides'); ?>
            </div>
        </div>

        <?php echo render_experience_addons(); ?>

        <div style="margin-top: 3rem; padding: 2rem; background-color: var(--very-dark-mustard-yellow); color: var(--white); border-radius: 8px; text-align: center;">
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
