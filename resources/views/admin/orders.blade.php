<x-admin.layout>
    <div class="flex flex-col h-full gap-3" x-data="orderManager(@js($orderData), @js($counts))" x-cloak>

        {{-- HEADER --}}
        <div class="flex items-center justify-between shrink-0">
            <h1 class="text-xl font-black text-slate-900 tracking-tight">Quản Lý Đơn Hàng</h1>
            <button type="button" @click="exportCSV()" class="flex items-center gap-2 bg-white border border-slate-200 text-slate-700 font-bold text-[12px] px-4 py-2 rounded-full hover:bg-slate-50 transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                Xuất CSV
            </button>
        </div>

        {{-- BỘ LỌC + TÌM KIẾM + THAO TÁC HÀNG LOẠT --}}
        <div class="bg-white rounded-[20px] p-3 shadow-sm border border-slate-100 flex items-center gap-3 shrink-0 min-h-[56px]">
            <div x-show="selectedIds.length === 0" class="flex items-center gap-2 w-full overflow-x-auto hide-scroll">
                <template x-for="tab in tabs" :key="tab.key">
                    <button type="button" @click="filter = tab.key"
                            class="shrink-0 px-3.5 py-1.5 rounded-full text-[12px] font-bold transition-colors border"
                            :class="filter === tab.key ? 'bg-[#C1121F] text-white border-[#C1121F] shadow-sm' : 'bg-slate-50 text-slate-600 border-slate-100 hover:bg-slate-100'">
                        <span x-text="tab.label"></span>
                        <span class="ml-1 opacity-80" x-text="'(' + (counts[tab.key] ?? 0) + ')'"></span>
                    </button>
                </template>
                <div class="relative w-[240px] shrink-0 ml-auto">
                    <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <input type="text" x-model="searchQuery" placeholder="Mã đơn, tên, SĐT..." class="w-full bg-slate-50 border border-slate-100 text-[12px] font-bold text-slate-800 rounded-full pl-9 pr-4 py-2 outline-none focus:border-[#C1121F]/40 focus:bg-white transition-colors">
                </div>
            </div>

            <form x-show="selectedIds.length > 0" style="display: none;" method="POST" action="{{ route('admin.orders.bulkUpdate') }}" class="flex items-center gap-3 w-full">
                @csrf
                <input type="hidden" name="order_ids" :value="selectedIds.join(',')">
                <input type="hidden" name="status" x-ref="bulkStatus">
                <div class="text-[12px] font-black text-[#C1121F] bg-red-50 px-3 py-1.5 rounded-full border border-red-100" x-text="'Đã chọn ' + selectedIds.length + ' đơn'"></div>
                <button type="submit" @click="setBulk('confirmed', $event)" class="px-4 py-1.5 rounded-full bg-indigo-600 text-white text-[11px] font-bold hover:bg-indigo-700 transition-colors shadow-sm">Xác nhận đơn</button>
                <button type="submit" @click="setBulk('shipping', $event)" class="px-4 py-1.5 rounded-full bg-blue-600 text-white text-[11px] font-bold hover:bg-blue-700 transition-colors shadow-sm">Duyệt &amp; Giao hàng</button>
                <button type="submit" @click="setBulk('cancelled', $event)" class="px-4 py-1.5 rounded-full bg-slate-900 text-white text-[11px] font-bold hover:bg-black transition-colors shadow-sm">Huỷ đơn</button>
                <button type="button" @click="selectedIds = []" class="ml-auto text-[11px] font-bold text-slate-500 hover:text-slate-800">Bỏ chọn</button>
            </form>
        </div>

        {{-- 2 CỘT: DANH SÁCH | CHI TIẾT --}}
        <div class="flex-1 min-h-0 flex gap-4">

            {{-- DANH SÁCH --}}
            <div class="flex-1 min-w-0 bg-white rounded-[24px] shadow-sm border border-slate-100 flex flex-col overflow-hidden">
                <div class="flex-1 overflow-y-scroll hide-scroll relative">
                    <table class="w-full text-left border-collapse table-fixed min-w-[560px]">
                        <thead class="sticky top-0 bg-white/95 backdrop-blur-sm border-b border-slate-100 z-10 shadow-sm">
                            <tr class="text-[11px] font-black text-slate-400 uppercase tracking-wider">
                                <th class="px-3 py-3.5 w-12 text-center"><input type="checkbox" :checked="allSelected()" @change="toggleAll($event.target.checked)" class="w-4 h-4 rounded border-slate-300 text-[#C1121F] focus:ring-[#C1121F] cursor-pointer"></th>
                                <th class="px-3 py-3.5 w-[16%]">Mã đơn</th>
                                <th class="px-3 py-3.5 w-[26%]">Khách hàng</th>
                                <th class="px-3 py-3.5 w-[18%]">Thanh toán</th>
                                <th class="px-3 py-3.5 w-[16%]">Tổng tiền</th>
                                <th class="px-3 py-3.5 w-[24%] text-center">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody class="text-[13px] divide-y divide-slate-50">
                            <template x-for="order in filteredOrders()" :key="order.id">
                                <tr @click="selectedOrder = order" class="cursor-pointer transition-colors" :class="selectedOrder && selectedOrder.id === order.id ? 'bg-red-50/40' : 'hover:bg-slate-50/60'">
                                    <td class="px-3 py-3 text-center" @click.stop><input type="checkbox" :value="order.id" x-model.number="selectedIds" class="w-4 h-4 rounded border-slate-300 text-[#C1121F] focus:ring-[#C1121F] cursor-pointer"></td>
                                    <td class="px-3 py-3">
                                        <div class="font-black text-slate-900" x-text="order.code"></div>
                                        <div class="text-[10px] font-bold text-slate-400" x-text="order.date"></div>
                                    </td>
                                    <td class="px-3 py-3 min-w-0">
                                        <div class="font-bold text-slate-800 truncate" x-text="order.customerName"></div>
                                        <div class="text-[10px] font-bold text-slate-400" x-text="order.customerPhone"></div>
                                    </td>
                                    <td class="px-3 py-3">
                                        <div class="text-[11px] font-bold text-slate-600 truncate" x-text="shortMethod(order.paymentMethodCode)"></div>
                                        <span class="inline-block mt-0.5 text-[9px] font-black uppercase tracking-wide px-1.5 py-0.5 rounded"
                                              :class="{'bg-emerald-50 text-emerald-600': order.paymentStatus === 'paid', 'bg-amber-50 text-amber-600': order.paymentStatus === 'pending', 'bg-red-50 text-[#C1121F]': order.paymentStatus === 'failed'}"
                                              x-text="order.paymentStatusLabel"></span>
                                    </td>
                                    <td class="px-3 py-3 font-black text-[#C1121F]" x-text="order.total"></td>
                                    <td class="px-3 py-3 text-center">
                                        <span class="inline-block text-[10px] font-black px-2.5 py-1 rounded-full" :class="statusClass(order.status)" x-text="statusText(order.status)"></span>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="filteredOrders().length === 0" style="display: none;">
                                <td colspan="6" class="px-4 py-12 text-center text-[13px] font-bold text-slate-400">Không có đơn hàng nào phù hợp.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- CHI TIẾT ĐƠN --}}
            <div class="w-[360px] shrink-0 bg-white rounded-[24px] shadow-sm border border-slate-100 flex flex-col overflow-hidden">
                <template x-if="selectedOrder">
                    <div class="flex flex-col flex-1 min-h-0">
                        <div class="p-4 border-b border-slate-50 shrink-0 flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-[16px] font-black text-slate-900 tracking-tight" x-text="selectedOrder.code"></h3>
                                <p class="text-[11px] font-bold text-slate-400" x-text="selectedOrder.date"></p>
                            </div>
                            <span class="text-[10px] font-black px-2.5 py-1 rounded-full" :class="statusClass(selectedOrder.status)" x-text="statusText(selectedOrder.status)"></span>
                        </div>

                        <div class="flex-1 min-h-0 overflow-y-auto hide-scroll p-4 flex flex-col gap-4">
                            {{-- Người nhận --}}
                            <div>
                                <h4 class="text-[10px] font-black uppercase tracking-wider text-slate-400 mb-2">Người nhận</h4>
                                <div class="bg-slate-50/70 rounded-xl p-3 border border-slate-100 text-[12px] font-bold text-slate-700 flex flex-col gap-1">
                                    <div class="text-slate-900 font-black" x-text="selectedOrder.customerName"></div>
                                    <div x-text="selectedOrder.customerPhone"></div>
                                    <div class="leading-relaxed" x-text="selectedOrder.address"></div>
                                    <div x-show="selectedOrder.note" class="mt-1 text-amber-700 bg-amber-50 rounded-lg px-2 py-1" x-text="'Ghi chú: ' + selectedOrder.note"></div>
                                </div>
                            </div>

                            {{-- Thanh toán --}}
                            <div>
                                <h4 class="text-[10px] font-black uppercase tracking-wider text-slate-400 mb-2">Thanh toán</h4>
                                <div class="bg-slate-50/70 rounded-xl p-3 border border-slate-100 text-[12px] font-bold text-slate-700 flex flex-col gap-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span x-text="selectedOrder.paymentMethod"></span>
                                        <span class="text-[9px] font-black uppercase px-1.5 py-0.5 rounded"
                                              :class="{'bg-emerald-50 text-emerald-600': selectedOrder.paymentStatus === 'paid', 'bg-amber-50 text-amber-600': selectedOrder.paymentStatus === 'pending', 'bg-red-50 text-[#C1121F]': selectedOrder.paymentStatus === 'failed'}"
                                              x-text="selectedOrder.paymentStatusLabel"></span>
                                    </div>
                                    <div x-show="selectedOrder.transactionCode" class="text-[10px] text-slate-400 break-all" x-text="'Mã GD: ' + selectedOrder.transactionCode"></div>

                                    <form x-show="canConfirmPayment(selectedOrder)" style="display: none;" method="POST" action="{{ route('admin.orders.confirmPayment') }}" class="mt-1">
                                        @csrf
                                        <input type="hidden" name="order_id" :value="selectedOrder.id">
                                        <button type="submit" class="w-full py-2 rounded-lg bg-emerald-500 text-white text-[11px] font-bold hover:bg-emerald-600 transition-colors">Xác nhận đã nhận tiền</button>
                                    </form>
                                </div>
                            </div>

                            {{-- Sản phẩm --}}
                            <div>
                                <h4 class="text-[10px] font-black uppercase tracking-wider text-slate-400 mb-2">Sản phẩm</h4>
                                <div class="flex flex-col gap-2">
                                    <template x-for="(item, i) in selectedOrder.items" :key="i">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-11 h-11 rounded-[10px] bg-slate-50 border border-slate-100 overflow-hidden shrink-0"><img :src="item.img" class="w-full h-full object-cover" alt=""></div>
                                            <div class="flex-1 min-w-0">
                                                <div class="text-[12px] font-black text-slate-900 truncate" x-text="item.name"></div>
                                                <div class="text-[10px] font-bold text-slate-400" x-text="item.variant + ' · x' + item.qty"></div>
                                            </div>
                                            <div class="text-[12px] font-black text-slate-700" x-text="item.price"></div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            {{-- Tổng tiền --}}
                            <div class="bg-slate-50/70 rounded-xl p-3 border border-slate-100 text-[12px] font-bold text-slate-600 flex flex-col gap-1.5">
                                <div class="flex justify-between"><span>Tạm tính</span><span x-text="selectedOrder.subtotal"></span></div>
                                <div class="flex justify-between"><span>Phí vận chuyển</span><span x-text="selectedOrder.shippingFee"></span></div>
                                <div class="flex justify-between text-emerald-600" x-show="selectedOrder.discount"><span x-text="'Giảm giá' + (selectedOrder.couponCode ? ' (' + selectedOrder.couponCode + ')' : '')"></span><span x-text="selectedOrder.discount"></span></div>
                                <div class="flex justify-between pt-2 mt-1 border-t border-slate-200 text-[14px] font-black text-slate-900"><span>Tổng cộng</span><span class="text-[#C1121F]" x-text="selectedOrder.total"></span></div>
                            </div>

                            {{-- Lịch sử --}}
                            <div x-show="selectedOrder.history.length > 0">
                                <h4 class="text-[10px] font-black uppercase tracking-wider text-slate-400 mb-2">Lịch sử đơn hàng</h4>
                                <div class="flex flex-col gap-2 border-l-2 border-slate-100 pl-3">
                                    <template x-for="(h, i) in selectedOrder.history" :key="i">
                                        <div>
                                            <div class="text-[11px] font-black text-slate-800" x-text="h.label"></div>
                                            <div class="text-[10px] font-bold text-slate-400" x-text="h.time + (h.note ? ' · ' + h.note : '')"></div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        {{-- THAO TÁC --}}
                        <div class="p-4 border-t border-slate-100 shrink-0 flex flex-col gap-2">
                            <p x-show="blockedByPayment(selectedOrder)" class="text-[10px] font-bold text-amber-700 bg-amber-50 rounded-lg px-2.5 py-1.5">Đơn trả trước chưa được xác nhận thanh toán nên chưa thể giao hàng.</p>

                            <form x-ref="statusForm" method="POST" action="{{ route('admin.orders.updateStatus') }}" class="flex flex-col gap-2">
                                @csrf
                                <input type="hidden" name="order_id" :value="selectedOrder.id">
                                <input type="hidden" name="status" x-ref="statusInput">

                                <div class="flex gap-2" x-show="selectedOrder.status === 'pending'">
                                    <button type="button" @click="submitStatus('confirmed')" class="flex-1 py-2.5 rounded-full bg-indigo-600 text-white text-[12px] font-bold hover:bg-indigo-700 transition-colors">Xác nhận đơn</button>
                                    <button type="button" @click="submitStatus('shipping')" :disabled="blockedByPayment(selectedOrder)" class="flex-1 py-2.5 rounded-full bg-blue-600 text-white text-[12px] font-bold hover:bg-blue-700 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">Duyệt &amp; Giao</button>
                                </div>
                                <button type="button" x-show="selectedOrder.status === 'confirmed'" @click="submitStatus('shipping')" :disabled="blockedByPayment(selectedOrder)" class="w-full py-2.5 rounded-full bg-blue-600 text-white text-[12px] font-bold hover:bg-blue-700 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">Giao hàng</button>
                                <button type="button" x-show="selectedOrder.status === 'shipping'" @click="submitStatus('completed')" class="w-full py-2.5 rounded-full bg-emerald-500 text-white text-[12px] font-bold hover:bg-emerald-600 transition-colors">Hoàn thành đơn hàng</button>
                                <button type="button" x-show="['pending', 'confirmed', 'shipping'].includes(selectedOrder.status)" @click="cancelSelected()" class="w-full py-2 rounded-full bg-red-50 text-[#C1121F] text-[12px] font-bold hover:bg-red-100 transition-colors">Huỷ đơn hàng</button>
                            </form>

                            <button type="button" @click="printInvoice(selectedOrder)" class="w-full py-2.5 rounded-full bg-slate-900 text-white text-[12px] font-bold hover:bg-black transition-colors">In hoá đơn</button>
                        </div>
                    </div>
                </template>
                <template x-if="!selectedOrder">
                    <div class="flex flex-col items-center justify-center flex-1 opacity-50 p-6 text-center">
                        <span class="text-[12px] font-bold text-slate-500">Chọn một đơn hàng để xem chi tiết</span>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('orderManager', (initialOrders = [], initialCounts = {}) => ({
                orders: initialOrders,
                counts: initialCounts,
                filter: 'all',
                searchQuery: new URLSearchParams(window.location.search).get('search') || '',
                selectedIds: [],
                selectedOrder: null,
                tabs: [
                    { key: 'all', label: 'Tất cả' },
                    { key: 'pending', label: 'Chờ xác nhận' },
                    { key: 'confirmed', label: 'Đã xác nhận' },
                    { key: 'shipping', label: 'Đang giao' },
                    { key: 'completed', label: 'Hoàn thành' },
                    { key: 'cancelled', label: 'Đã huỷ' },
                ],

                init() {
                    const list = this.filteredOrders();
                    this.selectedOrder = list.length ? list[0] : (this.orders[0] || null);
                },

                filteredOrders() {
                    const q = this.searchQuery.trim().toLowerCase();
                    return this.orders.filter(o => {
                        if (this.filter !== 'all' && o.status !== this.filter) return false;
                        if (!q) return true;
                        return o.code.toLowerCase().includes(q)
                            || o.customerName.toLowerCase().includes(q)
                            || String(o.customerPhone).includes(q);
                    });
                },

                allSelected() {
                    const list = this.filteredOrders();
                    return list.length > 0 && list.every(o => this.selectedIds.includes(o.id));
                },
                toggleAll(checked) {
                    this.selectedIds = checked ? this.filteredOrders().map(o => o.id) : [];
                },

                statusText(s) {
                    return { pending: 'Chờ xác nhận', confirmed: 'Đã xác nhận', shipping: 'Đang giao hàng', completed: 'Hoàn thành', cancelled: 'Đã huỷ' }[s] || s;
                },
                statusClass(s) {
                    return {
                        pending: 'bg-[#FFB703] text-slate-900',
                        confirmed: 'bg-indigo-100 text-indigo-700',
                        shipping: 'bg-blue-100 text-blue-700',
                        completed: 'bg-emerald-100 text-emerald-700',
                        cancelled: 'bg-slate-100 text-slate-500',
                    }[s] || 'bg-slate-100 text-slate-500';
                },
                shortMethod(code) {
                    return { COD: 'COD', BANKING: 'Chuyển khoản', ZALOPAY: 'ZaloPay', MOMO: 'MoMo' }[code] || code;
                },

                // Đơn trả trước (không phải COD) mà chưa thanh toán thì chưa được giao
                blockedByPayment(o) {
                    return !!o && o.paymentMethodCode !== 'COD' && o.paymentStatus !== 'paid';
                },
                canConfirmPayment(o) {
                    return !!o && o.paymentStatus === 'pending' && o.status !== 'cancelled' && o.status !== 'completed';
                },

                setBulk(status, event) {
                    if (status === 'cancelled' && !confirm('Huỷ các đơn đã chọn? Hàng sẽ được hoàn lại kho.')) {
                        event.preventDefault();
                        return;
                    }
                    this.$refs.bulkStatus.value = status;
                },
                cancelSelected() {
                    if (confirm('Huỷ đơn ' + this.selectedOrder.code + '? Hàng sẽ được hoàn lại kho.')) {
                        this.submitStatus('cancelled');
                    }
                },
                submitStatus(status) {
                    this.$refs.statusInput.value = status;
                    this.$refs.statusForm.submit();
                },

                exportCSV() {
                    const esc = v => '"' + String(v ?? '').replace(/"/g, '""') + '"';
                    const rows = [['Mã đơn', 'Ngày', 'Khách hàng', 'SĐT', 'Thanh toán', 'Trạng thái thanh toán', 'Tổng tiền', 'Trạng thái đơn']];
                    this.filteredOrders().forEach(o => rows.push([o.code, o.date, o.customerName, o.customerPhone, o.paymentMethod, o.paymentStatusLabel, o.totalRaw, this.statusText(o.status)]));
                    const csv = '\uFEFF' + rows.map(r => r.map(esc).join(',')).join('\r\n');
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' }));
                    a.download = 'don-hang-' + new Date().toISOString().slice(0, 10) + '.csv';
                    a.click();
                    URL.revokeObjectURL(a.href);
                },

                // Mọi dữ liệu chèn vào hoá đơn đều được escape (tên/địa chỉ do khách nhập)
                printInvoice(o) {
                    if (!o) return;
                    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
                    const rows = o.items.map(i => `<tr><td>${esc(i.name)}<br><small>${esc(i.variant)}</small></td><td style="text-align:center">${esc(i.qty)}</td><td style="text-align:right">${esc(i.price)}</td></tr>`).join('');
                    const html = `<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><title>Hoá đơn ${esc(o.code)}</title>
                        <style>body{font-family:Arial,sans-serif;padding:32px;color:#0f172a}h1{margin:0 0 4px}table{width:100%;border-collapse:collapse;margin-top:16px}
                        th,td{padding:8px;border-bottom:1px solid #e2e8f0;text-align:left;font-size:13px}.sum td{border:0;padding:3px 8px}.total td{font-weight:bold;font-size:15px;border-top:2px solid #0f172a}</style></head>
                        <body><h1>RedCherry</h1><div>HOÁ ĐƠN ${esc(o.code)} — ${esc(o.date)}</div><hr>
                        <p><b>Người nhận:</b> ${esc(o.customerName)} — ${esc(o.customerPhone)}<br><b>Địa chỉ:</b> ${esc(o.address)}<br><b>Thanh toán:</b> ${esc(o.paymentMethod)} (${esc(o.paymentStatusLabel)})</p>
                        <table><thead><tr><th>Sản phẩm</th><th style="text-align:center">SL</th><th style="text-align:right">Giá</th></tr></thead><tbody>${rows}</tbody></table>
                        <table class="sum"><tr><td>Tạm tính</td><td style="text-align:right">${esc(o.subtotal)}</td></tr>
                        <tr><td>Phí vận chuyển</td><td style="text-align:right">${esc(o.shippingFee)}</td></tr>
                        ${o.discount ? `<tr><td>Giảm giá ${o.couponCode ? '(' + esc(o.couponCode) + ')' : ''}</td><td style="text-align:right">${esc(o.discount)}</td></tr>` : ''}
                        <tr class="total"><td>Tổng cộng</td><td style="text-align:right">${esc(o.total)}</td></tr></table>
                        <p style="margin-top:32px;text-align:center;font-size:12px">Cảm ơn quý khách đã mua hàng!</p></body></html>`;
                    const w = window.open('', '_blank', 'width=800,height=900');
                    if (!w) { alert('Trình duyệt đang chặn cửa sổ in. Vui lòng cho phép pop-up.'); return; }
                    w.document.open();
                    w.document.write(html);
                    w.document.close();
                    w.focus();
                    setTimeout(() => w.print(), 300);
                },
            }));
        });
    </script>
</x-admin.layout>
