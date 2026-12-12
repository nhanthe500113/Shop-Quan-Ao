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
        $fallbackImg = 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?q=80&w=400';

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

        $wishlistedSet = array_flip($wishlistedIds ?? []);
        $currentSort = $sort ?? 'latest';
        $nextPriceSort = $currentSort === 'price_asc'
            ? 'price_desc'
            : ($currentSort === 'price_desc' ? 'latest' : 'price_asc');
    @endphp

    <div class="max-w-[1400px] w-full mx-auto px-4 sm:px-6 mt-4 pb-24"
         x-data="{
            mobileFilterOpen: false,
            isAuthenticated: {{ Auth::check() ? 'true' : 'false' }},
            csrfToken: '{{ csrf_token() }}',

            async toggleWish(productId, state) {
                if (!this.isAuthenticated) {
                    window.location.href = '{{ route('login') }}';
                    return;
                }
                try {
                    const res = await fetch(`/profile/wishlist/toggle/${productId}`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json'
                        }
                    });
                    if (res.ok) {
                        state.liked = !state.liked;
                    }
                } catch (e) {
                    console.error(e);
                }
            }
         }">

        <nav class="flex items-center gap-1.5 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-5">
            <a href="/" class="hover:text-[#C1121F] transition-colors">Trang Chủ</a>
            <span>/</span>
            <span class="text-[#C1121F]">{{ $currentSort === 'bestseller' ? 'Sản Phẩm Bán Chạy' : 'Tất Cả Sản Phẩm' }}</span>
        </nav>

        <div class="flex flex-col lg:flex-row gap-5 lg:gap-6 items-start relative">

            <!-- Sidebar Bộ Lọc Desktop -->
            <aside class="hidden lg:flex flex-col w-[230px] shrink-0 bg-white rounded-xl p-4 shadow-sm border border-slate-100 sticky top-24">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2 mb-3">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-900" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 01-.659 1.591l-5.432 5.432a2.25 2.25 0 00-.659 1.591v2.927a2.25 2.25 0 01-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 00-.659-1.591L3.659 7.409A2.25 2.25 0 013 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0112 3z"></path>
                        </svg>
                        <h2 class="font-black text-[12px] uppercase tracking-wider text-slate-900">BỘ LỌC</h2>
                    </div>
                    <a href="/products" class="text-[10px] font-bold text-[#C1121F] hover:underline">Đặt lại</a>
                </div>

                <form method="GET" action="/products" id="desktopFilterForm" class="space-y-4">
                    @if ($currentSort !== 'latest')
                        <input type="hidden" name="sort" value="{{ $currentSort }}">
                    @endif
                    @if (($perPage ?? 15) !== 15)
                        <input type="hidden" name="per_page" value="{{ $perPage }}">
                    @endif

                    <div>
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-wider block mb-1">Tìm kiếm</label>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Tên hoặc mã SKU..."
                            class="w-full bg-slate-50 border border-slate-200 text-[11px] font-semibold text-slate-800 rounded-md px-2.5 py-1.5 outline-none focus:border-[#C1121F] transition-colors">
                    </div>

                    <div>
                        <a href="/products{{ $currentSort !== 'latest' ? '?sort=' . $currentSort : '' }}"
                        class="flex items-center gap-2.5 py-1.5 mb-2 group border-b border-slate-50">
                            <input type="checkbox"
                                {{ (isset($categoryIds) && $categoryIds->isEmpty()) && (($genderParam ?? 'all') === 'all') && is_null($minPrice ?? null) && is_null($maxPrice ?? null) && !request()->filled('q') && empty($brandId ?? null) && empty($colorParam ?? null) && empty($sizeParam ?? null) ? 'checked' : '' }}
                                onchange="window.location.href = this.closest('a').href"
                                class="w-3.5 h-3.5 rounded border-slate-300 text-[#C1121F] focus:ring-[#C1121F] accent-[#C1121F] cursor-pointer">
                            <span class="font-black text-xs text-[#C1121F] group-hover:underline">Tất cả sản phẩm</span>
                        </a>

                        <div class="grid grid-cols-3 gap-1.5 my-2.5">
                            <label class="cursor-pointer relative">
                                <input type="radio" name="gender" value="all" {{ ($genderParam ?? 'all') === 'all' ? 'checked' : '' }}
                                    onchange="this.form.submit()" class="peer sr-only">
                                <div class="py-1 text-center rounded-md border text-[10px] font-bold transition-all peer-checked:bg-slate-800 peer-checked:text-white peer-checked:border-slate-800 border-slate-200 text-slate-600 hover:border-slate-400">
                                    Tất cả
                                </div>
                            </label>
                            <label class="cursor-pointer relative">
                                <input type="radio" name="gender" value="nam" {{ ($genderParam ?? 'all') === 'nam' ? 'checked' : '' }}
                                    onchange="this.form.submit()" class="peer sr-only">
                                <div class="py-1 text-center rounded-md border text-[10px] font-bold transition-all peer-checked:bg-[#0068FF] peer-checked:text-white peer-checked:border-[#0068FF] border-slate-200 text-slate-600 hover:border-[#0068FF]">
                                    Nam
                                </div>
                            </label>
                            <label class="cursor-pointer relative">
                                <input type="radio" name="gender" value="nu" {{ ($genderParam ?? 'all') === 'nu' ? 'checked' : '' }}
                                    onchange="this.form.submit()" class="peer sr-only">
                                <div class="py-1 text-center rounded-md border text-[10px] font-bold transition-all peer-checked:bg-pink-500 peer-checked:text-white peer-checked:border-pink-500 border-slate-200 text-slate-600 hover:border-pink-500">
                                    Nữ
                                </div>
                            </label>
                        </div>

                        <ul class="space-y-1 text-[11px] font-bold text-slate-700 mt-3 max-h-48 overflow-y-auto hide-scroll">
                            @forelse ($categories as $category)
                                @php
                                    $isChecked = isset($categoryIds) && $categoryIds->contains($category->id);
                                @endphp
                                <li>
                                    <label class="flex items-center gap-2 cursor-pointer py-1 group">
                                        <input type="checkbox" name="categories[]" value="{{ $category->id }}"
                                            {{ $isChecked ? 'checked' : '' }}
                                            onchange="this.form.submit()"
                                            class="w-3.5 h-3.5 rounded border-slate-300 text-[#C1121F] focus:ring-[#C1121F] accent-[#C1121F]">
                                        <span class="group-hover:text-[#C1121F] transition-colors {{ $isChecked ? 'text-[#C1121F]' : '' }}">
                                            {{ $category->name }}
                                        </span>
                                    </label>
                                </li>
                            @empty
                                <li class="text-[11px] text-slate-400 font-semibold">Chưa có danh mục nào.</li>
                            @endforelse
                        </ul>
                    </div>

                    @if (($brands ?? collect())->isNotEmpty())
                        <div class="h-px w-full bg-slate-100"></div>
                        <div>
                            <h3 class="font-black text-[10px] text-slate-400 uppercase tracking-wider mb-1.5">Thương hiệu</h3>
                            <select name="brand" onchange="this.form.submit()"
                                    class="w-full bg-slate-50 border border-slate-200 text-[11px] font-bold text-slate-800 rounded-md px-2 py-1.5 outline-none focus:border-[#C1121F] transition-colors">
                                <option value="">Tất cả thương hiệu</option>
                                @foreach ($brands as $b)
                                    <option value="{{ $b->id }}" {{ (string) ($brandId ?? '') === (string) $b->id ? 'selected' : '' }}>
                                        {{ $b->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if (($colors ?? collect())->isNotEmpty() || ($sizes ?? collect())->isNotEmpty())
                        <div class="h-px w-full bg-slate-100"></div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <div>
                                <label class="text-[10px] font-black text-slate-400 uppercase tracking-wider block mb-1">Màu sắc</label>
                                <select name="color" onchange="this.form.submit()"
                                        class="w-full bg-slate-50 border border-slate-200 text-[10px] font-bold text-slate-800 rounded-md px-1.5 py-1.5 outline-none focus:border-[#C1121F] transition-colors">
                                    <option value="">Tất cả</option>
                                    @foreach ($colors as $c)
                                        <option value="{{ $c }}" {{ ($colorParam ?? '') === $c ? 'selected' : '' }}>
                                            {{ $c }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="text-[10px] font-black text-slate-400 uppercase tracking-wider block mb-1">Size</label>
                                <select name="size" onchange="this.form.submit()"
                                        class="w-full bg-slate-50 border border-slate-200 text-[10px] font-bold text-slate-800 rounded-md px-1.5 py-1.5 outline-none focus:border-[#C1121F] transition-colors">
                                    <option value="">Tất cả</option>
                                    @foreach ($sizes as $s)
                                        <option value="{{ $s }}" {{ ($sizeParam ?? '') === $s ? 'selected' : '' }}>
                                            {{ $s }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endif

                    <div class="h-px w-full bg-slate-100"></div>

                    <div>
                        <h3 class="font-black text-[10px] text-slate-400 uppercase tracking-wider mb-2">Khoảng giá (đ)</h3>
                        <div class="flex items-center gap-1.5 mb-2.5">
                            <input type="number" name="min_price" value="{{ $minPrice ?? '' }}" placeholder="Từ"
                                class="w-full bg-slate-50 border border-slate-200 text-[10px] font-bold text-slate-800 rounded-md px-2 py-1.5 outline-none focus:border-[#C1121F] transition-colors">
                            <span class="text-slate-400 font-bold">-</span>
                            <input type="number" name="max_price" value="{{ $maxPrice ?? '' }}" placeholder="Đến"
                                class="w-full bg-slate-50 border border-slate-200 text-[10px] font-bold text-slate-800 rounded-md px-2 py-1.5 outline-none focus:border-[#C1121F] transition-colors">
                        </div>
                        <button type="submit"
                                class="w-full bg-slate-900 hover:bg-black text-white text-[10px] font-black uppercase tracking-widest py-1.5 rounded-md transition-colors cursor-pointer">
                            Áp Dụng
                        </button>
                    </div>
                </form>
            </aside>

            <!-- Khu vực Danh sách sản phẩm -->
            <div class="flex-1 w-full min-w-0">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                            {{ $currentSort === 'bestseller' ? 'Sản phẩm bán chạy' : 'Danh sách sản phẩm' }}
                            <span class="text-sm text-slate-400 font-bold ml-1">({{ $products->total() }})</span>
                        </h1>
                        @if ($products->total() > 0)
                            <p class="text-[11px] font-semibold text-slate-400 mt-0.5">
                                Hiển thị {{ $products->firstItem() }}–{{ $products->lastItem() }} trong tổng số {{ $products->total() }} sản phẩm
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2 self-end sm:self-auto w-full sm:w-auto">
                        <button type="button" @click="mobileFilterOpen = true" class="lg:hidden flex items-center justify-center gap-1.5 bg-white border border-slate-200 text-slate-700 font-bold text-xs px-3 py-2 rounded-xl flex-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 01-.659 1.591l-5.432 5.432a2.25 2.25 0 00-.659 1.591v2.927a2.25 2.25 0 01-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 00-.659-1.591L3.659 7.409A2.25 2.25 0 013 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0112 3z"></path></svg>
                            Bộ lọc
                        </button>

                        <div class="flex items-center gap-2">
                            <a href="{{ request()->fullUrlWithQuery(['sort' => 'latest', 'page' => 1]) }}"
                               class="px-3 py-2 rounded-lg text-xs font-bold border transition-colors flex items-center justify-center whitespace-nowrap select-none {{ $currentSort === 'latest' ? 'bg-[#C1121F] text-white border-[#C1121F] shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300' }}">
                                Mới nhất
                            </a>

                            <a href="{{ request()->fullUrlWithQuery(['sort' => 'bestseller', 'page' => 1]) }}"
                               class="px-3 py-2 rounded-lg text-xs font-bold border transition-colors flex items-center justify-center whitespace-nowrap select-none {{ $currentSort === 'bestseller' ? 'bg-[#C1121F] text-white border-[#C1121F] shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300' }}">
                                Bán chạy
                            </a>

                            <a href="{{ request()->fullUrlWithQuery(['sort' => $nextPriceSort, 'page' => 1]) }}"
                               class="flex items-center justify-between gap-1.5 px-3 py-2 rounded-lg text-xs font-bold border transition-colors whitespace-nowrap select-none {{ in_array($currentSort, ['price_asc', 'price_desc'], true) ? 'bg-[#C1121F] text-white border-[#C1121F] shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300' }}">
                                <span>Giá</span>
                                @if ($currentSort === 'price_asc')
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75L12 3m0 0l3.75 3.75M12 3v18"></path></svg>
                                @elseif ($currentSort === 'price_desc')
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25L12 21m0 0l-3.75-3.75M12 21V3"></path></svg>
                                @else
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5L7.5 3m0 0L12 7.5M7.5 3v13.5m13.5 0L16.5 21m0 0L12 16.5m4.5 4.5V7.5"></path></svg>
                                @endif
                            </a>

                            <select onchange="window.location.href = this.value"
                                    aria-label="Số sản phẩm mỗi trang"
                                    class="hidden sm:block bg-white border border-slate-200 text-slate-700 text-xs font-bold rounded-lg px-2.5 py-2 outline-none focus:border-[#C1121F] cursor-pointer">
                                @foreach ([10, 15, 20, 30] as $sizeOpt)
                                    <option value="{{ request()->fullUrlWithQuery(['per_page' => $sizeOpt, 'page' => 1]) }}" {{ ($perPage ?? 15) === $sizeOpt ? 'selected' : '' }}>
                                        {{ $sizeOpt }} / trang
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Lưới sản phẩm -->
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-4 xl:grid-cols-5 gap-3">
                    @forelse ($products as $product)
                        @php
                            $imageUrl = $resolveImage($product->image);
                            $discount = (int) ($product->promotion?->discount_percent ?? 0);
                            $finalPrice = $discount > 0
                                ? $product->price * (100 - $discount) / 100
                                : $product->price;
                            $isLiked = isset($wishlistedSet[$product->id]);
                            $detailUrl = route('product.show', $product->id);
                        @endphp
                        <div @click="window.location.href='{{ $detailUrl }}'"
                             class="bg-white rounded-xl p-2 sm:p-2.5 shadow-sm hover:shadow-md transition-all duration-300 border border-slate-100 group flex flex-col cursor-pointer min-w-0">
                            <div class="relative overflow-hidden rounded-lg bg-slate-50 aspect-[4/5] mb-2 shrink-0">
                                <div class="absolute top-1.5 left-1.5 flex gap-1 z-10">
                                    <span class="bg-[#C1121F] text-white text-[9px] font-black px-1.5 py-0.5 rounded shadow-sm">
                                        {{ $currentSort === 'bestseller' ? 'Best' : 'Hot' }}
                                    </span>
                                    @if ($discount > 0)
                                        <span class="bg-purple-500 text-white text-[9px] font-black px-1.5 py-0.5 rounded shadow-sm">-{{ $discount }}%</span>
                                    @endif
                                </div>

                                <button type="button"
                                        x-data="{ liked: {{ $isLiked ? 'true' : 'false' }} }"
                                        @click.stop="toggleWish({{ $product->id }}, $data)"
                                        class="absolute top-2 right-2 w-8 h-8 bg-white rounded-full flex items-center justify-center shadow-md z-10 transition-all"
                                        :class="liked ? 'text-[#C1121F]' : 'text-slate-500 hover:text-[#C1121F]'">
                                    <svg x-show="!liked" class="w-4 h-4 transition-transform hover:scale-110" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                                    </svg>
                                    <svg x-show="liked" style="display: none;" class="w-4 h-4 scale-110" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"></path>
                                    </svg>
                                </button>

                                <img src="{{ $imageUrl }}" alt="{{ $product->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" onerror="this.onerror=null;this.src='{{ $fallbackImg }}';">

                                {{-- Đồng bộ giỏ hàng & mua ngay đưa đến trang chi tiết sản phẩm --}}
                                <div class="absolute inset-x-0 bottom-0 p-1.5 flex gap-1 translate-y-full opacity-0 group-hover:translate-y-0 group-hover:opacity-100 transition-all duration-300 ease-out bg-gradient-to-t from-black/60 to-transparent pt-8">
                                    <a href="{{ $detailUrl }}"
                                       @click.stop
                                       title="Chọn phân loại & thêm vào giỏ"
                                       class="w-7 h-7 bg-white text-slate-900 rounded-md hover:bg-slate-100 flex justify-center items-center shrink-0 shadow-sm cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                                    </a>
                                    <a href="{{ $detailUrl }}"
                                       @click.stop
                                       class="flex-1 flex items-center justify-center bg-[#C1121F] text-white font-black text-[9px] py-1 rounded-md hover:bg-red-800 shadow-sm uppercase tracking-wide cursor-pointer">
                                        Mua Ngay
                                    </a>
                                </div>
                            </div>

                            <div class="px-0.5 flex flex-col flex-grow justify-end min-w-0">
                                <h3 class="font-bold text-slate-800 text-[11px] line-clamp-1 mb-1 group-hover:text-[#C1121F] transition-colors">{{ $product->name }}</h3>
                                <p class="text-[10px] text-slate-400 mb-1 line-clamp-1">
                                    {{ $product->category?->name ?? 'Chưa phân loại' }}
                                    @if ($product->brand)
                                        • {{ $product->brand->name }}
                                    @endif
                                </p>
                                <div class="flex flex-col leading-none">
                                    <div class="flex items-baseline gap-1.5">
                                        <span class="text-[#C1121F] font-black text-[13px]">{{ number_format($finalPrice, 0, ',', '.') }}đ</span>
                                        @if ($discount > 0)
                                            <span class="text-slate-400 line-through text-[9px] font-semibold">{{ number_format($product->price, 0, ',', '.') }}đ</span>
                                        @endif
                                    </div>
                                    <span class="text-slate-400 text-[9px] font-semibold mt-0.5">{{ $product->quantity }} còn hàng</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full rounded-xl border border-dashed border-slate-200 bg-white p-8 text-center space-y-3">
                            <p class="text-sm font-semibold text-slate-500">Không có sản phẩm nào phù hợp với bộ lọc hiện tại.</p>
                            <a href="/products" class="inline-block bg-[#C1121F] text-white text-xs font-black px-4 py-2 rounded-lg hover:bg-red-800 transition-colors">
                                Đặt lại bộ lọc
                            </a>
                        </div>
                    @endforelse
                </div>

                <!-- Phân trang (Trang trước / Chọn số trang / Trang sau) -->
                @if ($products->hasPages())
                    @php
                        $currentPage = $products->currentPage();
                        $lastPage = $products->lastPage();
                        $startPage = max(1, $currentPage - 2);
                        $endPage = min($lastPage, $currentPage + 2);
                    @endphp
                    <div class="mt-8 flex flex-col sm:flex-row items-center justify-between gap-3 bg-white rounded-2xl px-4 py-3 border border-slate-100 shadow-sm">
                        <p class="text-xs font-semibold text-slate-500">
                            Trang <span class="font-black text-slate-800">{{ $currentPage }}</span> / {{ $lastPage }}
                        </p>

                        <nav aria-label="Phân trang sản phẩm" class="flex items-center flex-wrap justify-center gap-1.5">
                            {{-- Nút Trang trước --}}
                            @if ($products->onFirstPage())
                                <span class="px-3 h-8 flex items-center justify-center gap-1 rounded-lg bg-slate-50 border border-slate-200 text-slate-300 font-bold text-xs cursor-not-allowed select-none">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
                                    <span>Trang trước</span>
                                </span>
                            @else
                                <a href="{{ $products->previousPageUrl() }}" class="px-3 h-8 flex items-center justify-center gap-1 rounded-lg bg-white border border-slate-200 text-slate-700 font-bold text-xs hover:border-[#C1121F] hover:text-[#C1121F] hover:bg-red-50 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
                                    <span>Trang trước</span>
                                </a>
                            @endif

                            {{-- Trang đầu + dấu ... --}}
                            @if ($startPage > 1)
                                <a href="{{ $products->url(1) }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white border border-slate-200 text-slate-700 font-bold text-xs hover:border-[#C1121F] hover:text-[#C1121F] hover:bg-red-50 transition-colors">1</a>
                                @if ($startPage > 2)
                                    <span class="text-slate-400 font-bold px-1 text-xs">...</span>
                                @endif
                            @endif

                            {{-- Các trang lân cận --}}
                            @for ($page = $startPage; $page <= $endPage; $page++)
                                @if ($page === $currentPage)
                                    <span class="w-8 h-8 flex items-center justify-center rounded-lg bg-[#C1121F] text-white font-black text-xs shadow-sm">{{ $page }}</span>
                                @else
                                    <a href="{{ $products->url($page) }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white border border-slate-200 text-slate-700 font-bold text-xs hover:border-[#C1121F] hover:text-[#C1121F] hover:bg-red-50 transition-colors">{{ $page }}</a>
                                @endif
                            @endfor

                            {{-- Dấu ... + Trang cuối --}}
                            @if ($endPage < $lastPage)
                                @if ($endPage < $lastPage - 1)
                                    <span class="text-slate-400 font-bold px-1 text-xs">...</span>
                                @endif
                                <a href="{{ $products->url($lastPage) }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white border border-slate-200 text-slate-700 font-bold text-xs hover:border-[#C1121F] hover:text-[#C1121F] hover:bg-red-50 transition-colors">{{ $lastPage }}</a>
                            @endif

                            {{-- Nút Trang sau --}}
                            @if ($products->hasMorePages())
                                <a href="{{ $products->nextPageUrl() }}" class="px-3 h-8 flex items-center justify-center gap-1 rounded-lg bg-white border border-slate-200 text-slate-700 font-bold text-xs hover:border-[#C1121F] hover:text-[#C1121F] hover:bg-red-50 transition-colors">
                                    <span>Trang sau</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                                </a>
                            @else
                                <span class="px-3 h-8 flex items-center justify-center gap-1 rounded-lg bg-slate-50 border border-slate-200 text-slate-300 font-bold text-xs cursor-not-allowed select-none">
                                    <span>Trang sau</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                                </span>
                            @endif
                        </nav>
                    </div>
                @endif
            </div>
        </div>

        <!-- Drawer Bộ Lọc Mobile -->
        <div x-show="mobileFilterOpen" style="display: none;" class="fixed inset-0 z-[200] lg:hidden flex">
            <div x-show="mobileFilterOpen" x-transition.opacity @click="mobileFilterOpen = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            <div x-show="mobileFilterOpen"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="-translate-x-full"
                 x-transition:enter-end="translate-x-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="translate-x-0"
                 x-transition:leave-end="-translate-x-full"
                 class="relative bg-white w-[290px] max-w-[85vw] h-full overflow-y-auto p-5 z-10 flex flex-col gap-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="font-black text-sm uppercase tracking-wider text-slate-900">Bộ Lọc Sản Phẩm</h2>
                    <button type="button" @click="mobileFilterOpen = false" class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-slate-500">✕</button>
                </div>

                <form method="GET" action="/products" class="space-y-4">
                    <input type="hidden" name="sort" value="{{ $currentSort }}">
                    <div>
                        <label class="text-[11px] font-black text-slate-500 uppercase block mb-1">Từ khóa</label>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Tên hoặc mã SKU..." class="w-full bg-slate-50 border border-slate-200 text-xs font-semibold rounded-lg px-3 py-2">
                    </div>

                    <div>
                        <label class="text-[11px] font-black text-slate-500 uppercase block mb-1.5">Giới tính</label>
                        <select name="gender" class="w-full bg-slate-50 border border-slate-200 text-xs font-bold rounded-lg px-3 py-2">
                            <option value="all" {{ ($genderParam ?? 'all') === 'all' ? 'selected' : '' }}>Tất cả</option>
                            <option value="nam" {{ ($genderParam ?? 'all') === 'nam' ? 'selected' : '' }}>Nam</option>
                            <option value="nu" {{ ($genderParam ?? 'all') === 'nu' ? 'selected' : '' }}>Nữ</option>
                        </select>
                    </div>

                    <div>
                        <label class="text-[11px] font-black text-slate-500 uppercase block mb-1.5">Danh mục</label>
                        <div class="space-y-1.5 max-h-40 overflow-y-auto">
                            @foreach ($categories as $category)
                                <label class="flex items-center gap-2 text-xs font-bold text-slate-700">
                                    <input type="checkbox" name="categories[]" value="{{ $category->id }}" {{ isset($categoryIds) && $categoryIds->contains($category->id) ? 'checked' : '' }} class="accent-[#C1121F]">
                                    <span>{{ $category->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    @if (($brands ?? collect())->isNotEmpty())
                        <div>
                            <label class="text-[11px] font-black text-slate-500 uppercase block mb-1.5">Thương hiệu</label>
                            <select name="brand" class="w-full bg-slate-50 border border-slate-200 text-xs font-bold rounded-lg px-3 py-2">
                                <option value="">Tất cả thương hiệu</option>
                                @foreach ($brands as $b)
                                    <option value="{{ $b->id }}" {{ (string) ($brandId ?? '') === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[11px] font-black text-slate-500 uppercase block mb-1">Màu sắc</label>
                            <select name="color" class="w-full bg-slate-50 border border-slate-200 text-xs font-bold rounded-lg px-2 py-2">
                                <option value="">Tất cả</option>
                                @foreach ($colors as $c)
                                    <option value="{{ $c }}" {{ ($colorParam ?? '') === $c ? 'selected' : '' }}>{{ $c }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-[11px] font-black text-slate-500 uppercase block mb-1">Size</label>
                            <select name="size" class="w-full bg-slate-50 border border-slate-200 text-xs font-bold rounded-lg px-2 py-2">
                                <option value="">Tất cả</option>
                                @foreach ($sizes as $s)
                                    <option value="{{ $s }}" {{ ($sizeParam ?? '') === $s ? 'selected' : '' }}>{{ $s }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="text-[11px] font-black text-slate-500 uppercase block mb-1.5">Khoảng giá (đ)</label>
                        <div class="flex items-center gap-2">
                            <input type="number" name="min_price" value="{{ $minPrice ?? '' }}" placeholder="Từ" class="w-full bg-slate-50 border border-slate-200 text-xs font-bold rounded-lg px-2.5 py-2">
                            <span>-</span>
                            <input type="number" name="max_price" value="{{ $maxPrice ?? '' }}" placeholder="Đến" class="w-full bg-slate-50 border border-slate-200 text-xs font-bold rounded-lg px-2.5 py-2">
                        </div>
                    </div>

                    <div class="flex gap-2 pt-2">
                        <a href="/products" class="flex-1 py-2.5 text-center rounded-xl border border-slate-200 text-xs font-bold text-slate-600">Đặt lại</a>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl bg-[#C1121F] text-white text-xs font-black uppercase">Áp dụng</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-storefront.layout>