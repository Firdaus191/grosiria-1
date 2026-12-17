import React, { createContext, useCallback, useContext, useEffect, useState } from 'react';

const FeedbackContext = createContext(null);

export function useFeedback() {
    const feedback = useContext(FeedbackContext);

    if (!feedback) {
        throw new Error('useFeedback must be used within FeedbackProvider.');
    }

    return feedback;
}

export default function FeedbackProvider({ children }) {
    const [toast, setToast] = useState(null);
    const [confirmation, setConfirmation] = useState(null);

    useEffect(() => {
        if (!toast) return undefined;
        const timer = window.setTimeout(() => setToast(null), 4500);
        return () => window.clearTimeout(timer);
    }, [toast]);

    const notify = useCallback((message, type = 'error') => {
        setToast({ message, type });
    }, []);

    const confirm = useCallback((options) => {
        setConfirmation(options);
    }, []);

    function acceptConfirmation() {
        const action = confirmation?.onConfirm;
        setConfirmation(null);
        action?.();
    }

    return (
        <FeedbackContext.Provider value={{ notify, confirm }}>
            {children}
            {toast && (
                <div className="fixed right-4 top-4 z-[100] w-[min(92vw,26rem)]" aria-live="polite">
                    <div className={`flex items-start gap-3 rounded-xl border p-4 shadow-xl ${toast.type === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-red-200 bg-white text-red-900'}`} role={toast.type === 'success' ? 'status' : 'alert'}>
                        <i className={`ph ${toast.type === 'success' ? 'ph-check-circle text-emerald-600' : 'ph-warning-circle text-red-600'} mt-0.5 text-xl`} aria-hidden="true" />
                        <p className="flex-1 text-sm font-medium">{toast.message}</p>
                        <button type="button" onClick={() => setToast(null)} className="rounded p-1 text-current/60 hover:bg-black/5 hover:text-current" aria-label="Tutup notifikasi">
                            <i className="ph ph-x" aria-hidden="true" />
                        </button>
                    </div>
                </div>
            )}
            {confirmation && (
                <div className="fixed inset-0 z-[110] flex items-center justify-center bg-slate-950/50 p-4" onMouseDown={(event) => {
                    if (event.target === event.currentTarget) setConfirmation(null);
                }}>
                    <section className="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl" role="alertdialog" aria-modal="true" aria-labelledby="confirmation-title" aria-describedby="confirmation-description">
                        <div className="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-700">
                            <i className="ph ph-question text-2xl" aria-hidden="true" />
                        </div>
                        <h2 id="confirmation-title" className="text-lg font-extrabold text-slate-900">{confirmation.title}</h2>
                        <p id="confirmation-description" className="mt-2 text-sm leading-6 text-slate-600">{confirmation.message}</p>
                        <div className="mt-6 flex justify-end gap-3">
                            <button type="button" onClick={() => setConfirmation(null)} className="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">
                                {confirmation.cancelLabel || 'Batal'}
                            </button>
                            <button type="button" onClick={acceptConfirmation} className="rounded-xl bg-red-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-red-800 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
                                {confirmation.confirmLabel || 'Ya, lanjutkan'}
                            </button>
                        </div>
                    </section>
                </div>
            )}
        </FeedbackContext.Provider>
    );
}
