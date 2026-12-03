"""Build a clean, self-contained installer. Never reads the development .env/database."""
import argparse
import hashlib
import json
import shutil
import subprocess
from datetime import datetime
from pathlib import Path

REPO = Path(__file__).resolve().parents[2]
SOURCE = Path(__file__).resolve().parent

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--php', type=Path, default=Path('C:/xampp/php'))
    parser.add_argument('--mariadb', type=Path, required=True)
    parser.add_argument('--compiler', type=Path, required=True)
    parser.add_argument('--stage-only', action='store_true')
    args = parser.parse_args()
    output = REPO / 'outputs' / ('windows-installer-' + datetime.now().strftime('%Y%m%d-%H%M%S'))
    stage = output / 'payload'
    app = stage / 'app'
    app.mkdir(parents=True)
    print(f'Copying application to {stage}', flush=True)

    def ignore(folder, names):
        return [name for name in names if name in {'.git', 'node_modules', 'tests', '.env', '.env.backup', 'hot'}
                or name.endswith(('.log', '.sql', '.sqlite', '.bak')) or Path(folder, name).is_symlink()
                or 'backup' in name.lower()]

    for folder in ('app', 'config', 'resources', 'routes', 'vendor'):
        shutil.copytree(REPO / folder, app / folder, ignore=ignore)
    for folder in ('migrations',):
        shutil.copytree(REPO / 'database' / folder, app / 'database' / folder, ignore=ignore)
    (app / 'bootstrap' / 'cache').mkdir(parents=True)
    for path in (REPO / 'bootstrap').glob('*.php'):
        shutil.copy2(path, app / 'bootstrap' / path.name)
    public = app / 'public'
    def public_ignore(folder, names):
        excluded = ignore(folder, names)
        if Path(folder) == REPO / 'public':
            excluded += [n for n in names if n in {'storage', 'uploads', 'upload'}]
        if Path(folder) == REPO / 'public/assets/admin/img':
            excluded += [n for n in names if n in {'products', 'settings'}]
        return excluded
    shutil.copytree(REPO / 'public', public, ignore=public_ignore)
    for name in ('artisan', 'composer.json', 'composer.lock'):
        shutil.copy2(REPO / name, app / name)
    for folder in ('storage/logs', 'storage/app/public', 'storage/framework/cache/data', 'storage/framework/views', 'storage/framework/sessions'):
        (app / folder).mkdir(parents=True, exist_ok=True)
    php = stage / 'runtime/php'
    print('Copying PHP and MariaDB runtimes', flush=True)
    php.mkdir(parents=True)
    for path in args.php.iterdir():
        if path.suffix.lower() == '.dll' or path.name in {'php.exe', 'php-win.exe', 'license.txt', 'readme-redist-bins.txt'}:
            shutil.copy2(path, php / path.name)
    shutil.copytree(args.php / 'ext', php / 'ext')
    # App-local redistributable runtime DLLs supplied with the installed XAMPP distribution.
    for name in ('vcruntime140.dll', 'vcruntime140_1.dll', 'msvcp140.dll'):
        shutil.copy2(Path('C:/xampp/mysql/bin') / name, php / name)
    shutil.copy2(Path('C:/xampp/apache/bin/curl-ca-bundle.crt'), php / 'cacert.pem')
    (php / 'php.ini').write_text('''[PHP]
extension_dir="${ONJECASA_PHP_EXT}"
extension=curl
extension=fileinfo
extension=gd
extension=intl
extension=mbstring
extension=mysqli
extension=openssl
extension=pdo_mysql
extension=zip
extension=sodium
memory_limit=512M
max_execution_time=300
upload_max_filesize=2048M
post_max_size=2100M
date.timezone=Africa/Accra
display_errors=Off
log_errors=On
expose_php=Off
curl.cainfo="${ONJECASA_CA}"
openssl.cafile="${ONJECASA_CA}"
''', encoding='utf-8')
    mysql = stage / 'runtime/mysql'
    mysql.mkdir(parents=True)
    for folder in ('bin', 'lib', 'share'):
        if (args.mariadb / folder).exists():
            shutil.copytree(args.mariadb / folder, mysql / folder, ignore=ignore)
    for path in args.mariadb.iterdir():
        if path.is_file(): shutil.copy2(path, mysql / path.name)
    # Some distributions need the same app-local VC runtime files.
    for name in ('vcruntime140.dll', 'vcruntime140_1.dll', 'msvcp140.dll'):
        if not (mysql / 'bin' / name).exists(): shutil.copy2(php / name, mysql / 'bin' / name)
    for path in SOURCE.iterdir():
        if path.suffix in {'.ps1', '.php', '.vbs', '.txt'}:
            shutil.copy2(path, stage / path.name)
    shutil.copy2(REPO / 'deployment/desktop-start/onj.ico', stage / 'onj.ico')
    sync = (REPO / 'deployment/desktop-sync/Sync.ps1').read_text(encoding='utf-8-sig')
    start = sync.index('$root = ')
    end = sync.index('$mutex = ')
    sync = sync[:start] + '. "$PSScriptRoot\\Runtime.ps1"\n$root = $AppRoot\n' + sync[end:]
    sync = sync.replace("if (!$CheckOnly) { Show-Loading }", "if (!$CheckOnly) { Show-Loading }\n    Start-Database")
    (stage / 'Sync.ps1').write_text(sync, encoding='utf-8')
    shutil.copy2(REPO / 'deployment/desktop-sync/sync.php', stage / 'sync.php')
    syncphp = (stage / 'sync.php').read_text(encoding='utf-8')
    syncphp = syncphp.replace('dirname(__DIR__, 2)', "(__DIR__.'/app')").replace('Make sure MySQL is running in XAMPP, then try again.', 'Open ONJECASA and try again.')
    (stage / 'sync.php').write_text(syncphp, encoding='utf-8')
    (stage / 'THIRD-PARTY.txt').write_text('PHP: bundled license.txt and readme-redist-bins.txt in runtime/php.\nMariaDB: bundled COPYING and third-party notices in runtime/mysql.\nMariaDB source: https://archive.mariadb.org/mariadb-11.4.14/source/\nComposer dependency licenses are included in app/vendor.\nInno Setup compiler: https://jrsoftware.org/\n', encoding='utf-8')
    assert not (app / '.env').exists()
    assert not (mysql / 'data').exists()
    assert not list((app / 'storage').rglob('*.*'))
    files = [p for p in stage.rglob('*') if p.is_file()]
    print(f'Inventorying {len(files)} clean payload files', flush=True)
    manifest = {str(path.relative_to(stage)).replace('\\', '/'): path.stat().st_size for path in files}
    (output / 'payload-manifest.json').write_text(json.dumps(manifest, indent=2), encoding='utf-8')
    print(f'STAGED {stage}', flush=True)
    if not args.stage_only:
        with (output / 'compiler.log').open('w', encoding='utf-8') as log:
            subprocess.run([str(args.compiler), '/Qp', '/DPayload=' + str(stage), '/O' + str(output), str(SOURCE / 'installer.iss')], stdout=log, stderr=subprocess.STDOUT, check=True)
        exe = output / 'ONJECASA-Setup.exe'
        (output / 'ONJECASA-Setup.sha256').write_text(hashlib.sha256(exe.read_bytes()).hexdigest() + '  ONJECASA-Setup.exe\n')
        print(f'BUILT {exe}', flush=True)

if __name__ == '__main__':
    main()
