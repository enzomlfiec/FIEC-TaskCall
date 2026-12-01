<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChamadoRequest;
use App\Http\Requests\TriagemChamadoRequest;
use App\Http\Requests\UpdateStatusChamadoRequest;
use App\Models\Chamado;
use App\Models\Equipamento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChamadoController extends Controller
{

    private function baseQueryParaUsuario(Request $request): Builder
    {
        $usuario = $request->user();

        $query = Chamado::query()->with([
            'usuario:id_usuario,nome,email,funcao,perfil,possui_rm,iuid_usuario,ativo',
            'equipamento.sala',
            'responsavelTi:id_usuario,nome,email,funcao,perfil',
            'triadoPor:id_usuario,nome,funcao',
            'visualizadoPor:id_usuario,nome,funcao',
        ]);

        if ($usuario->isEquipeTi()) {
            $query->where('status', '!=', 'emAnalise')
                ->where('status', '!=', 'recusado')
                ->where('triagem_status', 'aprovado');
        } elseif ($usuario->perfil === 'coordenador') {
            if (!$request->boolean('incluir_recusados')) {
                $query->where('triagem_status', '!=', 'recusado')
                    ->where('status', '!=', 'recusado');
            }
        } else {
            $query->where('id_usuario', $usuario->id_usuario);
        }

        if ($request->boolean('meus')) {
            $query->where('id_usuario', $usuario->id_usuario);
        }

        return $query;
    }

    private function aplicarFiltros(Builder $query, Request $request): Builder
    {
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($prioridade = $request->query('prioridade')) {
            $query->where('prioridade', $prioridade);
        }

        if ($sala = $request->query('sala')) {
            $query->where(function (Builder $q) use ($sala) {
                $q->where('sala_chamado', 'like', "%{$sala}%")
                    ->orWhereHas('equipamento', fn (Builder $eq) => $eq->where('num_sala', (int) $sala));
            });
        }

        if ($dispositivo = $request->query('dispositivo')) {
            $query->where('dispositivo', 'like', "%{$dispositivo}%");
        }

        if ($categoria = $request->query('categoria')) {
            $query->where('categoria', $categoria);
        }

        if ($responsavelId = $request->query('id_responsavel_ti')) {
            $query->where('id_responsavel_ti', (int) $responsavelId);
        }

        if ($dataDe = $request->query('data_de')) {
            $query->whereDate('data', '>=', $dataDe);
        }

        if ($dataAte = $request->query('data_ate')) {
            $query->whereDate('data', '<=', $dataAte);
        }

        if ($busca = trim((string) $request->query('busca', ''))) {
            $query->where(function (Builder $q) use ($busca) {
                $q->where('titulo', 'like', "%{$busca}%")
                    ->orWhere('descricao', 'like', "%{$busca}%")
                    ->orWhere('dispositivo', 'like', "%{$busca}%")
                    ->orWhere('sala_chamado', 'like', "%{$busca}%")
                    ->orWhere('cod_chamado', 'like', "%{$busca}%")
                    ->orWhereHas('usuario', fn (Builder $uq) => $uq->where('nome', 'like', "%{$busca}%"));
            });
        }

        return $query;
    }

    public function index(Request $request)
    {
        $usuario = $request->user();

        if (!in_array($usuario->perfil, ['usuario', 'coordenador', 'ti'], true)) {
            return response()->json(['erro' => 'Perfil inválido.'], 403);
        }

        $query = $this->baseQueryParaUsuario($request);
        $this->aplicarFiltros($query, $request);

        $chamados = $query
            ->orderByRaw("CASE WHEN prioridade = 'URGENTE' THEN 0 ELSE 1 END ASC")
            ->orderBy('data', 'desc')
            ->orderBy('cod_chamado', 'desc')
            ->get();

        return response()->json($chamados);
    }

    public function show(Request $request, $id)
    {
        $usuario = $request->user();
        $chamado = Chamado::with([
            'usuario:id_usuario,nome,email,funcao,perfil,possui_rm,iuid_usuario,ativo',
            'equipamento.sala',
            'responsavelTi:id_usuario,nome,email,funcao,perfil',
            'triadoPor:id_usuario,nome,funcao',
            'visualizadoPor:id_usuario,nome,funcao',
        ])->findOrFail($id);

        if ($usuario->isEquipeTi()) {
            if ($chamado->status === 'emAnalise' || $chamado->status === 'recusado' || $chamado->triagem_status !== 'aprovado') {
                return response()->json([
                    'erro' => 'Este chamado ainda aguarda aprovação da coordenação ou não está disponível para atendimento da TI.',
                ], 403);
            }
        } elseif ($usuario->perfil !== 'coordenador' && (int) $chamado->id_usuario !== (int) $usuario->id_usuario) {
            return response()->json(['erro' => 'Você não tem permissão para visualizar este chamado.'], 403);
        }

        // Registrar condição de visualização quando um técnico de TI abre o chamado pela primeira vez
        if ($usuario->isEquipeTi() && $chamado->visualizado_em === null) {
            $chamado->update([
                'visualizado_em' => now(),
                'visualizado_por' => $usuario->id_usuario,
            ]);

            $chamado->refresh()->load([
                'usuario:id_usuario,nome,email,funcao,perfil,possui_rm,iuid_usuario,ativo',
                'equipamento.sala',
                'responsavelTi:id_usuario,nome,email,funcao,perfil',
                'triadoPor:id_usuario,nome,funcao',
                'visualizadoPor:id_usuario,nome,funcao',
            ]);
        }

        return response()->json($chamado);
    }

    /**
     * RF02 & RF03: Abrir chamado (solicitantes e coordenação) e reutilizar histórico próprio.
     * Chamados da coordenação nascem automaticamente aprovados para a fila de TI.
     */
    public function store(StoreChamadoRequest $request)
    {
        $usuario = $request->user();
        $dados = $request->validated();

        if (!empty($dados['chamado_origem_id'])) {
            $origem = Chamado::find($dados['chamado_origem_id']);
            if (!$origem || (int) $origem->id_usuario !== (int) $usuario->id_usuario) {
                return response()->json([
                    'erro' => 'Somente o usuário que criou o chamado original pode reutilizá-lo.',
                ], 403);
            }
        }

        $equipamento = Equipamento::where('num_sala', (int) $dados['sala'])
            ->where(function (Builder $q) use ($dados) {
                $q->where('equipamentos_col', 'like', '%' . trim($dados['dispositivo']) . '%');
            })
            ->first();

        $isCoordenador = $usuario->perfil === 'coordenador';

        $chamado = DB::transaction(function () use ($dados, $usuario, $equipamento, $isCoordenador) {
            $ultimoId = DB::table('chamados')
                ->lockForUpdate()
                ->max('cod_chamado');

            return Chamado::create([
                'cod_chamado' => ($ultimoId ?? 0) + 1,
                'titulo' => trim($dados['titulo']),
                'descricao' => trim($dados['descricao']),
                'categoria' => trim($dados['categoria']),
                'prioridade' => $dados['prioridade'] ?? 'Regular',
                'status' => $isCoordenador ? 'naoVisualizado' : 'emAnalise',
                'data' => now(),
                'id_usuario' => $usuario->id_usuario,
                'num_equipamento' => $equipamento?->num_equipamentos,
                'sala_chamado' => (string) ((int) $dados['sala']),
                'dispositivo' => trim($dados['dispositivo']),
                'visualizado_em' => null,
                'triagem_status' => $isCoordenador ? 'aprovado' : 'pendente',
                'triagem_por' => $isCoordenador ? $usuario->id_usuario : null,
                'triagem_em' => $isCoordenador ? now() : null,
            ]);
        });

        $chamado->load([
            'usuario:id_usuario,nome,email,funcao,perfil,possui_rm,iuid_usuario,ativo',
            'equipamento.sala',
            'responsavelTi:id_usuario,nome,email,funcao,perfil',
            'triadoPor:id_usuario,nome,funcao',
            'visualizadoPor:id_usuario,nome,funcao',
        ]);

        return response()->json([
            'mensagem' => 'Chamado registrado com sucesso.',
            'chamado' => $chamado,
        ], 201);
    }

    /**
     * Triagem pela Coordenadora (aprovar ou recusar sem alterar prioridade).
     */
    public function triagem(TriagemChamadoRequest $request, $id)
    {
        $usuario = $request->user();
        $dados = $request->validated();

        $chamado = Chamado::findOrFail($id);

        if ($chamado->status === 'resolvido') {
            return response()->json([
                'erro' => 'Não é possível realizar triagem de um chamado já resolvido.',
            ], 422);
        }

        $observacao = !empty($dados['observacao']) ? trim((string) $dados['observacao']) : null;

        $updates = [
            'triagem_status' => $dados['decisao'],
            'triagem_por' => $usuario->id_usuario,
            'triagem_em' => now(),
            'triagem_observacao' => $observacao,
        ];

        if ($dados['decisao'] === 'aprovado' && $chamado->status === 'emAnalise') {
            $updates['status'] = 'naoVisualizado';
        } elseif ($dados['decisao'] === 'recusado') {
            $updates['status'] = 'recusado';
        }

        $chamado->update($updates);

        $chamado->load([
            'usuario:id_usuario,nome,email,funcao,perfil,possui_rm,iuid_usuario,ativo',
            'equipamento.sala',
            'responsavelTi:id_usuario,nome,email,funcao,perfil',
            'triadoPor:id_usuario,nome,funcao',
            'visualizadoPor:id_usuario,nome,funcao',
        ]);

        return response()->json([
            'mensagem' => $dados['decisao'] === 'aprovado'
                ? 'Chamado aprovado na triagem e encaminhado à TI.'
                : 'Chamado recusado na triagem e preservado no histórico.',
            'chamado' => $chamado,
        ]);
    }

    /**
     * RF06 & C05: Atualizar status oficial (exclusivo equipe de TI em chamados aprovados).
     * Transições permitidas: naoVisualizado -> emProgresso -> resolvido <-> emProgresso.
     */
    public function atualizarStatus(UpdateStatusChamadoRequest $request, $id)
    {
        $usuario = $request->user();
        $dados = $request->validated();

        $chamado = Chamado::findOrFail($id);

        if ($chamado->status === 'emAnalise' || $chamado->status === 'recusado' || $chamado->triagem_status !== 'aprovado') {
            return response()->json([
                'erro' => 'Somente chamados aprovados pela coordenação podem ser atualizados pela equipe de TI.',
            ], 403);
        }

        $statusAnterior = $chamado->status;
        $statusNovo = $dados['status'];

        $transicoesPermitidas = [
            'naoVisualizado' => ['emProgresso'],
            'emProgresso' => ['resolvido'],
            'resolvido' => ['emProgresso'],
        ];

        if (!in_array($statusNovo, $transicoesPermitidas[$statusAnterior] ?? [], true)) {
            return response()->json([
                'erro' => 'Transição de status inválida para o estado atual do chamado.',
            ], 422);
        }

        $chamado->update([
            'status' => $statusNovo,
            'id_responsavel_ti' => $usuario->id_usuario,
            'visualizado_em' => $chamado->visualizado_em ?? now(),
            'visualizado_por' => $chamado->visualizado_por ?? $usuario->id_usuario,
        ]);

        $chamado->load([
            'usuario:id_usuario,nome,email,funcao,perfil,possui_rm,iuid_usuario,ativo',
            'equipamento.sala',
            'responsavelTi:id_usuario,nome,email,funcao,perfil',
            'triadoPor:id_usuario,nome,funcao',
            'visualizadoPor:id_usuario,nome,funcao',
        ]);

        return response()->json([
            'mensagem' => 'Status atualizado com sucesso.',
            'chamado' => $chamado,
        ]);
    }
}
