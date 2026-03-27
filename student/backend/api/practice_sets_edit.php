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

header('Content-Type: application/json');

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

header('Access-Control-Allow-Methods: GET, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

function json_error(int $code, string $message, array $extra = []): void {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $message] + $extra);
    exit;
}

function json_ok(array $data = [], int $code = 200): void {
    http_response_code($code);
    echo json_encode(['success' => true] + $data);
    exit;
}

function read_json_body(): array {
    $input = file_get_contents('php://input');
    if ($input === false || trim($input) === '') {
        return [];
    }

    $decoded = json_decode($input, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
        throw new InvalidArgumentException('Request body must be a valid JSON object');
    }

    return $decoded;
}

function normalize_quiz_mode(mixed $mode): string {
    $value = strtolower(trim((string)($mode ?? '')));
    $aliases = [
        'mcq' => 'multiple_choice',
        'multiple choice' => 'multiple_choice',
        'multiple_choice' => 'multiple_choice',
        'truefalse' => 'true_false',
        'true/false' => 'true_false',
        'tf' => 'true_false',
        'shortanswer' => 'short_answer',
        'short-answer' => 'short_answer',
    ];

    if (isset($aliases[$value])) {
        $value = $aliases[$value];
    }

    $allowed = ['flashcards', 'multiple_choice', 'true_false', 'short_answer', 'mixed'];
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

        $value = trim((string)$tag);
        if ($value !== '') {
            $unique[$value] = true;
        }
    }

    return array_keys($unique);
}

function extract_terms(mixed $termsRaw): array {
    if (!is_array($termsRaw)) {
        throw new InvalidArgumentException('Terms must be provided as an array');
    }

    $terms = [];
    foreach ($termsRaw as $index => $termData) {
        if (!is_array($termData)) {
            continue;
        }

        $term = trim((string)($termData['term'] ?? ''));
        $definition = trim((string)($termData['definition'] ?? ''));

        if ($term === '' && $definition === '') {
            continue;
        }

        if ($term === '' || $definition === '') {
            throw new InvalidArgumentException(sprintf('Term %d requires both a term and a definition', (int)$index + 1));
        }

        if (mb_strlen($term) > 1000) {
            throw new InvalidArgumentException('Terms must be 1000 characters or fewer');
        }

        if (mb_strlen($definition) > 10000) {
            throw new InvalidArgumentException('Definitions must be 10000 characters or fewer');
        }

        $terms[] = [
            'term' => $term,
            'definition' => $definition,
        ];
    }

    if (empty($terms)) {
        throw new InvalidArgumentException('Please add at least one term with a definition');
    }

    return $terms;
}

function normalize_edit_payload(array $body): array {
    $id = (int)($body['id'] ?? 0);
    if ($id < 1) {
        throw new InvalidArgumentException('Missing or invalid practice set id');
    }

    $title = trim((string)($body['title'] ?? ''));
    if ($title === '' || mb_strlen($title) > 255) {
        throw new InvalidArgumentException('Title is required and must be 255 characters or fewer');
    }

    $description = trim((string)($body['description'] ?? ''));
    if ($description !== '' && mb_strlen($description) > 5000) {
        throw new InvalidArgumentException('Description is too long (maximum 5000 characters)');
    }

    $category = trim((string)($body['category'] ?? ''));
    if ($category === '') {
        $category = null;
    }

    $terms = extract_terms($body['terms'] ?? []);
    $tags = normalize_tags($body['tags'] ?? []);

    return [
        'id' => $id,
        'title' => $title,
        'description' => $description !== '' ? $description : null,
        'category' => $category,
        'quiz_mode' => normalize_quiz_mode($body['quiz_mode'] ?? 'flashcards'),
        'tags' => $tags,
        'tags_json' => json_encode($tags, JSON_UNESCAPED_UNICODE),
        'terms' => $terms,
    ];
}

function format_set_row(array $row): array {
    if (isset($row['id'])) {
        $row['id'] = (int)$row['id'];
    }
    if (isset($row['owner_id'])) {
        $row['owner_id'] = (int)$row['owner_id'];
    }
    if (isset($row['term_count'])) {
        $row['term_count'] = (int)$row['term_count'];
    }
    if (array_key_exists('tags', $row)) {
        $decoded = json_decode((string)$row['tags'], true);
        $row['tags'] = is_array($decoded) ? $decoded : [];
    }
    return $row;
}

