# Comfa: giao diện kiểu bombas.com cho Flatsome + WooCommerce

Child theme Flatsome dựng lại bố cục và trải nghiệm mua hàng của bombas.com cho shop áo in, mũ, hoodie và tất. Tên thương hiệu, logo, ảnh và nội dung là dữ liệu mẫu tự tạo, không dùng tài sản của Bombas.

Ảnh xem trước nằm trong `previews/`. Chi tiết thiết kế: `DESIGN_SPEC.md`.

## Cấu trúc

| Thư mục | Nội dung |
| --- | --- |
| `child-theme/comfa-child/` | Child theme: CSS, JS và các hook WooCommerce. Không ghi đè template nào của Flatsome hay WooCommerce. |
| `ux-builder/` | Nội dung UX Builder: trang chủ, UX Block (footer, mega menu, khối giới thiệu ở trang sản phẩm, 404) và các trang Mission, Help & FAQ, Shipping & Returns, Size Guide, Contact, Privacy Policy, Terms of Service, Return & Refund Policy, DMCA, Intellectual Property Claim Form. |
| `demo-images/` | Ảnh mẫu (sản phẩm theo từng màu, ảnh lifestyle, logo). |
| `setup/` | `setup.sh`, `seed.php`, `check-demo.php`, `catalog.json` và `make-art.py` (tạo lại ảnh sản phẩm theo màu). |

## Cài đặt

Cần có sẵn theme Flatsome (bản có license, không kèm trong repo) và plugin WooCommerce đã kích hoạt. Nên cài trên site mới: script đổi tên site, tiền tệ sang USD, trang chủ và Theme Options.

```sh
WP_CLI_CMD='wp --path=/var/www/html' WP_PATH=/var/www/html bash comfa/setup/setup.sh
```

Script chép child theme, ảnh và nội dung UX Builder vào site, kích hoạt `comfa-child`, chạy `seed.php` rồi `check-demo.php`. Chạy lại được nhiều lần: sản phẩm khớp theo SKU, còn trang và UX Block bạn đã sửa thì được giữ nguyên.

## Chỉnh sửa

