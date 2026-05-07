        </div><!-- /.page-body -->
    </div><!-- /.main-content -->
</div><!-- /.app-shell -->

<script src="<?= APP_URL ?>/assets/js/main.js"></script>
<?php if (isset($extraJs)): ?>
<script src="<?= APP_URL ?>/assets/js/<?= htmlspecialchars($extraJs) ?>.js"></script>
<?php endif; ?>
</body>
</html>
