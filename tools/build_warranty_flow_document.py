from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.enum.section import WD_SECTION
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.enum.style import WD_STYLE_TYPE
from pathlib import Path

OUT = Path(r"C:\xampp\htdocs\inventory\docs\Luong-tinh-huong-bao-hanh-sua-dich-vu.docx")
OUT.parent.mkdir(parents=True, exist_ok=True)

BLUE = "2E74B5"
DARK = "1F4D78"
LIGHT = "E8EEF5"
PALE = "F4F6F9"
GOLD = "FFF2CC"
RED = "FCE8E6"
GREEN = "E2F0D9"
GRAY = "666666"
INK = "172B4D"

doc = Document()
sec = doc.sections[0]
sec.page_width = Inches(8.5)
sec.page_height = Inches(11)
sec.top_margin = Inches(0.72)
sec.bottom_margin = Inches(0.72)
sec.left_margin = Inches(0.78)
sec.right_margin = Inches(0.78)
sec.header_distance = Inches(0.35)
sec.footer_distance = Inches(0.35)

styles = doc.styles
normal = styles["Normal"]
normal.font.name = "Calibri"
normal._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
normal._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
normal.font.size = Pt(10.5)
normal.paragraph_format.space_after = Pt(5)
normal.paragraph_format.line_spacing = 1.15

for name, size, color, before, after in [
    ("Heading 1", 16, BLUE, 15, 7),
    ("Heading 2", 13, BLUE, 11, 5),
    ("Heading 3", 11.5, DARK, 8, 3),
]:
    st = styles[name]
    st.font.name = "Calibri"
    st._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
    st._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
    st.font.size = Pt(size)
    st.font.bold = True
    st.font.color.rgb = RGBColor.from_string(color)
    st.paragraph_format.space_before = Pt(before)
    st.paragraph_format.space_after = Pt(after)
    st.paragraph_format.keep_with_next = True

for style_name in ["List Bullet", "List Number"]:
    st = styles[style_name]
    st.font.name = "Calibri"
    st.font.size = Pt(10.5)
    st.paragraph_format.space_after = Pt(3)
    st.paragraph_format.line_spacing = 1.15

header = sec.header
hp = header.paragraphs[0]
hp.text = "INVENTORY | TÀI LIỆU RÀ SOÁT NGHIỆP VỤ"
hp.alignment = WD_ALIGN_PARAGRAPH.RIGHT
for r in hp.runs:
    r.font.name = "Calibri"
    r.font.size = Pt(8.5)
    r.font.color.rgb = RGBColor.from_string(GRAY)

footer = sec.footer
fp = footer.paragraphs[0]
fp.alignment = WD_ALIGN_PARAGRAPH.CENTER
fr = fp.add_run("Luồng bảo hành và sửa chữa dịch vụ | Bản rà soát yêu cầu")
fr.font.name = "Calibri"
fr.font.size = Pt(8.5)
fr.font.color.rgb = RGBColor.from_string(GRAY)

def shade(cell, fill):
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = tc_pr.find(qn("w:shd"))
    if shd is None:
        shd = OxmlElement("w:shd")
        tc_pr.append(shd)
    shd.set(qn("w:fill"), fill)

def set_cell_margins(cell, top=80, start=120, bottom=80, end=120):
    tc = cell._tc
    tcPr = tc.get_or_add_tcPr()
    tcMar = tcPr.first_child_found_in("w:tcMar")
    if tcMar is None:
        tcMar = OxmlElement("w:tcMar")
        tcPr.append(tcMar)
    for m, v in (("top", top), ("start", start), ("bottom", bottom), ("end", end)):
        node = tcMar.find(qn(f"w:{m}"))
        if node is None:
            node = OxmlElement(f"w:{m}")
            tcMar.append(node)
        node.set(qn("w:w"), str(v))
        node.set(qn("w:type"), "dxa")

def set_repeat_table_header(row):
    trPr = row._tr.get_or_add_trPr()
    tblHeader = OxmlElement("w:tblHeader")
    tblHeader.set(qn("w:val"), "true")
    trPr.append(tblHeader)

