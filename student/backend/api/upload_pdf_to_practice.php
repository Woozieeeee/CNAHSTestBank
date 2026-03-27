<?php
/**
 * Upload a PDF, extract text, auto-generate Practice terms, create a Practice set, and return summary.
 * Route: /NewFolder/student/backend/api/upload_pdf_to_practice.php
 * Method: POST (multipart/form-data)
 * Fields:
 *  - pdf: file (application/pdf)
 *  - title: optional custom set title
 *  - max_terms: optional int (default 50)
 */

// CORS same-origin
$reqOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';
if ($reqOrigin && $host) {
    $oHost = parse_url($reqOrigin, PHP_URL_HOST);
    if ($oHost && strcasecmp($oHost, $host) === 0) {
        header('Access-Control-Allow-Origin: ' . $reqOrigin);
        header('Access-Control-Allow-Credentials: true');
        header('Vary: Origin');
    }
}
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

// Session handled by auth_middleware
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
function json_error(int $code, string $message, array $extra = []){ http_response_code($code); echo json_encode(['success'=>false,'message'=>$message]+$extra); exit; }
function json_ok(array $data = [], int $code = 200){ http_response_code($code); echo json_encode(['success'=>true]+$data); exit; }
if (!isset($_SESSION['user_id']) || strtolower((string)($_SESSION['role'] ?? '')) !== 'student') json_error(401,'Unauthorized');
$userId = (int)$_SESSION['user_id'];

require_once __DIR__ . '/../../../config/database.php';
$db = new Database();
$pdo = $db->getConnection();
if (!$pdo) json_error(500,'Database connection failed');

// Validate upload (allow field name 'pdf' or 'file')
$fileKey = isset($_FILES['pdf']) ? 'pdf' : (isset($_FILES['file']) ? 'file' : null);
if (!$fileKey || !is_array($_FILES[$fileKey])) json_error(400,'Missing file');
$err = (int)($_FILES[$fileKey]['error'] ?? UPLOAD_ERR_NO_FILE);
if ($err !== UPLOAD_ERR_OK) json_error(400,'Upload failed',['code'=>$err]);
$name = (string)($_FILES[$fileKey]['name'] ?? 'document.pdf');
$type = (string)($_FILES[$fileKey]['type'] ?? '');
$tmp  = (string)($_FILES[$fileKey]['tmp_name'] ?? '');
$size = (int)($_FILES[$fileKey]['size'] ?? 0);
if ($size <= 0) json_error(400,'Empty file');
if ($size > 50*1024*1024) json_error(413,'File too large (max 50MB)');
// Allowed: PDF or TXT
$isPdf = (stripos($type,'pdf') !== false) || preg_match('/\.pdf$/i',$name);
$isTxt = (stripos($type,'text') !== false) || preg_match('/\.(txt|text)$/i',$name);
if (!$isPdf && !$isTxt) json_error(415,'Only PDF or TXT is allowed');

$title = trim((string)($_POST['title'] ?? ''));
$maxTerms = (int)($_POST['max_terms'] ?? 50); if ($maxTerms < 5) $maxTerms = 5; if ($maxTerms > 200) $maxTerms = 200;

// Move to uploads (preserve extension)
$uploadsDir = $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/resources/uploads';
if (!is_dir($uploadsDir)) {
    @mkdir($uploadsDir, 0775, true);
}
$slug = date('Ymd_His') . '_' . bin2hex(random_bytes(4));
$ext = $isPdf ? 'pdf' : 'txt';
$destRel = "/NewFolder/resources/uploads/{$slug}.{$ext}";
$destAbs = $_SERVER['DOCUMENT_ROOT'] . $destRel;
if (!@move_uploaded_file($tmp, $destAbs)) json_error(500,'Failed to store file');

