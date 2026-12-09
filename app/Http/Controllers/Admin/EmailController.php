<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\Admin\AdminSend;
use App\Mail\Admin\SuporteSend;
use App\Models\Parceiro;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class EmailController extends Controller
{
    /**
     * Abre o formulário de envio já com o destinatário preenchido.
     */
    public function send(Request $request)
    {
        $destinatario = [
            'nome' => $request->nome ?? '',
            'email' => $request->email ?? '',
        ];

        if ($request->parametro === 'user' && $request->id) {
            $user = User::find($request->id);
            if ($user) {
                $destinatario = ['nome' => $user->name, 'email' => $user->email];
            }
        }

        if ($request->parametro === 'parceiro' && $request->id) {
            $parceiro = Parceiro::find($request->id);
            if ($parceiro) {
                $destinatario = ['nome' => $parceiro->name, 'email' => $parceiro->email];
            }
        }

        return view('admin.email.send', [
            'destinatario' => $destinatario,
        ]);
    }

    public function sendEmail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'destinatario_email' => ['required', 'email', 'max:150'],
            'assunto' => ['required', 'string', 'max:200'],
            'mensagem' => ['required', 'string'],
            'anexos.*' => ['nullable', 'file', 'max:5120'],
        ], [
            'destinatario_email.required' => 'Informe um destinatário para o envio.',
            'destinatario_email.email' => 'O e-mail do destinatário não é válido.',
            'assunto.required' => 'Por favor preencha o campo assunto.',
            'mensagem.required' => 'Por favor escreva a mensagem.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withInput()->with([
                'color' => 'danger',
                'message' => $validator->errors()->first(),
            ]);
        }

        $data = [
            'reply_name' => $request->remetente_nome,
            'reply_email' => $request->remetente_email,
            'destinatario_email' => $request->destinatario_email,
            'destinatario_nome' => $request->destinatario_nome ?: $request->destinatario_email,
            'sitename' => $request->sitename,
            'assunto' => $request->assunto,
            'mensagem' => $request->mensagem,
        ];

        if ($request->filled('copiapara')) {
            $data['copiapara'] = $request->copiapara;
        }

        if ($request->hasFile('anexos')) {
            $data['anexo'] = $request->file('anexos');
        }

        try {
            Mail::send(new AdminSend($data));
        } catch (\Throwable $e) {
            Log::error('Falha ao enviar e-mail pelo painel: ' . $e->getMessage(), [
                'destinatario' => $request->destinatario_email,
            ]);

            return redirect()->back()->withInput()->with([
                'color' => 'danger',
                'message' => 'Não foi possível enviar o e-mail agora. Tente novamente em instantes.',
            ]);
        }

        return redirect()->route('email.success')->with([
            'color' => 'success',
            'message' => 'Email enviado com sucesso!',
        ]);
    }

    public function success()
    {
        return view('admin.email.success');
    }

    public function suporte(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'mensagem' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->first()]);
        }

        $data = [
            'username' => $request->username,
            'email' => $request->email,
            'sitename' => $request->sitename,
            'mensagem' => $request->mensagem,
        ];

        try {
            Mail::send(new SuporteSend($data));
        } catch (\Throwable $e) {
            Log::error('Falha ao enviar solicitação de suporte: ' . $e->getMessage());

            return response()->json([
                'error' => 'Não foi possível enviar sua solicitação agora. Tente novamente em instantes.',
            ]);
        }

        return response()->json([
            'success' => 'Obrigado, sua solicitação de suporte foi enviada com sucesso!',
        ]);
    }
}
