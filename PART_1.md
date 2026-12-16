# Fullstack Developer Assessment

**Ứng viên:** Nguyễn Huy Dũng  
**Vị trí:** Fullstack Developer  
**Công ty:** MOVIQ CONNECT

## 1. Hãy mô tả một tình huống mà yêu cầu công việc không rõ ràng. Bạn đã xử lý như thế nào?

Trong thời gian làm việc ở công ty trước đây, tôi có nhận được yêu cầu xây dựng một website Academy để đăng tải các khóa học, phục vụ cho nhu cầu đào tạo và bán khóa học cho khác hàng. Tuy nhiên yêu cầu ban đầu chỉ mô tả mục đích website mà chưa có quy trình nghiệp vụ cụ thể.

Sau khi tiếp nhận yêu cầu, tôi chủ động phân tích và đưa ra một số phương án: 
- Thay vì làm hai hệ thống riêng cho đào tạo và bán khóa học, tôi có đưa ra đề xuất dử dụng chung một hệ thống quản lý khóa học, cấu hình quyền truy cập từng đối tượng và khóa học đạo tạo sẽ là hình thức miễn phí và khóa học thương mại sẽ là khóa học trả phí.
- Đối với khóa học nội bộ, tôi đề xuất người quản trị sẽ cấp quyền học theo từng phòng ban hoặc từng nhân viên. Đối với khóa học thương mại khách hàng chỉ được sử dụng khi hoàn tất quy trình mua khóa học
- Tôi đề xuất xây dựng cấu trúc của khóa học theo từng chương và bài học để cho người quản trị có thể chủ động cập nhật nội dung mà không cần đến lập trình viên.
- Tôi đề xuất là lưu lại tiến độ học của người dùng, giúp người dùng có thể học tiếp nội dung đang học và công ty có thể theo dõi được tiến độ đào tạo.

Sau đó tôi tổng hợp lại các phương án và trao đổi với nhưng người phụ trách để thống nhất quy trình nghiệp vụ, xác định nhưng chức năng cần thiết và ưu tiên trước khi phát triển.

## 2. Hãy kể về một tình huống mà code do AI tạo ra bị sai hoặc tiềm ẩn rủi ro. Bạn đã phát hiện và xử lý như thế nào?

Trong quá trình phát triển dự án tienseri.vn, tôi sử dụng AI để hỗ trợ tích hợp GA4 nhằm theo dõi hành vi mua hàng của người dùng. Khi kiểm tra luồng đặt hàng và dữ liệu thống kê, tôi phát hiện `item_id` không nhất quán giữa các event và có nguy cơ ghi nhận trùng event `purchase` khi người dùng reload trang.

Tôi yêu cầu điều chỉnh lại logic để sử dụng dữ liệu đơn hàng từ phía server, thống nhất `item_id` giữa các event và chống trùng giao dịch bằng cách sử dụng `transaction_id` cố định theo ID đơn hàng trong database.

Tôi thấy AI có thể viết code nhanh hơn, nhưng không thể thay tôi chịu trách nhiệm về tính chính xác của dự án. Vì vậy, tôi luôn đánh giá code dựa trên logic nghiệp vụ và kết quả thực tế, chứ không chỉ dựa vào việc code có chạy được hay không.

## 3. Sản phẩm thực tế mà bạn từng triển khai nhanh nhất là gì? Bạn đã bỏ qua hoặc trì hoãn những gì?

Dự án cá nhân của tôi đã đưa vào sử dụng thực tế là tienseri.vn, trang web bán tiền theo ngày tháng năm sinh.

Tôi đã làm và mất khoảng 3 ngày để đưa vào đẩy lên production. Để ra mắt nhanh tôi tập trung vào các chức năng chính như tìm kiếm theo ngày sinh, năm sinh, thêm giỏ hàng, đặt hàng, kiểm tra trùng lặp sản phẩm và trang quản trị và để cập nhật vào quản lý đơn hàng và tôi sẽ phát triển sau những chức năng còn lại vd: thông báo đơn hàng mới, gửi mail khi đặt hàng thành công..

Dự án của tôi đã có đơn hàng thực tế và tôi tiếp tục SEO, theo dõi hành vi người dùng tối ưu giúp chuyển đổi tốt hơn

## 4. Bạn làm thế nào để duy trì chất lượng khi AI có thể tạo ra rất nhiều code trong thời gian ngắn?

Tôi sẽ không kêu AI viết toàn bộ chức năng ngay từ đầu mà là tôi sử dụng AI để phân tích yêu cầu chi tiết và rõ hơn và đánh giá rủi ro trước khi phát triển. Sau đó tôi sẽ chia nhỏ qua công việc để dễ dàng kiểm soát được từng thay đổi để tránh tạo ra những đoạn code không cần thiết.

Khi tôi review code, tôi luôn muốn khả năng tái sử dụng, hiệu năng, bảo mật, và độ ảnh hưởng đến những chức năng hiện có. Với những logic quan trọng tôi đã chủ động kiểm tra các trường hợp ngoại lệ thay vì là kiểm tra code có chạy hay không

Tôi luôn đảm bảo hiểu rõ code và chủ động bảo trì cho sau này

## 5. GitHub và các dự án tiêu biểu

### GitHub

- https://github.com/dungnh999

### Tienseri.vn

- Website: https://tienseri.vn
- Dự án e-commerce cá nhân, phát triển và triển khai các chức năng phục vụ khách hàng thực tế.

### Xóm Coding

- Website: https://xomcoding.me
- Dự án cá nhân về lập trình và nội dung công nghệ.

### Dự án công việc (source code riêng tư)

Tham gia bảo trì và phát triển chức năng trên hệ thống PHP/MySQL cho thị trường Nhật Bản, bao gồm logic nghiệp vụ, giao diện và truy vấn dữ liệu.