<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/ApplicationValidator.php';
require_once __DIR__ . '/ApplicationRepository.php';

$config = require __DIR__ . '/config.php';

try {
    $db = (new Database($config))->getConnection();
    $repo = new ApplicationRepository($db);
    $validator = new ApplicationValidator();

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : null;

    if ($method === 'GET') {
        if ($id !== null) {
            $app = $repo->findById($id);
            if ($app === null) {
                http_response_code(404);
                echo json_encode(['error' => 'Ariza topilmadi.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            echo json_encode(['data' => $app], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $direction = isset($_GET['direction']) ? trim((string)$_GET['direction']) : null;
        $search = isset($_GET['search']) ? trim((string)$_GET['search']) : null;
        echo json_encode(['data' => $repo->findAll($direction, $search)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $raw = file_get_contents('php://input');
    $input = json_decode($raw ?: '[]', true);
    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode(['error' => 'JSON formati noto‘g‘ri.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST') {
        $errors = $validator->validateCreate($input);
        if ($errors !== []) {
            http_response_code(422);
            echo json_encode(['errors' => $errors], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $created = $repo->create($input);
        http_response_code(201);
        echo json_encode(['data' => $created], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        if ($id === null) {
            http_response_code(400);
            echo json_encode(['error' => 'Yangilash uchun id majburiy.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $errors = $validator->validateUpdate($input);
        if ($errors !== []) {
            http_response_code(422);
            echo json_encode(['errors' => $errors], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $updated = $repo->update($id, $input);
        if ($updated === null) {
            http_response_code(404);
            echo json_encode(['error' => 'Ariza topilmadi.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode(['data' => $updated], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'DELETE') {
        if ($id === null) {
            http_response_code(400);
            echo json_encode(['error' => 'O‘chirish uchun id majburiy.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (!$repo->delete($id)) {
            http_response_code(404);
            echo json_encode(['error' => 'Ariza topilmadi.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode(['deleted' => true, 'id' => $id], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Metod ruxsat etilmagan.'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server xatosi yuz berdi.'], JSON_UNESCAPED_UNICODE);
}
