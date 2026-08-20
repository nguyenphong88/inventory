<?php

namespace App\Assistant\Providers;

use App\Assistant\Contracts\WorkflowProvider;
use App\Models\ProductCategory;
use App\Models\Unit;
use App\Models\User;

class InventoryWorkflowProvider implements WorkflowProvider
{
    public function workflows(User $user): array
    {
        $workflows = [];
        if ($user->canDo('inventory', 'view')) {
            $workflows[] = [
                'id' => 'inventory.find_serial', 'version' => 1, 'title' => 'Tìm serial trong tồn kho',
                'description' => 'Mở trang tồn kho và đưa con trỏ tới ô tìm kiếm serial.',
                'intents' => ['tìm serial', 'tra serial', 'serial ở đâu', 'kiểm tra serial'],
                'steps' => [[
                    'id' => 'search', 'title' => 'Nhập serial cần tìm', 'body' => 'Nhập toàn bộ hoặc một phần serial rồi bấm Lọc.',
                    'route' => 'inventory.index', 'module' => 'inventory', 'action' => 'view', 'selector' => '[name="q"][list="inventory-suggestions"]', 'readiness' => null, 'params' => [],
                ]],
            ];
        }
        if ($user->canDo('products', 'create')) {
            $catalogSteps = [
                ['id'=>'name','title'=>'Tên sản phẩm','body'=>'Nhập tên dễ nhận biết. Bạn chưa cần lưu sản phẩm ở bước này.','route'=>'products.create','module'=>'products','action'=>'create','selector'=>'[name="name"]','readiness'=>null,'params'=>[]],
            ];
            if (! ProductCategory::query()->exists()) {
                $canCreateCategory = $user->canDo('product_categories', 'create');
                $catalogSteps[] = ['id'=>'setup-category','title'=>'Thiếu loại sản phẩm','body'=>$canCreateCategory ? 'Hệ thống chưa có Loại sản phẩm. Bấm Mở trang thực hiện, sau đó bấm nút Tạo nhanh cạnh ô chọn để tự nhập loại mới.' : 'Hệ thống chưa có Loại sản phẩm và bạn không có quyền tạo. Hãy liên hệ quản trị viên để bổ sung loại sản phẩm trước khi lưu.','route'=>'products.create','module'=>'products','action'=>'create','selector'=>'[data-quick-prerequisite-trigger="category"]','readiness'=>null,'params'=>[]];
            }
            if (! Unit::query()->exists()) {
                $canCreateUnit = $user->canDo('units', 'create');
                $catalogSteps[] = ['id'=>'setup-unit','title'=>'Thiếu đơn vị tính','body'=>$canCreateUnit ? 'Hệ thống chưa có Đơn vị tính. Bấm Mở trang thực hiện, sau đó bấm nút Tạo nhanh cạnh ô chọn để tự nhập đơn vị mới.' : 'Hệ thống chưa có Đơn vị tính và bạn không có quyền tạo. Hãy liên hệ quản trị viên để bổ sung đơn vị tính trước khi lưu.','route'=>'products.create','module'=>'products','action'=>'create','selector'=>'[data-quick-prerequisite-trigger="unit"]','readiness'=>null,'params'=>[]];
            }
            $catalogSteps[] = ['id'=>'category','title'=>'Loại sản phẩm','body'=>'Gõ để tìm rồi chọn đúng loại sản phẩm trong danh sách.','route'=>'products.create','module'=>'products','action'=>'create','selector'=>'[data-product-autocomplete="category"] [role="combobox"]','readiness'=>null,'params'=>[]];
            $catalogSteps[] = ['id'=>'unit','title'=>'Đơn vị và serial','body'=>'Gõ để tìm rồi chọn đơn vị có hệ số serial phù hợp trong danh sách.','route'=>'products.create','module'=>'products','action'=>'create','selector'=>'[data-product-autocomplete="unit"] [role="combobox"]','readiness'=>null,'params'=>[]];
            $workflows[] = [
                'id' => 'catalog.create_product', 'version' => 1, 'title' => 'Tạo sản phẩm',
                'description' => 'Dẫn qua tên, loại và đơn vị sản phẩm.',
                'intents' => ['tạo sản phẩm', 'thêm sản phẩm', 'sản phẩm mới'],
                'steps' => $catalogSteps,
            ];
        }
        if ($user->canDo('products', 'opening_stock')) {
            $workflows[] = [
                'id' => 'inventory.opening_stock', 'version' => 1, 'title' => 'Nhập tồn đầu kỳ',
                'description' => 'Thêm từng dòng tồn và nhập đủ serial tương ứng.',
                'intents' => ['nhập tồn đầu', 'tồn đầu kỳ', 'thêm tồn kho ban đầu'],
                'steps' => [
                    ['id'=>'add','title'=>'Thêm dòng tồn','body'=>'Bấm Thêm dòng rồi chọn sản phẩm.','route'=>'products.opening-stock','module'=>'products','action'=>'opening_stock','selector'=>'#add-opening-row','readiness'=>'products','params'=>[]],
                    ['id'=>'serials','title'=>'Nhập đủ serial','body'=>'Số serial phải đúng bằng số lượng của dòng.','route'=>'products.opening-stock','module'=>'products','action'=>'opening_stock','selector'=>'.opening-serials','readiness'=>null,'params'=>[]],
                ],
            ];
        }
        if ($user->canDo('users', 'create')) {
            $employeeSteps = [
                ['id'=>'name','title'=>'Họ và tên','body'=>'Nhập họ tên để nhận biết tài khoản. Đây là trường bắt buộc.','route'=>'users.create','module'=>'users','action'=>'create','selector'=>'[data-assistant-target="user.name"]','readiness'=>null,'params'=>[],'client_validation'=>'required'],
                ['id'=>'email','title'=>'Email công việc','body'=>'Nhập email đúng định dạng và chưa dùng cho tài khoản khác. Trợ lý chỉ kiểm tra ngay trên trình duyệt, không lưu email vào phiên.','route'=>'users.create','module'=>'users','action'=>'create','selector'=>'[data-assistant-target="user.email"]','readiness'=>null,'params'=>[],'client_validation'=>'required'],
                ['id'=>'role','title'=>'Loại tài khoản','body'=>'Chọn đúng profile: Kinh doanh, Kho, Kế toán, Bảo hành hoặc Quản trị. Profile quyết định quyền mặc định.','route'=>'users.create','module'=>'users','action'=>'create','selector'=>'[data-assistant-target="user.role"]','readiness'=>null,'params'=>[],'client_validation'=>'required'],
            ];
            if ($user->isSuperAdmin()) {
                $employeeSteps[] = ['id'=>'status','title'=>'Trạng thái hoạt động','body'=>'Kiểm tra tài khoản được phép hoạt động sau khi lưu. Chỉ Super Admin mới quản lý trạng thái tài khoản khác.','route'=>'users.create','module'=>'users','action'=>'create','selector'=>'[data-assistant-target="user.active"]','readiness'=>null,'params'=>[]];
            }
            $employeeSteps[] = ['id'=>'password','title'=>'Mật khẩu','body'=>'Đặt mật khẩu tối thiểu 8 ký tự. Trợ lý không đọc, gửi hoặc ghi mật khẩu vào audit.','route'=>'users.create','module'=>'users','action'=>'create','selector'=>'[data-assistant-target="user.password"]','readiness'=>null,'params'=>[],'client_validation'=>'required'];
            $employeeSteps[] = ['id'=>'password_confirmation','title'=>'Xác nhận mật khẩu','body'=>'Nhập lại đúng mật khẩu vừa đặt. Giá trị chỉ được so sánh trong trình duyệt; server vẫn xác thực khi bạn tự lưu.','route'=>'users.create','module'=>'users','action'=>'create','selector'=>'[data-assistant-target="user.password_confirmation"]','readiness'=>null,'params'=>[],'client_validation'=>'password_confirmation'];
            if ($user->isSuperAdmin()) {
                $employeeSteps[] = ['id'=>'permissions','title'=>'Quyền tùy chỉnh','body'=>'Chỉ đổi quyền khi có yêu cầu rõ ràng; nếu không, giữ profile quyền đã chọn.','route'=>'users.create','module'=>'users','action'=>'create','selector'=>'[data-assistant-target="user.permissions"]','readiness'=>null,'params'=>[]];
            }
            $employeeSteps[] = ['id'=>'review','title'=>'Rà soát và tự lưu','body'=>'Kiểm tra họ tên, email, profile, trạng thái và quyền. Sau khi chắc chắn, bạn tự bấm Lưu; Trợ lý không gửi form.','route'=>'users.create','module'=>'users','action'=>'create','selector'=>'[data-assistant-target="user.submit"]','readiness'=>null,'params'=>[]];
            $workflows[] = [
                'id' => 'accounts.create_employee', 'version' => 2, 'title' => 'Tạo tài khoản nhân viên',
                'description' => 'Dẫn từng trường bắt buộc trên form; Trợ lý không đọc hoặc lưu email, mật khẩu và không tự bấm Lưu.',
                'intents' => ['tạo nhân viên', 'tạo tài khoản', 'thêm người dùng'],
                'steps' => $employeeSteps,
            ];
        }
        return $workflows;
    }
}
