<?php
require_once __DIR__ . '/includes/db.php';

$uuid = trim($_GET['uuid'] ?? '');
if (!$uuid) { header('Location: /'); exit; }

$poll = getPoll($uuid);
if (!$poll) {
    http_response_code(404);
    $pageTitle = 'Tidak Ditemukan';
    include __DIR__ . '/includes/header.php';
    echo '<div class="max-w-md mx-auto px-4 py-16 text-center"><h1 class="text-2xl font-black mb-2">Polling Tidak Ditemukan</h1><a href="/" class="text-indigo-400">Kembali ke Beranda</a></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

// Access code check
$cookieKey = 'poll_access_' . $uuid;
$hasAccess = isset($_COOKIE[$cookieKey]) && strtoupper($_COOKIE[$cookieKey]) === strtoupper($poll['access_code']);
if (!$hasAccess) {
    header('Location: join.php?uuid=' . urlencode($uuid));
    exit;
}

$voterToken = getVoterToken();
$options = getPollOptions($poll['id']);
$hasVoted = hasVoted($poll['id'], $voterToken);
$isExpired = isPollExpired($poll);
$isClosed = $poll['status'] === 'closed' || $isExpired;
$voteData = getVoteCount($poll['id']);
$totalVotes = getTotalVotes($poll['id']);
$userReaction = getUserReaction($poll['id'], $voterToken);
$reactionCounts = getReactionCounts($poll['id']);
$comments = $poll['allow_comment'] ? getComments($poll['id']) : [];

// Determine if results should be shown
$showResults = false;
if ($poll['show_results'] === 'always') $showResults = true;
elseif ($poll['show_results'] === 'after_vote' && ($hasVoted || $isClosed)) $showResults = true;
elseif ($poll['show_results'] === 'after_close' && $isClosed) $showResults = true;

// Handle vote submission
$voteError = '';
$voteSuccess = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vote'])) {
    if ($isClosed) { $voteError = 'Polling ini sudah ditutup.'; }
    elseif ($hasVoted && $poll['type'] !== 'multiple') { $voteError = 'Anda sudah memberikan suara.'; }
    else {
        $selectedOptions = $_POST['option'] ?? [];
        if (!is_array($selectedOptions)) $selectedOptions = [$selectedOptions];
        $comment = trim($_POST['comment'] ?? '');
        $rating = (int)($_POST['rating'] ?? 0);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        if (empty($selectedOptions)) { $voteError = 'Pilih setidaknya satu jawaban.'; }
        else {
            $db = getDB();
            // Remove previous votes for multiple type
            if ($hasVoted && $poll['type'] === 'multiple') {
                $db->prepare('DELETE FROM votes WHERE poll_id = ? AND voter_token = ?')->execute([$poll['id'], $voterToken]);
            }
            $stmt = $db->prepare('INSERT INTO votes (poll_id, option_id, voter_token, rating, comment, ip_address) VALUES (?,?,?,?,?,?)');
            $optionIds = array_column($options, 'id');
            foreach ($selectedOptions as $optId) {
                if (in_array((int)$optId, $optionIds)) {
                    $stmt->execute([$poll['id'], $optId, $voterToken, $rating ?: null, $comment ?: null, $ip]);
                }
            }
            $voteSuccess = true;
            $hasVoted = true;
            // Reload data
            $voteData = getVoteCount($poll['id']);
            $totalVotes = getTotalVotes($poll['id']);
            if ($poll['show_results'] === 'after_vote') $showResults = true;
        }
    }
}

// Handle reaction
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reaction'])) {
    $db = getDB();
    $reaction = $_POST['reaction'];
    $validReactions = ['fire','heart','thumbs-up','party','thinking'];
    if (in_array($reaction, $validReactions)) {
        if ($userReaction === $reaction) {
            $db->prepare('DELETE FROM reactions WHERE poll_id = ? AND voter_token = ?')->execute([$poll['id'], $voterToken]);
            $userReaction = null;
        } else {
            $db->prepare('INSERT OR REPLACE INTO reactions (poll_id, voter_token, reaction) VALUES (?,?,?)')->execute([$poll['id'], $voterToken, $reaction]);
            $userReaction = $reaction;
        }
        $reactionCounts = getReactionCounts($poll['id']);
    }
    if (isset($_POST['ajax'])) {
        header('Content-Type: application/json');
        echo json_encode(['counts' => $reactionCounts, 'user' => $userReaction]);
        exit;
    }
}

