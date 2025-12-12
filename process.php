<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success'=>false,'error'=>'Method not allowed']);
    exit;
}

if (
    empty($_POST['csrf_token']) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    http_response_code(403);
    echo json_encode(['success'=>false,'error'=>'Invalid CSRF token']);
    exit;
}
unset($_SESSION['csrf_token']);

$required = ['nev','email','telefon','telepules','gyartmany','tipus','evjarat'];
$data = [];

foreach ($required as $f) {
    if (empty($_POST[$f])) {
        echo json_encode(['success'=>false,'error'=>"Missing field: $f"]);
        exit;
    }
    $data[$f] = trim($_POST[$f]);
}

if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success'=>false,'error'=>'Invalid email']);
    exit;
}

$data['evjarat'] = (int)$data['evjarat'];
$data['iranyar'] = trim($_POST['iranyar'] ?? '');
$data['allapot'] = trim($_POST['allapot'] ?? '');
$data['megjegyzes'] = trim($_POST['megjegyzes'] ?? '');

$allowed = [
    'image/jpeg'=>'jpg',
    'image/png'=>'png',
    'image/webp'=>'webp'
];

$files = [];
if (!empty($_FILES['kepek']['name'][0])) {
    if (count($_FILES['kepek']['name']) > MAX_FILES) {
        echo json_encode(['success'=>false,'error'=>'Too many files']);
        exit;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    foreach ($_FILES['kepek']['tmp_name'] as $i=>$tmp) {
        if ($_FILES['kepek']['error'][$i] !== UPLOAD_ERR_OK) continue;
        if ($_FILES['kepek']['size'][$i] > MAX_FILE_SIZE) {
            echo json_encode(['success'=>false,'error'=>'File too large']);
            exit;
        }
        $mime = $finfo->file($tmp);
        if (!isset($allowed[$mime])) {
            echo json_encode(['success'=>false,'error'=>'Invalid file type']);
            exit;
        }
        $name = bin2hex(random_bytes(16)).'.'.$allowed[$mime];
        move_uploaded_file($tmp, UPLOAD_DIR.$name);
        $files[] = $name;
    }
}

$pdo = getDB();
$stmt = $pdo->prepare("
INSERT INTO ajanlatok
(nev,email,telefon,telepules,gyartmany,tipus,evjarat,iranyar,allapot,megjegyzes,kepek)
VALUES (?,?,?,?,?,?,?,?,?,?,?)
");

$stmt->execute([
    $data['nev'],
    $data['email'],
    $data['telefon'],
    $data['telepules'],
    $data['gyartmany'],
    $data['tipus'],
    $data['evjarat'],
    $data['iranyar'],
    $data['allapot'],
    $data['megjegyzes'],
    json_encode($files, JSON_UNESCAPED_UNICODE)
]);

echo json_encode(['success'=>true,'id'=>$pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
