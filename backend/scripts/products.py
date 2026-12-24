"""JSON over stdin; XLSX over stdout or JSON rows for an uploaded workbook."""
import json
import sys
from io import BytesIO
from pathlib import Path
from zipfile import ZipFile
from xml.parsers import expat

from openpyxl import Workbook, load_workbook
from openpyxl.styles import Font, PatternFill, Alignment
from openpyxl.worksheet.datavalidation import DataValidation
from openpyxl.utils import get_column_letter
from openpyxl.workbook.defined_name import DefinedName


def write_row(sheet, values):
    sheet.append(values)
    for cell in sheet[sheet.max_row]:
        cell.data_type = "s"
        cell.number_format = "@"
        if cell.row == 1:
            cell.font = Font(color="FFFFFF", bold=True)
            cell.fill = PatternFill("solid", fgColor="105C64")
            cell.alignment = Alignment(horizontal="center")


def build(data):
    book = Workbook()
    sheet = book.active
    sheet.title = data.get("sheet", "Products")
    sheet.freeze_panes = "B2"
    sheet.sheet_view.rightToLeft = data["ar"]
    sheet.row_dimensions[1].height = 28
    write_row(sheet, data["headers"])
    for row in data["rows"]:
        write_row(sheet, row)
    ref = book.create_sheet("Lists")
    write_row(ref, data["headers"][3:])
    for i, width in enumerate([23, 34, 55, 32, 23, 35], 1):
        letter = get_column_letter(i)
        sheet.column_dimensions[letter].width = width
        sheet.column_dimensions[letter].number_format = "@"
        if i < 4 or i > len(data["headers"]):
            continue
        options = data["lists"][i-4]
        col = get_column_letter(i-3)
        ref.column_dimensions[col].width = width
        for j, value in enumerate(options, 2):
            ref.cell(j, i-3, str(value)).data_type = "s"
        if options:
            key = "Choices" + letter
            book.defined_names.add(DefinedName(key, attr_text=f"Lists!${col}$2:${col}${len(options)+1}"))
            dv = DataValidation(type="list", formula1=key, showErrorMessage=True)
            sheet.add_data_validation(dv)
            dv.add(f"{letter}2:{letter}1001")
    guide = book.create_sheet("Guide")
    guide.column_dimensions["A"].width = 115
    for line in data["guide"]:
        write_row(guide, [line])
    output = BytesIO()
    book.save(output)
    return output.getvalue()


def reject(*args):
    raise ValueError("DTD")


def read(path, title="Products"):
    with open(path, 'rb') as source:
        archive_bytes = source.read()
    with ZipFile(BytesIO(archive_bytes)) as archive:
        files = archive.infolist()
        if len(files) > 150 or sum(f.file_size for f in files) > 16000000:
            raise ValueError("size")
        for f in files:
            if not f.is_dir():
                parser = expat.ParserCreate()
                parser.StartDoctypeDeclHandler = reject
                parser.Parse(archive.read(f), True)
    book = load_workbook(BytesIO(archive_bytes), read_only=True, keep_links=False)
    sheet = book[title]
    sheet.reset_dimensions()
    rows = {}
    for n, row in enumerate(sheet.iter_rows(), 1):
        if n > 1001 or len(row) > 6 or any(c.data_type in ("f", "e") for c in row):
            raise ValueError("format")
        values = [str(c.value).strip() if c.value is not None else "" for c in row]
        if any(values):
            rows[n] = values
    return json.dumps(rows).encode("utf-8")


if __name__ == "__main__":
    result = Path(sys.argv[-1])
    payload = read(sys.argv[1], "Categories" if len(sys.argv) == 4 else "Products") if len(sys.argv) >= 3 else build(json.load(sys.stdin.buffer))
    result.write_bytes(payload)
