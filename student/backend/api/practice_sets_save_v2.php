<?php
// Session handled by auth_middleware
require_once $_SERVER['DOCUMENT_ROOT'] . '/NewFolder/auth/auth_middleware.php';
try {
    AuthMiddleware::requireRole('student');
} catch (Throwable $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../../config/database.php';

// Enhanced error logging
function logError(string $context, string $message, array $extra = []): void {
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] [{$context}] {$message}";
    if (!empty($extra)) {
        $logMessage .= ' | Extra: ' . json_encode($extra);
    }
    error_log($logMessage);
}

// Enhanced response headers
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$requestOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';
if ($requestOrigin !== '' && $host !== '') {
    $originHost = parse_url($requestOrigin, PHP_URL_HOST);
    if ($originHost && strcasecmp($originHost, $host) === 0) {
        header('Access-Control-Allow-Origin: ' . $requestOrigin);
        header('Access-Control-Allow-Credentials: true');
        header('Vary: Origin');
    }
} else {
    header('Access-Control-Allow-Origin: *');
}

header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

function json_error(int $code, string $message, array $extra = []): void {
    logError('API_ERROR', $message, array_merge($extra, ['http_code' => $code]));
    http_response_code($code);
    echo json_encode([
        'success' => false, 
        'message' => $message,
        'timestamp' => date('c')
    ] + $extra, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_ok(array $data = [], int $code = 200): void {
    http_response_code($code);
    echo json_encode([
        'success' => true,
        'timestamp' => date('c')
    ] + $data, JSON_UNESCAPED_UNICODE);
    exit;
}

function read_json_body(): array {
    $input = file_get_contents('php://input');
    if ($input === false) {
        throw new RuntimeException('Failed to read request body');
    }
    
    if (trim($input) === '') {
        return [];
    }

    $decoded = json_decode($input, true);
    $jsonError = json_last_error();
    
    if ($jsonError !== JSON_ERROR_NONE) {
        throw new InvalidArgumentException('Invalid JSON: ' . json_last_error_msg());
    }
    
    if (!is_array($decoded)) {
        throw new InvalidArgumentException('Request body must be a JSON object');
    }

    return $decoded;
}

function sanitize_string(mixed $value, int $maxLength = null): string {
    $str = trim((string)($value ?? ''));
    if ($maxLength !== null && mb_strlen($str) > $maxLength) {
        throw new InvalidArgumentException("String exceeds maximum length of {$maxLength} characters");
    }
    return $str;
}

function normalize_quiz_mode(mixed $mode): string {
    $value = strtolower(sanitize_string($mode));
    
    $aliases = [
        'mcq' => 'multiple_choice',
        'multiple choice' => 'multiple_choice',
        'multiple_choice' => 'multiple_choice',
        'truefalse' => 'true_false',
        'true/false' => 'true_false',
        'tf' => 'true_false',
        'shortanswer' => 'short_answer',
        'short-answer' => 'short_answer',
        'sa' => 'short_answer',
    ];

    if (isset($aliases[$value])) {
        $value = $aliases[$value];
    }

    $allowed = ['flashcards', 'multiple_choice', 'true_false', 'short_answer'];
    return in_array($value, $allowed, true) ? $value : 'flashcards';
}

function normalize_tags(mixed $tagsRaw): array {
    if (is_string($tagsRaw)) {
        $decoded = json_decode($tagsRaw, true);
        $tagsRaw = is_array($decoded) ? $decoded : [];
    }

    if (!is_array($tagsRaw)) {
        return [];
    }

    $unique = [];
    foreach ($tagsRaw as $tag) {
        if (!is_scalar($tag)) {
            continue;
        }

        $value = sanitize_string($tag, 50);
        if ($value !== '' && !isset($unique[$value])) {
            $unique[$value] = true;
        }
    }

    return array_keys($unique);
}

function extract_and_validate_terms(mixed $termsRaw): array {
    if (!is_array($termsRaw)) {
        throw new InvalidArgumentException('Terms must be provided as an array');
    }

    $terms = [];
    $seenPairs = [];
    
    foreach ($termsRaw as $index => $termData) {
        if (!is_array($termData)) {
            continue;
        }

        $term = sanitize_string($termData['term'] ?? '', 1000);
        $definition = sanitize_string($termData['definition'] ?? '', 10000);

        // Skip completely empty entries
        if ($term === '' && $definition === '') {
            continue;
        }

        // Validate required fields
        if ($term === '') {
            throw new InvalidArgumentException("Term " . ($index + 1) . " is missing the term field");
        }
        
        if ($definition === '') {
            throw new InvalidArgumentException("Term " . ($index + 1) . " is missing the definition field");
        }

        // Check for minimum lengths
        if (mb_strlen($term) < 1) {
            throw new InvalidArgumentException("Term " . ($index + 1) . " must be at least 1 character long");
        }
        
        if (mb_strlen($definition) < 1) {
            throw new InvalidArgumentException("Definition " . ($index + 1) . " must be at least 1 character long");
        }

        // Check for duplicates
        $pairKey = strtolower($term) . '|' . strtolower($definition);
        if (isset($seenPairs[$pairKey])) {
            continue; // Skip duplicate pairs silently
        }
        $seenPairs[$pairKey] = true;

        $extra = $termData['extra'] ?? null;
        $explanation = is_string($termData['explanation'] ?? null) ? $termData['explanation'] : null;
        $terms[] = [
            'term' => $term,
            'definition' => $definition,
            'extra' => $extra,
            'explanation' => $explanation,
        ];
    }

    if (empty($terms)) {
        throw new InvalidArgumentException('At least one valid term with definition is required');
    }

    return $terms;
}

function normalize_set_payload(array $body, bool $requireId = false): array {
    $id = null;
    if ($requireId || isset($body['id'])) {
        $id = filter_var($body['id'] ?? 0, FILTER_VALIDATE_INT);
        if ($requireId && ($id === false || $id < 1)) {
            throw new InvalidArgumentException('Valid practice set ID is required');
        }
    }

    $title = sanitize_string($body['title'] ?? '', 255);
    if ($title === '') {
        throw new InvalidArgumentException('Practice set title is required');
    }

    $description = sanitize_string($body['description'] ?? '', 5000);
    $category = sanitize_string($body['category'] ?? '', 100);
    
    if ($category === '') {
        $category = null;
    }

    $terms = extract_and_validate_terms($body['terms'] ?? []);
    $tags = normalize_tags($body['tags'] ?? []);
    $quizMode = normalize_quiz_mode($body['quiz_mode'] ?? 'flashcards');

    return [
        'id' => $id,
        'title' => $title,
        'description' => $description !== '' ? $description : null,
        'category' => $category,
        'quiz_mode' => $quizMode,
        'tags' => $tags,
        'tags_json' => json_encode($tags, JSON_UNESCAPED_UNICODE),
        'terms' => $terms,
    ];
}

function format_set_response(array $row): array {
    $formatted = [
        'id' => (int)$row['id'],
        'owner_id' => (int)$row['owner_id'],
        'title' => (string)$row['title'],
        'description' => $row['description'],
        'category' => $row['category'],
        'quiz_mode' => (string)($row['quiz_mode'] ?? 'flashcards'),
        'visibility' => (string)($row['visibility'] ?? 'private'),
        'created_at' => $row['created_at'],
        'updated_at' => $row['updated_at'],
        'term_count' => (int)($row['term_count'] ?? 0),
    ];

    if (array_key_exists('tags', $row)) {
        $decoded = json_decode((string)$row['tags'], true);
        $formatted['tags'] = is_array($decoded) ? $decoded : [];
    }

    if (isset($row['terms'])) {
        $formatted['terms'] = $row['terms'];
    }

    return $formatted;
}

function fetch_complete_practice_set(PDO $pdo, int $userId, int $setId): array {
    $stmt = $pdo->prepare(
        'SELECT ps.*, COUNT(pt.id) AS term_count
         FROM practice_sets ps
         LEFT JOIN practice_terms pt ON ps.id = pt.set_id
         WHERE ps.id = :id AND ps.owner_id = :uid
         GROUP BY ps.id'
    );
    
    if (!$stmt->execute([':id' => $setId, ':uid' => $userId])) {
        throw new RuntimeException('Failed to fetch practice set');
    }
    
    $set = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$set) {
        throw new RuntimeException('Practice set not found or access denied');
    }

    // Fetch terms
    $termStmt = $pdo->prepare(
        'SELECT term, definition, extra, explanation FROM practice_terms WHERE set_id = :id ORDER BY id'
    );
    
    if (!$termStmt->execute([':id' => $setId])) {
        throw new RuntimeException('Failed to fetch practice set terms');
    }
    
    $set['terms'] = $termStmt->fetchAll(PDO::FETCH_ASSOC);
    $set['term_count'] = count($set['terms']);

    return format_set_response($set);
}

function replace_practice_terms(PDO $pdo, int $setId, array $terms): void {
    // Delete existing terms
    $deleteStmt = $pdo->prepare('DELETE FROM practice_terms WHERE set_id = :id');
    if (!$deleteStmt->execute([':id' => $setId])) {
        throw new RuntimeException('Failed to clear existing terms');
    }

    if (empty($terms)) {
        return;
    }

    // Insert new terms
    $insertStmt = $pdo->prepare(
        'INSERT INTO practice_terms (set_id, term, definition, extra, explanation) VALUES (:set_id, :term, :definition, :extra, :explanation)'
    );

    foreach ($terms as $term) {
        $extraJson = null;
        if (array_key_exists('extra', $term) && $term['extra'] !== null) {
            $extraJson = is_array($term['extra']) ? json_encode($term['extra'], JSON_UNESCAPED_UNICODE) : (is_string($term['extra']) ? $term['extra'] : null);
        }
        $explanation = null;
        if (array_key_exists('explanation', $term) && is_string($term['explanation'])) {
            $explanation = $term['explanation'];
        } elseif ($extraJson) {
            // Best-effort extract explanation from extra JSON
            try {
                $parsed = is_string($term['extra']) ? json_decode($term['extra'], true) : (is_array($term['extra']) ? $term['extra'] : null);
                if ($parsed && isset($parsed['explanation']) && is_string($parsed['explanation'])) {
                    $explanation = $parsed['explanation'];
                }
            } catch (_) {}
        }
        if (!$insertStmt->execute([
            ':set_id' => $setId,
            ':term' => $term['term'],
            ':definition' => $term['definition'],
            ':extra' => $extraJson,
            ':explanation' => $explanation,
        ])) {
            throw new RuntimeException('Failed to insert term: ' . $term['term']);
        }
    }
}

function get_current_user_id(): ?int {
    $candidates = [
        $_SESSION['user']['id'] ?? null,
        $_SESSION['user_id'] ?? null,
        $_SESSION['student_user_id'] ?? null,
    ];

    foreach ($candidates as $candidate) {
        if ($candidate !== null) {
            $id = filter_var($candidate, FILTER_VALIDATE_INT);
            if ($id !== false && $id > 0) {
                return $id;
            }
        }
    }

    return null;
}

// Main execution
try {
    $userId = get_current_user_id();
    if (!$userId) {
        json_error(401, 'Authentication required');
    }

    $method = $_SERVER['REQUEST_METHOD'];
    logError('API_REQUEST', "Processing {$method} request", ['user_id' => $userId]);

    if ($method === 'POST') {
        // Create new practice set
        try {
            $payload = normalize_set_payload(read_json_body(), false);
        } catch (InvalidArgumentException $e) {
            json_error(422, $e->getMessage());
        }

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO practice_sets (owner_id, title, description, category, tags, visibility, quiz_mode, created_at, updated_at)
                 VALUES (:uid, :title, :description, :category, :tags, :visibility, :quiz_mode, NOW(), NOW())'
            );
            
            $success = $stmt->execute([
                ':uid' => $userId,
                ':title' => $payload['title'],
                ':description' => $payload['description'],
                ':category' => $payload['category'],
                ':tags' => $payload['tags_json'],
                ':visibility' => 'private',
                ':quiz_mode' => $payload['quiz_mode'],
            ]);

            if (!$success) {
                throw new RuntimeException('Failed to create practice set record');
            }

            $setId = (int)$pdo->lastInsertId();
            if ($setId <= 0) {
                throw new RuntimeException('Invalid set ID returned');
            }

            replace_practice_terms($pdo, $setId, $payload['terms']);
            $pdo->commit();

            $set = fetch_complete_practice_set($pdo, $userId, $setId);
            logError('API_SUCCESS', 'Practice set created', ['set_id' => $setId, 'term_count' => count($payload['terms'])]);
            json_ok(['set' => $set, 'created' => true], 201);

        } catch (Exception $e) {
            $pdo->rollBack();
            logError('CREATE_ERROR', $e->getMessage(), ['user_id' => $userId]);
            json_error(422, 'Failed to create practice set: ' . $e->getMessage());
        }

    } elseif ($method === 'PUT') {
        // Update existing practice set
        try {
            $payload = normalize_set_payload(read_json_body(), true);
        } catch (InvalidArgumentException $e) {
            json_error(422, $e->getMessage());
        }

        $setId = $payload['id'];

        // Verify ownership
        $ownerStmt = $pdo->prepare('SELECT id FROM practice_sets WHERE id = :id AND owner_id = :uid LIMIT 1');
        if (!$ownerStmt->execute([':id' => $setId, ':uid' => $userId]) || !$ownerStmt->fetchColumn()) {
            json_error(404, 'Practice set not found or access denied');
        }

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'UPDATE practice_sets
                 SET title = :title,
                     description = :description,
                     category = :category,
                     tags = :tags,
                     quiz_mode = :quiz_mode,
                     updated_at = NOW()
                 WHERE id = :id AND owner_id = :uid'
            );
            
            $success = $stmt->execute([
                ':title' => $payload['title'],
                ':description' => $payload['description'],
                ':category' => $payload['category'],
                ':tags' => $payload['tags_json'],
                ':quiz_mode' => $payload['quiz_mode'],
                ':id' => $setId,
                ':uid' => $userId,
            ]);

            if (!$success) {
                throw new RuntimeException('Failed to update practice set record');
            }

            replace_practice_terms($pdo, $setId, $payload['terms']);
            $pdo->commit();

            $set = fetch_complete_practice_set($pdo, $userId, $setId);
            logError('API_SUCCESS', 'Practice set updated', ['set_id' => $setId, 'term_count' => count($payload['terms'])]);
            json_ok(['set' => $set, 'updated' => true]);

        } catch (Exception $e) {
            $pdo->rollBack();
            logError('UPDATE_ERROR', $e->getMessage(), ['user_id' => $userId, 'set_id' => $setId]);
            json_error(422, 'Failed to update practice set: ' . $e->getMessage());
        }

    } else {
        json_error(405, 'Method not allowed');
    }

} catch (InvalidArgumentException $e) {
    json_error(422, $e->getMessage());
} catch (Exception $e) {
    logError('UNEXPECTED_ERROR', $e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
    ]);
    json_error(500, 'Internal server error');
}
