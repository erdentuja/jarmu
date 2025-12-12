<?php
/**
 * Járművásárlás.hu - Konfiguráció
 * ================================
 * Állítsd be az adatbázis és email beállításokat!
 */

// Hibajelentés (élesben kapcsold ki!)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Időzóna
date_default_timezone_set('Europe/Budapest');

// Adatbázis beállítások
define('DB_HOST', 'localhost');
define('DB_NAME', 'jarmuvasarlas2');
define('DB_USER', 'jarmuvasarlas2');
define('DB_PASS', '680817-Aa');
define('DB_CHARSET', 'utf8mb4');

// Email beállítások
define('ADMIN_EMAIL', 'info@jarmuvasarlas.hu');
define('ADMIN_NAME', 'Járművásárlás.hu');
define('SMTP_HOST', ''); // Ha üres, PHP mail()-t használ
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');

// Feltöltés beállítások
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_URL', '/uploads/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('MAX_FILES', 5);

// Biztonság
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'admin123'); // VÁLTOZTASD MEG!
define('SESSION_NAME', 'jv_admin_session');

// Alap URL (állítsd be a saját domainedre)
define('BASE_URL', 'http://localhost/jarmuvasarlas');

/**
 * Adatbázis kapcsolat
 */
function getDB() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die("Adatbázis hiba: " . $e->getMessage());
        }
    }
    
    return $pdo;
}

/**
 * Adatbázis telepítése
 */
