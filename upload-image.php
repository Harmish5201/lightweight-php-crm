<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

// Ensure user is authenticated via CRM session
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Nicht autorisiert.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['image'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Keine Bilddatei übermittelt.']);
    exit();
}

$file = $_FILES['image'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'Fehler beim Hochladen der Datei (Code: ' . $file['error'] . ').']);
    exit();
}

// Maximum 10 MB per image
if ($file['size'] > 10 * 1024 * 1024) {
    echo json_encode(['success' => false, 'error' => 'Die Datei ist zu groß (maximal 10 MB erlaubt).']);
    exit();
}

// Validate file extension
$allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($ext, $allowed_extensions)) {
    echo json_encode(['success' => false, 'error' => 'Ungültiges Dateiformat. Erlaubt sind JPG, PNG, GIF, WebP und SVG.']);
    exit();
}

// Validate MIME type
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

$allowed_mimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml'];
if (!in_array($mime, $allowed_mimes)) {
    echo json_encode(['success' => false, 'error' => 'Die Datei ist kein gültiges Bild.']);
    exit();
}

// Target folder: uploads/img/
$target_dir = __DIR__ . '/uploads/img/';
if (!is_dir($target_dir)) {
    if (!mkdir($target_dir, 0755, true)) {
        echo json_encode(['success' => false, 'error' => 'Zielordner uploads/img/ konnte nicht erstellt werden. Bitte Schreibrechte prüfen.']);
        exit();
    }
}

// Generate unique filename
$filename = uniqid('img_', true) . '.' . $ext;
$target_path = $target_dir . $filename;

if (!move_uploaded_file($file['tmp_name'], $target_path)) {
    echo json_encode(['success' => false, 'error' => 'Fehler beim Speichern der Datei auf dem Server.']);
    exit();
}

// Construct public URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$script_dir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
$image_url = $protocol . $host . $script_dir . '/uploads/img/' . $filename;

echo json_encode([
    'success' => true,
    'url' => $image_url,
    'filename' => $filename
]);
exit();