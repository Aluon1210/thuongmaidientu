// Trang Quet ho: dung BarcodeDetector cua trinh duyet neu co, khong thi (iPhone, Firefox) dung ban zxing-wasm.
// Tep .wasm dong goi cung trang, khong tai tu mang ngoai. zxing-wasm la thu vien di kem barcode-detector.
import { BarcodeDetector as BanThay, prepareZXingModule } from 'barcode-detector/ponyfill';
import wasm from 'zxing-wasm/reader/zxing_reader.wasm?url';

const KIEU = ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'code_39', 'qr_code'];

prepareZXingModule({ overrides: { locateFile: (path, prefix) => (path.endsWith('.wasm') ? wasm : prefix + path) } });

window.taoDocMa = async () => {
    if ('BarcodeDetector' in window) {
        const co = await window.BarcodeDetector.getSupportedFormats();
        const kieu = KIEU.filter((k) => co.includes(k));
        if (kieu.length) return new window.BarcodeDetector({ formats: kieu });
    }

    return new BanThay({ formats: KIEU });
};
