"""Isolated HTTP acceptance tests. Requires PHP with pdo_sqlite and mbstring."""
import argparse
from contextlib import closing
import http.cookiejar
import json
import os
from pathlib import Path
import re
import shutil
import socket
import sqlite3
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = Path(__file__).resolve().parents[1]


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


class Client:
    def __init__(self, base):
        self.base = base
        self.opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()), NoRedirect())

    def request(self, route, data=None):
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        try:
            response = self.opener.open(self.base + '/?'+ urllib.parse.urlencode(route), body, timeout=10)
        except urllib.error.HTTPError as error:
            response = error
        with response:
            return response.status, response.read().decode('utf-8'), response.headers

    def token(self, page, **params):
        code, html, _ = self.request({'page': page, **params})
        require(code == 200, f'GET {page}: {code}')
        match = re.search(r'name="csrf" value="([^"]+)"', html)
        require(match is not None, f'No CSRF token on {page}')
        return match.group(1)

    def login(self, name, password='test-password-20'):
        return self.request({'page': 'login'}, {
            'csrf': self.token('login'), 'email': name+'@example.test', 'password': password})[0]


def require(condition, detail='Unexpected result'):
    if not condition:
        raise AssertionError(detail)


def run(base, db):
    results = []
    clients = {name: Client(base) for name in ['tester', 'developer', 'customer', 'admin', 'other']}
    for name, client in clients.items():
        require(client.login(name) == 303, f'Fixture login failed: {name}')
    tester, developer, customer, admin, other = (clients[n] for n in clients)
    guest = Client(base)

    def sql(query, args=()):
        with closing(sqlite3.connect(db)) as connection:
            return connection.execute(query, args).fetchall()

    def post(client, page, data, **params):
        return client.request({'page': page, **params}, data)[0]

    def form(client, page, data, **params):
        return post(client, page, {'csrf': client.token(page, **params), **data}, **params)

    def case(name, expected, fn):
        try:
            actual = fn()
            require(actual == expected, f'{actual!r} != {expected!r}')
            result = {'case': name, 'expected': str(expected), 'actual': str(actual), 'passed': True}
        except Exception as error:
            result = {'case': name, 'expected': str(expected), 'actual': str(error), 'passed': False}
        results.append(result)
        print(('OK ' if result['passed'] else 'FAIL ') + name, flush=True)

    def get(client, page, **params):
        return client.request({'page': page, **params})[0]

    case('Доступ гостя к панели', 303, lambda: get(guest, 'dashboard'))
    case('Неверный пароль', 200, lambda: Client(base).login('tester', 'wrong-password'))
    case('Дубликат email', 200, lambda: form(guest, 'register',
        {'email':'TESTER@example.test', 'password':'test-password-20'}))
    case('Регистрация', 303, lambda: form(guest, 'register',
        {'email':'new@example.test', 'password':'test-password-20', 'role':'admin'}))
    case('Роль из POST игнорируется', [('tester',)], lambda: sql(
        "SELECT role FROM users WHERE email='new@example.test'"))
    case('CSRF входа', 400, lambda: post(guest, 'login', {'email':'tester@example.test', 'password':'test-password-20'}))
    case('Вход с новой учётной записью', 303, lambda: form(guest, 'login', {
        'email':'new@example.test','password':'test-password-20'}))
    case('Выход', 303, lambda: post(guest, 'logout', {'csrf':guest.token('dashboard')}))
    case('Сессия завершена', 303, lambda: get(guest, 'dashboard'))
    case('Заказчик не создаёт проект', 403, lambda: get(customer, 'project-new'))
    case('Подмена ID проекта', 403, lambda: get(other, 'project-edit', id=1))
    case('Подмена ID проекта при POST', 403, lambda: post(other, 'project-edit',
        {'csrf':other.token('project-new'),'name':'Чужой'}, id=1))
    case('Создание проекта', 303, lambda: form(tester, 'project-new', {'name':'Тестовый проект'}))
    case('Просмотр проекта', 200, lambda: get(tester, 'project-view', id=4))
    case('Редактирование проекта', 303, lambda: form(tester, 'project-edit', {'name':'Обновлённый'}, id=4))
    case('Администратор редактирует чужой проект', 303, lambda: form(admin, 'project-edit', {'name':'Web'}, id=2))
    case('Запрет удаления проекта с дефектами', 409, lambda: post(tester, 'project-delete',
        {'csrf':tester.token('project-new')}, id=1))
    case('Удаление пустого проекта', 303, lambda: form(tester, 'project-delete', {}, id=4))
    case('CSRF проекта', 400, lambda: post(tester, 'project-new', {'name':'bad', 'csrf':'bad'}))
    fields = {'project':'1','title':'<script>alert(1)</script>', 'description':'Описание',
              'steps':'Шаги','expected_result':'Ожидание','actual_result':'Факт','priority':'high','assignee':'2'}
    case('Создание дефекта', 303, lambda: form(tester, 'bug-create', fields))
    case('Проверка проекта дефекта', 422, lambda: form(tester, 'bug-create', {**fields,'project':'99999'}))
    case('Заказчик не создаёт дефект', 403, lambda: get(customer, 'bug-create'))
    case('Разработчик не создаёт дефект', 403, lambda: get(developer, 'bug-create'))
    case('Назначить можно только разработчика', 422, lambda: form(tester, 'bug-create', {**fields,'assignee':'3'}))
    case('Разработчик не меняет назначение', 403, lambda: form(developer, 'bug-edit',
        {**fields,'assignee':'1'}, id=23))
    case('Подмена ID дефекта при редактировании', 403, lambda: get(other, 'bug-edit', id=1))
    case('Подмена ID дефекта при POST', 403, lambda: post(other, 'bug-edit',
        {'csrf':other.token('bug-create'), **fields}, id=1))
    case('Администратор редактирует дефект', 303, lambda: form(admin, 'bug-edit', {**fields,'title':'Админ','assignee':''}, id=1))
    case('HTML в карточке экранирован', True, lambda: '&lt;script&gt;' in tester.request({'page':'bug-view','id':24})[1]
         and '<script>' not in tester.request({'page':'bug-view','id':24})[1])
    case('Несуществующая карточка', 404, lambda: get(tester, 'bug-view', id=99999))
    case('Допустимый переход', 303, lambda: form(tester, 'bug-view', {'operation':'status','status':'Review'}, id=1))
    case('Недопустимый переход', 403, lambda: form(tester, 'bug-view', {'operation':'status','status':'Closed'}, id=1))
    case('CSRF смены статуса', 400, lambda: post(tester, 'bug-view',
        {'csrf':'bad','operation':'status','status':'Confirmed'}, id=1))
    case('Заказчик не меняет статус', 403, lambda: form(customer, 'bug-view', {'operation':'status','status':'Confirmed'}, id=1))
    case('Подтверждение дефекта', 303, lambda: form(tester, 'bug-view', {'operation':'status','status':'Confirmed'}, id=1))
    case('Разработчик не меняет чужой дефект', 403, lambda: form(developer, 'bug-view', {'operation':'status','status':'In Progress'}, id=1))
    case('Назначение разработчика', 303, lambda: form(tester, 'bug-edit', fields, id=1))
    case('Назначенный разработчик начинает работу', 303, lambda: form(developer, 'bug-view',
        {'operation':'status','status':'In Progress'}, id=1))
    case('Разработчик отмечает исправление', 303, lambda: form(developer, 'bug-view', {'operation':'status','status':'Fixed'}, id=1))
    case('Тестер закрывает дефект', 303, lambda: form(tester, 'bug-view', {'operation':'status','status':'Closed'}, id=1))
    case('История содержит пять переходов', 5, lambda: sql('SELECT COUNT(*) FROM bug_history WHERE bug_id=1')[0][0])
    case('Пустой комментарий отклонён', 422, lambda: form(customer, 'bug-view', {'operation':'comment','body':'  '}, id=1))
    case('Комментарий заказчика', 303, lambda: form(customer, 'bug-view', {'operation':'comment','body':'<img src=x onerror=alert(1)>'}, id=1))
    case('Автор и дата комментария', [('customer@example.test', 1)], lambda: sql(
        'SELECT u.email,c.created_at IS NOT NULL FROM comments c JOIN users u ON u.id=c.author_id WHERE c.bug_id=1'))
    case('XSS комментария экранирован', True, lambda: '&lt;img src=x' in tester.request({'page':'bug-view','id':1})[1])
    case('CSRF комментария', 400, lambda: post(customer, 'bug-view', {'csrf':'bad','operation':'comment','body':'x'}, id=1))
    case('SQLi в поиске', True, lambda: 'Найдено дефектов — 0.' in
        tester.request({'page':'bugs','q':"' OR 1=1 --"})[1])
    case('SQLi в сортировке', 400, lambda: get(tester, 'bugs', sort='date; DROP TABLE bugs'))
    case('Некорректный фильтр', 400, lambda: get(tester, 'bugs', status='invalid'))
    case('Пагинация', True, lambda: 'Страница 2 из' in tester.request({'page':'bugs','p':'2'})[1])
    case('Комбинация фильтров', True, lambda: 'Найдено дефектов — 1.' in tester.request(
        {'page':'bugs','status':'Closed','project':'1','priority':'high'})[1])
    case('Dashboard совпадает с SQLite', True, lambda:
        f'<strong class="metric">{sql("SELECT COUNT(*) FROM bugs")[0][0]}</strong>' in
        tester.request({'page':'dashboard'})[1])
    case('Целостность SQLite', [('ok',)], lambda: sql('PRAGMA integrity_check'))
    case('Внешние ключи SQLite', [], lambda: sql('PRAGMA foreign_key_check'))
    case('Допустимые статусы и приоритеты', 0, lambda: sql(
        "SELECT COUNT(*) FROM bugs WHERE status NOT IN ('New','Review','Confirmed','Rejected','In Progress','Fixed','Closed') "
        "OR priority NOT IN ('critical','high','medium','low')")[0][0])
    return results


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--results', type=Path)
    args = parser.parse_args()
    php = shutil.which('php')
    if not php:
        raise SystemExit('PHP not found')
    with tempfile.TemporaryDirectory(prefix='bughunter-pr20-') as tmp:
        db = str(Path(tmp) / 'test.db')
        env = {**os.environ, 'BUGHUNTER_DB': db}
        for script in ['tools/init.php', 'tests/fixtures/pr20.php']:
            subprocess.run([php, script], cwd=ROOT, env=env, check=True, stdout=subprocess.DEVNULL)
        with socket.socket() as sock:
            sock.bind(('127.0.0.1', 0))
            port = sock.getsockname()[1]
        with open(Path(tmp) / 'server.log', 'w+', encoding='utf-8') as log:
            server = subprocess.Popen([php, '-S', f'127.0.0.1:{port}', '-t', 'public'],
                                      cwd=ROOT, env=env, stdout=log, stderr=log)
            try:
                for _ in range(100):
                    try:
                        with socket.create_connection(('127.0.0.1', port), timeout=.2):
                            break
                    except OSError:
                        if server.poll() is not None:
                            raise RuntimeError('PHP server stopped')
                        time.sleep(.05)
                else:
                    raise RuntimeError('PHP server did not start')
                results = run(f'http://127.0.0.1:{port}', db)
            finally:
                server.terminate()
                server.wait(timeout=10)
    if args.results:
        args.results.write_text(json.dumps(results, ensure_ascii=False, indent=2), encoding='utf-8')
    passed = sum(r['passed'] for r in results)
    print(f'{passed}/{len(results)} passed')
    return 0 if passed == len(results) else 1


if __name__ == '__main__':
    raise SystemExit(main())
