<?php

namespace App\Console\Commands;

use App\Support\HotelStayArchive;
use Illuminate\Console\Command;

class HotelStayArchiveCommand extends Command
{
    protected $signature = 'hotel:archive-sejours';

    protected $description = 'Crée le PDF Archive séjours de la journée close à 9h et l’envoie à la Direction';

    public function handle(): int
    {
        HotelStayArchive::catchUp();
        $this->info('ARCHIVE_OK|'.count(HotelStayArchive::list()));

        return self::SUCCESS;
    }
}
