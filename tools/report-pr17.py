from pathlib import Path
from docx import Document
from docx.shared import Inches, Pt

root = Path(__file__).resolve().parents[1]
doc = Document()
doc.styles['Normal'].font.name = 'Times New Roman'
doc.styles['Normal'].font.size = Pt(12)
doc.add_heading('ПР 17. Карточки дефектов BugHunter', 0)
doc.add_paragraph('Цель работы — реализовать регистрацию, просмотр и редактирование дефектов с проверкой прав доступа.')
doc.add_heading('Структура данных', 1)
doc.add_paragraph('Карточка связана с проектом через project_id, с автором через reporter_id и с исполнителем через необязательный assignee_id. Автор берётся из сессии. В таблице bugs хранятся название, описание, шаги, ожидаемый и фактический результат, приоритет, статус и дата создания. Изменения карточки отмечаются в bughistory.')
doc.add_paragraph('Миграция версии 3 добавляет поля expected_result и actual_result. Для старых карточек они остаются пустыми до редактирования.')
doc.add_heading('Результаты проверок', 1)
doc.add_paragraph('Сценарии выполнены на отдельной демонстрационной базе с помощью tests/bugs.cjs.')
cases = [
    ('Создание карточки', '303, карточка в списке'),
    ('Пустой заголовок', '422'),
    ('Несуществующий проект', '422'),
    ('Недопустимый приоритет', '422'),
    ('Неверный CSRF-токен', '400'),
    ('Просмотр карточки', 'Показаны шаги и результаты'),
    ('Редактирование автором', '303'),
    ('Редактирование администратором', 'Форма доступна'),
    ('Чужая карточка и неизвестный ID', '403 при изменении, 404 при просмотре'),
    ('HTML и SQL в полях', 'Текст сохранён и экранирован, SQL не выполнен'),
]
table = doc.add_table(rows=0, cols=2)
table.style = 'Table Grid'
for a, b in [('Сценарий', 'Фактический результат')] + cases:
    cells = table.add_row().cells
    cells[0].text = a
    cells[1].text = b
for filename, caption in [('list','Список дефектов'),('create','Регистрация'),('view','Просмотр'),('edit','Редактирование'),('rights','Отказ в доступе')]:
    path = root / 'docs' / 'pr17-images' / (filename + '.png')
    if path.exists():
        doc.add_page_break()
        doc.add_heading(caption, 1)
        doc.add_picture(str(path), width=Inches(6.1))
        doc.add_paragraph('Снимок интерфейса на демонстрационной базе.')
doc.save(root / 'docs' / 'PR17_Report.docx')