def set_table_widths(table, widths):
    table.autofit = False
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    tblPr = table._tbl.tblPr
    tblW = tblPr.find(qn("w:tblW"))
    if tblW is None:
        tblW = OxmlElement("w:tblW")
        tblPr.append(tblW)
    tblW.set(qn("w:w"), str(sum(widths)))
    tblW.set(qn("w:type"), "dxa")
    tblInd = tblPr.find(qn("w:tblInd"))
    if tblInd is None:
        tblInd = OxmlElement("w:tblInd")
        tblPr.append(tblInd)
    tblInd.set(qn("w:w"), "120")
    tblInd.set(qn("w:type"), "dxa")
    layout = tblPr.find(qn("w:tblLayout"))
    if layout is None:
        layout = OxmlElement("w:tblLayout")
        tblPr.append(layout)
    layout.set(qn("w:type"), "fixed")
    grid = table._tbl.tblGrid
    for child in list(grid):
        grid.remove(child)
    for width in widths:
        gc = OxmlElement("w:gridCol")
        gc.set(qn("w:w"), str(width))
        grid.append(gc)
    for row in table.rows:
        for i, cell in enumerate(row.cells):
            tcPr = cell._tc.get_or_add_tcPr()
            tcW = tcPr.find(qn("w:tcW"))
            if tcW is None:
                tcW = OxmlElement("w:tcW")
                tcPr.append(tcW)
            tcW.set(qn("w:w"), str(widths[i]))
            tcW.set(qn("w:type"), "dxa")
            set_cell_margins(cell)
            cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER

def format_cell(cell, bold=False, color=None, size=9.5, align=None):
    for p in cell.paragraphs:
        if align is not None:
            p.alignment = align
        p.paragraph_format.space_after = Pt(1)
        p.paragraph_format.line_spacing = 1.08
        for r in p.runs:
            r.font.name = "Calibri"
            r._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
            r._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
            r.font.size = Pt(size)
            r.bold = bold
            if color:
                r.font.color.rgb = RGBColor.from_string(color)

def add_table(headers, rows, widths, header_fill=LIGHT, font_size=9.2):
    table = doc.add_table(rows=1, cols=len(headers))
    table.style = "Table Grid"
    hdr = table.rows[0]
    set_repeat_table_header(hdr)
    for i, text in enumerate(headers):
        hdr.cells[i].text = text
        shade(hdr.cells[i], header_fill)
        format_cell(hdr.cells[i], bold=True, color=INK, size=9.3, align=WD_ALIGN_PARAGRAPH.CENTER)
    for row_data in rows:
        cells = table.add_row().cells
        for i, value in enumerate(row_data):
            cells[i].text = str(value)
            format_cell(cells[i], size=font_size)
    set_table_widths(table, widths)
    doc.add_paragraph().paragraph_format.space_after = Pt(1)
    return table

def add_callout(label, text, fill=PALE):
    table = doc.add_table(rows=1, cols=1)
    table.style = "Table Grid"
    set_table_widths(table, [9360])
    cell = table.cell(0, 0)
    shade(cell, fill)
    p = cell.paragraphs[0]
    p.paragraph_format.space_after = Pt(0)
    r = p.add_run(label + ": ")
    r.bold = True
    r.font.color.rgb = RGBColor.from_string(DARK)
    p.add_run(text)
    format_cell(cell, size=10)
    doc.add_paragraph().paragraph_format.space_after = Pt(1)

def bullet(text, level=0):
    p = doc.add_paragraph(style="List Bullet" if level == 0 else "List Bullet 2")
    p.add_run(text)
    return p

def number(text):
    p = doc.add_paragraph(style="List Number")
    p.add_run(text)
    return p

def add_flow(nodes):
    table = doc.add_table(rows=1, cols=len(nodes))
    table.style = "Table Grid"
    widths = [int(9360 / len(nodes))] * len(nodes)
    widths[-1] += 9360 - sum(widths)
    set_table_widths(table, widths)
    for i, (title, detail, fill) in enumerate(nodes):
        cell = table.cell(0, i)
        shade(cell, fill)
        cell.text = ""
        p = cell.paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        p.add_run(title).bold = True
        p.add_run("\n" + detail)
        format_cell(cell, size=8.8, align=WD_ALIGN_PARAGRAPH.CENTER)
    doc.add_paragraph().paragraph_format.space_after = Pt(1)

