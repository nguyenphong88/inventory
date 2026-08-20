<?php

namespace App\Assistant\Providers;

use App\Assistant\Contracts\WorkflowProvider;
use App\Models\User;

class WarrantyWorkflowProvider implements WorkflowProvider
{
    public function workflows(User $user): array
    {
        $items = [];
        if ($user->canDo('warranty_cases', 'view')) {
            $items[] = $this->flow('warranty.lookup', 'Tra cứu bảo hành', 'Tra mã INT-* hoặc serial hãng; tài sản khách không có trạng thái “Chưa bán”.', ['tra cứu bảo hành', 'tra bao hanh', 'tìm bảo hành', 'tim bao hanh', 'tra serial bảo hành', 'tra serial bao hanh'], [
                $this->step('lookup', 'Nhập serial cần tra', 'Nhập chính xác mã INT-* hoặc serial hãng. Trợ lý chỉ focus ô tra cứu.', 'warranty.index', 'view', '[data-assistant-target="warranty.lookup.serial"]'),
            ]);
        }
        if ($user->canDo('warranty_cases', 'create') && $user->canDo('warranty_cases', 'view')) {
            $items[] = $this->flow('warranty.intake', 'Tiếp nhận bảo hành', 'Tiếp nhận serial đã bán hoặc tài sản khách; bạn tự kiểm tra và lưu phiếu.', ['tiếp nhận bảo hành', 'tiep nhan bao hanh', 'nhận bảo hành', 'nhan bao hanh'], [
                $this->step('item', 'Chọn serial hoặc tài sản khách', 'Thêm sản phẩm. Hàng cửa hàng đã bán dùng serial để kiểm tra; tài sản ngoài hệ thống có thể nhập serial hãng hoặc để trống.', 'warranty-cases.create', 'create', '[data-assistant-target="warranty.intake.item"]'),
                $this->step('customer', 'Nhập khách hàng', 'Chọn hoặc nhập khách hàng và số điện thoại để đối chiếu tài sản quay lại.', 'warranty-cases.create', 'create', '[data-assistant-target="warranty.intake.customer"]'),
                $this->step('details', 'Hoàn thiện tiếp nhận', 'Nhập loại tiếp nhận, lỗi, phụ kiện, ngày hẹn và người xử lý. Bạn tự bấm lưu.', 'warranty-cases.create', 'create', '[data-assistant-target="warranty.intake.details"]'),
            ]);
            $items[] = $this->flow('service.intake_no_serial', 'Nhận máy sửa chưa có serial', 'Tìm tài sản cũ trước; nếu chưa có, hệ thống cấp mã INT-* khi bạn tự lưu.', ['máy sửa không serial', 'may sua khong serial', 'không có serial', 'khong co serial', 'nhận máy sửa', 'nhan may sua'], [
                $this->step('find_existing', 'Tìm tài sản cũ', 'Tra mã INT-* hoặc serial hãng trước để tái sử dụng identity.', 'warranty.index', 'view', '[data-assistant-target="warranty.lookup.serial"]'),
                $this->step('external', 'Nhận tài sản ngoài hệ thống', 'Nếu chưa tìm thấy, để trống serial hoặc nhập serial hãng. Sau khi bạn tự lưu, hệ thống cấp canonical INT-*; không cộng tồn và không sellable.', 'warranty-cases.create', 'create', '[data-assistant-target="warranty.intake.serial"]'),
                $this->step('label_after_save', 'Tự in tem sau khi lưu', 'Mở hồ sơ vừa tạo, kiểm tra INT-* rồi tự bấm In nhãn serial để in QR/barcode.', 'warranty-cases.create', 'create', '[data-assistant-target="warranty.intake.details"]'),
            ]);
            $items[] = $this->flow('faulty_item.choice', 'Chọn xử lý máy lỗi', 'Chỉ hướng dẫn nhánh Bảo hành/Dịch vụ; không tạo phiếu hay thay đổi tồn kho.', ['máy lỗi', 'may loi', 'hàng lỗi', 'hang loi', 'sản phẩm lỗi', 'san pham loi'], [
                $this->step('choose', 'Chọn nhánh phù hợp', 'Khách mua tại cửa hàng còn điều kiện: tiếp nhận bảo hành. Khách mang tài sản ngoài hệ thống hoặc cần sửa có phí: sửa dịch vụ. Khách trả hàng hoặc hàng lỗi kho dùng nhánh chuyên môn khác.', 'warranty-cases.create', 'create', '[data-assistant-target="warranty.intake.item"]'),
            ]);
        }
        if ($user->canDo('warranty_cases', 'edit') && $user->canDo('warranty_cases', 'view')) {
            $case = ['warranty_case_id' => ['type' => 'integer', 'resolver' => 'warranty_case']];
            $items[] = $this->flow('warranty.case_progress', 'Theo dõi tiến độ hồ sơ', 'Bạn tự chọn transition theo quyền; trợ lý không tự chuyển trạng thái.', ['tiến độ bảo hành', 'tien do bao hanh', 'xử lý hồ sơ bảo hành', 'xu ly ho so bao hanh'], [
                $this->step('select_case', 'Chọn hồ sơ', 'Mở danh sách và chọn hồ sơ cần xử lý.', 'warranty-cases.index', 'edit', '[data-assistant-target="warranty.case.list"]'),
                $this->step('progress', 'Tự chọn bước xử lý', 'Kiểm tra trạng thái rồi tự chọn tiếp nhận, kiểm tra, sửa, chờ linh kiện, gửi ngoài, hoàn tất hoặc trả khách khi hệ thống cho phép.', 'warranty-cases.show', 'edit', '[data-assistant-target="warranty.case.progress"]', $case, ['warrantyCase' => 'warranty_case_id']),
            ], $case);
            $items[] = $this->flow('warranty.add_manufacturer_alias', 'Bổ sung serial hãng', 'Giữ nguyên canonical INT-* và lịch sử audit; chỉ bạn tự xác nhận biểu mẫu.', ['thêm serial hãng', 'them serial hang', 'bổ sung serial hãng', 'bo sung serial hang', 'alias serial'], [
                $this->step('select_case', 'Chọn hồ sơ', 'Chọn hồ sơ chứa tài sản khách.', 'warranty-cases.index', 'edit', '[data-assistant-target="warranty.case.list"]'),
                $this->step('alias', 'Nhập serial hãng', 'Chỉ bổ sung alias cho tài sản khách chưa có serial hãng. Kiểm tra trùng lặp rồi bạn tự gửi; mã INT-* không đổi.', 'warranty-cases.show', 'edit', '[data-assistant-target="warranty.case.alias"]', $case, ['warrantyCase' => 'warranty_case_id']),
            ], $case);
            $items[] = $this->flow('service.return_customer', 'Trả máy cho khách', 'Hoàn trả khách không tạo stock movement; customer asset vẫn là service và không sellable.', ['trả máy khách', 'tra may khach', 'trả khách sửa chữa', 'tra khach sua chua', 'hoàn trả bảo hành', 'hoan tra bao hanh'], [
                $this->step('select_case', 'Chọn hồ sơ hoàn tất', 'Chọn hồ sơ đã sẵn sàng trả khách.', 'warranty-cases.index', 'edit', '[data-assistant-target="warranty.case.list"]'),
                $this->step('return', 'Tự xác nhận trả khách', 'Kiểm tra kết quả rồi tự chọn Trả khách khi trạng thái cho phép. Không dùng workflow này để nhập lại tồn.', 'warranty-cases.show', 'edit', '[data-assistant-target="warranty.case.progress"]', $case, ['warrantyCase' => 'warranty_case_id']),
            ], $case);
        }
        if ($user->canDo('warranty_cases', 'print') && $user->canDo('warranty_cases', 'view')) {
            $case = ['warranty_case_id' => ['type' => 'integer', 'resolver' => 'warranty_case']];
            $items[] = $this->flow('warranty.print_intake', 'In phiếu tiếp nhận', 'Chỉ mở GET bản in, không thay đổi dữ liệu.', ['in phiếu tiếp nhận', 'in phieu tiep nhan', 'in phiếu bảo hành', 'in phieu bao hanh'], [
                $this->step('select_case', 'Chọn hồ sơ', 'Chọn hồ sơ cần in.', 'warranty-cases.index', 'print', '[data-assistant-target="warranty.case.list"]'),
                $this->step('print', 'Mở phiếu tiếp nhận', 'Mở bản in rồi tự in từ trình duyệt.', 'warranty-cases.print', 'print', '[data-assistant-target="warranty.print.document"]', $case, ['warrantyCase' => 'warranty_case_id'], ['document' => 'intake']),
            ], $case);
            $label = $case + ['warranty_case_item_id' => ['type' => 'integer', 'resolver' => 'warranty_case_item', 'depends_on' => 'warranty_case_id']];
            $items[] = $this->flow('warranty.print_label', 'In tem serial', 'Chỉ in item đã xác minh thuộc đúng hồ sơ; dùng INT-* và serial hãng là phụ.', ['in tem serial', 'in tem', 'in nhãn serial', 'in nhan serial', 'in qr bảo hành'], [
                $this->step('select_case', 'Chọn hồ sơ', 'Chọn hồ sơ chứa sản phẩm cần in.', 'warranty-cases.index', 'print', '[data-assistant-target="warranty.case.list"]'),
                $this->step('select_item', 'Chọn sản phẩm', 'Mở hồ sơ và chọn đúng sản phẩm thuộc hồ sơ đã chọn.', 'warranty-cases.show', 'print', '[data-assistant-target="warranty.case.item"]', $case, ['warrantyCase' => 'warranty_case_id']),
                $this->step('label', 'Mở tem QR/barcode', 'Mở tem, xác minh INT-* rồi tự in; trợ lý không gửi hay thay đổi dữ liệu.', 'warranty-cases.label', 'print', '[data-assistant-target="warranty.label.code"]', $label, ['warrantyCase' => 'warranty_case_id', 'item' => 'warranty_case_item_id']),
            ], $label);
        }
        return $items;
    }

    private function flow(string $id, string $title, string $description, array $intents, array $steps, array $context = []): array
    {
        return compact('id', 'title', 'description', 'intents', 'steps', 'context') + ['version' => 1];
    }

    private function step(string $id, string $title, string $body, string $route, string $action, string $selector, array $contextRequired = [], array $contextParams = [], array $params = []): array
    {
        return compact('id', 'title', 'body', 'route', 'action', 'selector', 'params') + ['module' => 'warranty_cases', 'readiness' => null, 'context_required' => array_keys($contextRequired), 'context_params' => $contextParams];
    }
}
