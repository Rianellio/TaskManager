</main>
<footer class="footer">
    <p>Task Manager, a PHP and MySQL project. UFAZ, 2026.</p>
</footer>
<?php foreach ($scripts ?? [] as $src): ?>
<script src="<?= e($src) ?>"></script>
<?php endforeach; ?>
<script src="assets/js/app.js?v=4"></script>
</body>
</html>
