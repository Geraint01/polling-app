<?php
require_once __DIR__ . '/includes/db.php';
$pageTitle = 'Buat Polling';
$error = '';
$success = false;
$createdPoll = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $type = $_POST['type'] ?? 'single';
    $status = $_POST['status'] ?? 'active';
    $showResults = $_POST['show_results'] ?? 'after_vote';
    $allowComment = isset($_POST['allow_comment']) ? 1 : 0;
    $endAt = !empty($_POST['end_at']) ? $_POST['end_at'] : null;
    $options = array_filter(array_map('trim', $_POST['options'] ?? []), fn($o) => $o !== '');
    $colors = $_POST['colors'] ?? [];

    if (empty($title)) { $error = 'Judul polling wajib diisi.'; }
    elseif (!in_array($type, ['single','multiple','rating'])) { $error = 'Tipe polling tidak valid.'; }
    elseif (count($options) < 2) { $error = 'Minimal 2 pilihan jawaban.'; }
    else {
        $db = getDB();
        $uuid = generateUUID();
        $accessCode = generateAccessCode();

        $stmt = $db->prepare('INSERT INTO polls (uuid,access_code,title,description,type,status,show_results,allow_comment,end_at) VALUES (?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$uuid, $accessCode, $title, $description, $type, $status, $showResults, $allowComment, $endAt]);
        $pollId = $db->lastInsertId();

        $optStmt = $db->prepare('INSERT INTO poll_options (poll_id, option_text, color, sort_order) VALUES (?,?,?,?)');
        foreach (array_values($options) as $i => $opt) {
            $color = $colors[$i] ?? null;
            $optStmt->execute([$pollId, $opt, $color, $i]);
        }

        $success = true;
        $createdPoll = ['uuid' => $uuid, 'access_code' => $accessCode, 'title' => $title];
    }
}

