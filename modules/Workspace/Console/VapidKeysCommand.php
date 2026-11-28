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

        $keys = VAPID::createVapidKeys();

        $this->components->info('Add these lines to .env (keep the private key secret, never commit it):');
        $this->line('VAPID_PUBLIC_KEY='.$keys['publicKey']);
        $this->line('VAPID_PRIVATE_KEY='.$keys['privateKey']);
        $this->line('VAPID_SUBJECT=mailto:you@your-domain.com');

        return self::SUCCESS;
    }
}
