<?php
require_once __DIR__ . '/includes/db.php';

$uuid = trim($_GET['uuid'] ?? '');
if (!$uuid) { header('Location: /'); exit; }

$poll = getPoll($uuid);
if (!$poll) { header('Location: /'); exit; }

// Must have access
$cookieKey = 'poll_access_' . $uuid;
$hasAccess = isset($_COOKIE[$cookieKey]) && strtoupper($_COOKIE[$cookieKey]) === strtoupper($poll['access_code']);
if (!$hasAccess) { header('Location: join.php?uuid=' . urlencode($uuid)); exit; }

$db = getDB();
$message = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'close') {
        $db->prepare('UPDATE polls SET status="closed" WHERE id=?')->execute([$poll['id']]);
        $message = 'Polling berhasil ditutup.';
        $poll['status'] = 'closed';
    } elseif ($action === 'reopen') {
        $db->prepare('UPDATE polls SET status="active", end_at=NULL WHERE id=?')->execute([$poll['id']]);
        $message = 'Polling berhasil dibuka kembali.';
        $poll['status'] = 'active';
    } elseif ($action === 'reset') {
        $db->prepare('DELETE FROM votes WHERE poll_id=?')->execute([$poll['id']]);
        $db->prepare('DELETE FROM reactions WHERE poll_id=?')->execute([$poll['id']]);
        $message = 'Semua suara telah direset.';
    } elseif ($action === 'delete') {
        $db->prepare('DELETE FROM polls WHERE id=?')->execute([$poll['id']]);
        header('Location: ?deleted=1');
        exit;
    }
}

$options = getPollOptions($poll['id']);
$voteData = getVoteCount($poll['id']);
$totalVotes = getTotalVotes($poll['id']);
$comments = getComments($poll['id']);
$isExpired = isPollExpired($poll);
$isClosed = $poll['status'] === 'closed' || $isExpired;
$reactionCounts = getReactionCounts($poll['id']);

