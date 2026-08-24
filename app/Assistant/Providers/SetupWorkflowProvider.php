<?php

namespace App\Assistant\Providers;

use App\Assistant\Contracts\WorkflowProvider;
use App\Models\User;

class SetupWorkflowProvider implements WorkflowProvider
{
    public function workflows(User $user): array
    {
        if (! $user->isAdmin()) {
            return [];
        }

        return [[
            'id' => 'setup.initial', 'version' => 1, 'title' => 'Thiết lập hệ thống ban đầu',
            'description' => 'Kiểm tra dữ liệu thực và dẫn tới đúng phần còn thiếu để bắt đầu vận hành.',
            'intents' => ['thiết lập hệ thống', 'bắt đầu bán hàng', 'cài đặt ban đầu', 'khởi tạo cửa hàng'],
            'steps' => [
                $this->step('store_name', 'Tên cửa hàng', 'Bổ sung tên cửa hàng trước khi tiếp tục.', 'settings.edit', 'settings', 'edit', '[name="store_name"]', 'store_name'),
                $this->step('store_phone', 'Số điện thoại cửa hàng', 'Bổ sung số điện thoại cửa hàng trước khi tiếp tục.', 'settings.edit', 'settings', 'edit', '[name="store_phone"]', 'store_phone'),
                $this->step('store_address', 'Địa chỉ cửa hàng', 'Bổ sung địa chỉ cửa hàng trước khi tiếp tục.', 'settings.edit', 'settings', 'edit', '[name="store_address"]', 'store_address'),
                $this->step('business_options', 'Lựa chọn nghiệp vụ', 'Kiểm tra các chức năng VAT, hàng cũ/mới, kho và kế toán đang dùng.', 'settings.edit', 'settings', 'edit', '[name="vat_enabled"]', 'store_profile'),
                $this->step('warehouse', 'Kho và khu hệ thống', 'Tạo kho vật lý; hệ thống sẽ có khu bán được, cách ly và hàng lỗi.', 'warehouses.index', 'warehouse', 'create', '[name="name"]', 'warehouse'),
                $this->step('inventory_zones', 'Khu tồn kho hệ thống', 'Nếu kho đã có nhưng thiếu khu bán được, cách ly hoặc hàng lỗi, hãy tự bấm khôi phục khu hệ thống.', 'warehouses.index', 'warehouse', 'edit', '[data-assistant-target="warehouse.ensure-zones"]', 'inventory_zones'),
                $this->step('catalog', 'Danh mục cơ bản', 'Chuẩn bị loại sản phẩm, đơn vị, VAT, thời gian bảo hành và bảng giá theo chức năng đang bật.', 'master.index', 'product_categories', 'create', 'main form, main a[href*="master/categories/create"]', 'catalog_basics', ['entity' => 'categories']),
                $this->step('products', 'Sản phẩm', 'Tạo sản phẩm và gán đúng loại, đơn vị.', 'products.create', 'products', 'create', '[name="name"]', 'products'),
                $this->step('opening_stock', 'Tồn đầu kỳ và serial', 'Mỗi đơn vị tồn đầu kỳ phải có đủ serial; tài sản khách không được tính vào tồn bán.', 'products.opening-stock', 'products', 'opening_stock', '#add-opening-row', 'opening_stock'),
                $this->step('partners', 'Đối tác', 'Tạo khách hàng hoặc nhà cung cấp cần thiết.', 'partners.create', 'partners', 'create', '[name="name"]', 'partners'),
                $this->step('employees', 'Tài khoản nhân viên', 'Tạo tài khoản theo profile và kiểm tra quyền hiệu lực.', 'users.create', 'users', 'create', '[name="name"]', 'employee_accounts'),
                $this->step('documents', 'Mẫu phiếu và PDF', 'Kiểm tra cấu hình mẫu phiếu trước khi vận hành.', 'templates.edit', 'templates', 'view', 'main form', 'document_pdf'),
                $this->step('go_live', 'Kiểm tra sẵn sàng', 'Xác nhận các điều kiện tối thiểu liên quan đến bán hàng.', 'assistant.setup', 'settings', 'view', '#assistant-readiness-list', 'go_live'),
            ],
        ]];
    }

    private function step(string $id, string $title, string $body, string $route, string $module, string $action, string $selector, string $readiness, array $params = []): array
    {
        return compact('id', 'title', 'body', 'route', 'module', 'action', 'selector', 'readiness', 'params');
    }
}
