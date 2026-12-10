@php
    $initialCartCount = 0;
    if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Schema::hasTable('carts') && \Illuminate\Support\Facades\Schema::hasTable('cart_items')) {
        $cart = \Illuminate\Support\Facades\DB::table('carts')
            ->where('user_id', \Illuminate\Support\Facades\Auth::id())
            ->first();
        if ($cart) {
            $initialCartCount = (int) \Illuminate\Support\Facades\DB::table('cart_items')
                ->where('cart_id', $cart->id)
                ->sum('quantity');
        }
    } elseif (session()->has('guest_cart')) {
        $initialCartCount = (int) collect(session()->get('guest_cart', []))->sum('qty');
    }
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>RedCherry Fashion | Local Brand Thế Hệ Mới</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
    document.addEventListener('alpine:init', () => {
        Alpine.store('auth', {
            isLoggedIn: @json(Auth::check()),
            user: {
                name: @json(Auth::check() ? Auth::user()->name : ''),
                email: @json(Auth::check() ? Auth::user()->email : ''),
                id: @json(Auth::check() ? Auth::user()->id : null),
                phone: @json(Auth::check() ? (Auth::user()->phone ?? '') : ''),
                address: @json(Auth::check() ? (Auth::user()->address ?? '') : '')
            },
            logout() {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '/logout';
                const csrfToken = document.createElement('input');
                csrfToken.type = 'hidden';
                csrfToken.name = '_token';
                csrfToken.value = '{{ csrf_token() }}';
                form.appendChild(csrfToken);
                document.body.appendChild(form);
                form.submit();
            }
        });

        Alpine.store('cart', {
            count: @json($initialCartCount),
            setCount(newCount) {
                this.count = Math.max(0, Number(newCount || 0));
                const cartIcon = document.getElementById('header-cart-icon');
                if (cartIcon) {
                    cartIcon.classList.add('scale-125', 'text-[#C1121F]');
                    setTimeout(() => cartIcon.classList.remove('scale-125', 'text-[#C1121F]'), 300);
                }
            }
        });
    });

    window.playFlyToCart = function(event) {
        if (!event || !event.currentTarget) return;
        const button = event.currentTarget;
        const cartIcon = document.getElementById('header-cart-icon');
        if (!cartIcon) return;

        const btnRect = button.getBoundingClientRect();
        const cartRect = cartIcon.getBoundingClientRect();

        const flyingIcon = document.createElement('div');
        flyingIcon.innerHTML = `<svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>`;
        flyingIcon.style.position = 'fixed';
        flyingIcon.style.top = (btnRect.top + btnRect.height / 2 - 20) + 'px';
        flyingIcon.style.left = (btnRect.left + btnRect.width / 2 - 20) + 'px';
        flyingIcon.style.width = '40px';
        flyingIcon.style.height = '40px';
        flyingIcon.style.backgroundColor = '#FFB703';
        flyingIcon.style.borderRadius = '50%';
        flyingIcon.style.display = 'flex';
        flyingIcon.style.alignItems = 'center';
        flyingIcon.style.justifyContent = 'center';
        flyingIcon.style.zIndex = '99999';
        flyingIcon.style.transition = 'all 0.6s cubic-bezier(0.25, 1, 0.5, 1)';
        flyingIcon.style.pointerEvents = 'none';
        flyingIcon.style.boxShadow = '0 10px 15px -3px rgba(0,0,0,0.2)';

        document.body.appendChild(flyingIcon);

        setTimeout(() => {
            flyingIcon.style.top = cartRect.top + 'px';
            flyingIcon.style.left = cartRect.left + 'px';
            flyingIcon.style.width = '24px';
            flyingIcon.style.height = '24px';
            flyingIcon.style.opacity = '0';
        }, 10);

        setTimeout(() => {
            flyingIcon.remove();
        }, 600);
    };

    window.rcAddToCart = async function({ productId, variantId = null, quantity = 1, goTo = null, event = null }) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

        try {
            const res = await fetch('{{ route('cart.add') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    product_id: Number(productId),
                    variant_id: variantId ? Number(variantId) : null,
                    quantity: Math.max(1, Number(quantity || 1))
                })
            });

            const data = await res.json();
            if (!res.ok) {
                alert(data.message || 'Không thể thêm vào giỏ hàng.');
                return;
            }

            if (!goTo && event) {
                window.playFlyToCart(event);
            }

            if (window.Alpine && Alpine.store('cart') && typeof data.cart_count !== 'undefined') {
                Alpine.store('cart').setCount(data.cart_count);
            }

            if (goTo) {
                window.location.href = goTo;
            }
        } catch (err) {
            alert('Lỗi kết nối máy chủ khi cập nhật giỏ hàng.');
        }
    };
</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex flex-col min-h-screen relative">
    <x-storefront.header />
    <main class="flex-grow pt-18 pb-20">
        {{ $slot }}
    </main>
    <x-storefront.footer />
    <x-storefront.chatbot />
</body>
</html>