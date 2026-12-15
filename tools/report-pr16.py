from pathlib import Path
from docx import Document
from docx.shared import Inches, Pt

root = Path(__file__).resolve().parents[1]
doc = Document()
style = doc.styles['Normal']
style.font.name = 'Times New Roman'
style.font.size = Pt(12)
doc.add_heading('ПР 16. Управление проектами BugHunter', 0)
doc.add_paragraph('Цель работы — реализовать создание, просмотр, изменение и удаление проектов с проверкой прав пользователя.')
doc.add_heading('Структура и доступ', level=1)
doc.add_paragraph('Поле projects.owner_id ссылается на users.id. При создании проекта владелец определяется по текущей сессии. Для старых проектов поле остаётся пустым до назначения владельца в базе. Управлять такими проектами может администратор.')
doc.add_paragraph('Пользователь изменяет и удаляет свои проекты. Администратор управляет всеми проектами. Удаление блокируется, если существуют связанные дефекты. Запрос удаления проверяет это условие в самой базе.')
doc.add_paragraph('Формы используют POST и CSRF-токен. Сервер проверяет данные и права, PDO выполняет подготовленные запросы. Пользовательский текст экранируется при выводе.')
doc.add_heading('Проверки', level=1)
doc.add_paragraph('Тест tests/projects.php проверяет создание, владельца, запрет чужого изменения и удаления, изменение администратором, блокировку удаления проекта с дефектом и удаление пустого проекта.')
doc.add_paragraph('Для запуска выполните php tools/init.php и php tests/projects.php. Для работы интерфейса запустите php -S localhost:8000 -t public.')
for filename, caption in [
    ('list', 'Список проектов'), ('create', 'Форма создания'),
    ('view', 'Карточка проекта'), ('edit', 'Редактирование'),
    ('delete', 'Подтверждение удаления'), ('rights', 'Отказ в изменении чужого проекта')
]:
    doc.add_page_break()
    doc.add_heading(caption, level=1)
    doc.add_picture(str(root / 'docs' / 'images' / (filename + '.png')), width=Inches(6.2))
    doc.add_paragraph('Снимок интерфейса на отдельной демонстрационной базе.')
doc.save(root / 'docs' / 'PR16_Report.docx')
