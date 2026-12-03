# Desktop startup

Double-click **ONJECASA** on the desktop. A loading window appears while Apache and MySQL start. The XAMPP control panel opens, and the default browser opens **http://127.0.0.1:8000** once the Laravel health check succeeds.

The shortcut reuses the XAMPP processes and project server it already started. It reports port conflicts rather than stopping other programs. Services remain running after the browser closes; use the shortcut again to reopen the project. Restarting Windows stops the local server; double-click the shortcut after signing in again.

## Installer

Keep the project inside the XAMPP `htdocs` folder with dependencies, `.env`, database and migrations already configured. This launcher uses the standard Apache port 80 and MySQL port 3306. It uses XAMPP PHP's local server with Laravel's bundled router on port 8000, bound only to 127.0.0.1.

Run once from the project directory while signed in as the intended Windows user:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\deployment\desktop-start\Install-Shortcut.ps1
```

For a startup check without opening the browser or loading window (this still starts the services and XAMPP):

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\deployment\desktop-start\Start.ps1 -NoBrowser -NoUi
```

Project server diagnostics are in `storage/logs/desktop-server.log` and `storage/logs/desktop-server-error.log`. A passing health check confirms Laravel responds, but does not validate database credentials or sync configuration. The separate **Sync** shortcut uploads offline sales.
