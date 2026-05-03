<?php
require_once __DIR__ . '/includes/db.php';
$pageTitle = 'Beranda';

// Stats
$db = getDB();
$totalPolls = $db->query('SELECT COUNT(*) FROM polls WHERE status != "draft"')->fetchColumn();
$totalVotes = $db->query('SELECT COUNT(*) FROM votes')->fetchColumn();
$activePolls = $db->query('SELECT COUNT(*) FROM polls WHERE status = "active"')->fetchColumn();

// Recent active polls (public preview - just counts)
$recentPolls = $db->query('
    SELECT p.uuid, p.title, p.type, p.status, p.created_at, p.end_at,
           COUNT(DISTINCT v.voter_token) as vote_count
    FROM polls p
    LEFT JOIN votes v ON v.poll_id = p.id
    WHERE p.status IN ("active","closed")
    GROUP BY p.id
    ORDER BY p.created_at DESC
    LIMIT 6
')->fetchAll();
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="max-w-6xl mx-auto px-4 py-16">
    <!-- Hero -->
    <div class="text-center mb-20 fade-in">
        <div class="inline-flex items-center gap-2 glass rounded-full px-4 py-2 text-sm mb-8" style="color:var(--text-muted);">
            <span class="live-dot"><span class="w-2 h-2 bg-green-400 rounded-full inline-block"></span></span>
            <span><?= $activePolls ?> polling aktif sekarang</span>
        </div>
        <h1 class="text-5xl md:text-7xl font-black mb-6 leading-tight" style="font-family:'Syne',sans-serif;">
            Suara Anda<br><span class="gradient-text">Penting</span>
        </h1>
        <p class="text-xl mb-10" style="color:var(--text-muted);max-width:520px;margin-inline:auto;">
            Buat polling dalam hitungan detik. Bagikan dengan kode akses. Dapatkan hasil real-time yang indah.
        </p>
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="create.php" class="btn-primary px-8 py-4 rounded-xl text-base flex items-center gap-2 justify-center">
                <i data-lucide="plus-circle" class="w-5 h-5"></i>
                Buat Polling Baru
            </a>
            <a href="#join" class="btn-outline px-8 py-4 rounded-xl text-base flex items-center gap-2 justify-center">
                <i data-lucide="log-in" class="w-5 h-5"></i>
                Ikuti Polling
            </a>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-3 gap-4 mb-20">
        <?php
        $stats = [
            ['label'=>'Total Polling', 'value'=>$totalPolls, 'icon'=>'bar-chart-3', 'color'=>'#6366f1'],
            ['label'=>'Total Suara', 'value'=>number_format($totalVotes), 'icon'=>'check-circle', 'color'=>'#f59e0b'],
            ['label'=>'Polling Aktif', 'value'=>$activePolls, 'icon'=>'zap', 'color'=>'#4ade80'],
        ];
        foreach ($stats as $s): ?>
        <div class="glass rounded-2xl p-6 text-center">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center mx-auto mb-3" style="background:<?= $s['color'] ?>22;">
                <i data-lucide="<?= $s['icon'] ?>" class="w-5 h-5" style="color:<?= $s['color'] ?>;"></i>
            </div>
            <div class="text-3xl font-black mb-1" style="font-family:'Syne',sans-serif;"><?= $s['value'] ?></div>
            <div class="text-sm" style="color:var(--text-muted);"><?= $s['label'] ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Join Poll Section -->
    <div id="join" class="glass rounded-3xl p-8 md:p-12 mb-20">
        <div class="max-w-lg mx-auto text-center">
            <div class="w-14 h-14 rounded-2xl bg-indigo-500/20 flex items-center justify-center mx-auto mb-6">
                <i data-lucide="key-round" class="w-7 h-7 text-indigo-400"></i>
            </div>
            <h2 class="text-3xl font-black mb-3" style="font-family:'Syne',sans-serif;">Ikuti Polling</h2>
            <p class="mb-8" style="color:var(--text-muted);">Masukkan URL polling atau kode akses yang diberikan pembuat polling</p>
            
            <form action="join.php" method="GET" class="space-y-4">
                <div class="relative">
                    <div class="absolute left-4 top-1/2 -translate-y-1/2">
                        <i data-lucide="link" class="w-4 h-4" style="color:var(--text-muted);"></i>
                    </div>
                    <input type="text" name="uuid" placeholder="ID Polling (dari URL)" 
                           class="input-field w-full pl-11 pr-4 py-3.5 rounded-xl text-sm">
                </div>
                <button type="submit" class="btn-primary w-full py-3.5 rounded-xl flex items-center justify-center gap-2">
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    Lanjutkan
                </button>
            </form>
        </div>
    </div>

    <!-- Recent Polls -->
    <?php if (!empty($recentPolls)): ?>
    <div class="mb-20">
        <h2 class="text-2xl font-black mb-8" style="font-family:'Syne',sans-serif;">Polling Terbaru</h2>
        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach ($recentPolls as $poll): ?>
            <div class="glass rounded-2xl p-5 hover:border-indigo-500/40 transition-all group">
                <div class="flex items-start justify-between mb-3">
                    <span class="badge <?= $poll['status'] === 'active' ? 'badge-active' : 'badge-closed' ?>">
                        <?= $poll['status'] === 'active' ? 'Aktif' : 'Selesai' ?>
                    </span>
                    <span class="text-xs" style="color:var(--text-muted);">
                        <?php
                        $icons = ['single'=>'circle-dot','multiple'=>'list-checks','rating'=>'star'];
                        $labels = ['single'=>'Pilihan tunggal','multiple'=>'Multi pilihan','rating'=>'Rating'];
                        ?>
                        <i data-lucide="<?= $icons[$poll['type']] ?? 'circle-dot' ?>" class="w-3.5 h-3.5 inline-block mr-1"></i>
                        <?= $labels[$poll['type']] ?? '' ?>
                    </span>
                </div>
                <h3 class="font-bold mb-2 line-clamp-2 group-hover:text-indigo-300 transition-colors"><?= htmlspecialchars($poll['title']) ?></h3>
                <div class="flex items-center justify-between mt-4">
                    <span class="text-sm flex items-center gap-1" style="color:var(--text-muted);">
                        <i data-lucide="users" class="w-3.5 h-3.5"></i>
                        <?= $poll['vote_count'] ?> pemilih
                    </span>
                    <a href="poll.php?uuid=<?= $poll['uuid'] ?>" class="text-sm text-indigo-400 hover:text-indigo-300 flex items-center gap-1 font-medium">
                        Lihat <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Features -->
    <div>
        <h2 class="text-2xl font-black mb-8 text-center" style="font-family:'Syne',sans-serif;">Fitur Unggulan</h2>
        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php
            $features = [
                ['icon'=>'shield-check','color'=>'#6366f1','title'=>'Kode Akses Unik','desc'=>'Setiap polling dilindungi kode akses khusus. Hanya yang punya kode bisa ikut voting.'],
                ['icon'=>'bar-chart-2','color'=>'#f59e0b','title'=>'Hasil Real-time','desc'=>'Pantau hasil voting secara langsung dengan visualisasi bar yang dinamis dan informatif.'],
                ['icon'=>'layers','color'=>'#4ade80','title'=>'3 Tipe Polling','desc'=>'Pilihan tunggal, pilihan ganda, atau sistem rating bintang. Pilih sesuai kebutuhan.'],
                ['icon'=>'message-circle','color'=>'#f472b6','title'=>'Komentar','desc'=>'Aktifkan fitur komentar agar pemilih bisa menyampaikan pendapat bersama suaranya.'],
                ['icon'=>'clock','color'=>'#fb923c','title'=>'Batas Waktu','desc'=>'Tetapkan waktu berakhirnya polling. Otomatis tutup saat waktu habis.'],
                ['icon'=>'share-2','color'=>'#38bdf8','title'=>'Mudah Dibagikan','desc'=>'Bagikan URL unik polling atau kode akses kepada siapapun dengan mudah.'],
            ];
            foreach ($features as $f): ?>
            <div class="glass rounded-2xl p-5">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center mb-4" style="background:<?= $f['color'] ?>22;">
                    <i data-lucide="<?= $f['icon'] ?>" class="w-5 h-5" style="color:<?= $f['color'] ?>;"></i>
                </div>
                <h3 class="font-bold mb-2"><?= $f['title'] ?></h3>
                <p class="text-sm" style="color:var(--text-muted);"><?= $f['desc'] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
