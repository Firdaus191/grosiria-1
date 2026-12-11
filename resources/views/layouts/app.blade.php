
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Grosiria — E-Grocery')</title>

    <meta name="description" content="Grosiria E-Grocery dan Member Loyalty">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>

    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #F5F6F8;
        }

        [x-cloak] {
            display: none !important;
        }

        :root {
            --alfa-red: #D00B0B;
            --alfa-navy: #1E3A8A;
        }
    </style>

    @stack('styles')
</head>

<body class="text-slate-800 antialiased">

    <!-- Navbar -->
    @include('components.navbar')

    <!-- Main Content -->
    <main class="min-h-screen">
        @yield('content')
    </main>

    <!-- Footer -->
    @include('components.footer')

    <!-- Alpine JS -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Swiper JS -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>


<script>
document.addEventListener('DOMContentLoaded', function () {
    window.addEventListener('add-to-cart', async function (event) {
        const detail = event.detail;

        try {
            const response = await fetch(@json(route('cart.update')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector(
                        'meta[name="csrf-token"]'
                    ).content
                },
                body: JSON.stringify({
                    product_id: detail.product_id,
                    delta: detail.delta
                })
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                alert(result.message || 'Gagal memperbarui keranjang.');
                return;
            }

            // Perbarui jumlah pada kartu produk
            window.dispatchEvent(new CustomEvent('cart-item-updated', {
                detail: {
                    product_id: detail.product_id,
                    quantity: result.quantity
                }
            }));

            // Perbarui badge navbar
            const badge = document.getElementById('navbar-cart-count');

            if (badge) {
                badge.textContent = result.cart_count;
                badge.classList.toggle('hidden', result.cart_count <= 0);
                badge.classList.toggle('flex', result.cart_count > 0);
            }
            if (window.location.pathname === '/checkout') {
    window.location.reload();
}

        } catch (error) {
            console.error('Cart error:', error);
            alert('Tidak dapat menghubungi server. Silakan coba lagi.');
        }
    });
});
</script>

    @stack('scripts')

</body>
</html>
