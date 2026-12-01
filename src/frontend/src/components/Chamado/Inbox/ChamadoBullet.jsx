import {
    Bookmark,
    CalendarDays,
    CheckCircle2,
    CircleUserRound,
    Clock4,
    Copy,
    MapPin,
    Monitor,
    Tag,
    X,
} from "lucide-react";
import React from "react";
import { useNavigate } from "react-router-dom";
import { alertaConfirmacao, alertaErro, alertaSucesso } from "../../../utils/alertaSite";
import { chamadosApi } from "../../../services/api";
import { useAuth } from "../../../context/AuthContext";
import {
    PRIORIDADE_META,
    TRIAGEM_LABELS,
    adaptarChamadoApi,
    getStatusMeta,
    isTecnicoTi,
    isUrgenteAtivo,
    lerFavoritosUsuario,
    podeCriarChamado,
} from "../../../utils/chamadoAdapter";

const ChamadoBullet = ({
    index,
    chamado,
    checkedInboxes = [],
    setCheckedInboxes = () => {},
    onToggleFavorito = () => {},
    onChamadoAtualizado = () => {},
}) => {
    const { usuario } = useAuth();
    const navigate = useNavigate();

    const [mostrarChamado, setMostrarChamado] = React.useState(false);
    const [detalhe, setDetalhe] = React.useState(chamado);
    const [carregandoDetalhe, setCarregandoDetalhe] = React.useState(false);
    const [processando, setProcessando] = React.useState(false);

    React.useEffect(() => {
        setDetalhe(chamado);
    }, [chamado]);

    const symbolStatus = React.useMemo(() => {
        try {
            const val = localStorage.getItem("symbolStatus");
            return val === null ? true : JSON.parse(val) !== false;
        } catch {
            return true;
        }
    }, [mostrarChamado]);

    React.useEffect(() => {
        if (!mostrarChamado) return;

        function handleKeyDown(e) {
            if (e.key === "Escape") {
                setMostrarChamado(false);
            }
        }

        window.addEventListener("keydown", handleKeyDown);
        return () => window.removeEventListener("keydown", handleKeyDown);
    }, [mostrarChamado]);

    async function abrirDetalhes() {
        setMostrarChamado(true);
        setCarregandoDetalhe(true);
        try {
            const dados = await chamadosApi.detalhar(chamado.id);
            const favSet = new Set(lerFavoritosUsuario(usuario?.id_usuario));
            const adaptado = adaptarChamadoApi(dados, favSet);
            setDetalhe(adaptado);
            if (
                adaptado.status !== chamado.status ||
                adaptado.triagem_status !== chamado.triagem_status ||
                adaptado.prioridade !== chamado.prioridade ||
                (isTecnicoTi(usuario) && !chamado.visualizado && adaptado.visualizado)
            ) {
                onChamadoAtualizado(dados);
            }
        } catch {
            // Mantém dados da listagem caso falhe
        } finally {
            setCarregandoDetalhe(false);
        }
    }

    async function handleTriagem(decisao) {
        if (processando) return;

        if (decisao === "recusado") {
            const res = await alertaConfirmacao({
                title: "Recusar chamado na triagem?",
                text: `O chamado #${detalhe.id} ("${detalhe.titulo}") será recusado na triagem e preservado apenas no histórico.`,
                icon: "warning",
                confirmButtonText: "Recusar chamado",
                cancelButtonText: "Cancelar",
            });
            if (!res.isConfirmed) return;
        }

        setProcessando(true);
        try {
            const res = await chamadosApi.triar(detalhe.id, { decisao });
            onChamadoAtualizado(res.chamado);
            await alertaSucesso({
                title: decisao === "aprovado" ? "Chamado aprovado!" : "Chamado recusado",
                text: res.mensagem,
                timer: 1700,
                showConfirmButton: false,
            });
            if (decisao === "recusado") {
                setMostrarChamado(false);
            } else if (res.chamado) {
                const favSet = new Set(lerFavoritosUsuario(usuario?.id_usuario));
                setDetalhe(adaptarChamadoApi(res.chamado, favSet));
            }
        } catch (err) {
            await alertaErro({
                title: "Falha na triagem",
                text: err.message,
            });
        } finally {
            setProcessando(false);
        }
    }

    async function handleAtualizarStatusTi(statusDestino) {
        if (processando || !statusDestino) return;
        setProcessando(true);
        try {
            const res = await chamadosApi.atualizarStatus(detalhe.id, {
                status: statusDestino,
            });
            const favSet = new Set(lerFavoritosUsuario(usuario?.id_usuario));
            setDetalhe(adaptarChamadoApi(res.chamado, favSet));
            onChamadoAtualizado(res.chamado);
            await alertaSucesso({
                title: "Status atualizado",
                text: res.mensagem,
                timer: 1500,
                showConfirmButton: false,
            });
        } catch (err) {
            await alertaErro({
                title: "Não foi possível alterar o status",
                text: err.message,
            });
        } finally {
            setProcessando(false);
        }
    }

    const statusInfo = getStatusMeta(detalhe.status);
    const IconeStatus = statusInfo.icone;
    const prioridadeInfo = PRIORIDADE_META[detalhe.prioridade] || PRIORIDADE_META.Regular;
    const urgenteAtivo = isUrgenteAtivo(detalhe);
    const checkado = checkedInboxes.includes(index);

    const isTi = isTecnicoTi(usuario);
    const isCoordenadora = usuario?.perfil === "coordenador";
    const isSolicitanteDono = Number(usuario?.id_usuario) === Number(detalhe.id_usuario);
    const podeReutilizar = podeCriarChamado(usuario) && isSolicitanteDono;

    const podeAtualizarStatusTi =
        isTi &&
        detalhe.triagem_status === "aprovado" &&
        detalhe.status !== "emAnalise" &&
        detalhe.status !== "recusado";

    let proximoStatusTi = null;
    if (podeAtualizarStatusTi) {
        if (detalhe.status === "naoVisualizado" || detalhe.status === "resolvido") {
            proximoStatusTi = "emProgresso";
        } else if (detalhe.status === "emProgresso") {
            proximoStatusTi = "resolvido";
        }
    }
    const proximoStatusMeta = proximoStatusTi ? getStatusMeta(proximoStatusTi) : null;

    function handleCheck() {
        if (checkedInboxes.includes(index)) {
            setCheckedInboxes(checkedInboxes.filter((item) => item !== index));
        } else {
            setCheckedInboxes([...checkedInboxes, index]);
        }
    }

    return (
        <>
            <div
                id="ChamadoBullet"
                className={`flex w-full min-w-0 items-center gap-2 sm:gap-3 rounded-2xl bg-fundo-razo px-3 sm:px-4 py-1 font-semibold shadow-sm transition-all duration-200 cursor-pointer ${
                    checkado
                        ? "border-2 border-accent bg-fundo-medio ring-1 ring-accent/50"
                        : urgenteAtivo
                          ? "border-2 border-sec-vermelho hover:bg-fundo-medio/80"
                          : "border border-borda/15 hover:border-borda/40 hover:bg-fundo-medio/80"
                }`}
            >
                <div className="flex shrink-0 items-center gap-2 sm:gap-3">
                    <span
                        role="checkbox"
                        tabIndex={0}
                        aria-checked={checkado}
                        aria-label={`Selecionar chamado #${detalhe.id} de ${detalhe.nome}`}
                        className={checkado ? "checkboxTrue" : "checkboxFalse"}
                        onClick={handleCheck}
                        onKeyDown={(e) => {
                            if (e.key === "Enter" || e.key === " ") {
                                e.preventDefault();
                                handleCheck();
                            }
                        }}
                    />

                    <button
                        type="button"
                        aria-label={detalhe.salvo ? "Remover dos favoritos" : "Favoritar chamado"}
                        onClick={(e) => {
                            e.stopPropagation();
                            onToggleFavorito(detalhe.id);
                        }}
                        className="cursor-pointer rounded p-0.5 focus-visible:outline-2 focus-visible:outline-accent"
                    >
                        <Bookmark
                            className={`h-5 w-5 sm:h-6 sm:w-6 shrink-0 ${
                                !detalhe.salvo ? "text-borda opacity-50" : "text-pri fill-pri"
                            }`}
                        />
                    </button>
                </div>

                <div
                    role="button"
                    tabIndex={0}
                    aria-label={`Abrir detalhes do chamado #${detalhe.id}: ${detalhe.titulo}, solicitante ${detalhe.nome}, status ${statusInfo.nome}`}
                    className="flex min-w-0 flex-1 items-center py-1.5 sm:py-2 rounded-lg focus-visible:outline-2 focus-visible:outline-accent"
                    onClick={abrirDetalhes}
                    onKeyDown={(e) => {
                        if (e.key === "Enter" || e.key === " ") {
                            e.preventDefault();
                            abrirDetalhes();
                        }
                    }}
                >
                    <div className="min-w-0 flex-1 border-r-0 sm:border-r-2 border-borda/30 px-2 sm:px-3">
                        <p className="truncate text-sm sm:text-base text-pri">{detalhe.nome}</p>
                        <p className="truncate text-xs font-medium text-sec lg:hidden">
                            {detalhe.titulo || detalhe.dispositivo}
                        </p>
                        <p className="truncate text-[11px] font-normal text-borda sm:hidden">
                            {detalhe.categoria} • Sala {detalhe.sala}
                        </p>
                    </div>

                    <div className="hidden min-w-0 flex-1 border-r-2 border-borda/30 px-3 lg:block">
                        <p className="truncate text-pri">{detalhe.titulo}</p>
                    </div>

                    <div className="hidden min-w-0 flex-1 border-r-2 border-borda/30 px-3 sm:block">
                        <p className="truncate text-sm sm:text-base text-sec">{detalhe.categoria}</p>
                    </div>

                    <div className="hidden min-w-0 flex-1 border-r-2 border-borda/30 px-3 md:block">
                        <p className="truncate text-sm sm:text-base text-sec">{detalhe.sala}</p>
                    </div>

                    <div className="hidden min-w-0 flex-1 px-3 xl:block">
                        <p className="truncate text-sm text-sec">{detalhe.data}</p>
                    </div>
                </div>

                <span
                    id="ChamadoStatus"
                    title={`${statusInfo.nome} • Prioridade: ${detalhe.prioridade}`}
                    aria-label={`Status: ${statusInfo.nome}`}
                    className={`
                        flex items-center justify-center
                        h-6 w-6 shrink-0 rounded-full
                        ${statusInfo.bgClass || "bg-fundo-razo"}
                        drop-shadow-sm drop-shadow-black/25
                        shadow-[inset_0_4px_0_0px_#00000040]
                    `}
                >
                    {symbolStatus && <IconeStatus className="w-4 h-4 text-white" />}
                </span>
            </div>

            {mostrarChamado && (
            <div
                className="fixed inset-0 z-50 flex h-screen w-screen items-center justify-center bg-black/50 p-3 sm:p-4 backdrop-blur-[3px] transition-all duration-300"
                onClick={() => setMostrarChamado(false)}
            >
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby={`chamado-titulo-${detalhe.id}`}
                    className="poppins flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl sm:rounded-4xl border-2 border-borda/60 bg-fundo-fundo text-pri shadow-lg shadow-black/20 transition-all duration-300 scale-100"
                    onClick={(e) => e.stopPropagation()}
                >
                    <header className="flex items-start justify-between gap-4 border-b border-borda/30 px-4 py-4 sm:px-8 sm:py-5">
                        <div className="min-w-0">
                            <p className="mb-1 sm:mb-2 text-xs sm:text-sm font-semibold uppercase tracking-wider text-borda">
                                Chamado #{detalhe.id} {carregandoDetalhe ? "• Atualizando..." : ""}
                            </p>
                            <h1
                                id={`chamado-titulo-${detalhe.id}`}
                                className="wrap-break-word text-xl font-semibold sm:text-3xl"
                            >
                                {detalhe.titulo || detalhe.dispositivo}
                            </h1>
                        </div>
                        <button
                            type="button"
                            aria-label="Fechar detalhes do chamado"
                            onClick={() => setMostrarChamado(false)}
                            className="flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-full bg-fundo-razo text-pri transition-all duration-200 hover:scale-105 hover:brightness-125"
                        >
                            <X size={20} />
                        </button>
                    </header>

                    <div className="scroll flex flex-col gap-5 sm:gap-6 overflow-y-auto px-4 py-5 sm:px-8 sm:py-6">
                        <div className="flex flex-wrap items-center gap-2.5">
                            <span
                                className={`inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-sm font-medium text-white ${statusInfo.bgClass}`}
                            >
                                <IconeStatus size={16} />
                                {statusInfo.nome}
                            </span>

                            <span
                                className={`inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ${prioridadeInfo.badgeClass}`}
                            >
                                Prioridade: {detalhe.prioridade}
                            </span>

                            {detalhe.status !== "emAnalise" && detalhe.status !== "recusado" && (
                                <span className="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium bg-fundo-medio border border-borda/25 text-sec">
                                    {detalhe.visualizado ? "Visualizado pela TI" : "Não visualizado pela TI"}
                                </span>
                            )}

                            <span className="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium bg-fundo-medio border border-borda/25 text-sec">
                                {TRIAGEM_LABELS[detalhe.triagem_status] || detalhe.triagem_status}
                            </span>

                            <span className="inline-flex items-center gap-2 text-xs sm:text-sm text-borda">
                                <CalendarDays size={16} />
                                {detalhe.data}
                            </span>
                        </div>

                        <section aria-label="Informações do chamado">
                            <div className="grid gap-3 grid-cols-1 sm:grid-cols-2">
                                <div className="flex items-center gap-3 rounded-2xl sm:rounded-3xl border-2 border-borda/30 bg-fundo-medio/80 p-3.5 sm:p-4">
                                    <CircleUserRound className="shrink-0 text-borda" size={20} />
                                    <div className="min-w-0">
                                        <p className="text-xs text-borda">Solicitante</p>
                                        <p className="truncate font-medium">{detalhe.nome}</p>
                                        <p className="truncate text-sm text-borda">{detalhe.cargo}</p>
                                    </div>
                                </div>
                                <div className="flex items-center gap-3 rounded-2xl sm:rounded-3xl border-2 border-borda/30 bg-fundo-medio/80 p-3.5 sm:p-4">
                                    <MapPin className="shrink-0 text-borda" size={20} />
                                    <div className="min-w-0">
                                        <p className="text-xs text-borda">Sala</p>
                                        <p className="truncate font-medium">{detalhe.sala}</p>
                                    </div>
                                </div>
                                <div className="flex items-center gap-3 rounded-2xl sm:rounded-3xl border-2 border-borda/30 bg-fundo-medio/80 p-3.5 sm:p-4">
                                    <Tag className="shrink-0 text-borda" size={20} />
                                    <div className="min-w-0">
                                        <p className="text-xs text-borda">Categoria</p>
                                        <p className="truncate font-medium">{detalhe.categoria}</p>
                                    </div>
                                </div>
                                <div className="flex items-center gap-3 rounded-2xl sm:rounded-3xl border-2 border-borda/30 bg-fundo-medio/80 p-3.5 sm:p-4">
                                    <Monitor className="shrink-0 text-borda" size={20} />
                                    <div className="min-w-0">
                                        <p className="text-xs text-borda">Dispositivo</p>
                                        <p className="truncate font-medium">{detalhe.dispositivo}</p>
                                    </div>
                                </div>
                            </div>
                            {detalhe.responsavel_ti_nome && (
                                <p className="mt-2 text-xs text-sec">
                                    Responsável técnico pelo atendimento: <strong className="text-pri">{detalhe.responsavel_ti_nome}</strong>
                                </p>
                            )}
                            {detalhe.triagem_observacao && (
                                <p className="mt-1 text-xs text-sec-amarelo">
                                    Observação da triagem: {detalhe.triagem_observacao}
                                </p>
                            )}
                        </section>

                        <section>
                            <h2 className="mb-2 text-sm font-semibold uppercase tracking-wider text-borda">
                                Descrição
                            </h2>
                            <p className="min-h-20 whitespace-pre-wrap rounded-2xl sm:rounded-3xl border-2 border-borda/30 bg-fundo-razo p-4 leading-relaxed text-pri">
                                {detalhe.descricao || "Nenhuma descrição informada."}
                            </p>
                        </section>
                    </div>

                    <footer className="flex flex-col-reverse flex-wrap gap-2.5 border-t border-borda/30 px-4 py-4 sm:flex-row sm:justify-end sm:px-8">
                        <button
                            type="button"
                            onClick={() => onToggleFavorito(detalhe.id)}
                            className="flex h-11 cursor-pointer items-center justify-center gap-2 rounded-lg bg-sec-verde px-4 font-medium text-white transition-all duration-200 hover:scale-[1.02] hover:brightness-110"
                        >
                            <Bookmark size={18} className={detalhe.salvo ? "fill-white" : ""} />
                            {detalhe.salvo ? "Desfavoritar" : "Favoritar"}
                        </button>

                        {podeReutilizar && (
                            <button
                                type="button"
                                onClick={() => {
                                    setMostrarChamado(false);
                                    navigate(`/inbox/criacaochamado?reutilizar=${detalhe.id}`);
                                }}
                                className="flex h-11 cursor-pointer items-center justify-center gap-2 rounded-lg bg-fundo-razo border border-borda/30 px-4 font-medium text-pri transition-all duration-200 hover:brightness-115"
                            >
                                <Copy size={17} />
                                Reutilizar
                            </button>
                        )}

                        {isCoordenadora &&
                            detalhe.status !== "resolvido" &&
                            detalhe.status !== "recusado" &&
                            detalhe.triagem_status !== "recusado" && (
                            <>
                                {detalhe.triagem_status !== "recusado" && (
                                    <button
                                        type="button"
                                        disabled={processando}
                                        onClick={() => handleTriagem("recusado")}
                                        className="flex h-11 cursor-pointer items-center justify-center gap-2 rounded-lg bg-accent px-4 font-medium text-white shadow-[0px_4px_0px_0px_#740510] transition-all duration-150 hover:scale-[1.02] active:scale-[0.98]"
                                    >
                                        <X size={18} />
                                        Recusar
                                    </button>
                                )}
                                {(detalhe.triagem_status === "pendente" || detalhe.status === "emAnalise") &&
                                    detalhe.triagem_status !== "recusado" && (
                                    <button
                                        type="button"
                                        disabled={processando}
                                        onClick={() => handleTriagem("aprovado")}
                                        className="flex h-11 cursor-pointer items-center justify-center gap-2 rounded-lg bg-sec-azul px-4 font-medium text-white transition-all duration-200 hover:brightness-110"
                                    >
                                        <CheckCircle2 size={18} />
                                        Aprovar Triagem
                                    </button>
                                )}
                            </>
                        )}

                        {proximoStatusTi && proximoStatusMeta && (
                            <button
                                type="button"
                                disabled={processando}
                                onClick={() => handleAtualizarStatusTi(proximoStatusTi)}
                                className={`flex h-11 cursor-pointer items-center justify-center gap-2 rounded-lg px-4 font-medium text-white transition-all duration-200 hover:scale-[1.02] hover:brightness-110 ${proximoStatusMeta.bgClass}`}
                            >
                                {proximoStatusTi === "resolvido" ? (
                                    <CheckCircle2 size={18} />
                                ) : (
                                    <Clock4 size={18} />
                                )}
                                Marcar como: {proximoStatusMeta.nome}
                            </button>
                        )}
                    </footer>
                </div>
            </div>
            )}
        </>
    );
};

export default ChamadoBullet;
