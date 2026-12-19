<?php
header('Content-Type: application/json; charset=UTF-8');
function reply($status, $data) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}
try {
    require 'db.php';
    $method = $_SERVER['REQUEST_METHOD'];
    $matric = $_GET['matric'] ?? '';
    if ($method === 'GET') {
        $result = $conn->query('SELECT * FROM students');
        reply(200, $result->fetch_all(MYSQLI_ASSOC));
    }
    if ($method === 'POST' || $method === 'PUT') {
        $data = json_decode(file_get_contents('php://input'), true);
        $name = $data['name'] ?? '';
        $programme = $data['programme'] ?? '';
        if ($method === 'POST') $matric = $data['matric'] ?? '';
        if (!is_string($matric) || !is_string($name) ||
            !is_string($programme) || trim($matric) === '' ||
            trim($name) === '' || trim($programme) === '' ||
            strlen($matric) > 10 || strlen($name) > 100 ||
            strlen($programme) > 30) {
            reply(400, ['error' => 'Invalid or missing fields']);
        }
    }
    if ($method === 'POST') {
        $stmt = $conn->prepare('INSERT INTO students VALUES (?,?,?)');
        $stmt->bind_param('sss', $matric, $name, $programme);
        $stmt->execute();
        reply(201, ['message' => 'Student created']);
    }
    if ($method === 'PUT' || $method === 'DELETE') {
        if (!is_string($matric) || trim($matric) === '') {
            reply(400, ['error' => 'Matric is required']);
        }
        $stmt = $conn->prepare('SELECT matric FROM students WHERE matric=?');
        $stmt->bind_param('s', $matric);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_assoc()) {
            reply(404, ['error' => 'Student not found']);
        }
    }
    if ($method === 'PUT') {
        $stmt = $conn->prepare(
            'UPDATE students SET name=?, programme=? WHERE matric=?');
        $stmt->bind_param('sss', $name, $programme, $matric);
        $stmt->execute();
        reply(200, ['message' => 'Student updated']);
    }
    if ($method === 'DELETE') {
        $stmt = $conn->prepare('DELETE FROM students WHERE matric=?');
        $stmt->bind_param('s', $matric);
        $stmt->execute();
        http_response_code(204);
        exit;
    }
    header('Allow: GET, POST, PUT, DELETE');
    reply(405, ['error' => 'Method not allowed']);
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1062) {
        reply(409, ['error' => 'Matric already exists']);
    }
    reply(500, ['error' => 'Database error']);
}