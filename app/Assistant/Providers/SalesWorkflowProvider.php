<?php

namespace App\Assistant\Providers;

use App\Assistant\Contracts\WorkflowProvider;
use App\Models\User;
use App\Services\AssistantReadinessService;

class SalesWorkflowProvider implements WorkflowProvider
{
    public function __construct(private AssistantReadinessService $readiness)
    {
    }

    public function workflows(User $user): array
    {
        $workflows = [];

        if ($user->canDo('sale', 'create')) {
            $workflows[] = $this->resolveStoreInformationStep($user, $this->saleCreate());
            $workflows[] = $this->customerReturnCreate();
        }

        if ($user->canDo('purchase', 'create')) {
            $workflows[] = $this->purchaseCreate();
        }

        if ($user->canDo('quotation', 'create')) {
            $workflows[] = $this->resolveStoreInformationStep($user, $this->quotationCreate());
        }

        if ($user->canDo('sale', 'view')) {
            $workflows[] = $this->pendingWarehouse($user);
            $workflows[] = $this->resolveFaultyItem();
        }

        if ($user->canDo('inventory', 'inspect')) {
            $workflows[] = $this->customerReturnInspect();
        }

        return $workflows;
    }

    private function saleCreate(): array
    {
        $step = fn (string $id, string $title, string $body, string $selector, ?string $readiness = null): array =>
            $this->step($id, $title, $body, 'documents.create', 'sale', 'create', $selector, $readiness, ['type' => 'sale']);

        return [
            'id' => 'sales.create',
            'version' => 1,
            'title' => 'Tạo phiếu bán',
            'description' => 'Hướng dẫn lập phiếu bán bằng tồn sở hữu cửa hàng đang ở khu bán được; người dùng tự kiểm tra và xác nhận lưu.',
            'intents' => ['tạo phiếu bán', 'bán hàng', 'lập phiếu bán', 'tạo đơn bán'],
            'steps' => [
                $step('store_information', 'Kiểm tra thông tin cửa hàng', 'Thông tin cửa hàng phải đầy đủ trước khi lập phiếu. Nếu còn thiếu, dùng “Mở trang thực hiện” để bổ sung.', '[data-assistant-target="document-date"]', 'store_information'),
                $step('warehouse', 'Kiểm tra kho xuất', 'Cần có kho đang hoạt động để xác định nơi xuất hàng.', '[data-assistant-target="document-warehouse"]', 'warehouse'),
                $step('catalog', 'Kiểm tra danh mục', 'Cần đủ loại sản phẩm, đơn vị, bảng giá và VAT đang áp dụng.', '#add-item', 'catalog_basics'),
                $step('products', 'Kiểm tra sản phẩm', 'Cần có sản phẩm đang hoạt động trước khi bán.', '#add-item', 'products'),
                $step('sellable_stock', 'Kiểm tra tồn bán được và serial', 'Mọi đơn vị bán ra phải có serial. Chỉ dùng serial ownership store_stock, đã nhận kho, trạng thái available, ở khu sellable và chưa có disposition.', '#add-item', 'opening_stock'),
                $step('customer', 'Chọn hoặc tạo khách hàng', 'Chọn khách hàng tại ô này. Nếu chưa có, người dùng có thể dùng nút “Khách hàng nhanh”; trợ lý không điền thông tin cá nhân thay người dùng.', '[data-assistant-target="document-partner"] + .combo-filter'),
                $step('date', 'Ngày lập phiếu', 'Kiểm tra ngày lập phiếu theo định dạng dd/mm/yyyy.', '[data-assistant-target="document-date"]'),
                $step('salesperson', 'Nhân viên bán hàng', 'Chọn đúng nhân viên phụ trách phiếu.', '[data-assistant-target="document-salesperson"]'),
                $step('warehouse_select', 'Chọn kho xuất', 'Chọn kho có đủ tồn bán được cho giao dịch.', '[data-assistant-target="document-warehouse"]'),
                $step('add_product', 'Thêm sản phẩm', 'Bấm thêm dòng rồi chọn sản phẩm còn tồn bán được.', '#add-item'),
                $step('product', 'Chọn sản phẩm và số lượng', 'Chọn sản phẩm, nhập số lượng; hệ thống chỉ cho bán khi đủ tồn và đủ serial hợp lệ.', '[data-assistant-target="document-product"] + .combo-filter'),
                $step('serials', 'Quét hoặc chọn từng serial', 'Mở hộp serial và quét/chọn đúng từng serial, đủ số lượng của dòng. Không dùng serial tài sản khách hàng, dịch vụ, cách ly hoặc hàng lỗi.', '[data-assistant-target="document-serials"]'),
                $step('price_vat', 'Giá bán và VAT', 'Kiểm tra đơn giá; VAT chỉ áp dụng khi bật và với hàng mới đủ điều kiện.', '[data-assistant-target="document-unit-price"]'),
                $step('payment', 'Thanh toán', 'Chọn đã thanh toán hoặc công nợ và kiểm tra kênh thanh toán/ngày đến hạn nếu có.', '#payment-method'),
                $step('review', 'Kiểm tra và xác nhận', 'Đối chiếu khách hàng, kho, sản phẩm, serial, giá, VAT và thanh toán. Trợ lý không bấm lưu; người dùng tự chọn Lưu phiếu hoặc Lưu và in khi đã chắc chắn.', '.document-submit-actions [type="submit"][name="action"][value="save"]'),
            ],
        ];
    }

