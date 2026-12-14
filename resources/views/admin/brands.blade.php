<x-admin.layout>
    <div class="flex flex-col h-full gap-3" x-data="brandManager(@js($brands->toArray()))" x-cloak>

        <div x-show="toast.show" style="display: none;" x-transition.opacity class="fixed top-4 right-4 z-[120] max-w-sm text-[12px] font-bold px-4 py-3 rounded-2xl shadow-lg border"
             :class="toast.type === 'ok' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-[#9D0208]'" x-text="toast.message"></div>

        <!-- HEADER -->
        <div class="flex items-center justify-between shrink-0">
            <div>
                <h1 class="text-xl font-black text-slate-900 tracking-tight">Quản Lý Thương Hiệu</h1>
                <p class="text-[11px] font-bold text-slate-400 mt-0.5" x-text="brands.length + ' thương hiệu · ' + brands.filter(b => b.status === 'active').length + ' đang hiển thị'"></p>
            </div>
            <button type="button" @click="openCreate()" class="flex items-center gap-2 bg-[#C1121F] text-white font-bold text-[12px] px-5 py-2.5 rounded-full hover:bg-[#9D0208] transition-colors shadow-md active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                <span>Thêm Thương Hiệu</span>
            </button>
        </div>

        <div class="flex-1 min-h-0 flex gap-4">
            <!-- DANH SÁCH -->
            <div class="flex-1 min-w-0 bg-white rounded-[24px] shadow-sm border border-slate-100 flex flex-col overflow-hidden">
                <div class="p-3 border-b border-slate-50 shrink-0 flex items-center gap-2.5">
                    <div class="relative w-[280px]">
                        <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        <input type="text" x-model="searchQuery" placeholder="Tìm tên thương hiệu..." class="w-full bg-slate-50 border border-slate-100 text-[12px] font-bold text-slate-800 rounded-full pl-9 pr-4 py-2 outline-none focus:border-[#C1121F]/40 focus:bg-white transition-colors">
                    </div>
                    <select x-model="statusFilter" class="text-[11px] font-bold bg-slate-50 border border-slate-100 rounded-full px-3 py-2 outline-none text-slate-700 cursor-pointer">
                        <option value="all">Mọi trạng thái</option>
                        <option value="active">Đang hiển thị</option>
                        <option value="hidden">Đã ẩn</option>
                    </select>
                </div>

                <div class="flex-1 overflow-y-scroll hide-scroll relative">
                    <table class="w-full text-left border-collapse table-fixed min-w-[460px]">
                        <thead class="sticky top-0 bg-white/95 backdrop-blur-sm border-b border-slate-100 z-10 shadow-sm">
                            <tr class="text-[11px] font-black text-slate-400 uppercase tracking-wider">
                                <th class="px-5 py-3.5 w-[10%]">ID</th>
                                <th class="px-5 py-3.5 w-[40%]">Thương hiệu</th>
                                <th class="px-5 py-3.5 w-[14%] text-center">Sản phẩm</th>
                                <th class="px-5 py-3.5 w-[18%] text-center">Trạng thái</th>
                                <th class="px-5 py-3.5 w-[18%] text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="text-[13px] divide-y divide-slate-50">
                            <template x-for="brand in filteredBrands()" :key="brand.id">
                                <tr class="hover:bg-slate-50/60 transition-colors" :class="isEdit && editingItem.id === brand.id && isFormOpen ? 'bg-red-50/40' : ''">
                                    <td class="px-5 py-4 font-bold text-slate-400" x-text="'#' + brand.id"></td>
                                    <td class="px-5 py-4">
                                        <div class="font-black text-slate-900 truncate" x-text="brand.name"></div>
                                        <div class="text-[10px] font-bold text-slate-400 mt-0.5 truncate" x-text="brand.slug"></div>
                                        <div class="text-[11px] font-semibold text-slate-500 mt-0.5 truncate" x-show="brand.description" x-text="brand.description"></div>
                                    </td>
                                    <td class="px-5 py-4 text-center font-black text-slate-700" x-text="(brand.products_count ?? 0) + ' sp'"></td>
                                    <td class="px-5 py-4 text-center">
                                        <span class="inline-block text-[10px] font-black uppercase tracking-wide px-2.5 py-1 rounded-full"
                                              :class="brand.status === 'active' ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500'"
                                              x-text="brand.status === 'active' ? 'Hiển thị' : 'Đã ẩn'"></span>
                                    </td>
                                    <td class="px-5 py-4 text-right whitespace-nowrap">
                                        <button type="button" @click="openEdit(brand)" title="Sửa" class="p-2 text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition-colors rounded-lg"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg></button>
                                        <button type="button" @click="deleteBrand(brand)" title="Xóa" class="p-2 text-slate-400 hover:text-[#C1121F] hover:bg-red-50 transition-colors rounded-lg ml-1"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg></button>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="filteredBrands().length === 0" style="display: none;">
                                <td colspan="5" class="px-4 py-12 text-center text-[13px] font-bold text-slate-400">Không tìm thấy thương hiệu nào.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- FORM THÊM / SỬA -->
            <div class="w-[340px] shrink-0 bg-white rounded-[24px] shadow-sm border border-slate-100 flex flex-col overflow-hidden p-5 transition-all duration-300 relative"
                 :class="isFormOpen ? 'translate-x-0 opacity-100' : 'translate-x-4 opacity-50 pointer-events-none'">
                <div class="border-b border-slate-50 pb-4 mb-4 shrink-0 flex justify-between items-center">
                    <h3 class="text-[15px] font-black text-slate-900 tracking-tight" x-text="isEdit ? 'Chỉnh sửa thương hiệu' : 'Thêm thương hiệu mới'"></h3>
                    <button type="button" @click="isFormOpen = false" class="text-slate-400 hover:text-[#C1121F]">✕</button>
                </div>

                <div class="flex-1 overflow-y-auto hide-scroll flex flex-col gap-4">
                    <div x-show="errors.length" style="display: none;" class="bg-red-50 border border-red-200 text-[#9D0208] text-[12px] font-bold rounded-2xl px-4 py-3 flex flex-col gap-1">
                        <template x-for="(e, i) in errors" :key="i"><div x-text="'• ' + e"></div></template>
                    </div>
                    <div>
                        <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Tên thương hiệu *</label>
                        <input type="text" x-model="editingItem.name" maxlength="100" @keydown.enter.prevent="saveBrand()" placeholder="Ví dụ: RedCherry, UrbanCore..." class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold text-slate-800 rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40 focus:bg-white transition-colors">
                        <p class="text-[10px] font-bold text-slate-400 mt-1" x-show="isEdit">Đường dẫn (slug): <span class="text-slate-600" x-text="editingItem.slug"></span> - giữ nguyên khi đổi tên.</p>
                    </div>
                    <div>
                        <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Mô tả</label>
                        <textarea x-model="editingItem.description" rows="4" maxlength="1000" placeholder="Giới thiệu ngắn về thương hiệu..." class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold text-slate-800 rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40 focus:bg-white transition-colors resize-none"></textarea>
                    </div>
                    <div>
                        <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Trạng thái</label>
                        <select x-model="editingItem.status" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold text-slate-800 rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40 focus:bg-white transition-colors cursor-pointer">
                            <option value="active">Hiển thị</option>
                            <option value="hidden">Đã ẩn</option>
                        </select>
                    </div>
                </div>

                <div class="pt-4 mt-4 border-t border-slate-100 flex items-center gap-3 shrink-0">
                    <button type="button" @click="isFormOpen = false" :disabled="saving" class="flex-1 py-2.5 rounded-full text-[13px] font-bold text-slate-600 bg-slate-50 hover:bg-slate-200 transition-colors">Hủy</button>
                    <button type="button" @click="saveBrand()" :disabled="saving" class="flex-1 py-2.5 rounded-full bg-[#C1121F] text-white text-[13px] font-bold hover:bg-[#9D0208] transition-colors shadow-md active:scale-95 disabled:opacity-60" x-text="saving ? 'Đang lưu...' : 'Lưu lại'"></button>
                </div>

                <div x-show="!isFormOpen" class="absolute inset-0 bg-white/50 backdrop-blur-[2px] z-10 flex items-center justify-center">
                    <p class="text-[12px] font-bold text-slate-400">Chọn "Thêm thương hiệu" hoặc "Sửa" để thao tác</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            const CSRF = '{{ csrf_token() }}';
            const blank = () => ({ id: null, name: '', slug: '', description: '', status: 'active' });

            Alpine.data('brandManager', (initialBrands = []) => ({
                brands: initialBrands,
                searchQuery: '', statusFilter: 'all',
                isFormOpen: false, isEdit: false, saving: false, errors: [],
                editingItem: blank(),
                toast: { show: false, message: '', type: 'ok' },

                notify(message, type = 'ok') { this.toast = { show: true, message, type }; setTimeout(() => this.toast.show = false, 4500); },

                filteredBrands() {
                    const q = this.searchQuery.trim().toLowerCase();
                    return this.brands.filter(b => (this.statusFilter === 'all' || b.status === this.statusFilter) && (!q || b.name.toLowerCase().includes(q)));
                },

                openCreate() { this.isEdit = false; this.editingItem = blank(); this.errors = []; this.isFormOpen = true; },
                openEdit(brand) { this.isEdit = true; this.editingItem = JSON.parse(JSON.stringify(brand)); this.errors = []; this.isFormOpen = true; },

                async request(method, url, body) {
                    const res = await fetch(url, {
                        method,
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF },
                        body: body ? JSON.stringify(body) : undefined,
                    });
                    const data = await res.json().catch(() => ({}));
                    return { ok: res.ok && data.success !== false, data };
                },

                async saveBrand() {
                    if (!this.editingItem.name.trim()) { this.errors = ['Vui lòng nhập tên thương hiệu!']; return; }
                    this.saving = true; this.errors = [];
                    try {
                        const { ok, data } = await this.request(this.isEdit ? 'PUT' : 'POST', this.isEdit ? '/admin/brands/' + this.editingItem.id : '/admin/brands', {
                            name: this.editingItem.name, description: this.editingItem.description || null, status: this.editingItem.status,
                        });
                        if (!ok) { this.errors = data.errors ? Object.values(data.errors).flat() : [data.message || 'Lưu thương hiệu thất bại.']; return; }
                        const idx = this.brands.findIndex(b => b.id === data.brand.id);
                        if (idx >= 0) this.brands.splice(idx, 1, data.brand); else this.brands.unshift(data.brand);
                        this.isFormOpen = false;
                        this.notify(data.message);
                    } catch (e) { this.errors = ['Lỗi kết nối máy chủ, vui lòng thử lại.']; } finally { this.saving = false; }
                },

                async deleteBrand(brand) {
                    if (!confirm('Xóa thương hiệu «' + brand.name + '»?')) return;
                    try {
                        const { ok, data } = await this.request('DELETE', '/admin/brands/' + brand.id);
                        if (!ok) { this.notify(data.message || 'Không thể xóa thương hiệu.', 'error'); return; }
                        this.brands = this.brands.filter(b => b.id !== brand.id);
                        if (this.editingItem.id === brand.id) this.isFormOpen = false;
                        this.notify(data.message);
                    } catch (e) { this.notify('Lỗi kết nối máy chủ.', 'error'); }
                },
            }));
        });
    </script>
</x-admin.layout>
