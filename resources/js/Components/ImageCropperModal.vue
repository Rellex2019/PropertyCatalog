<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    src: { type: String, default: '' },
    title: { type: String, default: 'Кадрирование фото' },
    initialObjectPosition: { type: String, default: '50% 50%' },
    initialWidth: { type: Number, default: 1200 },
    initialHeight: { type: Number, default: 800 },
    initialFrameX: { type: Number, default: null },
    initialFrameY: { type: Number, default: null },
    initialFrameW: { type: Number, default: null },
    initialFrameH: { type: Number, default: null },
});
const emit = defineEmits(['close', 'apply']);

const box = ref(null);
const img = ref(null);
const dragging = ref(false);
const resizing = ref(null);
const dragOffset = ref({ x: 0, y: 0 });
const startFrame = ref(null);
const startPoint = ref({ x: 0, y: 0 });
const frame = ref({ x: 0, y: 0, w: 120, h: 90, ox: 0, oy: 0, dw: 0, dh: 0, maxX: 0, maxY: 0 });
const aspect = ref('free');

const parsePos = (val) => {
    const m = String(val || '50% 50%').match(/([\d.]+)%\s+([\d.]+)%/);
    return { x: m ? Math.min(100, Math.max(0, Number(m[1]))) : 50, y: m ? Math.min(100, Math.max(0, Number(m[2]))) : 50 };
};

const baseRatio = computed(() => {
    const w = Number(props.initialWidth || 1200);
    const h = Number(props.initialHeight || 800);
    return (w > 0 && h > 0) ? (w / h) : (4 / 3);
});

const layout = () => {
    const b = box.value;
    const im = img.value;
    if (!b || !im || !im.naturalWidth || !im.naturalHeight) return;
    const bw = b.clientWidth;
    const bh = b.clientHeight;
    const scale = Math.min(bw / im.naturalWidth, bh / im.naturalHeight);
    const dw = im.naturalWidth * scale;
    const dh = im.naturalHeight * scale;
    const ox = (bw - dw) / 2;
    const oy = (bh - dh) / 2;
    const hasFrame = [props.initialFrameX, props.initialFrameY, props.initialFrameW, props.initialFrameH].every(v => typeof v === 'number' && !Number.isNaN(v));
    let fw, fh, fx, fy;
    if (hasFrame) {
        fw = dw * (props.initialFrameW / 100);
        fh = dh * (props.initialFrameH / 100);
        fx = ox + (dw * (props.initialFrameX / 100));
        fy = oy + (dh * (props.initialFrameY / 100));
    } else {
        const targetRatio = baseRatio.value || (4 / 3);
        fw = dw * 0.82;
        fh = fw / targetRatio;
        if (fh > dh * 0.82) { fh = dh * 0.82; fw = fh * targetRatio; }
        if (fw > dw) { fw = dw; fh = fw / targetRatio; }
        if (fh > dh) { fh = dh; fw = fh * targetRatio; }
        const pos = parsePos(props.initialObjectPosition);
        const maxX = Math.max(0, dw - fw);
        const maxY = Math.max(0, dh - fh);
        fx = ox + (maxX * pos.x) / 100;
        fy = oy + (maxY * pos.y) / 100;
    }
    frame.value = { w: fw, h: fh, x: fx, y: fy, ox, oy, dw, dh, maxX: Math.max(0, dw - fw), maxY: Math.max(0, dh - fh) };
    clampFrame();
};

const clamp = (n, min, max) => Math.min(max, Math.max(min, n));
const clampFrame = () => {
    const f = frame.value;
    f.w = clamp(f.w, 60, f.dw || 60);
    f.h = clamp(f.h, 60, f.dh || 60);
    f.x = clamp(f.x, f.ox, f.ox + (f.dw - f.w));
    f.y = clamp(f.y, f.oy, f.oy + (f.dh - f.h));
    f.maxX = Math.max(0, f.dw - f.w);
    f.maxY = Math.max(0, f.dh - f.h);
};

const onImgLoad = () => layout();
watch(() => [props.show, props.src, props.initialWidth, props.initialHeight], () => {
    if (props.show) {
        aspect.value = 'free';
        setTimeout(layout, 30);
    }
});

