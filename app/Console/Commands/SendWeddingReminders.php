<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Contracts\EmailDelivery;
use App\Modules\Wedding\Services\WeddingOperations;
use Illuminate\Console\Command;

class SendWeddingReminders extends Command
{
    protected $signature = 'weddings:remind';

    protected $description = 'Kirim ringkasan tugas hari ini kepada pemilik pernikahan yang memilih pengingat';

    public function handle(WeddingOperations $operations, EmailDelivery $delivery): int
    {
        $this->info('Pengingat diajukan '.$operations->remind($delivery));

        return self::SUCCESS;
    }
}
