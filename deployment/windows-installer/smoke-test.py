"""Exercise the compiled installer in an isolated directory, with no live sync uploads.

Run only on a development PC with port 8000/33067 free and no installed ONJECASA
package (the installer AppId is shared with the real package).
"""
import argparse
import hashlib
import http.cookiejar
import json
import os
from pathlib import Path
import re
import secrets
import subprocess
import tempfile
import urllib.parse
import urllib.request

parser = argparse.ArgumentParser()
parser.add_argument('installer', type=Path)
parser.add_argument('destination', type=Path)
args = parser.parse_args()
destination = args.destination.resolve()
if destination.exists():
    raise SystemExit('Use a new, empty smoke-test destination; never an existing installation.')
desktop = Path(os.environ['USERPROFILE']) / 'Desktop'
before = {p.name: hashlib.sha256(p.read_bytes()).hexdigest() for p in [desktop/'ONJECASA.lnk', desktop/'Sync.lnk'] if p.exists()}

def run(command, **kwargs):
    # Background Windows services can inherit pipe handles after PowerShell exits.
    # Files let us wait for the launcher itself without waiting for those services.
    with tempfile.TemporaryFile() as output:
        result = subprocess.run([str(x) for x in command], stdout=output, stderr=output,
                                creationflags=subprocess.CREATE_NO_WINDOW, timeout=600, **kwargs)
        output.seek(0)
        message = output.read().decode('utf-8', errors='replace').strip()
    if result.returncode:
        raise RuntimeError(message)
    return message

run([args.installer.resolve(), '/VERYSILENT', '/SUPPRESSMSGBOXES', '/NORESTART', '/NOICONS', '/TASKS=', '/DIR='+str(destination), '/GROUP=ONJECASA Installer Test'])
print('Compiled EXE installed successfully', flush=True)
assert not (destination/'app/.env').exists()
assert not (destination/'data/mysql').exists()
settings = {'shop':'Installer Smoke Shop', 'branch':'SMOKETEST', 'name':'Smoke Administrator',
            'email':'smoke-admin@example.test', 'password':secrets.token_urlsafe(24),
            'remote':'https://onjecasasupermarket.com', 'token':''}
input_path = destination.parent/'smoke-setup-input.json'
input_path.write_text(json.dumps(settings), encoding='utf-8')
ps = ['powershell.exe', '-NoProfile', '-ExecutionPolicy', 'Bypass', '-File']
try:
    print(run(ps+[destination/'Setup.ps1', '-InputFile', input_path]), flush=True)
finally:
    input_path.unlink(missing_ok=True)
assert (destination/'data/configured').exists()
env_hash = hashlib.sha256((destination/'app/.env').read_bytes()).hexdigest()
print(run(ps+[destination/'Start.ps1', '-NoBrowser', '-NoUi']), flush=True)
print(run(ps+[destination/'Start.ps1', '-NoBrowser', '-NoUi']), flush=True)
image_probe = destination/'app/storage/app/public/installer-probe.txt'
image_probe.write_text('public storage works', encoding='utf-8')
try:
    assert urllib.request.urlopen('http://127.0.0.1:8000/storage/installer-probe.txt', timeout=30).read() == b'public storage works'
finally:
    image_probe.unlink()
client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
page = client.open('http://127.0.0.1:8000/login', timeout=30).read().decode()
token = re.search(r'name="_token" value="([^"]+)"', page).group(1)
body = urllib.parse.urlencode({'_token':token, 'email':settings['email'], 'password':settings['password']}).encode()
response = client.open('http://127.0.0.1:8000/login', body, timeout=30)
assert response.url.endswith('/superadmin')
for url, phrase in [('products','Export Products + Images'),('products-import','Import Product Backup')]:
    page = client.open('http://127.0.0.1:8000/pos-admin/'+url, timeout=30).read().decode()
    assert phrase in page
print('Administrator login and catalog pages passed', flush=True)
backup = client.open('http://127.0.0.1:8000/pos-admin/products-backup', timeout=30).read()
import io, zipfile
with zipfile.ZipFile(io.BytesIO(backup)) as archive:
    manifest = json.loads(archive.read('catalog.json'))
    assert manifest['products'] == []
print('Empty product catalog export verified', flush=True)
result = subprocess.run([*ps, str(destination/'Sync.ps1'), '-CheckOnly'], capture_output=True, text=True, creationflags=subprocess.CREATE_NO_WINDOW, timeout=90)
assert result.returncode == 1 and 'sync token' in result.stdout
print('Missing sync token reports setup required; no sales uploaded', flush=True)
run(ps+[destination/'Stop.ps1', '-Quiet'])
print(run(ps+[destination/'Start.ps1', '-NoBrowser', '-NoUi']), flush=True)
assert hashlib.sha256((destination/'app/.env').read_bytes()).hexdigest() == env_hash
run(ps+[destination/'Stop.ps1', '-Quiet'])
print('Stop/restart preserved configuration', flush=True)
run([destination/'unins000.exe', '/VERYSILENT', '/SUPPRESSMSGBOXES', '/NORESTART'])
assert (destination/'data/mysql').exists()
assert (destination/'data/configured').exists()
assert hashlib.sha256((destination/'app/.env').read_bytes()).hexdigest() == env_hash
assert not (destination/'Start.ps1').exists()
for name, digest in before.items():
    assert hashlib.sha256((desktop/name).read_bytes()).hexdigest() == digest
print('Uninstall preserved data/settings; existing desktop shortcuts unchanged', flush=True)