- **Trang chủ, footer, mega menu, 404, khối giới thiệu sản phẩm (`pdp-story`):** sửa bằng UX Builder.
- **Xem thử trang chủ:** `/home-demo/` dùng `hero-v2`, `home-demo-collections`, `home-demo-discover`, `home-demo-closing` và `footer-v2`, xen phần thân trang chủ lúc seed. Mega menu Shop dùng UX Block `home-demo-mega` của menu **Comfa Home Demo**. Dải cam kết, tìm kiếm mobile và header thu gọn chỉ áp dụng cho demo. Phần đánh giá lấy tối đa ba đánh giá WooCommerce đã duyệt, bỏ qua dữ liệu seed, và không dùng ảnh minh họa như ảnh của khách. Trang demo có `noindex`, không nằm trong menu hay sitemap và không thay trang chủ, header, menu hoặc footer toàn site. Để chỉ cài demo trên một site Comfa đang chạy, dùng `wp eval-file seed.php home-demo /path/to/ux-builder` với sáu file block tương ứng trong `blocks/`.
- **Demo thẻ sản phẩm:** chỉ lưới sản phẩm trên `/home-demo/` hiện tối đa ba chấm màu trước nút `+N`, ảnh minh họa mặt sau khi rê chuột và nhãn New / Best seller / Free ship. Nhãn New / Best seller dựa vào ngày tạo, thẻ hoặc `_cf_badge`; Free ship chỉ hiện khi sản phẩm có lựa chọn đạt ngưỡng và checkout xác định đơn đủ điều kiện ở Mỹ.
- **Demo mua hàng trên Sunrise Trail (Studio):** thanh Add to Bag xuất hiện trên mobile sau khi cuộn qua nút mua. Khi chưa chọn tổ hợp hợp lệ, thanh đưa khách về phần tùy chọn. Size Guide dùng bảng trên trang Size Guide và hình đo từ UX Block `studio-size-guide`. Để chỉ cài block trên site đang chạy, dùng `wp eval-file seed.php studio-size-guide /path/to/ux-builder`.
- **Trang giỏ hàng (Bag):** dùng nguyên template Cart của Flatsome, chỉ đổi bố cục bằng CSS và hook. Tự cập nhật khi đổi số lượng, khối tổng tiền bám theo khi cuộn, số thứ tự các bước, dòng cam kết dưới ô mã giảm giá: Flatsome > Theme Options > WooCommerce > Cart. Nội dung giỏ trống: UX Block `bag-empty`. Mục "Goes well with": Cross-sells của từng sản phẩm (Linked Products).
- **Trang thanh toán (Checkout):** trang WooCommerce dùng shortcode `[woocommerce_checkout]`. Bố cục theo mẫu Checkout Glossier/Dewier: email tách khỏi địa chỉ, các bước Information → Shipping → Payment có phần xem lại thông tin và nút chỉnh sửa; mã giảm giá và tiến độ miễn phí vận chuyển nằm trong tóm tắt đơn. Desktop có hai cột; mobile mở tóm tắt bằng nút “Show order summary”. Các biểu mẫu, vận chuyển, mã giảm giá, cổng thanh toán và trang xác nhận vẫn do WooCommerce xử lý. Không cần plugin checkout hay thiết lập Theme Options riêng.
- **Màu, font, header, layout danh mục và sản phẩm:** Flatsome > Theme Options.
- **Bố cục sản phẩm Studio (`pdp-studio`):** sửa nội dung trực tiếp trong UX Builder của sản phẩm được gán block. Để dùng cho sản phẩm khác: Products → Edit → Product data → Product layout → Custom product layout → **Studio Product Layout**. Chọn **None** để trở lại bố cục mặc định. Không đổi layout chung trong Theme Options. Demo gán riêng cho Sunrise Trail; màu Navy / M / Unisex T-Shirt có giá khuyến mãi $19.95 từ $22.95. Chỉ giao diện swatches Color và Size được tùy chỉnh riêng; các thành phần còn lại dùng giao diện sẵn có của Flatsome/Comfa. Gallery, swatches, tồn kho và giỏ dùng Flatsome/WooCommerce; Save for later dùng YITH nếu plugin đó đang bật. Kiểm tra nội dung tác giả, giao hàng và hoàn trả trước khi gán cho sản phẩm khác.
- **Dải chữ chạy trên trang chủ:** shortcode `[cf_ticker text="Câu 1|Câu 2"]`. **Hàng "Shop by Colour":** shortcode `[cf_color_nav]`, tự lấy các màu đang có sản phẩm và dẫn tới trang Shop đã lọc theo màu đó. Phần này vẫn có trên trang chủ chính, không được sao chép sang `/home-demo/`.
- **Sản phẩm:** sản phẩm biến thể chuẩn của WooCommerce với ba thuộc tính Pack, Color, Size. Giá gói là giá khuyến mãi của biến thể; nhãn "10% Pack Savings" được tính từ đó. Gói mặc định của mỗi sản phẩm là gói rẻ nhất (Single); thẻ sản phẩm hiện giá này, và sắp xếp, lọc theo giá cũng tính theo giá thấp nhất. Ô màu và ô size dùng tính năng Swatches có sẵn của Flatsome.
- **Sản phẩm in theo yêu cầu (một thiết kế, nhiều loại sản phẩm):** sản phẩm biến thể với ba thuộc tính Product (`pa_style`, 14 loại: Unisex T-Shirt, Hoodie, Sweatshirt, Ceramic Mug ...), Color (`pa_color`) và Size (`pa_size`, XS–5XL và 11oz/15oz). Mỗi biến thể là một tổ hợp loại × màu × size có thật, giá = giá của loại + phụ thu size (2XL +$2, 3XL +$3, 4XL +$4, 5XL +$5, 15oz +$2). Cả ba thuộc tính chạy hoàn toàn trên cơ chế Attributes/Swatches của Flatsome: kiểu swatch đặt ở Products → Attributes (Product = Image, Color = Color, Size = Label), kích thước và hình dạng ô đặt ở Swatch size / Swatch shape của từng thuộc tính, bố cục nhãn và màu viền ô đang chọn đặt ở Theme Options → WooCommerce → Product Page → Swatches. Lựa chọn không đi cùng các lựa chọn khác được WooCommerce vô hiệu và Flatsome gạch chéo; bấm vào ô gạch chéo sẽ chuyển sang lựa chọn đó và giữ lại những lựa chọn còn hợp lệ. Để cơ chế này chạy với thiết kế có hàng trăm biến thể, theme nâng ngưỡng `woocommerce_ajax_variation_threshold` lên 1000; các dữ liệu ảnh và giá trùng lặp chỉ lưu một lần cho mỗi form và được khôi phục trước khi WooCommerce chạy. Thêm hay xóa biến thể trong wp-admin là đủ, không có dữ liệu riêng nào của theme cần cập nhật. Danh sách loại, màu, size và giá của dữ liệu mẫu nằm trong `styles` và `designs` của `setup/catalog.json`.
- **Nhãn "In Demand" / "New"** và dòng Product Highlight: custom field `_cf_badge` và `_cf_highlight` của sản phẩm. Ghi chú dưới size: `_cf_size_notes`.
- **Ngưỡng freeship, mã chào mừng, dòng chữ trên thanh khuyến mãi:** filter `cf_settings` (xem `inc/setup.php`).
- **Thêm thiết kế in mẫu:** thêm ảnh thiết kế một màu (nền đen, nét trắng) vào `setup/art-src/print/`, khai báo trong `designs` của `setup/catalog.json`, rồi chạy `make-art.py` và `setup.sh`.
- **Thêm màu sản phẩm mẫu:** sửa `setup/catalog.json`, chạy `python3 comfa/setup/make-art.py` (cần Pillow và numpy) rồi chạy lại `setup.sh`.
- **Wall Art:** danh mục WooCommerce riêng với ba thiết kế Comfa, mỗi thiết kế có 15 biến thể. Format (`pa_art-format`) và Size (`pa_art-size`) dùng nhãn Flatsome; Frame (`pa_art-frame`) dùng chấm màu. Các thuộc tính này cũng lọc được trong sidebar Shop. Kích thước 12 × 16, 18 × 24, 24 × 32 in; giá USD theo thứ tự đó: Art Print $24/$34/$46, Wrapped Canvas $39/$54/$72, Framed Print (đen, trắng hoặc gỗ tự nhiên) $49/$66/$89. Các trang Wall Art giữ bố cục sản phẩm mặc định và dùng hai mục mở rộng **Description** và **Specifications**. Sửa dữ liệu mẫu trong `wall_art` của `setup/catalog.json`; dựng lại mockup từ nét in Comfa bằng `python3 comfa/setup/make-wall-art.py` (Pillow). Để chỉ nhập Wall Art vào site Comfa đã cài, chép các ảnh mockup vào thư mục uploads `comfa-demo/`, đặt `catalog.json` cùng thư mục với `seed.php`, rồi chạy `wp eval-file seed.php wall-art`. Lệnh này không cài lại nội dung, menu hay tùy chọn toàn site.

