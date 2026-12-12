<x-admin.layout>
    <div class="flex flex-col h-full gap-3" x-data="productManager(@js($productData), @js(['lowStock' => $lowStock, 'initialStock' => $initialStock]))" x-cloak>

        {{-- Thông báo nhanh --}}
        <div x-show="toast.show" style="display: none;" x-transition.opacity class="fixed top-4 right-4 z-[120] max-w-sm text-[12px] font-bold px-4 py-3 rounded-2xl shadow-lg border"
             :class="toast.type === 'ok' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-[#9D0208]'" x-text="toast.message"></div>

        {{-- HEADER --}}
        <div class="flex items-center justify-between shrink-0">
            <h1 class="text-xl font-black text-slate-900 tracking-tight">Quản Lý Sản Phẩm</h1>
            <div class="relative" @click.outside="showAddDropdown = false">
                <button type="button" @click="showAddDropdown = !showAddDropdown" class="flex items-center gap-2 bg-[#C1121F] text-white font-bold text-[12px] px-5 py-2.5 rounded-full hover:bg-[#9D0208] transition-colors shadow-md active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                    <span>Thêm sản phẩm</span>
                </button>
                <div x-show="showAddDropdown" style="display: none;" x-transition class="absolute right-0 mt-2 w-60 bg-white rounded-2xl shadow-xl border border-slate-100 py-2 z-30">
                    <button type="button" @click="openCreate(); showAddDropdown = false" class="w-full text-left px-4 py-2 text-[12px] font-bold text-slate-700 hover:bg-red-50 hover:text-[#C1121F] transition-colors">Thêm sản phẩm thủ công</button>
                    <button type="button" @click="showExcelModal = true; showAddDropdown = false" class="w-full text-left px-4 py-2 text-[12px] font-bold text-slate-700 hover:bg-red-50 hover:text-[#C1121F] transition-colors">Nhập từ file Excel / CSV</button>
                </div>
            </div>
        </div>

        {{-- THANH LỌC --}}
        <div class="bg-white rounded-[20px] p-3 shadow-sm border border-slate-100 flex items-center justify-between shrink-0 min-h-[56px]">
            <div x-show="selectedItems.length === 0" class="flex items-center gap-2.5 w-full overflow-x-auto hide-scroll">
                <div class="relative w-[260px] shrink-0">
                    <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <input type="text" x-model="searchQuery" placeholder="Gõ để tìm tên, mã SKU..." class="w-full bg-slate-50 border border-slate-100 text-[12px] font-bold text-slate-800 rounded-full pl-9 pr-4 py-2 outline-none focus:border-[#C1121F]/40 focus:bg-white transition-colors">
                </div>
                <select x-model="categoryFilter" class="shrink-0 text-[11px] font-bold bg-slate-50 border border-slate-100 rounded-full px-3 py-2 outline-none text-slate-700 cursor-pointer">
                    <option value="">Tất cả danh mục</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
                <select x-model="statusFilter" class="shrink-0 text-[11px] font-bold bg-slate-50 border border-slate-100 rounded-full px-3 py-2 outline-none text-slate-700 cursor-pointer">
                    <option value="all">Mọi trạng thái</option>
                    <option value="active">Đang bán</option>
                    <option value="inactive">Ngừng bán</option>
                </select>
                <select x-model="stockFilter" class="shrink-0 text-[11px] font-bold bg-slate-50 border border-slate-100 rounded-full px-3 py-2 outline-none text-slate-700 cursor-pointer">
                    <option value="all">Mọi mức tồn kho</option>
                    <option value="low">Sắp hết / hết hàng</option>
                </select>
                <select x-model="sortBy" class="shrink-0 text-[11px] font-bold bg-slate-50 border border-slate-100 rounded-full px-3 py-2 outline-none text-[#C1121F] cursor-pointer">
                    <option value="newest">Sắp xếp: Mới nhất</option>
                    <option value="stock_asc">Tồn kho: Sắp hết trước</option>
                    <option value="price_asc">Giá: Thấp đến cao</option>
                    <option value="price_desc">Giá: Cao đến thấp</option>
                    <option value="name">Tên A → Z</option>
                </select>
            </div>

            <div x-show="selectedItems.length > 0" style="display: none;" class="flex items-center gap-4 w-full">
                <div class="text-[12px] font-black text-[#C1121F] bg-red-50 px-3 py-1.5 rounded-full border border-red-100" x-text="'Đã chọn ' + selectedItems.length + ' sản phẩm'"></div>
                <button type="button" @click="confirmBulkDelete()" class="px-4 py-1.5 rounded-full bg-slate-900 text-white text-[11px] font-bold hover:bg-black transition-colors shadow-sm">Xóa hàng loạt</button>
                <button type="button" @click="selectedItems = []; selectAll = false" class="ml-auto text-[11px] font-bold text-slate-500 hover:text-slate-800">Bỏ chọn</button>
            </div>
        </div>

        {{-- DANH SÁCH + MA TRẬN KHO --}}
        <div class="flex-1 min-h-0 flex gap-4">
            <div class="flex-1 min-w-0 bg-white rounded-[24px] shadow-sm border border-slate-100 flex flex-col overflow-hidden">
                <div class="flex-1 overflow-x-auto overflow-y-scroll hide-scroll relative">
                    <table class="w-full text-left border-collapse table-fixed min-w-[560px]">
                        <thead class="sticky top-0 bg-white/95 backdrop-blur-sm border-b border-slate-100 z-10 shadow-sm">
                            <tr class="text-[11px] font-black text-slate-400 uppercase tracking-wider">
                                <th class="px-3 py-3.5 w-12 text-center"><input type="checkbox" x-model="selectAll" @change="toggleAll()" class="w-4 h-4 rounded border-slate-300 text-[#C1121F] focus:ring-[#C1121F] cursor-pointer"></th>
                                <th class="px-3 py-3.5 w-[36%]">Thông tin sản phẩm</th>
                                <th class="px-3 py-3.5 w-[14%]">Danh mục</th>
                                <th class="px-3 py-3.5 w-[16%]">Giá bán</th>
                                <th class="px-3 py-3.5 w-[18%]">Tồn kho tổng</th>
                                <th class="px-3 py-3.5 w-[16%] text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="text-[13px] divide-y divide-slate-50">
                            <template x-for="product in filteredProducts()" :key="product.id">
                                <tr @click="selectedProduct = product" class="transition-colors group cursor-pointer" :class="(selectedProduct && selectedProduct.id === product.id) || selectedItems.includes(product.id) ? 'bg-red-50/40' : 'hover:bg-slate-50/60'">
                                    <td class="px-3 py-3 text-center" @click.stop><input type="checkbox" :value="product.id" x-model.number="selectedItems" @change="checkItem()" class="w-4 h-4 rounded border-slate-300 text-[#C1121F] focus:ring-[#C1121F] cursor-pointer"></td>
                                    <td class="px-3 py-3">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="w-10 h-10 rounded-[10px] bg-slate-50 overflow-hidden shrink-0 border border-slate-100"><img :src="product.img" class="w-full h-full object-cover" alt="" loading="lazy"></div>
                                            <div class="flex-1 min-w-0">
                                                <div class="font-black text-[13px] text-slate-900 group-hover:text-[#C1121F] transition-colors truncate" x-text="product.name" :title="product.name"></div>
                                                <div class="text-[10px] font-bold text-slate-400 mt-0.5 truncate"><span x-text="'SKU: ' + product.sku"></span><span x-show="product.status === 'inactive'" class="ml-1.5 text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded">Ngừng bán</span></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 font-bold text-slate-500 truncate" x-text="product.category"></td>
                                    <td class="px-3 py-3">
                                        <template x-if="product.sale_price">
                                            <div><div class="font-black text-[#C1121F]" x-text="product.sale_price"></div><div class="text-[10px] font-bold text-slate-400 line-through" x-text="product.price"></div></div>
                                        </template>
                                        <template x-if="!product.sale_price"><div class="font-black text-slate-900" x-text="product.price"></div></template>
                                    </td>
                                    <td class="px-3 py-3 truncate">
                                        <div class="font-black text-slate-900" x-text="product.total_stock + ' sp'"></div>
                                        <span class="inline-block text-[9px] font-black uppercase tracking-wide mt-1 px-1.5 py-0.5 rounded truncate max-w-full"
                                              :class="product.stock_state === 'danger' ? 'bg-red-50 text-[#C1121F]' : product.stock_state === 'warning' ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600'"
                                              x-text="product.alert"></span>
                                    </td>
                                    <td class="px-3 py-3 text-right" @click.stop>
                                        <button type="button" title="Sửa sản phẩm" @click="openEdit(product)" class="p-1.5 text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition-colors rounded-lg"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg></button>
                                        <button type="button" title="Xóa sản phẩm" @click="confirmDelete(product)" class="p-1.5 text-slate-400 hover:text-[#C1121F] hover:bg-red-50 transition-colors rounded-lg ml-0.5"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg></button>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="filteredProducts().length === 0" style="display: none;">
                                <td colspan="6" class="px-4 py-12 text-center text-[13px] font-bold text-slate-400">Không tìm thấy sản phẩm nào phù hợp.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="w-[280px] shrink-0 bg-white rounded-[24px] shadow-sm border border-slate-100 flex flex-col overflow-hidden p-4">
                <div class="border-b border-slate-50 pb-3 shrink-0">
                    <h3 class="text-[14px] font-black text-slate-900 tracking-tight">Ma Trận Kiểm Kho</h3>
                    <p class="text-[11px] text-slate-400 font-bold mt-0.5">Sản phẩm: <span class="text-[#C1121F]" x-text="selectedProduct?.name || 'Chưa chọn'"></span></p>
                </div>
                <div class="flex-1 overflow-y-auto hide-scroll py-3 flex flex-col gap-2">
                    <template x-for="(item, idx) in (selectedProduct?.matrix || [])" :key="idx">
                        <div class="flex items-center justify-between p-2.5 rounded-2xl border transition-all"
                             :class="item.stock === 0 ? 'bg-red-50/40 border-red-100' : item.stock <= lowStock ? 'bg-amber-50/40 border-amber-100' : 'bg-slate-50/50 border-slate-100'">
                            <div class="flex items-center gap-2 min-w-0">
                                <div class="min-w-7 h-7 px-1 rounded-full bg-white border border-slate-200 text-[10px] font-black text-slate-700 flex items-center justify-center shadow-sm" x-text="item.size"></div>
                                <div class="text-[11px] font-black text-slate-800 truncate" x-text="'Màu: ' + item.color"></div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-[13px] font-black" :class="item.stock === 0 ? 'text-[#C1121F]' : 'text-slate-900'" x-text="item.stock + ' cái'"></div>
                                <span class="text-[9px] font-black uppercase tracking-wider" :class="item.stock === 0 ? 'text-[#C1121F]' : item.stock <= lowStock ? 'text-amber-600' : 'text-emerald-600'" x-text="item.stock === 0 ? 'Cháy hàng' : item.stock <= lowStock ? 'Sắp hết' : 'Sẵn sàng'"></span>
                            </div>
                        </div>
                    </template>
                    <div x-show="selectedProduct && (selectedProduct.matrix || []).length === 0" style="display: none;" class="text-center text-[11px] font-bold text-slate-400 py-6">
                        Sản phẩm này chưa có biến thể (màu/size).<br>Tồn kho chung: <span class="text-slate-700" x-text="selectedProduct?.total_stock"></span>
                    </div>
                </div>
            </div>
        </div>

        {{-- FORM THÊM / SỬA --}}
        <x-admin.product-form :categories="$categories" :brands="$brands" :promotions="$promotions" />

        {{-- XÁC NHẬN XOÁ --}}
        <div x-show="showDeleteModal" style="display: none;" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4" x-transition.opacity>
            <div class="bg-white rounded-[28px] w-full max-w-sm flex flex-col shadow-2xl overflow-hidden text-center p-6" @click.outside="showDeleteModal = false" x-transition.scale.origin.bottom>
                <div class="w-16 h-16 rounded-full bg-red-50 text-[#C1121F] flex items-center justify-center mx-auto mb-4 border-4 border-white shadow-sm">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                </div>
                <h2 class="text-lg font-black text-slate-900 mb-2" x-text="deleteMode === 'bulk' ? 'Xóa ' + selectedItems.length + ' sản phẩm?' : 'Xác nhận xóa sản phẩm?'"></h2>
                <p class="text-[13px] font-bold text-slate-500 mb-2">Dữ liệu sản phẩm và ảnh sẽ bị xóa khỏi hệ thống.</p>
                <p x-show="deleteWarning" style="display: none;" class="text-[12px] font-bold text-amber-700 bg-amber-50 rounded-xl px-3 py-2 mb-4" x-text="deleteWarning"></p>
                <div class="flex items-center gap-3 w-full mt-4">
                    <button type="button" @click="showDeleteModal = false" class="flex-1 py-3 rounded-full text-[13px] font-bold text-slate-600 bg-slate-50 hover:bg-slate-200 transition-colors">Hủy Bỏ</button>
                    <button type="button" @click="executeDelete()" class="flex-1 py-3 rounded-full bg-[#C1121F] text-white text-[13px] font-bold hover:bg-[#9D0208] transition-colors shadow-md active:scale-95">Xóa Vĩnh Viễn</button>
                </div>
            </div>
        </div>

        {{-- NHẬP EXCEL / CSV --}}
        <div x-show="showExcelModal" style="display: none;" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4" x-transition.opacity>
            <div class="bg-white rounded-[28px] w-full max-w-md flex flex-col shadow-2xl overflow-hidden p-6" @click.outside="showExcelModal = false" x-transition.scale.origin.bottom>
                <div class="flex justify-between items-center mb-5">
                    <h2 class="text-lg font-black text-slate-900">Nhập Sản Phẩm Từ Excel / CSV</h2>
                    <button type="button" @click="showExcelModal = false" class="text-slate-400 hover:text-[#C1121F] bg-slate-50 hover:bg-red-50 w-8 h-8 rounded-full flex items-center justify-center transition-colors">✕</button>
                </div>
                <form id="excel-import-form" class="w-full" enctype="multipart/form-data" @submit.prevent="importExcel($event)">
                    <div x-data="{ fileName: '' }" @click="$refs.excelInput.click()" class="border-2 border-dashed rounded-[20px] flex flex-col items-center justify-center p-8 cursor-pointer transition-all mb-4 text-center border-slate-200 bg-slate-50 hover:border-emerald-500/40 hover:bg-emerald-50/30">
                        <input type="file" x-ref="excelInput" name="excel_file" accept=".xlsx,.xls,.csv" class="hidden" @change="fileName = $refs.excelInput.files.length ? $refs.excelInput.files[0].name : ''">
                        <p x-show="!fileName" class="text-[13px] font-black text-slate-700">Bấm để chọn file (.xlsx, .xls, .csv)</p>
                        <p x-show="fileName" style="display: none;" class="text-[13px] font-black text-emerald-600 truncate max-w-[250px]" x-text="fileName"></p>
                    </div>
                    <div class="flex justify-between items-center mb-2 px-1 gap-2">
                        <span class="text-[11px] font-bold text-slate-500">Cột: tên, SKU, giá, số lượng, danh mục, miêu tả, màu, size</span>
                        <a href="{{ route('admin.products.import.sample') }}" class="text-[11px] font-black text-blue-600 hover:underline shrink-0" download>Tải file mẫu</a>
                    </div>
                    <p class="text-[10px] font-bold text-slate-400 mb-5 px-1">Dòng có Màu + Size sẽ tạo/cập nhật biến thể. Nhiều dòng cùng SKU = nhiều biến thể của một sản phẩm.</p>
                    <div x-show="importErrors.length > 0" style="display: none;" class="bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-bold rounded-xl px-3 py-2 mb-4 flex flex-col gap-0.5">
                        <template x-for="(e, i) in importErrors" :key="i"><div x-text="e"></div></template>
                    </div>
                    <div class="flex items-center gap-3 w-full">
                        <button type="button" @click="showExcelModal = false" class="flex-1 py-2.5 rounded-full text-[13px] font-bold text-slate-600 bg-slate-50 hover:bg-slate-200 transition-colors">Hủy Bỏ</button>
                        <button type="submit" :disabled="importing" class="flex-1 py-2.5 rounded-full bg-emerald-500 text-white text-[13px] font-bold hover:bg-emerald-600 transition-colors shadow-md active:scale-95 disabled:opacity-60" x-text="importing ? 'Đang nhập...' : 'Bắt Đầu Nhập'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            const CSRF = '{{ csrf_token() }}';
            const blankItem = () => ({
                id: null, name: '', sku: '', category_id: '', brand_id: '', gender: 'unisex', promotion_id: '',
                price: 0, status: 'active', description: '', meta_description: '', quantity: 0, image: '',
                matrix: [],
            });

            Alpine.data('productManager', (initialProducts = [], meta = {}) => ({
                products: initialProducts,
                lowStock: meta.lowStock ?? 10,
                searchQuery: '', categoryFilter: '', statusFilter: 'all', stockFilter: meta.initialStock || 'all', sortBy: 'newest',
                selectAll: false, selectedItems: [], selectedProduct: null,
                showAddDropdown: false, showForm: false, showExcelModal: false, showDeleteModal: false,
                deleteMode: 'single', productToDelete: null, deleteWarning: '',
                isEdit: false, saving: false, formErrors: [], editingItem: blankItem(), imageFile: null, imagePreview: '',
                quickColors: '', quickSizes: '',
                importing: false, importErrors: [],
                toast: { show: false, message: '', type: 'ok' },

                init() {
                    this.selectedProduct = this.products.length ? this.products[0] : null;
                },

                notify(message, type = 'ok') {
                    this.toast = { show: true, message, type };
                    setTimeout(() => this.toast.show = false, 4500);
                },

                // ---------- lọc / sắp xếp
                filteredProducts() {
                    const q = this.searchQuery.trim().toLowerCase();
                    let list = this.products.filter(p => {
                        if (q && !(p.name.toLowerCase().includes(q) || String(p.sku).toLowerCase().includes(q))) return false;
                        if (this.categoryFilter && String(p.category_id) !== String(this.categoryFilter)) return false;
                        if (this.statusFilter !== 'all' && p.status !== this.statusFilter) return false;
                        if (this.stockFilter === 'low' && p.total_stock > this.lowStock) return false;
                        return true;
                    });
                    const sorters = {
                        newest: (a, b) => b.id - a.id,
                        stock_asc: (a, b) => a.total_stock - b.total_stock,
                        price_asc: (a, b) => a.raw_price - b.raw_price,
                        price_desc: (a, b) => b.raw_price - a.raw_price,
                        name: (a, b) => a.name.localeCompare(b.name, 'vi'),
                    };
                    return list.sort(sorters[this.sortBy] || sorters.newest);
                },
                toggleAll() { this.selectedItems = this.selectAll ? this.filteredProducts().map(p => p.id) : []; },
                checkItem() { const l = this.filteredProducts(); this.selectAll = l.length > 0 && l.every(p => this.selectedItems.includes(p.id)); },

                // ---------- form thêm / sửa
                openCreate() {
                    this.isEdit = false; this.editingItem = blankItem(); this.imageFile = null; this.imagePreview = '';
                    this.formErrors = []; this.quickColors = ''; this.quickSizes = ''; this.showForm = true;
                    this.$nextTick(() => { if (this.$refs.imageInput) this.$refs.imageInput.value = ''; });
                },
                openEdit(product) {
                    this.isEdit = true;
                    const copy = JSON.parse(JSON.stringify(product));
                    this.editingItem = {
                        ...blankItem(), ...copy,
                        category_id: copy.category_id ?? '', brand_id: copy.brand_id ?? '', promotion_id: copy.promotion_id ?? '',
                        price: copy.raw_price, quantity: copy.has_variants ? 0 : copy.total_stock,
                        matrix: (copy.matrix || []).map(m => ({ id: m.id, color: m.color, size: m.size, stock: m.stock, price: m.price })),
                    };
                    this.imageFile = null; this.imagePreview = product.img; this.formErrors = []; this.quickColors = ''; this.quickSizes = '';
                    this.showForm = true;
                    this.$nextTick(() => { if (this.$refs.imageInput) this.$refs.imageInput.value = ''; });
                },
                closeForm() { this.showForm = false; },
                onImageChange(e) {
                    const f = e.target.files[0];
                    if (!f) { this.imageFile = null; return; }
                    if (f.size > 2 * 1024 * 1024) { this.formErrors = ['Ảnh không được vượt quá 2MB.']; e.target.value = ''; return; }
                    this.imageFile = f;
                    this.imagePreview = URL.createObjectURL(f);
                },

                // ---------- ma trận biến thể
                addVariantRow() { this.editingItem.matrix.push({ id: null, color: '', size: '', stock: 0, price: '' }); },
                removeVariantRow(i) { this.editingItem.matrix.splice(i, 1); },
                totalVariantStock() { return this.editingItem.matrix.reduce((s, r) => s + (parseInt(r.stock) || 0), 0); },
                generateMatrix() {
                    const split = s => s.split(',').map(x => x.trim()).filter(Boolean);
                    const colors = split(this.quickColors), sizes = split(this.quickSizes);
                    if (!colors.length || !sizes.length) { this.formErrors = ['Nhập ít nhất 1 màu và 1 size để tạo ma trận nhanh.']; return; }
                    this.formErrors = [];
                    colors.forEach(c => sizes.forEach(s => {
                        const exists = this.editingItem.matrix.some(r => r.color.trim().toLowerCase() === c.toLowerCase() && r.size.trim().toLowerCase() === s.toLowerCase());
                        if (!exists) this.editingItem.matrix.push({ id: null, color: c, size: s, stock: 0, price: '' });
                    }));
                },

                // ---------- lưu
                async saveProduct() {
                    const it = this.editingItem;
                    this.formErrors = [];
                    if (!String(it.name).trim()) this.formErrors.push('Vui lòng nhập tên sản phẩm.');
                    if (!String(it.sku).trim()) this.formErrors.push('Vui lòng nhập mã SKU.');
                    if (!it.category_id) this.formErrors.push('Vui lòng chọn danh mục.');
                    if (it.price === '' || Number(it.price) < 0) this.formErrors.push('Giá bán không hợp lệ.');
                    if (this.formErrors.length) return;

                    const fd = new FormData();
                    fd.append('_token', CSRF);
                    ['name', 'sku', 'category_id', 'gender', 'price', 'status', 'description', 'meta_description'].forEach(k => fd.append(k, it[k] ?? ''));
                    if (it.brand_id) fd.append('brand_id', it.brand_id);
                    if (it.promotion_id) fd.append('promotion_id', it.promotion_id);
                    fd.append('quantity', it.matrix.length ? 0 : (parseInt(it.quantity) || 0));
                    fd.append('variants', JSON.stringify(it.matrix.map(r => ({ id: r.id, color: r.color, size: r.size, stock: parseInt(r.stock) || 0, price: r.price }))));
                    if (this.imageFile) fd.append('image_file', this.imageFile);

                    this.saving = true;
                    try {
                        const res = await fetch(this.isEdit ? '/admin/products/' + it.id : '/admin/products', {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF },
                            body: fd,
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            this.formErrors = data.errors ? Object.values(data.errors).flat() : [data.message || 'Lưu sản phẩm thất bại.'];
                            return;
                        }
                        const idx = this.products.findIndex(p => p.id === data.product.id);
                        if (idx >= 0) this.products.splice(idx, 1, data.product); else this.products.unshift(data.product);
                        this.selectedProduct = data.product;
                        this.showForm = false;
                        this.notify(data.message);
                    } catch (e) {
                        this.formErrors = ['Lỗi kết nối máy chủ, vui lòng thử lại.'];
                    } finally {
                        this.saving = false;
                    }
                },

                // ---------- xoá
                confirmDelete(product) {
                    this.deleteMode = 'single'; this.productToDelete = product.id;
                    this.deleteWarning = product.orders_count > 0
                        ? 'Sản phẩm này đã có trong ' + product.orders_count + ' dòng đơn hàng. Lịch sử đơn vẫn được giữ lại; nếu chỉ muốn ngừng bán, hãy chuyển trạng thái sang "Ngừng bán".'
                        : '';
                    this.showDeleteModal = true;
                },
                confirmBulkDelete() {
                    this.deleteMode = 'bulk';
                    const withOrders = this.products.filter(p => this.selectedItems.includes(p.id) && p.orders_count > 0).length;
                    this.deleteWarning = withOrders ? withOrders + ' sản phẩm đã từng được bán; lịch sử đơn hàng vẫn được giữ lại.' : '';
                    this.showDeleteModal = true;
                },
                async deleteOne(id) {
                    const res = await fetch('/admin/products/' + id, {
                        method: 'DELETE',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF },
                    });
                    const data = await res.json().catch(() => ({}));
                    return { ok: res.ok && data.success, message: data.message };
                },
                async executeDelete() {
                    const ids = this.deleteMode === 'single' ? [this.productToDelete] : [...this.selectedItems];
                    let done = 0, lastError = '';
                    for (const id of ids) {
                        const r = await this.deleteOne(id);
                        if (r.ok) { done++; this.products = this.products.filter(p => p.id !== id); } else { lastError = r.message || 'Không thể xóa sản phẩm.'; }
                    }
                    this.selectedItems = []; this.selectAll = false; this.showDeleteModal = false;
                    this.selectedProduct = this.products.length ? this.products[0] : null;
                    this.notify(done === ids.length ? 'Đã xóa ' + done + ' sản phẩm.' : 'Đã xóa ' + done + '/' + ids.length + ' sản phẩm. ' + lastError, done === ids.length ? 'ok' : 'error');
                },

                // ---------- nhập Excel / CSV
                async importExcel(e) {
                    const form = e.target;
                    if (!form.excel_file.files.length) { this.importErrors = ['Vui lòng chọn file cần nhập.']; return; }
                    this.importing = true; this.importErrors = [];
                    try {
                        const res = await fetch('/admin/products/import', {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF },
                            body: new FormData(form),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) { this.importErrors = data.errors ? Object.values(data.errors).flat() : [data.message || 'Nhập file thất bại.']; return; }
                        if (data.errors && data.errors.length) { this.importErrors = data.errors; this.notify(data.message); setTimeout(() => window.location.reload(), 3500); return; }
                        this.notify(data.message);
                        setTimeout(() => window.location.reload(), 1200);
                    } catch (err) {
                        this.importErrors = ['Lỗi kết nối máy chủ, vui lòng thử lại.'];
                    } finally {
                        this.importing = false;
                    }
                },
            }));
        });
    </script>
</x-admin.layout>
