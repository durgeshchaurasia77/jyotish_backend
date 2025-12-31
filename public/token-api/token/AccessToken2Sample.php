<?php
include("../src/AccessToken2.php");

// die($_GET['cname']);
$appID = "2b2b29ac0c8b40e88eae4516659054ed";
$appCertificate = "1e23ce898b0a4888a245582ec010f8c5";
// $channelName = "Interview";
$uid = 0;
$uidStr = "0";
$expireTimeInSeconds = 1200;

// Random channel name generation
$length = 16;
$characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
$channelName = substr(str_shuffle($characters), 0, $length);

// $token = RtmTokenBuilder::buildToken($appID, $appCertificate, $user, $role, $privilegeExpiredTs);
$accessToken = new AccessToken2($appID, $appCertificate, $expireTimeInSeconds);

// grant rtc privileges
$serviceRtc = new ServiceRtc($channelName, $uid);
$serviceRtc->addPrivilege($serviceRtc::PRIVILEGE_JOIN_CHANNEL, $expireTimeInSeconds);
$accessToken->addService($serviceRtc);

// grant rtm privileges
$serviceRtm = new ServiceRtm($uidStr);
$serviceRtm->addPrivilege($serviceRtm::PRIVILEGE_LOGIN, $expireTimeInSeconds);
$accessToken->addService($serviceRtm);

// grant chat privileges
$serviceChat = new ServiceChat($uidStr);
$serviceChat->addPrivilege($serviceChat::PRIVILEGE_USER, $expireTimeInSeconds);
$accessToken->addService($serviceChat);

$token = $accessToken->build();
// echo 'Token with RTC, RTM, CHAT privileges: ' . $token . PHP_EOL;
// print_r($token);
echo json_encode(['status'=>true,'token'=>$token,
'channelName'=>$channelName
]);
?>
