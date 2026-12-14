<x-storefront.layout>
    <style>
        .hide-scroll {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        .hide-scroll::-webkit-scrollbar {
            display: none;
        }
    </style>

    @php
        $fallbackImg = 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?q=80&w=800';

        $resolveImage = function (?string $path) use ($fallbackImg): string {
            if (empty($path)) {
                return $fallbackImg;
            }
            $trimmed = trim($path);
            if (\Illuminate\Support\Str::startsWith($trimmed, ['http://', 'https://'])) {
                return $trimmed;
            }
            $cleanPath = ltrim($trimmed, '/');
            $productImgRel = 'images/products/' . basename($cleanPath);

            if (\Illuminate\Support\Str::startsWith($cleanPath, 'images/products/') && file_exists(public_path($cleanPath))) {
                return asset($cleanPath);
            }
            if (file_exists(public_path($productImgRel))) {
                return asset($productImgRel);
            }
            if (file_exists(public_path($cleanPath))) {
                return asset($cleanPath);
            }
            return $fallbackImg;
        };

        $mainImageUrl = $resolveImage($product->image);
        $galleryList = ($galleryImages ?? collect([$mainImageUrl]))->values()->all();
        $discount = (int) ($product->promotion?->discount_percent ?? 0);
        $baseFinalPrice = $discount > 0
            ? $product->price * (100 - $discount) / 100
            : $product->price;
        $variantsData = ($variants ?? collect())->values()->all();
        $totalStock = !empty($variantsData)
            ? collect($variantsData)->sum('quantity')
            : max(0, (int) ($product->quantity ?? 0));
    @endphp

    <div class="max-w-5xl mx-auto px-4 mt-2 space-y-6 sm:space-y-8 pb-20"
         x-data="productDetailData({
            productId: {{ $product->id }},
            basePrice: {{ (float) $product->price }},
            discountPercent: {{ $discount }},
            totalStock: {{ (int) $totalStock }},
            variants: @js($variantsData),
            gallery: @js($galleryList),
            isLiked: {{ ($isWishlisted ?? false) ? 'true' : 'false' }},
            isAuthenticated: {{ Auth::check() ? 'true' : 'false' }},
            csrfToken: '{{ csrf_token() }}',
            sizeAdvice: @js($sizeAdvice ?? ['enabled' => false]),
            adviceUrl: '{{ route('size.advice') }}'
         })">

        <nav class="flex items-center gap-1.5 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">
            <a href="/" class="hover:text-[#C1121F] transition-colors">Trang Chủ</a>
            <span>/</span>
            <a href="/products{{ $product->category_id ? '?category=' . $product->category_id : '' }}" class="hover:text-[#C1121F] transition-colors">
                {{ $product->category?->name ?? 'Sản Phẩm' }}
            </a>
            <span>/</span>
            <span class="text-slate-500 line-clamp-1">{{ $product->name }}</span>
        </nav>

        <section class="grid grid-cols-1 md:grid-cols-12 gap-6 lg:gap-10 items-start">

            <!-- Cột Ảnh Sản Phẩm -->
            <div class="md:col-span-5 flex flex-col gap-3 w-full max-w-[360px] mx-auto md:mx-0 md:ml-auto md:sticky md:top-24">
                <div class="w-full aspect-square rounded-2xl bg-slate-50 overflow-hidden shadow-sm border border-slate-100 relative group">
                    @if ($discount > 0)
                        <span class="absolute top-3 left-3 bg-[#C1121F] text-[10px] font-black px-2 py-1 rounded-md shadow-sm uppercase tracking-wider text-white z-10">-{{ $discount }}%</span>
                    @endif

                    <button type="button"
                            @click="toggleWishlist()"
                            title="Thêm vào yêu thích"
                            class="absolute top-3 right-3 w-9 h-9 bg-white/95 rounded-full flex items-center justify-center shadow-md z-10 transition-transform hover:scale-110"
                            :class="isLiked ? 'text-[#C1121F]' : 'text-slate-400 hover:text-[#C1121F]'">
                        <svg class="w-4 h-4" :fill="isLiked ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                        </svg>
                    </button>

                    <img id="main-product-img" :src="mainImg" alt="{{ $product->name }}" onerror="this.onerror=null;this.src='{{ $fallbackImg }}';" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                </div>

                <template x-if="gallery.length > 1">
                    <div class="grid grid-cols-4 gap-2">
                        <template x-for="(img, index) in gallery" :key="index">
                            <button
                                type="button"
                                @click="mainImg = img"
                                class="aspect-square rounded-xl overflow-hidden bg-slate-50 border-2 transition-all"
                                :class="mainImg === img ? 'border-[#C1121F] shadow-sm' : 'border-transparent hover:border-slate-300 opacity-70 hover:opacity-100'"
                            >
                                <img :src="img" onerror="this.onerror=null;this.src='{{ $fallbackImg }}';" class="w-full h-full object-cover">
                            </button>
                        </template>
                    </div>
                </template>
            </div>

            <!-- Cột Thông Tin & Chọn Biến Thể -->
            <div class="md:col-span-7 flex flex-col gap-4">

                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-1.5 mb-1.5">
                        @if ($product->promotion)
                            <span class="bg-[#FFB703] text-black text-[9px] font-black uppercase tracking-widest px-2 py-0.5 rounded">{{ $product->promotion->name }}</span>
                        @endif
                        <span class="text-[9px] font-black uppercase tracking-widest px-2 py-0.5 rounded"
                              :class="availableStock > 0 ? 'bg-red-50 text-[#C1121F]' : 'bg-slate-100 text-slate-500'"
                              x-text="availableStock > 0 ? ('Còn ' + availableStock + ' sản phẩm') : 'Hết hàng'">
                        </span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-black text-slate-900 leading-tight tracking-tight">{{ $product->name }}</h1>
                    <p class="text-[11px] font-bold text-slate-400">
                        Mã: <span class="text-slate-600" x-text="currentSku"></span>
                        • Danh mục: <span class="text-slate-600">{{ $product->category?->name ?? 'Chưa phân loại' }}</span>
                        @if ($product->brand)
                            • Thương hiệu: <span class="text-slate-600">{{ $product->brand->name }}</span>
                        @endif
                    </p>
                </div>

                <!-- Giá bán -->
                <div class="bg-white rounded-xl p-3 border border-slate-100 shadow-sm flex items-baseline gap-3">
                    <span class="text-[#C1121F] font-black text-2xl sm:text-3xl tracking-tight" x-text="formatMoney(currentFinalPrice)">{{ number_format($baseFinalPrice, 0, ',', '.') }}đ</span>
                    @if ($discount > 0)
                        <span class="text-slate-400 line-through font-bold text-xs sm:text-sm" x-text="formatMoney(currentOriginalPrice)">{{ number_format($product->price, 0, ',', '.') }}đ</span>
                    @endif
                </div>

                <!-- Chọn Màu Sắc từ DB product_variants -->
                <template x-if="uniqueColors.length > 0">
                    <div class="space-y-1.5">
                        <label class="text-[11px] font-black text-slate-700 uppercase tracking-wider block">
                            Màu sắc: <span class="text-[#C1121F]" x-text="selectedColor"></span>
                        </label>
                        <div class="flex flex-wrap items-center gap-2">
                            <template x-for="color in uniqueColors" :key="color">
                                <button type="button"
                                        @click="selectColor(color)"
                                        class="px-3.5 py-1.5 rounded-lg text-xs font-bold border transition-all flex items-center gap-1.5 cursor-pointer"
                                        :class="selectedColor === color ? 'border-[#C1121F] bg-red-50 text-[#C1121F] shadow-sm' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-400'">
                                    <span class="w-2.5 h-2.5 rounded-full border border-black/10" :style="'background-color:' + getColorHex(color)"></span>
                                    <span x-text="color"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>

                <!-- Chọn Kích Cỡ từ DB product_variants -->
                <div class="space-y-1.5">
                    <div class="flex justify-between items-center">
                        <label class="text-[11px] font-black text-slate-700 uppercase tracking-wider block">
                            Kích cỡ: <span class="text-[#C1121F]" x-text="selectedSize || 'Tiêu chuẩn'"></span>
                        </label>
                        <template x-if="sizeAdvice.enabled">
                            <button type="button" @click="openSizeGuide()" class="text-[11px] font-bold text-[#C1121F] hover:underline transition-colors flex items-center gap-1 cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6h18M3 12h18M3 18h18M7 6v3m5-3v4m5-4v3"></path></svg>
                                Tư vấn &amp; Bảng số đo
                            </button>
                        </template>
                    </div>

                    <template x-if="uniqueSizes.length > 0">
                        <div class="flex flex-wrap items-center gap-2">
                            <template x-for="size in uniqueSizes" :key="size">
                                <button
                                    type="button"
                                    @click="selectSize(size)"
                                    :disabled="!isSizeAvailable(size)"
                                    class="min-w-[40px] h-9 px-2.5 rounded-lg font-black text-xs border transition-all flex items-center justify-center"
                                    :class="selectedSize === size
                                        ? 'border-[#C1121F] bg-[#C1121F] text-white shadow-sm'
                                        : (!isSizeAvailable(size)
                                            ? 'border-slate-100 bg-slate-50 text-slate-300 line-through cursor-not-allowed'
                                            : 'border-slate-200 bg-white text-slate-700 hover:border-slate-400 cursor-pointer')"
                                    x-text="size"
                                ></button>
                            </template>
                        </div>
                    </template>
                </div>

                <!-- Gợi ý size theo số đo đã lưu -->
                <template x-if="sizeAdvice.enabled">
                    <div class="-mt-2 flex flex-wrap items-center gap-x-3 gap-y-1.5">
                        <template x-if="adviceFits">
                            <span class="text-[11px] font-bold text-emerald-600">✓ Size <span x-text="selectedSize"></span> phù hợp với số đo của bạn</span>
                        </template>
                        <template x-if="hintSize">
                            <button type="button" @click="applyHint()" class="text-[11px] font-black text-[#C1121F] bg-red-50 hover:bg-red-100 px-2.5 py-1 rounded-full transition-colors cursor-pointer">
                                Gợi ý cho bạn: size <span x-text="hintSize"></span> &middot; bấm để chọn
                            </button>
                        </template>
                        <template x-if="!advice && !sizeAdvice.has_profile">
                            <button type="button" @click="openSizeGuide()" class="text-[11px] font-bold text-slate-500 hover:text-[#C1121F] underline-offset-2 hover:underline cursor-pointer">
                                Chưa chắc chọn size? Nhập chiều cao &amp; cân nặng để được gợi ý
                            </button>
                        </template>
                    </div>
                </template>

                <!-- Số lượng & Nút Thêm vào giỏ / Mua ngay -->
                <div class="space-y-2.5 pt-1">
                    <div class="flex items-center gap-3">
                        <div class="flex items-center bg-white border border-slate-200 rounded-xl px-1 h-11 shadow-sm shrink-0">
                            <button type="button" @click="if(quantity > 1) quantity--" class="w-8 h-8 text-slate-400 hover:text-[#C1121F] font-black transition-colors cursor-pointer">-</button>
                            <span class="w-8 text-center font-black text-slate-800 text-sm" x-text="quantity"></span>
                            <button type="button" @click="if(quantity < availableStock) quantity++" class="w-8 h-8 text-slate-400 hover:text-[#C1121F] font-black transition-colors cursor-pointer">+</button>
                        </div>
                        <button type="button"
                                :disabled="availableStock <= 0"
                                @click.stop="rcAddToCart({ productId: {{ $product->id }}, variantId: selectedVariantId, quantity: quantity, event: $event })"
                                class="flex-1 h-11 bg-white border border-[#C1121F] text-[#C1121F] hover:bg-red-50 font-black rounded-xl transition-all uppercase tracking-widest text-[11px] shadow-sm active:scale-95 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                            Thêm Vào Giỏ
                        </button>
                    </div>

                    <button type="button"
                            :disabled="availableStock <= 0"
                            @click.stop="rcAddToCart({ productId: {{ $product->id }}, variantId: selectedVariantId, quantity: quantity, goTo: '/checkout', event: $event })"
                            class="w-full h-11 bg-gradient-to-r from-[#C1121F] to-[#9D0208] text-white font-black rounded-xl transition-all uppercase tracking-widest text-xs shadow-md shadow-red-500/20 hover:shadow-red-500/40 hover:scale-[1.01] active:scale-95 flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                        <span x-text="availableStock > 0 ? 'Mua Ngay' : 'Tạm Hết Hàng'"></span>
                    </button>
                </div>

                <!-- Cam kết dịch vụ -->
                <div class="grid grid-cols-3 gap-2 pt-0">
                    <div class="bg-white rounded-xl p-2 border border-slate-100 shadow-sm flex items-center gap-2">
                        <div class="w-7 h-7 rounded-md bg-red-50 text-[#C1121F] flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 8H18.5"></path></svg>
                        </div>
                        <h4 class="font-black text-slate-800 text-[10px] sm:text-[11px] leading-tight">Đổi Trả 7 Ngày</h4>
                    </div>
                    <div class="bg-white rounded-xl p-2 border border-slate-100 shadow-sm flex items-center gap-2">
                        <div class="w-7 h-7 rounded-md bg-red-50 text-[#C1121F] flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        </div>
                        <h4 class="font-black text-slate-800 text-[10px] sm:text-[11px] leading-tight">Chính Hãng</h4>
                    </div>
                    <div class="bg-white rounded-xl p-2 border border-slate-100 shadow-sm flex items-center gap-2">
                        <div class="w-7 h-7 rounded-md bg-red-50 text-[#C1121F] flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                        </div>
                        <h4 class="font-black text-slate-800 text-[10px] sm:text-[11px] leading-tight">Freeship 299k</h4>
                    </div>
                </div>
            </div>
        </section>

        <!-- Mô tả chi tiết sản phẩm -->
        <section class="border-t border-slate-200 pt-1 flex flex-col text-xs">
            <div class="border-b border-slate-100 py-2">
                <button type="button" @click="activeTab = activeTab === 'detail' ? '' : 'detail'" class="w-full flex justify-between items-center font-black text-slate-800 uppercase tracking-wider py-1">
                    <span>Mô tả chi tiết sản phẩm</span>
                    <svg class="w-4 h-4 text-[#C1121F] transition-transform duration-300" :class="activeTab === 'detail' ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
                </button>
                <div x-show="activeTab === 'detail'" x-collapse class="text-sm font-semibold text-slate-500 space-y-2 pt-3 pb-2 leading-relaxed">
                    @if (!empty($product->description))
                        {!! nl2br(e($product->description)) !!}
                    @else
                        <p>Sản phẩm thời trang chất lượng cao thuộc danh mục {{ $product->category?->name ?? 'cửa hàng' }}, thiết kế dễ phối đồ, bền đẹp theo thời gian.</p>
                    @endif
                </div>
            </div>
        </section>

        <!-- Có Thể Bạn Cũng Thích -->
        <section class="relative z-10 pt-0 border-t border-slate-100">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-1 h-6 bg-[#C1121F] rounded-full"></div>
                <h2 class="text-xl font-black text-slate-900">Có Thể Bạn Cũng Thích</h2>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 pb-4">
                @foreach ($relatedProducts ?? collect() as $rel)
                    @php
                        $relImg = $resolveImage($rel->image);
                        $relDiscount = (int) ($rel->promotion?->discount_percent ?? 0);
                        $relFinalPrice = $relDiscount > 0
                            ? $rel->price * (100 - $relDiscount) / 100
                            : $rel->price;
                    @endphp
                    <div onclick="window.location.href='{{ route('product.show', $rel->id) }}'" class="bg-white rounded-2xl p-2.5 shadow-sm hover:shadow-md transition-all duration-300 border border-slate-100 group flex flex-col cursor-pointer w-full">
                        <div class="relative overflow-hidden rounded-xl bg-slate-50 aspect-square mb-2">
                            @if ($relDiscount > 0)
                                <span class="absolute top-1.5 left-1.5 bg-[#FFB703] text-black text-[9px] font-black px-1.5 py-0.5 rounded z-10">-{{ $relDiscount }}%</span>
                            @endif
                            <img src="{{ $relImg }}" alt="{{ $rel->name }}" onerror="this.onerror=null;this.src='{{ $fallbackImg }}';" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        </div>
                        <div class="px-0.5 flex flex-col flex-grow justify-end">
                            <h3 class="font-bold text-slate-800 text-xs line-clamp-1 group-hover:text-[#C1121F] transition-colors">{{ $rel->name }}</h3>
                            <span class="text-[#C1121F] font-black text-[13px] mt-0.5">{{ number_format($relFinalPrice, 0, ',', '.') }}đ</span>
                        </div>
                    </div>
                @endforeach

                <div onclick="window.location.href='/products'" class="bg-white rounded-2xl p-2.5 shadow-sm hover:shadow-md transition-all duration-300 border border-slate-100 group flex flex-col cursor-pointer w-full">
                    <div class="relative overflow-hidden rounded-xl bg-slate-50 aspect-square flex items-center justify-center h-full">
                        <div class="flex flex-col items-center justify-center text-slate-400 group-hover:text-[#C1121F] transition-colors gap-2">
                            <div class="w-10 h-10 rounded-full border-2 border-dashed border-current flex items-center justify-center group-hover:scale-110 transition-transform">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                            </div>
                            <span class="font-bold text-[11px] tracking-wide">Xem thêm</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Modal Tư Vấn & Bảng Số Đo (dữ liệu từ DB size_charts, tính toán ở server) -->
        <template x-if="sizeAdvice.enabled">
        <div x-show="showSizeGuide" style="display: none;" class="fixed inset-0 z-[200] flex items-center justify-center p-4">
            <div x-show="showSizeGuide" x-transition.opacity.duration.300ms @click="showSizeGuide = false" class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm cursor-pointer"></div>

            <div x-show="showSizeGuide"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-8 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-8 scale-95"
                 class="relative bg-white rounded-[2rem] shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto p-6 sm:p-8 z-10">
                <button type="button" @click="showSizeGuide = false" class="absolute top-4 right-4 w-8 h-8 flex items-center justify-center rounded-full bg-slate-100 text-slate-500 hover:bg-[#C1121F] hover:text-white transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>

                <h3 class="text-xl font-black text-slate-900 mb-1">Tư Vấn &amp; Bảng Số Đo</h3>
                <p class="text-[11px] font-semibold text-slate-500 mb-4">Nhập chiều cao và cân nặng để chọn nhanh kích cỡ phù hợp nhất. Số đo của bạn sẽ được lưu lại cho lần sau.</p>

                <!-- Form số đo -->
                <div class="bg-slate-50 rounded-2xl p-3.5 border border-slate-100 mb-4 space-y-3">
                    <!-- Giới tính: chỉ cần chọn với sản phẩm unisex -->
                    <template x-if="!sizeAdvice.gender">
                        <div>
                            <label class="text-[10px] font-black text-slate-500 uppercase block mb-1">Bảng size áp dụng cho</label>
                            <div class="grid grid-cols-2 gap-2">
                                <template x-for="opt in [{k:'male', t:'Nam'}, {k:'female', t:'Nữ'}]" :key="opt.k">
                                    <button type="button" @click="setBodyGender(opt.k)" class="h-9 rounded-lg text-xs font-black border transition-all cursor-pointer"
                                            :class="bodyGender === opt.k ? 'bg-[#C1121F] border-[#C1121F] text-white' : 'bg-white border-slate-200 text-slate-600 hover:border-slate-400'" x-text="opt.t"></button>
                                </template>
                            </div>
                        </div>
                    </template>
                    <template x-if="sizeAdvice.gender">
                        <p class="text-[11px] font-bold text-slate-500">Sản phẩm dành cho <span class="text-slate-800" x-text="sizeAdvice.gender === 'male' ? 'Nam' : 'Nữ'"></span> &mdash; dùng bảng size <span x-text="sizeAdvice.gender === 'male' ? 'nam' : 'nữ'"></span>.</p>
                    </template>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="text-[10px] font-black text-slate-500 uppercase block mb-1">Chiều cao (cm)</label>
                            <input type="number" x-model="bodyHeight" @keydown.enter.prevent="fetchAdvice()" min="120" max="220" placeholder="VD: 170" class="w-full h-9 bg-white border border-slate-200 rounded-lg px-2.5 text-xs font-bold outline-none focus:border-[#C1121F]">
                        </div>
                        <div>
                            <label class="text-[10px] font-black text-slate-500 uppercase block mb-1">Cân nặng (kg)</label>
                            <input type="number" x-model="bodyWeight" @keydown.enter.prevent="fetchAdvice()" min="30" max="160" placeholder="VD: 65" class="w-full h-9 bg-white border border-slate-200 rounded-lg px-2.5 text-xs font-bold outline-none focus:border-[#C1121F]">
                        </div>
                    </div>

                    <div>
                        <label class="text-[10px] font-black text-slate-500 uppercase block mb-1">Bạn thích mặc</label>
                        <div class="grid grid-cols-3 gap-2">
                            <template x-for="opt in [{k:'tight', t:'Ôm'}, {k:'regular', t:'Vừa vặn'}, {k:'loose', t:'Rộng'}]" :key="opt.k">
                                <button type="button" @click="setFit(opt.k)" class="h-9 rounded-lg text-xs font-black border transition-all cursor-pointer"
                                        :class="bodyFit === opt.k ? 'bg-slate-900 border-slate-900 text-white' : 'bg-white border-slate-200 text-slate-600 hover:border-slate-400'" x-text="opt.t"></button>
                            </template>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <button type="button" @click="fetchAdvice()" :disabled="adviceLoading" class="bg-[#C1121F] text-white text-[11px] font-black px-4 py-2 rounded-lg hover:bg-red-800 transition-colors cursor-pointer disabled:opacity-60">
                            <span x-text="adviceLoading ? 'Đang tính...' : 'Gợi Ý Size Ngay'"></span>
                        </button>
                        <span x-show="adviceError" style="display: none;" class="text-[11px] font-bold text-red-600" x-text="adviceError"></span>
                    </div>
                </div>

                <!-- Kết quả -->
                <template x-if="advice">
                    <div class="rounded-2xl border border-red-100 bg-gradient-to-r from-red-50 to-amber-50 p-4 mb-4 space-y-3">
                        <div class="flex items-center gap-4">
                            <div class="w-16 h-16 rounded-2xl bg-[#C1121F] text-white flex flex-col items-center justify-center shadow-sm shrink-0">
                                <span class="text-[9px] font-bold uppercase opacity-80">Size</span>
                                <span class="text-2xl font-black leading-none" x-text="advice.recommendation.size"></span>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[10px] font-black uppercase tracking-wider text-[#C1121F]" x-text="advice.recommendation.exact ? 'Rất phù hợp với bạn' : 'Size gần nhất với số đo của bạn'"></p>
                                <p class="text-xs font-semibold text-slate-600 mt-0.5" x-text="advice.recommendation.note"></p>
                                <p x-show="advice.recommendation.alternative" style="display: none;" class="text-[11px] font-bold text-slate-500 mt-1">Hoặc size <b class="text-slate-800" x-text="advice.recommendation.alternative"></b> <span x-text="advice.recommendation.alternative_note"></span>.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-2 text-center bg-white/80 p-2 rounded-xl border border-red-100">
                            <div><p class="text-[9px] font-bold text-slate-400 uppercase">Ngực</p><p class="text-xs font-black text-slate-800" x-text="advice.recommendation.row.chest_cm ? advice.recommendation.row.chest_cm + ' cm' : '-'"></p></div>
                            <div><p class="text-[9px] font-bold text-slate-400 uppercase">Eo</p><p class="text-xs font-black text-slate-800" x-text="advice.recommendation.row.waist_cm ? advice.recommendation.row.waist_cm + ' cm' : '-'"></p></div>
                            <div><p class="text-[9px] font-bold text-slate-400 uppercase">Hông</p><p class="text-xs font-black text-slate-800" x-text="advice.recommendation.row.hip_cm ? advice.recommendation.row.hip_cm + ' cm' : '-'"></p></div>
                        </div>

                        <!-- Đối chiếu tồn kho của sản phẩm theo màu đang chọn -->
                        <template x-if="currentAdvice">
                            <div class="space-y-2">
                                <p class="text-[11px] font-bold rounded-lg px-3 py-2" :class="currentAdvice.available ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800'" x-text="currentAdvice.message"></p>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" x-show="currentAdvice.size" @click="applyHint()" class="bg-emerald-600 text-white text-[11px] font-black px-4 py-2 rounded-lg hover:bg-emerald-700 transition-colors cursor-pointer">
                                        Chọn size <span x-text="currentAdvice.size"></span>
                                    </button>
                                    <template x-for="c in (currentAdvice.other_colors || [])" :key="c">
                                        <button type="button" @click="pickOtherColor(c)" class="text-[11px] font-black text-slate-700 bg-white border border-slate-200 hover:border-[#C1121F] hover:text-[#C1121F] px-3 py-2 rounded-lg transition-colors cursor-pointer">
                                            Đổi sang màu <span x-text="c"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

                <!-- Bảng size từ DB -->
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-slate-700 text-[10px] uppercase tracking-wider font-black">
                            <tr>
                                <th class="px-2.5 py-2.5 border-b border-slate-200 text-center">Size</th>
                                <th class="px-2.5 py-2.5 border-b border-slate-200 border-l">Cao (cm)</th>
                                <th class="px-2.5 py-2.5 border-b border-slate-200 border-l">Nặng (kg)</th>
                                <th class="px-2.5 py-2.5 border-b border-slate-200 border-l">Ngực</th>
                                <th class="px-2.5 py-2.5 border-b border-slate-200 border-l">Eo</th>
                                <th class="px-2.5 py-2.5 border-b border-slate-200 border-l">Hông</th>
                            </tr>
                        </thead>
                        <tbody class="font-semibold text-slate-600 text-xs">
                            <template x-for="r in chartRows" :key="r.id">
                                <tr class="transition-colors" :class="advice && advice.recommendation.size === r.size ? 'bg-red-50' : ''">
                                    <td class="px-2.5 py-2.5 border-b border-slate-100 text-center text-[#C1121F] font-black" x-text="r.size"></td>
                                    <td class="px-2.5 py-2.5 border-b border-slate-100 border-l" x-text="(r.height_min ?? '-') + ' - ' + (r.height_max ?? '-')"></td>
                                    <td class="px-2.5 py-2.5 border-b border-slate-100 border-l" x-text="(r.weight_min ?? '-') + ' - ' + (r.weight_max ?? '-')"></td>
                                    <td class="px-2.5 py-2.5 border-b border-slate-100 border-l" x-text="r.chest_cm ?? '-'"></td>
                                    <td class="px-2.5 py-2.5 border-b border-slate-100 border-l" x-text="r.waist_cm ?? '-'"></td>
                                    <td class="px-2.5 py-2.5 border-b border-slate-100 border-l" x-text="r.hip_cm ?? '-'"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <p class="text-[10px] font-semibold text-slate-400 mt-2">Số đo mang tính tham khảo. Nếu bạn nằm giữa hai size, hãy chọn size lớn hơn để thoải mái hơn.</p>
            </div>
        </div>
        </template>
    </div>

    <script>
        function productDetailData(config) {
            return {
                productId: config.productId,
                basePrice: config.basePrice,
                discountPercent: config.discountPercent,
                totalStock: config.totalStock,
                variants: config.variants || [],
                gallery: config.gallery || [],
                mainImg: (config.gallery && config.gallery[0]) ? config.gallery[0] : '',
                isLiked: config.isLiked,
                isAuthenticated: config.isAuthenticated,
                csrfToken: config.csrfToken,

                selectedColor: '',
                selectedSize: '',
                quantity: 1,
                activeTab: 'detail',
                showSizeGuide: false,

                // Tư vấn size (tính ở server: POST /api/size-advice, số đo được lưu vào hồ sơ)
                sizeAdvice: config.sizeAdvice || { enabled: false },
                adviceUrl: config.adviceUrl,
                bodyGender: config.sizeAdvice?.profile?.gender || 'male',
                bodyHeight: config.sizeAdvice?.profile?.height || '',
                bodyWeight: config.sizeAdvice?.profile?.weight || '',
                bodyFit: config.sizeAdvice?.profile?.fit || 'regular',
                advice: null,
                adviceLoading: false,
                adviceError: '',

                init() {
                    if (this.variants.length > 0) {
                        const firstInStock = this.variants.find(v => v.quantity > 0) || this.variants[0];
                        this.selectedColor = firstInStock.color;
                        this.selectedSize = firstInStock.size;
                    }
                    if (this.sizeAdvice.enabled && this.sizeAdvice.has_profile) {
                        this.fetchAdvice(false, true); // đã lưu số đo -> gợi ý sẵn, không lưu lại, không báo lỗi
                    }
                },

                get uniqueColors() {
                    return [...new Set(this.variants.map(v => v.color).filter(Boolean))];
                },

                get uniqueSizes() {
                    return [...new Set(this.variants.map(v => v.size).filter(Boolean))];
                },

                get currentVariant() {
                    if (!this.variants.length) return null;
                    return this.variants.find(v => v.color === this.selectedColor && v.size === this.selectedSize)
                        || this.variants.find(v => v.color === this.selectedColor)
                        || this.variants[0];
                },

                get selectedVariantId() {
                    return this.currentVariant ? this.currentVariant.id : null;
                },

                get availableStock() {
                    if (this.currentVariant) {
                        return Math.max(0, Number(this.currentVariant.quantity || 0));
                    }
                    return Math.max(0, Number(this.totalStock || 0));
                },

                get currentSku() {
                    return this.currentVariant?.sku || '{{ $product->sku ?? "SP-" . $product->id }}';
                },

                get currentOriginalPrice() {
                    return this.currentVariant ? Number(this.currentVariant.price) : Number(this.basePrice);
                },

                get currentFinalPrice() {
                    const orig = this.currentOriginalPrice;
                    return this.discountPercent > 0 ? (orig * (100 - this.discountPercent) / 100) : orig;
                },

                selectColor(color) {
                    this.selectedColor = color;
                    const match = this.variants.find(v => v.color === color && v.size === this.selectedSize && v.quantity > 0)
                        || this.variants.find(v => v.color === color && v.quantity > 0)
                        || this.variants.find(v => v.color === color);
                    if (match) {
                        this.selectedSize = match.size;
                    }
                    if (this.quantity > this.availableStock) {
                        this.quantity = Math.max(1, this.availableStock);
                    }
                },

                selectSize(size) {
                    if (!this.isSizeAvailable(size)) return;
                    this.selectedSize = size;
                    if (this.quantity > this.availableStock) {
                        this.quantity = Math.max(1, this.availableStock);
                    }
                },

                isSizeAvailable(size) {
                    if (!this.variants.length) return true;
                    return this.variants.some(v => v.color === this.selectedColor && v.size === size && v.quantity > 0);
                },

                getColorHex(colorName) {
                    const name = (colorName || '').toLowerCase();
                    if (name.includes('đen')) return '#111827';
                    if (name.includes('trắng')) return '#F8FAFC';
                    if (name.includes('đỏ')) return '#C1121F';
                    if (name.includes('xanh dương') || name.includes('navy')) return '#1D4ED8';
                    if (name.includes('xanh lá') || name.includes('rêu')) return '#15803D';
                    if (name.includes('nâu')) return '#78350F';
                    if (name.includes('be') || name.includes('kem')) return '#E7E5E4';
                    if (name.includes('xám') || name.includes('ghi')) return '#6B7280';
                    if (name.includes('vàng')) return '#EAB308';
                    if (name.includes('hồng')) return '#EC4899';
                    return '#94A3B8';
                },

                formatMoney(amount) {
                    return new Intl.NumberFormat('vi-VN').format(Math.round(amount)) + 'đ';
                },

                // ---------- Tư vấn size
                get chartGender() {
                    return this.sizeAdvice.gender || this.bodyGender || 'male';
                },

                get chartRows() {
                    return (this.sizeAdvice.charts || {})[this.chartGender] || [];
                },

                // Kết quả đối chiếu tồn kho cho màu đang chọn
                get currentAdvice() {
                    const colors = this.advice?.product?.colors;
                    if (!colors || Array.isArray(colors)) return null;
                    return colors[this.selectedColor] || Object.values(colors)[0] || null;
                },

                get adviceFits() {
                    return !!(this.currentAdvice && this.currentAdvice.available && this.currentAdvice.size === this.selectedSize);
                },

                get hintSize() {
                    const a = this.currentAdvice;
                    return a && a.size && a.size !== this.selectedSize ? a.size : '';
                },

                openSizeGuide() {
                    this.showSizeGuide = true;
                    this.adviceError = '';
                    if (!this.advice && this.bodyHeight && this.bodyWeight) {
                        this.fetchAdvice(false, true);
                    }
                },

                setBodyGender(g) {
                    this.bodyGender = g;
                    this.advice = null;
                    if (this.bodyHeight && this.bodyWeight) this.fetchAdvice(false, true);
                },

                setFit(f) {
                    this.bodyFit = f;
                    if (this.advice) this.fetchAdvice(true, true);
                },

                async fetchAdvice(save = true, silent = false) {
                    const h = parseInt(this.bodyHeight, 10);
                    const w = parseInt(this.bodyWeight, 10);
                    if (!h || !w) {
                        if (!silent) this.adviceError = 'Vui lòng nhập chiều cao và cân nặng.';
                        return;
                    }
                    if (h < 120 || h > 220) { if (!silent) this.adviceError = 'Chiều cao hợp lệ từ 120 đến 220 cm.'; return; }
                    if (w < 30 || w > 160) { if (!silent) this.adviceError = 'Cân nặng hợp lệ từ 30 đến 160 kg.'; return; }

                    this.adviceLoading = true;
                    if (!silent) this.adviceError = '';

                    try {
                        const res = await fetch(this.adviceUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken
                            },
                            body: JSON.stringify({
                                gender: this.chartGender,
                                height: h,
                                weight: w,
                                fit: this.bodyFit,
                                product_id: this.productId,
                                save: save
                            })
                        });
                        const data = await res.json().catch(() => ({}));

                        if (!res.ok || !data.success) {
                            if (!silent) {
                                this.adviceError = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Không thể tư vấn size lúc này.');
                                this.advice = null;
                            }
                            return;
                        }
                        this.advice = data;
                    } catch (e) {
                        if (!silent) this.adviceError = 'Lỗi kết nối máy chủ, vui lòng thử lại.';
                    } finally {
                        this.adviceLoading = false;
                    }
                },

                // Chọn size đã được đối chiếu với tồn kho của màu đang chọn
                applyHint() {
                    const a = this.currentAdvice;
                    if (!a || !a.size) return;
                    this.selectedSize = a.size;
                    this.showSizeGuide = false;
                    if (this.quantity > this.availableStock) {
                        this.quantity = Math.max(1, this.availableStock);
                    }
                },

                // Đổi sang màu khác còn đúng size được gợi ý
                pickOtherColor(color) {
                    this.selectColor(color);
                    const a = this.advice?.product?.colors?.[color];
                    if (a && a.size) this.selectedSize = a.size;
                    this.showSizeGuide = false;
                    if (this.quantity > this.availableStock) {
                        this.quantity = Math.max(1, this.availableStock);
                    }
                },

                async toggleWishlist() {
                    if (!this.isAuthenticated) {
                        window.location.href = '{{ route('login') }}';
                        return;
                    }
                    try {
                        const res = await fetch(`/profile/wishlist/toggle/${this.productId}`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': this.csrfToken,
                                'Accept': 'application/json'
                            }
                        });
                        if (res.ok) {
                            this.isLiked = !this.isLiked;
                        }
                    } catch (e) {
                        console.error(e);
                    }
                }
            };
        }
    </script>
</x-storefront.layout>