$defaultColors = ['#6366f1','#f59e0b','#4ade80','#f472b6','#38bdf8','#fb923c','#a78bfa','#34d399'];
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="max-w-2xl mx-auto px-4 py-12">
    <?php if ($success && $createdPoll): ?>
    <div class="fade-in glass rounded-3xl p-8 text-center">
        <div class="w-16 h-16 rounded-full bg-green-500/20 flex items-center justify-center mx-auto mb-6">
            <i data-lucide="check-circle-2" class="w-8 h-8 text-green-400"></i>
        </div>
        <h1 class="text-3xl font-black mb-2" style="font-family:'Syne',sans-serif;">Polling Berhasil Dibuat</h1>
        <p class="mb-8" style="color:var(--text-muted);">Bagikan informasi berikut kepada peserta</p>

        <div class="space-y-4 text-left mb-8">
            <div class="glass rounded-2xl p-4">
                <div class="text-xs font-semibold mb-2 uppercase tracking-wider" style="color:var(--text-muted);">URL Polling</div>
                <div class="flex items-center gap-3">
                    <code class="text-indigo-300 text-sm flex-1 break-all" id="poll-url"><?= 'http://' . $_SERVER['HTTP_HOST'] . '/poll.php?uuid=' . $createdPoll['uuid'] ?></code>
                    <button onclick="copyText('poll-url')" class="btn-outline px-3 py-1.5 rounded-lg text-xs flex items-center gap-1 shrink-0">
                        <i data-lucide="copy" class="w-3.5 h-3.5"></i> Salin
                    </button>
                </div>
            </div>
            <div class="glass rounded-2xl p-4">
                <div class="text-xs font-semibold mb-2 uppercase tracking-wider" style="color:var(--text-muted);">Kode Akses</div>
                <div class="flex items-center gap-3">
                    <span class="text-3xl font-black tracking-widest text-amber-400" style="font-family:'Syne',sans-serif;" id="access-code"><?= $createdPoll['access_code'] ?></span>
                    <button onclick="copyText('access-code')" class="btn-outline px-3 py-1.5 rounded-lg text-xs flex items-center gap-1 shrink-0">
                        <i data-lucide="copy" class="w-3.5 h-3.5"></i> Salin
                    </button>
                </div>
            </div>
        </div>

        <div class="flex gap-3">
            <a href="poll.php?uuid=<?= $createdPoll['uuid'] ?>" class="btn-primary flex-1 py-3 rounded-xl flex items-center justify-center gap-2">
                <i data-lucide="eye" class="w-4 h-4"></i> Lihat Polling
            </a>
            <a href="create.php" class="btn-outline flex-1 py-3 rounded-xl flex items-center justify-center gap-2">
                <i data-lucide="plus" class="w-4 h-4"></i> Buat Lagi
            </a>
        </div>
    </div>
    <?php else: ?>

    <div class="fade-in">
        <div class="mb-8">
            <a href="/" class="text-sm flex items-center gap-1 mb-6 hover:text-indigo-300 transition-colors" style="color:var(--text-muted);">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali
            </a>
            <h1 class="text-4xl font-black mb-2" style="font-family:'Syne',sans-serif;">Buat Polling</h1>
            <p style="color:var(--text-muted);">Isi detail polling Anda di bawah ini</p>
        </div>

        <?php if ($error): ?>
        <div class="glass rounded-xl p-4 mb-6 flex items-center gap-3" style="border-color:rgba(239,68,68,0.3);background:rgba(239,68,68,0.05);">
            <i data-lucide="alert-circle" class="w-5 h-5 text-red-400 shrink-0"></i>
            <p class="text-sm text-red-300"><?= htmlspecialchars($error) ?></p>
        </div>
        <?php endif; ?>

        <form method="POST" class="space-y-6">
            <!-- Title -->
            <div class="glass rounded-2xl p-6 space-y-4">
                <h2 class="font-bold text-sm uppercase tracking-wider" style="color:var(--text-muted);">Informasi Polling</h2>
                <div>
                    <label class="block text-sm font-medium mb-2">Judul Polling <span class="text-red-400">*</span></label>
                    <input type="text" name="title" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" 
                           placeholder="Contoh: Pilih warna favorit tim kita" maxlength="200"
                           class="input-field w-full px-4 py-3 rounded-xl text-sm" required>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2">Deskripsi <span style="color:var(--text-muted);">(opsional)</span></label>
                    <textarea name="description" rows="3" placeholder="Jelaskan konteks polling ini..."
                              class="input-field w-full px-4 py-3 rounded-xl text-sm resize-none"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- Type -->
            <div class="glass rounded-2xl p-6 space-y-4">
                <h2 class="font-bold text-sm uppercase tracking-wider" style="color:var(--text-muted);">Tipe Polling</h2>
                <div class="grid grid-cols-3 gap-3" id="type-selector">
                    <?php
                    $types = [
                        'single' => ['icon'=>'circle-dot','label'=>'Pilihan Tunggal','desc'=>'1 pilihan saja'],
                        'multiple' => ['icon'=>'list-checks','label'=>'Multi Pilihan','desc'=>'Boleh beberapa'],
                        'rating' => ['icon'=>'star','label'=>'Rating','desc'=>'Beri nilai 1-5'],
                    ];
                    $selectedType = $_POST['type'] ?? 'single';
                    foreach ($types as $key => $t): ?>
                    <label class="option-card rounded-xl p-4 cursor-pointer <?= $selectedType === $key ? 'selected' : '' ?>">
                        <input type="radio" name="type" value="<?= $key ?>" class="hidden" <?= $selectedType === $key ? 'checked' : '' ?>>
                        <i data-lucide="<?= $t['icon'] ?>" class="w-5 h-5 mb-2" style="color:var(--primary-light);"></i>
                        <div class="font-semibold text-sm"><?= $t['label'] ?></div>
                        <div class="text-xs mt-0.5" style="color:var(--text-muted);"><?= $t['desc'] ?></div>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Options -->
            <div class="glass rounded-2xl p-6 space-y-4">
                <h2 class="font-bold text-sm uppercase tracking-wider" style="color:var(--text-muted);">Pilihan Jawaban</h2>
                <div id="options-container" class="space-y-3">
                    <?php
                    $existingOptions = $_POST['options'] ?? ['', ''];
                    $existingColors = $_POST['colors'] ?? [];
                    foreach ($existingOptions as $i => $opt):
                        $col = $existingColors[$i] ?? $defaultColors[$i % count($defaultColors)];
                    ?>
                    <div class="flex items-center gap-3 option-row">
                        <input type="color" name="colors[]" value="<?= htmlspecialchars($col) ?>" 
                               class="w-9 h-9 rounded-lg cursor-pointer border-0 bg-transparent shrink-0">
                        <input type="text" name="options[]" value="<?= htmlspecialchars($opt) ?>"
                               placeholder="Pilihan <?= $i+1 ?>"
                               class="input-field flex-1 px-4 py-2.5 rounded-xl text-sm">
                        <button type="button" onclick="removeOption(this)" class="btn-outline p-2 rounded-lg shrink-0" title="Hapus">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" onclick="addOption()" class="btn-outline w-full py-2.5 rounded-xl text-sm flex items-center justify-center gap-2">
                    <i data-lucide="plus" class="w-4 h-4"></i> Tambah Pilihan
                </button>
            </div>

            <!-- Settings -->
            <div class="glass rounded-2xl p-6 space-y-5">
                <h2 class="font-bold text-sm uppercase tracking-wider" style="color:var(--text-muted);">Pengaturan</h2>
                
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-2">Status</label>
                        <select name="status" class="input-field w-full px-4 py-3 rounded-xl text-sm">
                            <option value="active">Aktif</option>
                            <option value="draft" <?= ($_POST['status']??'') === 'draft' ? 'selected' : '' ?>>Draft</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">Tampilkan Hasil</label>
                        <select name="show_results" class="input-field w-full px-4 py-3 rounded-xl text-sm">
                            <option value="after_vote">Setelah Vote</option>
                            <option value="always">Selalu Tampil</option>
                            <option value="after_close">Setelah Ditutup</option>
                            <option value="never">Sembunyikan</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">Batas Waktu <span style="color:var(--text-muted);">(opsional)</span></label>
                    <input type="datetime-local" name="end_at" value="<?= htmlspecialchars($_POST['end_at'] ?? '') ?>"
                           class="input-field w-full px-4 py-3 rounded-xl text-sm">
                </div>

                <label class="flex items-center gap-3 cursor-pointer">
                    <div class="relative">
                        <input type="checkbox" name="allow_comment" class="sr-only peer" <?= ($_POST['allow_comment'] ?? null) ? 'checked' : '' ?>>
                        <div class="w-11 h-6 rounded-full peer-checked:bg-indigo-500 transition-colors" style="background:rgba(255,255,255,0.1);"></div>
                        <div class="absolute left-0.5 top-0.5 w-5 h-5 bg-white rounded-full transition-transform peer-checked:translate-x-5"></div>
                    </div>
                    <div>
                        <div class="text-sm font-medium">Aktifkan Komentar</div>
                        <div class="text-xs" style="color:var(--text-muted);">Peserta bisa menulis komentar saat memilih</div>
                    </div>
                </label>
            </div>

            <button type="submit" class="btn-primary w-full py-4 rounded-xl text-base flex items-center justify-center gap-2">
                <i data-lucide="send" class="w-5 h-5"></i>
                Buat Polling Sekarang
            </button>
        </form>
    </div>
    <?php endif; ?>
