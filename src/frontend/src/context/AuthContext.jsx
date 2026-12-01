import React from "react";
import { authApi, getAuthToken, setAuthToken } from "../services/api";

const AuthContext = React.createContext(null);

export function AuthProvider({ children }) {
    const [usuario, setUsuario] = React.useState(null);
    const [token, setToken] = React.useState(() => getAuthToken());
    const [carregando, setCarregando] = React.useState(() => Boolean(getAuthToken()));

    const carregarSessao = React.useCallback(async () => {
        const tokenAtual = getAuthToken();
        if (!tokenAtual) {
            setUsuario(null);
            setToken(null);
            setCarregando(false);
            return null;
        }

        try {
            const dados = await authApi.me();
            setToken(tokenAtual);
            setUsuario(dados);
            return dados;
        } catch {
            setAuthToken(null);
            setToken(null);
            setUsuario(null);
            return null;
        } finally {
            setCarregando(false);
        }
    }, []);

    React.useEffect(() => {
        carregarSessao();
    }, [carregarSessao]);

    const entrar = React.useCallback(async (credenciais) => {
        const resposta = await authApi.login(credenciais);
        setAuthToken(resposta.token);
        setToken(resposta.token);
        setUsuario(resposta.usuario);
        return resposta;
    }, []);

    const sair = React.useCallback(async () => {
        try {
            if (getAuthToken()) {
                await authApi.logout();
            }
        } catch {
            // Mesmo se o token já tiver expirado, limpa a sessão local
        } finally {
            setAuthToken(null);
            setToken(null);
            setUsuario(null);
        }
    }, []);

    const atualizarUsuario = React.useCallback((novoUsuario) => {
        if (!novoUsuario) return;
        setUsuario(novoUsuario);
    }, []);

    return (
        <AuthContext.Provider
            value={{
                usuario,
                carregando,
                autenticado: Boolean(usuario && token),
                entrar,
                sair,
                atualizarUsuario,
                recarregarSessao: carregarSessao,
            }}
        >
            {children}
        </AuthContext.Provider>
    );
}

export function useAuth() {
    const ctx = React.useContext(AuthContext);
    if (!ctx) {
        throw new Error("useAuth deve ser utilizado dentro de AuthProvider.");
    }
    return ctx;
}