# First-page masthead
p = doc.add_paragraph()
p.paragraph_format.space_before = Pt(8)
p.paragraph_format.space_after = Pt(3)
r = p.add_run("TÀI LIỆU RÀ SOÁT NGHIỆP VỤ")
r.font.name = "Calibri"
r.font.size = Pt(10)
r.bold = True
r.font.color.rgb = RGBColor.from_string(BLUE)

p = doc.add_paragraph()
p.paragraph_format.space_after = Pt(5)
r = p.add_run("Luồng tình huống Bảo hành và Sửa chữa dịch vụ")
r.font.name = "Calibri"
r.font.size = Pt(23)
r.bold = True
r.font.color.rgb = RGBColor.from_string(INK)

p = doc.add_paragraph()
p.paragraph_format.space_after = Pt(14)
r = p.add_run("Dùng để kiểm tra logic, sửa yêu cầu và thống nhất cách vận hành trước khi hoàn thiện chức năng")
r.font.name = "Calibri"
r.font.size = Pt(11.5)
r.italic = True
r.font.color.rgb = RGBColor.from_string(GRAY)

add_table(
    ["Phạm vi", "Căn cứ", "Ngày lập"],
    [["Tiếp nhận → kiểm tra → xử lý → trả khách", "Logic hiện có trong Inventory 1.9.2", "13/06/2026"]],
    [3300, 3900, 2160],
    header_fill=PALE,
    font_size=9.5,
)

add_callout("Cách dùng tài liệu", "Đọc các luồng và đánh dấu: Giữ nguyên / Sửa / Bỏ / Bổ sung. Các ô 'Cần chốt' là nơi nên sửa yêu cầu trước khi tiếp tục triển khai.", GOLD)

doc.add_heading("1. Luồng tổng quát", level=1)
add_flow([
    ("1. Tiếp nhận", "Serial, loại SP, khách mang đến", LIGHT),
    ("2. Xác minh", "Nguồn bán, hạn BH, tình trạng", PALE),
    ("3. Phân loại", "Bảo hành hoặc sửa dịch vụ", GOLD),
    ("4. Xử lý", "Nội bộ hoặc Hãng/NPP", LIGHT),
    ("5. Hoàn tất", "Trả, đổi, hoàn tiền, từ chối", GREEN),
])

bullet("Bảo hành: chỉ nhận miễn phí khi serial đã bán tại cửa hàng, còn hạn và không có hồ sơ đang mở.")
bullet("Sửa dịch vụ: có thể nhận cả sản phẩm ngoài hệ thống; phải chọn/thêm sản phẩm và nhập thông tin người mang đến.")
bullet("Người mua gốc được lưu ẩn để đối chiếu lịch sử; phiếu giao khách chỉ hiện người đang mang sản phẩm đến.")

doc.add_heading("2. Quyết định ngay khi tiếp nhận", level=1)
rows = [
    ("Serial tìm thấy, đã bán, còn hạn", "Bảo hành", "Đủ điều kiện", "Tạo hồ sơ bảo hành"),
    ("Serial tìm thấy nhưng hết hạn", "Bảo hành", "Hết hạn", "Chuyển sửa dịch vụ hoặc từ chối"),
    ("Serial tìm thấy, nghi lỗi người dùng", "Bảo hành", "Chờ kiểm tra", "Nhận kiểm tra; chưa kết luận miễn phí"),
    ("Serial không tìm thấy", "Bảo hành", "Không bán tại cửa hàng", "Không cho nhận bảo hành; đề nghị sửa dịch vụ"),
    ("Serial không tìm thấy", "Sửa dịch vụ", "Không áp dụng", "Chọn/thêm nhanh sản phẩm rồi tiếp nhận"),
    ("Serial trùng nhiều sản phẩm", "Cả hai", "Chưa xác định", "Bắt buộc chọn loại và tên sản phẩm"),
    ("Serial đang có hồ sơ mở", "Cả hai", "Đang xử lý", "Chặn tạo hồ sơ mới, mở hồ sơ cũ"),
    ("Không có serial trên sản phẩm", "Sửa dịch vụ", "Không áp dụng", "Cần chốt: cho phép mã tạm hay bắt buộc mô tả nhận diện"),
]
add_table(["Tình huống", "Hình thức", "Đánh giá", "Hành động hệ thống"], rows, [2700, 1500, 1900, 3260], font_size=8.8)