const point = (e) => {
    const r = box.value.getBoundingClientRect();
    const t = e.touches?.[0] || e.changedTouches?.[0] || e;
    return { x: t.clientX - r.left, y: t.clientY - r.top };
};
const bindMove = () => {
    window.addEventListener('mousemove', onMove);
    window.addEventListener('mouseup', endDrag);
    window.addEventListener('touchmove', onMove, { passive: false });
    window.addEventListener('touchend', endDrag);
};
const startDrag = (e) => {
    if (!frame.value.dw || resizing.value) return;
    dragging.value = true;
    const p = point(e);
    dragOffset.value = { x: p.x - frame.value.x, y: p.y - frame.value.y };
    bindMove();
};
const startResize = (handle, e) => {
    e.stopPropagation();
    if (!frame.value.dw) return;
    resizing.value = handle;
    startPoint.value = point(e);
    startFrame.value = { ...frame.value };
    bindMove();
};
const onMove = (e) => {
    if (!dragging.value && !resizing.value) return;
    if (e.cancelable) e.preventDefault();
    const p = point(e);
    const f = frame.value;
    if (dragging.value) {
        f.x = clamp(p.x - dragOffset.value.x, f.ox, f.ox + f.dw - f.w);
        f.y = clamp(p.y - dragOffset.value.y, f.oy, f.oy + f.dh - f.h);
        f.maxX = Math.max(0, f.dw - f.w);
        f.maxY = Math.max(0, f.dh - f.h);
        return;
    }
    const sf = startFrame.value;
    const dx = p.x - startPoint.value.x;
    const dy = p.y - startPoint.value.y;
    let x = sf.x, y = sf.y, w = sf.w, h = sf.h;
    const keepRatio = aspect.value !== 'free';
    const r = (sf.w / sf.h) || 1;
    if (resizing.value.includes('e')) w = sf.w + dx;
    if (resizing.value.includes('s')) h = sf.h + dy;
    if (resizing.value.includes('w')) { w = sf.w - dx; x = sf.x + dx; }
    if (resizing.value.includes('n')) { h = sf.h - dy; y = sf.y + dy; }
    if (keepRatio) {
        if (resizing.value === 'n' || resizing.value === 's') { w = h * r; x = sf.x + (sf.w - w) / 2; }
        else { h = w / r; if (resizing.value === 'ne' || resizing.value === 'nw') y = (sf.y + sf.h) - h; }
        if (resizing.value === 'nw' || resizing.value === 'sw') x = (sf.x + sf.w) - w;
    }
    if (w < 60) { if (resizing.value.includes('w')) x = (sf.x + sf.w) - 60; w = 60; if (keepRatio) h = w / r; }
    if (h < 60) { if (resizing.value.includes('n')) y = (sf.y + sf.h) - 60; h = 60; if (keepRatio) w = h * r; }
    if (x < f.ox) { w -= (f.ox - x); x = f.ox; if (keepRatio) h = w / r; }
    if (y < f.oy) { h -= (f.oy - y); y = f.oy; if (keepRatio) w = h * r; }
    if (x + w > f.ox + f.dw) { w = (f.ox + f.dw) - x; if (keepRatio) h = w / r; }
    if (y + h > f.oy + f.dh) { h = (f.oy + f.dh) - y; if (keepRatio) w = h * r; }
    f.x = x; f.y = y; f.w = Math.max(60, w); f.h = Math.max(60, h);
    clampFrame();
};
const endDrag = () => {
    dragging.value = false;
    resizing.value = null;
    window.removeEventListener('mousemove', onMove);
    window.removeEventListener('mouseup', endDrag);
    window.removeEventListener('touchmove', onMove);
    window.removeEventListener('touchend', endDrag);
};
onBeforeUnmount(endDrag);

const objectPosition = computed(() => {
    const f = frame.value;
    if (!f.dw || !f.dh) return '50% 50%';
    const x = f.maxX <= 0 ? 50 : ((f.x - f.ox) / f.maxX) * 100;
    const y = f.maxY <= 0 ? 50 : ((f.y - f.oy) / f.maxY) * 100;
    return x.toFixed(2) + '% ' + y.toFixed(2) + '%';
});

const displaySize = computed(() => {
    const f = frame.value;
    if (!f.dw || !f.dh || !f.w || !f.h) return { w: Number(props.initialWidth || 1200), h: Number(props.initialHeight || 800) };
    const r = f.w / f.h || 1;
    let w = 1200;
    let h = Math.round(w / r);
    if (h > 1200) { h = 1200; w = Math.round(h * r); }
    w = Math.max(200, Math.min(3000, w));
    h = Math.max(200, Math.min(3000, h));
    return { w, h };
});

const setAspect = (val) => {
    aspect.value = val;
    const f = frame.value;
    if (!f.dw || val === 'free') return;
    let r = baseRatio.value;
    if (val.includes(':')) { const [aw, ah] = val.split(':').map(Number); if (aw && ah) r = aw / ah; }
    if (!r) return;
    let w = f.w; let h = w / r;
    if (h > f.dh) { h = f.dh; w = h * r; }
    if (w > f.dw) { w = f.dw; h = w / r; }
    f.w = w; f.h = h;
    clampFrame();
};

const framePayload = computed(() => {
    const f = frame.value;
    if (!f.dw || !f.dh) return { frame_x: null, frame_y: null, frame_w: null, frame_h: null };
    return {
        frame_x: Number((((f.x - f.ox) / f.dw) * 100).toFixed(4)),
        frame_y: Number((((f.y - f.oy) / f.dh) * 100).toFixed(4)),
        frame_w: Number(((f.w / f.dw) * 100).toFixed(4)),
        frame_h: Number(((f.h / f.dh) * 100).toFixed(4)),
    };
});

