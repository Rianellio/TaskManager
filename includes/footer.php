</main>
<footer class="footer">
    <p>Task Manager, a PHP and MySQL project. UFAZ, 2026.</p>
</footer>
</div>
</div>
<?php foreach ($scripts ?? [] as $src): ?>
<script src="<?= e($src) ?>"></script>
<?php endforeach; ?>
<script src="assets/js/app.js?v=6"></script>
</body>
</html>
