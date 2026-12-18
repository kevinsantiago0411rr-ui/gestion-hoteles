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
        $hEntrada = preg_match('/^\d{2}:\d{2}(:\d{2})?$/', (string)($d['hora_entrada'] ?? '')) ? (string)$d['hora_entrada'] : '15:00';
        $hSalida = preg_match('/^\d{2}:\d{2}(:\d{2})?$/', (string)($d['hora_salida'] ?? '')) ? (string)$d['hora_salida'] : '12:00';
        if (strlen($hEntrada) === 5) $hEntrada .= ':00';
        if (strlen($hSalida) === 5) $hSalida .= ':00';

        if ($habId <= 0 || $hueId <= 0 || $entrada === '' || $salida === '' || $salida < $entrada) {
            http_response_code(400);
            echo json_encode(['error' => 'Datos inválidos o fechas incorrectas']);
            exit;
        }
        $dtIn = strtotime($entrada . ' ' . $hEntrada);
        $dtOut = strtotime($salida . ' ' . $hSalida);
        if ($dtOut <= $dtIn) {
            http_response_code(400);
            echo json_encode(['error' => 'La fecha/hora de salida debe ser posterior a la de entrada']);
            exit;
        }

        $pdo->beginTransaction();
        $ov = $pdo->prepare('SELECT COUNT(*) FROM Reservas WHERE habitacion_id=:hab AND estado="confirmada" AND NOT (fecha_salida<=:entrada OR fecha_entrada>=:salida)');
        $ov->execute([':hab' => $habId, ':entrada' => $entrada, ':salida' => $salida]);
        if ((int)$ov->fetchColumn() > 0) {
            $pdo->rollBack();
            http_response_code(409);
            echo json_encode(['error' => 'Habitación ocupada en ese rango de fechas']);
            exit;
        }
        $p = $pdo->prepare('SELECT precio FROM Habitaciones WHERE habitacion_id=:hab FOR UPDATE');
        $p->execute([':hab' => $habId]);
        $precio = (float)$p->fetchColumn();
        $noches = max(1, (int)ceil(($dtOut - $dtIn) / 86400));
        $total = $noches * $precio;

        $ins = $pdo->prepare('INSERT INTO Reservas (habitacion_id, huesped_id, fecha_entrada, hora_entrada, fecha_salida, hora_salida, total) VALUES (:hab, :hue, :entrada, :hEntrada, :salida, :hSalida, :total)');
        $ins->execute([
            ':hab' => $habId, ':hue' => $hueId,
            ':entrada' => $entrada, ':hEntrada' => $hEntrada,
            ':salida' => $salida, ':hSalida' => $hSalida,
            ':total' => $total
        ]);
        $pdo->prepare('UPDATE Habitaciones SET disponible=0 WHERE habitacion_id=:hab')->execute([':hab' => $habId]);
        $pdo->commit();
        http_response_code(201);
        echo json_encode(['reserva_id' => (int)$pdo->lastInsertId(), 'total' => $total]);
        exit;
    }

    if ($m === 'PUT') {
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $id = (int)($d['reserva_id'] ?? 0);
        $estado = (string)($d['estado'] ?? '');
        if ($id <= 0 || !in_array($estado, ['confirmada', 'finalizada', 'cancelada'], true)) {
            http_response_code(400);
            echo json_encode(['error' => 'Estado inválido']);
            exit;
        }
        $pdo->beginTransaction();
        $sel = $pdo->prepare('SELECT habitacion_id FROM Reservas WHERE reserva_id=:id');
        $sel->execute([':id' => $id]);
        $habId = (int)$sel->fetchColumn();
        if ($habId <= 0) {
            $pdo->rollBack();
            http_response_code(404);
            echo json_encode(['error' => 'Reserva no encontrada']);
            exit;
        }
        $pdo->prepare('UPDATE Reservas SET estado=:estado WHERE reserva_id=:id')->execute([':estado' => $estado, ':id' => $id]);
        $disp = $estado === 'confirmada' ? 0 : 1;
        $pdo->prepare('UPDATE Habitaciones SET disponible=:disp WHERE habitacion_id=:hab')->execute([':disp' => $disp, ':hab' => $habId]);
        $pdo->commit();
        echo json_encode(['actualizado' => true, 'estado' => $estado]);
        exit;
    }

    if ($m === 'DELETE') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'ID inválido']);
            exit;
        }
        $pdo->beginTransaction();
        $sel = $pdo->prepare('SELECT habitacion_id, estado FROM Reservas WHERE reserva_id=:id FOR UPDATE');
        $sel->execute([':id' => $id]);
        $row = $sel->fetch();
        if (!$row) {
            $pdo->rollBack();
            http_response_code(404);
            echo json_encode(['error' => 'Reserva no encontrada']);
            exit;
        }
        $pdo->prepare('DELETE FROM Reservas WHERE reserva_id=:id')->execute([':id' => $id]);
        if ($row['estado'] === 'confirmada') {
            $pdo->prepare('UPDATE Habitaciones SET disponible=1 WHERE habitacion_id=:hab')->execute([':hab' => (int)$row['habitacion_id']]);
        }
        $pdo->commit();
        echo json_encode(['eliminado' => true]);
        exit;
    }

    http_response_code(405);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
