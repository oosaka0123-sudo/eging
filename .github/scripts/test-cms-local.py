"""Run as a regular user with MariaDB, PHP PDO MySQL and Python 3.10+."""
import getpass
import http.cookiejar
import json
import os
from pathlib import Path
import re
import secrets
import shutil
import socket
from subprocess import DEVNULL, Popen, run
from tempfile import TemporaryDirectory
import time
from urllib.parse import urlencode
from urllib.request import build_opener, HTTPCookieProcessor, ProxyHandler

ROOT = Path(__file__).resolve().parents[2]


def ready(process, path):
    for _ in range(100):
        if process.poll() is not None:
            raise RuntimeError("Local service exited during startup")
        if path.exists():
            return
        time.sleep(.1)
    raise RuntimeError("Local service startup timed out")


def exercise(url, password):
    browser = build_opener(ProxyHandler({}), HTTPCookieProcessor(http.cookiejar.CookieJar()))

    def request(path, fields=None):
        data = urlencode(fields).encode() if fields else None
        with browser.open(url + path, data=data, timeout=5) as response:
            return response.read().decode()

    def token(path):
        return re.search(r'name="csrf" value="([^"]+)"', request(path))[1]

    assert json.loads(request('/health.php'))['db'] == 'ok'
    login = '/admin/login.php'
    assert '<title>CMS</title>' in request(login, dict(csrf=token(login), password=password))
    assert 'seed-gear' in request('/admin/gear.php')
    conditions = dict(season='spring', field_type='port', depth_band='mid', wind_band='low',
                      tide_phase='rising', target_size='large', time_of_day='day')
    rules = '/admin/rules.php'
    model = 'yamashita-k-basic'
    request(rules, dict(**conditions, csrf=token(rules), enabled=1, egi='test', model=model,
                        rationale='fixture'))
    result = json.loads(request('/api/simulate.php', conditions))
    assert result['detail_url'] == '/gear-compare-item.php?model=' + model
    assert 'エギ王 K' in request(result['detail_url'])
    assert json.loads(request('/api/simulate.php', dict(conditions, season='autumn')))['detail_url'] is None
    print('CMS login, seeded product, seven conditions, linked detail and legacy rule passed')


def test(tmp):
    base = os.environ.get('MARIADB_BASE', '/usr')
    opts = ['--no-defaults', '--basedir=' + base, '--datadir=' + str(tmp / 'data')]
    sock = str(tmp / 'local.sock')
    run(['mariadb-install-db', *opts, '--skip-test-db'], check=True, stdout=DEVNULL)
    db = Popen(['mariadbd', *opts, '--skip-networking', '--socket=' + sock,
                '--pid-file=' + str(tmp / 'server.pid')], stderr=DEVNULL)
    try:
        ready(db, tmp / 'server.pid')
        sql = 'CREATE DATABASE fixture CHARACTER SET utf8mb4; USE fixture;\n'
        sql += (ROOT / 'database/schema.sql').read_text()
        sql += """
        INSERT INTO gear_items(slug,type,brand,name) VALUES('seed-gear','egi','test','seed-gear');
        INSERT INTO simulator_rules(season,output,rationale) VALUES('autumn','{}','legacy');
        """
        run(['mariadb', '--no-defaults', '--protocol=socket', '--socket=' + sock],
            input=sql, text=True, check=True)
        for folder in ['app', 'public']:
            shutil.copytree(ROOT / folder, tmp / folder, ignore=shutil.ignore_patterns('_private'))
        (tmp / 'config').mkdir()
        (tmp / 'config/config.php').write_text("""<?php
return ['db'=>['host'=>'localhost','name'=>'fixture','user'=>getenv('TEST_USER'),'pass'=>''],
        'admin_password_hash'=>password_hash(getenv('TEST_PASSWORD'), PASSWORD_DEFAULT)];
""")
        with socket.socket() as s:
            s.bind(('127.0.0.1', 0))
            address = '127.0.0.1:' + str(s.getsockname()[1])
        password = secrets.token_urlsafe()
        web = Popen(['php', '-d', 'pdo_mysql.default_socket=' + sock, '-S', address, '-t', 'public'],
                    cwd=tmp, env=dict(os.environ, TEST_PASSWORD=password, TEST_USER=getpass.getuser()),
                    stderr=DEVNULL)
        try:
            for _ in range(100):
                if web.poll() is not None:
                    raise RuntimeError('PHP exited during startup')
                with socket.socket() as probe:
                    if probe.connect_ex(('127.0.0.1', int(address.split(':')[1]))) == 0:
                        break
                time.sleep(.05)
            exercise('http://' + address, password)
        finally:
            web.terminate()
            web.wait()
    finally:
        db.terminate()
        db.wait()


if __name__ == '__main__':
    if not __debug__ or os.getuid() == 0:
        raise SystemExit('Run as a regular user with assertions enabled')
    with TemporaryDirectory() as directory:
        test(Path(directory))
