<?php

declare(strict_types=1);

namespace Instagram\SDK\Auth;

use Http\Discovery\Psr18ClientDiscovery;
use Http\Discovery\Psr17FactoryDiscovery;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Instagram\SDK\Exceptions\InstagramAuthException;
use Instagram\SDK\Contracts\TokenStorageInterface;

class Authenticator
{
    private const GRAPH_URL = 'https://graph.facebook.com/v22.0';

    private ClientInterface $httpClient;
    private RequestFactoryInterface $requestFactory;
    private StreamFactoryInterface $streamFactory;

    public function __construct(
        private readonly string $appId,
        private readonly string $appSecret,
        private readonly string $redirectUri,
        private readonly TokenStorageInterface $tokenStorage,
        ?ClientInterface $httpClient = null,
    ) {
        
        $this->httpClient = $httpClient ?? Psr18ClientDiscovery::find();
        $this->requestFactory = Psr17FactoryDiscovery::findRequestFactory();
        $this->streamFactory = Psr17FactoryDiscovery::findStreamFactory();
    }

    public function getLoginUrl(array $scopes = ['instagram_basic', 'instagram_manage_comments', 'instagram_manage_insights']): string
    {
        $params = [
            'client_id' => $this->appId,
            'redirect_uri' => $this->redirectUri,
            'scope' => implode(',', $scopes),
            'response_type' => 'code',
            'state' => bin2hex(random_bytes(16)),
        ];

        return 'https://www.facebook.com/v22.0/dialog/oauth?' . http_build_query($params);
    }

    public function exchangeCodeForToken(string $code): AccessToken
    {
        $params = [
            'client_id' => $this->appId,
            'client_secret' => $this->appSecret,
            'redirect_uri' => $this->redirectUri,
            'code' => $code,
        ];

        return $this->requestToken('/oauth/access_token', $params);
    }

    public function exchangeShortLivedToken(string $shortToken): AccessToken
    {
        $params = [
            'grant_type' => 'fb_exchange_token',
            'client_id' => $this->appId,
            'client_secret' => $this->appSecret,
            'fb_exchange_token' => $shortToken,
        ];

        return $this->requestToken('/oauth/access_token', $params);
    }

    private function requestToken(string $endpoint, array $params): AccessToken
    {
        $uri = self::GRAPH_URL . $endpoint . '?' . http_build_query($params);
        $request = $this->requestFactory->createRequest('GET', $uri);
        
        $response = $this->httpClient->sendRequest($request);
        $data = json_decode((string) $response->getBody(), true);

        if (isset($data['error'])) {
            throw new InstagramAuthException($data['error']['message']);
        }

        $expiresAt = isset($data['expires_in']) 
            ? (new \DateTimeImmutable())->modify("+{$data['expires_in']} seconds")
            : null;

        return new AccessToken(
            token: $data['access_token'],
            expiresAt: $expiresAt
        );
    }
}