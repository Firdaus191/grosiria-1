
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

    <div id="grosiria-toast" class="fixed right-4 top-4 z-[100] hidden w-[min(92vw,26rem)] rounded-xl border border-red-200 bg-white p-4 text-sm text-red-900 shadow-xl" role="alert" aria-live="polite">
        <div class="flex items-start gap-3">
            <i id="grosiria-toast-icon" class="ph ph-warning-circle mt-0.5 text-xl text-red-600" aria-hidden="true"></i>
            <p id="grosiria-toast-message" class="flex-1 font-medium"></p>
            <button type="button" class="rounded p-1 text-slate-400 hover:bg-slate-100" aria-label="Tutup notifikasi" onclick="window.grosiriaToastClose()">
                <i class="ph ph-x" aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <div id="grosiria-confirm" class="fixed inset-0 z-[110] hidden items-center justify-center bg-slate-950/50 p-4" role="alertdialog" aria-modal="true" aria-labelledby="grosiria-confirm-title" aria-describedby="grosiria-confirm-message">
        <section class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
            <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-700">
                <i class="ph ph-question text-2xl" aria-hidden="true"></i>
            </div>
            <h2 id="grosiria-confirm-title" class="text-lg font-extrabold text-slate-900"></h2>
            <p id="grosiria-confirm-message" class="mt-2 text-sm leading-6 text-slate-600"></p>
            <div class="mt-6 flex justify-end gap-3">
                <button id="grosiria-confirm-cancel" type="button" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">Batal</button>
                <button id="grosiria-confirm-accept" type="button" class="rounded-xl bg-red-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-red-800">Ya, lanjutkan</button>
            </div>
        </section>
    </div>

    <!-- Alpine JS -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Swiper JS -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>


<script>
let grosiriaToastTimer;

window.grosiriaToast = function (message, type = 'error') {
    const toast = document.getElementById('grosiria-toast');
    const icon = document.getElementById('grosiria-toast-icon');
    const text = document.getElementById('grosiria-toast-message');
    const success = type === 'success';

    toast.className = `fixed right-4 top-4 z-[100] w-[min(92vw,26rem)] rounded-xl border p-4 text-sm shadow-xl ${success ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-red-200 bg-white text-red-900'}`;
    icon.className = `ph ${success ? 'ph-check-circle text-emerald-600' : 'ph-warning-circle text-red-600'} mt-0.5 text-xl`;
    text.textContent = message;

    window.clearTimeout(grosiriaToastTimer);
    grosiriaToastTimer = window.setTimeout(window.grosiriaToastClose, 4500);
};

window.grosiriaToastClose = function () {
    document.getElementById('grosiria-toast')?.classList.add('hidden');
};

window.grosiriaConfirmAction = function (options) {
    const modal = document.getElementById('grosiria-confirm');
    const title = document.getElementById('grosiria-confirm-title');
    const message = document.getElementById('grosiria-confirm-message');
    const cancel = document.getElementById('grosiria-confirm-cancel');
    const accept = document.getElementById('grosiria-confirm-accept');

    title.textContent = options.title || 'Konfirmasi tindakan';
    message.textContent = options.message || 'Apakah Anda yakin ingin melanjutkan?';
    accept.textContent = options.confirmLabel || 'Ya, lanjutkan';
    modal.classList.remove('hidden');
    modal.classList.add('flex');

    cancel.onclick = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };
    accept.onclick = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        options.onConfirm?.();
    };
};

window.grosiriaConfirm = function (form) {
    if (form.dataset.confirmed === 'true') {
        delete form.dataset.confirmed;
        return true;
    }

    window.grosiriaConfirmAction({
        title: form.dataset.confirmTitle,
        message: form.dataset.confirmMessage,
        confirmLabel: form.dataset.confirmLabel,
        onConfirm: () => {
            form.dataset.confirmed = 'true';
            form.requestSubmit();
        },
    });
    return false;
};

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
                window.grosiriaToast(result.message || 'Gagal memperbarui keranjang.');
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
            window.grosiriaToast('Tidak dapat menghubungi server. Silakan coba lagi.');
        }
    });
});
</script>

    @stack('scripts')

</body>
</html>
