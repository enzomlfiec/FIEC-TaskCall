<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public static function resolverResponsavelId(): int
    {
        $anaId = Usuario::where('email', 'ana.picolomini@fiec.edu.br')->value('id_usuario');
        if ($anaId) {
            return (int) $anaId;
        }

        return (int) (Usuario::where('perfil', 'coordenador')->value('id_usuario') ?? 0);
    }

    public static function gerarIdentificadorInternoUnico(): int
    {
        $candidato = max(9000001, (int) (Usuario::max('iuid_usuario') ?? 9000000) + 1);
        while (Usuario::where('iuid_usuario', $candidato)->exists()) {
            $candidato++;
        }

        return $candidato;
    }

    /**
     * Cadastro público institucional (@fiec.edu.br).
     * E-mails com números identificam alunos/funcionários da equipe de TI (perfil "ti").
     */
    public function register(RegisterRequest $request)
    {
        $dados = $request->validated();

        $email = mb_strtolower(trim($dados['email']), 'UTF-8');
        $localPart = explode('@', $email)[0] ?? '';
        $rmInformado = trim((string) ($dados['rm'] ?? $dados['iuid_usuario'] ?? ''));

        $possuiRm = false;
        $iuidUsuario = null;
        $funcao = null;
        $perfil = 'usuario';

        // Regra 1: Alunos/Técnicos de TI possuem números (RM) antes de @fiec.edu.br
        if (preg_match('/(\d+)/', $localPart, $match)) {
            $rmDoEmail = $match[1];
            if ($rmInformado === '' || !ctype_digit($rmInformado)) {
                throw ValidationException::withMessages([
                    'rm' => ['O RM é obrigatório para contas de técnicos e deve conter apenas números.'],
                ]);
            }
            if ($rmInformado !== $rmDoEmail && (int) $rmInformado !== (int) $rmDoEmail) {
                throw ValidationException::withMessages([
                    'rm' => ['O RM informado deve corresponder aos números presentes no e-mail institucional.'],
                ]);
            }

            $rmInt = (int) $rmDoEmail;
            if (Usuario::where('iuid_usuario', $rmInt)->exists()) {
                throw ValidationException::withMessages([
                    'rm' => ['Este RM já está cadastrado no sistema.'],
                ]);
            }

            $possuiRm = true;
            $iuidUsuario = $rmInt;
            $funcao = 'Técnico';
            $perfil = 'ti';
        } elseif (str_contains($localPart, '.')) {
            // Regra 2: Professores (nome.sobrenome@fiec.edu.br) — RM não obrigatório
            if ($rmInformado !== '') {
                if (!ctype_digit($rmInformado)) {
                    throw ValidationException::withMessages([
                        'rm' => ['O Nº de Identificação (RM) deve conter apenas dígitos.'],
                    ]);
                }
                $rmInt = (int) $rmInformado;
                if (Usuario::where('iuid_usuario', $rmInt)->exists()) {
                    throw ValidationException::withMessages([
                        'rm' => ['Este Nº de Identificação (RM) já está cadastrado.'],
                    ]);
                }
                $possuiRm = true;
                $iuidUsuario = $rmInt;
            } else {
                $possuiRm = false;
                $iuidUsuario = self::gerarIdentificadorInternoUnico();
            }

            $funcao = 'Professor';
        } else {
            // Regra 3: Funcionários administrativos sem padrão identificável — não inventar cargo
            if ($rmInformado !== '') {
                if (!ctype_digit($rmInformado)) {
                    throw ValidationException::withMessages([
                        'rm' => ['O Nº de Identificação (RM) deve conter apenas dígitos.'],
                    ]);
                }
                $rmInt = (int) $rmInformado;
                if (Usuario::where('iuid_usuario', $rmInt)->exists()) {
                    throw ValidationException::withMessages([
                        'rm' => ['Este Nº de Identificação (RM) já está cadastrado.'],
                    ]);
                }
                $possuiRm = true;
                $iuidUsuario = $rmInt;
            } else {
                $possuiRm = false;
                $iuidUsuario = self::gerarIdentificadorInternoUnico();
            }

            $funcao = null;
        }

        $usuario = Usuario::create([
            'nome' => trim($dados['nome']),
            'email' => $email,
            'iuid_usuario' => $iuidUsuario,
            'senha' => Hash::make($dados['senha']),
            'cod_responsavel' => self::resolverResponsavelId(),
            'funcao' => $funcao,
            'perfil' => $perfil,
            'possui_rm' => $possuiRm,
            'ativo' => true,
        ]);

        return response()->json([
            'mensagem' => 'Cadastro realizado com sucesso.',
            'usuario' => $usuario,
        ], 201);
    }

    /**
     * Login por E-mail institucional ou RM (somente para quem possui RM real).
     */
    public function login(LoginRequest $request)
    {
        $dados = $request->validated();

        $identificador = trim((string) ($dados['login'] ?? $dados['email'] ?? ''));

        if ($identificador === '') {
            throw ValidationException::withMessages([
                'login' => ['Informe seu RM ou e-mail institucional.'],
            ]);
        }

        if (str_contains($identificador, '@')) {
            $usuario = Usuario::where('email', mb_strtolower($identificador, 'UTF-8'))->first();
        } elseif (ctype_digit($identificador)) {
            $usuario = Usuario::where('iuid_usuario', (int) $identificador)
                ->where('possui_rm', true)
                ->first();
        } else {
            throw ValidationException::withMessages([
                'login' => ['Informe um e-mail institucional ou um RM numérico válido.'],
            ]);
        }

        if (!$usuario || empty($usuario->senha) || !Hash::check($dados['senha'], $usuario->senha)) {
            throw ValidationException::withMessages([
                'login' => ['RM/E-mail ou senha incorretos.'],
            ]);
        }

        if (!$usuario->ativo) {
            return response()->json([
                'erro' => 'Sua conta está inativa. Entre em contato com o setor de TI.',
                'mensagem' => 'Sua conta está inativa. Entre em contato com o setor de TI.',
            ], 403);
        }

        $usuario->update([
            'ultimo_acesso_em' => now(),
        ]);

        $token = $usuario->createToken('taskcall')->plainTextToken;

        return response()->json([
            'mensagem' => 'Login realizado com sucesso.',
            'token' => $token,
            'usuario' => $usuario->fresh(),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'mensagem' => 'Logout realizado com sucesso.',
        ]);
    }

    public function me(Request $request)
    {
        return response()->json($request->user());
    }
}
