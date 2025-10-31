<?php

namespace App\Services;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

class OlivraisonService
{
    private HttpClientInterface $client;
    private string $apiKey;
    private string $apiSecret;
    private string $baseUrl = "https://partners.olivraison.com/";
    private ?string $accessToken = null;

    public function __construct(HttpClientInterface $client)
    {
        $this->client = $client;
        $this->apiKey = $_ENV['OLIVRAISON_KEY'];
        $this->apiSecret = $_ENV['OLIVRAISON_SECRET'];
    }

    public function authenticate(): void
    {
        if ($this->accessToken) {
            return;
        }

        try {
            $response = $this->client->request('POST', $this->baseUrl . 'auth/login', [
                'json' => [
                    'apiKey' => $this->apiKey,
                    'secretKey' => $this->apiSecret,
                ],
            ]);

            $data = $response->toArray();

            if (isset($data['token'])) {
                $this->accessToken = $data['token'];
            } else {
                throw new \Exception('Authentication failed: No token received');
            }
        } catch (TransportExceptionInterface $e) {
            throw new \Exception('Authentication request failed: ' . $e->getMessage());
        }
    }

    public function getToken(): string
    {
        $this->authenticate();
        return $this->accessToken;
    }


    public function request(string $method, string $endpoint, array $options = []): array
    {
        $this->authenticate();

        $options['headers']['Authorization'] = 'Bearer ' . $this->accessToken;

        $response = $this->client->request($method, $this->baseUrl . $endpoint, $options);

        return $response->toArray();
    }
}
