## MODIFIED Requirements

### Requirement: Doanh thu, lãi gộp và số đơn theo kỳ

Doanh thu MUST là tổng tiền đơn đã hoàn thành trong kỳ theo giờ Việt Nam, đã trừ hàng trả, gồm thuế. Lãi gộp MUST là doanh thu đã trừ thuế GTGT theo thuế suất từng dòng hàng lúc bán (mã `KCT`, `KKKNT` tính 0%), tiền giảm giá và tiền trừ điểm của đơn chia theo tỷ lệ tiền hàng từng dòng, rồi trừ đi giá vốn của hàng trong các đơn đó. Số đơn bán MUST NOT đếm đơn trả hàng.

#### Scenario: Có đơn bán và đơn trả

- **WHEN** trong kỳ có đơn hoàn thành 1.100.000đ (gồm thuế 10%) giá vốn 700.000đ, và đơn trả nửa đơn đó: -550.000đ (gồm thuế 10%) giá vốn -350.000đ
- **THEN** doanh thu là 550.000đ, lãi gộp 150.000đ, số đơn bán 1

#### Scenario: Chưa có đơn

- **WHEN** kỳ đã chọn chưa có đơn hoàn thành
- **THEN** doanh thu và lãi gộp hiện 0đ, bảng bán chạy hiện thông báo trống
