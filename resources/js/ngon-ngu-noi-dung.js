// Tach du lieu dinh danh va so khoi phan chu duoc phep dich.
const GIU_NGUYEN = /(https?:\/\/[^\s]+|[\w.+-]+@[\w.-]+\.[A-Za-z]{2,}|\b[A-Z]{1,8}[-_]?\d[A-Za-z0-9._/-]*\b|\d[\d.,:/-]*(?:\s?(?:₫|%|(?:đ|VND|USD|mAh|MB|GB|TB|mm|cm|kg|ml|Hz|W|g|m)(?!\p{L})))?)/gu;

export function tachNoiDung(text) {
    const parts = [];
    let offset = 0;
    const add = (value, keep = false) => {
        const chunks = Array.from(value);
        for (let i = 0; i < chunks.length; i += 900) {
            const raw = chunks.slice(i, i + 900).join('');
            const match = raw.match(/^(\s*)([\s\S]*?)(\s*)$/u);
            parts.push({ raw, before: match[1], text: match[2], after: match[3], keep: keep || !/\p{L}/u.test(match[2]) });
        }
    };
    for (const match of text.matchAll(GIU_NGUYEN)) {
        add(text.slice(offset, match.index));
        add(match[0], true);
        offset = match.index + match[0].length;
    }
    add(text.slice(offset));
    return parts;
}

export function ghepNoiDung(parts, translated) {
    return parts.map(part => part.keep ? part.raw : part.before + (translated(part.text) ?? part.text) + part.after).join('');
}
