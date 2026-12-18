<?php
/*
 * Skill Swap - page footer (Module 5)
 *
 * A page may set $extraScripts = ['modules/2-skills/browse.js'] before including this file
 * to load its own JavaScript after the shared validation script.
 */
declare(strict_types=1);

$extraScripts = $extraScripts ?? [];
?>
</main>

<footer class="site-footer">
    <div class="container">
        <p>Skill Swap &middot; Field Training Project &middot; New Mansoura University &middot; <?= date('Y') ?></p>
    </div>
</footer>

<script src="<?= e(url('assets/js/validation.js')) ?>"></script>
<?php foreach ($extraScripts as $script): ?>
    <script src="<?= e(url($script)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
