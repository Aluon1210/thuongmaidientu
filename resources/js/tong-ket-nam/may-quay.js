// May quay: ghep cac hinh phang thanh mot khung hinh bang WebGL, roi xu ly ca khung nhu trinh dung video
// (phong giat, rung, tach mau, bong hinh, nhoe theo huong, che khung, loe sang). Khong dung thu vien.
const DINH = 'attribute vec2 a; uniform mat3 m; varying vec2 v; void main() { v = a; gl_Position = vec4((m * vec3(a, 1.0)).xy, 0.0, 1.0); }';
const HINH = 'precision mediump float; varying vec2 v; uniform sampler2D u; uniform vec4 nhuom; uniform float mo; void main() { vec4 c = texture2D(u, v); c.rgb = mix(c.rgb, nhuom.rgb * c.a, nhuom.a); gl_FragColor = c * mo; }';
const DINH_CUOI = 'attribute vec2 a; varying vec2 v; void main() { v = a; gl_Position = vec4(a.x * 2.0 - 1.0, 1.0 - a.y * 2.0, 0.0, 1.0); }';
const CUOI = `precision highp float;
varying vec2 v; uniform sampler2D u; uniform vec2 co, tam, tach; uniform vec4 may, nhoe, loe, nhieu; uniform vec2 hon; uniform float guong;
vec3 lay(vec2 p) { p = 1.0 - abs(mod(p, 2.0) - 1.0); return texture2D(u, vec2(p.x, 1.0 - p.y)).rgb; }
float ng(float x) { return fract(sin(x * 127.1 + nhieu.y * 311.7) * 43758.5453); }
vec2 quay(vec2 p, float z) {
  vec2 q = (p - tam) * co; float c = cos(may.y), s = sin(may.y);
  return vec2(c * q.x + s * q.y, c * q.y - s * q.x) / z / co + tam + may.zw;
}
vec3 ba(vec2 p) { return vec3(lay(p + tach).r, lay(p).g, lay(p - tach).b); }
void main() {
  vec2 p = v;
  if (guong > 0.5) p.x = abs(p.x - 0.5) + 0.5;
  if (nhieu.x > 0.0) { float d = floor(p.y * nhieu.z); if (ng(d) < nhieu.x) p.x += (ng(d + 9.0) - 0.5) * nhieu.w; }
  vec2 q = quay(p, may.x), huong = nhoe.xy + (q - tam) * nhoe.z; vec3 m;
  if (dot(huong * co, huong * co) > 2.0) {
    float lech = fract(sin(dot(gl_FragCoord.xy, vec2(12.9898, 78.233))) * 43758.5453); m = vec3(0.0);
    for (int i = 0; i < 8; i++) m += ba(q + huong * ((float(i) + lech) / 8.0 - 0.5));
    m /= 8.0;
  } else m = ba(q);
  if (hon.y > 0.004) m = mix(m, lay(quay(p, may.x * hon.x)), hon.y);
  gl_FragColor = vec4(mix(m, loe.rgb, loe.a), 1.0);
}`;

const mau = (h) => [1, 3, 5].map((i) => parseInt(h.slice(i, i + 2), 16) / 255);