    private function purchaseCreate(): array
    {
        $step = fn (string $id, string $title, string $body, string $selector, ?string $readiness = null): array =>
            $this->step($id, $title, $body, 'documents.create', 'purchase', 'create', $selector, $readiness, ['type' => 'purchase']);

        return [
            'id' => 'purchase.create', 'version' => 1, 'title' => 'Tạo phiếu mua vào',
            'description' => 'Hướng dẫn nhập hàng, serial và thông tin mua; người dùng tự xác nhận lưu phiếu.',
            'intents' => ['nhập hàng', 'mua vào', 'tạo phiếu mua', 'lập phiếu nhập hàng'],
            'steps' => [
                $this->step('store_information', 'Kiểm tra thông tin cửa hàng', 'Thông tin cửa hàng phải đầy đủ trước khi nhập hàng.', 'settings.edit', 'settings', 'view', '[name="store_name"]', 'store_information'),
                $this->step('warehouse', 'Kiểm tra kho nhập', 'Cần có kho đang hoạt động để nhận hàng.', 'warehouses.index', 'warehouse', 'view', 'form[action$="/warehouses"] input[name="name"]', 'warehouse'),
                $this->step('catalog', 'Kiểm tra danh mục', 'Cần đủ loại sản phẩm, đơn vị, VAT và dữ liệu giá phù hợp.', 'master.index', 'product_categories', 'view', 'a[href*="/master/categories/create"]', 'catalog_basics', ['entity' => 'categories']),
                $this->step('products', 'Kiểm tra sản phẩm', 'Chọn sản phẩm có sẵn hoặc để người dùng tự tạo nhanh sản phẩm mới.', 'products.create', 'products', 'create', '[name="name"]', 'products'),
                $step('supplier', 'Chọn hoặc tạo nhà cung cấp', 'Chọn nhà cung cấp; nếu chưa có, dùng nút tạo nhanh và tự nhập thông tin chính xác.', '[data-assistant-target="document-partner"] + .combo-filter'),
                $step('date', 'Ngày và kho nhập', 'Kiểm tra ngày chứng từ và chọn đúng kho nhận.', '[data-assistant-target="document-date"]'),
                $step('add_product', 'Thêm sản phẩm', 'Thêm từng dòng sản phẩm và nhập số lượng thực nhận.', '#add-item'),
                $step('quantity_condition', 'Số lượng', 'Nhập số lượng thực nhận. Mỗi đơn vị phải có đúng một serial duy nhất toàn hệ thống.', '[data-assistant-target="document-quantity"]'),
                $step('condition', 'Tình trạng hàng', 'Chọn mới/cũ đúng thực tế trước khi nhập serial.', '[data-assistant-target="document-condition"]'),
                $step('serials', 'Nhập serial từng đơn vị', 'Quét hoặc nhập đủ serial theo số lượng. Kiểm tra trùng trước khi áp dụng; serial lỗi không được tự cắt bỏ.', '[data-assistant-target="document-serials"]'),
                $step('price_vat_warranty', 'Giá, VAT và bảo hành', 'Kiểm tra giá mua, VAT, bảo hành nhà cung cấp theo từng serial và bảo hành áp dụng.', '[data-assistant-target="document-unit-price"]'),
                $step('payment', 'Thanh toán mua hàng', 'Chọn thanh toán hoặc công nợ và kiểm tra ngày đến hạn.', '#payment-method'),
                $step('review', 'Người dùng xác nhận', 'Đối chiếu nhà cung cấp, kho, số lượng, tình trạng, toàn bộ serial, giá, VAT và bảo hành. Trợ lý không bấm lưu.', '.document-submit-actions [type="submit"][name="action"][value="save"]'),
            ],
        ];
    }

