<?php
/** Organizer area layout — footer. */
declare(strict_types=1);
?>
        </main>
    </div>
</div>
<script src="<?= e(asset('js/vendor/jquery-3.7.1.min.js')) ?>"></script>
<?php foreach (($extraScripts ?? []) as $script): ?>
<script src="<?= e(asset('js/' . $script)) ?>"></script>
<?php endforeach; ?>
<script src="<?= e(asset('js/admin.js')) ?>"></script>
</body>
</html>