export class MayQuay {
  constructor(canvas) {
    const kieu = { alpha: false, antialias: false, depth: false, stencil: false, powerPreference: 'high-performance' };
    this.cv = canvas; const gl = (this.gl = canvas.getContext('webgl2', kieu) || canvas.getContext('webgl', kieu)); if (!gl) throw new Error('Máy không có WebGL');
    this.muot = typeof WebGL2RenderingContext !== 'undefined' && gl instanceof WebGL2RenderingContext; this.hong = false; this.kho = [];
    canvas.addEventListener('webglcontextlost', (e) => { e.preventDefault(); this.hong = true; });
    this.p1 = this.dung(DINH, HINH, ['m', 'u', 'nhuom', 'mo']); this.p2 = this.dung(DINH_CUOI, CUOI, ['u', 'co', 'tam', 'tach', 'may', 'nhoe', 'loe', 'nhieu', 'hon', 'guong']);
    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer()); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([0, 0, 1, 0, 0, 1, 1, 1]), gl.STATIC_DRAW); gl.enableVertexAttribArray(0); gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0);
    gl.enable(gl.BLEND); gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL, true);
    this.an = gl.createTexture(); this.khung = gl.createFramebuffer();
    const c = document.createElement('canvas'); c.width = c.height = 1; const x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, 1, 1); this.trang = this.nap(c);
  }

  dung(dinh, manh, ten) {
    const { gl } = this, p = gl.createProgram();
    for (const [loai, ma] of [[gl.VERTEX_SHADER, dinh], [gl.FRAGMENT_SHADER, manh]]) { const s = gl.createShader(loai); gl.shaderSource(s, ma); gl.compileShader(s); if (!gl.getShaderParameter(s, gl.COMPILE_STATUS) && !gl.isContextLost()) throw new Error(gl.getShaderInfoLog(s)); gl.attachShader(p, s); }
    gl.bindAttribLocation(p, 0, 'a'); gl.linkProgram(p); if (!gl.getProgramParameter(p, gl.LINK_STATUS) && !gl.isContextLost()) throw new Error(gl.getProgramInfoLog(p));
    return { p, ...Object.fromEntries(ten.map((t) => [t, gl.getUniformLocation(p, t)])) };
  }

  /** Dua mot canvas len bo xu ly hinh. giai = true thi tra lai bo nho cua canvas ngay. */
  nap(cv, giai = false) {
    const { gl } = this, t = gl.createTexture(), h = { t, w: cv.width, h: cv.height };
    gl.bindTexture(gl.TEXTURE_2D, t); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, cv);
    for (const [k, g] of [['MAG_FILTER', 'LINEAR'], ['MIN_FILTER', this.muot ? 'LINEAR_MIPMAP_LINEAR' : 'LINEAR'], ['WRAP_S', 'CLAMP_TO_EDGE'], ['WRAP_T', 'CLAMP_TO_EDGE']]) gl.texParameteri(gl.TEXTURE_2D, gl[`TEXTURE_${k}`], gl[g]);
    if (this.muot) gl.generateMipmap(gl.TEXTURE_2D);
    if (giai) cv.width = cv.height = 0; this.kho.push(t); return h;
  }
  bo(...hs) { hs.forEach((h) => { if (h?.t) { this.gl.deleteTexture(h.t); this.kho = this.kho.filter((t) => t !== h.t); } }); }

  kichThuoc(w, h, dpr) {
    const { gl } = this; this.w = w; this.h = h; const W = Math.round(w * dpr), H = Math.round(h * dpr); if (this.W === W && this.H === H) return; this.W = W; this.H = H; this.dpr = dpr; this.cv.width = W; this.cv.height = H;
    gl.bindTexture(gl.TEXTURE_2D, this.an); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, W, H, 0, gl.RGBA, gl.UNSIGNED_BYTE, null);
    for (const [k, g] of [['MAG_FILTER', 'LINEAR'], ['MIN_FILTER', 'LINEAR'], ['WRAP_S', 'CLAMP_TO_EDGE'], ['WRAP_T', 'CLAMP_TO_EDGE']]) gl.texParameteri(gl.TEXTURE_2D, gl[`TEXTURE_${k}`], gl[g]);
    gl.bindFramebuffer(gl.FRAMEBUFFER, this.khung); gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, this.an, 0);
  }

  moKhung(nen = '#8fdcff') {
    const { gl } = this; gl.bindFramebuffer(gl.FRAMEBUFFER, this.khung); gl.viewport(0, 0, this.W, this.H); gl.disable(gl.SCISSOR_TEST);
    gl.clearColor(...mau(nen), 1); gl.clear(gl.COLOR_BUFFER_BIT); gl.useProgram(this.p1.p); gl.uniform1i(this.p1.u, 0); this.tron = '';
  }
  /** Chi ve trong khung chu nhat nay (diem anh CSS); khong truyen gi thi bo gioi han. */
  gioiHan(x, y, w, h) { const { gl, dpr } = this; if (x === undefined) return gl.disable(gl.SCISSOR_TEST); gl.enable(gl.SCISSOR_TEST); gl.scissor(Math.round(x * dpr), Math.round((this.h - y - h) * dpr), Math.round(w * dpr), Math.round(h * dpr)); }

  /**
   * Dat mot hinh. (x, y) la diem neo tinh bang diem anh CSS, rong va cao cung vay; bo cao thi giu ti le.
   * neo = vi tri diem neo trong hinh (0..1); goc = do; lat = -1 de lat guong; xien = keo lech phan duoi.
   */
  ve(h, x, y, rong, { cao = (rong * h.h) / h.w, neo = [0.5, 0.5], goc = 0, lat = 1, xien = 0, mo = 1, nhuom = null, dam = 1, tron = 'thuong' } = {}) {
    if (mo <= 0.003 || !h) return; const { gl, p1 } = this, r = (goc * Math.PI) / 180, c = Math.cos(r), s = Math.sin(r), rx = rong * lat, kx = 2 / this.w, ky = -2 / this.h;
    // a trong [0,1]^2 -> diem anh -> toa do cat cua WebGL; ma tran xep theo cot.
    const ux = c * rx, uy = s * rx, vx = c * xien - s * cao, vy = s * xien + c * cao, ox = x - ux * neo[0] - vx * neo[1], oy = y - uy * neo[0] - vy * neo[1];
    gl.uniformMatrix3fv(p1.m, false, [ux * kx, uy * ky, 0, vx * kx, vy * ky, 0, ox * kx - 1, oy * ky + 1, 1]);
    gl.uniform1f(p1.mo, mo); gl.uniform4f(p1.nhuom, ...(nhuom ? mau(nhuom) : [0, 0, 0]), nhuom ? dam : 0);
    if (tron !== this.tron) { this.tron = tron; if (tron === 'nhan') gl.blendFunc(gl.DST_COLOR, gl.ONE_MINUS_SRC_ALPHA); else gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA); }
    gl.bindTexture(gl.TEXTURE_2D, h.t); gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
  }
  o(x, y, w, h, m, mo = 1) { this.ve(this.trang, x, y, w, { cao: h, neo: [0, 0], nhuom: m, mo }); }

  /** Dua khung da ghep ra man hinh, kem hieu ung. Do dai tinh bang diem anh CSS. */
  xuat({ phong = 1, goc = 0, rung = [0, 0], tam = [0.5, 0.5], tach = [0, 0], nhoe = [0, 0], toa = 0, hon = [1, 0], loe = 0, mauLoe = '#fffdf2', nhieu = 0, hat = 0, xe = 0.24, guong = 0 } = {}) {
    const { gl, p2, w, h } = this; gl.disable(gl.SCISSOR_TEST); gl.bindFramebuffer(gl.FRAMEBUFFER, null); gl.viewport(0, 0, this.W, this.H); gl.disable(gl.BLEND); gl.useProgram(p2.p);
    gl.bindTexture(gl.TEXTURE_2D, this.an); gl.uniform1i(p2.u, 0); gl.uniform2f(p2.co, w, h); gl.uniform2f(p2.tam, ...tam); gl.uniform2f(p2.tach, tach[0] / w, tach[1] / h);
    gl.uniform4f(p2.may, phong, (goc * Math.PI) / 180, -rung[0] / w, -rung[1] / h); gl.uniform4f(p2.nhoe, nhoe[0] / w, nhoe[1] / h, toa, 0);
    gl.uniform4f(p2.loe, ...mau(mauLoe), loe); gl.uniform4f(p2.nhieu, nhieu, hat, 22, xe); gl.uniform2f(p2.hon, ...hon); gl.uniform1f(p2.guong, guong);
    gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4); gl.enable(gl.BLEND);
  }
  /** Goi sau xuat(): cac lenh ve() tiep theo nam thang tren man hinh, khong bi phong, rung hay tach mau, nen chu dung yen de doc. */
  lenMat() { this.gl.useProgram(this.p1.p); this.tron = ''; }
}
