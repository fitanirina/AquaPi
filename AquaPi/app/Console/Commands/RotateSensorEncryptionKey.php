<?php

namespace App\Console\Commands;

use App\Models\Capteur;
use Illuminate\Console\Command;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class RotateSensorEncryptionKey extends Command
{
    protected $signature = 'aquapi:rotate-sensor-encryption-key';
    protected $description = 'Re-encrypt stored sensor secrets under a newly generated Laravel APP_KEY';

    public function handle()
    {
        if (! $this->input->isInteractive() || ! $this->confirm('Run only in maintenance mode with a verified database backup. Continue?')) {
            $this->error('Key rotation cancelled.');
            return 1;
        }

        if (config('app.key') && strpos(config('app.key'), 'base64:') === 0) {
            $this->error('Use APP_KEY=base64:... in .env before rotating encrypted sensor credentials.');
            return 1;
        }

        $cipher = config('app.cipher');
        $newKey = Encrypter::generateKey($cipher);
        $newEncrypter = new Encrypter($newKey, $cipher);
        $updated = 0;

        try {
            DB::transaction(function () use ($newEncrypter, &$updated) {
                Capteur::whereNotNull('api_secret_encrypted')->orderBy('id')->chunkById(100, function ($sensors) use ($newEncrypter, &$updated) {
                    foreach ($sensors as $sensor) {
                        $plainSecret = Crypt::decryptString($sensor->api_secret_encrypted);
                        $sensor->api_secret_encrypted = $newEncrypter->encryptString($plainSecret);
                        $sensor->save();
                        $updated++;
                    }
                });
            });
        } catch (\Throwable $exception) {
            $this->error('Rotation interrompue; la transaction a été annulée. Vérifiez APP_KEY et la sauvegarde.');
            return 1;
        }

        $encodedKey = 'base64:'.base64_encode($newKey);
        $this->newLine();
        $this->warn('Les secrets des capteurs sont maintenant chiffrés avec la nouvelle clé. Remplacez APP_KEY immédiatement avant de remettre le site en ligne.');
        $this->line('Nouvelle valeur APP_KEY (ne pas la partager ni la committer) :');
        $this->line($encodedKey);
        $this->info($updated.' secret(s) de capteur re-chiffré(s).');
        $this->warn('Les sessions/cookies existants seront invalidés. Exécutez config:clear après modification de .env.');
        return 0;
    }
}
