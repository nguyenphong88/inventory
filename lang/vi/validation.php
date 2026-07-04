<?php
return [
 'required'=>'Trường :attribute là bắt buộc.','required_if'=>'Trường :attribute là bắt buộc khi :other có giá trị :value.','unique'=>':attribute đã tồn tại trong hệ thống.','regex'=>':attribute không đúng định dạng.','email'=>':attribute phải là địa chỉ email hợp lệ.','exists'=>':attribute đã chọn không tồn tại.','integer'=>':attribute phải là số nguyên.',
 'min'=>['numeric'=>':attribute phải tối thiểu :min.','string'=>':attribute phải có ít nhất :min ký tự.','array'=>':attribute phải có ít nhất :min mục.'],
 'max'=>['numeric'=>':attribute không được lớn hơn :max.','string'=>':attribute không được vượt quá :max ký tự.','array'=>':attribute không được vượt quá :max mục.','file'=>':attribute không được vượt quá :max KB.'],
 'attributes'=>['name'=>'Tên','phone'=>'Số điện thoại','tax_code'=>'Mã số thuế','representative'=>'Người đại diện','invoice_email'=>'Email nhận hóa đơn','customer_phone'=>'Số điện thoại người mang đến','serial_text'=>'Serial number','product_category_id'=>'Loại sản phẩm','product_id'=>'Sản phẩm'],
];