doc.add_heading("3. Dữ liệu cần nhập tại phiếu nhận", level=1)
add_table(
    ["Nhóm", "Trường dữ liệu", "Quy tắc/hiển thị"],
    [
        ("Nhận diện", "Loại sản phẩm, sản phẩm, serial", "Loại sản phẩm bắt buộc; serial dùng để tra cứu và chống nhầm sản phẩm."),
        ("Khách hàng", "Khách đã có hoặc tên + điện thoại người mang đến", "Điện thoại 10 số dạng 0xxxxxxxxx hoặc 84xxxxxxxxx."),
        ("Nguồn gốc", "Phiếu bán, người mua gốc, ngày bán, hạn bảo hành", "Tự điền khi serial thuộc hệ thống; người mua gốc chỉ dùng nội bộ."),
        ("Phân loại", "Bảo hành / Sửa dịch vụ; đánh giá điều kiện", "Hai luồng phải có trạng thái và trường xử lý khác nhau."),
        ("Hiện trạng", "Lỗi khách báo, ngoại quan, phụ kiện", "Nên bắt buộc ngoại quan/phụ kiện hoặc có lựa chọn 'Không ghi nhận'."),
        ("Thời gian", "Ngày nhận, số ngày dự kiến, ngày dự kiến trả", "Nhập số ngày rồi tự tính ngày dự kiến trả; cho phép chỉnh lại."),
        ("Chi phí", "Báo giá dự kiến", "Chỉ hiện với sửa dịch vụ hoặc bảo hành chuyển sang dịch vụ."),
        ("Bằng chứng", "Ảnh, video, file hoặc liên kết cloud", "Gắn theo từng giai đoạn: tiếp nhận, kiểm tra, Hãng/NPP, trả khách."),
    ],
    [1550, 3100, 4710],
    font_size=9,
)

doc.add_heading("4. Luồng Bảo hành", level=1)
doc.add_heading("4.1 Tiếp nhận và kiểm tra", level=2)
number("Tạo hồ sơ ở trạng thái Đã tiếp nhận.")
number("Nhân viên kiểm tra ngoại quan, lỗi thực tế, phụ kiện, tem/niêm phong và điều kiện bảo hành.")
number("Chuyển sang một trong các nhánh: gửi Hãng/NPP, sửa nội bộ, chờ đổi sản phẩm, sẵn sàng trả hoặc từ chối.")

add_table(
    ["Kết quả kiểm tra", "Trạng thái tiếp theo", "Thông tin bắt buộc"],
    [
        ("Đủ điều kiện và còn BH Hãng/NPP", "Đã gửi Hãng/NPP", "Hãng/NPP nhận, ngày gửi, ghi chú, bằng chứng bàn giao"),
        ("Cửa hàng tự xử lý", "Đang sửa chữa", "Chẩn đoán, người phụ trách, dự kiến trả"),
        ("Đổi ngay từ kho", "Chờ đổi sản phẩm", "Lý do đổi; chưa trừ kho cho đến khi xác nhận serial thay thế"),
        ("Không phát hiện lỗi / trả nguyên trạng", "Sẵn sàng trả khách", "Kết luận và kết quả 'Trả nguyên trạng'"),
        ("Không đủ điều kiện", "Từ chối bảo hành", "Lý do, ảnh/video chứng minh, đề nghị sửa dịch vụ nếu có"),
    ],
    [3000, 2200, 4160],
    font_size=9,
)