    private function quotationCreate(): array
    {
        $step = fn (string $id, string $title, string $body, string $selector, ?string $readiness = null): array =>
            $this->step($id, $title, $body, 'documents.create', 'quotation', 'create', $selector, $readiness, ['type' => 'quotation']);

        return [
            'id' => 'quotation.create', 'version' => 1, 'title' => 'Tạo báo giá',
            'description' => 'Hướng dẫn lập báo giá theo khách hàng, hiệu lực, giá và VAT; không yêu cầu tồn bán được.',
            'intents' => ['tạo báo giá', 'lập báo giá', 'báo giá khách hàng'],
            'steps' => [
                $step('store_information', 'Kiểm tra thông tin cửa hàng', 'Thông tin cửa hàng phải đầy đủ để phát hành báo giá.', '[data-assistant-target="document-date"]', 'store_information'),
                $step('catalog', 'Kiểm tra danh mục', 'Cần đủ sản phẩm, đơn vị, bảng giá và VAT đang áp dụng.', '#add-item', 'catalog_basics'),
                $step('products', 'Kiểm tra sản phẩm', 'Cần có sản phẩm đang hoạt động. Báo giá không giữ hoặc trừ tồn kho.', '#add-item', 'products'),
                $step('customer', 'Chọn hoặc tạo khách hàng', 'Chọn khách hàng hoặc để người dùng tự tạo nhanh nếu cần.', '[data-assistant-target="document-partner"] + .combo-filter'),
                $step('date_validity', 'Ngày và thời hạn hiệu lực', 'Kiểm tra ngày báo giá và số ngày hiệu lực.', '#validity-days'),
                $step('product', 'Sản phẩm và số lượng dự kiến', 'Thêm sản phẩm, nhập số lượng dự kiến. Không yêu cầu chọn serial và không coi đây là cam kết tồn.', '[data-assistant-target="document-product"] + .combo-filter'),
                $step('price_vat', 'Giá và VAT', 'Kiểm tra đơn giá và VAT theo chính sách báo giá.', '[data-assistant-target="document-unit-price"]'),
                $step('review', 'Người dùng xác nhận', 'Đối chiếu khách hàng, hiệu lực, sản phẩm, giá và VAT. Trợ lý không bấm lưu báo giá.', '.document-submit-actions [type="submit"][name="action"][value="save"]'),
            ],
        ];
    }

