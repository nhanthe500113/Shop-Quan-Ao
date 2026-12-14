<x-admin.layout>
    <div class="flex flex-col h-full gap-3" x-data="sizeChartManager(@js($charts), @js($categories), @js($initialScope))" x-cloak>

        <div x-show="toast.show" style="display: none;" x-transition.opacity class="fixed top-4 right-4 z-[120] max-w-sm text-[12px] font-bold px-4 py-3 rounded-2xl shadow-lg border"
             :class="toast.type === 'ok' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-[#9D0208]'" x-text="toast.message"></div>

        <!-- HEADER -->
        <div class="flex items-center justify-between shrink-0">
            <div>
                <h1 class="text-xl font-black text-slate-900 tracking-tight">Bảng Size &amp; Tư Vấn Size</h1>
                <p class="text-[11px] font-bold text-slate-400 mt-0.5">Khách nhập chiều cao, cân nặng ở trang sản phẩm sẽ được gợi ý size dựa trên các bảng dưới đây.</p>
            </div>
            <div class="flex items-center gap-3">
                <span x-show="dirty" style="display: none;" class="text-[11px] font-black text-amber-600 bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-full">Có thay đổi chưa lưu</span>
                <button type="button" @click="save()" :disabled="saving || !dirty" class="flex items-center gap-2 bg-[#C1121F] text-white font-bold text-[12px] px-6 py-2.5 rounded-full hover:bg-[#9D0208] transition-colors shadow-md active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed">
                    <span x-text="saving ? 'Đang lưu...' : 'Lưu bảng size'"></span>
                </button>
            </div>
        </div>

        <!-- PHẠM VI + GIỚI TÍNH -->
        <div class="bg-white rounded-[20px] p-3 shadow-sm border border-slate-100 flex flex-wrap items-center gap-3 shrink-0">
            <div class="flex items-center gap-2">
                <label class="text-[11px] font-black text-slate-500 uppercase">Áp dụng cho</label>
                <select :value="scope" @change="requestScope($event)" class="text-[12px] font-bold bg-slate-50 border border-slate-100 rounded-full px-4 py-2 outline-none text-slate-800 cursor-pointer min-w-[240px]">
                    <option value="general">Bảng chung (mọi danh mục)</option>
                    <template x-for="c in categories" :key="c.id">
                        <option :value="String(c.id)" :selected="String(c.id) === scope" x-text="c.name + (hasCustomChart(c.id) ? '  •  có bảng riêng' : '')"></option>
                    </template>
                </select>
            </div>
            <div class="flex items-center gap-1.5 bg-slate-50 rounded-full p-1 border border-slate-100">
                <template x-for="g in [{k:'male', t:'Bảng Nam'}, {k:'female', t:'Bảng Nữ'}]" :key="g.k">
                    <button type="button" @click="requestGender(g.k)" class="px-5 py-1.5 rounded-full text-[12px] font-black transition-colors"
                            :class="gender === g.k ? 'bg-[#C1121F] text-white shadow-sm' : 'text-slate-600 hover:bg-white'" x-text="g.t"></button>
                </template>
            </div>
            <p class="text-[11px] font-bold text-slate-500 ml-auto max-w-[460px] leading-snug" x-text="scopeNote"></p>
        </div>

        <div class="flex-1 min-h-0 flex gap-4">
            <!-- BẢNG SOẠN THẢO -->
            <div class="flex-1 min-w-0 bg-white rounded-[24px] shadow-sm border border-slate-100 flex flex-col overflow-hidden">
                <div x-show="errors.length" style="display: none;" class="m-3 mb-0 bg-red-50 border border-red-200 text-[#9D0208] text-[12px] font-bold rounded-2xl px-4 py-3 flex flex-col gap-1 shrink-0">
                    <template x-for="(e, i) in errors" :key="i"><div x-text="'• ' + e"></div></template>
                </div>

                <div class="flex-1 overflow-auto hide-scroll">
                    <table class="w-full text-left border-collapse min-w-[760px]">
                        <thead class="sticky top-0 bg-white/95 backdrop-blur-sm border-b border-slate-100 z-10 shadow-sm">
                            <tr class="text-[10px] font-black text-slate-400 uppercase tracking-wider">
                                <th class="px-3 py-3 w-[72px]">Size</th>
                                <th class="px-2 py-3 text-center" colspan="2">Chiều cao (cm)</th>
                                <th class="px-2 py-3 text-center" colspan="2">Cân nặng (kg)</th>
                                <th class="px-2 py-3 text-center" colspan="3">Số đo vòng (cm) - tuỳ chọn</th>
                                <th class="px-2 py-3 w-[96px]"></th>
                            </tr>
                            <tr class="text-[10px] font-bold text-slate-400">
                                <th class="px-3 pb-2"></th>
                                <th class="px-2 pb-2 text-center">Từ</th><th class="px-2 pb-2 text-center">Đến</th>
                                <th class="px-2 pb-2 text-center">Từ</th><th class="px-2 pb-2 text-center">Đến</th>
                                <th class="px-2 pb-2 text-center">Ngực</th><th class="px-2 pb-2 text-center">Eo</th><th class="px-2 pb-2 text-center">Hông</th>
                                <th class="px-2 pb-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <template x-for="(row, i) in rows" :key="row.key">
                                <tr class="hover:bg-slate-50/40 transition-colors">
                                    <td class="px-3 py-1.5"><input type="text" x-model="row.size" maxlength="30" placeholder="S" class="w-full bg-white border border-slate-200 text-[13px] font-black text-[#C1121F] text-center rounded-lg px-1.5 py-1.5 outline-none focus:border-[#C1121F]/50"></td>
                                    <td class="px-1.5 py-1.5"><input type="number" x-model="row.height_min" class="w-full min-w-[62px] bg-white border border-slate-200 text-[12px] font-bold text-center rounded-lg px-1.5 py-1.5 outline-none focus:border-[#C1121F]/50"></td>
                                    <td class="px-1.5 py-1.5"><input type="number" x-model="row.height_max" class="w-full min-w-[62px] bg-white border border-slate-200 text-[12px] font-bold text-center rounded-lg px-1.5 py-1.5 outline-none focus:border-[#C1121F]/50"></td>
                                    <td class="px-1.5 py-1.5"><input type="number" x-model="row.weight_min" class="w-full min-w-[62px] bg-white border border-slate-200 text-[12px] font-bold text-center rounded-lg px-1.5 py-1.5 outline-none focus:border-[#C1121F]/50"></td>
                                    <td class="px-1.5 py-1.5"><input type="number" x-model="row.weight_max" class="w-full min-w-[62px] bg-white border border-slate-200 text-[12px] font-bold text-center rounded-lg px-1.5 py-1.5 outline-none focus:border-[#C1121F]/50"></td>
                                    <td class="px-1.5 py-1.5"><input type="number" step="0.5" x-model="row.chest_cm" placeholder="-" class="w-full min-w-[62px] bg-white border border-slate-200 text-[12px] font-bold text-center rounded-lg px-1.5 py-1.5 outline-none focus:border-[#C1121F]/50"></td>
                                    <td class="px-1.5 py-1.5"><input type="number" step="0.5" x-model="row.waist_cm" placeholder="-" class="w-full min-w-[62px] bg-white border border-slate-200 text-[12px] font-bold text-center rounded-lg px-1.5 py-1.5 outline-none focus:border-[#C1121F]/50"></td>
                                    <td class="px-1.5 py-1.5"><input type="number" step="0.5" x-model="row.hip_cm" placeholder="-" class="w-full min-w-[62px] bg-white border border-slate-200 text-[12px] font-bold text-center rounded-lg px-1.5 py-1.5 outline-none focus:border-[#C1121F]/50"></td>
                                    <td class="px-2 py-1.5 text-right whitespace-nowrap">
                                        <button type="button" @click="moveRow(i, -1)" :disabled="i === 0" title="Lên" class="p-1 text-slate-400 hover:text-slate-800 disabled:opacity-25">▲</button>
                                        <button type="button" @click="moveRow(i, 1)" :disabled="i === rows.length - 1" title="Xuống" class="p-1 text-slate-400 hover:text-slate-800 disabled:opacity-25">▼</button>
                                        <button type="button" @click="removeRow(i)" title="Xoá dòng" class="p-1 text-slate-400 hover:text-[#C1121F]">✕</button>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="rows.length === 0" style="display: none;">
                                <td colspan="9" class="px-4 py-12 text-center text-[13px] font-bold text-slate-400" x-text="usingGeneral ? 'Danh mục này chưa có bảng riêng nên đang dùng bảng chung.' : 'Chưa có size nào. Bấm \'Thêm size\' hoặc \'Thêm nhanh S-M-L-XL\'.'"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="p-3 border-t border-slate-50 shrink-0 flex flex-wrap items-center gap-2">
                    <button type="button" @click="addRow()" :disabled="rows.length >= 12" class="px-4 py-2 rounded-full bg-slate-900 text-white text-[12px] font-bold hover:bg-black transition-colors disabled:opacity-40">+ Thêm size</button>
                    <button type="button" @click="quickFill()" :disabled="rows.length >= 12" class="px-4 py-2 rounded-full bg-slate-100 text-slate-700 text-[12px] font-bold hover:bg-slate-200 transition-colors disabled:opacity-40">Thêm nhanh S - M - L - XL</button>
                    <button type="button" x-show="scope !== 'general'" @click="copyFromGeneral()" class="px-4 py-2 rounded-full bg-blue-50 text-blue-700 text-[12px] font-bold hover:bg-blue-100 transition-colors" x-text="rows.length ? 'Thay bằng bảng chung' : 'Tạo bảng riêng (sao chép từ bảng chung)'"></button>
                    <button type="button" @click="clearAll()" x-show="savedRows.length > 0" class="ml-auto px-4 py-2 rounded-full bg-red-50 text-[#C1121F] text-[12px] font-bold hover:bg-red-100 transition-colors" x-text="scope === 'general' ? 'Xóa bảng chung này' : 'Xóa bảng riêng (dùng lại bảng chung)'"></button>
                </div>
            </div>

            <!-- CỘT PHẢI: XEM THỬ + CẢNH BÁO -->
            <div class="w-[320px] shrink-0 flex flex-col gap-4 min-h-0">
                <div class="bg-white rounded-[24px] shadow-sm border border-slate-100 p-4 shrink-0">
                    <h3 class="text-[14px] font-black text-slate-900 mb-0.5">Thử tư vấn</h3>
                    <p class="text-[10px] font-bold text-slate-400 mb-3">Chạy đúng thuật toán của cửa hàng trên bảng đang soạn (kể cả khi chưa lưu).</p>
                    <div class="grid grid-cols-2 gap-2 mb-2">
                        <input type="number" x-model="preview.height" @keydown.enter.prevent="runPreview()" placeholder="Cao (cm)" class="bg-slate-50 border border-slate-200 text-[12px] font-bold rounded-lg px-3 py-2 outline-none focus:border-[#C1121F]/40">
                        <input type="number" x-model="preview.weight" @keydown.enter.prevent="runPreview()" placeholder="Nặng (kg)" class="bg-slate-50 border border-slate-200 text-[12px] font-bold rounded-lg px-3 py-2 outline-none focus:border-[#C1121F]/40">
                    </div>
                    <div class="grid grid-cols-3 gap-1.5 mb-3">
                        <template x-for="f in [{k:'tight', t:'Ôm'}, {k:'regular', t:'Vừa'}, {k:'loose', t:'Rộng'}]" :key="f.k">
                            <button type="button" @click="preview.fit = f.k; if (preview.result) runPreview()" class="py-1.5 rounded-lg text-[11px] font-black border transition-colors"
                                    :class="preview.fit === f.k ? 'bg-slate-900 border-slate-900 text-white' : 'bg-white border-slate-200 text-slate-600 hover:border-slate-400'" x-text="f.t"></button>
                        </template>
                    </div>
                    <button type="button" @click="runPreview()" :disabled="preview.loading" class="w-full py-2 rounded-full bg-[#C1121F] text-white text-[12px] font-bold hover:bg-[#9D0208] transition-colors disabled:opacity-60" x-text="preview.loading ? 'Đang tính...' : 'Thử ngay'"></button>
                    <p x-show="preview.error" style="display: none;" class="text-[11px] font-bold text-red-600 mt-2" x-text="preview.error"></p>

                    <div x-show="preview.result" style="display: none;" class="mt-3 rounded-xl bg-red-50 border border-red-100 p-3 flex items-center gap-3">
                        <div class="w-12 h-12 rounded-xl bg-[#C1121F] text-white flex items-center justify-center text-xl font-black shrink-0" x-text="preview.result && preview.result.size"></div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-black text-slate-800" x-text="preview.result && (preview.result.exact ? 'Khớp khoảng số đo' : 'Size gần nhất')"></p>
                            <p class="text-[10px] font-semibold text-slate-500 leading-snug" x-text="preview.result && preview.result.note"></p>
                            <p x-show="preview.result && preview.result.alternative" style="display: none;" class="text-[10px] font-bold text-slate-500 mt-0.5">Hoặc size <b x-text="preview.result && preview.result.alternative"></b> <span x-text="preview.result && preview.result.alternative_note"></span></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-[24px] shadow-sm border border-slate-100 p-4 flex-1 min-h-0 flex flex-col">
                    <h3 class="text-[14px] font-black text-slate-900 mb-2 shrink-0">Kiểm tra bảng size</h3>
                    <div class="flex-1 overflow-y-auto hide-scroll flex flex-col gap-2">
                        <template x-for="(w, i) in warnings" :key="i">
                            <div class="text-[11px] font-bold rounded-xl px-3 py-2 leading-snug" :class="w.level === 'warning' ? 'bg-amber-50 text-amber-800' : 'bg-blue-50 text-blue-700'" x-text="w.message"></div>
                        </template>
                        <div x-show="warnings.length === 0 && rows.length >= 2" style="display: none;" class="text-[11px] font-bold rounded-xl px-3 py-2 bg-emerald-50 text-emerald-700">Bảng size hợp lý: không có khe hở hay sai thứ tự.</div>
                        <div x-show="rows.length < 2 && warnings.length === 0" style="display: none;" class="text-[11px] font-bold text-slate-400">Thêm ít nhất 2 size để được kiểm tra.</div>
                    </div>
                    <p class="text-[10px] font-semibold text-slate-400 mt-2 shrink-0">Hai size được phép chồng khoảng số đo; khi đó khách được gợi ý size lớn hơn kèm phương án size nhỏ.</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            const CSRF = '{{ csrf_token() }}';
            let keySeq = 0;

            Alpine.data('sizeChartManager', (initialCharts = {}, categories = [], initialScope = 'general') => ({
                charts: initialCharts,   // bản đã lưu: { general|<id>: { male: [...], female: [...] } }
                categories: categories,
                scope: initialScope,
                gender: 'male',
                rows: [],                // bản đang soạn
                snapshot: '',            // bản đã lưu (dạng chuỗi) để biết có thay đổi hay chưa
                warnings: [],
                errors: [],
                saving: false,
                preview: { height: '', weight: '', fit: 'regular', result: null, loading: false, error: '' },
                toast: { show: false, message: '', type: 'ok' },
                timer: null,

                init() {
                    this.loadRows();
                    this.$watch('rows', () => this.scheduleAnalyze());
                    window.addEventListener('beforeunload', (e) => { if (this.dirty) { e.preventDefault(); e.returnValue = ''; } });
                    this.analyze();
                },

                notify(message, type = 'ok') { this.toast = { show: true, message, type }; setTimeout(() => this.toast.show = false, 4500); },

                // ---------- dữ liệu
                get savedRows() { return ((this.charts[this.scope] || {})[this.gender]) || []; },

                // Chuẩn hoá dòng để gửi/so sánh: '' -> null, chuỗi số -> số
                clean(row) {
                    const num = v => (v === '' || v === null || v === undefined || isNaN(Number(v))) ? null : Number(v);
                    return {
                        id: row.id ?? null, size: String(row.size ?? '').trim(),
                        height_min: num(row.height_min), height_max: num(row.height_max),
                        weight_min: num(row.weight_min), weight_max: num(row.weight_max),
                        chest_cm: num(row.chest_cm), waist_cm: num(row.waist_cm), hip_cm: num(row.hip_cm),
                    };
                },
                cleanRows() { return this.rows.map(r => this.clean(r)); },

                // Dòng trên giao diện: ô trống = '' (để x-model hoạt động), mỗi dòng có khoá riêng để Alpine theo dõi
                toEditable(r) {
                    const v = x => (x === null || x === undefined) ? '' : x;
                    return { key: ++keySeq, id: r.id ?? null, size: r.size ?? '', height_min: v(r.height_min), height_max: v(r.height_max), weight_min: v(r.weight_min), weight_max: v(r.weight_max), chest_cm: v(r.chest_cm), waist_cm: v(r.waist_cm), hip_cm: v(r.hip_cm) };
                },

                loadRows() {
                    this.rows = this.savedRows.map(r => this.toEditable(r));
                    this.snapshot = JSON.stringify(this.cleanRows());
                    this.errors = [];
                    this.preview.result = null;
                },

                get dirty() { return JSON.stringify(this.cleanRows()) !== this.snapshot; },

                hasCustomChart(categoryId) {
                    const c = this.charts[String(categoryId)];
                    return !!c && ((c.male || []).length > 0 || (c.female || []).length > 0);
                },

                get usingGeneral() { return this.scope !== 'general' && this.savedRows.length === 0; },

                get scopeNote() {
                    const g = this.gender === 'male' ? 'nam' : 'nữ';
                    if (this.scope === 'general') return 'Bảng chung được dùng cho mọi danh mục chưa có bảng riêng.';
                    const name = (this.categories.find(c => String(c.id) === this.scope) || {}).name || '';
                    return this.savedRows.length
                        ? 'Danh mục «' + name + '» đang dùng bảng riêng cho ' + g + ' (ưu tiên hơn bảng chung).'
                        : 'Danh mục «' + name + '» chưa có bảng riêng cho ' + g + ' nên đang dùng bảng chung.';
                },

                // ---------- đổi phạm vi / giới tính (hỏi trước nếu đang có thay đổi chưa lưu)
                confirmLeave() { return !this.dirty || confirm('Bạn có thay đổi chưa lưu. Bỏ các thay đổi này?'); },
                requestScope(event) {
                    const value = event.target.value;
                    if (value === this.scope) return;
                    if (!this.confirmLeave()) { event.target.value = this.scope; return; }
                    this.scope = value; this.loadRows(); this.analyze();
                },
                requestGender(g) {
                    if (g === this.gender) return;
                    if (!this.confirmLeave()) return;
                    this.gender = g; this.loadRows(); this.analyze();
                },

                // ---------- chỉnh sửa bảng
                blankRow(size = '') { return this.toEditable({ id: null, size }); },
                addRow() { if (this.rows.length < 12) this.rows.push(this.blankRow()); },
                removeRow(i) { this.rows.splice(i, 1); },
                moveRow(i, d) {
                    const j = i + d;
                    if (j < 0 || j >= this.rows.length) return;
                    const copy = this.rows.slice();
                    [copy[i], copy[j]] = [copy[j], copy[i]];
                    this.rows = copy;
                },
                quickFill() {
                    const have = this.rows.map(r => String(r.size).trim().toLowerCase());
                    ['S', 'M', 'L', 'XL'].forEach(s => { if (!have.includes(s.toLowerCase()) && this.rows.length < 12) this.rows.push(this.blankRow(s)); });
                },
                copyFromGeneral() {
                    const general = ((this.charts.general || {})[this.gender]) || [];
                    if (!general.length) { this.notify('Bảng chung của giới tính này đang trống, không có gì để sao chép.', 'error'); return; }
                    if (this.rows.length && !confirm('Thay bảng đang soạn bằng bảng chung?')) return;
                    this.rows = general.map(r => this.toEditable({ ...r, id: null })); // id = null: tạo dòng mới thuộc danh mục này
                },
                clearAll() {
                    const msg = this.scope === 'general'
                        ? 'Xóa toàn bộ bảng size chung của ' + (this.gender === 'male' ? 'nam' : 'nữ') + '? Các danh mục không có bảng riêng sẽ KHÔNG còn tư vấn size cho giới tính này.'
                        : 'Xóa bảng riêng của danh mục này? Danh mục sẽ quay về dùng bảng chung.';
                    if (!confirm(msg)) return;
                    this.rows = [];
                    this.save(true);
                },

                // ---------- kiểm tra + thử tư vấn (server tính, cùng thuật toán với trang sản phẩm)
                scheduleAnalyze() { clearTimeout(this.timer); this.timer = setTimeout(() => this.analyze(), 450); },

                async post(url, body, method = 'POST') {
                    const res = await fetch(url, {
                        method,
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF },
                        body: JSON.stringify(body),
                    });
                    const data = await res.json().catch(() => ({}));
                    return { ok: res.ok && data.success !== false, data };
                },

                async analyze() {
                    try {
                        const { ok, data } = await this.post('/admin/size-charts/preview', { gender: this.gender, rows: this.cleanRows() });
                        if (ok) this.warnings = data.warnings || [];
                    } catch (e) { /* bỏ qua: chỉ là gợi ý cho admin */ }
                },

                async runPreview() {
                    const h = parseInt(this.preview.height, 10), w = parseInt(this.preview.weight, 10);
                    this.preview.error = '';
                    if (!h || !w) { this.preview.error = 'Nhập chiều cao và cân nặng để thử.'; return; }
                    if (!this.rows.length) { this.preview.error = 'Bảng đang trống, hãy thêm size trước.'; return; }
                    this.preview.loading = true;
                    try {
                        const { ok, data } = await this.post('/admin/size-charts/preview', { gender: this.gender, rows: this.cleanRows(), height: h, weight: w, fit: this.preview.fit });
                        if (!ok) { this.preview.error = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Không thử được.'); this.preview.result = null; return; }
                        this.warnings = data.warnings || this.warnings;
                        this.preview.result = data.recommendation;
                        if (!data.recommendation) this.preview.error = 'Chưa có size nào đủ số liệu (chiều cao + cân nặng) để tính.';
                    } catch (e) { this.preview.error = 'Lỗi kết nối máy chủ.'; } finally { this.preview.loading = false; }
                },

                // ---------- lưu
                async save(afterClear = false) {
                    this.errors = [];
                    this.saving = true;
                    try {
                        const { ok, data } = await this.post('/admin/size-charts', {
                            category_id: this.scope === 'general' ? null : Number(this.scope),
                            gender: this.gender,
                            rows: this.cleanRows(),
                        }, 'PUT');

                        if (!ok) {
                            this.errors = data.errors ? [...new Set(Object.values(data.errors).flat())] : [data.message || 'Lưu bảng size thất bại.'];
                            return;
                        }
                        const scopeCharts = this.charts[this.scope] || (this.charts[this.scope] = { male: [], female: [] });
                        scopeCharts[this.gender] = data.rows;
                        this.loadRows();
                        this.warnings = data.warnings || [];
                        this.notify(data.message);
                    } catch (e) {
                        this.errors = ['Lỗi kết nối máy chủ, vui lòng thử lại.'];
                    } finally {
                        this.saving = false;
                    }
                },
            }));
        });
    </script>
</x-admin.layout>