doc.add_heading("4.2 Xử lý tại Hãng/NPP", level=2)
add_callout("Nguyên tắc", "Kết quả Hãng/NPP là một sự kiện đầu vào cho cửa hàng, không đồng nghĩa với cách cửa hàng xử lý cho khách.", LIGHT)
add_table(
    ["Hãng/NPP trả kết quả", "Dữ liệu lưu", "Cửa hàng có thể xử lý cho khách"],
    [
        ("Đã sửa", "Nội dung sửa, ngày nhận lại, ghi chú", "Trả sản phẩm đã sửa"),
        ("Đổi sản phẩm", "Serial/sản phẩm Hãng/NPP giao", "Giao sản phẩm đó hoặc đổi serial khác từ kho"),
        ("Hoàn tiền cho cửa hàng", "Số tiền nhận, chứng từ, ghi chú", "Hoàn tiền khách / đổi sản phẩm / phương án thương lượng khác"),
        ("Từ chối do lỗi người dùng", "Lý do, bằng chứng", "Từ chối khách hoặc chuyển sửa dịch vụ có phí"),
        ("Trả nguyên trạng", "Kết luận không lỗi/không sửa", "Trả nguyên trạng hoặc kiểm tra/sửa nội bộ"),
    ],
    [2400, 3000, 3960],
    font_size=9,
)

doc.add_heading("4.3 Cách cửa hàng hoàn tất với khách", level=2)
add_table(
    ["Phương án", "Trường chỉ hiện khi chọn", "Ảnh hưởng kho/serial", "Trạng thái cuối"],
    [
        ("Trả sản phẩm đã sửa", "Chi phí thực tế (nếu có), kết luận", "Không thay serial", "Đã trả khách"),
        ("Đổi sản phẩm", "Serial thay thế", "Serial thay thế phải cùng sản phẩm và còn tồn; trừ 1 tồn", "Đã trả khách"),
        ("Trả nguyên trạng", "Kết luận/lý do", "Không đổi tồn", "Đã trả khách"),
        ("Hoàn tiền", "Số tiền hoàn, phương thức/chứng từ (đề nghị bổ sung)", "Cần chốt xử lý serial cũ và bút toán kho", "Đã hoàn tiền"),
        ("Từ chối", "Lý do + bằng chứng", "Không đổi tồn", "Từ chối bảo hành"),
    ],
    [1750, 2800, 2850, 1960],
    font_size=8.8,
)

doc.add_heading("5. Luồng Sửa chữa dịch vụ", level=1)
add_flow([
    ("Tiếp nhận", "Có/không có serial hệ thống", LIGHT),
    ("Kiểm tra", "Chẩn đoán và dự toán", PALE),
    ("Khách duyệt", "Cần bổ sung bước xác nhận", GOLD),
    ("Sửa chữa", "Nội bộ hoặc đơn vị ngoài", LIGHT),
    ("Trả khách", "Thu tiền và bàn giao", GREEN),
])

add_table(
    ["Giai đoạn", "Tình huống", "Cách xử lý đề nghị"],
    [
        ("Tiếp nhận", "Sản phẩm không thuộc cửa hàng", "Cho phép thêm nhanh sản phẩm và khách; không tạo liên hệ với phiếu bán."),
        ("Kiểm tra", "Chưa xác định lỗi", "Ghi chẩn đoán sơ bộ, phí kiểm tra (nếu có), thời gian phản hồi."),
        ("Báo giá", "Khách đồng ý", "Lưu số tiền khách duyệt, ngày duyệt, người xác nhận; chuyển Đang sửa."),
        ("Báo giá", "Khách không đồng ý", "Trả nguyên trạng; có thể thu phí kiểm tra nếu chính sách cho phép."),
        ("Sửa chữa", "Phát sinh thêm chi phí", "Bắt buộc xin duyệt lại trước khi tiếp tục."),
        ("Sửa chữa", "Không sửa được", "Ghi lý do, chi phí đã phát sinh, trả nguyên trạng."),
        ("Hoàn tất", "Sửa xong", "Ghi chi phí thực tế, bảo hành sau sửa (đề nghị bổ sung), thu tiền và trả khách."),
    ],
    [1500, 2700, 5160],
    font_size=9,
)