const apply = () => emit('apply', { object_position: objectPosition.value, width: displaySize.value.w, height: displaySize.value.h, ...framePayload.value });
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-[100] flex items-center justify-center bg-black/70 p-4" @mousedown.self="$emit('close')">
        <div class="w-full max-w-5xl rounded-2xl bg-white p-4 shadow-2xl">
            <div class="mb-3 flex items-center justify-between gap-4">
                <h3 class="text-lg font-semibold text-brand">{{ title }}</h3>
                <button type="button" class="rounded-lg border px-3 py-1.5 text-sm" @click="$emit('close')">Закрыть</button>
            </div>
            <p class="mb-3 text-sm text-brand-muted">Перетащите рамку для позиции. Тяните за углы/края, чтобы изменить размер кадра.</p>
            <div class="mb-3 flex flex-wrap gap-2 text-xs">
                <button type="button" class="rounded border px-2 py-1" :class="aspect==='free' ? 'bg-brand text-white border-brand' : ''" @click="setAspect('free')">Свободно</button>
                <button type="button" class="rounded border px-2 py-1" :class="aspect==='ratio' ? 'bg-brand text-white border-brand' : ''" @click="setAspect('ratio')">Как сейчас</button>
                <button type="button" class="rounded border px-2 py-1" :class="aspect==='4:3' ? 'bg-brand text-white border-brand' : ''" @click="setAspect('4:3')">4:3</button>
                <button type="button" class="rounded border px-2 py-1" :class="aspect==='3:4' ? 'bg-brand text-white border-brand' : ''" @click="setAspect('3:4')">3:4</button>
                <button type="button" class="rounded border px-2 py-1" :class="aspect==='1:1' ? 'bg-brand text-white border-brand' : ''" @click="setAspect('1:1')">1:1</button>
                <button type="button" class="rounded border px-2 py-1" :class="aspect==='16:9' ? 'bg-brand text-white border-brand' : ''" @click="setAspect('16:9')">16:9</button>
            </div>
            <div ref="box" class="relative mx-auto h-[55vh] min-h-[280px] w-full overflow-hidden rounded-xl bg-[#111]">
                <img ref="img" :src="src" alt="" class="absolute inset-0 h-full w-full select-none object-contain" @load="onImgLoad" draggable="false" />
                <div v-if="frame.w" class="absolute border-2 border-white shadow-[0_0_0_9999px_rgba(0,0,0,0.45)] cursor-move touch-none" :style="{ left: frame.x + 'px', top: frame.y + 'px', width: frame.w + 'px', height: frame.h + 'px' }" @mousedown.prevent="startDrag" @touchstart.prevent="startDrag">
                    <div class="absolute inset-0 grid grid-cols-3 grid-rows-3 pointer-events-none">
                        <span v-for="n in 9" :key="n" class="border border-white/30"></span>
                    </div>
                    <span class="absolute -left-1.5 -top-1.5 h-3 w-3 bg-white border border-brand cursor-nwse-resize" @mousedown.prevent="startResize('nw',$event)" @touchstart.prevent="startResize('nw',$event)"></span>
                    <span class="absolute -right-1.5 -top-1.5 h-3 w-3 bg-white border border-brand cursor-nesw-resize" @mousedown.prevent="startResize('ne',$event)" @touchstart.prevent="startResize('ne',$event)"></span>
                    <span class="absolute -left-1.5 -bottom-1.5 h-3 w-3 bg-white border border-brand cursor-nesw-resize" @mousedown.prevent="startResize('sw',$event)" @touchstart.prevent="startResize('sw',$event)"></span>
                    <span class="absolute -right-1.5 -bottom-1.5 h-3 w-3 bg-white border border-brand cursor-nwse-resize" @mousedown.prevent="startResize('se',$event)" @touchstart.prevent="startResize('se',$event)"></span>
                    <span class="absolute left-1/2 -top-1.5 h-3 w-3 -translate-x-1/2 bg-white border border-brand cursor-ns-resize" @mousedown.prevent="startResize('n',$event)" @touchstart.prevent="startResize('n',$event)"></span>
                    <span class="absolute left-1/2 -bottom-1.5 h-3 w-3 -translate-x-1/2 bg-white border border-brand cursor-ns-resize" @mousedown.prevent="startResize('s',$event)" @touchstart.prevent="startResize('s',$event)"></span>
                    <span class="absolute -left-1.5 top-1/2 h-3 w-3 -translate-y-1/2 bg-white border border-brand cursor-ew-resize" @mousedown.prevent="startResize('w',$event)" @touchstart.prevent="startResize('w',$event)"></span>
                    <span class="absolute -right-1.5 top-1/2 h-3 w-3 -translate-y-1/2 bg-white border border-brand cursor-ew-resize" @mousedown.prevent="startResize('e',$event)" @touchstart.prevent="startResize('e',$event)"></span>
                </div>
            </div>
            <div class="mt-4 flex items-center justify-between gap-3">
                <div class="text-xs text-brand-muted">Размер кадра: {{ displaySize.w }}×{{ displaySize.h }} · Позиция: {{ objectPosition }}</div>
                <div class="flex gap-2">
                    <button type="button" class="site-btn-outline" @click="$emit('close')">Отмена</button>
                    <button type="button" class="site-btn-primary" @click="apply">Применить</button>
                </div>
            </div>
        </div>
    </div>
</template>