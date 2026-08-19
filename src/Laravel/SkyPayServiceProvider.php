<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Laravel;

use Illuminate\Support\ServiceProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Log;
use Skyden\SkyPay\SkyPay;
use Skyden\SkyPay\Checkout\CheckoutManager;
use Skyden\SkyPay\Payment\PaymentManager;
use Skyden\SkyPay\Country\CountryResolver;
use Skyden\SkyPay\Webhook\WebhookHandler;
use Skyden\SkyPay\Webhook\WebhookVerifier;
use Skyden\SkyPay\Providers\Chariow\ChariowProvider;
use Skyden\SkyPay\Providers\Chariow\ChariowClient;
use Skyden\SkyPay\Laravel\Repositories\{
    EloquentProductRepository,
    EloquentPaymentSessionRepository,
    EloquentWebhookEventRepository
};
use Skyden\SkyPay\Contracts\PaymentProviderInterface;
use Skyden\SkyPay\Repositories\{
    ProductRepositoryInterface,
    PaymentSessionRepositoryInterface,
    WebhookEventRepositoryInterface
};
use Skyden\SkyPay\Laravel\Console\InstallCommand;
use Skyden\SkyPay\Checkout\CheckoutRequestValidator;

class SkyPayServiceProvider extends ServiceProvider
{
    /**
     * Nom des tags de publication.
     */
    private const CONFIG_TAG = 'config';
    private const MIGRATIONS_TAG = 'migrations';

    public function register(): void
    {
        // Fusionner la configuration
        $this->mergeConfigFrom(
            __DIR__ . '/../../../config/skypay.php',
            'skypay'
        );

        // Enregistrer les bindings
        $this->registerBindings();
        $this->registerProviders();
        $this->registerManagers();
        $this->registerSkyPay();
    }

