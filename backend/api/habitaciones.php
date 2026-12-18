<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/Database.php';
setCorsAndJsonHeaders();

try {
    $pdo = (new Database())->connect();
    $m = $_SERVER['REQUEST_METHOD'];

    if ($m === 'GET') {
        echo json_encode($pdo->query('SELECT * FROM Habitaciones ORDER BY numero ASC')->fetchAll());
        exit;
    }
    if ($m === 'POST') {
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $stmt = $pdo->prepare('INSERT INTO Habitaciones (numero, tipo, precio, disponible) VALUES (:numero, :tipo, :precio, :disponible)');
        $stmt->execute([
            ':numero' => trim((string)($d['numero'] ?? '')),
            ':tipo' => trim((string)($d['tipo'] ?? '')),
            ':precio' => (float)($d['precio'] ?? 0),
            ':disponible' => isset($d['disponible']) ? (int)(bool)$d['disponible'] : 1,
        ]);
        http_response_code(201);
        echo json_encode(['habitacion_id' => (int)$pdo->lastInsertId()]);
        exit;
    }
    if ($m === 'PUT') {
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $stmt = $pdo->prepare('UPDATE Habitaciones SET numero=:numero, tipo=:tipo, precio=:precio, disponible=:disponible WHERE habitacion_id=:id');
        $stmt->execute([
            ':id' => (int)($d['habitacion_id'] ?? 0),
            ':numero' => trim((string)($d['numero'] ?? '')),
            ':tipo' => trim((string)($d['tipo'] ?? '')),
            ':precio' => (float)($d['precio'] ?? 0),
            ':disponible' => isset($d['disponible']) ? (int)(bool)$d['disponible'] : 1,
        ]);
        echo json_encode(['actualizado' => $stmt->rowCount() > 0]);
        exit;
    }
    if ($m === 'DELETE') {
        $stmt = $pdo->prepare('DELETE FROM Habitaciones WHERE habitacion_id=:id');
        $stmt->execute([':id' => (int)($_GET['id'] ?? 0)]);
        echo json_encode(['eliminado' => $stmt->rowCount() > 0]);
        exit;
    }
    http_response_code(405);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
