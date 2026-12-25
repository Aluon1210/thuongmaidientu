// Dung cung mot thuc the ProseMirror voi Filament, khong sua DOM noi dung de sap xep.
export default function () {
    const { core: { Extension }, pmState: { Plugin, PluginKey, Selection }, pmModel: { Fragment, Slice } } = window.FilamentRichEditor.tiptap;
    const key = new PluginKey('keoThaKhoi');
    const blocks = (doc) => {
        const rows = [];
        doc.forEach((node, pos) => rows.push({ node, pos }));
        return rows;
    };
    const move = (view, from, to) => {
        const node = view.state.doc.nodeAt(from);
        if (!node || to === from || to === from + node.nodeSize) return false;
        const target = to > from ? to - node.nodeSize : to;
        // Tach lan di chuyen khoi khoi thao tac go/dan ngay truoc va sau no.
        const historyKey = view.state.plugins.find((plugin) => /^history\$/.test(plugin.key))?.key;
        const boundary = historyKey?.replace(/^history/, 'closeHistory');
        const tr = view.state.tr.delete(from, from + node.nodeSize).insert(target, node);
        if (boundary) tr.setMeta(boundary, true);
        tr.setSelection(Selection.near(tr.doc.resolve(Math.min(target + 1, tr.doc.content.size))));
        view.dispatch(tr.scrollIntoView());
        if (boundary) view.dispatch(view.state.tr.setMeta(boundary, true));
        view.focus();
        return true;
    };
    const step = (view, direction, pos = null) => {
        const rows = blocks(view.state.doc);
        const position = pos ?? (view.state.selection.$from.depth ? view.state.selection.$from.before(1) : 0);
        const index = rows.findIndex((row) => row.pos === position);
        if (index < 0 || index + direction < 0 || index + direction >= rows.length) return false;
        const other = rows[index + direction];
        return move(view, position, direction < 0 ? other.pos : other.pos + other.node.nodeSize);
    };
    const cleanImages = (fragment) => {
        const nodes = [];
        fragment.forEach((node) => {
            if (node.type.name === 'image') {
                // Anh dan tu nguon ngoai khong di qua kho anh cua du an.
                try {
                    const url = new URL(node.attrs.src || '', document.baseURI);
                    if (url.origin !== location.origin || !url.pathname.startsWith('/storage/')) return;
                } catch {
                    return;
                }
            }
            nodes.push(node.isLeaf ? node : node.copy(cleanImages(node.content)));
        });
        return Fragment.fromArray(nodes);
    };

    return Extension.create({
        name: 'keoThaKhoi',
        addCommands() {
            return {
                chenAnhBaiViet: (image) => ({ state, commands }) => {
                    const paragraph = { type: 'paragraph', content: [image] };
                    // Trong danh sach/trich dan thi chen thanh khoi rieng sau khoi hien tai.
                    if (state.selection.$from.depth > 1) {
                        return commands.insertContentAt(state.selection.$from.after(1), paragraph);
                    }
                    return commands.insertContent(paragraph);
                },
            };
        },
        addKeyboardShortcuts() {
            return {
                'Alt-ArrowUp': () => step(this.editor.view, -1),
                'Alt-ArrowDown': () => step(this.editor.view, 1),
            };
        },
        addProseMirrorPlugins() {
            return [new Plugin({
                key,
                props: {
                    transformPasted: (slice) => new Slice(cleanImages(slice.content), slice.openStart, slice.openEnd),
                    handleDrop: (_view, event) => {
                        if (event.dataTransfer?.files.length) {
                            event.preventDefault();
                            return true;
                        }
                        return false;
                    },
                },
                view(view) {
                    const root = view.dom.closest('[data-rich-editor-key]');
                    if (!root || !view.editable) return {};
                    root.classList.add('bv-soan');
                    const tools = document.createElement('div');
                    tools.className = 'bv-khoi-tools';
                    tools.setAttribute('role', 'group');
                    tools.setAttribute('aria-label', 'Di chuyển khối nội dung');
                    const status = document.createElement('span');
                    status.className = 'bv-thong-bao';
                    status.setAttribute('aria-live', 'polite');
                    const marker = document.createElement('div');
                    marker.className = 'bv-vi-tri-tha';
                    marker.hidden = true;
                    let current = 0;
                    let dragging = null;
                    let target = null;
                    let destroyed = false;
                    const button = (text, label) => {
                        const el = document.createElement('button');
                        el.type = 'button';
                        el.textContent = text;
                        el.title = label;
                        el.setAttribute('aria-label', label);
                        tools.append(el);
                        return el;
                    };
                    const handle = button('⠿', 'Kéo để di chuyển khối');
                    handle.dataset.bvHandle = '';
                    const up = button('↑', 'Chuyển khối lên (Alt + ↑)');
                    const down = button('↓', 'Chuyển khối xuống (Alt + ↓)');
                    root.append(tools, marker, status);

                    const show = (pos) => {
                        if (destroyed) return;
                        const node = view.nodeDOM(pos);
                        if (!(node instanceof HTMLElement)) return;
                        current = pos;
                        tools.style.top = `${node.getBoundingClientRect().top - root.getBoundingClientRect().top + root.scrollTop}px`;
                        up.disabled = pos === 0;
                        down.disabled = pos + view.state.doc.nodeAt(pos).nodeSize === view.state.doc.content.size;
                    };
                    const rowAt = (element) => {
                        let child = element instanceof Element ? element : element?.parentElement;
                        while (child && child.parentElement !== view.dom) child = child.parentElement;
                        if (!child) return null;
                        return blocks(view.state.doc).find((row) => view.nodeDOM(row.pos) === child) ?? null;
                    };
                    const hover = (event) => {
                        if (dragging !== null) return;
                        const row = rowAt(event.target);
                        if (row) show(row.pos);
                    };
                    const focus = () => {
                        const selection = view.state.selection.$from;
                        show(selection.depth ? selection.before(1) : 0);
                    };
                    const reset = () => {
                        dragging = null;
                        target = null;
                        marker.hidden = true;
                        root.classList.remove('bv-dang-keo');
                    };
                    const start = (event) => {
                        if (event.button !== 0) return;
                        event.preventDefault();
                        dragging = current;
                        handle.setPointerCapture(event.pointerId);
                        root.classList.add('bv-dang-keo');
                    };
                    const over = (event) => {
                        if (dragging === null) return;
                        event.preventDefault();
                        event.stopPropagation();
                        const rect = root.getBoundingClientRect();
                        if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) {
                            target = null;
                            marker.hidden = true;
                            return;
                        }
                        const rows = blocks(view.state.doc);
                        const row = rows.find(({ pos }) => {
                            const rect = view.nodeDOM(pos).getBoundingClientRect();
                            return event.clientY < rect.top + rect.height / 2;
                        });
                        target = row ? row.pos : view.state.doc.content.size;
                        const last = rows[rows.length - 1];
                        const y = row ? view.nodeDOM(row.pos).getBoundingClientRect().top : view.nodeDOM(last.pos).getBoundingClientRect().bottom;
                        marker.style.top = `${y - root.getBoundingClientRect().top + root.scrollTop}px`;
                        marker.hidden = false;
                    };
                    const drop = (event) => {
                        if (dragging === null) return;
                        event.preventDefault();
                        event.stopPropagation();
                        if (target !== null) {
                            move(view, dragging, target);
                            status.textContent = 'Đã di chuyển khối. Có thể hoàn tác.';
                        }
                        reset();
                        focus();
                    };
                    const escape = (event) => {
                        if (event.key === 'Escape') reset();
                    };
                    const preventBlur = (event) => event.preventDefault();
                    const goUp = () => { step(view, -1, current); focus(); status.textContent = 'Đã chuyển khối lên.'; };
                    const goDown = () => { step(view, 1, current); focus(); status.textContent = 'Đã chuyển khối xuống.'; };
                    up.addEventListener('mousedown', preventBlur);
                    down.addEventListener('mousedown', preventBlur);
                    up.addEventListener('click', goUp);
                    down.addEventListener('click', goDown);
                    handle.addEventListener('pointerdown', start);
                    handle.addEventListener('pointermove', over);
                    handle.addEventListener('pointerup', drop);
                    handle.addEventListener('pointercancel', reset);
                    root.addEventListener('mousemove', hover);
                    root.addEventListener('focusin', focus);
                    document.addEventListener('keydown', escape);
                    requestAnimationFrame(focus);
                    return {
                        update() { if (dragging === null) focus(); },
                        destroy() {
                            destroyed = true;
                            root.removeEventListener('mousemove', hover);
                            root.removeEventListener('focusin', focus);
                            document.removeEventListener('keydown', escape);
                            tools.remove(); marker.remove(); status.remove();
                            root.classList.remove('bv-soan', 'bv-dang-keo');
                        },
                    };
                },
            })];
        },
    });
}
