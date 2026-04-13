-- ======================================================
-- Datos de prueba para tests de integración E2E
-- Ejecutar en phpMyAdmin (pestaña SQL)
-- Estructura: agendaya.mx (producción Neubox)
-- ======================================================

-- 1. Usuario de prueba
INSERT INTO users (nombre, email, telefono, password, email_verified_at, created_at, updated_at)
VALUES ('Test Usuario', 'test@example.com', '+525512345678', '$2y$12$pghLEqEsd6GARJq5tB2YBusWCMW1eGQxDIbQcrVSXSAj7yyImBGHS', NOW(), NOW(), NOW())
ON DUPLICATE KEY UPDATE nombre='Test Usuario', telefono='+525512345678', updated_at=NOW();

-- 2. Negocio de prueba
INSERT INTO businesses (nombre, razon_social, rfc, telefono, email, categoria, estado, plan, created_at, updated_at)
VALUES ('Peluquería Estilos', 'Peluquería Estilos S.A.', 'PES123456ABC', '+5255123456', 'negocio@test.com', 'Peluquería', 'approved', 'basic', NOW(), NOW())
ON DUPLICATE KEY UPDATE estado='approved', updated_at=NOW();

-- 3. Rol NEGOCIO_ADMIN (Spatie Permission: usa 'name', no 'nombre')
INSERT IGNORE INTO roles (name, description, guard_name, created_at, updated_at)
VALUES ('business_admin', 'Administrador de Negocio', 'api', NOW(), NOW());

-- 4. Asignar rol al usuario sobre el negocio
SET @user_id = (SELECT id FROM users WHERE email = 'test@example.com');
SET @business_id = (SELECT id FROM businesses WHERE nombre = 'Peluquería Estilos');
SET @role_id = (SELECT id FROM roles WHERE name = 'business_admin');

INSERT IGNORE INTO business_user_roles (user_id, business_id, role_id, created_at, updated_at)
VALUES (@user_id, @business_id, @role_id, NOW(), NOW());

-- 5. Sucursal
INSERT IGNORE INTO business_locations (business_id, nombre, direccion, ciudad, estado_geografico, codigo_postal, zona_horaria, activo, created_at, updated_at)
VALUES (@business_id, 'Sucursal Centro', 'Calle Principal 123, Col. Centro', 'México', 'CDMX', '06500', 'America/Mexico_City', 1, NOW(), NOW());

SET @location_id = (SELECT id FROM business_locations WHERE business_id = @business_id AND nombre = 'Sucursal Centro');

-- 6. Servicios
INSERT IGNORE INTO services (business_id, nombre, descripcion, duracion_minutos, precio, buffer_pre_minutos, buffer_post_minutos, requiere_confirmacion, activo, created_at, updated_at)
VALUES
    (@business_id, 'Corte de Cabello', 'Corte básico de cabello', 30, 150.00, 5, 5, 0, 1, NOW(), NOW()),
    (@business_id, 'Tinte', 'Tinte completo', 60, 350.00, 10, 5, 0, 1, NOW(), NOW()),
    (@business_id, 'Peinado', 'Peinado especial', 45, 200.00, 5, 5, 0, 1, NOW(), NOW());

SET @service1 = (SELECT id FROM services WHERE business_id = @business_id AND nombre = 'Corte de Cabello');
SET @service2 = (SELECT id FROM services WHERE business_id = @business_id AND nombre = 'Tinte');
SET @service3 = (SELECT id FROM services WHERE business_id = @business_id AND nombre = 'Peinado');

-- 7. Empleados
INSERT IGNORE INTO employees (business_id, nombre, email, telefono, estado, created_at, updated_at)
VALUES
    (@business_id, 'María García', 'maria@peluqueria.test', '+5255111111', 'disponible', NOW(), NOW()),
    (@business_id, 'Carlos López', 'carlos@peluqueria.test', '+5255222222', 'disponible', NOW(), NOW());

SET @emp1 = (SELECT id FROM employees WHERE business_id = @business_id AND email = 'maria@peluqueria.test');
SET @emp2 = (SELECT id FROM employees WHERE business_id = @business_id AND email = 'carlos@peluqueria.test');

-- 8. Asignar servicios a empleados
INSERT IGNORE INTO employee_services (employee_id, service_id, created_at)
VALUES
    (@emp1, @service1, NOW()), (@emp1, @service2, NOW()), (@emp1, @service3, NOW()),
    (@emp2, @service1, NOW()), (@emp2, @service2, NOW()), (@emp2, @service3, NOW());

-- 9. Horarios (Lunes=1 a Sábado=6, 9am-6pm)
INSERT IGNORE INTO schedule_templates (business_location_id, dia_semana, hora_apertura, hora_cierre, activo, created_at, updated_at)
VALUES
    (@location_id, 1, '09:00:00', '18:00:00', 1, NOW(), NOW()),
    (@location_id, 2, '09:00:00', '18:00:00', 1, NOW(), NOW()),
    (@location_id, 3, '09:00:00', '18:00:00', 1, NOW(), NOW()),
    (@location_id, 4, '09:00:00', '18:00:00', 1, NOW(), NOW()),
    (@location_id, 5, '09:00:00', '18:00:00', 1, NOW(), NOW()),
    (@location_id, 6, '09:00:00', '18:00:00', 1, NOW(), NOW());

-- ======================================================
-- RESUMEN DE DATOS CREADOS:
-- Email: test@example.com
-- Contraseña: password123
-- Negocio: Peluquería Estilos
-- Servicios: Corte de Cabello, Tinte, Peinado
-- Empleados: María García, Carlos López
-- Horarios: Lun-Sáb 9am-6pm
-- ======================================================
