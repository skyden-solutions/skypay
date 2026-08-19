<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Providers\Chariow;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ServerException;
use GuzzleHttp\Exception\ConnectException;
use Skyden\SkyPay\Exceptions\ProviderException;
use Skyden\SkyPay\Exceptions\InvalidConfigurationException;

final class ChariowClient
{
    private GuzzleClient $httpClient;
    private string $apiKey;
    private string $baseUrl;
    private int $timeout;
    private int $maxRetries;

    public function __construct(
        string $apiKey,
        string $baseUrl = 'https://api.chariow.com/v1',
        int $timeout = 30,
        int $maxRetries = 2,
        ?GuzzleClient $httpClient = null
    ) {
        if (empty($apiKey)) {
            throw InvalidConfigurationException::missingApiKey();
        }

        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->timeout = $timeout;
        $this->maxRetries = $maxRetries;

        $this->httpClient = $httpClient ?? new GuzzleClient([
            'base_uri' => $this->baseUrl,
            'timeout' => $this->timeout,
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
        ]);
    }

    /**
     * Effectue une requête GET vers l'API Chariow.
     *
     * @throws ProviderException
     */
    public function get(string $endpoint, array $query = []): array
    {
        return $this->request('GET', $endpoint, ['query' => $query]);
    }

    /**
     * Effectue une requête POST vers l'API Chariow.
     *
     * @throws ProviderException
     */
    public function post(string $endpoint, array $data = []): array
    {
        return $this->request('POST', $endpoint, ['json' => $data]);
    }

    /**
     * Effectue une requête PUT vers l'API Chariow.
     *
     * @throws ProviderException
     */
    public function put(string $endpoint, array $data = []): array
    {
        return $this->request('PUT', $endpoint, ['json' => $data]);
    }

    /**
     * Effectue une requête DELETE vers l'API Chariow.
     *
     * @throws ProviderException
     */
    public function delete(string $endpoint): array
    {
        return $this->request('DELETE', $endpoint);
    }

    /**
     * Requête HTTP avec gestion des erreurs et retries.
     *
     * @throws ProviderException
     */
    private function request(string $method, string $endpoint, array $options = []): array
    {
        $attempts = 0;
        $lastException = null;

        while ($attempts <= $this->maxRetries) {
            try {
                $options['headers']['Authorization'] = 'Bearer ' . $this->apiKey;

                $response = $this->httpClient->request($method, $endpoint, $options);
                $body = (string) $response->getBody();

                return json_decode($body, true) ?? [];
            } catch (ClientException $e) {
                $response = $e->getResponse();
                $statusCode = $response ? $response->getStatusCode() : 0;
                $body = $response ? (string) $response->getBody() : '';
                $errorData = json_decode($body, true) ?? [];

                // Erreurs client (4xx) - ne pas retenter
                throw $this->createProviderException($errorData, $statusCode, $e);
            } catch (ServerException | ConnectException $e) {
                // Erreurs serveur (5xx) ou connexion - on retente
                $lastException = $e;
                $attempts++;
                
                if ($attempts > $this->maxRetries) {
                    throw $this->createProviderException(
                        ['error' => $e->getMessage()],
                        503,
                        $e
                    );
                }

                // Attente exponentielle entre les retries
                usleep(100000 * (2 ** $attempts));
                continue;
            } catch (\Exception $e) {
                throw new ProviderException(
                    sprintf('Erreur inattendue lors de la requête Chariow : %s', $e->getMessage()),
                    500,
                    $e
                );
            }
        }

        throw new ProviderException('Échec de la requête après plusieurs tentatives.', 503, $lastException);
    }

    /**
     * Crée une exception Provider à partir de la réponse Chariow.
     */
    private function createProviderException(array $errorData, int $statusCode, \Exception $previous = null): ProviderException
    {
        $message = $errorData['error']['message'] ?? $errorData['message'] ?? 'Erreur inconnue de l\'API Chariow';
        $code = $errorData['error']['code'] ?? $errorData['code'] ?? $statusCode;

        $context = [
            'status_code' => $statusCode,
            'chariow_code' => $code,
            'error_data' => $errorData,
        ];

        return ProviderException::apiError($message, $statusCode, $context);
    }

    /**
     * Récupère le raw body d'une requête (pour les webhooks).
     */
    public function getRawBody(): string
    {
        return file_get_contents('php://input') ?: '';
    }
}