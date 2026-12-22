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
                'layout'  => 'article',
                'title'   => 'Câu chuyện của Paper Club',
                'eyebrow' => 'Về chúng mình',
                'lead'    => 'Paper Club được tạo nên từ niềm vui rất nhỏ: một cây bút viết êm tay, cuốn sổ mở phẳng và góc bàn gọn gàng mỗi sáng giúp bạn dễ bắt đầu công việc hơn.',
                'highlights' => [
                    ['Tuyển chọn kỹ', 'Dễ dùng, bền đẹp mỗi ngày'],
                    ['Giá & kho rõ ràng', 'Luôn hiển thị đúng hàng còn sẵn'],
                    ['Hỗ trợ tận tâm', 'Cần là có shop trả lời ngay'],
                ],
                'sections' => [
                    [
                        'heading' => 'Vì sao bọn mình chọn lọc từng món đồ?',
                        'body'    => 'Giữa rất nhiều loại văn phòng phẩm na ná nhau, Paper Club ưu tiên những món bạn thật sự muốn cầm lên dùng lại nhiều lần: mực đều không lem, giấy dày dễ viết, kiểu dáng gọn mắt và hợp túi tiền học sinh, sinh viên lẫn dân văn phòng.',
                    ],
                    [
                        'heading' => 'Thấy còn hàng là đặt được ngay',
                        'body'    => 'Giá bán, mức giảm giá và số lượng còn lại trên website luôn khớp với kho thực tế. Lúc bạn bấm Đặt hàng, hệ thống giữ sẵn hàng cho bạn ngay lập tức để không gặp cảnh chờ lâu rồi bị báo hết hàng bất ngờ.',
                    ],
                    [
                        'heading' => 'Ghé thăm hoặc trò chuyện với tụi mình',
                        'body'    => 'Dù bạn đang tìm một chiếc bút hợp tay hay muốn đặt sổ, dụng cụ học tập số lượng lớn cho lớp và văn phòng, cứ nhắn cho Paper Club nhé:',
                        'bullets' => [
                            "Email: {$shopEmail}",
                            "Hotline / Zalo: {$shopPhone}",
                            "Địa chỉ: {$shopAddress}",
                            "Giờ hỗ trợ: {$shopHours}",
                        ],
                    ],
                ],
            ],

            'giao-hang-doi-tra' => [
                'layout'  => 'article',
                'title'   => 'Giao hàng & đổi trả',
                'eyebrow' => 'Hỗ trợ đơn hàng',
                'lead'    => 'Đơn nào cũng được tụi mình bọc chống sốc cẩn thận để sổ không quăn góc, bút không nứt vỏ khi đến tay bạn.',
                'highlights' => [
                    ['Miễn phí ship', 'Cho đơn từ 300.000₫'],
                    ['Phí ship đồng giá', '30.000₫ cho đơn dưới 300.000₫'],
                    ['Đổi trả 7 ngày', 'Khi hàng lỗi hoặc giao nhầm'],
                ],
                'sections' => [
                    [
                        'heading' => 'Phí giao hàng tính thế nào?',
                        'body'    => 'Rất đơn giản, không có phụ phí ẩn theo cân nặng hay khu vực:',
                        'bullets' => [
                            'Đơn từ 300.000₫ (tính trên tiền hàng sau khi đã trừ mã giảm giá): miễn phí vận chuyển.',
                            'Đơn dưới 300.000₫: phí giao hàng đồng giá 30.000₫.',
                            'Trong Giỏ hàng luôn có thanh báo còn thiếu bao nhiêu để được miễn phí ship cho bạn dễ cân đối.',
                        ],
                    ],
                    [
                        'heading' => 'Bao lâu thì nhận được hàng?',
                        'body'    => 'Tụi mình đóng gói và bàn giao đơn trong giờ làm việc ngay sau khi đơn được xác nhận. Với đơn thanh toán chuyển khoản VietQR, shop sẽ giữ sẵn sản phẩm cho bạn trong 15 phút để bạn thong thả quét mã.',
                        'note'    => 'Mẹo nhỏ: nếu bạn cần giao gấp trong ngày hoặc ghi chú giờ nhận hàng (ví dụ: giờ hành chính), hãy điền vào ô Ghi chú ở bước Thanh toán.',
                    ],
                    [
                        'heading' => 'Đặt nhầm món hoặc muốn hủy đơn thì làm sao?',
                        'body'    => 'Bạn có thể vào mục Đơn hàng của tôi để tự bấm hủy ngay khi đơn còn ở trạng thái Chờ xác nhận hoặc Đã xác nhận (với đơn chưa thanh toán online). Nếu đơn đã chuyển sang bước đóng gói/đang giao hoặc bạn đã chuyển khoản rồi, cứ gọi hotline hoặc gửi lời nhắn cho shop để được hỗ trợ nhanh nhất.',
                    ],
                    [
                        'heading' => 'Hàng bị lỗi hoặc giao nhầm — đổi trả trong 7 ngày',
                        'body'    => 'Nếu sản phẩm chẳng may bị gãy, rách, cong gáy do vận chuyển hoặc shop gửi nhầm mẫu, tụi mình sẵn sàng đổi mới hoặc hoàn tiền trong vòng 7 ngày kể từ khi bạn nhận hàng. Chỉ cần 3 bước ngắn:',
                        'bullets' => [
                            'Chụp ảnh hoặc quay ngắn lúc mở hộp thấy rõ tình trạng sản phẩm.',
                            'Gửi kèm mã đơn hàng qua hotline hoặc mục Góp ý & tư vấn.',
                            'Shop kiểm tra nhanh và gửi bù món mới hoặc hoàn tiền cho bạn.',
                        ],
                    ],
                ],
            ],

            'cau-hoi-thuong-gap' => [
                'layout'  => 'faq',
                'title'   => 'Câu hỏi thường gặp',
                'eyebrow' => 'Giải đáp nhanh',
                'lead'    => 'Những điều khách hay hỏi nhất khi mua sắm tại Paper Club. Bấm vào từng câu để xem câu trả lời ngắn gọn, dễ hiểu ngay.',
                'highlights' => [
                    ['Freeship từ 300k', 'Dưới mức này ship 30.000₫'],
                    ['VietQR tự xác nhận', 'Không cần gửi ảnh biên lai'],
                    ['Đổi trả 7 ngày', 'Lỗi vận chuyển là đổi ngay'],
                ],
                'groups' => [
                    [
                        'title' => 'Đặt hàng & giao nhận',
                        'items' => [
                            [
                                'q' => 'Mình chưa đăng ký tài khoản có bỏ đồ vào giỏ trước được không?',
                                'a' => 'Được thoải mái nha! Bạn cứ dạo xem và thêm sản phẩm vào giỏ hàng trước. Lúc bấm Thanh toán, chỉ cần đăng nhập hoặc tạo tài khoản nhanh là toàn bộ đồ trong giỏ vẫn giữ nguyên.',
                            ],
                            [
                                'q' => 'Đơn bao nhiêu thì được miễn phí ship? Phí giao hàng bao nhiêu?',
                                'a' => 'Đơn từ 300.000₫ (tính sau khi đã trừ mã giảm giá) sẽ được miễn phí vận chuyển toàn quốc. Các đơn dưới 300.000₫ áp dụng mức đồng giá 30.000₫.',
                            ],
                            [
                                'q' => 'Đặt nhầm món hoặc ghi sai địa chỉ có tự hủy đơn được không?',
                                'a' => 'Có. Khi đơn còn ở trạng thái Chờ xác nhận hoặc Đã xác nhận (chưa thanh toán online), bạn chỉ cần vào mục Đơn hàng của tôi rồi bấm Hủy đơn là xong. Nếu đơn đã bắt đầu đóng gói hoặc đang giao, bạn liên hệ hotline để shop hỗ trợ nhé.',
                            ],
                        ],
                    ],
                    [
                        'title' => 'Thanh toán & mã giảm giá',
                        'items' => [
                            [
                                'q' => 'Thanh toán VietQR hoạt động thế nào? Có cần chụp màn hình biên lai không?',
                                'a' => 'Không cần gửi ảnh xác nhận đâu! Khi chọn chuyển khoản VietQR (SePay), màn hình sẽ hiện mã QR đã điền sẵn đúng số tiền và nội dung. Bạn chỉ cần mở app ngân hàng quét mã và giữ nguyên nội dung chuyển khoản — hệ thống sẽ tự cập nhật đã thanh toán sau vài giây.',
                            ],
                            [
                                'q' => 'Quá 15 phút chưa kịp chuyển khoản hoặc lỡ chuyển khi đơn đã hủy thì có mất tiền không?',
                                'a' => 'Hoàn toàn không mất tiền bạn nhé:',
                                'bullets' => [
                                    'Nếu quá 15 phút bạn chưa chuyển khoản: đơn sẽ tự hủy để trả lại hàng về kho, lúc nào rảnh bạn chỉ cần đặt lại đơn mới.',
                                    'Nếu bạn lỡ chuyển tiền sau khi đơn đã hủy: giao dịch vẫn được ghi nhận và gửi cảnh báo ngay cho shop để đối soát và hoàn lại 100% cho bạn.',
                                ],
                            ],
                            [
                                'q' => 'Lấy mã giảm giá ở đâu? Sao có lúc nhập mã lại không dùng được?',
                                'a' => 'Bạn bấm nút Ưu đãi màu vàng ở góc phải dưới màn hình để xem các mã đang mở. Ở trang Thanh toán có sẵn nút "Áp dụng ngay" cực tiện. Nếu một mã chưa dùng được, thường là do 1 trong 3 lý do sau:',
                                'bullets' => [
                                    'Tổng tiền hàng chưa đạt mức đơn tối thiểu của mã.',
                                    'Mã đã hết hạn hoặc hết tổng lượt dùng.',
                                    'Bạn đã dùng đủ số lượt cho phép của mã đó (nếu đơn trước bị hủy, lượt dùng sẽ được hoàn lại tự động).',
                                ],
                            ],
                        ],
                    ],
                    [
                        'title' => 'Đổi trả, đánh giá & hỗ trợ',
                        'items' => [
                            [
                                'q' => 'Nhận hàng bị gãy bút, cong sổ hoặc giao nhầm mẫu thì xử lý sao?',
                                'a' => 'Trong vòng 7 ngày từ khi nhận hàng, bạn chụp ảnh hoặc quay ngắn lúc mở gói kèm mã đơn hàng rồi gửi qua hotline hoặc mục Góp ý & tư vấn. Tụi mình sẽ ưu tiên đổi mới miễn phí hoặc hoàn tiền nhanh cho bạn.',
                            ],
                            [
                                'q' => 'Khi nào mình mới viết được đánh giá sản phẩm?',
                                'a' => 'Để mọi đánh giá đều đến từ trải nghiệm mua thật, bạn sẽ thấy khung chấm sao và viết nhận xét ngay khi đơn hàng chứa sản phẩm đó đã giao xong (trạng thái Hoàn thành). Bạn cũng có thể quay lại sửa đánh giá của mình bất kỳ lúc nào.',
                            ],
                            [
                                'q' => 'Mình muốn gợi ý shop nhập thêm món chưa có hoặc hỏi mua số lượng nhiều?',
                                'a' => 'Cứ bấm nút Góp ý & tư vấn màu xanh ở góc phải dưới màn hình (hoặc trang Góp ý & tư vấn), chọn mục "Đề xuất sản phẩm" / "Cần tư vấn" rồi để lại lời nhắn. Tụi mình sẽ đọc và phản hồi sớm nhất.',
                            ],
                        ],
                    ],
                ],
            ],

            'chinh-sach-bao-mat' => [
                'layout'  => 'article',
                'title'   => 'Chính sách bảo mật',
                'eyebrow' => 'Quyền riêng tư của bạn',
                'lead'    => 'Paper Club tôn trọng sự riêng tư của bạn. Tụi mình viết trang này thật ngắn gọn để bạn biết rõ shop lưu gì, dùng để làm gì và hoàn toàn yên tâm khi mua hàng.',
                'highlights' => [
                    ['Không bán dữ liệu', 'Tuyệt đối không chia sẻ cho bên thứ ba'],
                    ['Không theo dõi ngầm', 'Không thu thập hành vi dư thừa'],
                    ['Tự chủ hoàn toàn', 'Chỉnh sửa, xóa thông tin bất cứ lúc nào'],
                ],
                'sections' => [
                    [
                        'heading' => 'Tụi mình chỉ xin đúng thông tin cần thiết',
                        'body'    => 'Khi bạn tạo tài khoản và đặt hàng, Paper Club chỉ lưu những thông tin thật sự cần để giao đúng món đến đúng tay bạn:',
                        'bullets' => [
                            'Họ tên, số điện thoại và địa chỉ giao hàng (phục vụ giao nhận và lưu sổ địa chỉ riêng để lần sau đặt nhanh hơn).',
                            'Email để gửi thông báo đơn hàng và hỗ trợ đặt lại mật khẩu khi bạn quên.',
                        ],
                    ],
                    [
                        'heading' => 'Thông tin bạn gửi qua mục Góp ý & tư vấn',
                        'body'    => 'Khi bạn để lại lời nhắn, tụi mình chỉ lưu tên, số điện thoại, email (nếu bạn điền) và nội dung bạn muốn hỏi để shop liên hệ lại hỗ trợ đúng việc. Tụi mình không gắn mã theo dõi ngầm, không spam quảng cáo và không bán thông tin của bạn cho bất kỳ ai.',
                    ],
                    [
                        'heading' => 'Tài khoản & đơn hàng của bạn luôn riêng tư',
                        'body'    => 'Mật khẩu được mã hóa an toàn một chiều trước khi lưu, không ai (kể cả quản trị viên) xem được mật khẩu gốc của bạn. Mọi trang xem chi tiết đơn hàng, sổ địa chỉ hay hủy đơn đều kiểm tra đúng chủ tài khoản mới cho truy cập.',
                    ],
                    [
                        'heading' => 'Bạn luôn chủ động với thông tin của mình',
                        'body'    => "Bạn có thể tự sửa họ tên, số điện thoại, ảnh đại diện hoặc xóa các địa chỉ cũ ngay trong trang Tài khoản. Nếu muốn hỗ trợ xóa hoặc kiểm tra thông tin khác, chỉ cần gửi email tới {$shopEmail} hoặc gọi {$shopPhone}.",
                    ],
                ],
            ],

            'dieu-khoan-su-dung' => [
                'layout'  => 'article',
                'title'   => 'Điều khoản sử dụng',
                'eyebrow' => 'Quy định chung',
                'lead'    => 'Một vài nguyên tắc đơn giản, công bằng để việc mua bán giữa bạn và Paper Club luôn rõ ràng, dễ chịu ngay từ đầu.',
                'highlights' => [
                    ['Không phí ẩn', 'Tổng tiền hiện rõ trước khi đặt'],
                    ['Giữ hàng QR 15 phút', 'Hết hạn tự mở lại cho người khác'],
                    ['Hoàn lượt mã khi hủy', 'Minh bạch và công bằng'],
                ],
                'sections' => [
                    [
                        'heading' => 'Giá bán & tổng tiền rõ ràng ngay trước khi đặt',
                        'body'    => 'Tạm tính tiền hàng, số tiền được giảm giá và phí vận chuyển luôn được hiển thị đầy đủ tại bước Thanh toán. Giá cuối cùng của đơn được xác nhận dựa trên giá bán và chương trình ưu đãi đang áp dụng ngay thời điểm bạn bấm Đặt hàng — không có phụ phí ẩn sau đó.',
                    ],
                    [
                        'heading' => 'Về việc sử dụng mã giảm giá',
                        'body'    => 'Mỗi đơn hàng áp dụng 1 mã giảm giá phù hợp điều kiện (đơn tối thiểu, thời hạn, số lượt dùng). Nếu đơn hàng không may bị hủy hoặc hết hạn thanh toán, lượt sử dụng mã của bạn sẽ được hoàn lại tự động để dùng cho lần đặt sau.',
                    ],
                    [
                        'heading' => 'Giữ hàng 15 phút với đơn chuyển khoản VietQR',
                        'body'    => 'Khi bạn đặt đơn bằng hình thức VietQR, Paper Club giữ riêng số lượng sản phẩm đó cho bạn trong 15 phút. Nếu quá thời gian mà chưa nhận được thanh toán, đơn sẽ tự hủy để các bạn khác vẫn có thể mua. Nếu bạn lỡ chuyển khoản muộn, shop sẽ chủ động liên hệ hoàn tiền lại đầy đủ.',
                    ],
                    [
                        'heading' => 'Đánh giá chân thực & hỗ trợ khi có nhầm lẫn',
                        'body'    => 'Tụi mình rất trân trọng những đánh giá trung thực từ khách đã mua hàng. Nội dung vi phạm thuần phong mỹ tục hoặc quảng cáo rác có thể bị ẩn để giữ không gian mua sắm sạch sẽ. Khi có bất kỳ sai sót nào về giá, tồn kho hay giao hàng, Paper Club luôn ưu tiên liên hệ và xử lý hợp lý nhất cho bạn.',
                    ],
                ],
            ],
        ];
    }
}
