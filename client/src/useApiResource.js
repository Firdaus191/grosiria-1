import { useEffect, useState } from 'react';
import { api, errorMessage } from './api.js';

export default function useApiResource(path) {
    const [data, setData] = useState(null);
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        let active = true;

        api.get(path)
            .then((response) => {
                if (active) {
                    setData(response.data.data);
                    setLoading(false);
                }
            })
            .catch((requestError) => {
                if (!active) {
                    return;
                }

                if (requestError.response?.status === 401) {
                    const redirect = encodeURIComponent(`${window.location.pathname}${window.location.search}`);
                    window.location.assign(`/login?redirect=${redirect}`);
                    return;
                }

                setError(errorMessage(requestError));
                setLoading(false);
            });

        return () => { active = false; };
    }, [path]);

    return { data, setData, error, loading };
}