// Extract text
$text = '';
if ($isTxt) {
    $text = @file_get_contents($destAbs);
    if (!is_string($text) || strlen(trim($text)) < 6) json_error(422,'Text file appears empty');
    $text = trim($text);
} else {
    // PDF: prefer Smalot\PdfParser; fallback to pdftotext
    $parserOk = false;
    try {
        // Prefer a robust, relative autoload path to avoid DOCUMENT_ROOT issues
        $autoload = __DIR__ . '/../../../vendor/autoload.php';
        if (file_exists($autoload)) {
            @require_once $autoload;
        }
        $mbOk = extension_loaded('mbstring');
        $class = '\\Smalot\\PdfParser\\Parser';
        if ($mbOk && class_exists($class)) {
            // Instantiate dynamically to avoid static analyser undefined type warnings
            $parser = new $class();
            $pdf = $parser->parseFile($destAbs);
            $text = trim($pdf->getText());
            $parserOk = (strlen($text) > 10);
        } elseif (!$mbOk) {
            error_log('[upload_pdf_to_practice] Skipping Smalot parser: ext-mbstring not loaded');
        }
    } catch (Throwable $e) {
        error_log('[upload_pdf_to_practice] PdfParser error: '.$e->getMessage());
    }
    if (!$parserOk) {
        // Try pdftotext (Poppler). Allow custom path via env POPPLER_PATH, else rely on PATH.
        $exe = getenv('POPPLER_PATH');
        $pdftotext = $exe ? rtrim($exe,'\\/') . DIRECTORY_SEPARATOR . 'pdftotext' : 'pdftotext';
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' && substr($pdftotext, -4) !== '.exe') {
            $pdftotext .= '.exe';
        }
        $cmd = '"' . $pdftotext . '" -enc UTF-8 ' . escapeshellarg($destAbs) . ' -';
        $out = @shell_exec($cmd);
        if (is_string($out) && strlen(trim($out)) > 0) { $text = trim($out); $parserOk = true; }
    }
    if (!$parserOk) json_error(422,'Could not extract text from PDF. Install Composer dep smalot/pdfparser or Poppler pdftotext, or upload a TXT file.');
}

// Heuristic parse into terms (term: definition) pairs
$lines = preg_split('/\r?\n/', $text);
$pairs = [];
foreach ($lines as $line) {
    $line = trim(preg_replace('/\s+/', ' ', $line));
    if ($line === '' || mb_strlen($line) < 6) continue;
    // Patterns: Term: Definition  or  Term - Definition
    if (strpos($line, ':') !== false) {
        [$t,$d] = array_map('trim', explode(':', $line, 2));
        if (mb_strlen($t) >= 2 && mb_strlen($t) <= 60 && mb_strlen($d) >= 6) {
            $pairs[] = [$t,$d];
            continue;
        }
    }
    if (strpos($line, ' - ') !== false) {
        [$t,$d] = array_map('trim', explode(' - ', $line, 2));
        if (mb_strlen($t) >= 2 && mb_strlen($t) <= 60 && mb_strlen($d) >= 6) {
            $pairs[] = [$t,$d];
            continue;
        }
    }
}
// Deduplicate by term and clamp
$seen = [];
$final = [];
foreach ($pairs as $p) {
    $key = mb_strtolower($p[0]);
    if (isset($seen[$key])) continue;
    $seen[$key] = 1;
    $final[] = $p;
    if (count($final) >= $maxTerms) break;
}
if (empty($final)) json_error(422,'No glossary-like term pairs found in the PDF. Try another file or add headings like "Term: Definition" lines.');

// Create practice set + terms
$pdo->beginTransaction();
try {
    $defaultPrefix = $isPdf ? 'PDF' : 'Text';
    $setTitle = $title !== '' ? $title : ($defaultPrefix . ': ' . (pathinfo($name, PATHINFO_FILENAME)));
    $stmt = $pdo->prepare('INSERT INTO practice_sets (owner_id, title, description, tags, visibility, quiz_mode) VALUES (:uid,:title,:desc,:tags,:vis,:mode)');
    $stmt->execute([':uid'=>$userId, ':title'=>$setTitle, ':desc'=>null, ':tags'=>json_encode(['pdf'=>$name], JSON_UNESCAPED_UNICODE), ':vis'=>'private', ':mode'=>'flashcards']);
    $setId = (int)$pdo->lastInsertId();
    $ins = $pdo->prepare('INSERT INTO practice_terms (set_id, term, definition, image_url, extra) VALUES (:sid,:term,:def,:img,:extra)');
    $n = 0; $preview = [];
    foreach ($final as [$t,$d]) {
        $img = null; $extra = null;
        $ins->execute([':sid'=>$setId, ':term'=>$t, ':def'=>$d, ':img'=>$img, ':extra'=>$extra]);
        if ($n < 5) { $preview[] = ['term'=>$t,'definition'=>$d]; }
        $n++;
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    error_log('[upload_pdf_to_practice] DB error: '.$e->getMessage());
    json_error(500,'Failed to create practice set');
}

json_ok([
    'set_id' => $setId,
    'terms_count' => $n,
    'preview_terms' => $preview,
    'file' => [ 'name'=>$name, 'size'=>$size, 'url'=>$destRel, 'type'=>($isPdf?'pdf':'txt') ]
], 201);
