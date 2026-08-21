        </main>
</div><!-- .app-layout -->

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="<?= e($basePath ?? '../') ?>assets/js/dashboard.js"></script>
<?php if (!empty($extraJs)): ?>
    <?php foreach ((array) $extraJs as $js): ?>
        <script src="<?= e($basePath ?? '../') ?>assets/js/<?= e($js) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
<script>
    if (typeof lucide !== 'undefined') lucide.createIcons();
</script>
</body>
</html>