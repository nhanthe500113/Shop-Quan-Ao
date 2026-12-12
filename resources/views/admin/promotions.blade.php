<x-admin.layout>
    <div class="flex flex-col h-full gap-3" x-data="promoManager(@js($couponData), @js($promotionData), @js($productData))" x-cloak>

        <div x-show="toast.show" style="display: none;" x-transition.opacity class="fixed top-4 right-4 z-[120] max-w-sm text-[12px] font-bold px-4 py-3 rounded-2xl shadow-lg border"
             :class="toast.type === 'ok' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-[#9D0208]'" x-text="toast.message"></div>

        {{-- HEADER --}}
        <div class="flex items-center justify-between shrink-0">
            <div>
                <h1 class="text-xl font-black text-slate-900 tracking-tight">Khuyến Mãi &amp; Mã Giảm Giá</h1>
                <p class="text-[11px] font-bold text-slate-400 mt-0.5">Mã giảm giá khách nhập khi thanh toán · Giảm giá % áp dụng trực tiếp lên sản phẩm</p>
            </div>
            <button type="button" @click="tab === 'coupons' ? openCoupon() : openPromo()" class="flex items-center gap-2 bg-[#C1121F] text-white font-bold text-[12px] px-5 py-2.5 rounded-full hover:bg-[#9D0208] transition-colors shadow-md active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                <span x-text="tab === 'coupons' ? 'Tạo mã giảm giá' : 'Tạo chương trình giảm giá'"></span>
            </button>
        </div>

        {{-- TAB --}}
        <div class="bg-white rounded-[20px] p-2 shadow-sm border border-slate-100 flex items-center gap-2 shrink-0 w-fit">
            <button type="button" @click="tab = 'coupons'" class="px-5 py-2 rounded-full text-[12px] font-black transition-colors" :class="tab === 'coupons' ? 'bg-[#C1121F] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50'">Mã giảm giá <span class="opacity-80" x-text="'(' + coupons.length + ')'"></span></button>
            <button type="button" @click="tab = 'promos'" class="px-5 py-2 rounded-full text-[12px] font-black transition-colors" :class="tab === 'promos' ? 'bg-[#C1121F] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50'">Giảm giá theo sản phẩm <span class="opacity-80" x-text="'(' + promos.length + ')'"></span></button>
        </div>

        {{-- TAB: MÃ GIẢM GIÁ --}}
        <div x-show="tab === 'coupons'" class="flex-1 min-h-0 bg-white rounded-[24px] shadow-sm border border-slate-100 flex flex-col overflow-hidden">
            <div class="flex-1 overflow-auto hide-scroll">
                <table class="w-full text-left border-collapse min-w-[860px]">
                    <thead class="sticky top-0 bg-white/95 backdrop-blur-sm border-b border-slate-100 z-10 shadow-sm">
                        <tr class="text-[11px] font-black text-slate-400 uppercase tracking-wider">
                            <th class="px-4 py-3.5">Mã</th><th class="px-4 py-3.5">Ưu đãi</th><th class="px-4 py-3.5">Điều kiện</th>
                            <th class="px-4 py-3.5">Thời gian</th><th class="px-4 py-3.5">Đã dùng</th><th class="px-4 py-3.5 text-center">Trạng thái</th><th class="px-4 py-3.5 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="text-[13px] divide-y divide-slate-50">
                        <template x-for="c in coupons" :key="c.id">
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="px-4 py-3"><div class="font-black text-slate-900 tracking-wide" x-text="c.code"></div><div class="text-[10px] font-bold text-slate-400 max-w-[180px] truncate" x-text="c.description"></div></td>
                                <td class="px-4 py-3 font-black text-[#C1121F]" x-text="c.value_text"></td>
                                <td class="px-4 py-3 text-[12px] font-bold text-slate-600" x-text="c.condition_text"></td>
                                <td class="px-4 py-3 text-[11px] font-bold text-slate-500" x-text="c.period_text"></td>
                                <td class="px-4 py-3 text-[12px] font-bold text-slate-700" x-text="c.usage_text"></td>
                                <td class="px-4 py-3 text-center"><span class="inline-block text-[10px] font-black px-2.5 py-1 rounded-full" :class="stateClass(c.state)" x-text="stateLabel(c.state)"></span></td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <button type="button" @click="openCoupon(c)" class="p-1.5 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Sửa">✎</button>
                                    <button type="button" @click="askDelete('coupon', c)" class="p-1.5 text-slate-400 hover:text-[#C1121F] hover:bg-red-50 rounded-lg transition-colors ml-0.5" title="Xoá">🗑</button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="coupons.length === 0" style="display: none;"><td colspan="7" class="px-4 py-12 text-center text-[13px] font-bold text-slate-400">Chưa có mã giảm giá nào. Bấm "Tạo mã giảm giá" để bắt đầu.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB: GIẢM GIÁ THEO SẢN PHẨM --}}
        <div x-show="tab === 'promos'" style="display: none;" class="flex-1 min-h-0 bg-white rounded-[24px] shadow-sm border border-slate-100 flex flex-col overflow-hidden">
            <div class="flex-1 overflow-auto hide-scroll">
                <table class="w-full text-left border-collapse min-w-[760px]">
                    <thead class="sticky top-0 bg-white/95 backdrop-blur-sm border-b border-slate-100 z-10 shadow-sm">
                        <tr class="text-[11px] font-black text-slate-400 uppercase tracking-wider">
                            <th class="px-4 py-3.5">Chương trình</th><th class="px-4 py-3.5 text-center">Giảm</th><th class="px-4 py-3.5">Thời gian</th>
                            <th class="px-4 py-3.5 text-center">Sản phẩm</th><th class="px-4 py-3.5 text-center">Trạng thái</th><th class="px-4 py-3.5 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="text-[13px] divide-y divide-slate-50">
                        <template x-for="p in promos" :key="p.id">
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="px-4 py-3 font-black text-slate-900" x-text="p.name"></td>
                                <td class="px-4 py-3 text-center font-black text-[#C1121F]" x-text="'-' + p.discount_percent + '%'"></td>
                                <td class="px-4 py-3 text-[11px] font-bold text-slate-500" x-text="p.period_text"></td>
                                <td class="px-4 py-3 text-center font-black text-slate-700" x-text="p.product_count + ' sp'"></td>
                                <td class="px-4 py-3 text-center"><span class="inline-block text-[10px] font-black px-2.5 py-1 rounded-full" :class="stateClass(p.state)" x-text="stateLabel(p.state)"></span></td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <button type="button" @click="openPromo(p)" class="p-1.5 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Sửa">✎</button>
                                    <button type="button" @click="askDelete('promo', p)" class="p-1.5 text-slate-400 hover:text-[#C1121F] hover:bg-red-50 rounded-lg transition-colors ml-0.5" title="Xoá">🗑</button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="promos.length === 0" style="display: none;"><td colspan="6" class="px-4 py-12 text-center text-[13px] font-bold text-slate-400">Chưa có chương trình giảm giá nào.</td></tr>
                    </tbody>
                </table>
            </div>
            <p class="px-5 py-3 border-t border-slate-50 text-[11px] font-bold text-slate-400">Giá giảm được áp dụng ở giỏ hàng và thanh toán khi chương trình đang chạy (đúng khoảng ngày và đang bật). Mỗi sản phẩm chỉ thuộc một chương trình.</p>
        </div>

        {{-- MODAL MÃ GIẢM GIÁ --}}
        <div x-show="showCoupon" style="display: none;" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4" x-transition.opacity>
            <div class="bg-white rounded-[28px] w-full max-w-xl max-h-[92vh] flex flex-col shadow-2xl overflow-hidden" @click.outside="if (!saving) showCoupon = false">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 shrink-0">
                    <h2 class="text-lg font-black text-slate-900" x-text="couponForm.id ? 'Sửa mã giảm giá' : 'Tạo mã giảm giá'"></h2>
                    <button type="button" @click="showCoupon = false" class="text-slate-400 hover:text-[#C1121F] bg-slate-50 hover:bg-red-50 w-8 h-8 rounded-full flex items-center justify-center">✕</button>
                </div>
                <div class="flex-1 overflow-y-auto hide-scroll px-6 py-5 flex flex-col gap-4">
                    <div x-show="errors.length" style="display: none;" class="bg-red-50 border border-red-200 text-[#9D0208] text-[12px] font-bold rounded-2xl px-4 py-3 flex flex-col gap-1"><template x-for="(e, i) in errors" :key="i"><div x-text="'• ' + e"></div></template></div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="col-span-2 sm:col-span-1">
                            <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Mã giảm giá *</label>
                            <input type="text" x-model="couponForm.code" maxlength="50" placeholder="VD: WELCOME10" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-black tracking-wide uppercase text-slate-800 rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40">
                        </div>
                        <div class="col-span-2 sm:col-span-1">
                            <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Trạng thái</label>
                            <select x-model="couponForm.status" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold rounded-xl px-4 py-2.5 outline-none cursor-pointer"><option value="active">Đang bật</option><option value="inactive">Tạm dừng</option></select>
                        </div>
                        <div class="col-span-2">
                            <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Mô tả</label>
                            <input type="text" x-model="couponForm.description" maxlength="255" placeholder="VD: Giảm 10% cho đơn đầu tiên" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40">
                        </div>
                        <div>
                            <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Loại giảm giá *</label>
                            <select x-model="couponForm.discount_type" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold rounded-xl px-4 py-2.5 outline-none cursor-pointer"><option value="percent">Giảm theo %</option><option value="fixed">Giảm số tiền cố định (đ)</option></select>
                        </div>
                        <div>
                            <label class="text-[12px] font-black text-slate-800 mb-1.5 block" x-text="couponForm.discount_type === 'percent' ? 'Mức giảm (%) *' : 'Số tiền giảm (đ) *'"></label>
                            <input type="number" min="0" x-model="couponForm.discount_value" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40">
                        </div>
                        <div x-show="couponForm.discount_type === 'percent'">
                            <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Giảm tối đa (đ)</label>
                            <input type="number" min="0" x-model="couponForm.max_discount" placeholder="Không giới hạn" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40">
                        </div>
                        <div>
                            <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Đơn tối thiểu (đ)</label>
                            <input type="number" min="0" x-model="couponForm.min_order_amount" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40">
                        </div>
                        <div>
                            <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Số lượt dùng tối đa</label>
                            <input type="number" min="1" x-model="couponForm.usage_limit" placeholder="Không giới hạn" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40">
                        </div>
                        <div x-show="couponForm.id" style="display: none;" class="flex items-end"><span class="text-[12px] font-bold text-slate-500">Đã dùng: <b class="text-slate-800" x-text="couponForm.used_count"></b> lượt</span></div>
                        <div>
                            <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Bắt đầu</label>
                            <input type="datetime-local" x-model="couponForm.start_date" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40">
                        </div>
                        <div>
                            <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Kết thúc</label>
                            <input type="datetime-local" x-model="couponForm.end_date" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40">
                        </div>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-slate-100 flex items-center gap-3 shrink-0">
                    <button type="button" @click="showCoupon = false" :disabled="saving" class="flex-1 py-2.5 rounded-full text-[13px] font-bold text-slate-600 bg-slate-50 hover:bg-slate-200 transition-colors">Huỷ bỏ</button>
                    <button type="button" @click="saveCoupon()" :disabled="saving" class="flex-1 py-2.5 rounded-full bg-[#C1121F] text-white text-[13px] font-bold hover:bg-[#9D0208] transition-colors shadow-md disabled:opacity-60" x-text="saving ? 'Đang lưu...' : 'Lưu mã giảm giá'"></button>
                </div>
            </div>
        </div>

        {{-- MODAL CHƯƠNG TRÌNH GIẢM GIÁ % --}}
        <div x-show="showPromo" style="display: none;" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4" x-transition.opacity>
            <div class="bg-white rounded-[28px] w-full max-w-2xl max-h-[92vh] flex flex-col shadow-2xl overflow-hidden" @click.outside="if (!saving) showPromo = false">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 shrink-0">
                    <h2 class="text-lg font-black text-slate-900" x-text="promoForm.id ? 'Sửa chương trình giảm giá' : 'Tạo chương trình giảm giá'"></h2>
                    <button type="button" @click="showPromo = false" class="text-slate-400 hover:text-[#C1121F] bg-slate-50 hover:bg-red-50 w-8 h-8 rounded-full flex items-center justify-center">✕</button>
                </div>
                <div class="flex-1 overflow-y-auto hide-scroll px-6 py-5 flex flex-col gap-4">
                    <div x-show="errors.length" style="display: none;" class="bg-red-50 border border-red-200 text-[#9D0208] text-[12px] font-bold rounded-2xl px-4 py-3 flex flex-col gap-1"><template x-for="(e, i) in errors" :key="i"><div x-text="'• ' + e"></div></template></div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="col-span-2">
                            <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Tên chương trình *</label>
                            <input type="text" x-model="promoForm.name" maxlength="255" placeholder="VD: Ưu đãi mùa mới" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40">
                        </div>
                        <div>
                            <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Giảm (%) * <span class="text-slate-400 font-bold">(1 – 90)</span></label>
                            <input type="number" min="1" max="90" x-model="promoForm.discount_percent" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40">
                        </div>
                        <div>
                            <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Trạng thái</label>
                            <select x-model="promoForm.status" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold rounded-xl px-4 py-2.5 outline-none cursor-pointer"><option value="active">Đang bật</option><option value="inactive">Tạm dừng</option></select>
                        </div>
                        <div>
                            <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Từ ngày</label>
                            <input type="date" x-model="promoForm.start_date" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40">
                        </div>
                        <div>
                            <label class="text-[12px] font-black text-slate-800 mb-1.5 block">Đến ngày</label>
                            <input type="date" x-model="promoForm.end_date" class="w-full bg-slate-50 border border-slate-200 text-[13px] font-bold rounded-xl px-4 py-2.5 outline-none focus:border-[#C1121F]/40">
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="text-[12px] font-black text-slate-800">Sản phẩm áp dụng <span class="text-[#C1121F]" x-text="'(' + promoForm.product_ids.length + ' đã chọn)'"></span></label>
                            <input type="text" x-model="productSearch" placeholder="Tìm sản phẩm..." class="w-48 bg-slate-50 border border-slate-200 text-[12px] font-bold rounded-full px-3.5 py-1.5 outline-none focus:border-[#C1121F]/40">
                        </div>
                        <div class="border border-slate-100 rounded-2xl max-h-64 overflow-y-auto hide-scroll divide-y divide-slate-50">
                            <template x-for="p in filteredProducts()" :key="p.id">
                                <label class="flex items-center gap-3 px-3 py-2 cursor-pointer hover:bg-slate-50 transition-colors">
                                    <input type="checkbox" :value="p.id" x-model.number="promoForm.product_ids" class="w-4 h-4 rounded border-slate-300 text-[#C1121F] focus:ring-[#C1121F]">
                                    <div class="w-9 h-9 rounded-lg bg-slate-50 border border-slate-100 overflow-hidden shrink-0"><img :src="p.img" class="w-full h-full object-cover" alt="" loading="lazy"></div>
                                    <div class="flex-1 min-w-0">
                                        <div class="text-[12px] font-black text-slate-800 truncate" x-text="p.name"></div>
                                        <div class="text-[10px] font-bold text-slate-400" x-text="p.sku + ' · ' + p.category + ' · ' + p.price"></div>
                                    </div>
                                    <span x-show="otherPromoName(p)" class="text-[9px] font-black uppercase px-1.5 py-0.5 rounded bg-amber-50 text-amber-600 shrink-0" x-text="'Đang trong: ' + otherPromoName(p)"></span>
                                </label>
                            </template>
                            <div x-show="filteredProducts().length === 0" style="display: none;" class="px-4 py-6 text-center text-[12px] font-bold text-slate-400">Không tìm thấy sản phẩm.</div>
                        </div>
                        <p class="text-[10px] font-bold text-slate-400 mt-1.5">Sản phẩm đang thuộc chương trình khác sẽ được chuyển sang chương trình này.</p>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-slate-100 flex items-center gap-3 shrink-0">
                    <button type="button" @click="showPromo = false" :disabled="saving" class="flex-1 py-2.5 rounded-full text-[13px] font-bold text-slate-600 bg-slate-50 hover:bg-slate-200 transition-colors">Huỷ bỏ</button>
                    <button type="button" @click="savePromo()" :disabled="saving" class="flex-1 py-2.5 rounded-full bg-[#C1121F] text-white text-[13px] font-bold hover:bg-[#9D0208] transition-colors shadow-md disabled:opacity-60" x-text="saving ? 'Đang lưu...' : 'Lưu chương trình'"></button>
                </div>
            </div>
        </div>

        {{-- XÁC NHẬN XOÁ --}}
        <div x-show="showDelete" style="display: none;" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4" x-transition.opacity>
            <div class="bg-white rounded-[28px] w-full max-w-sm shadow-2xl text-center p-6" @click.outside="showDelete = false">
                <h2 class="text-lg font-black text-slate-900 mb-2" x-text="deleteKind === 'coupon' ? 'Xoá mã giảm giá?' : 'Xoá chương trình giảm giá?'"></h2>
                <p class="text-[13px] font-bold text-slate-500 mb-5" x-text="deleteKind === 'coupon' ? 'Mã ' + (deleteTarget?.code || '') + ' sẽ không dùng được nữa. Các đơn đã dùng mã vẫn được giữ nguyên.' : 'Các sản phẩm trong chương trình «' + (deleteTarget?.name || '') + '» sẽ quay về giá gốc.'"></p>
                <div class="flex items-center gap-3">
                    <button type="button" @click="showDelete = false" class="flex-1 py-3 rounded-full text-[13px] font-bold text-slate-600 bg-slate-50 hover:bg-slate-200 transition-colors">Hủy bỏ</button>
                    <button type="button" @click="executeDelete()" class="flex-1 py-3 rounded-full bg-[#C1121F] text-white text-[13px] font-bold hover:bg-[#9D0208] transition-colors shadow-md">Xoá</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            const CSRF = '{{ csrf_token() }}';
            const blankCoupon = () => ({ id: null, code: '', description: '', discount_type: 'percent', discount_value: '', max_discount: '', min_order_amount: 0, usage_limit: '', used_count: 0, start_date: '', end_date: '', status: 'active' });
            const blankPromo = () => ({ id: null, name: '', discount_percent: 10, start_date: '', end_date: '', status: 'active', product_ids: [] });
            const nullable = v => (v === '' || v === undefined) ? null : v;

            Alpine.data('promoManager', (initialCoupons = [], initialPromos = [], initialProducts = []) => ({
                tab: 'coupons', coupons: initialCoupons, promos: initialPromos, products: initialProducts,
                showCoupon: false, showPromo: false, showDelete: false, saving: false, errors: [],
                couponForm: blankCoupon(), promoForm: blankPromo(), productSearch: '',
                deleteKind: 'coupon', deleteTarget: null,
                toast: { show: false, message: '', type: 'ok' },

                notify(message, type = 'ok') { this.toast = { show: true, message, type }; setTimeout(() => this.toast.show = false, 4500); },

                stateLabel(s) { return { running: 'Đang chạy', upcoming: 'Sắp diễn ra', expired: 'Đã hết hạn', exhausted: 'Hết lượt', paused: 'Tạm dừng' }[s] || s; },
                stateClass(s) {
                    return { running: 'bg-emerald-100 text-emerald-700', upcoming: 'bg-blue-100 text-blue-700', expired: 'bg-slate-100 text-slate-500', exhausted: 'bg-amber-100 text-amber-700', paused: 'bg-slate-100 text-slate-500' }[s] || 'bg-slate-100 text-slate-500';
                },

                async request(method, url, body) {
                    const res = await fetch(url, {
                        method,
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF },
                        body: body ? JSON.stringify(body) : undefined,
                    });
                    const data = await res.json().catch(() => ({}));
                    return { ok: res.ok && data.success !== false, data };
                },
                errorsOf(data) { return data.errors ? Object.values(data.errors).flat() : [data.message || 'Có lỗi xảy ra, vui lòng thử lại.']; },

                // ---------- mã giảm giá
                openCoupon(c = null) { this.couponForm = c ? { ...blankCoupon(), ...c, max_discount: c.max_discount ?? '', usage_limit: c.usage_limit ?? '', start_date: c.start_date || '', end_date: c.end_date || '' } : blankCoupon(); this.errors = []; this.showCoupon = true; },
                async saveCoupon() {
                    const f = this.couponForm;
                    const body = {
                        code: String(f.code || '').toUpperCase().trim(), description: nullable(f.description), discount_type: f.discount_type,
                        discount_value: nullable(f.discount_value), max_discount: f.discount_type === 'percent' ? nullable(f.max_discount) : null,
                        min_order_amount: nullable(f.min_order_amount) ?? 0, usage_limit: nullable(f.usage_limit),
                        start_date: nullable(f.start_date), end_date: nullable(f.end_date), status: f.status,
                    };
                    this.saving = true; this.errors = [];
                    try {
                        const { ok, data } = await this.request(f.id ? 'PUT' : 'POST', f.id ? '/admin/coupons/' + f.id : '/admin/coupons', body);
                        if (!ok) { this.errors = this.errorsOf(data); return; }
                        const idx = this.coupons.findIndex(c => c.id === data.coupon.id);
                        if (idx >= 0) this.coupons.splice(idx, 1, data.coupon); else this.coupons.unshift(data.coupon);
                        this.showCoupon = false; this.notify(data.message);
                    } catch (e) { this.errors = ['Lỗi kết nối máy chủ, vui lòng thử lại.']; } finally { this.saving = false; }
                },

                // ---------- giảm giá % theo sản phẩm
                openPromo(p = null) { this.promoForm = p ? { ...blankPromo(), ...JSON.parse(JSON.stringify(p)), start_date: p.start_date || '', end_date: p.end_date || '' } : blankPromo(); this.productSearch = ''; this.errors = []; this.showPromo = true; },
                filteredProducts() {
                    const q = this.productSearch.trim().toLowerCase();
                    return this.products.filter(p => !q || p.name.toLowerCase().includes(q) || String(p.sku).toLowerCase().includes(q));
                },
                otherPromoName(p) {
                    if (!p.promotion_id || p.promotion_id === this.promoForm.id) return '';
                    const other = this.promos.find(x => x.id === p.promotion_id);
                    return other ? other.name : '';
                },
                async savePromo() {
                    const f = this.promoForm;
                    const body = { name: f.name, discount_percent: nullable(f.discount_percent), start_date: nullable(f.start_date), end_date: nullable(f.end_date), status: f.status, product_ids: f.product_ids };
                    this.saving = true; this.errors = [];
                    try {
                        const { ok, data } = await this.request(f.id ? 'PUT' : 'POST', f.id ? '/admin/promotions/' + f.id : '/admin/promotions', body);
                        if (!ok) { this.errors = this.errorsOf(data); return; }
                        const idx = this.promos.findIndex(p => p.id === data.promotion.id);
                        if (idx >= 0) this.promos.splice(idx, 1, data.promotion); else this.promos.unshift(data.promotion);
                        // đồng bộ lại chương trình của từng sản phẩm để danh sách chọn luôn đúng
                        this.products.forEach(p => {
                            if (data.promotion.product_ids.includes(p.id)) p.promotion_id = data.promotion.id;
                            else if (p.promotion_id === data.promotion.id) p.promotion_id = null;
                        });
                        this.promos.forEach(x => { if (x.id !== data.promotion.id) x.product_count = this.products.filter(p => p.promotion_id === x.id).length; });
                        this.showPromo = false; this.notify(data.message);
                    } catch (e) { this.errors = ['Lỗi kết nối máy chủ, vui lòng thử lại.']; } finally { this.saving = false; }
                },

                // ---------- xoá
                askDelete(kind, target) { this.deleteKind = kind; this.deleteTarget = target; this.showDelete = true; },
                async executeDelete() {
                    const kind = this.deleteKind, t = this.deleteTarget;
                    try {
                        const { ok, data } = await this.request('DELETE', (kind === 'coupon' ? '/admin/coupons/' : '/admin/promotions/') + t.id);
                        if (!ok) { this.notify(data.message || 'Không thể xoá.', 'error'); return; }
                        if (kind === 'coupon') this.coupons = this.coupons.filter(c => c.id !== t.id);
                        else { this.promos = this.promos.filter(p => p.id !== t.id); this.products.forEach(p => { if (p.promotion_id === t.id) p.promotion_id = null; }); }
                        this.notify(data.message);
                    } catch (e) { this.notify('Lỗi kết nối máy chủ.', 'error'); } finally { this.showDelete = false; }
                },
            }));
        });
    </script>
</x-admin.layout>
