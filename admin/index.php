<?php
/**
 * Járművásárlás.hu - Admin Panel
 */

session_start();
require_once '../config.php';

$error = '';
$loggedIn = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'login') {
        if ($_POST['username'] === ADMIN_USER && $_POST['password'] === ADMIN_PASS) {
            $_SESSION['admin_logged_in'] = true;
            $loggedIn = true;
        } else {
            $error = 'Hibás felhasználónév vagy jelszó!';
        }
    }
    
    if ($_POST['action'] === 'logout') {
        session_destroy();
        header('Location: index.php');
        exit;
    }
    
    if ($_POST['action'] === 'update_status' && $loggedIn) {
        $id = (int) $_POST['id'];
        $status = $_POST['status'];
        $note = sanitize($_POST['admin_note'] ?? '');
        
        $pdo = getDB();
        $stmt = $pdo->prepare("UPDATE ajanlatok SET statusz = ?, admin_megjegyzes = ? WHERE id = ?");
        $stmt->execute([$status, $note, $id]);
        
        header('Location: index.php?updated=' . $id);
        exit;
    }
    
    if ($_POST['action'] === 'delete' && $loggedIn) {
        $id = (int) $_POST['id'];
        $pdo = getDB();
        
        $stmt = $pdo->prepare("SELECT kepek FROM ajanlatok WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        
        if ($row && $row['kepek']) {
            $images = json_decode($row['kepek'], true);
            foreach ($images as $img) {
                $path = UPLOAD_DIR . $img;
                if (file_exists($path)) unlink($path);
            }
        }
        
        $stmt = $pdo->prepare("DELETE FROM ajanlatok WHERE id = ?");
        $stmt->execute([$id]);
        
        header('Location: index.php?deleted=1');
        exit;
    }
}

installDatabase();

$ajanlatok = [];
$stats = ['uj' => 0, 'feldolgozas_alatt' => 0, 'ajanlat_elkuldve' => 0, 'lezart' => 0, 'elutasitva' => 0];

if ($loggedIn) {
    $pdo = getDB();
    $filter = $_GET['filter'] ?? 'all';
    $search = $_GET['search'] ?? '';
    
    $sql = "SELECT * FROM ajanlatok";
    $params = [];
    $conditions = [];
    
    if ($filter !== 'all') {
        $conditions[] = "statusz = ?";
        $params[] = $filter;
    }
    
    if (!empty($search)) {
        $conditions[] = "(nev LIKE ? OR gyartmany LIKE ? OR tipus LIKE ? OR telefon LIKE ? OR email LIKE ?)";
        $searchTerm = "%{$search}%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    }
    
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }
    
    $sql .= " ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $ajanlatok = $stmt->fetchAll();
    
    $stmt = $pdo->query("SELECT statusz, COUNT(*) as cnt FROM ajanlatok GROUP BY statusz");
    while ($row = $stmt->fetch()) {
        $stats[$row['statusz']] = $row['cnt'];
    }
}

