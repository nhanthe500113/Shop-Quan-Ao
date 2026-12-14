@props(['categories' => [], 'brands' => [], 'promotions' => []])

{{-- Form thêm / sửa sản phẩm. Dùng chung state của trang products (productManager). --}}
<div x-show="showForm" style="display: none;" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4" x-transition.opacity>
    <div class="bg-white rounded-[28px] w-full max-w-3xl max-h-[92vh] flex flex-col shadow-2xl overflow-hidden" @click.outside="if (!saving) closeForm()" x-transition.scale.origin.bottom>

        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 shrink-0">
            <h2 class="text-lg font-black text-slate-900" x-text="isEdit ? 'Chỉnh sửa sản phẩm' : 'Thêm sản phẩm mới'"></h2>
            <button type="button" @click="closeForm()" class="text-slate-400 hover:text-[#C1121F] bg-slate-50 hover:bg-red-50 w-8 h-8 rounded-full flex items-center justify-center transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto hide-scroll px-6 py-5 flex flex-col gap-5">

            <div x-show="formErrors.length > 0" style="display: none;" class="bg-red-50 border border-red-200 text-[#9D0208] text-[12px] font-bold rounded-2xl px-4 py-3 flex flex-col gap-1">
                <template x-for="(err, i) in formErrors" :key="i"><div x-text="'• ' + err"></div></template>
            </div>

            {{-- Thông tin chung --}}
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Tên sản phẩm *</label>
                    <input type="text" x-model="editingItem.name" maxlength="255" placeholder="VD: Áo Thun Basic Cotton" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold text-slate-800 rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40 focus:bg-white transition-colors">
                </div>
                <div>
                    <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Mã SKU *</label>
                    <input type="text" x-model="editingItem.sku" maxlength="50" placeholder="VD: RC-TEE-001" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold text-slate-800 rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40 focus:bg-white transition-colors uppercase">
                </div>
                <div>
                    <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Giá bán (đ) *</label>
                    <input type="number" min="0" step="1000" x-model="editingItem.price" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold text-slate-800 rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40 focus:bg-white transition-colors">
                </div>
                <div>
                    <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Danh mục *</label>
                    <select x-model="editingItem.category_id" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold text-slate-800 rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40 cursor-pointer">
                        <option value="">-- Chọn danh mục --</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-[12px] font-black text-slate-800 mb-1.5 flex items-center justify-between">Thương hiệu <a href="{{ route('admin.brands.index') }}" target="_blank" class="text-[11px] font-bold text-blue-600 hover:underline">+ Quản lý thương hiệu</a></label>
                    <select x-model="editingItem.brand_id" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold text-slate-800 rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40 cursor-pointer">
                        <option value="">-- Không có --</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Dành cho</label>
                    <select x-model="editingItem.gender" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold text-slate-800 rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40 cursor-pointer">
                        <option value="unisex">Unisex</option>
                        <option value="male">Nam</option>
                        <option value="female">Nữ</option>
                    </select>
                </div>
                <div>
                    <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Chương trình giảm giá</label>
                    <select x-model="editingItem.promotion_id" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold text-slate-800 rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40 cursor-pointer">
                        <option value="">-- Không áp dụng --</option>
                        @foreach ($promotions as $promotion)
                            <option value="{{ $promotion['id'] }}">{{ $promotion['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Trạng thái</label>
                    <select x-model="editingItem.status" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold text-slate-800 rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40 cursor-pointer">
                        <option value="active">Đang bán</option>
                        <option value="inactive">Ngừng bán (ẩn khỏi cửa hàng)</option>
                    </select>
                </div>
                <div class="col-span-2">
                    <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Mô tả sản phẩm</label>
                    <textarea x-model="editingItem.description" rows="3" maxlength="5000" placeholder="Chất liệu, form dáng, hướng dẫn bảo quản..." class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold text-slate-800 rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40 focus:bg-white transition-colors resize-none"></textarea>
                </div>
                <div class="col-span-2">
                    <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Mô tả SEO <span class="text-slate-400 font-bold">(meta description, tối đa 320 ký tự)</span></label>
                    <input type="text" x-model="editingItem.meta_description" maxlength="320" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold text-slate-800 rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40 focus:bg-white transition-colors">
                </div>
            </div>

            {{-- Ảnh --}}
            <div>
                <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Ảnh sản phẩm <span class="text-slate-400 font-bold">(JPG, PNG, WEBP · tối đa 2MB)</span></label>
                <div class="flex items-center gap-4">
                    <div class="w-24 h-24 rounded-2xl bg-slate-50 border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                        <img x-show="imagePreview" :src="imagePreview" class="w-full h-full object-cover" alt="">
                        <span x-show="!imagePreview" class="text-[10px] font-bold text-slate-400">Chưa có ảnh</span>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <input type="file" x-ref="imageInput" accept="image/png,image/jpeg,image/webp" @change="onImageChange($event)" class="text-[12px] font-bold text-slate-600 file:mr-3 file:rounded-full file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-[12px] file:font-bold file:text-slate-700 hover:file:bg-slate-200">
                        <span class="text-[10px] font-bold text-slate-400" x-show="isEdit">Để trống nếu muốn giữ ảnh hiện tại.</span>
                    </div>
                </div>
            </div>

            {{-- Biến thể --}}
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="text-[12px] font-black text-slate-800">Ma trận màu / size / tồn kho</label>
                    <span class="text-[11px] font-black text-slate-500">Tổng tồn kho: <span class="text-[#C1121F]" x-text="totalVariantStock() + ' sp'"></span></span>
                </div>

                <div class="bg-slate-50 border border-slate-100 rounded-2xl p-3 mb-3 flex flex-wrap items-end gap-2">
                    <div class="flex-1 min-w-[160px]">
                        <label class="text-[10px] font-black uppercase tracking-wider text-slate-400 block mb-1">Màu (cách nhau dấu phẩy)</label>
                        <input type="text" x-model="quickColors" placeholder="Đen, Trắng, Xám" class="w-full bg-white border border-slate-200 text-[12px] font-bold rounded-lg px-3 py-2 outline-none focus:border-[#C1121F]/40">
                    </div>
                    <div class="flex-1 min-w-[160px]">
                        <label class="text-[10px] font-black uppercase tracking-wider text-slate-400 block mb-1">Size (cách nhau dấu phẩy)</label>
                        <input type="text" x-model="quickSizes" placeholder="S, M, L, XL" class="w-full bg-white border border-slate-200 text-[12px] font-bold rounded-lg px-3 py-2 outline-none focus:border-[#C1121F]/40">
                    </div>
                    <button type="button" @click="generateMatrix()" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-[12px] font-bold hover:bg-black transition-colors">Tạo ma trận nhanh</button>
                </div>

                <div class="border border-slate-100 rounded-2xl overflow-hidden">
                    <table class="w-full text-left text-[12px]">
                        <thead class="bg-slate-50 text-[10px] font-black uppercase tracking-wider text-slate-400">
                            <tr>
                                <th class="px-3 py-2">Màu</th>
                                <th class="px-3 py-2 w-24">Size</th>
                                <th class="px-3 py-2 w-24">Tồn kho</th>
                                <th class="px-3 py-2 w-32">Giá riêng (đ)</th>
                                <th class="px-2 py-2 w-10"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <template x-for="(row, i) in editingItem.matrix" :key="i">
                                <tr>
                                    <td class="px-3 py-1.5"><input type="text" x-model="row.color" maxlength="60" class="w-full bg-white border border-slate-200 font-bold rounded-lg px-2.5 py-1.5 outline-none focus:border-[#C1121F]/40"></td>
                                    <td class="px-3 py-1.5"><input type="text" x-model="row.size" maxlength="30" class="w-full bg-white border border-slate-200 font-bold rounded-lg px-2.5 py-1.5 outline-none focus:border-[#C1121F]/40"></td>
                                    <td class="px-3 py-1.5"><input type="number" min="0" x-model.number="row.stock" class="w-full bg-white border border-slate-200 font-bold rounded-lg px-2.5 py-1.5 outline-none focus:border-[#C1121F]/40"></td>
                                    <td class="px-3 py-1.5"><input type="number" min="0" step="1000" x-model="row.price" placeholder="= giá chung" class="w-full bg-white border border-slate-200 font-bold rounded-lg px-2.5 py-1.5 outline-none focus:border-[#C1121F]/40"></td>
                                    <td class="px-2 py-1.5 text-center"><button type="button" @click="removeVariantRow(i)" class="text-slate-400 hover:text-[#C1121F] p-1" title="Xoá dòng">✕</button></td>
                                </tr>
                            </template>
                            <tr x-show="editingItem.matrix.length === 0" style="display: none;">
                                <td colspan="5" class="px-3 py-4 text-center text-[11px] font-bold text-slate-400">Chưa có biến thể. Thêm dòng hoặc dùng "Tạo ma trận nhanh".</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between mt-2">
                    <button type="button" @click="addVariantRow()" class="text-[12px] font-black text-blue-600 hover:underline">+ Thêm dòng biến thể</button>
                    <div x-show="editingItem.matrix.length === 0" style="display: none;" class="flex items-center gap-2">
                        <label class="text-[11px] font-bold text-slate-500">Tồn kho chung (khi không có biến thể):</label>
                        <input type="number" min="0" x-model.number="editingItem.quantity" class="w-24 bg-white border border-slate-200 text-[12px] font-bold rounded-lg px-2.5 py-1.5 outline-none focus:border-[#C1121F]/40">
                    </div>
                </div>
            </div>
        </div>

        <div class="px-6 py-4 border-t border-slate-100 flex items-center gap-3 shrink-0">
            <button type="button" @click="closeForm()" :disabled="saving" class="flex-1 py-2.5 rounded-full text-[13px] font-bold text-slate-600 bg-slate-50 hover:bg-slate-200 transition-colors">Huỷ bỏ</button>
            <button type="button" @click="saveProduct()" :disabled="saving" class="flex-1 py-2.5 rounded-full bg-[#C1121F] text-white text-[13px] font-bold hover:bg-[#9D0208] transition-colors shadow-md active:scale-95 disabled:opacity-60">
                <span x-text="saving ? 'Đang lưu...' : (isEdit ? 'Lưu thay đổi' : 'Đăng bán sản phẩm')"></span>
            </button>
        </div>
    </div>
</div>