// Timeline (last 7 days votes)
$timeline = $db->prepare("
    SELECT DATE(created_at) as date, COUNT(DISTINCT voter_token) as count 
    FROM votes WHERE poll_id=? AND created_at >= DATE('now','-7 days')
    GROUP BY DATE(created_at) ORDER BY date
");
$timeline->execute([$poll['id']]);
$timelineData = $timeline->fetchAll();

$pageTitle = 'Kelola: ' . $poll['title'];
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="max-w-3xl mx-auto px-4 py-10">
    <div class="flex items-center gap-3 mb-8 fade-in">
        <a href="poll.php?uuid=<?= $uuid ?>" class="btn-outline p-2 rounded-lg">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
        </a>
        <div>
            <h1 class="text-2xl font-black" style="font-family:'Syne',sans-serif;">Panel Kelola</h1>
            <p class="text-sm" style="color:var(--text-muted);"><?= htmlspecialchars($poll['title']) ?></p>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="glass rounded-xl p-4 mb-6 flex items-center gap-3 fade-in" style="border-color:rgba(34,197,94,0.3);background:rgba(34,197,94,0.05);">
        <i data-lucide="check-circle-2" class="w-5 h-5 text-green-400 shrink-0"></i>
        <p class="text-sm text-green-300"><?= htmlspecialchars($message) ?></p>
    </div>
    <?php endif; ?>

    <!-- Stats Row -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
        <?php
        $statItems = [
            ['val'=>$totalVotes,'label'=>'Total Pemilih','icon'=>'users','color'=>'#6366f1'],
            ['val'=>array_sum(array_column($voteData,'votes')),'label'=>'Total Suara','icon'=>'check-circle','color'=>'#4ade80'],
            ['val'=>count($options),'label'=>'Pilihan','icon'=>'list','color'=>'#f59e0b'],
            ['val'=>array_sum($reactionCounts),'label'=>'Reaksi','icon'=>'heart','color'=>'#f472b6'],
        ];
        foreach ($statItems as $s): ?>
        <div class="glass rounded-2xl p-4 text-center">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center mx-auto mb-2" style="background:<?= $s['color'] ?>22;">
                <i data-lucide="<?= $s['icon'] ?>" class="w-4 h-4" style="color:<?= $s['color'] ?>;"></i>
            </div>
            <div class="text-2xl font-black mb-0.5" style="font-family:'Syne',sans-serif;"><?= $s['val'] ?></div>
            <div class="text-xs" style="color:var(--text-muted);"><?= $s['label'] ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Results Breakdown -->
    <div class="glass rounded-2xl p-6 mb-6 fade-in">
        <h2 class="font-black mb-5" style="font-family:'Syne',sans-serif;">Distribusi Suara</h2>
        <?php if ($totalVotes === 0): ?>
        <p class="text-sm text-center py-4" style="color:var(--text-muted);">Belum ada suara masuk</p>
        <?php else: ?>
        <?php foreach ($voteData as $vd):
            $pct = $totalVotes > 0 ? round(($vd['votes'] / $totalVotes) * 100) : 0;
            $color = $vd['color'] ?? '#6366f1';
        ?>
        <div class="mb-4">
            <div class="flex items-center justify-between mb-1.5">
                <div class="flex items-center gap-2 text-sm font-medium">
                    <?php if ($vd['color']): ?>
                    <div class="w-3 h-3 rounded-full shrink-0" style="background:<?= $vd['color'] ?>"></div>
                    <?php endif; ?>
                    <span><?= htmlspecialchars($vd['option_text']) ?></span>
                </div>
                <div class="text-sm">
                    <span class="font-bold" style="color:<?= $color ?>;"><?= $pct ?>%</span>
                    <span class="text-xs ml-1" style="color:var(--text-muted);"><?= $vd['votes'] ?> suara</span>
                </div>
            </div>
            <div class="h-3 rounded-full overflow-hidden" style="background:rgba(255,255,255,0.06);">
                <div class="h-full rounded-full" style="width:<?= $pct ?>%;background:<?= $color ?>;transition:width 1s ease;"></div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Timeline -->
    <?php if (!empty($timelineData)): ?>
    <div class="glass rounded-2xl p-6 mb-6 fade-in">
        <h2 class="font-black mb-5" style="font-family:'Syne',sans-serif;">Aktivitas 7 Hari Terakhir</h2>
        <?php $maxCount = max(array_column($timelineData,'count') ?: [1]); ?>
        <div class="flex items-end gap-2 h-24">
            <?php foreach ($timelineData as $day): ?>
            <div class="flex-1 flex flex-col items-center gap-1">
                <div class="w-full rounded-t-md" style="height:<?= round(($day['count']/$maxCount)*80) ?>px;background:linear-gradient(to top,#6366f1,#818cf8);min-height:4px;"></div>
                <span class="text-xs" style="color:var(--text-muted);"><?= date('d/m', strtotime($day['date'])) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Poll Info -->
    <div class="glass rounded-2xl p-6 mb-6 fade-in">
        <h2 class="font-black mb-4" style="font-family:'Syne',sans-serif;">Informasi Polling</h2>
        <div class="space-y-3 text-sm">
            <?php
            $infos = [
                ['label'=>'Status','value'=> ($isClosed ? 'Ditutup' : 'Aktif'),'icon'=>'activity'],
                ['label'=>'Tipe','value'=>['single'=>'Pilihan Tunggal','multiple'=>'Multi Pilihan','rating'=>'Rating'][$poll['type']],'icon'=>'layers'],
                ['label'=>'Kode Akses','value'=>$poll['access_code'],'icon'=>'key-round'],
                ['label'=>'Tampilkan Hasil','value'=>['always'=>'Selalu','after_vote'=>'Setelah Vote','after_close'=>'Setelah Tutup','never'=>'Tersembunyi'][$poll['show_results']],'icon'=>'eye'],
                ['label'=>'Komentar','value'=>$poll['allow_comment']?'Diaktifkan':'Dinonaktifkan','icon'=>'message-circle'],
                ['label'=>'Dibuat','value'=>date('d M Y H:i', strtotime($poll['created_at'])),'icon'=>'calendar'],
                ['label'=>'Berakhir','value'=>$poll['end_at']?date('d M Y H:i', strtotime($poll['end_at'])):'Tidak ada batas','icon'=>'clock'],
            ];
            foreach ($infos as $info): ?>
            <div class="flex items-center justify-between py-2 border-b" style="border-color:rgba(99,102,241,0.1);">
                <span class="flex items-center gap-2" style="color:var(--text-muted);">
                    <i data-lucide="<?= $info['icon'] ?>" class="w-4 h-4"></i>
                    <?= $info['label'] ?>
                </span>
                <span class="font-medium"><?= htmlspecialchars($info['value']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Comments List -->
    <?php if ($poll['allow_comment'] && !empty($comments)): ?>
    <div class="glass rounded-2xl p-6 mb-6 fade-in">
        <h2 class="font-black mb-4" style="font-family:'Syne',sans-serif;">Semua Komentar</h2>
        <div class="space-y-3">
            <?php foreach ($comments as $c): ?>
            <div class="glass rounded-xl p-3">
                <div class="flex items-center gap-2 mb-1.5">
                    <span class="badge" style="background:rgba(99,102,241,0.15);color:#818cf8;border:1px solid rgba(99,102,241,0.3);"><?= htmlspecialchars($c['option_text']) ?></span>
                    <span class="text-xs ml-auto" style="color:var(--text-muted);"><?= date('d M Y H:i', strtotime($c['created_at'])) ?></span>
                </div>
                <p class="text-sm"><?= nl2br(htmlspecialchars($c['comment'])) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Actions -->
    <div class="glass rounded-2xl p-6 fade-in">
        <h2 class="font-black mb-4" style="font-family:'Syne',sans-serif;">Tindakan</h2>
        <div class="grid sm:grid-cols-2 gap-3">
            <?php if (!$isClosed): ?>
            <form method="POST">
                <input type="hidden" name="action" value="close">
                <button type="submit" class="w-full px-4 py-3 rounded-xl text-sm font-semibold flex items-center justify-center gap-2 transition-all" 
                        style="background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);color:#f87171;"
                        onclick="return confirm('Tutup polling ini?')">
                    <i data-lucide="x-circle" class="w-4 h-4"></i> Tutup Polling
                </button>
            </form>
            <?php else: ?>
            <form method="POST">
                <input type="hidden" name="action" value="reopen">
                <button type="submit" class="w-full px-4 py-3 rounded-xl text-sm font-semibold flex items-center justify-center gap-2 transition-all"
                        style="background:rgba(34,197,94,0.1);border:1px solid rgba(34,197,94,0.3);color:#4ade80;">
                    <i data-lucide="play-circle" class="w-4 h-4"></i> Buka Kembali
                </button>
            </form>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="action" value="reset">
                <button type="submit" class="w-full px-4 py-3 rounded-xl text-sm font-semibold flex items-center justify-center gap-2 transition-all"
                        style="background:rgba(251,191,36,0.1);border:1px solid rgba(251,191,36,0.3);color:#fbbf24;"
                        onclick="return confirm('Reset semua suara? Tindakan ini tidak dapat dibatalkan.')">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i> Reset Suara
                </button>
            </form>

            <a href="poll.php?uuid=<?= $uuid ?>" class="px-4 py-3 rounded-xl text-sm font-semibold flex items-center justify-center gap-2 transition-all btn-outline">
                <i data-lucide="eye" class="w-4 h-4"></i> Lihat Polling
            </a>

            <form method="POST">
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="w-full px-4 py-3 rounded-xl text-sm font-semibold flex items-center justify-center gap-2 transition-all"
                        style="background:rgba(127,29,29,0.3);border:1px solid rgba(239,68,68,0.2);color:#fca5a5;"
                        onclick="return confirm('HAPUS polling ini secara permanen? Semua data akan hilang!')">
                    <i data-lucide="trash-2" class="w-4 h-4"></i> Hapus Permanen
                </button>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
