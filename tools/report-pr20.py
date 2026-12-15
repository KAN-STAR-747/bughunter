from pathlib import Path
import json
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.oxml import OxmlElement
from PIL import Image

root = Path(__file__).resolve().parents[1]
results = json.loads((root / 'docs/pr20-results.json').read_text(encoding='utf-8'))
doc = Document()
section = doc.sections[0]
section.page_width, section.page_height = Inches(8.5), Inches(11)
section.top_margin = section.bottom_margin = section.left_margin = section.right_margin = Inches(1)
for style in doc.styles:
    if style.type == 1:
        style.font.name = 'Times New Roman'
        style.font.color.rgb = RGBColor.from_string('000000')
doc.styles['Normal'].font.size = Pt(12)
doc.styles['Normal'].paragraph_format.space_after = Pt(6)
doc.styles['Title'].font.size = Pt(19)
doc.styles['Heading 1'].font.size = Pt(15)

def heading(number, title):
    doc.add_heading(f'{number}. {title}', 1)

def paragraph(text):
    doc.add_paragraph(text)

doc.add_heading('Практическая работа ПР 20', 0)
paragraph('Комплексное тестирование, аудит безопасности и подготовка BugHunter к демонстрации')
paragraph('Итоговый отчёт по учебному веб-приложению')
doc.add_page_break()
heading(2, 'Описание BugHunter')
paragraph('BugHunter помогает команде регистрировать дефекты, назначать разработчиков, проверять исправления и оценивать состояние проектов.')
heading(3, 'Технологии')
paragraph('PHP 8+, PDO и SQLite обеспечивают серверную обработку и хранение данных. HTML и CSS формируют интерфейс. Сквозные тесты используют Python и HTTP, модульные проверки выполняются PHP.')
heading(4, 'Структура приложения')
paragraph('Точка входа находится в public/index.php. Серверные модули расположены в src, шаблоны в views, схема и миграции в database. Команды инициализации находятся в tools, проверки в tests.')
heading(5, 'Модули')
paragraph('Проверены регистрация и сессии, проекты, карточки дефектов, переходы статусов, история, комментарии, поиск и Dashboard. Права проверяются на сервере. Изменения статуса и запись истории выполняются в одной транзакции.')
paragraph('Для HTTP-проверок скрипт создаёт временную SQLite-базу с тестовыми ролями, запускает локальный сервер и удаляет базу после завершения. Исходные данные рабочего приложения не используются.')

doc.add_page_break()
heading(6, 'Таблица тест-кейсов')
paragraph('Предусловия большинства сценариев — данные из tests/fixtures/pr20.php и вход под указанной ролью. Шаги, параметры запросов и последовательность действий приведены в tests/integration-pr20.py. Числа в столбцах обозначают HTTP-коды, где сценарий проверяет ответ сервера.')
paragraph('Пример TC-01. Открыть панель без сессии. Ожидается перенаправление на вход. TC-10. Войти как заказчик и запросить создание проекта. Ожидается 403. TC-31. Войти как тестировщик, перевести New в Review и проверить ответ и историю.')
table = doc.add_table(rows=0, cols=4)
table.style = 'Table Grid'
table.autofit = False
widths = [0.55, 3.15, 1.4, 1.4]
for column, width in zip(table.columns, widths):
    column.width = Inches(width)
def row(values):
    cells = table.add_row().cells
    for cell, value, width in zip(cells, values, widths):
        cell.width = Inches(width)
        cell.text = str(value)
    cells[0]._tc.getparent().get_or_add_trPr().append(OxmlElement('w:cantSplit'))
row(['ID', 'Сценарий', 'Ожидалось', 'Получено'])
table.rows[0]._tr.get_or_add_trPr().append(OxmlElement('w:tblHeader'))
def display(value):
    return {'True': 'Да', 'False': 'Нет', '[]': 'Нет нарушений'}.get(value, value)
for i, result in enumerate(results, 1):
    row([f'{i:02}', result['case'], display(result['expected']), display(result['actual'])])
paragraph(f"Итог таблицы — {sum(r['passed'] for r in results)} из {len(results)} сценариев пройдены. Подробный результат сохранён в docs/pr20-results.json.")
heading(7, 'Перечень дефектов')
paragraph('При проверке кода выявлены нарушения разграничения прав уровня High. Заказчик мог создавать проекты; разработчик мог менять статус неназначенного дефекта; создание дефектов и назначение исполнителя допускали лишние роли. Список основан на анализе серверных обработчиков. Critical-дефекты в рамках выполненных проверок не обнаружены.')
heading(8, 'Описание исправлений')
paragraph('Создание и управление проектами закрыто для заказчика. Переход разработчика требует совпадения assignee_id с ID пользователя. Создавать дефекты могут тестировщик и администратор. Назначение доступно тестировщику и администратору, исполнителем может быть разработчик.')
heading(9, 'Повторное тестирование')
paragraph('После исправлений прошли 55 HTTP-сценариев. Повторно выполнены tests/database.php, tests/auth.php, tests/projects.php, tests/workflow.php и tests/analytics.php. Проверены integrity_check, foreign_key_check, допустимые статусы и приоритеты. Проверки SQLi, XSS, CSRF и подмены ID прошли на тестовых данных.')
paragraph('Проверка охватывает описанные сценарии. Нагрузочные испытания, внешний аудит инфраструктуры и проверка TLS в этом запуске не проводились.')
heading(10, 'Скриншоты работы')
for filename, caption in [
    ('dashboard.png', 'Аналитическая панель на демонстрационной базе'),
    ('search.png', 'Фильтр статуса и вторая страница результатов'),
    ('project.png', 'Запрет удаления проекта с дефектами'),
    ('history.png', 'Карточка, комментарий и история переходов'),
]:
    doc.add_page_break()
    path = root / 'docs/pr20-images' / filename
    with Image.open(path) as image:
        w, h = image.size
    scale = min(6.3 / w, 7.5 / h)
    doc.add_picture(str(path), width=Inches(w * scale), height=Inches(h * scale))
    doc.add_paragraph(caption, style='Caption')
heading(11, 'Вывод')
paragraph('Модули BugHunter прошли описанную регрессию. Исправленные проверки прав подтверждены HTTP-сценариями. Для локальной демонстрации доступны отдельная база с учебными данными и инструкция в README.md.')
doc.save(root / 'docs/PR20_Report.docx')