    public function boot(): void
    {
        // Publier la configuration
        $this->publishes([
            __DIR__ . '/../../../config/skypay.php' => config_path('skypay.php'),
        ], self::CONFIG_TAG);

        // Publier les migrations
        $this->publishes([
            __DIR__ . '/Database/Migrations/' => database_path('migrations'),
        ], self::MIGRATIONS_TAG);

        // Charger les routes
        $this->loadRoutesFrom(__DIR__ . '/../../../routes/skypay.php');

        // Enregistrer les commandes
        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
            ]);
        }

        // Vérifier la configuration
        $this->checkConfiguration();
    }

    /**
     * Enregistre les bindings de base.
     */
    private function registerBindings(): void
    {
        // Repositories
        $this->app->bind(ProductRepositoryInterface::class, EloquentProductRepository::class);
        $this->app->bind(PaymentSessionRepositoryInterface::class, EloquentPaymentSessionRepository::class);
        $this->app->bind(WebhookEventRepositoryInterface::class, EloquentWebhookEventRepository::class);

        // Country Resolver
        $this->app->singleton(CountryResolver::class, function (Application $app) {
            $config = $app->make('config')->get('skypay');
            return new CountryResolver(
                fallbackCountry: $config['country']['fallback'] ?? 'CD',
                ipServiceUrl: $config['country']['ip_service_url'] ?? null
            );
        });

        // Webhook Verifier
        $this->app->singleton(WebhookVerifier::class, function (Application $app) {
            $config = $app->make('config')->get('skypay');
            $secret = $config['chariow']['webhook_secret'] ?? '';
            return new WebhookVerifier($secret);
        });

        // Chariow Client
        $this->app->singleton(ChariowClient::class, function (Application $app) {
            $config = $app->make('config')->get('skypay');
            return new ChariowClient(
                apiKey: $config['chariow']['api_key'] ?? '',
                baseUrl: $config['chariow']['api_url'] ?? 'https://api.chariow.com/v1',
                timeout: $config['chariow']['timeout'] ?? 30,
                maxRetries: $config['chariow']['retries'] ?? 2
            );
        });

        // Checkout Request Validator
        $this->app->singleton(CheckoutRequestValidator::class, function () {
            return new CheckoutRequestValidator();
        });
    }

    /**
     * Enregistre les providers de paiement.
     */
    private function registerProviders(): void
    {
        // Chariow Provider
        $this->app->singleton(ChariowProvider::class, function (Application $app) {
            return new ChariowProvider(
                client: $app->make(ChariowClient::class)
            );
        });

        // Payment Provider Interface - utilise Chariow par défaut
        $this->app->bind(PaymentProviderInterface::class, ChariowProvider::class);
    }

    /**
     * Enregistre les managers.
     */
    private function registerManagers(): void
    {
        // Checkout Manager
        $this->app->singleton(CheckoutManager::class, function (Application $app) {
            return new CheckoutManager(
                provider: $app->make(PaymentProviderInterface::class),
                countryResolver: $app->make(CountryResolver::class),
                productRepository: $app->make(ProductRepositoryInterface::class),
                sessionRepository: $app->make(PaymentSessionRepositoryInterface::class),
                validator: $app->make(CheckoutRequestValidator::class)
            );
        });

        // Payment Manager
        $this->app->singleton(PaymentManager::class, function (Application $app) {
            return new PaymentManager(
                provider: $app->make(PaymentProviderInterface::class),
                sessionRepository: $app->make(PaymentSessionRepositoryInterface::class)
            );
        });

        // Webhook Handler
        $this->app->singleton(WebhookHandler::class, function (Application $app) {
            return new WebhookHandler(
                provider: $app->make(PaymentProviderInterface::class),
                verifier: $app->make(WebhookVerifier::class),
                sessionRepository: $app->make(PaymentSessionRepositoryInterface::class),
                eventRepository: $app->make(WebhookEventRepositoryInterface::class),
                eventDispatcher: $app->make(Dispatcher::class),
                logger: Log::getFacadeRoot()
            );
        });
    }

    /**
     * Enregistre le point d'entrée SkyPay.
     */
    private function registerSkyPay(): void
    {
        // SkyPay Facade Accessor
        $this->app->singleton('skypay', function (Application $app) {
            return new SkyPay(
                checkoutManager: $app->make(CheckoutManager::class),
                paymentManager: $app->make(PaymentManager::class),
                webhookHandler: $app->make(WebhookHandler::class)
            );
        });

        // Alias pour l'injection de dépendance
        $this->app->alias('skypay', SkyPay::class);
    }

    /**
     * Vérifie la configuration et log des avertissements.
     */
    private function checkConfiguration(): void
    {
        $config = $this->app->make('config')->get('skypay');

        // Vérifier la clé API
        if (empty($config['chariow']['api_key'])) {
            $this->app->make('log')->warning(
                '[SkyPay] La clé API Chariow n\'est pas configurée. '
                . 'Définissez CHARIOW_API_KEY dans votre fichier .env.'
            );
        }

        // Vérifier le secret webhook
        if (empty($config['chariow']['webhook_secret'])) {
            $this->app->make('log')->warning(
                '[SkyPay] Le secret webhook Chariow n\'est pas configuré. '
                . 'Définissez CHARIOW_WEBHOOK_SECRET dans votre fichier .env.'
            );
        }

        // Vérifier le mode
        $mode = $config['mode'] ?? 'sandbox';
        if (!in_array($mode, ['sandbox', 'live'])) {
            $this->app->make('log')->warning(
                '[SkyPay] Mode invalide : ' . $mode . '. Utilisez "sandbox" ou "live".'
            );
        }
    }

    /**
     * Retourne les services fournis par le provider.
     */
    public function provides(): array
    {
        return [
            'skypay',
            SkyPay::class,
            CheckoutManager::class,
            PaymentManager::class,
            WebhookHandler::class,
            CountryResolver::class,
            PaymentProviderInterface::class,
            ChariowProvider::class,
            ChariowClient::class,
            ProductRepositoryInterface::class,
            PaymentSessionRepositoryInterface::class,
            WebhookEventRepositoryInterface::class,
        ];
    }
}