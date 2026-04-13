-- NEGOCIO_MANAGER users without location_id assignment
SELECT
    u.id AS user_id,
    u.nombre,
    u.email,
    bur.business_id,
    r.nombre AS role_name
FROM business_user_roles bur
JOIN users u ON u.id = bur.user_id
JOIN roles r ON r.id = bur.role_id
WHERE r.nombre = 'NEGOCIO_MANAGER'
  AND bur.location_id IS NULL
  AND bur.deleted_at IS NULL;

-- Managers with location_id not belonging to their business_id
SELECT
    bur.id AS assignment_id,
    u.id AS user_id,
    u.nombre,
    u.email,
    bur.business_id,
    bur.location_id,
    bl.business_id AS location_business_id
FROM business_user_roles bur
JOIN users u ON u.id = bur.user_id
JOIN roles r ON r.id = bur.role_id
JOIN business_locations bl ON bl.id = bur.location_id
WHERE r.nombre = 'NEGOCIO_MANAGER'
  AND bur.business_id != bl.business_id
  AND bur.deleted_at IS NULL;

-- Duplicate manager assignments (same user, same location)
SELECT
    bur.user_id,
    bur.location_id,
    bur.business_id,
    COUNT(*) AS duplicate_count
FROM business_user_roles bur
JOIN roles r ON r.id = bur.role_id
WHERE r.nombre = 'NEGOCIO_MANAGER'
  AND bur.location_id IS NOT NULL
  AND bur.deleted_at IS NULL
GROUP BY bur.user_id, bur.location_id, bur.business_id
HAVING COUNT(*) > 1;