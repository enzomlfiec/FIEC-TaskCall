const API_BASE_URL = (import.meta.env.VITE_API_URL || "http://127.0.0.1:8000/api").replace(/\/+$/, "");
const TOKEN_STORAGE_KEY = "taskcall:token";

let authToken = (() => {
    try {
        return sessionStorage.getItem(TOKEN_STORAGE_KEY) || null;
    } catch {
        return null;
    }
})();

export function setAuthToken(token) {
    authToken = token || null;
    try {
        if (authToken) {
            sessionStorage.setItem(TOKEN_STORAGE_KEY, authToken);
        } else {
            sessionStorage.removeItem(TOKEN_STORAGE_KEY);
        }
    } catch {
        // Ignora caso sessionStorage não esteja disponível
    }
}

export function getAuthToken() {
    return authToken;
}

export class ApiError extends Error {
    constructor(message, status, data = null) {
        super(message);
        this.name = "ApiError";
        this.status = status;
        this.data = data;
    }
}

function extrairMensagemErro(data, status) {
    if (!data) {
        return `Erro na requisição (HTTP ${status}).`;
    }
    if (data.errors && typeof data.errors === "object") {
        const primeiraChave = Object.keys(data.errors)[0];
        if (primeiraChave && Array.isArray(data.errors[primeiraChave]) && data.errors[primeiraChave][0]) {
            return data.errors[primeiraChave][0];
        }
    }
    return data.erro || data.mensagem || data.message || `Erro na requisição (HTTP ${status}).`;
}

export async function apiRequest(endpoint, options = {}) {
    const token = getAuthToken();
    const isFormData = typeof FormData !== "undefined" && options.body instanceof FormData;
    const headers = {
        Accept: "application/json",
        ...(options.body !== undefined && !isFormData ? { "Content-Type": "application/json" } : {}),
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
        ...(options.headers || {}),
    };

    const config = {
        method: options.method || "GET",
        headers,
    };

    if (options.body !== undefined) {
        if (isFormData || typeof options.body === "string") {
            config.body = options.body;
        } else {
            config.body = JSON.stringify(options.body);
        }
    }

    let response;
    try {
        response = await fetch(`${API_BASE_URL}${endpoint}`, config);
    } catch {
        throw new ApiError("Não foi possível conectar ao servidor da API. Verifique se o backend está em execução.", 0);
    }

    let data = null;
    const contentType = response.headers.get("content-type") || "";
    if (contentType.includes("application/json")) {
        data = await response.json().catch(() => null);
    }

    if (!response.ok) {
        if (response.status === 401 && !options.skipAuthReset) {
            setAuthToken(null);
        }
        throw new ApiError(extrairMensagemErro(data, response.status), response.status, data);
    }

    return data;
}

export function buildQueryString(params = {}) {
    const qs = new URLSearchParams();
    Object.entries(params).forEach(([chave, valor]) => {
        if (valor !== undefined && valor !== null && String(valor).trim() !== "") {
            qs.set(chave, String(valor));
        }
    });
    const texto = qs.toString();
    return texto ? `?${texto}` : "";
}

export const authApi = {
    login: (credenciais) =>
        apiRequest("/login", { method: "POST", body: credenciais, skipAuthReset: true }),
    register: (dados) =>
        apiRequest("/registro", { method: "POST", body: dados, skipAuthReset: true }),
    me: () => apiRequest("/me"),
    logout: () => apiRequest("/logout", { method: "POST" }),
    health: () => apiRequest("/health", { skipAuthReset: true }),
};

export const chamadosApi = {
    listar: (filtros = {}) => apiRequest(`/chamados${buildQueryString(filtros)}`),
    detalhar: (id) => apiRequest(`/chamados/${id}`),
    criar: (dados) => apiRequest("/chamados", { method: "POST", body: dados }),
    triar: (id, dados) => apiRequest(`/chamados/${id}/triagem`, { method: "PATCH", body: dados }),
    atualizarStatus: (id, dados) => apiRequest(`/chamados/${id}/status`, { method: "PATCH", body: dados }),
};
