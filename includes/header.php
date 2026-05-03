<?php
$pageTitle = $pageTitle ?? 'VoteSphere';
$pageDesc = $pageDesc ?? 'Platform polling & voting modern';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — VoteSphere</title>
    <meta name="description" content="<?= htmlspecialchars($pageDesc) ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,400&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6366f1;
            --primary-light: #818cf8;
            --accent: #f59e0b;
            --surface: #0f0f1a;
            --surface-2: #1a1a2e;
            --surface-3: #16213e;
            --border: rgba(99,102,241,0.2);
            --text: #e2e8f0;
            --text-muted: #94a3b8;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--surface);
            color: var(--text);
            min-height: 100vh;
        }
        h1,h2,h3,h4,h5 { font-family: 'Syne', sans-serif; }
        .gradient-text {
            background: linear-gradient(135deg, #818cf8, #f59e0b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .glass {
            background: rgba(255,255,255,0.04);
            backdrop-filter: blur(12px);
            border: 1px solid var(--border);
        }
        .btn-primary {
            background: linear-gradient(135deg, #6366f1, #818cf8);
            color: white;
            font-family: 'Syne', sans-serif;
            font-weight: 600;
            transition: all 0.2s;
        }
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 25px rgba(99,102,241,0.4);
        }
        .btn-outline {
            border: 1px solid var(--border);
            color: var(--text-muted);
            font-family: 'Syne', sans-serif;
            transition: all 0.2s;
        }
        .btn-outline:hover {
            border-color: var(--primary-light);
            color: var(--primary-light);
        }
        .input-field {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(99,102,241,0.25);
            color: var(--text);
            transition: border-color 0.2s;
        }
        .input-field:focus {
            outline: none;
            border-color: var(--primary-light);
            box-shadow: 0 0 0 3px rgba(99,102,241,0.15);
        }
        .input-field::placeholder { color: var(--text-muted); }
        .vote-bar {
            background: linear-gradient(90deg, #6366f1, #818cf8);
            border-radius: 4px;
            transition: width 1s ease;
        }
        .option-card {
            border: 1px solid rgba(99,102,241,0.2);
            background: rgba(255,255,255,0.03);
            transition: all 0.2s;
            cursor: pointer;
        }
        .option-card:hover {
            border-color: var(--primary-light);
            background: rgba(99,102,241,0.08);
            transform: translateX(4px);
        }
        .option-card.selected {
            border-color: var(--primary);
            background: rgba(99,102,241,0.15);
        }
        .badge {
            font-family: 'Syne', sans-serif;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            padding: 3px 10px;
            border-radius: 99px;
        }
        .badge-active { background: rgba(34,197,94,0.15); color: #4ade80; border: 1px solid rgba(34,197,94,0.3); }
        .badge-closed { background: rgba(239,68,68,0.15); color: #f87171; border: 1px solid rgba(239,68,68,0.3); }
        .badge-draft { background: rgba(251,191,36,0.15); color: #fbbf24; border: 1px solid rgba(251,191,36,0.3); }
        .noise {
            position: fixed; inset: 0; pointer-events: none; z-index: 0;
            opacity: 0.03;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
        }
        .glow-orb {
            position: fixed; border-radius: 50%; pointer-events: none; filter: blur(80px); opacity: 0.12; z-index: 0;
        }
        @keyframes fadeIn { from { opacity:0; transform:translateY(16px); } to { opacity:1; transform:translateY(0); } }
        .fade-in { animation: fadeIn 0.5s ease forwards; }
        @keyframes pulse-ring {
            0% { transform: scale(1); opacity: 0.4; }
            100% { transform: scale(1.5); opacity: 0; }
        }
        .live-dot::after {
            content: '';
            position: absolute;
            inset: -3px;
            border-radius: 50%;
            border: 2px solid #4ade80;
            animation: pulse-ring 1.5s infinite;
        }
        .live-dot { position: relative; display: inline-block; }
    </style>
</head>
<body>
<div class="noise"></div>
<div class="glow-orb" style="width:500px;height:500px;top:-200px;left:-100px;background:#6366f1;"></div>
<div class="glow-orb" style="width:400px;height:400px;bottom:-150px;right:-100px;background:#f59e0b;"></div>

<nav class="relative z-10 border-b border-indigo-500/10 bg-black/20 backdrop-blur-xl">
    <div class="max-w-6xl mx-auto px-4 py-4 flex items-center justify-between">
        <a href="/" class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-indigo-500 flex items-center justify-center">
                <i data-lucide="bar-chart-3" class="w-4 h-4 text-white"></i>
            </div>
            <span class="font-bold text-lg" style="font-family:'Syne',sans-serif;">VoteSphere</span>
        </a>
        <div class="flex items-center gap-3">
            <a href="/create.php" class="btn-primary px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i data-lucide="plus" class="w-4 h-4"></i>
                Buat Polling
            </a>
        </div>
    </div>
</nav>
<main class="relative z-10">
