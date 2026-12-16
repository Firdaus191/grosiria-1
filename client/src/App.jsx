import React, { useEffect, useState } from 'react';
import { api, errorMessage } from './api.js';
import { Footer, Navbar } from './components/Layout.jsx';
import Account from './pages/Account.jsx';
import { LoginPage, RegisterPage } from './pages/Auth.jsx';
import Checkout from './pages/Checkout.jsx';
import Diagnostics from './pages/Diagnostics.jsx';
import Home from './pages/Home.jsx';
import Loyalty from './pages/Loyalty.jsx';
import Orders from './pages/Orders.jsx';

const pageTitles = {
    '/': 'Grosiria - Belanja Kebutuhan Harian',
    '/catalog': 'Katalog Produk - Grosiria',
    '/account': 'Akun Saya - Grosiria',
    '/checkout': 'Keranjang & Checkout - Grosiria',
    '/orders': 'Lacak Pesanan & Struk - Grosiria',
    '/loyalty': 'G-Poin & Member Loyalty - Grosiria',
    '/login': 'Login - Grosiria',
    '/register': 'Daftar - Grosiria',
    '/diagnostics/uts-users-api': 'Diagnostik API Users - Grosiria',
};

export default function App() {
    const [user, setUser] = useState(null);
    const [cartCount, setCartCount] = useState(0);
    const [categories, setCategories] = useState([]);
    const [simulatedTier, setSimulatedTier] = useState(null);
    const [bootError, setBootError] = useState('');
    const path = window.location.pathname.replace(/\/+$/, '') || '/';
    const isAuthPage = ['/login', '/register'].includes(path);

    useEffect(() => {
        document.title = pageTitles[path] || 'Grosiria — E-Grocery';
    }, [path]);

    useEffect(() => {
        let active = true;

        async function initialize() {
            try {
                const categoryResponse = await api.get('/api/v1/categories');
                if (active) {
                    setCategories(categoryResponse.data.data);
                }

                const userResponse = await api.get('/api/v1/me');
                const currentUser = userResponse.data.data;

                if (active) {
                    setUser(currentUser);
                }

                if (currentUser) {
                    const cartResponse = await api.get('/api/v1/cart');
                    if (active) {
                        setCartCount(cartResponse.data.data.cart_count);
                    }
                }
            } catch (requestError) {
                if (active) {
                    setBootError(errorMessage(requestError));
                }
            }
        }

        initialize();
        return () => { active = false; };
    }, []);

    let page;
    switch (path) {
        case '/login':
            return <LoginPage />;
        case '/register':
            return <RegisterPage />;
        case '/account':
            page = <Account />;
            break;
        case '/checkout':
            page = <Checkout onCartCountChange={setCartCount} />;
            break;
        case '/orders':
            page = <Orders />;
            break;
        case '/loyalty':
            page = <Loyalty onSimulateTier={setSimulatedTier} />;
            break;
        case '/diagnostics/uts-users-api':
            page = <Diagnostics />;
            break;
        case '/':
        case '/catalog':
        default:
            page = <Home onCartCountChange={setCartCount} />;
            break;
    }

    return (
        <>
            <Navbar user={user} cartCount={cartCount} categories={categories} simulatedTier={simulatedTier} />
            {bootError && <div role="alert" className="mx-auto mt-4 max-w-7xl px-4"><div className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{bootError}</div></div>}
            <main className="min-h-screen">{page}</main>
            {!isAuthPage && <Footer />}
        </>
    );
}
