<?php

namespace App\Services\Firebase;

use Google\Client as GoogleClient;
use GuzzleHttp\Client as HttpClient;

class CustomerFCMService
{
    protected $googleClient;
    protected $httpClient;

    public function __construct()
    {
        $this->googleClient = new GoogleClient();
        $this->httpClient = new HttpClient();

        $this->googleClient->setAuthConfig(storage_path('fcm/jotish-rahsaya-customer.json'));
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
        // dd(json_encode($messageData));

        try{

            $accessToken = $this->getAccessToken();

            $response = $this->httpClient->post('https://fcm.googleapis.com/v1/projects/jotish-rahsaya-customer/messages:send', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Content-Type' => 'application/json',
                ],
                'json' => $messageData,
            ]);
// dd($response);
            return json_decode($response->getBody(), true);
        }catch(e){

            return true;
        }
        // return json_decode($response->getBody(), true);ase
    }
}
