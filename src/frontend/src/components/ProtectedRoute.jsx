import React from "react";
import { Navigate } from "react-router-dom";
import { useAuth } from "../context/AuthContext";
import { podeCriarChamado } from "../utils/chamadoAdapter";

function ProtectedRoute({ children, requireCriacaoChamado = false }) {
    const { autenticado, carregando, usuario } = useAuth();

    if (carregando) {
        return (
            <div className="flex min-h-screen w-full items-center justify-center bg-fundo-fundo text-pri">
                <p className="text-base font-medium text-sec">Carregando sessão...</p>
            </div>
        );
    }

    if (!autenticado) {
        return <Navigate to="/login" replace />;
    }

    if (requireCriacaoChamado && !podeCriarChamado(usuario)) {
        return <Navigate to="/inbox" replace />;
    }

    return children;
}

export default ProtectedRoute;
