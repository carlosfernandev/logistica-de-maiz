import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useState,
  type ReactNode,
} from 'react';
import { SESSION_KEY } from '../shared/api/httpClient';
import type { PersistedSession, User } from '../shared/types/api.types';
import {
  currentUserRequest,
  loginRequest,
  logoutRequest,
  refreshSessionRequest,
} from '../features/auth/services/authApi';

interface AuthContextValue {
  user: User | null;
  isAuthenticated: boolean;
  checkingSession: boolean;
  login: (email: string, password: string) => Promise<User>;
  logout: () => Promise<void>;
}

const AuthContext = createContext<AuthContextValue | null>(null);

function readSession(): PersistedSession | null {
  try {
    const saved = sessionStorage.getItem(SESSION_KEY);
    if (!saved) return null;
    const parsed = JSON.parse(saved) as PersistedSession;
    if (parsed.expires_at && Date.parse(parsed.expires_at) <= Date.now()) {
      sessionStorage.removeItem(SESSION_KEY);
      return null;
    }
    return parsed;
  } catch {
    sessionStorage.removeItem(SESSION_KEY);
    return null;
  }
}

function persist(session: PersistedSession | null): void {
  if (session) sessionStorage.setItem(SESSION_KEY, JSON.stringify(session));
  else sessionStorage.removeItem(SESSION_KEY);
}

export function AuthProvider({ children }: { children: ReactNode }) {
  const [session, setSession] = useState<PersistedSession | null>(readSession);
  const [checkingSession, setCheckingSession] = useState(() =>
    Boolean(readSession()?.token),
  );

  const endSession = useCallback(() => {
    persist(null);
    setSession(null);
    setCheckingSession(false);
  }, []);

  useEffect(() => {
    const onUnauthorized = () => endSession();
    window.addEventListener('maiz:unauthorized', onUnauthorized);
    return () =>
      window.removeEventListener('maiz:unauthorized', onUnauthorized);
  }, [endSession]);

  useEffect(() => {
    if (!session?.token) {
      setCheckingSession(false);
      return;
    }
    let active = true;
    const expiresAtMs = session.expires_at ? Date.parse(session.expires_at) : 0;
    const shouldRotate =
      expiresAtMs > 0 && expiresAtMs - Date.now() < 15 * 60 * 1000;

    const verify = shouldRotate
      ? refreshSessionRequest().then((res) => ({
          token: res.token,
          expires_at: res.expires_at,
          user: res.user,
        }))
      : currentUserRequest().then((user) => ({
          ...session,
          user: { ...user, tenant: user.tenant || session.user.tenant },
        }));

    verify
      .then((refreshed) => {
        if (!active) return;
        persist(refreshed);
        setSession(refreshed);
      })
      .catch(() => active && endSession())
      .finally(() => active && setCheckingSession(false));
    return () => {
      active = false;
    };
  }, []);

  const login = useCallback(async (email: string, password: string) => {
    const response = await loginRequest(email, password);
    const nextSession: PersistedSession = {
      token: response.token,
      expires_at: response.expires_at,
      user: response.user,
    };
    persist(nextSession);
    setSession(nextSession);
    return response.user;
  }, []);

  const logout = useCallback(async () => {
    try {
      if (session?.token) await logoutRequest();
    } finally {
      endSession();
    }
  }, [endSession, session?.token]);

  const value = useMemo(
    () => ({
      user: session?.user || null,
      isAuthenticated: Boolean(session?.token && session?.user),
      checkingSession,
      login,
      logout,
    }),
    [session, checkingSession, login, logout],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthContextValue {
  const value = useContext(AuthContext);
  if (!value) throw new Error('useAuth debe usarse dentro de AuthProvider');
  return value;
}
