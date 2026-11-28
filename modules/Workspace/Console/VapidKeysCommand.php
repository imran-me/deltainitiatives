<?php

namespace Modules\Workspace\Console;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class VapidKeysCommand extends Command
{
    protected $signature = 'workspace:vapid-keys';

    protected $description = 'Generate a VAPID key pair for Web Push (printed, never written to disk)';

    public function handle(): int
    {
        if (! class_exists(VAPID::class)) {
            $this->components->error('minishlink/web-push is not installed. Run composer install.');

            return self::FAILURE;
        }

        try {
            $keys = VAPID::createVapidKeys();
        } catch (\Throwable $e) {
            $this->components->error('OpenSSL could not create an EC key: '.$e->getMessage().' (on Windows set OPENSSL_CONF to your openssl.cnf).');

            return self::FAILURE;
        }

        $this->components->info('Add these lines to .env (keep the private key secret, never commit it):');
        $this->line('VAPID_PUBLIC_KEY='.$keys['publicKey']);
        $this->line('VAPID_PRIVATE_KEY='.$keys['privateKey']);
        $this->line('VAPID_SUBJECT=mailto:you@your-domain.com');

        return self::SUCCESS;
    }
}