</div>

<script>
const defaultColors = <?= json_encode($defaultColors) ?>;
let optionCount = <?= count($_POST['options'] ?? ['','']) ?>;

function addOption() {
    optionCount++;
    const container = document.getElementById('options-container');
    const color = defaultColors[(optionCount - 1) % defaultColors.length];
    const div = document.createElement('div');
    div.className = 'flex items-center gap-3 option-row';
    div.innerHTML = `
        <input type="color" name="colors[]" value="${color}" class="w-9 h-9 rounded-lg cursor-pointer border-0 bg-transparent shrink-0">
        <input type="text" name="options[]" placeholder="Pilihan ${optionCount}" class="input-field flex-1 px-4 py-2.5 rounded-xl text-sm" autofocus>
        <button type="button" onclick="removeOption(this)" class="btn-outline p-2 rounded-lg shrink-0">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>`;
    container.appendChild(div);
    lucide.createIcons();
    div.querySelector('input[type=text]').focus();
}

function removeOption(btn) {
    const rows = document.querySelectorAll('.option-row');
    if (rows.length <= 2) { alert('Minimal 2 pilihan.'); return; }
    btn.closest('.option-row').remove();
}

// Type selector highlight
document.querySelectorAll('#type-selector label').forEach(label => {
    label.addEventListener('click', () => {
        document.querySelectorAll('#type-selector label').forEach(l => l.classList.remove('selected'));
        label.classList.add('selected');
    });
});

function copyText(id) {
    const text = document.getElementById(id).textContent.trim();
    navigator.clipboard.writeText(text).then(() => {
        const btn = event.target.closest('button');
        const orig = btn.innerHTML;
        btn.innerHTML = '<i data-lucide="check" class="w-3.5 h-3.5"></i> Disalin';
        lucide.createIcons();
        setTimeout(() => { btn.innerHTML = orig; lucide.createIcons(); }, 2000);
    });
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
