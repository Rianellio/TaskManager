</main>
<footer class="footer">
    <p>Task Manager</p>
</footer>
</div>
</div>
<?php foreach ($scripts ?? [] as $src): ?>
<script src="<?= e($src) ?>"></script>
<?php endforeach; ?>
<script src="assets/js/app.js?v=7"></script>
</body>
</html>
