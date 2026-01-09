<?php

declare(strict_types=1);

namespace Instagram\SDK\Client;

use Instagram\SDK\Auth\AccessToken;
use Instagram\SDK\Auth\Authenticator;
use Instagram\SDK\Contracts\TokenStorageInterface;
use Instagram\SDK\Exceptions\InstagramAuthException;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Http\Discovery\Psr18ClientDiscovery;
use Http\Discovery\Psr17FactoryDiscovery;

class Instagram
{
    private const GRAPH_URL = 'https://graph.facebook.com/v22.0';

    private ClientInterface $httpClient;
    private RequestFactoryInterface $requestFactory;
    private ?AccessToken $accessToken = null;

    public function __construct(
        private readonly Authenticator $authenticator,
        private readonly TokenStorageInterface $storage,
        ?ClientInterface $httpClient = null
    ){
        $this->httpClient = $httpClient ?? Psr18ClientDiscovery::find();
        $this->requestFactory = Psr17FactoryDiscovery::findRequestFactory();

        $this->accessToken = $this->storage->retrieve();
    }

    private function ensureValidToken(): void
    {
        if(!$this->accessToken)
        {
            throw new InstagramAuthException("No access token found. Please log in first.");
        }

        if(!$this->accessToken->isValid())
        {
            throw new InstagramAuthException("Access token has expired");
        }

        if($this->accessToken->shouldRefresh())
        {
            $this->refreshAccessToken();
        }
    }

    private function refreshAccess(): void
    {
        try {
            $newToken = $this->authenticator->exchangeShortLivedToken($this->accessToken->token);

            $this->accessToken = $newToken;

            $this->storage->save($newToken);
        } catch(\Exception $e)
        {

        }
    }

    public function request(string $endpoint, array $params = []): array
    {
        $this->ensureValidToken();

        $uri = self::GRAPH_URL . $endpoint . '?' . http_build_query(array_merge(
            $params,
            ['access_token' => $this->accessToken->token]
        ));
        
        $request = $this->requestFactory->createRequest('GET', $uri);
        $response = $this->httpClient->sendRequest($request);

        return json_decode((string) $response->getBody(), true);
    }

    public function getProfile(): array
    {
        return $this->request('/me', [
            'fields' => 'id,name,username,account_type,media_count'
        ]);
    }
}