function installDatabase() {
    $pdo = getDB();
    
    $sql = "
    CREATE TABLE IF NOT EXISTS `ajanlatok` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `nev` VARCHAR(255) NOT NULL,
        `email` VARCHAR(255) NOT NULL,
        `telefon` VARCHAR(50) NOT NULL,
        `telepules` VARCHAR(255) NOT NULL,
        `gyartmany` VARCHAR(255) NOT NULL,
        `tipus` VARCHAR(255) NOT NULL,
        `evjarat` INT NOT NULL,
        `iranyar` VARCHAR(100) DEFAULT NULL,
        `allapot` VARCHAR(100) DEFAULT NULL,
        `megjegyzes` TEXT DEFAULT NULL,
        `kepek` TEXT DEFAULT NULL,
        `statusz` ENUM('uj', 'feldolgozas_alatt', 'ajanlat_elkuldve', 'lezart', 'elutasitva') DEFAULT 'uj',
        `admin_megjegyzes` TEXT DEFAULT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_statusz` (`statusz`),
        INDEX `idx_created` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;
    ";
    
    $pdo->exec($sql);
    
    return true;
}

/**
 * Email küldés
 */
function sendEmail($to, $subject, $htmlBody, $textBody = '') {
    if (empty($textBody)) {
        $textBody = strip_tags($htmlBody);
    }
    
    $boundary = md5(time());
    
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        'From: ' . ADMIN_NAME . ' <' . ADMIN_EMAIL . '>',
        'Reply-To: ' . ADMIN_EMAIL,
        'X-Mailer: PHP/' . phpversion()
    ];
    
    $body = "--{$boundary}\r\n";
    $body .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
    $body .= $textBody . "\r\n\r\n";
    $body .= "--{$boundary}\r\n";
    $body .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
    $body .= $htmlBody . "\r\n\r\n";
    $body .= "--{$boundary}--";
    
    return mail($to, $subject, $body, implode("\r\n", $headers));
}

/**
 * Admin értesítő email
 */
function sendAdminNotification($ajanlatId, $data) {
    $subject = "🚗 Új ajánlatkérés #{$ajanlatId} - {$data['gyartmany']} {$data['tipus']}";
    
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #2563eb, #3b82f6); color: white; padding: 30px; border-radius: 12px 12px 0 0; }
            .content { background: #f8fafc; padding: 30px; border: 1px solid #e2e8f0; }
            .footer { background: #1e293b; color: #94a3b8; padding: 20px; border-radius: 0 0 12px 12px; text-align: center; }
            .field { margin-bottom: 15px; }
            .label { font-weight: bold; color: #64748b; font-size: 12px; text-transform: uppercase; }
            .value { font-size: 16px; color: #1e293b; }
            .car-info { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #2563eb; }
            .btn { display: inline-block; background: #2563eb; color: white; padding: 12px 24px; border-radius: 50px; text-decoration: none; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1 style="margin:0;">🚗 Új ajánlatkérés</h1>
                <p style="margin:10px 0 0;opacity:0.9;">Azonosító: #' . $ajanlatId . '</p>
            </div>
            <div class="content">
                <div class="car-info">
                    <h2 style="margin:0 0 10px;color:#2563eb;">' . htmlspecialchars($data['gyartmany']) . ' ' . htmlspecialchars($data['tipus']) . '</h2>
                    <p style="margin:0;color:#64748b;">Évjárat: ' . htmlspecialchars($data['evjarat']) . ' | Irányár: ' . (empty($data['iranyar']) ? 'Nincs megadva' : htmlspecialchars($data['iranyar']) . ' Ft') . '</p>
                </div>
                
                <div class="field">
                    <div class="label">Ügyfél neve</div>
                    <div class="value">' . htmlspecialchars($data['nev']) . '</div>
                </div>
                
                <div class="field">
                    <div class="label">Email</div>
                    <div class="value"><a href="mailto:' . htmlspecialchars($data['email']) . '">' . htmlspecialchars($data['email']) . '</a></div>
                </div>
                
                <div class="field">
                    <div class="label">Telefon</div>
                    <div class="value"><a href="tel:' . htmlspecialchars($data['telefon']) . '">' . htmlspecialchars($data['telefon']) . '</a></div>
                </div>
                
                <div class="field">
                    <div class="label">Település</div>
                    <div class="value">' . htmlspecialchars($data['telepules']) . '</div>
                </div>
                
                ' . (!empty($data['allapot']) ? '<div class="field"><div class="label">Állapot</div><div class="value">' . htmlspecialchars($data['allapot']) . '</div></div>' : '') . '
                
                <p style="text-align:center;margin-top:30px;">
                    <a href="' . BASE_URL . '/admin/" class="btn">Megtekintés az admin felületen</a>
                </p>
            </div>
            <div class="footer">
                <p style="margin:0;">Járművásárlás.hu - Admin értesítés</p>
            </div>
        </div>
    </body>
    </html>';
    
    return sendEmail(ADMIN_EMAIL, $subject, $html);
}

/**
 * Biztonságos fájlfeltöltés
 */
function uploadFile($file) {
    // Ellenőrzések
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Feltöltési hiba'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'error' => 'A fájl túl nagy (max ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB)'];
    }
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS)) {
        return ['success' => false, 'error' => 'Nem engedélyezett fájltípus'];
    }
    
    // MIME type ellenőrzés
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($mimeType, $allowedMimes)) {
        return ['success' => false, 'error' => 'Érvénytelen képfájl'];
    }
    
    // Egyedi fájlnév generálás
    $newName = uniqid('img_') . '_' . time() . '.' . $ext;
    $targetPath = UPLOAD_DIR . $newName;
    
    // Feltöltés mappa létrehozása
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return [
            'success' => true,
            'filename' => $newName,
            'path' => $targetPath,
            'url' => UPLOAD_URL . $newName
        ];
    }
    
    return ['success' => false, 'error' => 'Nem sikerült menteni a fájlt'];
}

/**
 * Segédfüggvények
 */
function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function formatDate($date) {
    return date('Y.m.d. H:i', strtotime($date));
}

function getStatusLabel($status) {
    $labels = [
        'uj' => ['label' => 'Új', 'color' => '#2563eb', 'bg' => '#dbeafe'],
        'feldolgozas_alatt' => ['label' => 'Feldolgozás alatt', 'color' => '#d97706', 'bg' => '#fef3c7'],
        'ajanlat_elkuldve' => ['label' => 'Ajánlat elküldve', 'color' => '#7c3aed', 'bg' => '#ede9fe'],
        'lezart' => ['label' => 'Lezárt', 'color' => '#059669', 'bg' => '#d1fae5'],
        'elutasitva' => ['label' => 'Elutasítva', 'color' => '#dc2626', 'bg' => '#fee2e2'],
    ];
    return $labels[$status] ?? $labels['uj'];
}
