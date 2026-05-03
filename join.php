<?php
require_once __DIR__ . '/includes/db.php';
$pageTitle = 'Ikuti Polling';
$error = '';
$uuid = trim($_GET['uuid'] ?? '');

// Handle POST - validate access code
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uuid = trim($_POST['uuid'] ?? '');
    $code = strtoupper(trim($_POST['access_code'] ?? ''));
    
    if (empty($uuid) || empty($code)) {
        $error = 'UUID dan kode akses wajib diisi.';
    } else {
        $poll = getPoll($uuid);
        if (!$poll) {
            $error = 'Polling tidak ditemukan.';
        } elseif (strtoupper($poll['access_code']) !== $code) {
            $error = 'Kode akses salah. Periksa kembali kode yang Anda masukkan.';
        } else {
            // Store in session-like cookie
            setcookie('poll_access_' . $uuid, $code, time() + 86400, '/');
            header('Location: poll.php?uuid=' . urlencode($uuid));
            exit;
        }
    }
}

// If uuid given but no POST yet, prefill
$poll = null;
if ($uuid) {
    $poll = getPoll($uuid);
}
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="max-w-md mx-auto px-4 py-16">
    <div class="fade-in glass rounded-3xl p-8">
        <div class="w-14 h-14 rounded-2xl bg-amber-500/20 flex items-center justify-center mb-6">
            <i data-lucide="key-round" class="w-7 h-7 text-amber-400"></i>
        </div>
        <h1 class="text-3xl font-black mb-2" style="font-family:'Syne',sans-serif;">Masuk ke Polling</h1>
        <p class="mb-8 text-sm" style="color:var(--text-muted);">Masukkan kode akses yang diberikan oleh pembuat polling</p>

        <?php if ($error): ?>
        <div class="glass rounded-xl p-4 mb-6 flex items-center gap-3" style="border-color:rgba(239,68,68,0.3);background:rgba(239,68,68,0.05);">
            <i data-lucide="alert-circle" class="w-5 h-5 text-red-400 shrink-0"></i>
            <p class="text-sm text-red-300"><?= htmlspecialchars($error) ?></p>
        </div>
        <?php endif; ?>

        <?php if ($poll): ?>
        <div class="glass rounded-xl p-4 mb-6 flex items-start gap-3" style="border-color:rgba(99,102,241,0.3);">
            <i data-lucide="file-text" class="w-5 h-5 text-indigo-400 shrink-0 mt-0.5"></i>
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider mb-1" style="color:var(--text-muted);">Polling Ditemukan</div>
                <div class="font-semibold text-sm"><?= htmlspecialchars($poll['title']) ?></div>
            </div>
        </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <input type="hidden" name="uuid" value="<?= htmlspecialchars($uuid) ?>">
            
            <?php if (!$uuid): ?>
            <div>
                <label class="block text-sm font-medium mb-2">ID Polling</label>
                <input type="text" name="uuid" placeholder="Masukkan ID dari URL polling"
                       class="input-field w-full px-4 py-3 rounded-xl text-sm" required>
                <p class="text-xs mt-1.5" style="color:var(--text-muted);">Contoh: dari URL /poll.php?uuid=<strong>xxxx-xxxx</strong></p>
            </div>
            <?php endif; ?>

            <div>
                <label class="block text-sm font-medium mb-2">Kode Akses</label>
                <input type="text" name="access_code" placeholder="Masukkan 6 karakter kode"
                       maxlength="6" autocomplete="off" autofocus
                       class="input-field w-full px-4 py-3 rounded-xl text-sm tracking-widest uppercase font-bold text-center text-xl"
                       style="letter-spacing:0.2em;" required>
            </div>

            <button type="submit" class="btn-primary w-full py-3.5 rounded-xl flex items-center justify-center gap-2">
                <i data-lucide="log-in" class="w-4 h-4"></i>
                Masuk ke Polling
            </button>
        </form>

        <div class="mt-6 pt-6 border-t border-indigo-500/10 text-center">
            <a href="create.php" class="text-sm text-indigo-400 hover:text-indigo-300 flex items-center justify-center gap-1">
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                Buat polling baru
            </a>
        </div>
    </div>
</div>

<script>
// Auto-uppercase input
document.querySelector('input[name="access_code"]')?.addEventListener('input', function() {
    this.value = this.value.toUpperCase();
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
