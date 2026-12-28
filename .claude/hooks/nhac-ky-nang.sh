#!/usr/bin/env bash
# In loi nhac goi ky nang cho Claude Code (hookSpecificOutput.additionalContext)
case "$1" in
  prompt)
    su_kien=UserPromptSubmit
    loi='Nhắc: đối chiếu bảng "Gọi kỹ năng nào, lúc nào" trong AGENTS.md và tự gọi kỹ năng hợp tình huống (thiet-ke-chuc-nang, openspec-explore, openspec-propose, openspec-update-change, openspec-apply-change, openspec-archive-change). Câu hỏi đơn giản hoặc thay đổi nhỏ cục bộ thì bỏ qua.' ;;
  csdl)
    su_kien=PreToolUse
    loi='Đang sửa tệp thay đổi cơ sở dữ liệu. Theo AGENTS.md việc này cần hồ sơ OpenSpec: chưa có hồ sơ trong openspec/changes/ cho việc này thì dừng và gọi kỹ năng openspec-propose; đã có hồ sơ được duyệt thì làm theo openspec-apply-change.' ;;
  quyen)
    su_kien=PreToolUse
    loi='Đang sửa quy tắc phân quyền. Theo AGENTS.md việc này cần hồ sơ OpenSpec: chưa có hồ sơ trong openspec/changes/ cho việc này thì dừng và gọi kỹ năng openspec-propose; đã có hồ sơ được duyệt thì làm theo openspec-apply-change. Kiểm tra cả phạm vi đơn vị.' ;;
  *) exit 0 ;;
esac
printf '{"hookSpecificOutput":{"hookEventName":"%s","additionalContext":"%s"}}\n' "$su_kien" "${loi//\"/\\\"}"
