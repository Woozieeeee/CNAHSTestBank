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

header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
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

function normalize_set_payload(array $body, bool $requireId = false): array {
    $id = (int)($body['id'] ?? 0);
    if ($requireId && $id < 1) {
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
    $sectionId = isset($body['section_id']) ? (int)$body['section_id'] : null;

    return [
        'id' => $requireId ? $id : null,
        'title' => $title,
        'description' => $description !== '' ? $description : null,
        'category' => $category,
        'quiz_mode' => normalize_quiz_mode($body['quiz_mode'] ?? 'flashcards'),
        'tags' => $tags,
        'tags_json' => json_encode($tags, JSON_UNESCAPED_UNICODE),
        'terms' => $terms,
        'section_id' => $sectionId,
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

function fetch_practice_set(PDO $pdo, int $userId, int $setId): array {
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
        throw new RuntimeException('Practice set not found');
    }

    $termStmt = $pdo->prepare('SELECT term, definition, extra, explanation FROM practice_terms WHERE set_id = :id ORDER BY id');
    $termStmt->execute([':id' => $setId]);
    $set['terms'] = $termStmt->fetchAll(PDO::FETCH_ASSOC);
    $set['term_count'] = (int)($set['term_count'] ?? count($set['terms']));

    return format_set_row($set);
}

function replace_practice_terms(PDO $pdo, int $setId, array $terms): void {
    $pdo->prepare('DELETE FROM practice_terms WHERE set_id = :id')->execute([':id' => $setId]);

    if (empty($terms)) {
        return;
    }

    $insert = $pdo->prepare(
        'INSERT INTO practice_terms (set_id, term, definition, extra, explanation)
         VALUES (:set_id, :term, :definition, :extra, :explanation)'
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
            try { $parsed = json_decode($extraJson, true); if (is_array($parsed) && isset($parsed['explanation'])) { $explanation = (string)$parsed['explanation']; } } catch(_) {}
        }
        $insert->execute([
            ':set_id' => $setId,
            ':term' => $term['term'],
            ':definition' => $term['definition'],
            ':extra' => $extraJson,
            ':explanation' => $explanation,
        ]);
    }
}

function update_practice_set_record(PDO $pdo, int $userId, array $payload): array {
    $setId = (int)$payload['id'];

    $pdo->beginTransaction();

    try {
        $ownerStmt = $pdo->prepare(
            'SELECT id FROM practice_sets WHERE id = :id AND owner_id = :uid LIMIT 1'
        );
        $ownerStmt->execute([':id' => $setId, ':uid' => $userId]);

        if (!$ownerStmt->fetchColumn()) {
            throw new RuntimeException('Practice set not found');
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
        $updateStmt->execute([
            ':title' => $payload['title'],
            ':description' => $payload['description'],
            ':category' => $payload['category'],
            ':tags' => $payload['tags_json'],
            ':quiz_mode' => $payload['quiz_mode'],
            ':id' => $setId,
            ':uid' => $userId,
        ]);

        replace_practice_terms($pdo, $setId, $payload['terms']);

        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }

    return fetch_practice_set($pdo, $userId, $setId);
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
    json_error(401, 'Not authenticated');
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        if (isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            $stmt = $pdo->prepare(
                'SELECT ps.*, COUNT(pt.id) as term_count
                 FROM practice_sets ps
                 LEFT JOIN practice_terms pt ON ps.id = pt.set_id
                 WHERE ps.id = :id AND ps.owner_id = :uid
                 GROUP BY ps.id'
            );
            $stmt->execute([':id' => $id, ':uid' => $userId]);
            $set = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$set) {
                json_error(404, 'Practice set not found');
            }

            $termStmt = $pdo->prepare('SELECT term, definition FROM practice_terms WHERE set_id = :id ORDER BY id');
            $termStmt->execute([':id' => $id]);
            $set['terms'] = $termStmt->fetchAll(PDO::FETCH_ASSOC);
            $set['term_count'] = (int)$set['term_count'];
            $set = format_set_row($set);

            json_ok(['set' => $set]);
        } else {
            $sectionId = isset($_GET['section_id']) ? (int)$_GET['section_id'] : null;

            $sql = 'SELECT ps.*, COUNT(pt.id) as term_count
                    FROM practice_sets ps
                    LEFT JOIN practice_terms pt ON ps.id = pt.set_id
                    WHERE ps.owner_id = :uid';
            
            $params = [':uid' => $userId];

            if ($sectionId) {
                $sql .= ' AND (ps.section_id = :section_id OR ps.section_id IS NULL)';
                $params[':section_id'] = $sectionId;
            } else {
                $sql .= ' AND ps.section_id IS NULL';
            }

            $sql .= ' GROUP BY ps.id ORDER BY ps.updated_at DESC, ps.id DESC';

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $sets = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($sets as &$set) {
                $set = format_set_row($set);
            }
            unset($set);

            json_ok(['sets' => $sets]);
        }
    } elseif ($method === 'POST') {
        try {
            $payload = normalize_set_payload(read_json_body(), false);
        } catch (InvalidArgumentException $e) {
            json_error(422, $e->getMessage());
        }

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO practice_sets (owner_id, section_id, title, description, category, tags, visibility, quiz_mode)
                 VALUES (:uid, :sid, :title, :description, :category, :tags, :visibility, :quiz_mode)'
            );
            $stmt->execute([
                ':uid' => $userId,
                ':sid' => $payload['section_id'],
                ':title' => $payload['title'],
                ':description' => $payload['description'],
                ':category' => $payload['category'],
                ':tags' => $payload['tags_json'],
                ':visibility' => 'private',
                ':quiz_mode' => $payload['quiz_mode'],
            ]);

            $setId = (int)$pdo->lastInsertId();

            if (!empty($payload['terms'])) {
            $termStmt = $pdo->prepare(
                'INSERT INTO practice_terms (set_id, term, definition, extra, explanation) VALUES (:set_id, :term, :definition, :extra, :explanation)'
            );
            foreach ($payload['terms'] as $term) {
                $extraJson = null;
                if (array_key_exists('extra', $term) && $term['extra'] !== null) {
                    $extraJson = is_array($term['extra']) ? json_encode($term['extra'], JSON_UNESCAPED_UNICODE) : (is_string($term['extra']) ? $term['extra'] : null);
                }
                $explanation = null;
                if (array_key_exists('explanation', $term) && is_string($term['explanation'])) {
                    $explanation = $term['explanation'];
                } elseif ($extraJson) {
                    try { $parsed = json_decode($extraJson, true); if (is_array($parsed) && isset($parsed['explanation'])) { $explanation = (string)$parsed['explanation']; } } catch(_) {}
                }
                $termStmt->execute([
                    ':set_id' => $setId,
                    ':term' => $term['term'],
                    ':definition' => $term['definition'],
                    ':extra' => $extraJson,
                    ':explanation' => $explanation,
                ]);
            }
            }

            $pdo->commit();

            $set = fetch_practice_set($pdo, $userId, $setId);
            json_ok(['set' => $set, 'created' => true], 201);
        } catch (Exception $e) {
            $pdo->rollBack();
            json_error(422, 'Failed to create practice set: ' . $e->getMessage());
        }
    } elseif ($method === 'PUT') {
        try {
            $payload = normalize_set_payload(read_json_body(), true);
        } catch (InvalidArgumentException $e) {
            json_error(422, $e->getMessage());
        }

        try {
            $set = update_practice_set_record($pdo, $userId, $payload);
            json_ok(['set' => $set, 'updated' => true]);
        } catch (RuntimeException $e) {
            json_error(404, $e->getMessage());
        } catch (Exception $e) {
            json_error(422, 'Failed to update practice set: ' . $e->getMessage());
        }
    } elseif ($method === 'DELETE') {
        $pathInfo = $_SERVER['PATH_INFO'] ?? '';
        $pathParts = explode('/', trim($pathInfo, '/'));
        $id = 0;

        if (!empty($pathParts) && is_numeric($pathParts[0])) {
            $id = (int)$pathParts[0];
        } else {
            try {
                $body = read_json_body();
            } catch (InvalidArgumentException $e) {
                $body = [];
            }
            $id = (int)($body['id'] ?? 0);
        }

        if ($id < 1) {
            json_error(400, 'Missing or invalid id');
        }

        $own = $pdo->prepare('SELECT id FROM practice_sets WHERE id = :id AND owner_id = :uid LIMIT 1');
        $own->execute([':id' => $id, ':uid' => $userId]);
        if (!$own->fetchColumn()) {
            json_error(403, 'Forbidden');
        }

        $pdo->beginTransaction();

        try {
            $pdo->prepare('DELETE FROM practice_terms WHERE set_id = :set_id')->execute([':set_id' => $id]);
            $pdo->prepare('DELETE FROM practice_sets WHERE id = :id AND owner_id = :uid')->execute([
                ':id' => $id,
                ':uid' => $userId,
            ]);
            $pdo->commit();

            json_ok(['deleted' => true]);
        } catch (Exception $e) {
            $pdo->rollBack();
            json_error(422, 'Failed to delete practice set: ' . $e->getMessage());
        }
    } else {
        json_error(405, 'Method not allowed');
    }
} catch (InvalidArgumentException $e) {
    json_error(422, $e->getMessage());
} catch (Exception $e) {
    error_log('[PracticeSets] Unexpected error: ' . $e->getMessage());
    json_error(500, 'Internal server error');
}
?>

