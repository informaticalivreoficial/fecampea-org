<?php

namespace App\Mail\Web;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Mail\Markdown;

class AtendimentoRetorno extends Mailable
{
    use Queueable, SerializesModels;

    private $retorno;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(array $retorno)
    {
        $this->retorno = $retorno;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $fromAddress = config('mail.from.address') ?: $this->retorno['siteemail'];
        $fromName = config('mail.from.name') ?: $this->retorno['sitename'];

        return $this->replyTo($this->retorno['siteemail'], $this->retorno['sitename'])
            ->to($this->retorno['reply_email'], $this->retorno['reply_name'])
            ->from($fromAddress, $fromName)
            ->subject('#Atendimento: ' . $this->retorno['sitename'])
            ->markdown('emails.atendimento-retorno', [
                'nome' => $this->retorno['reply_name'],
                'sitename' => $this->retorno['sitename']
        ]);
    }
}
