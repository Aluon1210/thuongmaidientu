// Tach du lieu dinh danh va so khoi phan chu duoc phep dich.
const GIU_NGUYEN = /(https?:\/\/[^\s]+|[\w.+-]+@[\w.-]+\.[A-Za-z]{2,}|\b[A-Z]{1,8}[-_]?\d[A-Za-z0-9._/-]*\b|\d[\d.,:/-]*(?:\s?(?:₫|₭|%|(?:đ|VND|USD|mAh|MB|GB|TB|mm|cm|kg|ml|Hz|W|g|m)(?!\p{L})))?)/gu;

export function tachNoiDung(text) {
    const parts = [];
    let offset = 0;
    const add = (value, keep = false) => {
        const chunks = Array.from(value);
        for (let i = 0; i < chunks.length;) {
            let end = Math.min(i + 900, chunks.length);
            // Cat o cuoi cau, khong co thi o khoang trang, de khong dich nua cau hoac nua tu.
            if (end < chunks.length) {
                const khung = chunks.slice(i, end).join('');
                const cut = Math.max(khung.search(/[.!?…。！？][^.!?…。！？]*$/u) + 1, 0) || khung.search(/\s\S*$/u) + 1;
                if (cut > 300) end = i + Array.from(khung.slice(0, cut)).length;
            }
            const raw = chunks.slice(i, end).join('');
            i = end;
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

// Quyet dinh 5 cua doi-ngon-ngu-dich-tu-dong: chu ngan duoi nguong khong co trong bang thi giu tieng Viet.
export const NGUONG_AM_TIET = 8;

export const khoaBang = text => text.replace(/\s+/gu, ' ').trim();

export const soAmTiet = text => text.split(/\s+/u).filter(word => /\p{L}/u.test(word)).length;

// Tra ve { cach: 'bang', dich } khi co trong bang, 'giu' khi ngan, 'may' khi can dich may.
export function cachDich(text, bang) {
    const khoa = khoaBang(text);
    if (bang && Object.hasOwn(bang, khoa) && typeof bang[khoa] === 'string') return { cach: 'bang', dich: bang[khoa] };
    return { cach: soAmTiet(text) < NGUONG_AM_TIET ? 'giu' : 'may' };
}
