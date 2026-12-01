import { Cpu } from "lucide-react";
import perfilImg from "../assets/img/perfil.png";
import React from "react";
import { Link } from "react-router-dom";
import { useAuth } from "../context/AuthContext";

const PERFIL_LABELS = {
    usuario: "Usuário",
    coordenador: "Coordenadora",
    ti: "Setor de TI",
};

const LayoutUsuario = () => {
    const { usuario } = useAuth();
    const foto = perfilImg;

    const nomeExibido = usuario?.nome || "Usuário FIEC";
    const funcaoExibida = usuario?.funcao || PERFIL_LABELS[usuario?.perfil] || "Sem função atribuída";

    return (
        <div className="flex justify-start w-auto max-w-full min-w-0 p-1 items-center gap-3 relative">
            <div className="flex items-center gap-2.5 sm:gap-3 min-w-0 max-w-full">
                <Link
                    to="/usuario"
                    aria-label="Abrir perfil do usuário"
                    className="shrink-0 rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                >
                    <img
                        className="w-12 h-12 sm:w-14 sm:h-14 md:w-16 md:h-16 rounded-full opacity-85 hover:opacity-100 transition-opacity object-cover"
                        src={foto}
                        alt="Ícone do usuário"
                    />
                </Link>

                <div className="flex flex-col gap-1 min-w-0">
                    <span className="min-h-7 max-w-52 sm:max-w-60 px-2.5 py-0.5 bg-fundo-razo rounded-md text-pri font-medium text-sm sm:text-base md:text-lg flex items-center truncate">
                        <span className="truncate">{nomeExibido}</span>
                    </span>

                    <div className="flex items-center gap-1.5 min-w-0">
                        <Cpu className="text-borda w-4 h-4 shrink-0" aria-hidden="true" />
                        <div className="h-6 px-2 bg-fundo-medio text-borda text-xs sm:text-sm rounded-md border border-borda/60 flex items-center min-w-0">
                            <span className="truncate">{funcaoExibida}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
};

export default LayoutUsuario;
