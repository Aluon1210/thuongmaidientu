// Bo bieu tuong dung chung cho 4 trang mau: chen mot lan vao dau <body>, cac trang goi bang <svg><use href="#i-..."/></svg>
(() => {
  const net = {
    'i-dien-thoai': '<rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><path d="M10.5 18.5h3"/>',
    'i-laptop': '<rect x="4" y="5" width="16" height="11" rx="1.5"/><path d="M2 19h20"/>',
    'i-may-tinh-bang': '<rect x="4" y="2.5" width="16" height="19" rx="2.5"/><path d="M11 18.5h2"/>',
    'i-dong-ho': '<rect x="6.5" y="6.5" width="11" height="11" rx="3"/><path d="M9 6.5 9.6 3h4.8l.6 3.5M9 17.5l.6 3.5h4.8l.6-3.5"/>',
    'i-tai-nghe': '<path d="M4 15v-3a8 8 0 0 1 16 0v3"/><rect x="3" y="14" width="4.5" height="7" rx="1.5"/><rect x="16.5" y="14" width="4.5" height="7" rx="1.5"/>',
    'i-phu-kien': '<path d="M9 3v4M15 3v4"/><path d="M7 7h10v4a5 5 0 0 1-10 0z"/><path d="M12 16v5"/>',
    'i-man-hinh': '<rect x="2.5" y="4" width="19" height="12.5" rx="1.5"/><path d="M8.5 20.5h7M12 16.5v4"/>',
    'i-loa': '<rect x="6" y="2.5" width="12" height="19" rx="2.5"/><circle cx="12" cy="14.5" r="3.2"/><circle cx="12" cy="7" r="1"/>',
    'i-tim': '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/>',
    'i-ghim': '<path d="M12 21s7-6.2 7-11.5a7 7 0 0 0-14 0C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
    'i-khien': '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.3 7.5 9.5 4.3-1.2 7.5-4.9 7.5-9.5V6z"/><path d="m9 12 2.2 2.2L15.5 10"/>',
    'i-cua-hang': '<path d="M3.5 9.5 5 4h14l1.5 5.5"/><path d="M3.5 9.5a2.8 2.8 0 0 0 5.6 0 2.8 2.8 0 0 0 5.6 0 2.8 2.8 0 0 0 5.6 0"/><path d="M5 12v8.5h14V12M10 20.5v-5h4v5"/>',
    'i-tui': '<path d="M5 8h14l-1 12.5H6z"/><path d="M9 10V6.5a3 3 0 0 1 6 0V10"/>',
    'i-nguoi': '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/>',
    'i-xe': '<path d="M2.5 6h11v10h-11z"/><path d="M13.5 9.5h4l3 3.5v3h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
    'i-qr': '<rect x="3.5" y="3.5" width="7" height="7" rx="1"/><rect x="13.5" y="3.5" width="7" height="7" rx="1"/><rect x="3.5" y="13.5" width="7" height="7" rx="1"/><path d="M13.5 13.5h3v3M20.5 13.5v.01M13.5 20.5h.01M17 20.5h3.5V17"/>',
    'i-xuong': '<path d="m6 9 6 6 6-6"/>',
    'i-phai': '<path d="M5 12h14M13 6l6 6-6 6"/>',
    'i-cong': '<path d="M12 5v14M5 12h14"/>',
    'i-dung': '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
    'i-gio': '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
    'i-hop': '<path d="M3.5 7.5 12 3l8.5 4.5v9L12 21l-8.5-4.5z"/><path d="M3.5 7.5 12 12l8.5-4.5M12 12v9"/>',
    'i-chuong': '<path d="M6 16v-5a6 6 0 0 1 12 0v5l1.5 2h-15z"/><path d="M10 20.5a2 2 0 0 0 4 0"/>',
    'i-tong-quan': '<rect x="3.5" y="3.5" width="7" height="9" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="5" rx="1.5"/><rect x="13.5" y="11.5" width="7" height="9" rx="1.5"/><rect x="3.5" y="15.5" width="7" height="5" rx="1.5"/>',
    'i-don': '<path d="M6 3h12v18l-2.5-1.5L13 21l-2.5-1.5L8 21l-2-1.5z"/><path d="M9 8h6M9 12h6M9 16h3"/>',
    'i-kho': '<path d="M3 20.5V9l9-5 9 5v11.5"/><path d="M7 20.5v-8h10v8M7 16.5h10"/>',
    'i-nhom': '<circle cx="9" cy="8.5" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 5.2a3.5 3.5 0 0 1 0 6.6M18 14.2a6.5 6.5 0 0 1 3.5 5.8"/>',
    'i-cay': '<rect x="9" y="3" width="6" height="5" rx="1"/><rect x="3" y="16" width="6" height="5" rx="1"/><rect x="15" y="16" width="6" height="5" rx="1"/><path d="M12 8v4M6 16v-4h12v4"/>',
    'i-cai-dat': '<circle cx="12" cy="12" r="3"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3M5.3 5.3l2.1 2.1M16.6 16.6l2.1 2.1M5.3 18.7l2.1-2.1M16.6 7.4l2.1-2.1"/>',
    'i-nhan': '<path d="M3.5 12.5v-8a1 1 0 0 1 1-1h8l8 8-9 9z"/><circle cx="8" cy="8" r="1.5"/>',
    'i-chuyen': '<path d="M4 8h14l-3.5-3.5M20 16H6l3.5 3.5"/>',
    'i-canh-bao': '<path d="M12 3.5 2.5 20h19z"/><path d="M12 10v4.5M12 17.5v.01"/>',
    'i-tien': '<rect x="2.5" y="6" width="19" height="12" rx="1.5"/><circle cx="12" cy="12" r="2.8"/><path d="M6 9.5v5M18 9.5v5"/>',
    'i-ma-vach': '<path d="M3.5 7V4.5h3M17.5 4.5h3V7M20.5 17v2.5h-3M6.5 19.5h-3V17"/><path d="M7.5 8v8M10.5 8v8M13 8v8M16.5 8v8"/>',
    'i-tang': '<path d="m3.5 16.5 6-6 4 4 7-7"/><path d="M15 7.5h5.5V13"/>',
    'i-giam': '<path d="m3.5 7.5 6 6 4-4 7 7"/><path d="M15 16.5h5.5V11"/>',
    'i-menu': '<path d="M4 7h16M4 12h16M4 17h16"/>',
    'i-dong': '<path d="M6 6l12 12M18 6 6 18"/>',
    'i-kiem-ke': '<rect x="5" y="3.5" width="14" height="17" rx="2"/><path d="M9 3.5V6h6V3.5M9 11l1.8 1.8L15 9M9 16.5h6"/>',
  };
  // Hinh minh hoa san pham: to mau bang bien CSS --than (vo may), --man (man hinh), --phu (chi tiet)
  const minhHoa = {
    'sp-dien-thoai': '<rect x="62" y="16" width="76" height="168" rx="17" fill="var(--than)"/><rect x="67" y="21" width="66" height="158" rx="13" fill="var(--man)"/><path d="M67 120 133 54v-20a13 13 0 0 0-13-13H95L67 49z" fill="#fff" opacity=".16"/><rect x="88" y="28" width="24" height="7.5" rx="3.75" fill="var(--than)"/>',
    'sp-laptop': '<rect x="36" y="38" width="128" height="88" rx="7" fill="var(--than)"/><rect x="42" y="44" width="116" height="76" rx="2.5" fill="var(--man)"/><path d="M42 104 96 44H42z" fill="#fff" opacity=".14"/><path d="M18 130h164l-9 13a5 5 0 0 1-4 2H31a5 5 0 0 1-4-2z" fill="var(--phu)"/><rect x="86" y="130" width="28" height="4" rx="2" fill="var(--than)" opacity=".5"/>',
    'sp-may-tinh-bang': '<rect x="38" y="20" width="124" height="160" rx="13" fill="var(--than)"/><rect x="45" y="27" width="110" height="146" rx="7" fill="var(--man)"/><path d="M45 120 155 40V34a7 7 0 0 0-7-7H118L45 80z" fill="#fff" opacity=".15"/>',
    'sp-dong-ho': '<rect x="76" y="8" width="48" height="56" rx="10" fill="var(--phu)"/><rect x="76" y="136" width="48" height="56" rx="10" fill="var(--phu)"/><rect x="58" y="48" width="84" height="104" rx="24" fill="var(--than)"/><rect x="65" y="55" width="70" height="90" rx="18" fill="var(--man)"/><rect x="142" y="78" width="7" height="20" rx="3" fill="var(--than)"/><text x="100" y="108" text-anchor="middle" font-family="Be Vietnam Pro, sans-serif" font-size="22" font-weight="600" fill="#fff">10:09</text>',
    'sp-tai-nghe': '<path d="M48 120V96a52 52 0 0 1 104 0v24" fill="none" stroke="var(--than)" stroke-width="12" stroke-linecap="round"/><rect x="34" y="104" width="38" height="66" rx="17" fill="var(--than)"/><rect x="128" y="104" width="38" height="66" rx="17" fill="var(--than)"/><rect x="42" y="114" width="22" height="46" rx="11" fill="var(--phu)"/><rect x="136" y="114" width="22" height="46" rx="11" fill="var(--phu)"/>',
    'sp-sac': '<path d="M100 132c0 30 -30 30 -30 52" fill="none" stroke="var(--phu)" stroke-width="7" stroke-linecap="round"/><rect x="66" y="40" width="68" height="92" rx="16" fill="var(--than)"/><rect x="84" y="22" width="8" height="22" rx="3" fill="var(--phu)"/><rect x="108" y="22" width="8" height="22" rx="3" fill="var(--phu)"/><circle cx="100" cy="86" r="10" fill="var(--man)"/>',
  };
  const ve = (id, noiDung, khung) => `<symbol id="${id}" viewBox="${khung}">${noiDung}</symbol>`;
  const sprite = '<svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">'
    + Object.entries(net).map(([id, d]) => ve(id, `<g fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">${d}</g>`, '0 0 24 24')).join('')
    + Object.entries(minhHoa).map(([id, d]) => ve(id, d, '0 0 200 200')).join('')
    + '</svg>';
  document.body.insertAdjacentHTML('afterbegin', sprite);
})();