// Get user's voted options
$userVotedOptions = [];
if ($hasVoted) {
    $db = getDB();
    $stmt = $db->prepare('SELECT option_id FROM votes WHERE poll_id = ? AND voter_token = ?');
    $stmt->execute([$poll['id'], $voterToken]);
    $userVotedOptions = array_column($stmt->fetchAll(), 'option_id');
}

$pageTitle = $poll['title'];
$reactionMap = ['fire'=>'Panas','heart'=>'Suka','thumbs-up'=>'Setuju','party'=>'Wow','thinking'=>'Hmm'];
$reactionIcons = ['fire'=>'flame','heart'=>'heart','thumbs-up'=>'thumbs-up','party'=>'party-popper','thinking'=>'help-circle'];
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="max-w-2xl mx-auto px-4 py-10">
    <!-- Header -->
    <div class="fade-in mb-8">
        <div class="flex items-start justify-between gap-4 mb-4">
            <div class="flex flex-wrap items-center gap-2">
                <span class="badge <?= $isClosed ? 'badge-closed' : ($poll['status'] === 'active' ? 'badge-active' : 'badge-draft') ?>">
                    <?= $isClosed ? 'Selesai' : ($poll['status'] === 'active' ? 'Aktif' : 'Draft') ?>
                </span>
                <?php
                $typeLabels = ['single'=>'Pilihan Tunggal','multiple'=>'Multi Pilihan','rating'=>'Rating'];
                $typeIcons = ['single'=>'circle-dot','multiple'=>'list-checks','rating'=>'star'];
                ?>
                <span class="text-xs flex items-center gap-1" style="color:var(--text-muted);">
                    <i data-lucide="<?= $typeIcons[$poll['type']] ?>" class="w-3.5 h-3.5"></i>
                    <?= $typeLabels[$poll['type']] ?>
                </span>
            </div>
            <div class="flex items-center gap-2">
                <a hidden href="manage.php?uuid=<?= $poll['uuid'] ?>" class="btn-outline p-2 rounded-lg" title="Kelola Polling">
                    <i data-lucide="settings-2" class="w-4 h-4"></i>
                </a>
                <button onclick="shareModal()" class="btn-outline p-2 rounded-lg" title="Bagikan">
                    <i data-lucide="share-2" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        <h1 class="text-3xl font-black mb-3" style="font-family:'Syne',sans-serif;"><?= htmlspecialchars($poll['title']) ?></h1>
        <?php if ($poll['description']): ?>
        <p class="text-base mb-4" style="color:var(--text-muted);"><?= nl2br(htmlspecialchars($poll['description'])) ?></p>
        <?php endif; ?>

        <!-- Meta info -->
        <div class="flex flex-wrap items-center gap-4 text-sm" style="color:var(--text-muted);">
            <span class="flex items-center gap-1.5">
                <i data-lucide="users" class="w-4 h-4"></i>
                <strong class="text-white"><?= $totalVotes ?></strong> pemilih
            </span>
            <?php if ($poll['end_at']): ?>
            <span class="flex items-center gap-1.5">
                <i data-lucide="clock" class="w-4 h-4"></i>
                <?php if ($isExpired): ?>
                <span class="text-red-400">Berakhir <?= date('d M Y H:i', strtotime($poll['end_at'])) ?></span>
                <?php else: ?>
                Berakhir <?= date('d M Y H:i', strtotime($poll['end_at'])) ?>
                <?php endif; ?>
            </span>
            <?php endif; ?>
            <span class="flex items-center gap-1.5">
                <i data-lucide="calendar" class="w-4 h-4"></i>
                <?= date('d M Y', strtotime($poll['created_at'])) ?>
            </span>
        </div>
    </div>

    <?php if ($voteError): ?>
    <div class="glass rounded-xl p-4 mb-6 flex items-center gap-3 fade-in" style="border-color:rgba(239,68,68,0.3);background:rgba(239,68,68,0.05);">
        <i data-lucide="alert-circle" class="w-5 h-5 text-red-400 shrink-0"></i>
        <p class="text-sm text-red-300"><?= htmlspecialchars($voteError) ?></p>
    </div>
    <?php endif; ?>

    <?php if ($voteSuccess): ?>
    <div class="glass rounded-xl p-4 mb-6 flex items-center gap-3 fade-in" style="border-color:rgba(34,197,94,0.3);background:rgba(34,197,94,0.05);">
        <i data-lucide="check-circle-2" class="w-5 h-5 text-green-400 shrink-0"></i>
        <p class="text-sm text-green-300">Suara Anda berhasil dicatat!</p>
    </div>
    <?php endif; ?>

    <!-- Voting Form or Results -->
    <div class="glass rounded-3xl p-6 mb-6 fade-in">
        <?php if (!$hasVoted && !$isClosed): ?>
        <!-- VOTING FORM -->
        <form method="POST" id="vote-form" class="space-y-3">
            <input type="hidden" name="vote" value="1">
            
            <?php if ($poll['type'] === 'rating'): ?>
            <!-- Rating UI -->
            <p class="text-sm font-medium mb-4" style="color:var(--text-muted);">Pilih opsi dan beri nilai:</p>
            <?php foreach ($options as $opt): ?>
            <div class="option-card rounded-xl p-4 flex items-center gap-4">
                <input type="radio" name="option[]" value="<?= $opt['id'] ?>" id="opt<?= $opt['id'] ?>" class="hidden peer" required>
                <label for="opt<?= $opt['id'] ?>" class="flex-1 cursor-pointer flex items-center gap-3">
                    <div class="w-4 h-4 rounded-full border-2 border-indigo-500/50 peer-checked:bg-indigo-500 flex items-center justify-center shrink-0" style="transition:all 0.2s;"></div>
                    <span class="font-medium"><?= htmlspecialchars($opt['option_text']) ?></span>
                </label>
            </div>
            <?php endforeach; ?>
            <div class="mt-4">
                <p class="text-sm font-medium mb-2">Nilai (1-5):</p>
                <div class="flex gap-2" id="star-rating">
                    <?php for ($i=1;$i<=5;$i++): ?>
                    <button type="button" onclick="setRating(<?= $i ?>)" class="star-btn w-10 h-10 rounded-xl flex items-center justify-center transition-all" style="background:rgba(255,255,255,0.05);color:var(--text-muted);" data-val="<?= $i ?>">
                        <i data-lucide="star" class="w-5 h-5"></i>
                    </button>
                    <?php endfor; ?>
                </div>
                <input type="hidden" name="rating" id="rating-input" value="0">
            </div>

            <?php else: ?>
            <!-- Single / Multiple -->
            <p class="text-sm font-medium mb-4" style="color:var(--text-muted);">
                <?= $poll['type'] === 'multiple' ? 'Pilih satu atau lebih jawaban:' : 'Pilih satu jawaban:' ?>
            </p>
            <?php foreach ($options as $opt): ?>
            <?php $inputType = $poll['type'] === 'multiple' ? 'checkbox' : 'radio'; ?>
            <label class="option-card rounded-xl p-4 flex items-center gap-4 cursor-pointer" onclick="this.classList.toggle('selected', this.querySelector('input').checked)">
                <input type="<?= $inputType ?>" name="option[]" value="<?= $opt['id'] ?>" 
                       class="option-input" style="accent-color:#6366f1;" 
                       onchange="updateSelection()">
                <?php if ($opt['color']): ?>
                <div class="w-3 h-3 rounded-full shrink-0" style="background:<?= htmlspecialchars($opt['color']) ?>;"></div>
                <?php endif; ?>
                <span class="flex-1 font-medium"><?= htmlspecialchars($opt['option_text']) ?></span>
            </label>
            <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($poll['allow_comment']): ?>
            <div class="mt-4 pt-4 border-t border-indigo-500/10">
                <label class="block text-sm font-medium mb-2">Komentar <span style="color:var(--text-muted);">(opsional)</span></label>
                <textarea name="comment" rows="2" placeholder="Sampaikan pendapat Anda..."
                          class="input-field w-full px-4 py-3 rounded-xl text-sm resize-none"></textarea>
            </div>
            <?php endif; ?>

            <button type="submit" class="btn-primary w-full py-3.5 rounded-xl flex items-center justify-center gap-2 mt-4">
                <i data-lucide="check" class="w-4 h-4"></i>
                Kirim Suara
            </button>
        </form>

        <?php elseif ($poll['show_results'] === 'never' && !$isClosed): ?>
        <div class="text-center py-8">
            <i data-lucide="eye-off" class="w-12 h-12 mx-auto mb-4 text-indigo-400/50"></i>
            <h3 class="font-bold mb-1">Suara Tersimpan</h3>
            <p class="text-sm" style="color:var(--text-muted);">Pembuat polling menyembunyikan hasil sementara.</p>
        </div>

        <?php elseif ($showResults): ?>
        <!-- RESULTS -->
        <div>
            <div class="flex items-center justify-between mb-6">
                <h2 class="font-black text-lg" style="font-family:'Syne',sans-serif;">Hasil Voting</h2>
                <?php if ($hasVoted && !$isClosed): ?>
                <span class="badge badge-active">Anda sudah memilih</span>
                <?php endif; ?>
            </div>
            
            <?php
            $maxVotes = max(array_column($voteData, 'votes') ?: [0]);
            foreach ($voteData as $vd):
                $pct = $totalVotes > 0 ? round(($vd['votes'] / $totalVotes) * 100) : 0;
                $isUserVote = in_array($vd['id'], $userVotedOptions);
                $barColor = $vd['color'] ?? '#6366f1';
            ?>
            <div class="mb-4">
                <div class="flex items-center justify-between mb-1.5">
                    <div class="flex items-center gap-2 text-sm font-medium">
                        <?php if ($isUserVote): ?>
                        <i data-lucide="check-circle" class="w-4 h-4 text-green-400 shrink-0"></i>
                        <?php elseif ($vd['color']): ?>
                        <div class="w-3 h-3 rounded-full shrink-0" style="background:<?= $vd['color'] ?>"></div>
                        <?php endif; ?>
                        <span><?= htmlspecialchars($vd['option_text']) ?></span>
                    </div>
                    <div class="text-sm font-bold" style="color:var(--text-muted);">
                        <span style="color:<?= $barColor ?>;"><?= $pct ?>%</span>
                        <span class="text-xs ml-1">(<?= $vd['votes'] ?>)</span>
                    </div>
                </div>
                <div class="h-2.5 rounded-full overflow-hidden" style="background:rgba(255,255,255,0.06);">
                    <div class="h-full rounded-full transition-all duration-1000" 
                         style="width:<?= $pct ?>%;background:<?= $barColor ?>;"></div>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if ($poll['type'] === 'rating'): ?>
            <?php
            $db = getDB();
            $avgStmt = $db->prepare('SELECT AVG(rating) FROM votes WHERE poll_id = ? AND rating IS NOT NULL');
            $avgStmt->execute([$poll['id']]);
            $avgRating = round($avgStmt->fetchColumn(), 1);
            ?>
            <div class="glass rounded-xl p-4 mt-4 flex items-center gap-4">
                <div class="text-4xl font-black" style="font-family:'Syne',sans-serif;color:#f59e0b;"><?= $avgRating ?></div>
                <div>
                    <div class="flex gap-1 mb-1">
                        <?php for($i=1;$i<=5;$i++): ?>
                        <i data-lucide="star" class="w-4 h-4 <?= $i <= round($avgRating) ? 'text-amber-400' : '' ?>" style="<?= $i > round($avgRating) ? 'color:rgba(255,255,255,0.15)' : '' ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <div class="text-xs" style="color:var(--text-muted);">Rata-rata dari <?= $totalVotes ?> pemilih</div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Reactions -->
    <div class="glass rounded-2xl p-5 mb-6 fade-in" id="reactions-box">
        <p class="text-xs font-semibold uppercase tracking-wider mb-3" style="color:var(--text-muted);">Reaksi</p>
        <div class="flex flex-wrap gap-2" id="reactions-container">
            <?php foreach ($reactionIcons as $key => $icon): ?>
            <form method="POST" class="reaction-form" data-reaction="<?= $key ?>">
                <input type="hidden" name="reaction" value="<?= $key ?>">
                <input type="hidden" name="ajax" value="1">
                <button type="button" onclick="sendReaction('<?= $key ?>')"
                        class="flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm transition-all <?= $userReaction === $key ? 'bg-indigo-500/30 border border-indigo-500/60' : 'bg-white/5 border border-white/10 hover:border-indigo-500/40' ?>"
                        id="react-<?= $key ?>">
                    <i data-lucide="<?= $icon ?>" class="w-4 h-4 <?= $userReaction === $key ? 'text-indigo-300' : '' ?>"></i>
                    <span class="font-semibold" id="react-count-<?= $key ?>"><?= $reactionCounts[$key] ?? 0 ?></span>
                </button>
            </form>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Comments -->
    <?php if ($poll['allow_comment'] && !empty($comments)): ?>
    <div class="glass rounded-2xl p-5 mb-6 fade-in">
        <div class="flex items-center gap-2 mb-4">
            <i data-lucide="message-circle" class="w-5 h-5 text-indigo-400"></i>
            <h3 class="font-bold" style="font-family:'Syne',sans-serif;">Komentar (<?= count($comments) ?>)</h3>
        </div>
        <div class="space-y-3">
            <?php foreach ($comments as $c): ?>
            <div class="glass rounded-xl p-4">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-6 h-6 rounded-full bg-indigo-500/30 flex items-center justify-center">
                        <i data-lucide="user" class="w-3 h-3 text-indigo-300"></i>
                    </div>
                    <span class="text-xs font-medium text-indigo-300"><?= htmlspecialchars($c['option_text']) ?></span>
                    <span class="text-xs ml-auto" style="color:var(--text-muted);"><?= date('d M H:i', strtotime($c['created_at'])) ?></span>
                </div>
                <p class="text-sm" style="color:var(--text-muted);"><?= nl2br(htmlspecialchars($c['comment'])) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Share Info -->
    <div class="glass rounded-2xl p-5 fade-in">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider mb-1" style="color:var(--text-muted);">Bagikan Polling Ini</p>
                <code class="text-xs text-indigo-300" id="share-url"><?= 'http://' . $_SERVER['HTTP_HOST'] . '/poll.php?uuid=' . $poll['uuid'] ?></code>
            </div>
            <button onclick="copyShareUrl()" class="btn-outline px-3 py-2 rounded-lg text-xs flex items-center gap-1.5 shrink-0">
                <i data-lucide="copy" class="w-3.5 h-3.5"></i> Salin
            </button>
        </div>
        <div class="mt-3 pt-3 border-t border-indigo-500/10 flex items-center gap-2">
            <span class="text-xs" style="color:var(--text-muted);">Kode Akses:</span>
            <span class="font-black text-amber-400 tracking-widest text-sm" style="font-family:'Syne',sans-serif;" id="share-code"><?= $poll['access_code'] ?></span>
            <button onclick="copyCode()" class="text-xs text-indigo-400 hover:text-indigo-300 ml-auto flex items-center gap-1">
                <i data-lucide="copy" class="w-3.5 h-3.5"></i> Salin
            </button>
        </div>
    </div>
