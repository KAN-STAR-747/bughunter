from pathlib import Path
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from PIL import Image

root=Path(__file__).resolve().parents[1]
doc=Document()
section=doc.sections[0]
section.page_width=Inches(8.5)
section.page_height=Inches(11)
section.top_margin=section.bottom_margin=section.left_margin=section.right_margin=Inches(1)
for style in doc.styles:
    if style.type == 1:
        style.font.name='Times New Roman'
        style.font.color.rgb=RGBColor.from_string('000000')
normal=doc.styles['Normal']
normal.font.size=Pt(12)
normal.paragraph_format.space_after=Pt(6)
normal.paragraph_format.line_spacing=1.1
doc.styles['Title'].font.size=Pt(19)
doc.styles['Heading 1'].font.size=Pt(15)
for border in doc.styles['Title'].element.xpath('./w:pPr/w:pBdr/w:bottom'):
    border.set('{http://schemas.openxmlformats.org/wordprocessingml/2006/main}val','nil')
doc.add_heading('ПР 19. Поиск и аналитика BugHunter',0)
doc.add_heading('1. Тема и цель работы',1)
doc.add_paragraph('Реализовать поиск, фильтрацию и сортировку дефектов, постраничный вывод и панель аналитики на данных SQLite.')
doc.add_heading('2. Механизм поиска',1)
doc.add_paragraph('Форма передаёт параметры методом GET. Запрос ищет фрагмент в названии, описании и шагах воспроизведения. SQLite получает значения через подготовленный запрос PDO. Для поиска без учёта регистра кириллицы используется функция unicode_fold. Символы %, _ и ! в запросе трактуются буквально.')
doc.add_heading('3. Фильтры и сортировка',1)
doc.add_paragraph('Фильтры проекта, статуса, приоритета, автора и исполнителя объединяются через AND. Поле и направление сортировки выбираются из разрешённых значений. Для одинаковых значений используется ID дефекта, что сохраняет стабильный порядок страниц. Размер страницы составляет 10 записей. LIMIT и OFFSET передаются как целые числа.')
doc.add_paragraph('Dashboard показывает общее число дефектов, критические и закрытые дефекты, среднее число комментариев, распределение по статусам и приоритетам, а также сводку по проектам. LEFT JOIN включает проекты без дефектов. Доступ к страницам требует входа.')
for heading, filename, caption in [
    ('4. Форма поиска','search.png','Форма поиска и параметры сортировки.'),
    ('5. Фильтрация','filter.png','Результат совместного применения текста, проекта и приоритета.'),
    ('6. Пагинация','pagination.png','Переход между страницами результатов.'),
    ('7. Dashboard','dashboard.png','Сводные показатели и распределения.'),
    ('8. Статистика по проектам','projects.png','Количество дефектов по проектам и статусам.'),
]:
    doc.add_page_break()
    doc.add_heading(heading,1)
    path=root/'docs/pr19-images'/filename
    with Image.open(path) as image: w,h=image.size
    scale=min(6.3/w,7.5/h)
    doc.add_picture(str(path),width=Inches(w*scale),height=Inches(h*scale))
    doc.add_paragraph(caption,style='Caption')
doc.add_page_break()
doc.add_heading('9. Таблица тестирования',1)
doc.add_paragraph('Сценарии выполнены на SQLite в памяти. Дополнительно проверены страницы в браузере на отдельной демонстрационной базе.')
table=doc.add_table(rows=0,cols=2)
table.style='Table Grid'
cases=['Точное название','Часть названия без учёта регистра','Поиск по описанию','Шаги и пустая выдача',
       'Фильтр статуса','Фильтр приоритета','Комбинация фильтров','Сортировка',
       'Пагинация','Метрики Dashboard','Некорректные GET-параметры','SQLi, XSS и символы LIKE']
for a,b in [('Сценарий','Результат')]+[(f'{i}. {case}','Пройдено') for i,case in enumerate(cases,1)]:
    cells=table.add_row().cells
    cells[0].text=a
    cells[1].text=b
doc.add_heading('10. Вывод',1)
doc.add_paragraph('Поиск и фильтры работают совместно, результаты выводятся постранично. Проверки подтвердили корректность выборки, агрегатов и обработки некорректных параметров. Для частых фильтров добавлены индексы SQLite.')
doc.save(root/'docs/PR19_Report.docx')
