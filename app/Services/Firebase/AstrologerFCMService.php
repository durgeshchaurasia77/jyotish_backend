<?php

namespace App\Services\Firebase;

use Google\Client as GoogleClient;
use GuzzleHttp\Client as HttpClient;

class AstrologerFCMService
{
    protected $googleClient;
    protected $httpClient;

    public function __construct()
    {
        $this->googleClient = new GoogleClient();
        $this->httpClient = new HttpClient();

        $this->googleClient->setAuthConfig(storage_path('fcm/jyotish-rahsaya-astrologer.json'));
        $this->googleClient->addScope('https://www.googleapis.com/auth/firebase.messaging');
        $this->googleClient->useApplicationDefaultCredentials();
    }

    public function getAccessToken()
    {
        $token = $this->googleClient->fetchAccessTokenWithAssertion();
        return $token['access_token'];
    }

    public function sendMessage($messageData)
    {
//   dd(json_encode($messageData));
        $accessToken = $this->getAccessToken();

        $response = $this->httpClient->post('https://fcm.googleapis.com/v1/projects/jyotish-rahsaya-astrologer/messages:send', [
            'headers' => [
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type' => 'application/json',
            ],
            'json' => $messageData,
        ]);

        return json_decode($response->getBody(), true);
    }
}
