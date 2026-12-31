// Ba hop qua: may chu boc mon va ve the (⚡qua-nam-moi); tep nay ve hop, hoa, dau va ban phao khi mo.
import { banHat } from './hat-sang.js';
import { veChum, veDau, veHop, veNhanh } from './hoa-canh.js';

const HOP = [['#ff8fa8', '#ffb3c4', '#ffd23f'], ['#ffc53a', '#ffdf83', '#e0416c'], ['#35b9a4', '#86dccd', '#ff8fa8']];
const VE = { mai: () => veNhanh('mai'), dao: () => veNhanh('dao'), chum: veChum, dau: () => veDau('50%') };

function ve(goc) {
  goc.querySelectorAll('[data-ve]:empty').forEach((o) => {
    const t = o.dataset.ve, i = Number(t.slice(4)) - 1;
    o.innerHTML = t.startsWith('hop-') ? veHop(HOP[i], t) : VE[t]();
  });
}

export function dungQua(goc, { tinh }) {
  ve(goc);
  // The qua do may chu dung them sau khi mo hop: ve hoa va dau ngay khi no xuat hien.
  new MutationObserver(() => ve(goc)).observe(goc, { childList: true, subtree: true });
  if (tinh) return;
  addEventListener('qua-mo', (e) => setTimeout(() => {
    const o = goc.querySelector(`.qua[data-hop="${e.detail.hop}"]`); if (!o) return;
    const r = o.getBoundingClientRect(), x = r.left + r.width / 2, y = r.top + r.height * 0.45;
    banHat(x, y, { so: 150, luc: 1.15, toe: 150, vong: 3 }); banHat(x, y, { so: 40, luc: 0.7, loai: ['mai', 'dao'] });
  }, 60));
}
