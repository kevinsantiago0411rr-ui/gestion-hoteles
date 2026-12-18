<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/Database.php';
setCorsAndJsonHeaders();

try {
    $pdo = (new Database())->connect();
    $m = $_SERVER['REQUEST_METHOD'];

    if ($m === 'GET') {
        $sql = 'SELECT r.*, h.numero AS habitacion_numero, h.tipo, CONCAT(hu.nombre, " ", hu.apellido) AS huesped
                FROM Reservas r
                INNER JOIN Habitaciones h ON h.habitacion_id = r.habitacion_id
                INNER JOIN Huespedes hu ON hu.huesped_id = r.huesped_id
                ORDER BY r.reserva_id DESC';
        echo json_encode($pdo->query($sql)->fetchAll());
        exit;
    }
    if ($m === 'POST') {
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $habId = (int)($d['habitacion_id'] ?? 0);
        $hueId = (int)($d['huesped_id'] ?? 0);
        $entrada = (string)($d['fecha_entrada'] ?? '');
        $salida = (string)($d['fecha_salida'] ?? '');
        if ($habId <= 0 || $hueId <= 0 || $salida <= $entrada) {
            http_response_code(400);
            echo json_encode(['error' => 'Datos inválidos']);
            exit;
        }
        $pdo->beginTransaction();
        $ov = $pdo->prepare('SELECT COUNT(*) FROM Reservas WHERE habitacion_id=:hab AND estado="confirmada" AND NOT (fecha_salida<=:entrada OR fecha_entrada>=:salida)');
        $ov->execute([':hab' => $habId, ':entrada' => $entrada, ':salida' => $salida]);
        if ((int)$ov->fetchColumn() > 0) {
            $pdo->rollBack();
            http_response_code(409);
            echo json_encode(['error' => 'Habitación ocupada en esas fechas']);
            exit;
        }
        $p = $pdo->prepare('SELECT precio FROM Habitaciones WHERE habitacion_id=:hab FOR UPDATE');
        $p->execute([':hab' => $habId]);
        $precio = (float)$p->fetchColumn();
        $noches = max(1, (int)((strtotime($salida) - strtotime($entrada)) / 86400));
        $total = $noches * $precio;

        $ins = $pdo->prepare('INSERT INTO Reservas (habitacion_id, huesped_id, fecha_entrada, fecha_salida, total) VALUES (:hab, :hue, :entrada, :salida, :total)');
        $ins->execute([':hab' => $habId, ':hue' => $hueId, ':entrada' => $entrada, ':salida' => $salida, ':total' => $total]);
        $pdo->prepare('UPDATE Habitaciones SET disponible=0 WHERE habitacion_id=:hab')->execute([':hab' => $habId]);
        $pdo->commit();
        http_response_code(201);
        echo json_encode(['reserva_id' => (int)$pdo->lastInsertId(), 'total' => $total]);
        exit;
    }
    http_response_code(405);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