add_callout("Khoảng trống hiện tại", "Luồng sửa dịch vụ đang thiếu bước Khách duyệt báo giá, phương thức thu tiền, công nợ dịch vụ và thời hạn bảo hành sau sửa.", RED)

doc.add_heading("6. Bản đồ trạng thái đang có", level=1)
add_table(
    ["Trạng thái hiện tại", "Bảo hành có thể chuyển", "Sửa dịch vụ có thể chuyển"],
    [
        ("Đã tiếp nhận", "Đang kiểm tra / Từ chối", "Đang kiểm tra / Từ chối"),
        ("Đang kiểm tra", "Gửi Hãng/NPP / Đang sửa / Chờ đổi / Sẵn sàng trả / Từ chối", "Đang sửa / Sẵn sàng trả / Từ chối"),
        ("Đã gửi Hãng/NPP", "Hãng từ chối / Đang sửa / Chờ đổi / Sẵn sàng trả", "Không áp dụng"),
        ("Hãng/NPP từ chối", "Đang sửa / Sẵn sàng trả / Từ chối", "Không áp dụng"),
        ("Đang sửa", "Sẵn sàng trả / Chờ đổi / Từ chối", "Sẵn sàng trả / Từ chối"),
        ("Chờ đổi sản phẩm", "Sẵn sàng trả / Từ chối", "Không áp dụng"),
        ("Sẵn sàng trả", "Đã trả / Đã hoàn tiền", "Đã trả"),
    ],
    [2000, 4210, 3150],
    font_size=8.8,
)

doc.add_heading("7. Các tình huống ngoại lệ cần bẫy", level=1)
exceptions = [
    ("Serial có trong hệ thống nhưng trạng thái không phải đã bán", "Không đủ căn cứ bảo hành; báo rõ serial đang ở kho, vật tư hoặc trạng thái khác."),
    ("Serial đang có hồ sơ mở", "Không tạo mới; điều hướng đến hồ sơ đang xử lý."),
    ("Serial thay thế khác sản phẩm hoặc không còn tồn", "Chặn xác nhận đổi."),
    ("Serial thay thế nằm ở kho khác", "Cần chốt: cho phép chọn trực tiếp hay bắt buộc chuyển kho trước."),
    ("Xóa hồ sơ đã hoàn tất/đã đổi serial", "Cấm xóa để bảo toàn lịch sử kho; chỉ hồ sơ nháp/chưa phát sinh được xóa."),
    ("File upload thất bại nhưng hồ sơ đã tạo", "Nên giao dịch tách biệt và cảnh báo file chưa tải lên; không tạo hồ sơ trùng khi thử lại."),
    ("Cloud mất kết nối hoặc link hết hạn", "Giữ metadata, cảnh báo cần kết nối lại; không làm mất timeline hồ sơ."),
    ("Khách đổi người mang đến giữa quá trình", "Lưu lịch sử người giao/nhận thay vì ghi đè thông tin ban đầu."),
    ("Hãng hoàn tiền ít hơn số cửa hàng hoàn khách", "Lưu riêng hai khoản; phần chênh lệch là chi phí cửa hàng."),
    ("Khách không đến nhận", "Cần trạng thái chờ nhận lâu ngày, số lần liên hệ và chính sách lưu kho."),
]
add_table(["Tình huống", "Phản ứng mong muốn"], exceptions, [3600, 5760], font_size=9)

