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
        $id = (int)($_GET['id'] ?? 0);
        $pdo->beginTransaction();
        $habs = $pdo->prepare('SELECT habitacion_id FROM Reservas WHERE huesped_id=:id AND estado="confirmada"');
        $habs->execute([':id' => $id]);
        $ids = $habs->fetchAll(PDO::FETCH_COLUMN);
        $pdo->prepare('DELETE FROM Reservas WHERE huesped_id=:id')->execute([':id' => $id]);
        foreach ($ids as $habId) {
            $pdo->prepare('UPDATE Habitaciones SET disponible=1 WHERE habitacion_id=:hab')->execute([':hab' => (int)$habId]);
        }
        $stmt = $pdo->prepare('DELETE FROM Huespedes WHERE huesped_id=:id');
        $stmt->execute([':id' => $id]);
        $pdo->commit();
        echo json_encode(['eliminado' => $stmt->rowCount() > 0]);
        exit;
    }
    http_response_code(405);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
