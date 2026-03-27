# Super Admin → System Settings

## Setup

1. **Run DB Migration**  
   Import [config/migrations/20250530_create_settings_tables.sql](cci:7://file:///c:/xampp2/htdocs/NewFolder/config/migrations/20250530_create_settings_tables.sql:0:0-0:0) in your MySQL.

2. **Place Language Files**  
   - [config/lang/en.php](cci:7://file:///c:/xampp2/htdocs/NewFolder/config/lang/en.php:0:0-0:0)  
   - `config/lang/tl.php`  

3. **Backend**  
   - `super_admin/backend/system_settings_backend.php` now handles both system & security.  
   - `super_admin/backend/security_settings_backend.php` only defines funcs.  

4. **View**  
   - [super_admin/frontend/views/system_settings.php](cci:7://file:///c:/xampp2/htdocs/NewFolder/super_admin/frontend/views/system_settings.php:0:0-0:0)  
     – loads defaults & overrides, posts to back-end.  

5. **Localization** (optional)  
   In [system_settings.php](cci:7://file:///c:/xampp2/htdocs/NewFolder/super_admin/frontend/views/system_settings.php:0:0-0:0), you can load:
   ```php
   $lang = include __DIR__ . '/../../../config/lang/' . $settings['default_locale'] . '.php';