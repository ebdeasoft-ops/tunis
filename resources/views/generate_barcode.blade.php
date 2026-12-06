{{--
    صفحة طباعة ملصق الباركود للمنتج — مضبوطة لطابعة Zebra ZD230 (203 dpi).
    المسار: admin.itemcard.generate_barcode  ←  ProductsController@generate_barcode
    المتغير: $data (موديل products)
    عدد النسخ الافتراضي يمكن تمريره في الرابط: ?qty=10
--}}
@php
    // نسبة الضريبة من إعدادات النظام (قد تكون محفوظة 15 أو 0.15)
    $avtRow  = \App\Models\Avt::find(1);
    $taxRate = (float) ($avtRow->AVT ?? 15);
    $taxRate = $taxRate > 1 ? $taxRate / 100 : $taxRate;

    $labels = collect([$data])->map(function ($p) use ($taxRate) {
        $price = is_numeric($p->sale_price) ? round((float) $p->sale_price * (1 + $taxRate), 2) : null;
        return [
            'name'  => (string) ($p->product_name ?: $p->name_en),
            'code'  => (string) ($p->Product_Code ?: ($p->refnumber ?: $p->id)),
            'price' => $price, // السعر شامل الضريبة
            'qty'   => max(1, (int) request('qty', 1)),
            'loc'   => trim((string) ($p->Product_Location ?? '')),
        ];
    })->filter(fn ($l) => $l['code'] !== '')->values();

    $currency = 'ر.س';

    // شعار الشركة من إعدادات النظام
    $logoUrl = (defined('camplogo') && camplogo) ? asset('assets/img/brand/' . camplogo) : null;
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>طباعة الباركود</title>

    {{-- يُستبدل محتواه ديناميكياً بالجافاسكربت حسب المقاس المختار --}}
    <style id="dyn-page">@page { size: 50mm 25mm; margin: 0; }</style>

    <style>
        :root {
            --w: 50mm;          /* عرض الملصق */
            --h: 25mm;          /* ارتفاع الملصق */
            --pad: 1mm;         /* حشوة داخلية */
            --ox: 0mm;          /* إزاحة أفقية لمعايرة الطابعة */
            --oy: 0mm;          /* إزاحة رأسية لمعايرة الطابعة */
            --fs-name: 2.5mm;
            --fs-foot: 2.1mm;
            --zoom: 2;          /* تكبير المعاينة على الشاشة فقط */
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            padding: 0;
            background: #f1f3f5;
            font-family: Tahoma, "Segoe UI", Arial, sans-serif;
            color: #000;
        }

        /* ===== لوحة التحكم (شاشة فقط) ===== */
        .toolbar {
            position: sticky; top: 0; z-index: 10;
            display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px;
            padding: 12px 16px;
            background: #fff;
            border-bottom: 1px solid #dee2e6;
            font-size: 14px;
        }
        .toolbar label { display: flex; flex-direction: column; gap: 4px; font-weight: 600; }
        .toolbar label.inline { flex-direction: row; align-items: center; gap: 6px; }
        .toolbar input[type=number], .toolbar select {
            padding: 6px 8px; border: 1px solid #ced4da; border-radius: 6px; font: inherit; min-width: 80px;
        }
        .toolbar input[type=number] { width: 80px; }
        .toolbar .btn {
            padding: 8px 18px; border: 0; border-radius: 6px; cursor: pointer; font: inherit; font-weight: 700;
        }
        .btn-print { background: #0d6efd; color: #fff; }
        .btn-back  { background: #e9ecef; color: #212529; text-decoration: none; }
        .custom-size { display: none; gap: 8px; }
        .custom-size.show { display: flex; }
        .hint { width: 100%; margin: 0; color: #6c757d; font-size: 12px; font-weight: 400; }
        .warn { width: 100%; margin: 0; color: #b02a37; font-size: 13px; display: none; }
        .warn.show { display: block; }

        /* ===== الملصقات ===== */
        .sheet {
            display: flex; flex-wrap: wrap; gap: 4mm;
            padding: 6mm;
        }

        .label {
            width: var(--w);
            height: var(--h);
            overflow: hidden;
            background: #fff;
            position: relative;
        }

        .label-inner {
            width: 100%;
            height: 100%;
            padding: var(--pad);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            gap: 0.4mm;
            transform: translate(var(--ox), var(--oy));
        }

        .l-head {
            width: 100%;
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1mm;
            min-width: 0;
        }
        .l-logo {
            height: var(--logo-h, 4mm);
            width: auto;
            max-width: 35%;
            object-fit: contain;
            flex: 0 0 auto;
            /* الطابعة الحرارية أبيض وأسود فقط */
            filter: grayscale(1) contrast(1.3);
        }
        .hide-logo .l-logo { display: none; }
        .hide-name.hide-logo .l-head { display: none; }

        .l-name {
            flex: 1 1 0%;
            min-width: 0;
            max-width: 100%;
            text-align: center;
            font-size: var(--fs-name);
            font-weight: 700;
            /* ارتفاع سطر كافٍ للحروف العربية الصاعدة والنازلة والتشكيل */
            line-height: 1.35;
            padding: 0.1mm 0;
            /* الاسم يظهر كاملاً ويلتف على أسطر جديدة دون اختصار */
            display: block;
            white-space: normal;
            overflow: visible;
            overflow-wrap: anywhere;
            word-break: normal;
            text-overflow: clip;
            hyphens: none;
        }

        .l-bar {
            flex: 1 1 auto;
            min-height: 0;
            width: 100%;
            display: flex;
            align-items: stretch;
            justify-content: center;
        }
        .l-bar svg {
            display: block;
            height: 100%;
            /* العرض يُحدَّد بالمليمتر من الجافاسكربت ليطابق نقاط الطابعة */
            shape-rendering: crispEdges;
        }

        .l-foot {
            width: 100%;
            flex: 0 0 auto;
            display: flex;
            align-items: baseline;
            justify-content: center;
            gap: 1.2mm;
            font-size: var(--fs-foot);
            line-height: 1.3;
            white-space: nowrap;
        }
        .l-foot.spread { justify-content: space-between; }
        .l-loc {
            flex: 0 1 auto;
            min-width: 0;
            overflow: hidden;
            font-weight: 700;
        }
        .l-loc .k { font-weight: 400; }
        .l-code {
            direction: ltr;
            /* رقم الصنف: أكبر وأعرض ليُقرأ بسهولة على الطابعة الحرارية */
            font-family: Arial, Tahoma, sans-serif;
            font-size: calc(var(--fs-foot) * 1.5);
            font-weight: 800;
            letter-spacing: 0.15mm;
            line-height: 1.15;
            flex-shrink: 0;
        }
        .l-price {
            font-weight: 800;
            font-size: calc(var(--fs-foot) * 1.15);
            flex-shrink: 0;
        }

        .hide-name .l-name,
        .hide-code .l-code,
        .hide-price .l-price,
        .hide-loc .l-loc { display: none; }

        .empty { padding: 40px; text-align: center; color: #6c757d; font-size: 16px; }

        /* ===== المعاينة على الشاشة ===== */
        @media screen {
            .sheet { zoom: var(--zoom); }
            .label { outline: 0.2mm dashed #adb5bd; }
        }

        /* ===== الطباعة ===== */
        @media print {
            html, body {
                width: var(--w);
                background: #fff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .no-print, .toolbar { display: none !important; }

            .sheet {
                display: block !important;
                padding: 0 !important;
                margin: 0 !important;
                gap: 0 !important;
                zoom: 1 !important;
            }

            .label {
                margin: 0 !important;
                outline: none !important;
                box-shadow: none !important;
                /* أقل بقليل من ارتفاع الصفحة لمنع صفحة فارغة بسبب تقريب المتصفح */
                height: calc(var(--h) - 0.2mm);
                break-inside: avoid;
                page-break-inside: avoid;
                break-after: page;
                page-break-after: always;
            }
            .label:last-child {
                break-after: auto;
                page-break-after: auto;
            }

            * {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

<div class="toolbar no-print">
    <label>مقاس الملصق
        <select id="size">
            <option value="50x25">50 × 25 مم</option>
            <option value="40x25">40 × 25 مم</option>
            <option value="38x25">38 × 25 مم</option>
            <option value="40x30">40 × 30 مم</option>
            <option value="50x30">50 × 30 مم</option>
            <option value="58x40">58 × 40 مم</option>
            <option value="60x40">60 × 40 مم</option>
            <option value="100x50">100 × 50 مم</option>
            <option value="custom">مقاس مخصص…</option>
        </select>
    </label>

    <div class="custom-size" id="customBox">
        <label>العرض (مم) <input type="number" id="cw" min="20" max="110" step="0.5" value="50"></label>
        <label>الارتفاع (مم) <input type="number" id="ch" min="10" max="150" step="0.5" value="25"></label>
    </div>

    <label>نوع الباركود
        <select id="format">
            <option value="auto">تلقائي</option>
            <option value="CODE128">Code 128</option>
            <option value="EAN13">EAN-13</option>
        </select>
    </label>

    <label>دقة الطابعة
        <select id="dpi">
            <option value="203">203 dpi (ZD230)</option>
            <option value="300">300 dpi</option>
        </select>
    </label>

    <label>نسخ لكل منتج
        <input type="number" id="copies" min="0" max="500" value="0" title="0 = الكمية القادمة من النظام">
    </label>

    <label>إزاحة أفقية (مم) <input type="number" id="ox" step="0.25" min="-5" max="5" value="0"></label>
    <label>إزاحة رأسية (مم) <input type="number" id="oy" step="0.25" min="-5" max="5" value="0"></label>

    <label class="inline"><input type="checkbox" id="showLogo" @if(!$logoUrl) disabled title="لا يوجد شعار في إعدادات النظام" @endif> اللوجو</label>
    <label class="inline"><input type="checkbox" id="showName" checked> اسم المنتج</label>
    <label class="inline"><input type="checkbox" id="showCode" checked> رقم الباركود</label>
    <label class="inline"><input type="checkbox" id="showPrice" checked> السعر (شامل الضريبة)</label>
    <label class="inline"><input type="checkbox" id="showLoc" checked> موقع المنتج</label>

    <button type="button" class="btn btn-print" id="printBtn">🖨️ طباعة</button>
    <a href="{{ url()->previous() }}" class="btn btn-back">رجوع</a>

    <p class="hint">
        في نافذة الطباعة: الهوامش = بلا (None)، المقياس = 100%، وأوقف «الرؤوس والتذييلات».
        واضبط مقاس الورق في تعريف الطابعة على نفس مقاس الملصق.
        «نسخ لكل منتج = 0» يعني استخدام الكمية القادمة من النظام.
    </p>
    <p class="warn" id="warn"></p>
</div>

<div class="sheet" id="sheet"></div>

<script src="{{ asset('js/JsBarcode.all.min.js') }}"></script>
<script>
(function () {
    'use strict';

    const LABELS   = @json($labels);
    const CURRENCY = @json($currency);
    const LOGO_URL = @json($logoUrl);
    const STORE_KEY = 'barcode-print-settings-v1';

    const $ = (id) => document.getElementById(id);
    const els = {
        size: $('size'), cw: $('cw'), ch: $('ch'), customBox: $('customBox'),
        format: $('format'), dpi: $('dpi'), copies: $('copies'),
        ox: $('ox'), oy: $('oy'),
        showLogo: $('showLogo'), showName: $('showName'), showCode: $('showCode'), showPrice: $('showPrice'), showLoc: $('showLoc'),
        sheet: $('sheet'), warn: $('warn'), dynPage: $('dyn-page'),
    };

    /* ---------- حفظ واسترجاع الإعدادات ---------- */
    function loadSettings() {
        try {
            const s = JSON.parse(localStorage.getItem(STORE_KEY) || '{}');
            ['size', 'cw', 'ch', 'format', 'dpi', 'ox', 'oy'].forEach(k => { if (s[k] != null) els[k].value = s[k]; });
            ['showLogo', 'showName', 'showCode', 'showPrice', 'showLoc'].forEach(k => { if (s[k] != null) els[k].checked = s[k]; });
            if (!LOGO_URL) els.showLogo.checked = false;
        } catch (e) { /* تجاهل */ }
    }
    function saveSettings() {
        try {
            const s = {};
            ['size', 'cw', 'ch', 'format', 'dpi', 'ox', 'oy'].forEach(k => s[k] = els[k].value);
            ['showLogo', 'showName', 'showCode', 'showPrice', 'showLoc'].forEach(k => s[k] = els[k].checked);
            localStorage.setItem(STORE_KEY, JSON.stringify(s));
        } catch (e) { /* تجاهل */ }
    }

    /* ---------- الأبعاد ---------- */
    function getSize() {
        let w, h;
        if (els.size.value === 'custom') {
            w = parseFloat(els.cw.value); h = parseFloat(els.ch.value);
        } else {
            [w, h] = els.size.value.split('x').map(Number);
        }
        w = Math.min(Math.max(w || 50, 20), 110);
        h = Math.min(Math.max(h || 25, 10), 150);
        return { w, h };
    }

    const clamp = (v, min, max) => Math.min(Math.max(v, min), max);
    const baseNameFs = (h) => clamp(h * 0.10, 1.9, 4);   // 2.5mm لملصق 25mm
    const MIN_NAME_FS = 1.7;                              // أصغر خط مقروء للاسم (≈ 4.8pt)

    /**
     * يوازن الملصق: يبقى الاسم كاملاً، ويُصغَّر خطه تدريجياً فقط إذا ضاقت مساحة
     * الباركود عن الحد الأدنى المقروء. يُرجع حجم الخط المختار وهل كل شيء داخل الحدود.
     */
    function fitLabel(label, h) {
        const inner = label.querySelector('.label-inner');
        const bar = label.querySelector('.l-bar');
        const name = label.querySelector('.l-name');
        const pxPerMm = label.clientHeight / h;
        const fits = (minBarMm) =>
            bar.clientHeight >= minBarMm * pxPerMm && inner.scrollHeight <= inner.clientHeight + 1;

        let fs = baseNameFs(h);
        const set = () => label.style.setProperty('--fs-name', fs.toFixed(2) + 'mm');
        set();
        if (!name || name.offsetParent === null) return { fs, ok: fits(4) };

        const idealBar = Math.max(6, h * 0.28);   // ارتفاع مريح للباركود
        const hardBar  = Math.max(4, h * 0.18);   // أدنى ارتفاع مقبول للمسح
        while (!fits(idealBar) && fs > MIN_NAME_FS) { fs = Math.max(MIN_NAME_FS, fs - 0.1); set(); }
        return { fs, ok: fits(hardBar) };
    }

    function applyDimensions(w, h) {
        const root = document.documentElement.style;
        root.setProperty('--w', w + 'mm');
        root.setProperty('--h', h + 'mm');
        root.setProperty('--pad', clamp(h * 0.04, 0.8, 2.5).toFixed(2) + 'mm');
        root.setProperty('--fs-name', baseNameFs(h).toFixed(2) + 'mm');
        root.setProperty('--fs-foot', clamp(h * 0.08, 1.8, 3.4).toFixed(2) + 'mm');
        root.setProperty('--logo-h', clamp(h * 0.14, 3, 8).toFixed(2) + 'mm');
        root.setProperty('--ox', (parseFloat(els.ox.value) || 0) + 'mm');
        root.setProperty('--oy', (parseFloat(els.oy.value) || 0) + 'mm');
        // مقاس الصفحة الفعلي للطابعة
        els.dynPage.textContent = '@page { size: ' + w + 'mm ' + h + 'mm; margin: 0; }';
        els.customBox.classList.toggle('show', els.size.value === 'custom');
    }

    /* ---------- الباركود ---------- */
    function pickFormat(code) {
        const f = els.format.value;
        if (f !== 'auto') return f;
        return /^\d{13}$/.test(code) ? 'EAN13' : 'CODE128';
    }

    /**
     * يرسم الباركود في SVG بوحدة = 1 module، ثم يحدد عرض كل module
     * بعدد صحيح من نقاط الطابعة، حتى تكون الأشرطة حادة ومتساوية وسهلة القراءة.
     * يُرجع false إذا كانت المساحة أضيق من اللازم.
     */
    function drawBarcode(svg, code, labelW, pad) {
        let format = pickFormat(code);
        const opts = { width: 1, height: 10, margin: 0, displayValue: false, background: '#ffffff', lineColor: '#000000' };
        try {
            JsBarcode(svg, code, Object.assign({ format }, opts));
        } catch (e) {
            format = 'CODE128';
            JsBarcode(svg, code, Object.assign({ format }, opts));
        }

        const modules = parseFloat(svg.getAttribute('width')) || 1;
        const dotsPerMm = parseInt(els.dpi.value, 10) / 25.4;
        const quiet = 10;                                   // منطقة هادئة 10 modules لكل جانب
        const availMm = labelW - 2 * pad;
        let k = Math.floor((availMm * dotsPerMm) / (modules + 2 * quiet));
        const tooTight = k < 2;                             // أقل من نقطتين للـ module = قراءة ضعيفة
        k = Math.max(k, 1);

        const widthMm = (modules * k) / dotsPerMm;
        svg.setAttribute('viewBox', '0 0 ' + modules + ' 10');
        svg.setAttribute('preserveAspectRatio', 'none');
        svg.removeAttribute('width');
        svg.removeAttribute('height');
        svg.style.width = widthMm.toFixed(3) + 'mm';
        return !tooTight;
    }

    /* ---------- الرسم ---------- */
    function formatPrice(p) {
        if (p === null || p === undefined || p === '') return '';
        const n = Number(p);
        return (isNaN(n) ? p : n.toFixed(2)) + ' ' + CURRENCY;
    }

    // موازنة كل منتج مرة واحدة ثم تطبيق نفس الخط على كل نسخه
    function fitAll(h) {
        const tooLong = [];
        LABELS.forEach((item, idx) => {
            const copies = els.sheet.querySelectorAll('.label[data-item="' + idx + '"]');
            if (!copies.length) return;
            const r = fitLabel(copies[0], h);
            copies.forEach(c => c.style.setProperty('--fs-name', r.fs.toFixed(2) + 'mm'));
            if (!r.ok) tooLong.push(item.name);
        });
        return tooLong;
    }

    function render() {
        const { w, h } = getSize();
        applyDimensions(w, h);
        const pad = clamp(h * 0.04, 0.8, 2.5);

        els.sheet.className = 'sheet'
            + (els.showLogo.checked && LOGO_URL ? '' : ' hide-logo')
            + (els.showName.checked ? '' : ' hide-name')
            + (els.showCode.checked ? '' : ' hide-code')
            + (els.showPrice.checked ? '' : ' hide-price');

        els.sheet.innerHTML = '';
        if (!LABELS.length) {
            els.sheet.innerHTML = '<div class="empty">لا توجد منتجات تحمل باركود للطباعة.</div>';
            return;
        }

        const copiesOverride = parseInt(els.copies.value, 10) || 0;
        const tight = new Set();
        const frag = document.createDocumentFragment();

        LABELS.forEach((item, idx) => {
            const count = copiesOverride > 0 ? copiesOverride : item.qty;
            const priceText = formatPrice(item.price);
            const showPrice = els.showPrice.checked && priceText !== '';
            const showLoc = els.showLoc.checked && item.loc !== '';
            const spread = (showPrice || showLoc);

            for (let i = 0; i < count; i++) {
                const label = document.createElement('div');
                label.className = 'label';
                label.innerHTML =
                    '<div class="label-inner">' +
                        '<div class="l-head">' +
                            (LOGO_URL ? '<img class="l-logo" alt="">' : '') +
                            '<div class="l-name"></div>' +
                        '</div>' +
                        '<div class="l-bar"><svg xmlns="http://www.w3.org/2000/svg"></svg></div>' +
                        '<div class="l-foot' + (spread ? ' spread' : '') + '">' +
                            '<span class="l-code"></span>' +
                            '<span class="l-loc"><span class="k">م:</span> <bdi></bdi></span>' +
                            '<span class="l-price"></span>' +
                        '</div>' +
                    '</div>';
                label.querySelector('.l-name').textContent = item.name;
                if (LOGO_URL) label.querySelector('.l-logo').src = LOGO_URL;
                label.querySelector('.l-code').textContent = item.code;
                label.querySelector('.l-price').textContent = priceText;
                label.querySelector('.l-loc bdi').textContent = item.loc;
                if (!showLoc) label.querySelector('.l-loc').style.display = 'none';
                label.dataset.item = idx;

                if (!drawBarcode(label.querySelector('svg'), item.code, w, pad)) tight.add(item.code);
                frag.appendChild(label);
            }
        });

        els.sheet.appendChild(frag);

        const tooLong = fitAll(h);

        const msgs = [];
        if (tooLong.length) {
            msgs.push('تنبيه: اسم المنتج (' + tooLong.join('، ') + ') طويل جداً لهذا المقاس؛ ' +
                'أخفِ اللوجو أو الموقع، أو اختر ملصقاً أكبر.');
        }
        if (tight.size) {
            msgs.push('تنبيه: الكود (' + Array.from(tight).join('، ') +
                ') طويل بالنسبة لعرض الملصق وقد يصعب على القارئ مسحه. اختر ملصقاً أعرض أو كوداً أقصر.');
        }
        els.warn.textContent = msgs.join(' — ');
        els.warn.classList.toggle('show', msgs.length > 0);
        saveSettings();
    }

    /* ---------- الأحداث ---------- */
    ['size', 'cw', 'ch', 'format', 'dpi', 'copies', 'ox', 'oy', 'showLogo', 'showName', 'showCode', 'showPrice', 'showLoc']
        .forEach(k => els[k].addEventListener(els[k].type === 'checkbox' || els[k].tagName === 'SELECT' ? 'change' : 'input', render));

    // انتظار تحميل الشعار قبل الطباعة حتى لا يطبع فارغاً
    function printWhenReady() {
        render();
        const imgs = Array.from(els.sheet.querySelectorAll('img')).filter(i => !i.complete);
        if (!imgs.length) { window.print(); return; }
        let left = imgs.length;
        const done = () => { if (--left === 0) { fitAll(getSize().h); window.print(); } };
        imgs.forEach(i => { i.addEventListener('load', done, { once: true }); i.addEventListener('error', done, { once: true }); });
    }

    $('printBtn').addEventListener('click', printWhenReady);

    loadSettings();
    render();

    // إعادة الموازنة بعد تحميل الشعار لأن عرضه يؤثر على التفاف الاسم
    if (LOGO_URL) {
        const pre = new Image();
        pre.onload = () => { if (els.showLogo.checked) render(); };
        pre.src = LOGO_URL;
    }

    // طباعة تلقائية عند فتح الصفحة بـ ?autoprint=1
    if (new URLSearchParams(location.search).get('autoprint') === '1') {
        window.addEventListener('load', () => setTimeout(printWhenReady, 300));
    }
})();
</script>
</body>
</html>
