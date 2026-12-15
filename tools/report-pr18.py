from pathlib import Path
from docx import Document
from docx.shared import Inches, Pt
from PIL import Image

root = Path(__file__).resolve().parents[1]
doc = Document()
doc.styles['Normal'].font.name = 'Times New Roman'
doc.styles['Normal'].font.size = Pt(12)
doc.add_heading('ПР 18. Жизненный цикл дефекта BugHunter', 0)
doc.add_paragraph('Цель работы — реализовать переходы статусов с учётом ролей, комментарии и историю изменений.')
doc.add_heading('Схема переходов', 1)
doc.add_paragraph('New → Review → Confirmed → In Progress → Fixed → Closed')
doc.add_paragraph('Review → Rejected\nFixed → In Progress')
table = doc.add_table(rows=0, cols=2)
table.style = 'Table Grid'
for a, b in [
    ('Роль', 'Разрешённые действия'),
    ('Тестировщик', 'New → Review; Review → Confirmed / Rejected; Fixed → Closed / In Progress'),
    ('Разработчик', 'Confirmed → In Progress; In Progress → Fixed'),
    ('Администратор', 'Все перечисленные переходы'),
    ('Заказчик', 'Просмотр и комментарии'),
]:
    cells = table.add_row().cells
    cells[0].text, cells[1].text = a, b
doc.add_heading('Реализация', 1)
doc.add_paragraph('Сервер проверяет текущий статус и роль пользователя. Изменение статуса и запись истории выполняются в одной транзакции. При ошибке записи истории изменение откатывается. Комментарии выводятся с экранированием, формы защищены CSRF-токеном.')
doc.add_paragraph('Миграция версии 4 обновляет допустимые статусы и переносит прежнюю историю переходов.')
doc.add_page_break()
doc.add_heading('Результаты проверок', 1)
doc.add_paragraph('Все 12 проверок tests/workflow.php прошли успешно на базе SQLite в памяти.')
table = doc.add_table(rows=0, cols=2)
table.style = 'Table Grid'
cases = [
    'Тестировщик видит Review для New',
    'Заказчик не меняет статус',
    'Разработчик не переводит New',
    'New → Review',
    'Недопустимый переход отклонён',
    'Review → Confirmed',
    'Confirmed → In Progress',
    'In Progress → Fixed',
    'Fixed → In Progress',
    'Администратор выполняет допустимые переходы',
    'Комментарий и история сохранены',
    'Ошибка истории откатывает статус',
]
for i, case in enumerate(cases, 1):
    cells = table.add_row().cells
    cells[0].text = f'{i}. {case}'
    cells[1].text = 'Пройдено'
for filename, caption in [('status.png', 'Изменение статуса'), ('history.png', 'Комментарии и история')]:
    path = root / 'docs' / 'pr18-images' / filename
    doc.add_page_break()
    doc.add_heading(caption, 1)
    with Image.open(path) as image:
        w, h = image.size
    scale = min(6.1 / w, 7.4 / h)
    doc.add_picture(str(path), width=Inches(w * scale), height=Inches(h * scale))
    doc.add_paragraph('Снимок интерфейса на демонстрационной базе.')
doc.save(root / 'docs' / 'PR18_Report.docx')
