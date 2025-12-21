<?php

namespace ESolution\BCAPayment\Console;

use Illuminate\Console\Command;
use ESolution\BCAPayment\Services\Reconciler;

class BcaReconcileCommand extends Command
{
    protected $signature = 'bca:reconcile {--limit=100}';
    protected $description = 'Reconcile BCA eCollection billings by inquiring their latest status.';

    public function handle(Reconciler $reconciler): int
    {
        $clientId = config('bca.client_id');
        $prefix = config('bca.prefix');
        $secret = config('bca.secret');

        $limit = (int) $this->option('limit');
        $res = $reconciler->reconcile($limit, $clientId, $prefix, $secret);
        $this->info('Processed: ' . $res['processed'] . ' | Paid: ' . $res['paid'] . ' | Errors: ' . $res['errors']);
        return self::SUCCESS;
    }
}
