-- Upgrade database yang sudah ada tanpa php artisan migrate.
-- Jalankan pada bus_ticketing dan bus_ticketing_test.

DROP PROCEDURE IF EXISTS opencode_add_fleet_column;

DELIMITER //
CREATE PROCEDURE opencode_add_fleet_column(
  IN p_column VARCHAR(64),
  IN p_definition VARCHAR(255)
)
BEGIN
  IF NOT EXISTS (
    SELECT 1
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'buses'
      AND COLUMN_NAME = p_column
  ) THEN
    SET @sql = CONCAT('ALTER TABLE buses ADD COLUMN ', p_column, ' ', p_definition, ' AFTER plate_number');
    PREPARE stmt FROM @sql;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
  END IF;
END//
DELIMITER ;

CALL opencode_add_fleet_column('manufacturer', 'VARCHAR(80) NULL');
CALL opencode_add_fleet_column('vehicle_model', 'VARCHAR(120) NULL');
CALL opencode_add_fleet_column('model_year', 'SMALLINT UNSIGNED NULL');

DROP PROCEDURE IF EXISTS opencode_add_fleet_column;
