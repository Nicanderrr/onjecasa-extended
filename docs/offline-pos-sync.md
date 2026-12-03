# Offline POS Sync

This setup lets the shop keep selling from the local XAMPP copy when internet is down, then push POS sales to the hosted Hostinger copy later.

## Local XAMPP Copy

Set these in `.env`:

```env
OFFLINE_POS_MODE=local
OFFLINE_POS_REMOTE_URL=https://your-real-hostinger-domain.com
OFFLINE_POS_SYNC_TOKEN=the-same-secret-token-used-on-hostinger
OFFLINE_POS_SOURCE_ID=ONJECASA-LOCAL-XAMPP
```

Run pending sync manually:

```bash
php artisan pos:sync-offline-sales
```

To automate it on the shop computer, run Laravel's scheduler every minute with Windows Task Scheduler:

```bash
php C:\xampp\htdocs\ONJECASA\artisan schedule:run
```

## Hostinger Copy

Set these in Hostinger `.env`:

```env
OFFLINE_POS_MODE=hosted
OFFLINE_POS_SYNC_TOKEN=the-same-secret-token-used-on-local-xampp
OFFLINE_POS_SOURCE_ID=ONJECASA-HOSTED
```

The hosted copy receives synced sales at:

```text
POST /api/pos/offline-sales
```

Sales are matched idempotently by `source_uuid`, and sale items are matched to hosted products by product barcode/code.

## One-click desktop Sync (Windows / XAMPP)

After configuring both installations above, the installer runs this once from the local project folder:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\deployment\desktop-sync\Install-Shortcut.ps1
```

This creates **Sync** on the current Windows user's desktop. Install it while signed in as the person who will use the POS. The project must remain inside the XAMPP `htdocs` directory; PHP is located relative to that installation.

The cashier connects to the internet and double-clicks **Sync**. A **Syncing sales...** window immediately shows an animated loading bar while the upload runs without a terminal window. The window stays responsive and shows the final result with a **Close** button. Keep the computer on until that message appears. Closing the window is disabled during the upload to prevent accidental interruption. Multiple clicks do not start another desktop sync. It uploads pending sales in batches until none remain, or stops with a retry message if a batch fails. Local sales remain saved. MySQL must already be running in XAMPP.

The installer can check configuration and database access without uploading sales:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\deployment\desktop-sync\Sync.ps1 -CheckOnly
```

This check does not validate the remote token or connectivity. Completion messages are recorded in `storage/logs/desktop-sync.log`; detailed sale failures are stored in `pos_orders.sync_error`. Tokens remain in `.env`, never in the shortcut. After editing `.env`, clear Laravel's configuration cache. Avoid running a scheduled or manual sync at the same time as desktop sync. If a sync is interrupted and leaves sales marked `syncing`, the installer must review those records before retrying them; the desktop tool reports this rather than claiming everything uploaded.
