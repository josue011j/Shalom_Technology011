import { useFocusEffect } from 'expo-router';
import { useCallback, useEffect, useRef, useState } from 'react';
import { api } from './api';

export function useFetch(path, params = null, { enabled = true } = {}) {
  const [state, setState] = useState({ loading: enabled, data: null, error: null });
  const paramsKey = JSON.stringify(params || {});

  const load = useCallback(
    async (silent = false) => {
      if (!enabled) {
        return;
      }

      if (!silent) {
        setState((current) => ({ ...current, loading: true, error: null }));
      }

      try {
        const data = await api(path, { params: params ? JSON.parse(paramsKey) : null });
        setState({ loading: false, data, error: null });
      } catch (error) {
        setState({ loading: false, data: null, error: error.message });
      }
    },
    [path, paramsKey, enabled],
  );

  useEffect(() => {
    load();
  }, [load]);

  return { ...state, reload: load };
}

export function useDebounced(value, delay = 350) {
  const [debounced, setDebounced] = useState(value);

  useEffect(() => {
    const timer = setTimeout(() => setDebounced(value), delay);

    return () => clearTimeout(timer);
  }, [value, delay]);

  return debounced;
}

export function useReloadOnFocus(reload) {
  const firstFocus = useRef(true);

  useFocusEffect(
    useCallback(() => {
      if (firstFocus.current) {
        firstFocus.current = false;

        return;
      }

      reload();
    }, [reload]),
  );
}

export function usePaginated(path, params = null) {
  const [items, setItems] = useState([]);
  const [meta, setMeta] = useState(null);
  const [extra, setExtra] = useState(null);
  const [loading, setLoading] = useState(true);
  const [loadingMore, setLoadingMore] = useState(false);
  const [error, setError] = useState(null);
  const paramsKey = JSON.stringify(params || {});
  const pageRef = useRef(1);

  const fetchPage = useCallback(
    async (page, append) => {
      if (append) {
        setLoadingMore(true);
      } else {
        setLoading(true);
        setError(null);
      }

      try {
        const response = await api(path, {
          params: { ...(params || {}), page },
        });

        setItems((current) => (append ? [...current, ...response.data] : response.data));
        setMeta(response.meta || null);

        if (!append) {
          const { data, meta: responseMeta, ...rest } = response;
          setExtra(rest);
        }
      } catch (exception) {
        setError(exception.message);
      } finally {
        setLoading(false);
        setLoadingMore(false);
      }
    },
    [path, paramsKey],
  );

  useEffect(() => {
    pageRef.current = 1;
    fetchPage(1, false);
  }, [fetchPage]);

  const loadMore = useCallback(() => {
    if (!meta || loadingMore || pageRef.current >= meta.last_page) {
      return;
    }

    pageRef.current += 1;
    fetchPage(pageRef.current, true);
  }, [meta, loadingMore, fetchPage]);

  const reload = useCallback(() => {
    pageRef.current = 1;
    fetchPage(1, false);
  }, [fetchPage]);

  return { items, meta, extra, loading, loadingMore, error, loadMore, reload };
}
