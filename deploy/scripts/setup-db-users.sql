-- SIM PKL: databases and least-privilege MySQL users.
-- Run as an admin account (Laragon root). Placeholders are replaced by
-- deploy/scripts/setup-db-users.ps1 so the file is safe to commit.
--
-- Grant model (TRD §17.6):
--   sim_migrate -> DDL owner, every migration runs with this account.
--   sim_app     -> runtime account. SELECT, INSERT everywhere; UPDATE/DELETE
--                  per table through deploy/scripts/grant-app-dml.sql, which
--                  deliberately skips audit_logs (append-only, BR-70/KT-21).
--                  A db-level UPDATE/DELETE grant cannot be narrowed later in
--                  MySQL, hence the two-step grant.

CREATE DATABASE IF NOT EXISTS sim_pkl CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE IF NOT EXISTS sim_pkl_test CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE USER IF NOT EXISTS 'sim_migrate'@'localhost' IDENTIFIED BY '{{MIGRATE_PASSWORD}}';
ALTER USER 'sim_migrate'@'localhost' IDENTIFIED BY '{{MIGRATE_PASSWORD}}';
CREATE USER IF NOT EXISTS 'sim_app'@'localhost' IDENTIFIED BY '{{APP_PASSWORD}}';
ALTER USER 'sim_app'@'localhost' IDENTIFIED BY '{{APP_PASSWORD}}';

GRANT ALL PRIVILEGES ON sim_pkl.* TO 'sim_migrate'@'localhost';
GRANT ALL PRIVILEGES ON sim_pkl_test.* TO 'sim_migrate'@'localhost';

-- Reset first so re-running rotates to the documented grant model.
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'sim_app'@'localhost';

GRANT SELECT, INSERT ON sim_pkl.* TO 'sim_app'@'localhost';
GRANT SELECT, INSERT ON sim_pkl_test.* TO 'sim_app'@'localhost';

FLUSH PRIVILEGES;
