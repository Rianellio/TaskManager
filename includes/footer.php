</main>
<footer class="footer">
    <p>Back-End Task Manager · PHP &amp; MySQL · UFAZ 2026</p>
</footer>
<?php foreach ($scripts ?? [] as $src): ?>
<script src="<?= e($src) ?>"></script>
<?php endforeach; ?>
<script src="assets/js/app.js"></script>
</body>
</html>