## Trước khi mở bán

- Thay ảnh, mô tả, đánh giá mẫu và các trang chính sách bằng nội dung thật.
- Số "250,000+ Items Given" và chương trình "One Bought = One Given" là nội dung mẫu; chỉ giữ nếu shop thật sự có chương trình này.
- Form đăng ký nhận tin lưu mỗi email thành một mục trong menu Subscribers của wp-admin và gọi action `cf_newsletter_signup`; cần nối với dịch vụ email của bạn (kể cả bước xác nhận email nếu cần).
- Form báo cáo vi phạm sở hữu trí tuệ (`/ip-claim/`, shortcode `[cf_ip_claim_form]`) lưu mỗi báo cáo thành một mục trong menu IP Claims của wp-admin (chỉ quản trị viên xem được) và gửi email tới địa chỉ quản trị của site; đổi người nhận bằng filter `cf_ip_claim_recipient`. Cần cấu hình SMTP để email được gửi đi.
- Privacy Policy, Terms of Service, Return & Refund Policy và DMCA là văn bản mẫu: điền các chỗ trong `[ngoặc vuông]` (tên pháp nhân, địa chỉ, quốc gia, ngày cập nhật), thay email `privacy@example.com` / `legal@example.com`, sửa điều kiện đổi trả theo chính sách thật và nhờ người có chuyên môn rà soát.
- `seed.php` đặt trang Privacy Policy mẫu làm trang chính sách bảo mật trong Settings → Privacy, trừ khi shop đã chọn một trang đã xuất bản. Bản nháp "Privacy Policy" mặc định của WordPress được chuyển sang đường dẫn `privacy-policy-draft` (vẫn là bản nháp). Link "Privacy" ở footer chỉ hiện khi trang được chọn đã xuất bản. Trong nội dung trang, dùng `[cf_privacy_link text="Privacy Policy"]` để link luôn trỏ tới trang được chọn (trang Terms of Service dùng cách này).
- Giá, phụ thu size, bảng màu và số đo trong Size Guide của sản phẩm in theo yêu cầu là dữ liệu mẫu; thay bằng số liệu của xưởng in bạn dùng. Một thiết kế bán trên cả 14 loại có khoảng 950 biến thể.
- Cấu hình vận chuyển và cổng thanh toán thật. Dữ liệu mẫu bật COD, phí giao $6, freeship từ $75 và mã `HELLO10` giảm 10%.