function fetch_practice_set_for_edit(PDO $pdo, int $userId, int $setId): array {
    $stmt = $pdo->prepare(
        'SELECT ps.*, COUNT(pt.id) AS term_count
         FROM practice_sets ps
         LEFT JOIN practice_terms pt ON ps.id = pt.set_id
         WHERE ps.id = :id AND ps.owner_id = :uid
         GROUP BY ps.id'
    );
    $stmt->execute([':id' => $setId, ':uid' => $userId]);
    $set = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$set) {
        throw new RuntimeException('Practice set not found or access denied');
    }

    $termStmt = $pdo->prepare('SELECT term, definition FROM practice_terms WHERE set_id = :id ORDER BY id');
    $termStmt->execute([':id' => $setId]);
    $set['terms'] = $termStmt->fetchAll(PDO::FETCH_ASSOC);
    $set['term_count'] = (int)($set['term_count'] ?? count($set['terms']));

    return format_set_row($set);
}

function replace_practice_terms_atomic(PDO $pdo, int $setId, array $terms): void {
    $pdo->prepare('DELETE FROM practice_terms WHERE set_id = :id')->execute([':id' => $setId]);

    if (empty($terms)) {
        return;
    }

    $insert = $pdo->prepare(
        'INSERT INTO practice_terms (set_id, term, definition)
         VALUES (:set_id, :term, :definition)'
    );

    foreach ($terms as $term) {
        $insert->execute([
            ':set_id' => $setId,
            ':term' => $term['term'],
            ':definition' => $term['definition'],
        ]);
    }
}

function execute_practice_set_edit(PDO $pdo, int $userId, array $payload): array {
    $setId = (int)$payload['id'];

    $pdo->beginTransaction();

    try {
        $ownerCheck = $pdo->prepare(
            'SELECT id FROM practice_sets WHERE id = :id AND owner_id = :uid LIMIT 1'
        );
        $ownerCheck->execute([':id' => $setId, ':uid' => $userId]);

        if (!$ownerCheck->fetchColumn()) {
            throw new RuntimeException('Practice set not found or access denied');
        }

        $updateStmt = $pdo->prepare(
            'UPDATE practice_sets
             SET title = :title,
                 description = :description,
                 category = :category,
                 tags = :tags,
                 quiz_mode = :quiz_mode,
                 updated_at = NOW()
             WHERE id = :id AND owner_id = :uid'
        );
        
        $updateResult = $updateStmt->execute([
            ':title' => $payload['title'],
            ':description' => $payload['description'],
            ':category' => $payload['category'],
            ':tags' => $payload['tags_json'],
            ':quiz_mode' => $payload['quiz_mode'],
            ':id' => $setId,
            ':uid' => $userId,
        ]);

        if (!$updateResult || $updateStmt->rowCount() === 0) {
            throw new RuntimeException('Failed to update practice set - no changes made');
        }

        replace_practice_terms_atomic($pdo, $setId, $payload['terms']);

        $pdo->commit();

        return fetch_practice_set_for_edit($pdo, $userId, $setId);
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function currentStudentId(): ?int {
    if (isset($_SESSION['user']['id'])) {
        return (int)$_SESSION['user']['id'];
    }
    if (isset($_SESSION['user_id'])) {
        return (int)$_SESSION['user_id'];
    }
    if (isset($_SESSION['student_user_id'])) {
        return (int)$_SESSION['student_user_id'];
    }
    return null;
}

$userId = currentStudentId();
if (!$userId) {
    json_error(401, 'Authentication required');
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $setId = (int)($_GET['id'] ?? 0);
        if ($setId < 1) {
            json_error(400, 'Missing or invalid practice set id');
        }

        try {
            $set = fetch_practice_set_for_edit($pdo, $userId, $setId);
            json_ok(['set' => $set]);
        } catch (RuntimeException $e) {
            json_error(404, $e->getMessage());
        }
    } elseif ($method === 'PUT') {
        try {
            $payload = normalize_edit_payload(read_json_body());
        } catch (InvalidArgumentException $e) {
            json_error(422, $e->getMessage());
        }

        try {
            $updatedSet = execute_practice_set_edit($pdo, $userId, $payload);
            json_ok(['set' => $updatedSet, 'updated' => true]);
        } catch (RuntimeException $e) {
            json_error(404, $e->getMessage());
        } catch (Exception $e) {
            json_error(422, 'Failed to update practice set: ' . $e->getMessage());
        }
    } else {
        json_error(405, 'Method not allowed');
    }
} catch (InvalidArgumentException $e) {
    json_error(422, $e->getMessage());
} catch (Exception $e) {
    error_log('[PracticeSetsEdit] Unexpected error: ' . $e->getMessage());
    json_error(500, 'Internal server error');
}