$detail = null;
if ($loggedIn && isset($_GET['view'])) {
    $id = (int) $_GET['view'];
    $stmt = $pdo->prepare("SELECT * FROM ajanlatok WHERE id = ?");
    $stmt->execute([$id]);
    $detail = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Járművásárlás.hu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2563eb;
            --primary-light: #3b82f6;
            --accent: #10b981;
            --warning: #f59e0b;
            --error: #ef4444;
            --purple: #7c3aed;
            --bg: #f1f5f9;
            --bg-card: #ffffff;
            --sidebar: #0f172a;
            --text: #0f172a;
            --text-secondary: #475569;
            --text-muted: #94a3b8;
            --border: #e2e8f0;
            --radius: 16px;
            --radius-sm: 10px;
            --shadow: 0 1px 3px rgba(0,0,0,0.05);
            --shadow-lg: 0 10px 40px rgba(0,0,0,0.08);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; }
        
        .login-page { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 2rem; background: linear-gradient(135deg, #1e293b, #0f172a); }
        .login-card { background: var(--bg-card); border-radius: var(--radius); padding: 3rem; width: 100%; max-width: 420px; }
        .login-logo { text-align: center; margin-bottom: 2rem; }
        .login-logo-icon { width: 64px; height: 64px; background: linear-gradient(135deg, var(--primary), var(--primary-light)); border-radius: var(--radius-sm); display: inline-flex; align-items: center; justify-content: center; color: white; margin-bottom: 1rem; }
        .login-logo h1 { font-size: 1.5rem; }
        .login-logo p { color: var(--text-muted); font-size: 0.9rem; }
        .login-error { background: #fef2f2; color: var(--error); padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem; }
        
        .form-group { margin-bottom: 1.5rem; }
        .form-label { display: block; font-weight: 600; font-size: 0.9rem; margin-bottom: 0.5rem; }
        .form-input { width: 100%; padding: 1rem 1.25rem; border: 2px solid var(--border); border-radius: var(--radius-sm); font-family: inherit; font-size: 1rem; transition: all 0.2s; }
        .form-input:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 4px rgba(37,99,235,0.1); }
        
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 1rem 2rem; border-radius: 50px; font-family: inherit; font-weight: 700; font-size: 1rem; cursor: pointer; transition: all 0.2s; border: none; }
        .btn-primary { width: 100%; background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(37,99,235,0.3); }
        .btn-sm { padding: 0.5rem 1rem; font-size: 0.85rem; border-radius: 8px; }
        .btn-view { background: var(--primary); color: white; text-decoration: none; }
        .btn-success { background: var(--accent); color: white; }
        .btn-danger { background: var(--error); color: white; }
        
        .admin-layout { display: flex; min-height: 100vh; }
        .sidebar { width: 280px; background: var(--sidebar); color: white; padding: 2rem 0; position: fixed; top: 0; left: 0; bottom: 0; overflow-y: auto; }
        .sidebar-logo { display: flex; align-items: center; gap: 0.75rem; padding: 0 1.5rem 2rem; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 1.5rem; }
        .sidebar-logo-icon { width: 44px; height: 44px; background: var(--primary); border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; }
        .sidebar-logo span { font-weight: 800; font-size: 1.1rem; }
        .sidebar-menu { padding: 0 1rem; }
        .menu-label { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-muted); padding: 1rem 0.75rem 0.5rem; }
        .menu-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.875rem 1rem; border-radius: var(--radius-sm); color: rgba(255,255,255,0.7); text-decoration: none; font-weight: 500; transition: all 0.2s; margin-bottom: 0.25rem; }
        .menu-item:hover { background: #1e293b; color: white; }
        .menu-item.active { background: var(--primary); color: white; }
        .menu-item svg { width: 20px; height: 20px; }
        .menu-badge { margin-left: auto; background: rgba(255,255,255,0.15); padding: 0.25rem 0.625rem; border-radius: 50px; font-size: 0.75rem; font-weight: 700; }
        .sidebar-footer { position: absolute; bottom: 0; left: 0; right: 0; padding: 1.5rem; border-top: 1px solid rgba(255,255,255,0.1); }
        .logout-btn { width: 100%; padding: 0.75rem 1rem; background: rgba(255,255,255,0.1); border: none; border-radius: var(--radius-sm); color: rgba(255,255,255,0.8); font-family: inherit; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.5rem; }
        
        .main-content { flex: 1; margin-left: 280px; padding: 2rem; }
        .content-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .content-header h1 { font-size: 1.75rem; }
        .content-header p { color: var(--text-secondary); }
        .search-box { display: flex; align-items: center; gap: 0.75rem; background: var(--bg-card); border: 2px solid var(--border); border-radius: 50px; padding: 0.5rem 1rem; width: 300px; }
        .search-box svg { color: var(--text-muted); }
        .search-box input { flex: 1; border: none; background: none; font-family: inherit; font-size: 0.95rem; outline: none; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 1rem; margin-bottom: 2rem; }
        .stat-card { background: var(--bg-card); border-radius: var(--radius); padding: 1.5rem; display: flex; align-items: center; gap: 1rem; box-shadow: var(--shadow); transition: all 0.2s; text-decoration: none; color: inherit; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-lg); }
        .stat-card.active { border: 2px solid var(--primary); }
        .stat-icon { width: 48px; height: 48px; border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; }
        .stat-info h3 { font-size: 1.75rem; font-weight: 800; line-height: 1; }
        .stat-info p { font-size: 0.85rem; color: var(--text-secondary); }
        
        .cards-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(360px, 1fr)); gap: 1.5rem; }
        .ajanlat-card { background: var(--bg-card); border-radius: var(--radius); overflow: hidden; box-shadow: var(--shadow); transition: all 0.2s; }
        .ajanlat-card:hover { box-shadow: var(--shadow-lg); transform: translateY(-2px); }
        .card-header { padding: 1.5rem; display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 1px solid var(--border); }
        .card-car h3 { font-size: 1.25rem; margin-bottom: 0.25rem; }
        .card-car p { color: var(--text-secondary); font-size: 0.9rem; }
        .status-badge { padding: 0.375rem 0.875rem; border-radius: 50px; font-size: 0.8rem; font-weight: 700; }
        .card-body { padding: 1.5rem; }
        .card-info { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .info-item { display: flex; align-items: center; gap: 0.5rem; color: var(--text-secondary); font-size: 0.9rem; }
        .info-item svg { width: 18px; height: 18px; color: var(--text-muted); }
        .card-images { display: flex; gap: 0.5rem; margin-top: 1rem; }
        .card-thumb { width: 60px; height: 45px; border-radius: 6px; object-fit: cover; border: 2px solid var(--border); }
        .card-thumb-more { width: 60px; height: 45px; border-radius: 6px; background: var(--bg); display: flex; align-items: center; justify-content: center; font-weight: 700; color: var(--text-muted); font-size: 0.85rem; }
        .card-footer { padding: 1rem 1.5rem; background: var(--bg); display: flex; justify-content: space-between; align-items: center; }
        .card-date { font-size: 0.85rem; color: var(--text-muted); }
        
        .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); backdrop-filter: blur(4px); display: flex; align-items: center; justify-content: center; padding: 2rem; z-index: 1000; }
        .modal { background: var(--bg-card); border-radius: var(--radius); width: 100%; max-width: 700px; max-height: 90vh; overflow-y: auto; }
        .modal-header { padding: 1.5rem 2rem; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; background: var(--bg-card); z-index: 1; }
        .modal-header h2 { font-size: 1.25rem; }
        .modal-close { width: 36px; height: 36px; border-radius: 50%; border: none; background: var(--bg); cursor: pointer; display: flex; align-items: center; justify-content: center; text-decoration: none; color: var(--text); }
        .modal-body { padding: 2rem; }
        .detail-section { margin-bottom: 2rem; }
        .detail-section h3 { font-size: 0.85rem; font-weight: 700; text-transform: uppercase; color: var(--text-muted); margin-bottom: 1rem; }
        .detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .detail-item label { font-size: 0.8rem; color: var(--text-muted); display: block; margin-bottom: 0.25rem; }
        .detail-item span { font-weight: 600; }
        .detail-item a { color: var(--primary); }
        .detail-images { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 1rem; }
        .detail-img { aspect-ratio: 4/3; border-radius: var(--radius-sm); object-fit: cover; width: 100%; }
        .modal-footer { padding: 1.5rem 2rem; border-top: 1px solid var(--border); background: var(--bg); }
        .status-form select, .status-form textarea { width: 100%; margin-bottom: 1rem; }
        .form-actions { display: flex; gap: 1rem; }
        
        .empty-state { text-align: center; padding: 4rem 2rem; background: var(--bg-card); border-radius: var(--radius); }
        .empty-icon { width: 80px; height: 80px; background: var(--bg); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: var(--text-muted); }
        
        .toast { position: fixed; bottom: 2rem; right: 2rem; background: var(--accent); color: white; padding: 1rem 1.5rem; border-radius: var(--radius-sm); font-weight: 600; box-shadow: var(--shadow-lg); z-index: 1001; animation: slideIn 0.3s ease; }
        @keyframes slideIn { from { transform: translateY(100px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        
        @media (max-width: 1200px) { .stats-grid { grid-template-columns: repeat(3, 1fr); } }
        @media (max-width: 900px) { .sidebar { display: none; } .main-content { margin-left: 0; } .stats-grid { grid-template-columns: repeat(2, 1fr); } .cards-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<?php if (!$loggedIn): ?>
<div class="login-page">
    <div class="login-card">
        <div class="login-logo">
            <div class="login-logo-icon">
                <svg width="32" height="32" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M7 17m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0M17 17m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0M5 17H3v-6l2-5h9l4 5h1a2 2 0 0 1 2 2v4h-2m-4 0H9m-6-6h15m-6 0V6"/></svg>
            </div>
            <h1>Admin Panel</h1>
            <p>Járművásárlás.hu</p>
        </div>
        <?php if ($error): ?><div class="login-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="POST">
            <input type="hidden" name="action" value="login">
            <div class="form-group">
                <label class="form-label">Felhasználónév</label>
                <input type="text" name="username" class="form-input" required autofocus>
            </div>
            <div class="form-group">
                <label class="form-label">Jelszó</label>
                <input type="password" name="password" class="form-input" required>
            </div>
            <button type="submit" class="btn btn-primary">Bejelentkezés</button>
        </form>
    </div>
</div>

<?php else: ?>
<div class="admin-layout">
    <aside class="sidebar">
        <div class="sidebar-logo">
            <div class="sidebar-logo-icon">
                <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M7 17m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0M17 17m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0M5 17H3v-6l2-5h9l4 5h1a2 2 0 0 1 2 2v4h-2m-4 0H9m-6-6h15m-6 0V6"/></svg>
            </div>
            <span>járművásárlás.hu</span>
        </div>
        <nav class="sidebar-menu">
            <div class="menu-label">Ajánlatok</div>
            <a href="?filter=all" class="menu-item <?= ($_GET['filter'] ?? 'all') === 'all' ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                Összes <span class="menu-badge"><?= array_sum($stats) ?></span>
            </a>
            <a href="?filter=uj" class="menu-item <?= ($_GET['filter'] ?? '') === 'uj' ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                Új <span class="menu-badge"><?= $stats['uj'] ?></span>
            </a>
            <a href="?filter=feldolgozas_alatt" class="menu-item <?= ($_GET['filter'] ?? '') === 'feldolgozas_alatt' ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Feldolgozás alatt <span class="menu-badge"><?= $stats['feldolgozas_alatt'] ?></span>
            </a>
            <a href="?filter=lezart" class="menu-item <?= ($_GET['filter'] ?? '') === 'lezart' ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Lezárt <span class="menu-badge"><?= $stats['lezart'] ?></span>
            </a>
        </nav>
        <div class="sidebar-footer">
            <form method="POST">
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="logout-btn">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    Kijelentkezés
                </button>
            </form>
        </div>
    </aside>

    <main class="main-content">
        <div class="content-header">
            <div>
                <h1>Ajánlatkérések</h1>
                <p>Beérkezett autófelvásárlási ajánlatkérések kezelése</p>
            </div>
            <form method="GET" class="search-box">
                <?php if (isset($_GET['filter'])): ?><input type="hidden" name="filter" value="<?= htmlspecialchars($_GET['filter']) ?>"><?php endif; ?>
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" name="search" placeholder="Keresés..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
            </form>
        </div>

        <div class="stats-grid">
            <a href="?filter=uj" class="stat-card"><div class="stat-icon" style="background:#dbeafe;color:#2563eb;"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg></div><div class="stat-info"><h3><?= $stats['uj'] ?></h3><p>Új</p></div></a>
            <a href="?filter=feldolgozas_alatt" class="stat-card"><div class="stat-icon" style="background:#fef3c7;color:#d97706;"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div><div class="stat-info"><h3><?= $stats['feldolgozas_alatt'] ?></h3><p>Feldolgozás</p></div></a>
            <a href="?filter=ajanlat_elkuldve" class="stat-card"><div class="stat-icon" style="background:#ede9fe;color:#7c3aed;"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg></div><div class="stat-info"><h3><?= $stats['ajanlat_elkuldve'] ?></h3><p>Elküldve</p></div></a>
            <a href="?filter=lezart" class="stat-card"><div class="stat-icon" style="background:#d1fae5;color:#059669;"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div><div class="stat-info"><h3><?= $stats['lezart'] ?></h3><p>Lezárt</p></div></a>
            <a href="?filter=elutasitva" class="stat-card"><div class="stat-icon" style="background:#fee2e2;color:#dc2626;"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div><div class="stat-info"><h3><?= $stats['elutasitva'] ?></h3><p>Elutasított</p></div></a>
        </div>

        <?php if (empty($ajanlatok)): ?>
        <div class="empty-state">
            <div class="empty-icon"><svg width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg></div>
            <h3>Nincs ajánlatkérés</h3>
            <p>Ebben a kategóriában még nem érkezett ajánlatkérés.</p>
        </div>
        <?php else: ?>
        <div class="cards-grid">
            <?php foreach ($ajanlatok as $a): 
                $status = getStatusLabel($a['statusz']);
                $images = $a['kepek'] ? json_decode($a['kepek'], true) : [];
            ?>
            <div class="ajanlat-card">
                <div class="card-header">
                    <div class="card-car">
                        <h3><?= htmlspecialchars($a['gyartmany']) ?> <?= htmlspecialchars($a['tipus']) ?></h3>
                        <p><?= $a['evjarat'] ?> · <?= htmlspecialchars($a['telepules']) ?></p>
                    </div>
                    <span class="status-badge" style="background:<?= $status['bg'] ?>;color:<?= $status['color'] ?>;"><?= $status['label'] ?></span>
                </div>
                <div class="card-body">
                    <div class="card-info">
                        <div class="info-item"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg><?= htmlspecialchars($a['nev']) ?></div>
                        <div class="info-item"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg><?= htmlspecialchars($a['telefon']) ?></div>
                    </div>
                    <?php if (!empty($images)): ?>
                    <div class="card-images">
                        <?php foreach (array_slice($images, 0, 3) as $img): ?><img src="../uploads/<?= $img ?>" class="card-thumb"><?php endforeach; ?>
                        <?php if (count($images) > 3): ?><div class="card-thumb-more">+<?= count($images) - 3 ?></div><?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer">
                    <span class="card-date"><?= formatDate($a['created_at']) ?></span>
                    <a href="?view=<?= $a['id'] ?>" class="btn btn-sm btn-view">Részletek</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </main>
</div>

<?php if ($detail): 
    $status = getStatusLabel($detail['statusz']);
    $images = $detail['kepek'] ? json_decode($detail['kepek'], true) : [];
?>
<div class="modal-overlay" onclick="if(event.target===this) window.location.href='index.php'">
    <div class="modal">
        <div class="modal-header">
            <h2>#<?= $detail['id'] ?> - <?= htmlspecialchars($detail['gyartmany']) ?> <?= htmlspecialchars($detail['tipus']) ?></h2>
            <a href="index.php" class="modal-close"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 18L18 6M6 6l12 12"/></svg></a>
        </div>
        <div class="modal-body">
            <div class="detail-section">
                <h3>Ügyfél adatai</h3>
                <div class="detail-grid">
                    <div class="detail-item"><label>Név</label><span><?= htmlspecialchars($detail['nev']) ?></span></div>
                    <div class="detail-item"><label>Email</label><span><a href="mailto:<?= htmlspecialchars($detail['email']) ?>"><?= htmlspecialchars($detail['email']) ?></a></span></div>
                    <div class="detail-item"><label>Telefon</label><span><a href="tel:<?= htmlspecialchars($detail['telefon']) ?>"><?= htmlspecialchars($detail['telefon']) ?></a></span></div>
                    <div class="detail-item"><label>Település</label><span><?= htmlspecialchars($detail['telepules']) ?></span></div>
                </div>
            </div>
            <div class="detail-section">
                <h3>Jármű adatai</h3>
                <div class="detail-grid">
                    <div class="detail-item"><label>Gyártmány</label><span><?= htmlspecialchars($detail['gyartmany']) ?></span></div>
                    <div class="detail-item"><label>Típus</label><span><?= htmlspecialchars($detail['tipus']) ?></span></div>
                    <div class="detail-item"><label>Évjárat</label><span><?= $detail['evjarat'] ?></span></div>
                    <div class="detail-item"><label>Irányár</label><span><?= !empty($detail['iranyar']) ? htmlspecialchars($detail['iranyar']) . ' Ft' : '-' ?></span></div>
                </div>
                <?php if (!empty($detail['megjegyzes'])): ?>
                <div class="detail-item" style="margin-top:1rem;"><label>Megjegyzés</label><span><?= nl2br(htmlspecialchars($detail['megjegyzes'])) ?></span></div>
                <?php endif; ?>
            </div>
            <?php if (!empty($images)): ?>
            <div class="detail-section">
                <h3>Feltöltött képek</h3>
                <div class="detail-images">
                    <?php foreach ($images as $img): ?><a href="../uploads/<?= $img ?>" target="_blank"><img src="../uploads/<?= $img ?>" class="detail-img"></a><?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <div class="modal-footer">
            <form method="POST" class="status-form">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="id" value="<?= $detail['id'] ?>">
                <select name="status" class="form-input">
                    <option value="uj" <?= $detail['statusz']==='uj'?'selected':'' ?>>Új</option>
                    <option value="feldolgozas_alatt" <?= $detail['statusz']==='feldolgozas_alatt'?'selected':'' ?>>Feldolgozás alatt</option>
                    <option value="ajanlat_elkuldve" <?= $detail['statusz']==='ajanlat_elkuldve'?'selected':'' ?>>Ajánlat elküldve</option>
                    <option value="lezart" <?= $detail['statusz']==='lezart'?'selected':'' ?>>Lezárt</option>
                    <option value="elutasitva" <?= $detail['statusz']==='elutasitva'?'selected':'' ?>>Elutasítva</option>
                </select>
                <textarea name="admin_note" class="form-input" placeholder="Admin megjegyzés..."><?= htmlspecialchars($detail['admin_megjegyzes'] ?? '') ?></textarea>
                <div class="form-actions">
                    <button type="submit" class="btn btn-success">Mentés</button>
                    <button type="submit" name="action" value="delete" class="btn btn-danger" onclick="return confirm('Biztosan törli?')">Törlés</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (isset($_GET['updated'])): ?><div class="toast">✓ Frissítve!</div><script>setTimeout(()=>document.querySelector('.toast').remove(),3000);</script><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><div class="toast" style="background:#ef4444;">✓ Törölve!</div><script>setTimeout(()=>document.querySelector('.toast').remove(),3000);</script><?php endif; ?>
<?php endif; ?>

</body>
</html>