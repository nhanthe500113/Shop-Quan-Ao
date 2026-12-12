<x-storefront.layout title="Hồ sơ của tôi">
    <div class="max-w-6xl mx-auto px-4 mt-4 sm:mt-6 pb-20"
        x-data="profileData()">
       
        <nav class="flex items-center gap-1.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-4">
            <a href="/" class="hover:text-[#C1121F] transition-colors">Trang Chủ</a>
            <span>/</span>
            <span class="text-[#C1121F]" x-text="breadcrumbLabel"></span>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            
            <!-- Sidebar Menu -->
            <aside class="lg:col-span-3 flex flex-col gap-3 sticky top-24 self-start z-30">
                <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-100 flex items-center gap-3">
                    <div class="w-12 h-12 rounded-full bg-gradient-to-tr from-[#C1121F] to-[#9D0208] text-white flex items-center justify-center font-black text-lg shadow-sm shrink-0" x-text="profileName ? profileName.charAt(0).toUpperCase() : 'U'">U</div>
                    <div class="flex-1 min-w-0">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Tài khoản</p>
                        <h2 class="font-black text-sm text-slate-900 break-words leading-tight mt-0.5" x-text="profileName"></h2>
                        <p class="text-[11px] font-medium text-slate-400 truncate mt-0.5">{{ $user->email }}</p>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-2.5 shadow-sm border border-slate-100 flex flex-col gap-0.5">
                    <button @click="switchTab('profile')" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-bold transition-all w-full text-left" :class="activeMenu === 'profile' ? 'bg-red-50 text-[#C1121F]' : 'text-slate-600 hover:bg-slate-50'">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        Tài khoản của tôi
                    </button>

                    <button @click="switchTab('password')" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-bold transition-all w-full text-left" :class="activeMenu === 'password' ? 'bg-red-50 text-[#C1121F]' : 'text-slate-600 hover:bg-slate-50'">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                        Đổi mật khẩu
                    </button>

                    <button @click="switchTab('size')" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13px] font-bold transition-all w-full text-left" :class="activeMenu === 'size' ? 'bg-red-50 text-[#C1121F]' : 'text-slate-600 hover:bg-slate-50'">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6h18M3 12h18M3 18h18M7 6v3m5-3v4m5-4v3"></path></svg>
                            Tư vấn chọn size
                        </div>
                        <span class="text-[9px] font-black uppercase px-1.5 py-0.5 rounded bg-amber-100 text-amber-700">AI Fit</span>
                    </button>
                    
                    <button @click="switchTab('orders')" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13px] font-bold transition-all w-full text-left" :class="activeMenu === 'orders' ? 'bg-red-50 text-[#C1121F]' : 'text-slate-600 hover:bg-slate-50'">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                            Đơn hàng của tôi
                        </div>
                        <span class="text-[10px] font-black text-slate-400" x-text="orders.length"></span>
                    </button>

                    <button @click="switchTab('wishlist')" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-[13px] font-bold transition-all w-full text-left" :class="activeMenu === 'wishlist' ? 'bg-red-50 text-[#C1121F]' : 'text-slate-600 hover:bg-slate-50'">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                            Sản phẩm yêu thích
                        </div>
                        <span class="text-[10px] font-black text-slate-400" x-text="wishlist.length"></span>
                    </button>

                    <div class="h-px bg-slate-100 my-1 mx-2"></div>

                    <form method="POST" action="/logout" id="profile-logout-form" class="hidden">@csrf</form>
                    <button @click="if(confirm('Bạn có chắc chắn muốn đăng xuất?')) { document.getElementById('profile-logout-form').submit(); }" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-bold text-slate-400 hover:text-red-500 hover:bg-red-50 transition-all w-full text-left">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                        Đăng xuất
                    </button>
                </div>
            </aside>

            <!-- Main Content -->
            <div class="lg:col-span-9 flex flex-col gap-4">
                
                <!-- 1. TAB HỒ SƠ CÁ NHÂN -->
                <div x-show="activeMenu === 'profile'" style="display: none;" x-transition.opacity.duration.300ms class="bg-white rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-100">
                    <h1 class="text-lg font-black text-slate-900 tracking-tight mb-4 border-b border-slate-100 pb-3">Hồ sơ cá nhân</h1>
                    
                    <form @submit.prevent="saveProfile()" class="grid grid-cols-2 gap-3 sm:gap-4 max-w-2xl">
                        <div class="col-span-2 sm:col-span-1 space-y-1">
                            <label class="text-[11px] font-bold text-slate-700 ml-1">Họ và tên <span class="text-red-500">*</span></label>
                            <input type="text" x-model="profileName" required class="w-full h-10 bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 rounded-lg px-3 outline-none focus:border-[#C1121F]">
                        </div>
                        <div class="col-span-2 sm:col-span-1 space-y-1">
                            <label class="text-[11px] font-bold text-slate-700 ml-1">Số điện thoại</label>
                            <input type="tel" x-model="profilePhone" placeholder="Nhập số điện thoại nhận hàng" class="w-full h-10 bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 rounded-lg px-3 outline-none focus:border-[#C1121F]">
                        </div>
                        <div class="col-span-2 space-y-1">
                            <label class="text-[11px] font-bold text-slate-700 ml-1">Email liên hệ</label>
                            <input type="email" value="{{ $user->email }}" disabled class="w-full h-10 bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-500 rounded-lg px-3 outline-none cursor-not-allowed">
                        </div>

                        <div class="col-span-2 space-y-1">
                            <label class="text-[11px] font-bold text-slate-700 ml-1">Địa chỉ giao hàng mặc định</label>
                            <input type="text" x-model="profileAddress" placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành phố" class="w-full h-10 bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 rounded-lg px-3 outline-none focus:border-[#C1121F]">
                        </div>

                        <template x-if="profileError">
                            <div class="col-span-2 text-xs font-bold text-red-600 bg-red-50 border border-red-100 rounded-lg px-3 py-2" x-text="profileError"></div>
                        </template>
                        
                        <div class="col-span-2 pt-2">
                            <button type="submit" :disabled="isSavingProfile" class="bg-slate-900 text-white font-black text-xs px-8 py-3 rounded-xl hover:bg-black transition-colors shadow-sm disabled:opacity-60">
                                <span x-text="isSavingProfile ? 'Đang lưu...' : 'Lưu Thay Đổi'"></span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- 2. TAB ĐỔI MẬT KHẨU -->
                <div x-show="activeMenu === 'password'" style="display: none;" x-transition.opacity.duration.300ms class="bg-white rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-100">
                    <div class="border-b border-slate-100 pb-3 mb-4">
                        <h1 class="text-lg font-black text-slate-900 tracking-tight" x-text="hasPassword ? 'Đổi mật khẩu' : 'Thiết lập mật khẩu đăng nhập'"></h1>
                        <p class="text-xs font-medium text-slate-500 mt-0.5">Để bảo mật tài khoản, vui lòng sử dụng mật khẩu có tối thiểu 6 ký tự và không chia sẻ cho người khác.</p>
                    </div>

                    <form @submit.prevent="changePassword()" class="space-y-4 max-w-md">
                        <template x-if="hasPassword">
                            <div class="space-y-1">
                                <label class="text-[11px] font-bold text-slate-700 ml-1">Mật khẩu hiện tại <span class="text-red-500">*</span></label>
                                <input type="password" x-model="passwordForm.current_password" required placeholder="••••••••" class="w-full h-10 bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 rounded-lg px-3 outline-none focus:border-[#C1121F]">
                            </div>
                        </template>

                        <div class="space-y-1">
                            <label class="text-[11px] font-bold text-slate-700 ml-1">Mật khẩu mới <span class="text-red-500">*</span></label>
                            <input type="password" x-model="passwordForm.new_password" required minlength="6" placeholder="Tối thiểu 6 ký tự" class="w-full h-10 bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 rounded-lg px-3 outline-none focus:border-[#C1121F]">
                        </div>

                        <div class="space-y-1">
                            <label class="text-[11px] font-bold text-slate-700 ml-1">Xác nhận mật khẩu mới <span class="text-red-500">*</span></label>
                            <input type="password" x-model="passwordForm.new_password_confirmation" required minlength="6" placeholder="Nhập lại mật khẩu mới" class="w-full h-10 bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 rounded-lg px-3 outline-none focus:border-[#C1121F]">
                        </div>

                        <template x-if="passwordError">
                            <div class="text-xs font-bold text-red-600 bg-red-50 border border-red-100 rounded-lg px-3 py-2" x-text="passwordError"></div>
                        </template>

                        <div class="pt-1">
                            <button type="submit" :disabled="isChangingPassword" class="bg-[#C1121F] text-white font-black text-xs px-8 py-3 rounded-xl hover:bg-red-800 transition-colors shadow-sm disabled:opacity-60">
                                <span x-text="isChangingPassword ? 'Đang xử lý...' : (hasPassword ? 'Cập Nhật Mật Khẩu' : 'Tạo Mật Khẩu')"></span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- 3. TAB TƯ VẤN CHỌN SIZE (CHỨC NĂNG ĐẶC TRƯNG) -->
                <div x-show="activeMenu === 'size'" style="display: none;" x-transition.opacity.duration.300ms class="space-y-4">
                    <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-100">
                        <div class="border-b border-slate-100 pb-3 mb-4">
                            <h1 class="text-lg font-black text-slate-900 tracking-tight">Hồ sơ số đo & Tư vấn chọn size</h1>
                            <p class="text-xs font-medium text-slate-500 mt-0.5">Nhập chiều cao và cân nặng của bạn để hệ thống đối chiếu trực tiếp với bảng thông số chuẩn của cửa hàng.</p>
                        </div>

                        <form @submit.prevent="calculateSize()" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                            <div class="space-y-1">
                                <label class="text-[11px] font-bold text-slate-700 ml-1">Giới tính / Phom dáng</label>
                                <select x-model="sizeForm.gender" class="w-full h-10 bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 rounded-lg px-3 outline-none focus:border-[#C1121F]">
                                    <option value="male">Nam (Male)</option>
                                    <option value="female">Nữ (Female)</option>
                                    <option value="unisex">Unisex</option>
                                </select>
                            </div>

                            <div class="space-y-1">
                                <label class="text-[11px] font-bold text-slate-700 ml-1">Danh mục trang phục</label>
                                <select x-model="sizeForm.category_id" class="w-full h-10 bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 rounded-lg px-3 outline-none focus:border-[#C1121F]">
                                    <option value="">Tất cả danh mục</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="space-y-1">
                                <label class="text-[11px] font-bold text-slate-700 ml-1">Chiều cao (cm) <span class="text-red-500">*</span></label>
                                <input type="number" x-model="sizeForm.height" min="120" max="220" required placeholder="VD: 170" class="w-full h-10 bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 rounded-lg px-3 outline-none focus:border-[#C1121F]">
                            </div>

                            <div class="space-y-1">
                                <label class="text-[11px] font-bold text-slate-700 ml-1">Cân nặng (kg) <span class="text-red-500">*</span></label>
                                <input type="number" x-model="sizeForm.weight" min="30" max="160" required placeholder="VD: 65" class="w-full h-10 bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 rounded-lg px-3 outline-none focus:border-[#C1121F]">
                            </div>

                            <div class="sm:col-span-2 lg:col-span-4 pt-1 flex flex-wrap items-center gap-3">
                                <button type="submit" :disabled="isAdvisingSize" class="bg-[#C1121F] text-white font-black text-xs px-6 py-2.5 rounded-xl hover:bg-red-800 transition-colors shadow-sm disabled:opacity-60">
                                    <span x-text="isAdvisingSize ? 'Đang tính toán...' : 'Gợi Ý Size Phù Hợp'"></span>
                                </button>
                                <template x-if="sizeError">
                                    <span class="text-xs font-bold text-red-600" x-text="sizeError"></span>
                                </template>
                            </div>
                        </form>

                        <!-- Kết quả gợi ý size -->
                        <template x-if="sizeRecommendation">
                            <div class="mt-5 p-4 rounded-2xl bg-gradient-to-r from-red-50 to-amber-50 border border-red-100">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="flex items-center gap-4">
                                        <div class="w-14 h-14 rounded-2xl bg-[#C1121F] text-white flex flex-col items-center justify-center shadow-sm shrink-0">
                                            <span class="text-[9px] font-bold uppercase opacity-80">Size</span>
                                            <span class="text-xl font-black leading-none" x-text="sizeRecommendation.size"></span>
                                        </div>
                                        <div>
                                            <p class="text-[11px] font-bold text-[#C1121F] uppercase tracking-wider">Kết quả đề xuất dành cho bạn</p>
                                            <h3 class="text-base font-black text-slate-900 mt-0.5">
                                                Bạn nên chọn Size <span class="text-[#C1121F]" x-text="sizeRecommendation.size"></span>
                                            </h3>
                                            <p class="text-xs font-medium text-slate-600 mt-1">
                                                Phù hợp chiều cao <span class="font-bold" x-text="(sizeRecommendation.height_min || '-') + ' - ' + (sizeRecommendation.height_max || '-') + ' cm'"></span>
                                                &bull; Cân nặng <span class="font-bold" x-text="(sizeRecommendation.weight_min || '-') + ' - ' + (sizeRecommendation.weight_max || '-') + ' kg'"></span>
                                            </p>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-3 gap-2 text-center bg-white/80 p-2.5 rounded-xl border border-red-100 shrink-0">
                                        <div>
                                            <p class="text-[9px] font-bold text-slate-400 uppercase">Ngực</p>
                                            <p class="text-xs font-black text-slate-800" x-text="sizeRecommendation.chest_cm ? sizeRecommendation.chest_cm + ' cm' : '-'"></p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-bold text-slate-400 uppercase">Eo</p>
                                            <p class="text-xs font-black text-slate-800" x-text="sizeRecommendation.waist_cm ? sizeRecommendation.waist_cm + ' cm' : '-'"></p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-bold text-slate-400 uppercase">Hông</p>
                                            <p class="text-xs font-black text-slate-800" x-text="sizeRecommendation.hip_cm ? sizeRecommendation.hip_cm + ' cm' : '-'"></p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Sản phẩm gợi ý đang còn hàng theo size -->
                                <template x-if="suggestedProducts.length > 0">
                                    <div class="mt-4 pt-3 border-t border-red-100">
                                        <div class="flex items-center justify-between mb-2.5">
                                            <p class="text-xs font-black text-slate-800">Sản phẩm có sẵn Size <span class="text-[#C1121F]" x-text="sizeRecommendation.size"></span> trong kho:</p>
                                            <a :href="'/products?size=' + encodeURIComponent(sizeRecommendation.size)" class="text-[11px] font-bold text-[#C1121F] hover:underline">Xem tất cả &rarr;</a>
                                        </div>
                                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                            <template x-for="prod in suggestedProducts" :key="prod.id">
                                                <a :href="'/products/' + prod.id" class="bg-white rounded-xl p-2 border border-slate-100 hover:border-[#C1121F] transition-all flex items-center gap-2.5 group">
                                                    <img :src="prod.img" class="w-11 h-11 rounded-lg object-cover shrink-0 bg-slate-50">
                                                    <div class="min-w-0">
                                                        <p class="text-[11px] font-bold text-slate-800 line-clamp-1 group-hover:text-[#C1121F]" x-text="prod.name"></p>
                                                        <p class="text-xs font-black text-[#C1121F] mt-0.5" x-text="prod.price"></p>
                                                    </div>
                                                </a>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>

                    <!-- Bảng tham khảo size từ Database -->
                    <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-sm border border-slate-100">
                        <h2 class="text-sm font-black text-slate-900 mb-3">Bảng quy đổi kích thước chuẩn (Size Chart)</h2>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-slate-50 border-y border-slate-100 text-[10px] font-black text-slate-500 uppercase tracking-wider">
                                        <th class="py-2.5 px-3">Size</th>
                                        <th class="py-2.5 px-3">Phân loại</th>
                                        <th class="py-2.5 px-3">Chiều cao (cm)</th>
                                        <th class="py-2.5 px-3">Cân nặng (kg)</th>
                                        <th class="py-2.5 px-3">Ngực (cm)</th>
                                        <th class="py-2.5 px-3">Eo (cm)</th>
                                        <th class="py-2.5 px-3">Hông (cm)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                                    @forelse($sizeCharts as $chart)
                                        <tr class="hover:bg-slate-50/80" :class="sizeRecommendation && sizeRecommendation.id === {{ $chart->id }} ? 'bg-red-50/70 text-[#C1121F]' : ''">
                                            <td class="py-2.5 px-3 font-black">{{ $chart->size }}</td>
                                            <td class="py-2.5 px-3">{{ $chart->category_name ?? 'Chung' }} ({{ $chart->gender === 'male' ? 'Nam' : ($chart->gender === 'female' ? 'Nữ' : 'Unisex') }})</td>
                                            <td class="py-2.5 px-3">{{ $chart->height_min ?? '-' }} - {{ $chart->height_max ?? '-' }}</td>
                                            <td class="py-2.5 px-3">{{ $chart->weight_min ?? '-' }} - {{ $chart->weight_max ?? '-' }}</td>
                                            <td class="py-2.5 px-3">{{ $chart->chest_cm ?? '-' }}</td>
                                            <td class="py-2.5 px-3">{{ $chart->waist_cm ?? '-' }}</td>
                                            <td class="py-2.5 px-3">{{ $chart->hip_cm ?? '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="py-6 text-center text-slate-400">Chưa có dữ liệu bảng size trong hệ thống.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- 4. TAB ĐƠN HÀNG CỦA TÔI -->
                <div x-show="activeMenu === 'orders'" style="display: none;" x-transition.opacity.duration.300ms>
                    
                    <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-1 flex overflow-x-auto hide-scroll mb-4">
                        <button @click="orderTab = 'all'" class="flex-1 min-w-[80px] text-center text-[11px] font-bold py-2 rounded-lg transition-colors" :class="orderTab === 'all' ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-50'">Tất cả</button>
                        <button @click="orderTab = 'processing'" class="flex-1 min-w-[90px] text-center text-[11px] font-bold py-2 rounded-lg transition-colors" :class="orderTab === 'processing' ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-50'">Chờ xử lý</button>
                        <button @click="orderTab = 'shipping'" class="flex-1 min-w-[80px] text-center text-[11px] font-bold py-2 rounded-lg transition-colors" :class="orderTab === 'shipping' ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-50'">Đang giao</button>
                        <button @click="orderTab = 'completed'" class="flex-1 min-w-[80px] text-center text-[11px] font-bold py-2 rounded-lg transition-colors" :class="orderTab === 'completed' ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-50'">Hoàn thành</button>
                        <button @click="orderTab = 'cancelled'" class="flex-1 min-w-[80px] text-center text-[11px] font-bold py-2 rounded-lg transition-colors" :class="orderTab === 'cancelled' ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-50'">Đã hủy</button>
                    </div>

                    <div x-show="filteredOrders.length === 0" class="text-center py-12 text-slate-400 font-bold text-sm bg-white rounded-2xl border border-slate-100">
                        Không có đơn hàng nào trong mục này.
                    </div>

                    <div class="space-y-3">
                        <template x-for="order in filteredOrders" :key="order.id">
                            <div x-transition.opacity class="bg-white rounded-2xl p-4 shadow-sm border border-slate-100">
                                
                                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5 mb-3">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-black text-slate-800" x-text="order.id"></span>
                                        <span class="text-[9px] font-bold text-slate-400" x-text="'| ' + order.date"></span>
                                    </div>
                                    <span class="text-[9px] font-bold px-2 py-0.5 rounded uppercase tracking-wider flex items-center gap-1" :class="order.color">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" :d="order.icon"></path></svg>
                                        <span x-text="order.statusText"></span>
                                    </span>
                                </div>

                                <div class="flex gap-3 items-center">
                                    <div class="w-14 h-14 rounded-lg bg-slate-50 overflow-hidden shrink-0 border border-slate-100">
                                        <img :src="order.img" class="w-full h-full object-cover">
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h3 class="font-bold text-[13px] text-slate-800 line-clamp-1" x-text="order.name"></h3>
                                        <p class="text-[10px] text-slate-500 mt-0.5">
                                            Phân loại: <span x-text="order.variant"></span> | Số lượng: <span x-text="order.qty"></span>
                                        </p>
                                        <template x-if="order.extra_items_count > 0">
                                            <p class="text-[10px] font-bold text-[#C1121F] mt-0.5" x-text="'+ ' + order.extra_items_count + ' sản phẩm khác trong đơn'"></p>
                                        </template>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="font-black text-xs text-[#C1121F]" x-text="order.price"></span>
                                    </div>
                                </div>

                                <div class="mt-3 pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-center gap-2">
                                        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Thành tiền:</span>
                                        <span class="text-base font-black text-[#C1121F]" x-text="order.total"></span>
                                    </div>
                                    
                                    <div class="flex items-center gap-2 w-full sm:w-auto">
                                        <template x-if="order.can_cancel">
                                            <button @click="openCancelModal(order.id)" class="flex-1 sm:flex-none px-4 py-2 rounded-lg border border-slate-200 text-slate-600 font-bold text-[10px] hover:bg-red-50 hover:text-red-600 hover:border-red-200 transition-colors uppercase tracking-wider text-center">Hủy đơn</button>
                                        </template>

                                        <template x-if="(order.status === 'completed' || order.status === 'cancelled') && order.first_product_id">
                                            <a :href="'/products/' + order.first_product_id" class="flex-1 sm:flex-none px-4 py-2 rounded-lg border border-slate-200 text-slate-600 font-bold text-[10px] hover:bg-slate-50 hover:text-slate-900 transition-colors uppercase tracking-wider text-center">Mua lại</a>
                                        </template>

                                        <button @click="openDetailModal(order)" class="flex-1 sm:flex-none px-4 py-2 rounded-lg bg-[#C1121F] text-white font-bold text-[10px] hover:bg-red-800 shadow-sm transition-colors uppercase tracking-wider text-center">Xem chi tiết</button>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- 5. TAB SẢN PHẨM YÊU THÍCH -->
                <div x-show="activeMenu === 'wishlist'" style="display: none;" x-transition.opacity.duration.300ms>
                    <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-3">
                        <h1 class="text-lg font-black text-slate-900 tracking-tight">Sản phẩm yêu thích (<span class="text-[#C1121F]" x-text="wishlist.length"></span>)</h1>
                    </div>
                    
                    <div x-show="wishlist.length === 0" style="display: none;" class="text-center py-12 text-slate-400 font-bold text-sm bg-white rounded-2xl border border-slate-100">
                        Chưa có sản phẩm nào trong danh sách.
                    </div>

                    <div x-show="wishlist.length > 0" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                        <template x-for="item in wishlist" :key="item.id">
                            <div class="bg-white rounded-xl p-2 shadow-sm hover:shadow-xl transition-all duration-300 border border-slate-100 flex flex-col relative group cursor-pointer" @click="window.location.href='/products/' + item.id">
                                
                                <button @click.stop="removeWishlist(item.id)" title="Bỏ yêu thích" class="absolute top-2 right-2 w-6 h-6 bg-white rounded-full flex items-center justify-center shadow-md z-10 text-[#C1121F] hover:scale-110 transition-transform">
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"></path></svg>
                                </button>
                                
                                <div class="relative overflow-hidden rounded-lg bg-slate-50 aspect-[4/5] mb-2 shrink-0">
                                    <img :src="item.img" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                    <div class="absolute inset-x-0 bottom-0 p-1.5 flex gap-1 translate-y-full opacity-0 group-hover:translate-y-0 group-hover:opacity-100 transition-all duration-300 ease-out bg-gradient-to-t from-black/60 to-transparent pt-8">
                                        <a :href="'/products/' + item.id" @click.stop title="Chọn phân loại & thêm giỏ" class="w-7 h-7 bg-white text-slate-900 rounded-md hover:bg-slate-100 flex justify-center items-center shrink-0 shadow-sm">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                                        </a>
                                        <a :href="'/products/' + item.id" @click.stop class="flex-1 bg-[#C1121F] text-white font-black text-[9px] py-1 rounded-md hover:bg-red-800 shadow-sm uppercase tracking-wide flex items-center justify-center">Mua</a>
                                    </div>
                                </div>
                                <div class="px-0.5 flex flex-col flex-grow justify-end">
                                    <template x-if="item.brand">
                                        <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider" x-text="item.brand"></p>
                                    </template>
                                    <h3 class="font-bold text-slate-800 text-[11px] line-clamp-1 mb-1 group-hover:text-[#C1121F] transition-colors" x-text="item.name"></h3>
                                    <p class="text-[#C1121F] font-black text-sm" x-text="item.price"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

            </div>
        </div>

        <!-- Modal Hủy Đơn Hàng -->
        <div x-show="isCancelModalOpen" style="display: none;" class="fixed inset-0 z-[200] flex items-center justify-center p-4">
            <div x-show="isCancelModalOpen" x-transition.opacity @click="isCancelModalOpen = false" class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm cursor-pointer"></div>
            <div x-show="isCancelModalOpen" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-8 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100" class="relative bg-white rounded-3xl shadow-2xl w-full max-w-sm p-6 overflow-hidden z-10 flex flex-col text-center">
                 <div class="w-12 h-12 bg-red-100 text-red-500 rounded-full flex items-center justify-center mx-auto mb-4">
                     <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                 </div>
                 <h3 class="text-lg font-black text-slate-900 mb-2">Xác nhận hủy đơn hàng</h3>
                 <p class="text-xs font-semibold text-slate-500 mb-6">Bạn có chắc chắn muốn hủy đơn hàng <span class="font-bold text-slate-800" x-text="orderToCancel"></span> không? Quá trình này không thể hoàn tác.</p>
                 <div class="flex gap-3">
                     <button @click="isCancelModalOpen = false" class="flex-1 py-2.5 rounded-xl border border-slate-200 text-slate-700 font-bold text-xs hover:bg-slate-50 transition-colors">Đóng</button>
                     <button @click="confirmCancel()" class="flex-1 py-2.5 rounded-xl bg-[#C1121F] text-white font-bold text-xs hover:bg-red-800 shadow-sm transition-colors">Xác nhận hủy</button>
                 </div>
            </div>
        </div>

        <!-- Modal Thông Báo Thành Công -->
        <div x-show="isSuccessModalOpen" style="display: none;" class="fixed inset-0 z-[200] flex items-center justify-center p-4">
            <div x-show="isSuccessModalOpen" x-transition.opacity class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm pointer-events-none"></div>
            <div x-show="isSuccessModalOpen" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-8 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100" class="relative bg-white rounded-2xl shadow-2xl w-full max-w-xs p-6 overflow-hidden z-10 flex flex-col items-center text-center border border-emerald-100">
                <div class="w-12 h-12 bg-emerald-100 text-emerald-500 rounded-full flex items-center justify-center mb-3 shadow-inner">
                    <svg class="w-6 h-6 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                </div>
                <h3 class="text-sm font-black text-slate-900" x-text="successMessage"></h3>
            </div>
        </div>

        <!-- Modal Chi Tiết Đơn Hàng (Dữ liệu thật từ DB) -->
        <div x-show="isDetailModalOpen" style="display: none;" class="fixed inset-0 z-[200] flex items-center justify-center p-4">
            <div x-show="isDetailModalOpen" x-transition.opacity @click="isDetailModalOpen = false" class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm cursor-pointer"></div>
            <div x-show="isDetailModalOpen" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-8 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100" class="relative bg-white rounded-3xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto p-5 sm:p-6 z-10 flex flex-col text-left">
                
                <button @click="isDetailModalOpen = false" class="absolute top-4 right-4 w-8 h-8 flex items-center justify-center rounded-full bg-slate-100 text-slate-500 hover:bg-red-500 hover:text-white transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
                
                <h3 class="text-lg font-black text-slate-900 mb-4 border-b border-slate-100 pb-3">Chi tiết đơn hàng</h3>
                
                <template x-if="selectedOrder">
                   <div class="space-y-4">
                      
                      <div class="flex justify-between items-center bg-slate-50 p-3 rounded-xl border border-slate-100">
                          <div>
                              <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-0.5">Mã đơn hàng</p>
                              <p class="text-sm font-black text-slate-800" x-text="selectedOrder.id"></p>
                              <p class="text-[10px] font-semibold text-slate-400" x-text="selectedOrder.date"></p>
                          </div>
                          <div class="text-right flex flex-col items-end gap-1">
                              <span class="text-[10px] font-bold px-2 py-0.5 rounded uppercase tracking-wider flex items-center gap-1" :class="selectedOrder.color">
                                  <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" :d="selectedOrder.icon"></path></svg>
                                  <span x-text="selectedOrder.statusText"></span>
                              </span>
                          </div>
                      </div>

                      <div>
                          <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Địa chỉ nhận hàng</p>
                          <div class="border border-slate-100 rounded-xl p-3">
                              <p class="font-black text-xs text-slate-800 mb-0.5" x-text="selectedOrder.receiver_name + ' | ' + selectedOrder.receiver_phone"></p>
                              <p class="text-[11px] font-semibold text-slate-500 leading-tight" x-text="selectedOrder.shipping_address || 'Chưa cập nhật địa chỉ'"></p>
                              <template x-if="selectedOrder.note">
                                  <p class="text-[10px] font-medium text-slate-400 mt-1 italic" x-text="'Ghi chú: ' + selectedOrder.note"></p>
                              </template>
                          </div>
                      </div>

                      <div>
                          <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Phương thức thanh toán</p>
                          <div class="border border-slate-100 rounded-xl p-3 flex items-center justify-between">
                              <div>
                                  <p class="font-bold text-xs text-slate-800" x-text="selectedOrder.payment"></p>
                                  <template x-if="selectedOrder.transaction_code">
                                      <p class="text-[10px] font-mono text-slate-400 mt-0.5" x-text="'Mã GD: ' + selectedOrder.transaction_code"></p>
                                  </template>
                              </div>
                              <span class="text-[9px] font-black px-2 py-1 rounded tracking-wide uppercase"
                                    :class="selectedOrder.isPaid ? 'bg-emerald-100 text-emerald-600' : 'bg-slate-100 text-slate-500'"
                                    x-text="selectedOrder.isPaid ? 'Đã thanh toán' : 'Chưa thanh toán'">
                              </span>
                          </div>
                      </div>

                      <div>
                          <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Danh sách sản phẩm (<span x-text="selectedOrder.items.length"></span>)</p>
                          <div class="space-y-2 max-h-48 overflow-y-auto pr-1">
                              <template x-for="(item, idx) in selectedOrder.items" :key="idx">
                                  <a :href="item.product_id ? '/products/' + item.product_id : '#'" class="flex gap-3 items-center border border-slate-100 p-2.5 rounded-xl hover:border-slate-300 transition-colors">
                                       <img :src="item.img" class="w-12 h-12 rounded-lg object-cover shrink-0">
                                       <div class="flex-1 min-w-0">
                                           <h3 class="font-bold text-xs text-slate-800 line-clamp-1" x-text="item.name"></h3>
                                           <p class="text-[10px] text-slate-500 mt-0.5">Phân loại: <span x-text="item.variant"></span> | SL: <span class="font-bold text-slate-800" x-text="item.qty"></span></p>
                                       </div>
                                       <div class="text-right shrink-0">
                                           <span class="font-black text-xs text-[#C1121F]" x-text="item.subtotal"></span>
                                       </div>
                                  </a>
                              </template>
                          </div>
                      </div>

                      <template x-if="selectedOrder.histories && selectedOrder.histories.length > 0">
                          <div>
                              <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Lịch sử trạng thái</p>
                              <div class="border border-slate-100 rounded-xl p-3 space-y-1.5">
                                  <template x-for="(h, hIdx) in selectedOrder.histories" :key="hIdx">
                                      <div class="flex items-center justify-between text-[11px]">
                                          <span class="font-semibold text-slate-700" x-text="h.note"></span>
                                          <span class="text-[10px] text-slate-400 shrink-0 ml-2" x-text="h.time"></span>
                                      </div>
                                  </template>
                              </div>
                          </div>
                      </template>

                      <div class="border-t border-slate-100 pt-3 flex flex-col gap-1.5">
                           <div class="flex justify-between items-center text-[11px] font-bold text-slate-500">
                               <span>Tạm tính</span><span x-text="selectedOrder.subtotal"></span>
                           </div>
                           <div class="flex justify-between items-center text-[11px] font-bold text-slate-500">
                               <span>Phí vận chuyển</span>
                               <span :class="selectedOrder.shipping_fee === 'Miễn phí' ? 'text-emerald-500' : 'text-slate-700'" x-text="selectedOrder.shipping_fee"></span>
                           </div>
                           <template x-if="selectedOrder.discount_amount">
                               <div class="flex justify-between items-center text-[11px] font-bold text-emerald-600">
                                   <span>Giảm giá <span x-show="selectedOrder.coupon_code" x-text="'(' + selectedOrder.coupon_code + ')'"></span></span>
                                   <span x-text="selectedOrder.discount_amount"></span>
                               </div>
                           </template>
                           <div class="flex justify-between items-center mt-1 pt-1.5 border-t border-dashed border-slate-200">
                               <span class="text-xs font-black text-slate-700">Tổng thanh toán:</span>
                               <span class="text-xl font-black text-[#C1121F]" x-text="selectedOrder.total"></span>
                           </div>
                      </div>
                   </div>
                </template>
            </div>
        </div>

    </div>
</x-storefront.layout>

<script>
function profileData() {
    return {
        activeMenu: new URLSearchParams(window.location.search).get('tab') || 'profile',
        orderTab: 'all',

        profileName: @json($user->name),
        profilePhone: @json($user->phone ?? ''),
        profileAddress: @json($user->address ?? ''),
        isSavingProfile: false,
        profileError: '',

        hasPassword: @json($hasPassword),
        passwordForm: {
            current_password: '',
            new_password: '',
            new_password_confirmation: ''
        },
        isChangingPassword: false,
        passwordError: '',

        sizeForm: @json($savedBodyProfile),
        isAdvisingSize: false,
        sizeError: '',
        sizeRecommendation: null,
        suggestedProducts: [],

        wishlist: @json($wishlist),
        orders: @json($orders),

        isCancelModalOpen: false,
        orderToCancel: null,

        isDetailModalOpen: false,
        selectedOrder: null,

        isSuccessModalOpen: false,
        successMessage: '',

        get breadcrumbLabel() {
            const labels = {
                profile: 'Tài khoản của tôi',
                password: 'Đổi mật khẩu',
                size: 'Tư vấn chọn size',
                orders: 'Đơn hàng của tôi',
                wishlist: 'Sản phẩm yêu thích'
            };
            return labels[this.activeMenu] || 'Tài khoản của tôi';
        },

        get filteredOrders() {
            if (this.orderTab === 'all') return this.orders;
            return this.orders.filter(o => o.status === this.orderTab);
        },

        switchTab(tab) {
            this.activeMenu = tab;
            window.history.pushState({}, '', '/profile?tab=' + tab);
        },

        showToast(msg) {
            this.successMessage = msg;
            this.isSuccessModalOpen = true;
            setTimeout(() => {
                this.isSuccessModalOpen = false;
            }, 2000);
        },

        openCancelModal(id) {
            this.orderToCancel = id;
            this.isCancelModalOpen = true;
        },

        confirmCancel() {
            let order = this.orders.find(o => o.id === this.orderToCancel);
            if (order) {
                fetch('/profile/order/cancel/' + order.db_id, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        order.status = 'cancelled';
                        order.can_cancel = false;
                        order.statusText = 'Đã hủy';
                        order.color = 'text-red-500 bg-red-50';
                        order.icon = 'M6 18L18 6M6 6l12 12';
                        this.showToast(data.message);
                    } else {
                        alert(data.message || 'Không thể hủy đơn.');
                    }
                })
                .catch(() => alert('Lỗi kết nối máy chủ!'));
            }
            this.isCancelModalOpen = false;
            this.orderToCancel = null;
        },

        openDetailModal(order) {
            this.selectedOrder = order;
            this.isDetailModalOpen = true;
        },

        saveProfile() {
            this.isSavingProfile = true;
            this.profileError = '';

            fetch('/profile/update', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    name: this.profileName,
                    phone: this.profilePhone,
                    address: this.profileAddress
                })
            })
            .then(async res => {
                const data = await res.json();
                if (!res.ok) {
                    const firstErr = data.errors ? Object.values(data.errors)[0][0] : (data.message || 'Dữ liệu không hợp lệ.');
                    throw new Error(firstErr);
                }
                return data;
            })
            .then(data => {
                if (data.success) {
                    if (window.Alpine?.store('auth')?.user) {
                        Alpine.store('auth').user.name = this.profileName;
                        Alpine.store('auth').user.phone = this.profilePhone;
                        Alpine.store('auth').user.address = this.profileAddress;
                    }
                    this.showToast(data.message);
                }
            })
            .catch(err => {
                this.profileError = err.message || 'Có lỗi xảy ra.';
            })
            .finally(() => {
                this.isSavingProfile = false;
            });
        },

        changePassword() {
            this.isChangingPassword = true;
            this.passwordError = '';

            fetch('/profile/password', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(this.passwordForm)
            })
            .then(async res => {
                const data = await res.json();
                if (!res.ok) {
                    const firstErr = data.errors ? Object.values(data.errors)[0][0] : (data.message || 'Đổi mật khẩu thất bại.');
                    throw new Error(firstErr);
                }
                return data;
            })
            .then(data => {
                if (data.success) {
                    this.hasPassword = true;
                    this.passwordForm = {
                        current_password: '',
                        new_password: '',
                        new_password_confirmation: ''
                    };
                    this.showToast(data.message);
                }
            })
            .catch(err => {
                this.passwordError = err.message || 'Có lỗi xảy ra.';
            })
            .finally(() => {
                this.isChangingPassword = false;
            });
        },

        calculateSize() {
            this.isAdvisingSize = true;
            this.sizeError = '';

            fetch('/profile/size-advice', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    gender: this.sizeForm.gender,
                    category_id: this.sizeForm.category_id || null,
                    height: this.sizeForm.height,
                    weight: this.sizeForm.weight
                })
            })
            .then(async res => {
                const data = await res.json();
                if (!res.ok) {
                    const firstErr = data.errors ? Object.values(data.errors)[0][0] : (data.message || 'Vui lòng kiểm tra lại số đo.');
                    throw new Error(firstErr);
                }
                return data;
            })
            .then(data => {
                if (data.success) {
                    this.sizeRecommendation = data.recommendation;
                    this.suggestedProducts = data.suggested_products || [];
                }
            })
            .catch(err => {
                this.sizeError = err.message || 'Lỗi kết nối máy chủ.';
            })
            .finally(() => {
                this.isAdvisingSize = false;
            });
        },

        removeWishlist(productId) {
            fetch('/profile/wishlist/toggle/' + productId, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    this.wishlist = this.wishlist.filter(w => w.id !== productId);
                    this.showToast(data.message);
                }
            });
        }
    }
}
</script>