## Context

`don_hang` đã có `nguoi_huy_id`, `ly_do_huy`, `huy_luc`; `KhoCuaDon::nhapLai` cộng tồn theo giá vốn đã xuất.

## Goals / Non-Goals

Hủy cả đơn trong ca. Không hủy đơn ca đã đóng, không hủy một phần, không thu hồi điểm (KH-05).

## Decisions

- Chỉ người mở ca hủy đơn của ca đó: tiền hoàn ra từ két của họ.
- Khóa ca, rồi đơn, dòng đơn, tồn; cùng chiều với bán (ca rồi tồn).
- Tiền hoàn là một dòng `thanh_toan` âm bằng số đã thu; hạn bảo hành bị xóa, giữ số sê-ri.
- Chuông gửi sau giao dịch qua `ChuongQuay`, trừ người hủy.

## Risks / Trade-offs

- Hủy chỉ phát hiện được sau, qua chuông và lý do (chủ chốt không duyệt trước).
