import { useCallback, useEffect, useState } from 'react';
import { api, errorMessage } from './api.js';

export default function useApiResource(path) {
    const [data, setData] = useState(null);
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(true);
    const [reloadVersion, setReloadVersion] = useState(0);

    useEffect(() => {
        let active = true;

        setLoading(true);
        setError('');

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
    }, [path, reloadVersion]);

    const refresh = useCallback(() => {
        setReloadVersion((version) => version + 1);
    }, []);

    return { data, setData, error, loading, refresh };
}
