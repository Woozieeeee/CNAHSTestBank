   # Legacy migrations archive

This folder stores archived migration scripts that have been superseded by newer ones but are retained for historical reference.

- 20250819004504_create_resource_access_logs.sql → replaced by database/migrations/20250820_04_create_resource_access_logs.sql.

Notes:
- The original file under database/migrations/ remains in the repo for now. It uses CREATE TABLE IF NOT EXISTS and is safe if executed, but the newer create migration is the single source of truth.
- Future cleanups may remove the older file from the migrations directory once all environments have upgraded.
