<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
/** Trang thông tin tĩnh dùng chung cho các liên kết ở Header & Footer. */
class PageController extends Controller
{
    public function show(string $slug)
    {
        $pages = $this->pages();
        abort_unless(isset($pages[$slug]), 404);

        return view('front.page', [
            'slug' => $slug,
            'page' => $pages[$slug],
        ]);
    }

    private function pages(): array
    {
        $shopEmail   = config('shop.email', 'hello@paperclub.example');
        $shopPhone   = config('shop.phone', '0900 000 000');
        $shopAddress = config('shop.address', 'Địa chỉ cửa hàng — cập nhật sau');
        $shopHours   = config('shop.hours', 'Thứ 2 – Thứ 7 (08:30 – 18:00)');

        return [
            'gioi-thieu' => [
                'title'   => 'Câu chuyện của Paper Club',
                'eyebrow' => 'Về chúng mình',
                'lead'    => 'Paper Club ra đời từ niềm vui nhỏ với những cây bút viết êm tay, cuốn sổ mở phẳng và góc bàn làm việc gọn gàng mỗi sáng.',
                'sections' => [
                    ['Triết lý tuyển chọn', 'Mỗi sản phẩm văn phòng phẩm trên Paper Club được chọn lọc theo tiêu chí thực dụng, bền đẹp và phù hợp cho cả học sinh, sinh viên lẫn nhân viên văn phòng.'],
                    ['Minh bạch giá & tồn kho', 'Giá bán, chương trình khuyến mãi và số lượng tồn kho được đồng bộ trực tiếp từ hệ thống kho, đảm bảo bạn luôn thấy đúng số hàng sẵn sàng giao.'],
                    ['Liên hệ cửa hàng', "Email hỗ trợ: {$shopEmail} · Hotline: {$shopPhone} · Địa chỉ: {$shopAddress} · Giờ làm việc: {$shopHours}."],
                ],
            ],
            'giao-hang-doi-tra' => [
                'title'   => 'Chính sách giao hàng & đổi trả',
                'eyebrow' => 'Hỗ trợ đơn hàng',
                'lead'    => 'Đơn hàng được đóng gói chống sốc cẩn thận và giao toàn quốc với biểu phí rõ ràng ngay tại giỏ hàng.',
                'sections' => [
                    ['Phí vận chuyển & Freeship', 'Miễn phí vận chuyển cho đơn từ 300.000₫ (tính trên giá trị hàng sau giảm giá). Các đơn dưới ngưỡng áp dụng mức đồng giá 30.000₫.'],
                    ['Thời gian xử lý & hủy đơn', 'Bạn có thể tự hủy đơn khi đơn còn ở trạng thái Chờ xác nhận hoặc Đã xác nhận (chưa thanh toán online). Với đơn VietQR SePay, mã QR giữ kho trong 15 phút.'],
                    ['Đổi trả khi hàng lỗi', 'Hỗ trợ đổi mới hoặc hoàn tiền trong 7 ngày nếu sản phẩm hư hỏng do vận chuyển hoặc sai mẫu mã. Vui lòng giữ nguyên mã đơn hàng để tra cứu nhanh.'],
                ],
            ],
            'cau-hoi-thuong-gap' => [
                'title'   => 'Câu hỏi thường gặp',
                'eyebrow' => 'FAQ',
                'lead'    => 'Tổng hợp các thắc mắc phổ biến về đặt hàng, thanh toán VietQR và quản lý tài khoản tại Paper Club.',
                'sections' => [
                    ['Làm sao thanh toán qua VietQR (SePay)?', 'Tại bước Thanh toán, chọn VietQR (SePay). Hệ thống sinh mã QR gắn sẵn số tiền và mã đơn hàng; sau khi bạn chuyển khoản, hệ thống tự động xác nhận trong vài giây.'],
                    ['Tôi chuyển khoản nhầm sau khi đơn đã hủy thì sao?', 'Hệ thống vẫn ghi nhận giao dịch và tự động gửi cảnh báo cho quản trị viên để đối soát hoàn tiền thủ công cho bạn.'],
                    ['Khi nào tôi có thể viết đánh giá sản phẩm?', 'Để đảm bảo đánh giá chân thực, chỉ khách hàng có đơn hàng đã giao thành công (Hoàn thành) chứa sản phẩm đó mới có thể gửi và chỉnh sửa đánh giá.'],
                ],
            ],
            'chinh-sach-bao-mat' => [
                'title'   => 'Chính sách bảo mật',
                'eyebrow' => 'Quyền riêng tư',
                'lead'    => 'Paper Club chỉ thu thập thông tin cần thiết để xử lý đơn hàng, giao nhận và thông báo trạng thái qua email.',
                'sections' => [
                    ['Dữ liệu cá nhân & Sổ địa chỉ', 'Họ tên, số điện thoại và địa chỉ giao hàng chỉ phục vụ việc giao đơn và lưu sổ địa chỉ riêng của tài khoản bạn.'],
                    ['Thông tin từ biểu mẫu Góp ý & tư vấn', 'Cửa hàng chỉ lưu họ tên, số điện thoại, email (nếu có) và nội dung bạn tự điền qua form góp ý để đội ngũ hỗ trợ liên hệ lại; tuyệt đối không thu thập dữ liệu theo dõi ngầm và không bán hay chia sẻ thông tin của bạn cho bên thứ ba.'],
                    ['Bảo vệ phiên đăng nhập & đơn hàng', 'Mọi truy cập xem chi tiết hoặc hủy đơn hàng đều kiểm tra quyền chủ sở hữu; mật khẩu được mã hóa một chiều bằng Bcrypt trước khi lưu trữ.'],
                ],
            ],
            'dieu-khoan-su-dung' => [
                'title'   => 'Điều khoản sử dụng',
                'eyebrow' => 'Quy định chung',
                'lead'    => 'Khi đặt hàng tại Paper Club, bạn đồng ý với các quy tắc xác nhận đơn và giữ tồn kho minh bạch của hệ thống.',
                'sections' => [
                    ['Giá bán & Mã giảm giá', 'Mọi giá trị đơn hàng, giảm giá coupon và phí vận chuyển cuối cùng được xác định theo dữ liệu máy chủ tại thời điểm xác nhận đặt hàng.'],
                    ['Giới hạn thanh toán trực tuyến', 'Đơn hàng chọn phương thức chuyển khoản SePay sẽ tự động hủy và hoàn lại tồn kho nếu quá 15 phút chưa ghi nhận thanh toán thành công.'],
                ],
            ],
        ];
    }
}
