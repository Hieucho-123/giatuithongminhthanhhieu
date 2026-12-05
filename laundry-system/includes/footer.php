<?php /** Phần cuối layout dùng chung. */ ?>
        </section>
        <footer class="page-footer">© <?= date('Y') ?> <?= e($shop['ten_tiem'] ?? APP_NAME) ?></footer>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/main.js"></script>
</body>
</html>
