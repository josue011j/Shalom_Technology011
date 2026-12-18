import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import {
  api,
  clearSession,
  getBaseUrl,
  loadStoredSession,
  persistSession,
  setBaseUrl as setApiBaseUrl,
  setUnauthorizedHandler,
} from './api';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [session, setSession] = useState(null);
  const [booting, setBooting] = useState(true);
  const [baseUrl, setBaseUrl] = useState(getBaseUrl());

  useEffect(() => {
    let mounted = true;

    setUnauthorizedHandler(() => {
      if (mounted) {
        setSession(null);
      }
    });

    (async () => {
      const stored = await loadStoredSession();

      if (stored.token) {
        try {
          const response = await api('/me');

          if (mounted) {
            setSession({ token: stored.token, user: response.user });
            setBaseUrl(stored.baseUrl);
          }
        } catch (error) {
          await clearSession();
        }
      }

      if (mounted) {
        setBooting(false);
      }
    })();

    return () => {
      mounted = false;
    };
  }, []);

  const login = useCallback(async (email, password, url) => {
    setApiBaseUrl(url);

    const response = await api('/login', {
      method: 'POST',
      auth: false,
      body: {
        email: email.trim(),
        password,
        device_name: 'app-movil-shalom',
      },
    });

    await persistSession(response.token, url);

    setSession({ token: response.token, user: response.user });
    setBaseUrl(getBaseUrl());

    return response.user;
  }, []);

  const logout = useCallback(async () => {
    try {
      await api('/logout', { method: 'POST' });
    } catch (error) {
      // The token may already be invalid.
    }

    await clearSession();
    setSession(null);
  }, []);

  const value = useMemo(
    () => ({
      user: session?.user || null,
      token: session?.token || null,
      booting,
      baseUrl,
      login,
      logout,
      can: (permission) => Boolean(session?.user?.permissions?.[permission]),
    }),
    [session, booting, baseUrl, login, logout],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  const context = useContext(AuthContext);

  if (!context) {
    throw new Error('useAuth debe usarse dentro de AuthProvider');
  }

  return context;
}
