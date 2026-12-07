<?php

namespace Database\Seeders;

use App\ContentStatus;
use App\Models\LegalDocument;
use Illuminate\Database\Seeder;

class LegalDocumentDemoSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $root = LegalDocument::query()->updateOrCreate(
            ['slug' => 'nghi-dinh-412-2026-nd-cp'],
            [
                'parent_id' => null,
                'group_label' => 'Nghị định',
                'document_number' => '412/2026/NĐ-CP',
                'title' => 'Nghị định 412/2026/NĐ-CP',
                'excerpt' => 'Dữ liệu minh họa cấu trúc cây tài liệu pháp luật 4 cấp (Văn bản → Chương → Mục → Điều / Phụ lục) theo phong cách GitBook.',
                'content' => '<h2>Tổng quan văn bản</h2><p>Đây là trang gốc của bộ tài liệu mẫu gồm các Chương, Mục, Điều và Phụ lục được tổ chức theo cấu trúc cây nhiều cấp ở thanh điều hướng bên trái.</p><h2>Hướng dẫn tra cứu</h2><p>Người đọc có thể mở rộng từng nhánh ở sidebar trái, sử dụng tổ hợp phím <strong>Ctrl + K</strong> để tìm nhanh theo tiêu đề hoặc số hiệu, hoặc bấm vào các thẻ mục con bên dưới.</p>',
                'issuing_agency' => 'Chính phủ',
                'issued_date' => '2026-06-15',
                'effective_date' => '2026-08-01',
                'effective_status' => 'Còn hiệu lực',
                'sort_order' => 1,
                'status' => ContentStatus::Published->value,
                'published_at' => $now,
            ],
        );

        $createNode = function (int $parentId, string $slug, string $title, int $sortOrder, string $excerpt, string $content) use ($now): LegalDocument {
            return LegalDocument::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'parent_id' => $parentId,
                    'group_label' => null,
                    'document_number' => null,
                    'title' => $title,
                    'excerpt' => $excerpt,
                    'content' => $content,
                    'sort_order' => $sortOrder,
                    'status' => ContentStatus::Published->value,
                    'published_at' => $now,
                ],
            );
        };

        $createNode(
            $root->id,
            'nghi-dinh-412-2026-gioi-thieu',
            'Giới thiệu',
            1,
            'Thông tin giới thiệu chung và tóm tắt các điểm đáng chú ý của văn bản mẫu.',
            '<h2>Mục đích ban hành</h2><p>Trang giới thiệu cung cấp cái nhìn tổng quan về phạm vi áp dụng, mốc hiệu lực và các nhóm đối tượng cần lưu ý khi tra cứu hồ sơ môi trường.</p><h2>Tài liệu liên quan</h2><p>Quản trị viên có thể đính kèm trực tiếp tệp PDF gốc hoặc bổ sung liên kết tham chiếu ngay trong Filament Admin.</p>',
        );

        $chuong1 = $createNode(
            $root->id,
            'nghi-dinh-412-2026-chuong-1',
            'Chương I. NHỮNG QUY ĐỊNH CHUNG',
            2,
            'Các nguyên tắc chung, phạm vi và đối tượng áp dụng của văn bản mẫu.',
            '<h2>Tóm tắt Chương I</h2><p>Chương này tổng hợp các điều khoản nền tảng về phạm vi điều chỉnh, đối tượng áp dụng và giải thích thuật ngữ chuyên ngành.</p>',
        );

        $createNode(
            $chuong1->id,
            'nghi-dinh-412-2026-dieu-1',
            'Điều 1. Phạm vi điều chỉnh',
            1,
            'Nội dung minh họa cho Điều 1 thuộc Chương I.',
            '<h2>Nội dung Điều 1</h2><p>Nội dung chi tiết của Điều 1 được biên tập trực tiếp trong mục <strong>Văn bản pháp luật</strong> của trang quản trị. Khi có nhiều đề mục H2/H3, cột mục lục bên phải sẽ tự động cập nhật.</p><h3>Lưu ý áp dụng</h3><p>Doanh nghiệp có thể sử dụng nút <strong>Sao chép</strong> ở góc trên để sao chép nhanh nội dung dạng Markdown.</p>',
        );

        $createNode(
            $chuong1->id,
            'nghi-dinh-412-2026-dieu-2',
            'Điều 2. Đối tượng áp dụng',
            2,
            'Nội dung minh họa cho Điều 2 thuộc Chương I.',
            '<h2>Nội dung Điều 2</h2><p>Liệt kê các tổ chức, cơ sở sản xuất, kinh doanh và đơn vị tư vấn thuộc phạm vi điều chỉnh của văn bản.</p>',
        );

        $chuong2 = $createNode(
            $root->id,
            'nghi-dinh-412-2026-chuong-2',
            'Chương II. HÀNH VI VI PHẠM HC TRONG LV BVMT, HÌNH THỨC, MỨC XỬ PHẠT VÀ BIỆN PHÁP KHẮC PHỤC HẬU QUẢ',
            3,
            'Minh họa cấp Chương có tiêu đề dài tự động xuống dòng kèm 2 cấp con (Mục → Điều).',
            '<h2>Cấu trúc Chương II</h2><p>Chương II được chia thành nhiều <strong>Mục</strong> chuyên đề, bên trong mỗi Mục là các <strong>Điều</strong> cụ thể để người đọc dễ dàng tra cứu từng nhóm quy định.</p>',
        );

        $muc1 = $createNode(
            $chuong2->id,
            'nghi-dinh-412-2026-chuong-2-muc-1',
            'Mục 1. Quy định về hồ sơ đánh giá tác động và giấy phép môi trường',
            1,
            'Nhóm điều khoản mẫu cấp 3 (Mục) nằm trong Chương II.',
            '<h2>Tổng quan Mục 1</h2><p>Tập hợp các điều khoản mẫu liên quan đến hồ sơ thủ tục môi trường trước khi vận hành dự án.</p>',
        );

        $createNode(
            $muc1->id,
            'nghi-dinh-412-2026-dieu-10',
            'Điều 10. Quy định về hồ sơ đánh giá tác động môi trường',
            1,
            'Điều khoản mẫu cấp 4 nằm trong Mục 1 của Chương II.',
            '<h2>1. Quy định chung</h2><p>Đây là trang mẫu ở độ sâu <strong>cấp 4</strong> (Nghị định → Chương II → Mục 1 → Điều 10). Thanh breadcrumb phía trên hiển thị đầy đủ đường dẫn từ gốc tới trang hiện tại.</p><h2>2. Biện pháp khắc phục</h2><p>Người đọc có thể chuyển nhanh sang Điều kế tiếp bằng thẻ điều hướng ở cuối trang.</p>',
        );

        $createNode(
            $muc1->id,
            'nghi-dinh-412-2026-dieu-11',
            'Điều 11. Quy định về giấy phép môi trường',
            2,
            'Điều khoản mẫu cấp 4 về giấy phép môi trường.',
            '<h2>Nội dung Điều 11</h2><p>Nội dung minh họa cho quy định quản lý, gia hạn và điều chỉnh giấy phép môi trường của cơ sở.</p>',
        );

        $muc2 = $createNode(
            $chuong2->id,
            'nghi-dinh-412-2026-chuong-2-muc-2',
            'Mục 2. Quy định về nước thải, khí thải và quản lý chất thải',
            2,
            'Nhóm điều khoản mẫu cấp 3 về quan trắc và kiểm soát chất thải.',
            '<h2>Tổng quan Mục 2</h2><p>Tập hợp các quy định mẫu liên quan đến hệ thống xử lý nước thải, khí thải và báo cáo công tác bảo vệ môi trường định kỳ.</p>',
        );

        $createNode(
            $muc2->id,
            'nghi-dinh-412-2026-dieu-18',
            'Điều 18. Kiểm soát xả thải vượt quy chuẩn kỹ thuật',
            1,
            'Điều khoản mẫu cấp 4 thuộc Mục 2 của Chương II.',
            '<h2>Nội dung Điều 18</h2><p>Minh họa trình bày bảng biểu và các điểm lưu ý kỹ thuật trong văn bản pháp luật.</p>',
        );

        $chuong3 = $createNode(
            $root->id,
            'nghi-dinh-412-2026-chuong-3',
            'Chương III. THẨM QUYỀN XỬ PHẠT VÀ CÁC BIỆN PHÁP BẢO ĐẢM VIỆC THI HÀNH QUYẾT ĐỊNH XỬ PHẠM H.C',
            4,
            'Minh họa Chương III có tiêu đề dài xuống dòng nhiều hàng.',
            '<h2>Tổng quan Chương III</h2><p>Trình bày phân cấp thẩm quyền và quy trình phối hợp kiểm tra, giám sát thực thi quy định bảo vệ môi trường.</p>',
        );

        $createNode(
            $chuong3->id,
            'nghi-dinh-412-2026-dieu-56',
            'Điều 56. Thẩm quyền xử lý của cơ quan quản lý địa phương',
            1,
            'Điều khoản mẫu thuộc Chương III.',
            '<h2>Nội dung Điều 56</h2><p>Mô tả tóm tắt thẩm quyền và phạm vi phối hợp của cơ quan quản lý nhà nước tại địa phương.</p>',
        );

        $chuong4 = $createNode(
            $root->id,
            'nghi-dinh-412-2026-chuong-4',
            'Chương IV. ĐIỀU KHOẢN THI HÀNH',
            5,
            'Các quy định về mốc hiệu lực và trách nhiệm tổ chức thực hiện.',
            '<h2>Tổng quan Chương IV</h2><p>Quy định mốc thời gian có hiệu lực, điều khoản chuyển tiếp và trách nhiệm hướng dẫn thi hành.</p>',
        );

        $createNode(
            $chuong4->id,
            'nghi-dinh-412-2026-dieu-75',
            'Điều 75. Hiệu lực thi hành',
            1,
            'Điều khoản hiệu lực thi hành mẫu.',
            '<h2>Nội dung Điều 75</h2><p>Xác định ngày bắt đầu áp dụng và các văn bản liên quan được thay thế hoặc sửa đổi.</p>',
        );

        $createNode(
            $root->id,
            'nghi-dinh-412-2026-phu-luc',
            'Phụ lục',
            6,
            'Danh mục biểu mẫu và bảng tra cứu đính kèm văn bản.',
            '<h2>Danh mục Phụ lục</h2><ul><li>Phụ lục I: Biểu mẫu báo cáo định kỳ.</li><li>Phụ lục II: Danh mục chỉ tiêu quan trắc tham khảo.</li><li>Phụ lục III: Hướng dẫn lập hồ sơ đề nghị cấp phép.</li></ul>',
        );
    }
}
