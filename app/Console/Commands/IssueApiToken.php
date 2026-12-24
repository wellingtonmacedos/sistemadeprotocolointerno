<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Emite (ou revoga) o token de API usado pelo sistema de gabinete.
 */
class IssueApiToken extends Command
{
    protected $signature = 'api:token
        {email : E-mail do usuário (vereador/gabinete) que receberá o token}
        {--name=gabinete : Nome identificador do token}
        {--revoke : Revoga os tokens atuais do usuário em vez de emitir um novo}';

    protected $description = 'Emite ou revoga o token de API para integração com o sistema de gabinete.';

    public function handle(): int
    {
        $email = (string) $this->argument('email');

        $user = User::query()->withoutGlobalScope('institution')->where('email', $email)->first();

        if (! $user) {
            $this->error("Usuário não encontrado: {$email}");

            return self::FAILURE;
        }

        if ($this->option('revoke')) {
            $count = $user->tokens()->count();
            $user->tokens()->delete();
            $this->info("Tokens revogados: {$count}");

            return self::SUCCESS;
        }

        if ($user->institution_id === null) {
            $this->error('Este usuário não pertence a uma Câmara. A integração exige um usuário vinculado a uma instituição.');

            return self::FAILURE;
        }

        if ($user->councilor_id === null) {
            $this->warn('Atenção: o usuário não está vinculado a um vereador. A criação de proposições pela API será recusada.');
        }

        $token = $user->createToken((string) $this->option('name'))->plainTextToken;

        $this->info('Token emitido. Guarde-o agora — ele não será exibido novamente.');
        $this->newLine();
        $this->line($token);

        return self::SUCCESS;
    }
}