doc.add_heading("8. Nhật ký, bằng chứng và mẫu phiếu", level=1)
bullet("Mỗi lần chuyển trạng thái lưu: người thao tác, thời gian, trạng thái trước/sau, ghi chú và dữ liệu liên quan.")
bullet("Bằng chứng được gắn đúng giai đoạn: tiếp nhận, kiểm tra, gửi Hãng/NPP, kết quả Hãng/NPP, sửa chữa, trả/từ chối.")
bullet("Phiếu nhận: hiện người mang đến, sản phẩm, loại sản phẩm, serial, hiện trạng, phụ kiện, dự kiến trả; không hiện người mua gốc.")
bullet("Phiếu từ chối: bắt buộc lý do và nên có mã/đường dẫn bằng chứng.")
bullet("Phiếu trả: hiện kết quả cuối cùng; chỉ hiện số tiền/serial thay thế khi phương án tương ứng được chọn.")
bullet("Mẫu sửa dịch vụ nên có phần báo giá, xác nhận đồng ý, chi phí thực tế và bảo hành sau sửa.")

doc.add_heading("9. Các quyết định cần chốt trước khi sửa yêu cầu", level=1)
questions = [
    ("Q1", "Sản phẩm không có serial có được nhận bảo hành/sửa dịch vụ không? Nếu có, mã nhận diện thay thế là gì?"),
    ("Q2", "Lỗi người dùng được nhận kiểm tra miễn phí hay tự động chuyển dịch vụ có phí? Ai có quyền kết luận?"),
    ("Q3", "Khi Hãng/NPP hoàn tiền, cửa hàng được phép đổi sản phẩm cho khách hay phải hoàn tiền?"),
    ("Q4", "Serial cũ sau khi đổi/hoàn tiền chuyển sang trạng thái nào: lỗi, gửi hãng, thanh lý hay hủy?"),
    ("Q5", "Đổi sản phẩm khác model nhưng tương đương/cao hơn có được phép không? Xử lý chênh lệch giá thế nào?"),
    ("Q6", "Sửa dịch vụ có cần bước khách duyệt báo giá và lưu bằng chứng đồng ý không?"),
    ("Q7", "Có thu phí kiểm tra khi khách không sửa? Có VAT, tiền mặt/chuyển khoản/công nợ không?"),
    ("Q8", "Bảo hành sau sửa được tính bao lâu, theo linh kiện hay toàn bộ sản phẩm?"),
    ("Q9", "Serial thay thế ở kho khác: tự sinh chuyển kho hay bắt buộc nhân viên chuyển trước?"),
    ("Q10", "Quá hạn khách không đến nhận thì cảnh báo, phí lưu kho và xử lý tài sản ra sao?"),
    ("Q11", "Nhân viên nào được xóa hồ sơ nháp, từ chối, hoàn tiền, đổi serial và sửa kết luận?"),
    ("Q12", "File nào lưu hosting, file nào bắt buộc cloud; dung lượng và thời gian lưu tối thiểu?"),
]
add_table(["Mã", "Nội dung cần quyết định"], questions, [700, 8660], header_fill=GOLD, font_size=9.4)

doc.add_heading("10. Mẫu ghi sửa yêu cầu", level=1)
add_table(
    ["Mục", "Giữ nguyên / Sửa / Bỏ", "Yêu cầu mới", "Ưu tiên"],
    [
        ("Tiếp nhận", "", "", ""),
        ("Điều kiện bảo hành", "", "", ""),
        ("Xử lý Hãng/NPP", "", "", ""),
        ("Sửa chữa dịch vụ", "", "", ""),
        ("Đổi sản phẩm", "", "", ""),
        ("Hoàn tiền", "", "", ""),
        ("Kho/serial", "", "", ""),
        ("Phiếu và file đính kèm", "", "", ""),
        ("Phân quyền/nhật ký", "", "", ""),
    ],
    [1800, 1900, 4360, 1300],
    font_size=9.2,
)

doc.add_paragraph()
add_callout("Ghi chú cuối", "Tài liệu mô tả cả logic hiện đang có và các nhánh đề nghị bổ sung. Khi chốt yêu cầu, nên xác định rõ trạng thái cuối, ảnh hưởng kho/serial và chứng từ tài chính cho từng phương án.", LIGHT)

doc.core_properties.title = "Luồng tình huống Bảo hành và Sửa chữa dịch vụ"
doc.core_properties.subject = "Rà soát yêu cầu nghiệp vụ Inventory"
doc.core_properties.author = "Inventory Project"
doc.save(OUT)
print(str(OUT))
