<?php $pageTitle = $pageTitle ?? 'Dawend Coffee'; $active = $active ?? ''; $notice = get_flash(); ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($pageTitle) ?> · Dawend Coffee</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/style.css"></head><body>
<div class="app-shell"><aside class="sidebar"><a class="brand" href="index.php"><span class="brand-mark">D</span><span><b>Dawend</b><small>COFFEE MANAGEMENT</small></span></a><div class="side-label">MENU UTAMA</div><nav><a class="nav-link <?= $active==='dashboard'?'active':'' ?>" href="index.php"><span>▦</span> Dashboard</a><a class="nav-link <?= $active==='orders'?'active':'' ?>" href="orders.php"><span>▤</span> Transaksi Pesanan</a><a class="nav-link <?= $active==='create'?'active':'' ?>" href="order_create.php">
    <span>＋</span> Buat Pesanan
</a>

<a class="nav-link <?= $active==='stock'?'active':'' ?>" href="stock.php">
    <span>▥</span> Manajemen Stok
</a>

<a class="nav-link <?= $active==='report'?'active':'' ?>" href="report.php">
    <span>▧</span> Laporan
</a>
</nav>
<div class="sidebar-bottom"><div class="branch-chip"><span class="live-dot"></span><span><b>Database PostgreSQL</b><small>DAWEND_COFFEE</small></span></div><small class="muted">Proyek Basis Data · Fase 4</small></div></aside><main class="main"><header class="topbar"><div><span class="eyebrow">SISTEM MANAJEMEN OPERASIONAL</span><h1><?= e($pageTitle) ?></h1></div><div class="top-right"><span class="today"><?= date('d M Y') ?></span><span class="avatar">DC</span></div></header><div class="content">
<?php if ($notice): ?><div class="alert <?= e($notice['type']) ?>"><?= e($notice['message']) ?></div><?php endif; ?>