    private function customerReturnCreate(): array
    {
        return [
            'id' => 'customer_return.create', 'version' => 2, 'title' => 'Tạo phiếu khách trả hàng',
            'description' => 'Tìm phiếu bán gốc rồi để người dùng mở hành động Trả hàng; hàng nhận lại đi vào khu cách ly chờ kiểm tra.',
            'intents' => ['khách trả hàng', 'tạo phiếu trả hàng', 'nhận hàng khách trả', 'trả lại hàng đã bán'],
            'context' => ['document_id' => ['type' => 'integer', 'resolver' => 'sale_document']],
            'context_start_step' => 'open_return',
            'steps' => [
                $this->step('find_sale', 'Tìm phiếu bán hoặc serial', 'Nhập mã phiếu, khách hàng hoặc serial để tìm đúng phiếu bán gốc. Chỉ xử lý phiếu thuộc phạm vi người dùng được xem.', 'documents.sale.index', 'sale', 'view', '[name="q"]'),
                $this->step('select_sale', 'Chọn phiếu bán cho trợ lý', 'Mở menu Thao tác của đúng phiếu đã giao khách rồi bấm “Chọn cho trợ lý”. Server sẽ xác minh đây là phiếu bán và thuộc phạm vi người dùng được xem.', 'documents.sale.index', 'sale', 'view', '[data-assistant-context-key="document_id"]'),
                $this->contextStep('open_return', 'Mở phiếu khách trả hàng', 'Mở form Trả hàng của đúng phiếu đã chọn. Trợ lý chỉ dựng named GET route sau khi context được server xác minh.', '[name="reason"]'),
                $this->contextStep('return_details', 'Lý do và tình trạng', 'Kiểm tra khách hàng từ phiếu gốc, nhập ngày/lý do/tình trạng và ghi chú cần thiết; không đưa dữ liệu cá nhân vào câu lệnh trợ lý.', '[name="reason"]'),
                $this->contextStep('serials', 'Chọn đúng từng serial', 'Chọn đúng dòng hàng và từng serial khách thực tế trả. Không tự chọn serial ngoài phiếu bán gốc.', '.return-serial-grid input[type="checkbox"]'),
                $this->contextStep('quarantine', 'Người dùng xác nhận gửi cách ly', 'Kiểm tra lại rồi người dùng tự lưu nháp hoặc ghi nhận. Hàng khách trả phải vào khu cách ly chờ Kho hậu kiểm; Kinh doanh không tự kết luận đạt hay lỗi.', '#inventory-return-form [type="submit"][name="action"]'),
            ],
        ];
    }

    private function customerReturnInspect(): array
    {
        return [
            'id' => 'customer_return.inspect', 'version' => 1, 'title' => 'Hậu kiểm hàng khách trả',
            'description' => 'Dành cho tài khoản Kho có quyền hậu kiểm; provider chỉ hướng dẫn, không thay đổi trạng thái serial.',
            'intents' => ['hậu kiểm hàng trả', 'kiểm tra hàng khách trả', 'xử lý hàng chờ kiểm tra'],
            'steps' => [
                $this->step('find_serial', 'Tìm serial trong khu cách ly', 'Tìm serial hoặc sản phẩm đang ở Hàng chờ kiểm tra.', 'inventory.dispositions.index', 'inventory', 'inspect', '[name="q"]', 'inventory_zones'),
                $this->step('inspection_result', 'Chọn kết quả kiểm tra', 'Chọn Đạt hoặc Không đạt theo kết quả thực tế. Không tự hậu kiểm nếu chưa kiểm tra hàng.', 'inventory.dispositions.index', 'inventory', 'inspect', '.serial-inspection-form [name="inspection_result"]'),
                $this->step('passed_condition', 'Phân loại hàng đạt', 'Nếu đạt, chọn hàng mới chỉ khi đã xác nhận đủ tiêu chí; nếu không thì chọn hàng cũ. Hệ thống mới đưa serial về khu bán được.', 'inventory.dispositions.index', 'inventory', 'inspect', '.serial-inspection-form [name="condition"]'),
                $this->step('failed_disposition', 'Chuyển hàng không đạt', 'Nếu không đạt, chọn hướng sửa chữa, bảo hành nhà cung cấp, thanh lý hoặc tiêu hủy để chuyển sang Kho hàng lỗi.', 'inventory.dispositions.index', 'inventory', 'inspect', '.serial-inspection-form [name="disposition"]'),
                $this->step('confirm', 'Người dùng ghi nhận hậu kiểm', 'Nhập kết quả/lý do, kiểm tra lại rồi người có quyền tự bấm Ghi nhận hậu kiểm. Trợ lý không gửi form.', 'inventory.dispositions.index', 'inventory', 'inspect', '.serial-inspection-form [name="reason"]'),
            ],
        ];
    }

