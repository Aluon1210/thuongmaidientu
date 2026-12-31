import { test } from 'node:test';
import assert from 'node:assert/strict';
import { tachNoiDung, ghepNoiDung, cachDich, soAmTiet } from '../../resources/js/ngon-ngu-noi-dung.js';

test('giu so tien, ma chung tu, email va khoang trang', () => {
    const original = '  Đơn DH123456: 1.250.000 ₫, gửi tới a@example.com.  ';
    const parts = tachNoiDung(original);
    const map = new Map([['Đơn', 'Order'], [', gửi tới', ', send to']]);
    assert.equal(ghepNoiDung(parts, text => map.get(text)), '  Order DH123456: 1.250.000 ₫, send to a@example.com.  ');
    assert.equal(ghepNoiDung(parts, () => undefined), original);
});

test('doan dai duoc chia va ghep lai nguyen ven', () => {
    const original = 'Nội dung 😀 '.repeat(400);
    const parts = tachNoiDung(original);
    assert.ok(parts.every(part => Array.from(part.text).length <= 900));
    assert.equal(ghepNoiDung(parts, () => undefined), original);
});

test('giu duong dan va so luong', () => {
    const original = 'Có 12 món ở https://example.com/a?b=2';
    assert.equal(ghepNoiDung(tachNoiDung(original), text => ({ Có: 'Have', 'món ở': 'items at' })[text]), 'Have 12 items at https://example.com/a?b=2');
});

test('giu ky hieu dong sau so tien nhung khong nuot chu dong', () => {
    const giu = text => tachNoiDung(text).filter(part => part.keep).map(part => part.raw);
    assert.deepEqual(giu('giá 199.000đ.'), ['199.000đ', '.']);
    assert.deepEqual(giu('199.000 đ/tháng'), ['199.000 đ']);
    assert.deepEqual(giu('Còn 5 đồng'), ['5']);
});

test('giu don vi do di lien so nhung khong nuot chu', () => {
    const giu = text => tachNoiDung(text).filter(part => part.keep).map(part => part.raw);
    assert.deepEqual(giu('Apple Watch SE 3 GPS 40mm'), ['3', '40mm']);
    assert.deepEqual(giu('Pin 5000 mAh, 128GB'), ['5000 mAh', ', ', '128GB']);
    assert.deepEqual(giu('Có 5 món'), ['5']);
    assert.deepEqual(giu('Còn 2 giờ'), ['2']);
});

test('doan dai cat o cuoi cau hoac khoang trang, khong cat giua tu', () => {
    const cau = 'Áo thun mềm mại thoáng mát cho mùa hè rất dễ chịu. ';
    const parts = tachNoiDung(cau.repeat(40)).filter(part => !part.keep);
    assert.ok(parts.length > 1);
    assert.ok(parts.every(part => part.text.endsWith('.')));
    const khongDau = 'chu '.repeat(400) + 'cuoi';
    const tu = tachNoiDung(khongDau).filter(part => !part.keep);
    assert.ok(tu.every(part => /^chu|^cuoi/.test(part.text) && /(chu|cuoi)$/.test(part.text)));
    assert.equal(ghepNoiDung(tachNoiDung(cau.repeat(40)), () => undefined), cau.repeat(40));
    const mot = 'x'.repeat(2000);
    assert.equal(ghepNoiDung(tachNoiDung(mot), () => undefined), mot);
});

test('chu giong HTML duoc gui va ghep nhu chu thuong', () => {
    const original = 'Xem <b>chi tiết</b> & "khuyến mãi"';
    const parts = tachNoiDung(original);
    assert.equal(ghepNoiDung(parts, () => '<img src=x onerror=alert(1)>'), '<img src=x onerror=alert(1)>');
    assert.equal(parts.filter(part => !part.keep).map(part => part.text).join(''), original);
});

test('nhan tron so giu so va dau cach o hai ben', () => {
    const original = 'Còn 3 cửa hàng, giao trong 2 giờ';
    const map = { Còn: 'Available at', 'cửa hàng, giao trong': 'stores, delivery within', giờ: 'hours' };
    assert.equal(ghepNoiDung(tachNoiDung(original), text => map[text]), 'Available at 3 stores, delivery within 2 hours');
});

test('tra bang truoc, chu ngan thieu bang giu tieng Viet, doan dai dich may', () => {
    const bang = { 'Giỏ hàng': 'Cart', 'Thêm vào giỏ': 'Add to cart' };
    assert.deepEqual(cachDich('Giỏ hàng', bang), { cach: 'bang', dich: 'Cart' });
    // Khoa gop khoang trang nhu tren trang.
    assert.deepEqual(cachDich('Thêm  vào\n giỏ', bang), { cach: 'bang', dich: 'Add to cart' });
    assert.deepEqual(cachDich('Điện thoại Samsung Galaxy A55', bang), { cach: 'giu' });
    assert.deepEqual(cachDich('Một hai ba bốn năm sáu bảy', bang), { cach: 'giu' });
    assert.deepEqual(cachDich('Một hai ba bốn năm sáu bảy tám', bang), { cach: 'may' });
    assert.deepEqual(cachDich('Giỏ hàng', null), { cach: 'giu' });
    // Khoa trung ten thuoc tinh cua Object khong duoc coi la co trong bang.
    assert.deepEqual(cachDich('constructor', {}), { cach: 'giu' });
    assert.deepEqual(cachDich('__proto__', JSON.parse('{"__proto__": 1}')), { cach: 'giu' });
});

test('dem am tiet bo qua dau cau va ky hieu', () => {
    assert.equal(soAmTiet('  Còn   hàng — ngay! '), 3);
    assert.equal(soAmTiet('— · …'), 0);
});

test('bang dich that: du 15 ngon ngu, cung bo khoa (tru tieng Lao dich tay), moi khoa tra duoc', async () => {
    const fs = await import('node:fs');
    const { khoaBang } = await import('../../resources/js/ngon-ngu-noi-dung.js');
    const thuMuc = new URL('../../lang/giao-dien/', import.meta.url);
    const tep = fs.readdirSync(thuMuc).filter(ten => ten.endsWith('.json')).sort();
    assert.deepEqual(tep, ['cs', 'de', 'en', 'es', 'fr', 'id', 'it', 'ja', 'ko', 'lo', 'nl', 'pt', 'th', 'zh-Hant', 'zh'].map(ma => `${ma}.json`).sort());
    const docBang = ten => JSON.parse(fs.readFileSync(new URL(ten, thuMuc), 'utf8'));
    const khoa = Object.keys(docBang('en.json')).sort();
    // Tieng Lao chi dich tay chu cua trang ban hang (khong co may dich); chu thieu hien tieng Viet.
    const dichTay = ['lo.json'];
    for (const ten of tep) {
        const bang = docBang(ten);
        if (!dichTay.includes(ten)) assert.deepEqual(Object.keys(bang).sort(), khoa, `${ten} khac bo khoa`);
        for (const [goc, dich] of Object.entries(bang)) assert.ok(typeof dich === 'string' && dich.trim(), `${ten}: ${goc} rong`);
    }
    // Khoa phai dung la mot phan chu sau khi tach so, ma, tien; neu khong se khong bao gio khop.
    for (const goc of new Set([...khoa, ...dichTay.flatMap(ten => Object.keys(docBang(ten)))])) {
        const phan = tachNoiDung(goc).filter(part => !part.keep);
        assert.ok(phan.length === 1 && khoaBang(phan[0].text) === goc, `khoa khong tra duoc: ${goc}`);
    }
});
