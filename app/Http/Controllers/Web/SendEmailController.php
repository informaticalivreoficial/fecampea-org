<?php

namespace App\Http\Controllers\Web;

use App\Helpers\Renato;
use App\Http\Controllers\Controller;
use App\Mail\Web\Atendimento;
use App\Mail\Web\AtendimentoRetorno;
use App\Mail\Web\ParceiroSend;
use App\Models\Newsletter;
use App\Models\NewsletterCat;
use App\Models\Parceiro;
use App\Services\ConfigService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class SendEmailController extends Controller
{
    protected $configService;

    public function __construct(ConfigService $configService)
    {
        $this->configService = $configService;
    }

    /**
     * Formulário de contato do site.
     */
    public function sendEmail(Request $request)
    {
        if ($this->isSpam($request)) {
            return response()->json(['error' => 'Não foi possível enviar a mensagem.']);
        }

        $validator = Validator::make($request->all(), [
            'nome' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'mensagem' => ['required', 'string', 'max:5000'],
        ], [
            'nome.required' => 'Por favor preencha o campo Nome.',
            'email.required' => 'Por favor preencha o campo E-mail.',
            'email.email' => 'O campo E-mail não tem um formato válido.',
            'mensagem.required' => 'Por favor preencha o campo Mensagem.',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->first()]);
        }

        $config = $this->configService->getConfig();

        $data = [
            'sitename' => $config->nomedosite,
            'siteemail' => $config->email,
            'reply_name' => $request->nome,
            'reply_email' => $request->email,
            'mensagem' => $request->mensagem,
        ];

        try {
            Mail::send(new Atendimento($data));

            Mail::send(new AtendimentoRetorno([
                'sitename' => $config->nomedosite,
                'siteemail' => $config->email,
                'reply_name' => $request->nome,
                'reply_email' => $request->email,
            ]));
        } catch (\Throwable $e) {
            Log::error('Falha ao enviar e-mail de atendimento: ' . $e->getMessage(), [
                'email' => $request->email,
            ]);

            return response()->json([
                'error' => 'Não foi possível enviar sua mensagem agora. Tente novamente em instantes.',
            ]);
        }

        return response()->json([
            'success' => 'Obrigado ' . Renato::getPrimeiroNome($request->nome) . ', sua mensagem foi enviada com sucesso!',
        ]);
    }

    /**
     * Newsletter do rodapé.
     */
    public function sendNewsletter(Request $request)
    {
        if ($this->isSpam($request)) {
            return response()->json(['error' => 'Não foi possível concluir o cadastro.']);
        }

        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email', 'max:150'],
            'nome' => ['nullable', 'string', 'max:150'],
        ], [
            'email.required' => 'Por favor preencha o campo E-mail.',
            'email.email' => 'O campo E-mail não tem um formato válido.',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->first()]);
        }

        $newsletter = Newsletter::where('email', $request->email)->first();

        if ($newsletter) {
            if ((int) $newsletter->status !== 1) {
                $newsletter->update(['status' => 1]);
            }

            return response()->json(['success' => 'Seu e-mail já está cadastrado em nossa newsletter!']);
        }

        $categoriaPadrao = NewsletterCat::where('sistema', 1)->first();

        Newsletter::create([
            'email' => $request->email,
            'nome' => $request->nome ?: '#Cadastrado pelo Site',
            'categoria' => $categoriaPadrao->id ?? null,
            'autorizacao' => 1,
            'status' => 1,
        ]);

        return response()->json(['success' => 'Obrigado! Seu e-mail foi cadastrado com sucesso.']);
    }

    /**
     * Formulário de contato de um parceiro.
     */
    public function sendEmailParceiro(Request $request)
    {
        if ($this->isSpam($request)) {
            return response()->json(['error' => 'Não foi possível enviar a mensagem.']);
        }

        $validator = Validator::make($request->all(), [
            'parceiro_id' => ['required', 'integer', 'exists:parceiros,id'],
            'nome' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'mensagem' => ['required', 'string', 'max:5000'],
        ], [
            'nome.required' => 'Por favor preencha o campo Nome.',
            'email.required' => 'Por favor preencha o campo E-mail.',
            'email.email' => 'O campo E-mail não tem um formato válido.',
            'mensagem.required' => 'Por favor preencha o campo Mensagem.',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->first()]);
        }

        $parceiro = Parceiro::find($request->parceiro_id);

        if (!$parceiro) {
            return response()->json(['error' => 'Parceiro não encontrado.']);
        }

        $data = [
            'sitename' => $parceiro->name,
            'siteemail' => $parceiro->email,
            'reply_name' => $request->nome,
            'reply_email' => $request->email,
            'mensagem' => $request->mensagem,
            'config_site_name' => $this->configService->getConfig()->nomedosite,
        ];

        try {
            Mail::send(new ParceiroSend($data));
        } catch (\Throwable $e) {
            Log::error('Falha ao enviar e-mail para parceiro: ' . $e->getMessage(), [
                'parceiro_id' => $parceiro->id,
            ]);

            return response()->json([
                'error' => 'Não foi possível enviar sua mensagem agora. Tente novamente em instantes.',
            ]);
        }

        $parceiro->increment('email_send_count');

        return response()->json([
            'success' => 'Obrigado ' . Renato::getPrimeiroNome($request->nome) . ', sua mensagem foi enviada para <b>' . e($parceiro->name) . '</b> com sucesso!',
        ]);
    }

    /**
     * Honeypot simples usado nos formulários públicos.
     */
    private function isSpam(Request $request): bool
    {
        return !empty($request->bairro) || !empty($request->cidade);
    }
}
