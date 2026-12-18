<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/Database.php';
setCorsAndJsonHeaders();

try {
    $pdo = (new Database())->connect();
    $m = $_SERVER['REQUEST_METHOD'];

    if ($m === 'GET') {
        echo json_encode($pdo->query('SELECT * FROM Huespedes ORDER BY apellido, nombre')->fetchAll());
        exit;
    }
    if ($m === 'POST') {
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $stmt = $pdo->prepare('INSERT INTO Huespedes (nombre, apellido, email, telefono) VALUES (:nombre, :apellido, :email, :telefono)');
        $stmt->execute([
            ':nombre' => trim((string)($d['nombre'] ?? '')),
            ':apellido' => trim((string)($d['apellido'] ?? '')),
            ':email' => trim((string)($d['email'] ?? '')),
            ':telefono' => trim((string)($d['telefono'] ?? '')),
        ]);
        http_response_code(201);
        echo json_encode(['huesped_id' => (int)$pdo->lastInsertId()]);
        exit;
    }
    if ($m === 'DELETE') {
        $stmt = $pdo->prepare('DELETE FROM Huespedes WHERE huesped_id=:id');
        $stmt->execute([':id' => (int)($_GET['id'] ?? 0)]);
        echo json_encode(['eliminado' => $stmt->rowCount() > 0]);
        exit;
    }
    http_response_code(405);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