</div>

<!-- Share Modal -->
<div id="share-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(0,0,0,0.6);backdrop-filter:blur(8px);">
    <div class="glass rounded-3xl p-8 w-full max-w-sm">
        <div class="flex items-center justify-between mb-6">
            <h3 class="font-black text-xl" style="font-family:'Syne',sans-serif;">Bagikan Polling</h3>
            <button onclick="document.getElementById('share-modal').classList.add('hidden')" class="btn-outline p-2 rounded-lg">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <div class="space-y-4">
            <div class="glass rounded-xl p-4">
                <div class="text-xs font-semibold uppercase tracking-wider mb-2" style="color:var(--text-muted);">URL Polling</div>
                <code class="text-xs text-indigo-300 break-all"><?= 'http://' . $_SERVER['HTTP_HOST'] . '/poll.php?uuid=' . $poll['uuid'] ?></code>
            </div>
            <div class="glass rounded-xl p-4">
                <div class="text-xs font-semibold uppercase tracking-wider mb-2" style="color:var(--text-muted);">Kode Akses</div>
                <div class="text-2xl font-black tracking-widest text-amber-400" style="font-family:'Syne',sans-serif;"><?= $poll['access_code'] ?></div>
            </div>
            <button onclick="copyShareUrl();document.getElementById('share-modal').classList.add('hidden')" class="btn-primary w-full py-3 rounded-xl flex items-center justify-center gap-2">
                <i data-lucide="copy" class="w-4 h-4"></i> Salin URL
            </button>
        </div>
    </div>
