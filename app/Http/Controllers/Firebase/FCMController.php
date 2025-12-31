<?php
namespace App\Http\Controllers\Firebase;

use App\Http\Controllers\Controller;
use App\Services\Firebase\HiringFCMService;
use App\Services\Firebase\AstrologerFCMService;
use App\Services\Firebase\CustomerFCMService;

class FCMController extends Controller
{
    protected $customerFCMService;
    protected $astrologerFCMService;
    protected $hiringFCMService;

    public function __construct(CustomerFCMService $customerFCMService, HiringFCMService $hiringFCMService, AstrologerFCMService $astrologerFCMService)
    {
        $this->customerFCMService = $customerFCMService;
        $this->hiringFCMService = $hiringFCMService;
        $this->astrologerFCMService = $astrologerFCMService;
    }

    public function sendMessage($token, $communicationId, $orderId, $messageData, $type)
    {
        if ($type == 'customer') {
            $this->customerFCMService->sendMessage($messageData);
        } else if ($type == 'astrologer') {
            $this->astrologerFCMService->sendMessage($messageData);
        } else if ($type == 'hiring') {
            $this->hiringFCMService->sendMessage($messageData);
        }
    }
}
