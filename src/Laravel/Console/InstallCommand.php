<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Laravel\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class InstallCommand extends Command
{
    protected $signature = 'skypay:install';
    protected $description = 'Installe SkyPay et publie la configuration et les migrations';

    public function handle(): int
    {
        $this->info('🛸 Installation de SkyPay...');

        // Publier la configuration
        $this->call('vendor:publish', [
            '--provider' => 'Skyden\\SkyPay\\Laravel\\SkyPayServiceProvider',
            '--tag' => 'config',
        ]);

        // Publier les migrations
        $this->call('vendor:publish', [
            '--provider' => 'Skyden\\SkyPay\\Laravel\\SkyPayServiceProvider',
            '--tag' => 'migrations',
        ]);

        // Demander si on exécute les migrations
        if ($this->confirm('Voulez-vous exécuter les migrations ?', true)) {
            $this->call('migrate');
        }

        // Ajouter les variables d'environnement
        $this->updateEnvFile();

        $this->info('✅ SkyPay installé avec succès !');
        $this->info('');
        $this->info('📝 Configuration : config/skypay.php');
        $this->info('📝 Variables d\'environnement ajoutées dans .env');
        $this->info('');
        $this->info('💡 Prochaines étapes :');
        $this->info('1. Configurer CHARIOW_API_KEY dans votre .env');
        $this->info('2. Configurer CHARIOW_WEBHOOK_SECRET dans votre .env');
        $this->info('3. Ajouter vos produits dans la table skypay_products');
        $this->info('4. Utiliser SkyPay::checkout()->create([...])');

        return Command::SUCCESS;
    }

    private function updateEnvFile(): void
    {
        $envPath = base_path('.env');
        if (!File::exists($envPath)) {
            $this->warn('Fichier .env non trouvé. Veuillez ajouter manuellement :');
            $this->line('CHARIOW_API_KEY=your_api_key');
            $this->line('CHARIOW_WEBHOOK_SECRET=your_webhook_secret');
            $this->line('SKYPAY_MODE=sandbox');
            return;
        }

        $env = File::get($envPath);

        $variables = [
            'SKYPAY_MODE' => 'sandbox',
            'CHARIOW_API_URL' => 'https://api.chariow.com/v1',
            'CHARIOW_API_KEY' => '',
            'CHARIOW_WEBHOOK_SECRET' => '',
            'CHARIOW_TIMEOUT' => '30',
            'CHARIOW_RETRIES' => '2',
            'SKYPAY_COUNTRY_FALLBACK' => 'CD',
        ];

        $updated = false;
        foreach ($variables as $key => $defaultValue) {
            if (!preg_match("/^{$key}=/m", $env)) {
                $env = rtrim($env) . "\n{$key}={$defaultValue}\n";
                $updated = true;
            }
        }

        if ($updated) {
            File::put($envPath, $env);
            $this->info('✅ Variables d\'environnement ajoutées dans .env');
        } else {
            $this->info('ℹ️ Variables d\'environnement déjà présentes dans .env');
        }
    }
}