</div>

<script>
function setRating(val) {
    document.getElementById('rating-input').value = val;
    document.querySelectorAll('.star-btn').forEach(btn => {
        const v = parseInt(btn.dataset.val);
        if (v <= val) {
            btn.style.background = 'rgba(245,158,11,0.2)';
            btn.style.color = '#f59e0b';
        } else {
            btn.style.background = 'rgba(255,255,255,0.05)';
            btn.style.color = 'var(--text-muted)';
        }
    });
}

function updateSelection() {
    document.querySelectorAll('.option-card').forEach(card => {
        const input = card.querySelector('input');
        if (input) card.classList.toggle('selected', input.checked);
    });
}

function shareModal() {
    document.getElementById('share-modal').classList.remove('hidden');
}

function copyShareUrl() {
    navigator.clipboard.writeText(document.getElementById('share-url').textContent);
    showToast('URL disalin');
}
function copyCode() {
    navigator.clipboard.writeText(document.getElementById('share-code').textContent);
    showToast('Kode disalin');
}

function showToast(msg) {
    const t = document.createElement('div');
    t.className = 'fixed bottom-6 right-6 glass rounded-xl px-5 py-3 text-sm font-medium z-50 fade-in flex items-center gap-2';
    t.innerHTML = `<i data-lucide="check-circle-2" class="w-4 h-4 text-green-400"></i> ${msg}`;
    document.body.appendChild(t);
    lucide.createIcons();
    setTimeout(() => t.remove(), 2500);
}

async function sendReaction(reaction) {
    const formData = new FormData();
    formData.append('reaction', reaction);
    formData.append('ajax', '1');
    const resp = await fetch('', { method:'POST', body: formData });
    const data = await resp.json();
    // Update counts
    Object.keys(data.counts).forEach(key => {
        const el = document.getElementById('react-count-' + key);
        if (el) el.textContent = data.counts[key] || 0;
    });
    // Update active state
    document.querySelectorAll('[id^="react-"]').forEach(btn => {
        const key = btn.id.replace('react-', '');
        if (data.user === key) {
            btn.className = btn.className.replace('bg-white/5 border-white/10', 'bg-indigo-500/30 border-indigo-500/60');
        } else {
            btn.className = btn.className.replace('bg-indigo-500/30 border-indigo-500/60', 'bg-white/5 border-white/10');
        }
    });
}

// Auto-reload results every 15s if poll is active
<?php if ($poll['status'] === 'active' && !$isClosed && $showResults): ?>
setInterval(() => location.reload(), 15000);
<?php endif; ?>
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