    private function pendingWarehouse(User $user): array
    {
        $warehouse = $user->canDo('warehouse', 'manage');
        $body = $warehouse
            ? 'Lọc phiếu pending/picking/ready. Kho chỉ nhận xử lý, quét/chọn serial và hoàn tất hoặc trả lại Kinh doanh theo quyền; không sửa khách hàng, giá, VAT hay trường kinh doanh.'
            : 'Lọc phiếu đang chờ kho xuất. Kinh doanh chỉ xem trạng thái hoặc sửa khi phiếu còn pending/đã được trả lại; không thao tác serial thay Kho và không thấy sửa/xóa trái quyền.';

        return [
            'id' => 'sales.pending_warehouse', 'version' => 1, 'title' => 'Xử lý phiếu bán chờ kho xuất',
            'description' => 'Hướng dẫn đúng ranh giới quyền giữa Kinh doanh và Kho, không tự xuất hàng.',
            'intents' => ['phiếu bán chờ kho xuất', 'đơn bán chờ kho', 'kho xuất hàng', 'xử lý đơn chờ xuất'],
            'steps' => [
                $this->step('filter', 'Lọc trạng thái kho', $body, 'documents.sale.index', 'sale', 'view', '[name="fulfillment_status"]', null, ['fulfillment_status' => 'pending']),
                $this->step('open_action', 'Mở đúng hành động được phép', 'Mở Thao tác để chọn hành động hợp lệ theo vai trò và trạng thái. Không cố mở URL sửa/xóa bị ẩn hoặc dẫn tới 403.', 'documents.sale.index', 'sale', 'view', 'details.action-menu > summary', null, ['fulfillment_status' => 'pending']),
            ],
        ];
    }

    private function resolveFaultyItem(): array
    {
        return [
            'id' => 'sales.resolve_faulty_item', 'version' => 1, 'title' => 'Chọn luồng xử lý máy lỗi',
            'description' => 'Phân biệt khách trả hàng, bảo hành sửa chữa và hàng lỗi đang thuộc kho trước khi thao tác.',
            'intents' => ['xử lý máy lỗi', 'xử lý hàng lỗi', 'máy bị lỗi'],
            'steps' => [[
                'id' => 'choose', 'title' => 'Chọn đúng nguồn hàng',
                'body' => 'Chọn một: (1) khách trả hàng — tìm phiếu bán/serial và tạo phiếu trả; (2) bảo hành sửa chữa — workflow sẽ được module Bảo hành bổ sung; (3) hàng lỗi trong kho — chuyển cho Kho có quyền hậu kiểm/quản lý hàng lỗi. Không tự đổi trạng thái serial.',
                'route' => 'inventory-returns.index', 'module' => 'sale', 'action' => 'view', 'selector' => '[name="q"]', 'readiness' => null, 'params' => [],
            ]],
        ];
    }

    private function step(
        string $id,
        string $title,
        string $body,
        string $route,
        string $module,
        string $action,
        string $selector,
        ?string $readiness = null,
        array $params = [],
    ): array {
        return compact('id', 'title', 'body', 'route', 'module', 'action', 'selector', 'readiness', 'params');
    }

    private function contextStep(string $id, string $title, string $body, string $selector): array
    {
        return $this->step(
            $id,
            $title,
            $body,
            'inventory-returns.create',
            'sale',
            'create',
            $selector,
            null,
            ['type' => 'customer'],
        ) + [
            'context_required' => ['document_id'],
            'context_params' => ['document' => 'document_id'],
        ];
    }

    private function resolveStoreInformationStep(User $user, array $workflow): array
    {
        $states = collect(['store_name', 'store_phone', 'store_address'])
            ->map(fn (string $key) => $this->readiness->stateFor($user, $key))
            ->filter();

        $missing = $states->first(fn (array $state) => ! $state['ready']);

        $workflow['steps'] = collect($workflow['steps'])->map(function (array $step) use ($missing): array {
            if ($step['id'] !== 'store_information') {
                return $step;
            }

            if (! $missing) {
                $step['readiness'] = 'store_name';

                return $step;
            }

            $step['readiness'] = $missing['key'];

            if (! ($missing['actionable'] ?? false)) {
                return $step;
            }

            $step['route'] = 'settings.edit';
            $step['module'] = 'settings';
            $step['action'] = 'view';
            $step['selector'] = '[data-assistant-target="settings.' . $missing['key'] . '"]';
            $step['params'] = [];

            return $step;
        })->values()->all();

        return $workflow;
    }
}
