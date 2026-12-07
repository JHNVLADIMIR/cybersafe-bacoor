<?php
/**
 * Shared footer and client-side UI behavior.
 */
?>
        </main>
<?php if (!empty($user)): ?>
    </div>
<?php endif; ?>
<div class="toast-container position-fixed top-0 end-0 p-3" id="toastContainer" aria-live="polite" aria-atomic="true">
    <?php foreach ($_SESSION['flash'] ?? [] as $notice): ?>
        <div class="toast align-items-center border-0 text-bg-<?= e($notice['type'] === 'error' ? 'danger' : $notice['type']) ?>" role="status" data-bs-delay="5000">
            <div class="d-flex"><div class="toast-body"><?= e($notice['message']) ?></div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>
        </div>
    <?php endforeach; $_SESSION['flash'] = []; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="/cirs/assets/js/app.js"></script>
</body>
</html>
