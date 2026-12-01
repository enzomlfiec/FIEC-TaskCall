import React from "react";
import SideBar from "../components/SideBar";
import LayoutUsuario from "../components/LayoutUsuario";
import ChamadosResumos from "../components/ChamadosResumos";
import ChamadoBullet from "../components/Chamado/Inbox/ChamadoBullet";
import { useNavigate } from "react-router-dom";
import {
    Clock4,
    TriangleAlert,
    Ellipsis,
    MessageCircleWarning,
} from "lucide-react";
import { chamadosApi } from "../services/api";
import { useAuth } from "../context/AuthContext";
import {
    adaptarChamadoApi,
    lerFavoritosUsuario,
    ordenarComUrgentesPrimeiro,
} from "../utils/chamadoAdapter";

const TelaPrincipal = ({ collapsed, setCollapsed }) => {
    const navigate = useNavigate();
    const { usuario } = useAuth();
    const [chamados, setChamados] = React.useState([]);
    const [carregando, setCarregando] = React.useState(true);
    const [erroCarga, setErroCarga] = React.useState("");

    const carregarPainel = React.useCallback(async () => {
        setCarregando(true);
        setErroCarga("");
        try {
            const listaBruta = await chamadosApi.listar();
            const favSet = new Set(lerFavoritosUsuario(usuario?.id_usuario));
            const adaptados = Array.isArray(listaBruta)
                ? listaBruta.map((item) => adaptarChamadoApi(item, favSet))
                : [];
            setChamados(ordenarComUrgentesPrimeiro(adaptados));
        } catch (err) {
            setErroCarga(err.message || "Não foi possível carregar os chamados recentes.");
        } finally {
            setCarregando(false);
        }
    }, [usuario?.id_usuario]);

    React.useEffect(() => {
        carregarPainel();
    }, [carregarPainel]);

    const totalChamados = chamados.length;
    const pct = (qtd) => (totalChamados > 0 ? Math.round((qtd / totalChamados) * 100) : 0);
    const pctNaoVisualizados = pct(chamados.filter((c) => c.status === "naoVisualizado").length);
    const pctEmProgresso = pct(chamados.filter((c) => c.status === "emProgresso").length);
    const pctUrgentes = pct(chamados.filter((c) => c.prioridade === "URGENTE").length);
    const pctEmAnalise = pct(chamados.filter((c) => c.status === "emAnalise").length);

    return (
        <div className="flex z-10 min-h-screen w-full bg-login bg-cover bg-center justify-center items-stretch overflow-x-hidden overflow-y-auto">
            <SideBar collapsed={collapsed} setCollapsed={setCollapsed} />

            <main
                className={`${
                    !collapsed ? "md:ml-20" : "md:ml-0"
                } w-full min-w-0 transition-all duration-300 px-3 sm:px-6 lg:px-8 pt-3 sm:pt-5 pb-24 md:pb-8`}
            >
                <div className="flex flex-col gap-3 w-full max-w-7xl mx-auto">
                    <header className="flex flex-col gap-3 w-full">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <LayoutUsuario />
                        </div>

                        <div className="flex flex-row text-pri text-base sm:text-lg font-semibold justify-center items-center px-1 gap-3 mt-1">
                            <div className="flex h-0.5 flex-1 max-w-50 bg-borda/60 rounded-2xl" />
                            <span className="whitespace-nowrap">Resumo Chamados</span>
                            <div className="flex h-0.5 flex-1 max-w-50 bg-borda/60 rounded-3xl" />
                        </div>

                        <article className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 py-2 gap-3 sm:gap-4 w-full">
                            <ChamadosResumos
                                statusChamados={{
                                    texto: "Chamados não visualizados",
                                    cor: "sec-amarelo",
                                    icone: MessageCircleWarning,
                                    porcentagem: pctNaoVisualizados,
                                }}
                            />

                            <ChamadosResumos
                                statusChamados={{
                                    texto: "Chamados em progresso",
                                    cor: "sec-azul",
                                    icone: Clock4,
                                    porcentagem: pctEmProgresso,
                                }}
                            />

                            <ChamadosResumos
                                statusChamados={{
                                    texto: "Chamados emergenciais",
                                    cor: "sec-vermelho",
                                    icone: TriangleAlert,
                                    porcentagem: pctUrgentes,
                                }}
                            />

                            <ChamadosResumos
                                statusChamados={{
                                    texto: "Chamados em análise",
                                    cor: "cinza",
                                    icone: Ellipsis,
                                    porcentagem: pctEmAnalise,
                                }}
                            />
                        </article>
                    </header>

                    <div className="flex flex-row text-pri text-base sm:text-lg font-semibold justify-center items-center px-1 gap-3 my-2">
                        <div className="flex h-0.5 flex-1 max-w-50 bg-borda/60 rounded-2xl" />
                        <span className="whitespace-nowrap">Inbox Recente</span>
                        <div className="flex h-0.5 flex-1 max-w-50 bg-borda/60 rounded-3xl" />
                    </div>

                    <section aria-label="Prévia de chamados recentes" className="relative w-full flex flex-col items-center">
                        <div className="relative w-full h-76 sm:h-96 lg:h-[27rem] overflow-hidden rounded-2xl">
                            <div
                                draggable={false}
                                inert
                                aria-hidden="true"
                                className="select-none flex flex-col gap-2.5 sm:gap-3 w-full pointer-events-none"
                            >
                                {carregando ? (
                                    <div className="flex flex-col gap-2.5 sm:gap-3" aria-label="Carregando chamados recentes">
                                        {[0, 1, 2, 3].map((i) => (
                                            <div key={i} className="h-12 w-full rounded-2xl bg-fundo-razo/70 animate-pulse" />
                                        ))}
                                    </div>
                                ) : erroCarga ? (
                                    <p className="py-10 text-center text-sec-vermelho">{erroCarga}</p>
                                ) : chamados.length === 0 ? (
                                    <div className="flex flex-col items-center justify-center gap-4 py-10">
                                        <p className="text-center text-sec">Nenhum chamado encontrado...</p>
                                        <div
                                            role="img"
                                            aria-label="Nenhum chamado encontrado"
                                            className="w-32 sm:w-40 aspect-[484/645] bg-sec/50 select-none [mask-image:url('/assets/sem-chamados.svg')] [mask-repeat:no-repeat] [mask-position:center] [mask-size:contain]"
                                        />
                                    </div>
                                ) : (
                                    chamados.slice(0, 12).map((chamado, index) => (
                                        <ChamadoBullet
                                            key={chamado.id ?? index}
                                            index={chamado.id}
                                            chamado={chamado}
                                        />
                                    ))
                                )}
                            </div>

                            <div className="absolute bottom-0 left-0 right-0 h-32 sm:h-40 bg-linear-to-t from-fundo-fundo via-fundo-fundo/85 to-transparent pointer-events-none" />
                        </div>

                        <button
                            type="button"
                            onClick={() => navigate("/inbox")}
                            className="text-white font-bold botao bg-accent px-6 text-center transition-all hover:brightness-90 duration-300 -mt-6 z-10 mb-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-pri"
                        >
                            Ver tudo
                        </button>
                    </section>
                </div>
            </main>
        </div>
    );
};

export default TelaPrincipal;
