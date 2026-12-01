<?php

namespace Database\Seeders;

use App\Http\Controllers\AuthController;
use App\Models\Chamado;
use App\Models\Equipamento;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoDadosSeeder extends Seeder
{
    public function run(): void
    {
        $ana = Usuario::where('email', 'ana.picolomini@fiec.edu.br')->first();
        if (!$ana) {
            $this->call(MasterUsersSeeder::class);
            $ana = Usuario::where('email', 'ana.picolomini@fiec.edu.br')->firstOrFail();
        }

        $anaId = (int) $ana->id_usuario;

        // 1. Professores reais da FIEC (3 contas)
        $professoresDados = [
            ['nome' => 'Gustavo Dias', 'email' => 'gustavo.dias@fiec.edu.br', 'funcao' => 'Professor'],
            ['nome' => 'Tathiana Kokumia', 'email' => 'tathiana.kokumia@fiec.edu.br', 'funcao' => 'Professora'],
            ['nome' => 'Adileine Carla Ferraz', 'email' => 'adileine.ferraz@fiec.edu.br', 'funcao' => 'Professora'],
        ];

        $professores = [];
        foreach ($professoresDados as $profData) {
            $prof = Usuario::firstOrCreate(
                ['email' => $profData['email']],
                [
                    'nome' => $profData['nome'],
                    'iuid_usuario' => AuthController::gerarIdentificadorInternoUnico(),
                    'senha' => Hash::make('prof1234'),
                    'cod_responsavel' => $anaId,
                    'funcao' => $profData['funcao'],
                    'perfil' => 'usuario',
                    'possui_rm' => false,
                    'ativo' => true,
                ]
            );
            $professores[] = $prof;
        }

        // 2. Equipe de TI — 5 alunos responsáveis pelo sistema (RM real preservado no e-mail)
        $tisDados = [
            ['nome' => 'Ana Claudia Pereira', 'email' => 'ana12345@fiec.edu.br', 'iuid' => 12345],
            ['nome' => 'Enzo Meneghin Lustosa', 'email' => 'enzo00401@fiec.edu.br', 'iuid' => 401],
            ['nome' => 'Kauan Akihiro', 'email' => 'kauan00000@fiec.edu.br', 'iuid' => 0],
            ['nome' => 'Lucas Evangelista Dourado', 'email' => 'lucas10203@fiec.edu.br', 'iuid' => 10203],
            ['nome' => 'Natan da Silva Goldoni', 'email' => 'natan54321@fiec.edu.br', 'iuid' => 54321],
        ];

        $tecnicos = [];
        foreach ($tisDados as $tiData) {
            $ti = Usuario::firstOrCreate(
                ['email' => $tiData['email']],
                [
                    'nome' => $tiData['nome'],
                    'iuid_usuario' => $tiData['iuid'],
                    'senha' => Hash::make('ti123456'),
                    'cod_responsavel' => $anaId,
                    'funcao' => 'Técnico',
                    'perfil' => 'ti',
                    'possui_rm' => true,
                    'ativo' => true,
                ]
            );
            $tecnicos[] = $ti;
        }

        // Garantir vínculo de todos os usuários com a Coordenadora Ana Picolomini
        Usuario::query()->update(['cod_responsavel' => $anaId]);

        // 3. 21 chamados de professores com datas variadas (Fev-Nov 2026) e todos os status
        $chamadosProfessores = [
            // --- Em Análise (4) ---
            [
                'prof_idx' => 0,
                'ti_idx' => null,
                'titulo' => 'Computador reiniciando durante compilação',
                'sala' => '39',
                'categoria' => 'Hardware',
                'dispositivo' => 'Desktop Lenovo',
                'descricao' => 'A estação da fila central desliga sozinha ao compilar projetos maiores no ambiente local.',
                'prioridade' => 'Regular',
                'status' => 'emAnalise',
                'triagem' => 'pendente',
                'visualizado' => false,
                'data' => '2026-11-28 09:10:00',
            ],
            [
                'prof_idx' => 1,
                'ti_idx' => null,
                'titulo' => 'Extensões do VS Code não carregam no perfil',
                'sala' => '40',
                'categoria' => 'Software',
                'dispositivo' => 'Máquina 12',
                'descricao' => 'Ao abrir o editor na estação 12, as extensões de PHP e HTML não são reconhecidas.',
                'prioridade' => 'Regular',
                'status' => 'emAnalise',
                'triagem' => 'pendente',
                'visualizado' => false,
                'data' => '2026-11-25 14:30:00',
            ],
            [
                'prof_idx' => 2,
                'ti_idx' => null,
                'titulo' => 'Wi-Fi institucional oscila na bancada do fundo',
                'sala' => '32',
                'categoria' => 'Rede',
                'dispositivo' => 'Access Point 02',
                'descricao' => 'Conexão cai a cada poucos minutos durante atividades com envio de arquivos pela turma.',
                'prioridade' => 'Regular',
                'status' => 'emAnalise',
                'triagem' => 'pendente',
                'visualizado' => false,
                'data' => '2026-11-23 19:45:00',
            ],
            [
                'prof_idx' => 0,
                'ti_idx' => null,
                'titulo' => 'Monitor sem sinal no cabo DisplayPort',
                'sala' => '35',
                'categoria' => 'Hardware',
                'dispositivo' => 'Monitor 08',
                'descricao' => 'O monitor permanece em modo de espera mesmo após reiniciar o gabinete da bancada.',
                'prioridade' => 'Regular',
                'status' => 'emAnalise',
                'triagem' => 'pendente',
                'visualizado' => false,
                'data' => '2026-11-21 10:20:00',
            ],

            // --- Não Visualizados (4 de professores + 1 da coordenação) ---
            [
                'prof_idx' => 0,
                'ti_idx' => null,
                'titulo' => 'Projetor não liga no início da aula',
                'sala' => '39',
                'categoria' => 'Hardware',
                'dispositivo' => 'Projetor Epson 01',
                'descricao' => 'Equipamento não responde pelo controle remoto nem pelo botão físico para apresentação em sala.',
                'prioridade' => 'URGENTE',
                'status' => 'naoVisualizado',
                'triagem' => 'aprovado',
                'visualizado' => false,
                'data' => '2026-11-26 08:15:00',
            ],
            [
                'prof_idx' => 1,
                'ti_idx' => null,
                'titulo' => 'Veyon Master não detecta máquinas da fila A',
                'sala' => '40',
                'categoria' => 'Software',
                'dispositivo' => 'Máquina Professor',
                'descricao' => 'Cinco computadores da primeira fileira aparecem como desconectados no painel docente.',
                'prioridade' => 'Regular',
                'status' => 'naoVisualizado',
                'triagem' => 'aprovado',
                'visualizado' => false,
                'data' => '2026-11-18 13:50:00',
            ],
            [
                'prof_idx' => 2,
                'ti_idx' => null,
                'titulo' => 'Cabo de rede desconectado na bancada 07',
                'sala' => '38',
                'categoria' => 'Rede',
                'dispositivo' => 'Máquina 07',
                'descricao' => 'Ponto de rede da bancada 07 está sem link e com a trava do conector quebrada.',
                'prioridade' => 'Regular',
                'status' => 'naoVisualizado',
                'triagem' => 'aprovado',
                'visualizado' => false,
                'data' => '2026-10-29 20:10:00',
            ],
            [
                'prof_idx' => 0,
                'ti_idx' => null,
                'titulo' => 'Teclado com teclas falhando no posto 15',
                'sala' => '25',
                'categoria' => 'Hardware',
                'dispositivo' => 'Desktop Dell',
                'descricao' => 'Teclas Enter e Backspace não respondem ao digitar códigos no laboratório.',
                'prioridade' => 'Regular',
                'status' => 'naoVisualizado',
                'triagem' => 'aprovado',
                'visualizado' => false,
                'data' => '2026-09-17 08:40:00',
            ],

            // --- Em Progresso (5 de professores + 1 da coordenação) ---
            [
                'prof_idx' => 1,
                'ti_idx' => 0,
                'titulo' => 'Queda de rede em todas as bancadas do laboratório',
                'sala' => '40',
                'categoria' => 'Rede',
                'dispositivo' => 'Switch 24 portas',
                'descricao' => 'Todas as estações perderam acesso à rede interna e à internet no início da aula prática.',
                'prioridade' => 'URGENTE',
                'status' => 'emProgresso',
                'triagem' => 'aprovado',
                'visualizado' => true,
                'data' => '2026-11-27 19:20:00',
            ],
            [
                'prof_idx' => 2,
                'ti_idx' => 1,
                'titulo' => 'XAMPP apresenta conflito de porta no MySQL',
                'sala' => '39',
                'categoria' => 'Software',
                'dispositivo' => 'Máquina 04',
                'descricao' => 'Serviço MySQL do XAMPP não inicia por porta 3306 ocupada ao abrir o painel de controle.',
                'prioridade' => 'Regular',
                'status' => 'emProgresso',
                'triagem' => 'aprovado',
                'visualizado' => true,
                'data' => '2026-11-12 14:15:00',
            ],
            [
                'prof_idx' => 0,
                'ti_idx' => 2,
                'titulo' => 'Computador não reconhece dispositivo USB frontal',
                'sala' => '25',
                'categoria' => 'Hardware',
                'dispositivo' => 'Desktop HP',
                'descricao' => 'As entradas USB frontais não leem pen drive nem adaptador de apresentação.',
                'prioridade' => 'Regular',
                'status' => 'emProgresso',
                'triagem' => 'aprovado',
                'visualizado' => true,
                'data' => '2026-10-14 09:30:00',
            ],
            [
                'prof_idx' => 1,
                'ti_idx' => 3,
                'titulo' => 'Sistema de áudio da sala com ruído intermitente',
                'sala' => '28',
                'categoria' => 'Hardware',
                'dispositivo' => 'Caixa de Som 01',
                'descricao' => 'Caixa de som emite chiado forte ao reproduzir vídeos de apoio durante a explicação.',
                'prioridade' => 'Regular',
                'status' => 'emProgresso',
                'triagem' => 'aprovado',
                'visualizado' => true,
                'data' => '2026-08-22 16:00:00',
            ],
            [
                'prof_idx' => 2,
                'ti_idx' => 4,
                'titulo' => 'Instalar pacote Node.js LTS nas estações',
                'sala' => '35',
                'categoria' => 'Software',
                'dispositivo' => 'Desktop Dell',
                'descricao' => 'Necessário atualizar o Node.js e npm para versão LTS nas máquinas da aula de Front-end.',
                'prioridade' => 'Regular',
                'status' => 'emProgresso',
                'triagem' => 'aprovado',
                'visualizado' => true,
                'data' => '2026-07-09 20:25:00',
            ],

            // --- Resolvidos (6 de professores + 1 da coordenação) ---
            [
                'prof_idx' => 0,
                'ti_idx' => 1,
                'titulo' => 'Navegador bloqueando acesso ao portal acadêmico',
                'sala' => '14',
                'categoria' => 'Software',
                'dispositivo' => 'Máquina 22',
                'descricao' => 'Aviso de certificado inválido ao tentar abrir o portal de notas na máquina 22.',
                'prioridade' => 'Regular',
                'status' => 'resolvido',
                'triagem' => 'aprovado',
                'visualizado' => true,
                'data' => '2026-06-18 11:05:00',
            ],
            [
                'prof_idx' => 1,
                'ti_idx' => 2,
                'titulo' => 'Mouse sem resposta no clique esquerdo',
                'sala' => '36',
                'categoria' => 'Hardware',
                'dispositivo' => 'Máquina 11',
                'descricao' => 'Periférico falha ao selecionar textos e arrastar elementos na tela.',
                'prioridade' => 'Regular',
                'status' => 'resolvido',
                'triagem' => 'aprovado',
                'visualizado' => true,
                'data' => '2026-05-27 15:40:00',
            ],
            [
                'prof_idx' => 2,
                'ti_idx' => 3,
                'titulo' => 'Ponto de rede sem link na bancada do professor',
                'sala' => '39',
                'categoria' => 'Rede',
                'dispositivo' => 'Máquina Professor',
                'descricao' => 'Estação docente ficou sem conexão cabeada antes da avaliação prática.',
                'prioridade' => 'Regular',
                'status' => 'resolvido',
                'triagem' => 'aprovado',
                'visualizado' => true,
                'data' => '2026-04-15 19:15:00',
            ],
            [
                'prof_idx' => 0,
                'ti_idx' => 4,
                'titulo' => 'Atualização do Git e Composer nos computadores',
                'sala' => '21',
                'categoria' => 'Software',
                'dispositivo' => 'Notebook Lenovo',
                'descricao' => 'Solicitada atualização das ferramentas de linha de comando para aulas de PHP e Laravel.',
                'prioridade' => 'Regular',
                'status' => 'resolvido',
                'triagem' => 'aprovado',
                'visualizado' => true,
                'data' => '2026-03-25 08:50:00',
            ],
            [
                'prof_idx' => 1,
                'ti_idx' => 0,
                'titulo' => 'Substituição de cabo HDMI danificado no teto',
                'sala' => '40',
                'categoria' => 'Hardware',
                'dispositivo' => 'Projetor Sala 40',
                'descricao' => 'Imagem apresentava falhas cor-de-rosa por mau contato no cabo HDMI da mesa.',
                'prioridade' => 'Regular',
                'status' => 'resolvido',
                'triagem' => 'aprovado',
                'visualizado' => true,
                'data' => '2026-02-18 14:20:00',
            ],
            [
                'prof_idx' => 2,
                'ti_idx' => 2,
                'titulo' => 'Liberação de porta para teste de API local',
                'sala' => '30',
                'categoria' => 'Rede',
                'dispositivo' => 'Desktop Dell',
                'descricao' => 'Firewall local bloqueava requisições entre frontend e backend na rede do laboratório.',
                'prioridade' => 'Regular',
                'status' => 'resolvido',
                'triagem' => 'aprovado',
                'visualizado' => true,
                'data' => '2026-09-04 21:00:00',
            ],

            // --- Recusados (2) ---
            [
                'prof_idx' => 1,
                'ti_idx' => null,
                'titulo' => 'Troca de lâmpada queimada no corredor',
                'sala' => '32',
                'categoria' => 'Hardware',
                'dispositivo' => 'Iluminação Geral',
                'descricao' => 'Luminária próxima à entrada da sala 32 está piscando e precisa de substituição.',
                'prioridade' => 'Regular',
                'status' => 'recusado',
                'triagem' => 'recusado',
                'triagem_observacao' => 'Solicitação encaminhada à manutenção predial por não se tratar de equipamento de TI.',
                'visualizado' => false,
                'data' => '2026-06-03 16:35:00',
            ],
            [
                'prof_idx' => 2,
                'ti_idx' => null,
                'titulo' => 'Solicitação duplicada para cabo de rede da sala 38',
                'sala' => '38',
                'categoria' => 'Rede',
                'dispositivo' => 'Switch Sala 38',
                'descricao' => 'Novo registro sobre o ponto de rede da sala 38 já reportado anteriormente.',
                'prioridade' => 'Regular',
                'status' => 'recusado',
                'triagem' => 'recusado',
                'triagem_observacao' => 'Chamado recusado por duplicidade com solicitação já encaminhada para a mesma sala.',
                'visualizado' => false,
                'data' => '2026-10-07 19:55:00',
            ],
        ];

        // 4. 3 chamados da Coordenadora Ana Picolomini (já aprovados automaticamente)
        $chamadosCoordenadora = [
            [
                'ti_idx' => null,
                'titulo' => 'Atualizar permissões da pasta compartilhada na rede',
                'sala' => '14',
                'categoria' => 'Rede',
                'dispositivo' => 'Servidor Arquivos',
                'descricao' => 'Liberar acesso de leitura aos cronogramas de laboratório para os docentes do semestre.',
                'prioridade' => 'Regular',
                'status' => 'naoVisualizado',
                'triagem' => 'aprovado',
                'visualizado' => false,
                'data' => '2026-11-24 15:05:00',
            ],
            [
                'ti_idx' => 0,
                'titulo' => 'Configurar impressora da coordenação na rede',
                'sala' => '10',
                'categoria' => 'Hardware',
                'dispositivo' => 'Impressora HP Laser',
                'descricao' => 'Impressora apresenta fila travada ao imprimir relatórios de frequência dos laboratórios.',
                'prioridade' => 'Regular',
                'status' => 'emProgresso',
                'triagem' => 'aprovado',
                'visualizado' => true,
                'data' => '2026-11-10 10:45:00',
            ],
            [
                'ti_idx' => 4,
                'titulo' => 'Reconfigurar acesso do terminal da secretaria',
                'sala' => '10',
                'categoria' => 'Rede',
                'dispositivo' => 'Terminal Secretaria',
                'descricao' => 'Ajustar mapeamento de unidade de rede após manutenção preventiva no setor.',
                'prioridade' => 'Regular',
                'status' => 'resolvido',
                'triagem' => 'aprovado',
                'visualizado' => true,
                'data' => '2026-08-06 10:15:00',
            ],
        ];

        DB::transaction(function () use ($chamadosProfessores, $chamadosCoordenadora, $professores, $tecnicos, $ana) {
            $proximoCod = (int) (DB::table('chamados')->lockForUpdate()->max('cod_chamado') ?? 0) + 1;

            $inserirChamado = function (array $item, Usuario $autor) use (&$proximoCod, $tecnicos, $ana) {
                $jaExiste = Chamado::where('titulo', $item['titulo'])
                    ->where('id_usuario', $autor->id_usuario)
                    ->exists();

                if ($jaExiste) {
                    return;
                }

                $tecnico = $item['ti_idx'] !== null ? $tecnicos[$item['ti_idx']] : null;
                $equipamento = Equipamento::where('num_sala', (int) $item['sala'])
                    ->where('equipamentos_col', 'like', '%' . $item['dispositivo'] . '%')
                    ->first();

                $cod = $proximoCod++;
                $temTriagemDecidida = in_array($item['triagem'], ['aprovado', 'recusado'], true);

                Chamado::create([
                    'cod_chamado' => $cod,
                    'titulo' => $item['titulo'],
                    'descricao' => $item['descricao'],
                    'categoria' => $item['categoria'],
                    'prioridade' => $item['prioridade'],
                    'status' => $item['status'],
                    'data' => $item['data'],
                    'id_usuario' => $autor->id_usuario,
                    'num_equipamento' => $equipamento?->num_equipamentos,
                    'sala_chamado' => $item['sala'],
                    'dispositivo' => $item['dispositivo'],
                    'visualizado_em' => $item['visualizado'] ? $item['data'] : null,
                    'visualizado_por' => $item['visualizado'] && $tecnico ? $tecnico->id_usuario : null,
                    'triagem_status' => $item['triagem'],
                    'triagem_por' => $temTriagemDecidida ? $ana->id_usuario : null,
                    'triagem_em' => $temTriagemDecidida ? $item['data'] : null,
                    'triagem_observacao' => $item['triagem_observacao'] ?? null,
                    'id_responsavel_ti' => $tecnico?->id_usuario,
                ]);
            };

            foreach ($chamadosProfessores as $item) {
                $inserirChamado($item, $professores[$item['prof_idx']]);
            }

            foreach ($chamadosCoordenadora as $item) {
                $inserirChamado($item, $ana);
            }
        });
    }
}
