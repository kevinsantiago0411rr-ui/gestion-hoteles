# Sistema de Gestión de Hoteles (PHP PDO + MySQL)

Proyecto académico (**Evaluación Parcial 2**) implementado en **PHP (PDO)** y **MySQL** con interfaz web (`HotelSuite PMS`).

## Estructura
- `database/hotel_db.sql`: tablas `Habitaciones`, `Huespedes` y `Reservas` (con `hora_entrada` y `hora_salida`).
- `backend/config/Database.php`: conexión PDO a MySQL.
- `backend/api/habitaciones.php`: endpoints CRUD para habitaciones.
- `backend/api/huespedes.php`: endpoints CRUD para huéspedes y eliminación con limpieza de reservas asociadas.
- `backend/api/reservas.php`: creación, validación de cruce de fechas, cálculo de total, estados (`confirmada`, `finalizada`, `cancelada`) y eliminación.
- `backend/index.html`: panel web conectado a la API.

## Ejecución local (MAMP)
1. Importa `database/hotel_db.sql` en MySQL.
2. Publica `backend/` en `/Applications/MAMP/htdocs/gestion-hoteles-api/`.
3. Abre `http://localhost:8888/gestion-hoteles-api/`.
