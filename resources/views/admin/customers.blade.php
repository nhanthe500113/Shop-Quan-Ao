<x-admin.layout>
    <div class="flex flex-col h-full gap-3" x-data="customerManager(@js($customerData))" x-cloak>

        {{-- HEADER --}}
        <div class="flex items-center justify-between shrink-0">
            <div>
                <h1 class="text-xl font-black text-slate-900 tracking-tight">Quản Lý Khách Hàng</h1>
                <p class="text-[11px] font-bold text-slate-400 mt-0.5">
                    {{ $summary['total'] }} khách hàng · {{ $summary['buyers'] }} khách đã mua hàng · Doanh thu từ khách: <span class="text-[#C1121F]">{{ $summary['revenue'] }}</span>
                </p>
            </div>
            <button type="button" @click="exportCSV()" class="flex items-center gap-2 bg-white border border-slate-200 text-slate-700 font-bold text-[12px] px-4 py-2 rounded-full hover:bg-slate-50 transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                Xuất CSV
            </button>
        </div>

        {{-- LỌC --}}
        <div class="bg-white rounded-[20px] p-3 shadow-sm border border-slate-100 flex items-center gap-2.5 shrink-0">
            <div class="relative w-[300px] shrink-0">
                <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                <input type="text" x-model="searchQuery" placeholder="Tìm theo tên, email, số điện thoại..." class="w-full bg-slate-50 border border-slate-100 text-[12px] font-bold text-slate-800 rounded-full pl-9 pr-4 py-2 outline-none focus:border-[#C1121F]/40 focus:bg-white transition-colors">
            </div>
            <select x-model="buyerFilter" class="text-[11px] font-bold bg-slate-50 border border-slate-100 rounded-full px-3 py-2 outline-none text-slate-700 cursor-pointer">
                <option value="all">Tất cả khách hàng</option>
                <option value="buyers">Đã từng mua hàng</option>
                <option value="none">Chưa mua lần nào</option>
            </select>
            <select x-model="sortBy" class="text-[11px] font-bold bg-slate-50 border border-slate-100 rounded-full px-3 py-2 outline-none text-[#C1121F] cursor-pointer">
                <option value="newest">Sắp xếp: Mới đăng ký</option>
                <option value="spent">Chi tiêu nhiều nhất</option>
                <option value="orders">Nhiều đơn nhất</option>
                <option value="name">Tên A → Z</option>
            </select>
            <span class="ml-auto text-[11px] font-bold text-slate-400" x-text="filteredCustomers().length + ' kết quả'"></span>
        </div>

        <div class="flex-1 min-h-0 flex gap-4">
            {{-- DANH SÁCH --}}
            <div class="flex-1 min-w-0 bg-white rounded-[24px] shadow-sm border border-slate-100 flex flex-col overflow-hidden">
                <div class="flex-1 overflow-y-scroll hide-scroll relative">
                    <table class="w-full text-left border-collapse table-fixed min-w-[520px]">
                        <thead class="sticky top-0 bg-white/95 backdrop-blur-sm border-b border-slate-100 z-10 shadow-sm">
                            <tr class="text-[11px] font-black text-slate-400 uppercase tracking-wider">
                                <th class="px-4 py-3.5 w-[36%]">Khách hàng</th>
                                <th class="px-4 py-3.5 w-[20%]">Điện thoại</th>
                                <th class="px-4 py-3.5 w-[12%] text-center">Số đơn</th>
                                <th class="px-4 py-3.5 w-[20%]">Đã chi tiêu</th>
                                <th class="px-4 py-3.5 w-[12%]">Đăng ký</th>
                            </tr>
                        </thead>
                        <tbody class="text-[13px] divide-y divide-slate-50">
                            <template x-for="c in filteredCustomers()" :key="c.id">
                                <tr @click="selected = c" class="cursor-pointer transition-colors" :class="selected && selected.id === c.id ? 'bg-red-50/40' : 'hover:bg-slate-50/60'">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="w-9 h-9 rounded-full bg-slate-100 text-slate-600 font-black text-[11px] flex items-center justify-center shrink-0" x-text="initials(c.name)"></div>
                                            <div class="min-w-0">
                                                <div class="font-black text-slate-900 truncate" x-text="c.name"></div>
                                                <div class="text-[10px] font-bold text-slate-400 truncate" x-text="c.email"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 font-bold text-slate-600 truncate" x-text="c.phone"></td>
                                    <td class="px-4 py-3 text-center font-black text-slate-800" x-text="c.totalOrders"></td>
                                    <td class="px-4 py-3 font-black" :class="c.spentRaw > 0 ? 'text-[#C1121F]' : 'text-slate-400'" x-text="c.totalSpent"></td>
                                    <td class="px-4 py-3 text-[11px] font-bold text-slate-400" x-text="c.registeredAt"></td>
                                </tr>
                            </template>
                            <tr x-show="filteredCustomers().length === 0" style="display: none;">
                                <td colspan="5" class="px-4 py-12 text-center text-[13px] font-bold text-slate-400">Không tìm thấy khách hàng nào.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- CHI TIẾT --}}
            <div class="w-[340px] shrink-0 bg-white rounded-[24px] shadow-sm border border-slate-100 flex flex-col overflow-hidden">
                <template x-if="selected">
                    <div class="flex flex-col flex-1 min-h-0">
                        <div class="p-5 border-b border-slate-50 shrink-0 text-center">
                            <div class="w-14 h-14 rounded-full bg-[#C1121F]/10 text-[#C1121F] font-black text-lg flex items-center justify-center mx-auto mb-2" x-text="initials(selected.name)"></div>
                            <h3 class="text-[16px] font-black text-slate-900 tracking-tight" x-text="selected.name"></h3>
                            <p class="text-[11px] font-bold text-slate-400" x-text="selected.email"></p>
                            <span class="inline-block mt-1.5 text-[9px] font-black uppercase tracking-wide px-2 py-0.5 rounded bg-slate-100 text-slate-500" x-text="'Đăng nhập: ' + selected.loginType"></span>
                        </div>

                        <div class="flex-1 min-h-0 overflow-y-auto hide-scroll p-4 flex flex-col gap-4">
                            <div class="grid grid-cols-2 gap-2.5">
                                <div class="bg-slate-50/70 rounded-xl p-3 border border-slate-100 text-center">
                                    <div class="text-[18px] font-black text-slate-900" x-text="selected.totalOrders"></div>
                                    <div class="text-[10px] font-black uppercase tracking-wide text-slate-400">Đơn đã đặt</div>
                                </div>
                                <div class="bg-slate-50/70 rounded-xl p-3 border border-slate-100 text-center">
                                    <div class="text-[14px] font-black text-[#C1121F] mt-1" x-text="selected.totalSpent"></div>
                                    <div class="text-[10px] font-black uppercase tracking-wide text-slate-400 mt-1">Đã chi tiêu</div>
                                </div>
                            </div>

                            <div class="bg-slate-50/70 rounded-xl p-3 border border-slate-100 text-[12px] font-bold text-slate-700 flex flex-col gap-1.5">
                                <div class="flex gap-2"><span class="text-slate-400 w-20 shrink-0">Điện thoại</span><span x-text="selected.phone"></span></div>
                                <div class="flex gap-2"><span class="text-slate-400 w-20 shrink-0">Địa chỉ</span><span class="leading-relaxed" x-text="selected.address"></span></div>
                                <div class="flex gap-2"><span class="text-slate-400 w-20 shrink-0">Đăng ký</span><span x-text="selected.registeredAt"></span></div>
                                <div class="flex gap-2"><span class="text-slate-400 w-20 shrink-0">Mua gần nhất</span><span x-text="selected.lastOrder || 'Chưa có'"></span></div>
                            </div>

                            <div>
                                <h4 class="text-[10px] font-black uppercase tracking-wider text-slate-400 mb-2">Đơn hàng gần đây</h4>
                                <div class="flex flex-col gap-2">
                                    <template x-for="o in selected.recentOrders" :key="o.code">
                                        <a :href="'/admin/orders?search=' + encodeURIComponent(o.code)" class="flex items-center justify-between p-2.5 rounded-xl border border-slate-100 hover:bg-slate-50 transition-colors">
                                            <div>
                                                <div class="text-[12px] font-black text-slate-900" x-text="o.code"></div>
                                                <div class="text-[10px] font-bold text-slate-400" x-text="o.date"></div>
                                            </div>
                                            <div class="text-right">
                                                <div class="text-[12px] font-black text-slate-700" x-text="o.total"></div>
                                                <div class="text-[9px] font-black uppercase tracking-wide" :class="{'text-emerald-600': o.status === 'completed', 'text-slate-400': o.status === 'cancelled', 'text-amber-600': o.status === 'pending', 'text-blue-600': o.status === 'shipping' || o.status === 'confirmed'}" x-text="o.statusLabel"></div>
                                            </div>
                                        </a>
                                    </template>
                                    <div x-show="selected.recentOrders.length === 0" style="display: none;" class="text-center text-[11px] font-bold text-slate-400 py-4">Khách hàng này chưa có đơn hàng nào.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
                <template x-if="!selected">
                    <div class="flex flex-col items-center justify-center flex-1 opacity-50 p-6 text-center"><span class="text-[12px] font-bold text-slate-500">Chọn một khách hàng để xem chi tiết</span></div>
                </template>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('customerManager', (initialCustomers = []) => ({
                customers: initialCustomers,
                searchQuery: '', buyerFilter: 'all', sortBy: 'newest', selected: null,

                init() { this.selected = this.customers.length ? this.customers[0] : null; },

                initials(name) {
                    const parts = String(name || '?').trim().split(/\s+/);
                    return ((parts[0]?.[0] || '') + (parts.length > 1 ? parts[parts.length - 1][0] : '')).toUpperCase();
                },

                filteredCustomers() {
                    const q = this.searchQuery.trim().toLowerCase();
                    let list = this.customers.filter(c => {
                        if (this.buyerFilter === 'buyers' && c.totalOrders === 0) return false;
                        if (this.buyerFilter === 'none' && c.totalOrders > 0) return false;
                        if (!q) return true;
                        return c.name.toLowerCase().includes(q) || c.email.toLowerCase().includes(q) || String(c.phone).includes(q);
                    });
                    const sorters = {
                        newest: (a, b) => b.id - a.id,
                        spent: (a, b) => b.spentRaw - a.spentRaw,
                        orders: (a, b) => b.totalOrders - a.totalOrders,
                        name: (a, b) => a.name.localeCompare(b.name, 'vi'),
                    };
                    return list.sort(sorters[this.sortBy] || sorters.newest);
                },

                exportCSV() {
                    const esc = v => '"' + String(v ?? '').replace(/"/g, '""') + '"';
                    const rows = [['ID', 'Họ tên', 'Email', 'Điện thoại', 'Địa chỉ', 'Số đơn', 'Đã chi tiêu (đ)', 'Ngày đăng ký', 'Mua gần nhất']];
                    this.filteredCustomers().forEach(c => rows.push([c.id, c.name, c.email, c.phone, c.address, c.totalOrders, c.spentRaw, c.registeredAt, c.lastOrder || '']));
                    const csv = '\uFEFF' + rows.map(r => r.map(esc).join(',')).join('\r\n');
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' }));
                    a.download = 'khach-hang-' + new Date().toISOString().slice(0, 10) + '.csv';
                    a.click();
                    URL.revokeObjectURL(a.href);
                },
            }));
        });
    </script>
</x-admin.layout>
