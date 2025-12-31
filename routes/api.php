<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ListController;
use App\Http\Controllers\PaymentSuccessController;
use App\Http\Controllers\UserInfoController;
use App\Http\Controllers\AstrologerListController;
use App\Http\Controllers\AstrologerSecondController;
use App\Http\Controllers\ChatCallVideoController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LiveCommunicationController;
use App\Http\Controllers\KundliController;
use App\Http\Controllers\ChatController;
use App\Models\User;
use App\Events\MessageSent;
use App\Models\ChatMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Broadcast;
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});



//websocket
Route::post('/send-admin-message', [ChatController::class, 'sendAdminMessage']);
Route::post('/send-message', [ChatController::class, 'sendMessage']);
Route::post('/send-seen-message', [ChatController::class, 'sendSeenMessage']);
Route::post('/send-chat-notification', [ChatController::class, 'sendMessageNotification']);

Route::match(['get', 'post'], '/communication-request-resume', [ChatController::class, 'communicationResumeRequest']); //C
Route::match(['get', 'post'], '/auth/wait-list-user-first', [ChatController::class, 'waitListUserFirst']);//A
Route::match(['get', 'post'], '/user-end-chat', [ChatController::class, 'endByChat']);//A //c
Route::post('/end-chat-notification', [ChatController::class, 'sendEndByChatNotification']);

Route::match(['get', 'post'], '/auth/accept-customer-chat', [ChatController::class, 'acceptByCustomer']);//c
Route::match(['get', 'post'], '/accept-customer-chat-notification', [ChatController::class, 'acceptByCustomerNotification']);//c


Route::match(['get', 'post'], '/auth/accept-astrologer-new', [ChatController::class, 'acceptByAstrologer']);//A
Route::match(['get', 'post'], '/accept-astrologer-chat-notification', [ChatController::class, 'acceptByAstrologerNotification']);//A

Route::match(['get', 'post'], '/auth/user-info-form', [ChatController::class, 'UserInfoForm']);//c
Route::match(['get', 'post'], '/user-info-notification', [ChatController::class, 'NotificationToAstrologer']);//c

Route::match(['get', 'post'], '/auth/random-chat-customer-free-paid', [ChatController::class, 'UserInfoFree']);//c
Route::match(['get', 'post'], '/user-info-random-notification', [ChatController::class, 'NotificationRandomToAstrologer']);//c

Route::match(['get', 'post'], '/auth/accept-astrologer-call-new', [ChatController::class, 'acceptByAstrologerCall']);//A
Route::match(['get', 'post'], '/accept-astrologer-call-notification', [ChatController::class, 'acceptByAstrologerCallNotification']);//A

Route::match(['get', 'post'], '/auth/accept-customer-call-new', [ChatController::class, 'acceptByCustomerCall']);//A //c
Route::match(['get', 'post'], '/accept-customer-call-notification', [ChatController::class, 'acceptByCustomerCallNotification']);//A //c

Route::match(['get', 'post'], '/user-end-call', [ChatController::class, 'endByCall']);//A //c
Route::match(['get', 'post'], '/end-call-notification', [ChatController::class, 'endByCallNotification']);//A //c


Route::post('/send-pooja-remedy-product-chat', [ChatController::class, 'sendPoojaRemedyProductChat']);
Route::post('/send-pooja-remedy-product-notification', [ChatController::class, 'sendPoojaRemedyProductNotification']);

  Route::match(['get', 'post'], '/auth/reject', [ChatController::class, 'reject']); //A //c
Route::match(['get', 'post'], '/reject-notification', [ChatController::class, 'rejectNotification']); //A //c


Route::match(['get', 'post'], '/auth/miss-call', [ChatController::class, 'misscall']); //A
Route::match(['get', 'post'], '/miss-call-notification', [ChatController::class, 'misscallNotification']); //A

Route::match(['get', 'post'], '/auth/cancel', [ChatController::class, 'cancel']);//c

Route::match(['get', 'post'], '/auth/pooja-remedy-call-one-to-one', [ChatController::class, 'poojaRemedyCallOneToOne']);//A
Route::match(['get', 'post'], '/pooja-remedy-call-one-to-one-notification', [ChatController::class, 'poojaRemedyCallOneToOneNotification']);//A

Route::post('/auth/send-pooja-remedy-seen', [ChatController::class, 'seenPoojaRemedyMessage']);//A //c
Route::post('/send-pooja-remedy-seen-notification', [ChatController::class, 'seenPoojaRemedyMessageNotification']);//A //c


Route::match(['get', 'post'], '/auth/comments-live', [ChatController::class, 'commentsSend']);//A /c
Route::match(['get', 'post'], '/auth/comments-live-list', [ChatController::class, 'commentsGet']);//A //c


// Route::match(['get', 'post'], '/auth/user-info-live', [ChatController::class, 'UserInfoLive']);//c
Route::match(['get', 'post'], '/user-info-live-notification', [ChatController::class, 'NotificationLiveToAstrologer']);//c
Route::match(['get', 'post'], '/auth/reject-live', [ChatController::class, 'rejectLive']); //A //c
// Route::match(['get', 'post'], '/as', [PaymentSuccessController::class, 'as']);//testing
Route::match(['get', 'post'], '/free-chat-delete', [PaymentSuccessController::class, 'freeChatDelete']);//testing
Route::match(['get', 'post'], '/user-end-chat2', [ChatCallVideoController::class, 'endByChatNew2']);//A //c
Route::post('/generate-otp', [UserController::class, 'generateOTP']); //H
Route::post('/verify-hiring-otp', [UserController::class, 'verifyHiringOTP']);//H
Route::match(['get', 'post'], '/invoice', [UserInfoController::class, 'invoice']);//c
Route::post('/customer-otp', [UserController::class, 'generateCustomerOTP']);//c
Route::match(['get', 'post'], '/astrologer-login', [AstrologerListController::class, 'astrlogerLogin']); //A
Route::post('/verify-otp', [UserController::class, 'verifyOTP']); //A //c
Route::prefix('auth')->middleware(['auth:sanctum'])->group(function () {
    //Astrolgoer ,customer ,hiring
    Route::get('/skill', [UserController::class, 'skill']);//c //h
    Route::get('/language', [UserController::class, 'language']);//a//c//h
    Route::get('/source-income', [UserController::class, 'income']);//c //h
    Route::get('/qualification', [UserController::class, 'qualification']);//c //a
    Route::get('/customer-astrologer-chat', [UserController::class, 'customerAstrologerchats']);//A //C
    Route::get('/customer-astrologer-chat-first', [UserController::class, 'customerAstrologerchatsFirst']);//A //C
    Route::get('/pooja-customer-astrologer-chat', [UserController::class, 'poojaRemedyCustomerAstrologerchats']);//A //C
    Route::get('/category-product-details-new', [ListController::class, 'productDetailsNew']);//A //c
    Route::post('/send-pooja-message', [UserController::class, 'createPoojaRemedyMessage']);//A //C
    Route::post('/send-seen', [UserController::class, 'seenMessage']);//A //C
    Route::post('/send-pooja-seen', [UserController::class, 'seenPoojaMessage']);//A //c
    Route::get('/jyotish-mall-category', [ListController::class, 'Category']);//a//c
    Route::match(['get', 'post'], '/comment-live', [AstrologerSecondController::class, 'commentSend']);//A /c
    Route::match(['get', 'post'], '/comment-live-list', [AstrologerSecondController::class, 'commentGet']);//A //c
    Route::match(['get', 'post'], '/astrologer-price-list-live-call', [LiveCommunicationController::class, 'astrlogerPriceList']);//A //c
    Route::match(['get', 'post'], '/wait-list-user-live', [LiveCommunicationController::class, 'waitListUserLive']);//A //c
    Route::match(['get', 'post'], '/wait-list-user-live-first', [LiveCommunicationController::class, 'waitListUserLiveFirst']);//A //c 
    Route::match(['get', 'post'], '/go-live', [AstrologerListController::class, 'goLive']); //A //c
    Route::match(['get', 'post'], '/accept-customer-start-call-new', [ChatCallVideoController::class, 'acceptByCustomerAstrologer']);//A //c
    Route::match(['get', 'post'], '/recall', [ChatCallVideoController::class, 'callCount']);//A //c
    // Route::match(['get', 'post'], '/reject-call', [ChatCallVideoController::class, 'rejectCall']); //A //c
    Route::match(['get', 'post'], '/user-end-chat-new1', [ChatCallVideoController::class, 'endByChatNew1']);//A //c
    Route::match(['get', 'post'], '/user-end-chat2', [ChatCallVideoController::class, 'endByChatNew2']);//A //c
    Route::match(['get', 'post'], '/user-end-call-new', [ChatCallVideoController::class, 'endByCallNew']);//A //c
    Route::match(['get', 'post'], '/user-dismiss', [ChatCallVideoController::class, 'dismiss']);//A //c
    Route::match(['get', 'post'], '/typing', [ChatCallVideoController::class, 'typing']); //A //c
    Route::post('/user-logout', [UserController::class, 'logout']);//A //c

    //Hiring
    Route::post('/registration-customer', [UserController::class, 'registrationAstrologer']); //h
    Route::match(['get', 'post'], '/interview', [UserController::class, 'interviewStatus']);//h
    Route::get('/chat', [UserController::class, 'chats']); //h
    Route::post('/delete', [UserController::class, 'delete']); //h
    Route::post('/waitlist', [UserController::class, 'waitlistStatusAction']);//h

    // Customer
    Route::get('/slider', [ListController::class, 'slider']);//c
    Route::match(['get', 'post'], '/cancel-chat-request', [ChatCallVideoController::class, 'cancelChatRequest']);//c
    Route::get('/astrologer-category', [ListController::class, 'astrologerCategory']);//c
    Route::match(['get', 'post'], '/product-details-newly', [ListController::class, 'productNewlyDetails']);//c
    Route::match(['get', 'post'], '/blog', [ListController::class, 'blog']);//c
    Route::get('/banner', [ListController::class, 'banner']);//c
    Route::get('/book-a-pooja', [ListController::class, 'bookAPooja']);//c
    Route::match(['get', 'post'], '/book-a-pooja-details', [ListController::class, 'bookAPoojaDetail']);//c
    Route::get('/newLaunch', [ListController::class, 'newLaunch']);//c
    Route::match(['get', 'post'], '/gift', [ListController::class, 'gift']);//c
    Route::get('/celebrity-customer', [ListController::class, 'celebrityCustomer']);//c
    Route::match(['get', 'post'], '/recharge', [ListController::class, 'recharge']); //c
    Route::match(['get', 'post'], '/follower', [ListController::class, 'follower']);//c
    Route::match(['get', 'post'], '/follower-list-id', [ListController::class, 'followerListId']);//c
    Route::match(['get', 'post'], '/follower-list', [ListController::class, 'followerList']);//c
    Route::post('/device-token-update', [UserController::class, 'deviceTokenUpdate']);//c
    Route::post('/send-message', [UserController::class, 'createMessage']);//C
    Route::post('/update-profile-customer', [UserController::class, 'registrationCustomer']);//c
    Route::match(['get', 'post'], '/profile-customer-detail', [UserController::class, 'detailCustomer']);//c
    Route::post('/send-review', [ListController::class, 'sendReviewChat']);//c
    Route::match(['get', 'post'], '/search', [ListController::class, 'searchAstrologerJyotishMallNew']);//c
    Route::match(['get', 'post'], '/recent-search', [ListController::class, 'recentSearch']);//c
    Route::match(['get', 'post'], '/wallet-transaction', [PaymentSuccessController::class, 'walletTransaction']);//c
    Route::match(['get', 'post'], '/gift-wallet-payment', [PaymentSuccessController::class, 'giftTransaction']);//c
    Route::match(['get', 'post'], '/user-info', [UserInfoController::class, 'UserInfo']);//c
     Route::match(['get', 'post'], '/user-info2', [UserInfoController::class, 'UserInfo2']);//c
    Route::match(['get', 'post'], '/astrologer-similar-list-new1', [ListController::class, 'astrologerSimilarListNew']);//c
    Route::match(['get', 'post'], '/astrologer-product-list', [ListController::class, 'astrologerProductList']);//c
    Route::match(['get', 'post'], '/astrologer-recent-list', [ListController::class, 'astrologerRecentList']);//c
    Route::match(['get', 'post'], '/wallet-amount-transaction', [PaymentSuccessController::class, 'walletAmountCustomer']);//c
    // Route::match(['get', 'post'], '/communication-request-resume', [ChatCallVideoController::class, 'communicationResumeRequestNew']); //C
    Route::match(['get', 'post'], '/communication-request-resume-new', [ChatCallVideoController::class, 'communicationResumeRequestNew2']); //C
    Route::match(['get', 'post'], '/order-new', [PaymentSuccessController::class, 'orderHistoryListNew']);//c //old
    Route::match(['get', 'post'], '/order', [PaymentSuccessController::class, 'orderHistoryList']);//c
    Route::match(['get', 'post'], '/astro-mall-order-new', [PaymentSuccessController::class, 'AstroMallOrderNew']); //c
    Route::match(['get', 'post'], '/create-order-pooja-payment', [PaymentSuccessController::class, 'createOrderPooja']);//c
    Route::match(['get', 'post'], '/create-order-product-payment', [PaymentSuccessController::class, 'createOrderProduct']);//c
    Route::match(['get', 'post'], '/order-payment', [PaymentSuccessController::class, 'paymentOrderProduct']);//c
    Route::match(['get', 'post'], '/customer-remedy-list-new', [PaymentSuccessController::class, 'customerRemedyListNew']);//c
    Route::match(['get', 'post'], '/user-chat-complete-list-by-astrologer-new', [ListController::class, 'userCompleteChatAstrologerNew']);//c
    Route::match(['get', 'post'], '/astrologer-detail-new', [UserInfoController::class, 'AstrologerDetailsNew']);//c
    Route::match(['get', 'post'], '/astrologer-new', [ListController::class, 'astrologerList2']);//c
    // Route::match(['get', 'post'], '/accept-customer-chat-start', [ChatCallVideoController::class, 'acceptByChatStart']);//c
    Route::match(['get', 'post'], '/slide-astrologer-live-new2', [LiveCommunicationController::class, 'SlideAstrologerNew2']);//c
    Route::match(['get', 'post'], '/slide-astrologer-live-new', [LiveCommunicationController::class, 'SlideAstrologerNew']);//c
    Route::match(['get', 'post'], '/user-end-call-live', [LiveCommunicationController::class, 'endByCallLive']);//c
    Route::match(['get', 'post'], '/customer-remedy-purchased-list-new', [PaymentSuccessController::class, 'customerRemedyPurchasedListNew']);//c
    // Route::match(['get', 'post'], '/user-info-live', [LiveCommunicationController::class, 'UserInfoLive']);//c
    Route::match(['get', 'post'], '/user-info-live', [ChatController::class, 'UserInfoLive']);//c
    Route::match(['get', 'post'], '/customer-online-offline', [LiveCommunicationController::class, 'onlineAndOfflineCustomer']); //c
    Route::match(['get', 'post'], '/random-chat-by-customer', [UserInfoController::class, 'UserInfoNew']);//c
    Route::match(['get', 'post'], '/random-chat-by-customer-free-paid', [UserInfoController::class, 'UserInfoNewFree']);//c
    Route::match(['get', 'post'], '/customer-pooja-list-new', [PaymentSuccessController::class, 'customerPoojaListNew']);//c
    Route::match(['get', 'post'], '/customer-order-book-a-pooja-list', [PaymentSuccessController::class, 'customerOrderPoojaBook']);//c
    Route::match(['get', 'post'], '/payment-new', [PaymentSuccessController::class, 'createTransactionNew']);//c
    Route::match(['get', 'post'], '/payment-log', [PaymentSuccessController::class, 'paymentHistoryList']);//c
    Route::match(['get', 'post'], '/wait-chat-list-new', [PaymentSuccessController::class, 'WaitChatList1']);//c
    Route::match(['get', 'post'], '/user-info-list', [UserInfoController::class, 'userListInfo']);//c
    Route::match(['get', 'post'], '/astrologer-block', [UserInfoController::class, 'AstrologerBlock']);//c
    Route::match(['get', 'post'], '/astrologer-live', [ListController::class, 'astrologerLive']); //c
    Route::match(['get', 'post'], '/recent-delete', [ListController::class, 'deleteRecentSearch']);//c
    Route::match(['get', 'post'], '/astrologer-unblock', [UserInfoController::class, 'UnblockAstrologer']);//c
    Route::match(['get', 'post'], '/kundli-info', [KundliController::class, 'kundliInformation']);//c
    Route::match(['get', 'post'], '/kundli-info-list-customer', [KundliController::class, 'kundliInformationList']);//c
    Route::match(['get', 'post'], '/kundli-info-list-delete', [KundliController::class, 'kundliInformationDelete']);//c
    Route::match(['get', 'post'], '/coupon', [ListController::class, 'coupon']);//c

    // Astrologer
    
    Route::get('/degree', [UserController::class, 'degree']);//A
    Route::match(['get', 'post'], '/end-remedy-astrologer', [AstrologerSecondController::class, 'endRemedyByAstrolgoer']);//A
    Route::match(['get', 'post'], '/astrologer-offer-by-customer', [ChatCallVideoController::class, 'astrologerOffer']);//A
    Route::match(['get', 'post'], '/order-close-by-astrologer', [AstrologerSecondController::class, 'orderCloseByAstrolgoer']);//A
    Route::match(['get', 'post'], '/astrologer-order-book-a-pooja-list', [PaymentSuccessController::class, 'astrologerOrderPoojaBook']);//A
    Route::match(['get', 'post'], '/astrologer-dashboard', [AstrologerListController::class, 'astrologerTypeCall']); //A
    Route::match(['get', 'post'], '/astrologer-call-status', [AstrologerListController::class, 'astrologerCallStatus']);//A
    Route::match(['get', 'post'], '/astrologer-online-next-time', [AstrologerListController::class, 'astrologerOnlineNextTime']);//A
    Route::match(['get', 'post'], '/astrologer-gallery-list', [AstrologerListController::class, 'astrologerGallery']);//A
    Route::match(['get', 'post'], '/astrologer-gallery-status', [AstrologerListController::class, 'astrologerImageStatus']);//A
    Route::match(['get', 'post'], '/astrologer-gallery-delete', [AstrologerListController::class, 'astrologerGalleryDelete']);//A
    Route::match(['get', 'post'], '/wait-list-user-new', [AstrologerListController::class, 'waitListUserNew']);//A
    Route::post('/update-profile-astrologer', [AstrologerListController::class, 'updateProfile']);//A
    Route::post('/update-mobile-astrologer', [AstrologerListController::class, 'UpdateMobile']);//A
    Route::post('/verify-update-otp', [AstrologerListController::class, 'verifyOTPUpdate']);//A
    Route::post('/chat-reply', [AstrologerListController::class, 'chatReply']);//A
    Route::post('/comment-request-delete', [AstrologerListController::class, 'commentRequestDelete']);//A
    Route::post('/availability-create', [AstrologerListController::class, 'availabilityUpdate']);//A
    Route::post('/availability-on-leave', [AstrologerListController::class, 'availabilityOnLeave']);//A
    Route::match(['get', 'post'], '/availability-list', [AstrologerListController::class, 'availabilityList']);//A
    Route::match(['get', 'post'], '/astrologer-profile', [AstrologerListController::class, 'astrologerProfile']);//A
    Route::match(['get', 'post'], '/astrologer-follower-list', [AstrologerSecondController::class, 'AstrologerFollowerList']);//A
    Route::match(['get', 'post'], '/astrologer-remedy', [PaymentSuccessController::class, 'astrologerRemedyNew']);//A
    Route::match(['get', 'post'], '/astrologer-remedy-list-new', [AstrologerSecondController::class, 'astrologerRemedyListNew']);//A
    Route::match(['get', 'post'], '/astrologer-remedy-list-delete', [AstrologerSecondController::class, 'astrologerRemedyListDelete']);//A
    Route::match(['get', 'post'], '/astrologer-remedy-list-user-note', [AstrologerSecondController::class, 'astrologerRemedyListUserNote']);//A
    Route::match(['get', 'post'], '/automated-message', [AstrologerSecondController::class, 'automatedMessage']);//A
    Route::match(['get', 'post'], '/astrologer-automated-message-delete', [AstrologerSecondController::class, 'automatedMessageDelete']);//A
    Route::match(['get', 'post'], '/automated-message-list', [AstrologerSecondController::class, 'automatedMessageList']);//A
    Route::match(['get', 'post'], '/astrologer-rank-list', [AstrologerSecondController::class, 'astrologerRankList']);//A
    Route::match(['get', 'post'], '/astrologer-bank-detail-list', [AstrologerSecondController::class, 'AstrologerBankDetailList']);//A
    Route::match(['get', 'post'], '/astrologer-all-rank-list', [AstrologerSecondController::class, 'AstrologerdashboardRankList']);//A
    Route::match(['get', 'post'], '/astrologer-payment-history-list', [AstrologerSecondController::class, 'astrologerPaymentHistoryList']);//A
    Route::match(['get', 'post'], '/pay-slip', [AstrologerSecondController::class, 'paySlip']);//A
    Route::match(['get', 'post'], '/availability-dashboard', [AstrologerSecondController::class, 'availabilityDashboard']);//A
    Route::match(['get', 'post'], '/notice', [AstrologerSecondController::class, 'notice']);//A
    Route::match(['get', 'post'], '/reel-category', [AstrologerSecondController::class, 'reelCategory']);//A
    Route::match(['get', 'post'], '/reel-list-by-category', [AstrologerSecondController::class, 'reel']);//A
    Route::match(['get', 'post'], '/reel-watch', [AstrologerSecondController::class, 'reelWatch']);//A
    Route::get('/performance-dashboard', [AstrologerSecondController::class, 'performanceDashboard']);//A
    Route::match(['get', 'post'], '/astrologer-online-offline', [ChatCallVideoController::class, 'onlineAndOfflineAstrolgoer']); //A
    Route::match(['get', 'post'], '/accept-astrologer-call', [ChatCallVideoController::class, 'acceptByAstrologerCall']);//A
    Route::match(['get', 'post'], '/accept-astrologer', [ChatCallVideoController::class, 'acceptByAstrologer']);//A
    Route::match(['get', 'post'], '/call-chat-list-user-new', [AstrologerListController::class, 'callChatListNew']);//A
    Route::match(['get', 'post'], '/pooja-call-one-to-one', [ChatCallVideoController::class, 'poojaCallOneToOne']);//A
    Route::match(['get', 'post'], '/go-live-pooja', [ChatCallVideoController::class, 'goLivePooja']);//A
    Route::match(['get', 'post'], '/pooja-live-notification', [ChatCallVideoController::class, 'poojaOrderNotification']);//A
    Route::match(['get', 'post'], '/schedule-event-list', [AstrologerListController::class, 'scheduleEventList']);//A
    Route::match(['get', 'post'], '/accept-astrologer-call-live', [LiveCommunicationController::class, 'acceptByAstrologerCallLive']);//A
    Route::match(['get', 'post'], '/astrologer-live-call-status', [LiveCommunicationController::class, 'astrologerLiveCallStatus']);//A
    Route::match(['get', 'post'], '/miss-call-delete', [UserInfoController::class, 'misscalldelete']); //A
    Route::match(['get', 'post'], '/astrologer-perform-list-new', [AstrologerSecondController::class, 'performByNew']);//A
    Route::match(['get', 'post'], '/astrologer-mall-rank-list', [AstrologerSecondController::class, 'astrologerMallRankList']);//A
    Route::match(['get', 'post'], '/accept-astrologer-video-call', [ChatCallVideoController::class, 'acceptByAstrologerVideoCall']);//A
    Route::match(['get', 'post'], '/astrologer-gallery-real', [AstrologerListController::class, 'astrologerImage']);//A
    Route::post('/review-astrologer', [AstrologerListController::class, 'reviewShowAsrtologer']);//A
    Route::post('/review-pinned-status', [AstrologerListController::class, 'pinned']);//A
    Route::post('/review-pinned-list', [AstrologerListController::class, 'pinnedList']);//A
    Route::match(['get', 'post'], '/schedule-event', [AstrologerListController::class, 'scheduleEvent']);//A


    //api new
    // Route::match(['get', 'post'], '/refund-request', [PaymentSuccessController::class, 'refundRequest']);
    // Route::match(['get', 'post'], '/live-count', [AstrologerListController::class, 'liveCount']);
    // Route::match(['get', 'post'], '/user-delete-view-live', [LiveCommunicationController::class, 'liveViewDelete']);
    // Route::match(['get', 'post'], '/automated-message-select', [AstrologerSecondController::class, 'selectedMessage']);
    // Route::post('token-check', [UserController::class, 'token_check']);
    // Route::get('/city', [UserController::class, 'city']);
    // Route::get('/state', [UserController::class, 'state']);
    // Route::get('/review', [ListController::class, 'review']);
    // Route::post("send-chat-message", [ChatController::class, "sendChatMessage"]);
    // Route::post('/send-pooja-remedy-product-message', [ChatController::class, 'sendPoojaRemedyProductMessage']);
    // Route::match(['get', 'post'], '/seen-message', [ChatController::class, 'seenChatMessage']);
    // Route::post('/chat/initiate', [ListController::class, 'initiateChat']);
    // Route::post('/send-review-call', [ListController::class, 'sendReviewCall']);
    // Route::match(['get', 'post'], '/filter', [ListController::class, 'filterAstrologer']);
    // Route::match(['get', 'post'], '/filter-new', [ChatCallVideoController::class, 'filterAstrologer1']);
    // Route::match(['get', 'post'], '/mall-order-list', [AstrologerListController::class, 'mallList']);
    // Route::match(['get', 'post'], '/astrologer-deduction-transaction', [PaymentSuccessController::class, 'AstrologerDeductionTransaction']);
    // Route::match(['get', 'post'], '/astrologer-withdrawal', [PaymentSuccessController::class, 'AstrologerWithdrawalAmount']);
    // Route::match(['get', 'post'], '/all-product', [UserInfoController::class, 'allProduct']);
    // Route::match(['get', 'post'], '/accept-by-customer-pooja-live', [ChatCallVideoController::class, 'acceptByCustomerPoojaLive']);
    // Route::match(['get', 'post'], '/end-pooja-call-live', [ChatCallVideoController::class, 'endPoojaLive']);
    // Route::match(['get', 'post'], '/go-live-astrolgoer', [AstrologerListController::class, 'goLiveAstrologer']);
    // Route::match(['get', 'post'], '/user-end-notification-call', [ChatCallVideoController::class, 'endCallNotification']);
    // Route::match(['get', 'post'], '/customer-remedy-list', [AstrologerSecondController::class, 'customerRemedyList']);
    // Route::match(['get', 'post'], '/customer-remedy-purchased-list', [AstrologerSecondController::class, 'customerRemedyPurchasedList']);
    // Route::match(['get', 'post'], '/user-delete-view-live', [LiveCommunicationController::class, 'liveViewDelete']);

    });
Route::prefix('auth')->group(function () {

  //customer hiring astrologer
    Route::get('/category-product-details-new', [ListController::class, 'productDetailsNew']);//c //a
    Route::get('/source-income', [UserController::class, 'income']);//c //a //h
    Route::get('/qualification', [UserController::class, 'qualification']);//A //c //h
    Route::get('/skill', [UserController::class, 'skill']);//c //h
    Route::get('/language', [UserController::class, 'language']);//c //a //h
    Route::get('/jyotish-mall-category', [ListController::class, 'Category']);//A //c
    Route::match(['get', 'post'], '/astrologer-price-list-live-call', [LiveCommunicationController::class, 'astrlogerPriceList']); //a //c

    //hiring
    Route::post('/waitlist', [UserController::class, 'waitlistStatusAction']);//h
    Route::get('/chat', [UserController::class, 'chats']);//h
    Route::post('/send-message-admin', [UserController::class, 'createMessageAdmin']);//h
    Route::post('/registration-customer', [UserController::class, 'registrationAstrologer']);//h
    Route::match(['get', 'post'], '/interview', [UserController::class, 'interviewStatus']);//h

    //astrologer
    Route::get('/degree', [UserController::class, 'degree']);//A
    Route::post('/send-message', [UserController::class, 'createMessage']);//A

    //customer
    Route::match(['get', 'post'], '/random-chat-by-customer-free-paid', [UserInfoController::class, 'UserInfoNewFree']);//c
    Route::match(['get', 'post'], '/random-chat-by-customer', [UserInfoController::class, 'UserInfoNew']);//c
    Route::match(['get', 'post'], '/user-chat-complete-list-by-astrologer-new', [ListController::class, 'userCompleteChatAstrologerNew']);//c
    Route::match(['get', 'post'], '/astrologer-new', [ListController::class, 'astrologerList2']);//c
    Route::match(['get', 'post'], '/blog', [ListController::class, 'blog']);//c
    Route::get('/banner', [ListController::class, 'banner']);//c
    Route::get('/book-a-pooja', [ListController::class, 'bookAPooja']);//c
    Route::get('/newLaunch', [ListController::class, 'newLaunch']);//c
    Route::get('/slider', [ListController::class, 'slider']);//c
    Route::match(['get', 'post'], '/book-a-pooja-details', [ListController::class, 'bookAPoojaDetail']); //c
    Route::match(['get', 'post'], '/product-details-newly', [ListController::class, 'productNewlyDetails']);//c
    Route::match(['get', 'post'], '/astrologer-detail-new', [UserInfoController::class, 'AstrologerDetailsNew']);//c
    Route::get('/astrologer-category', [ListController::class, 'astrologerCategory']);//c
    Route::match(['get', 'post'], '/astrologer-similar-list-new1', [ListController::class, 'astrologerSimilarListNew']);//c
    Route::match(['get', 'post'], '/gift', [ListController::class, 'gift']);//c
    Route::match(['get', 'post'], '/search', [ListController::class, 'searchAstrologerJyotishMallNew']);//c
    Route::match(['get', 'post'], '/pandit-details', [PaymentSuccessController::class, 'panditDetail']);//c
    Route::get('/celebrity-customer', [ListController::class, 'celebrityCustomer']);//c
    Route::match(['get', 'post'], '/astrologer-product-list', [ListController::class, 'astrologerProductList']);//c
    Route::match(['get', 'post'], '/order-new', [PaymentSuccessController::class, 'orderHistoryListNew']);//c
      Route::match(['get', 'post'], '/order', [PaymentSuccessController::class, 'orderHistoryList']);//c
    Route::match(['get', 'post'], '/astrologer-live', [ListController::class, 'astrologerLive']);//c

    // Route::match(['get', 'post'], '/paymentstatus', [PaymentSuccessController::class, 'paymentstatus']);
    // Route::get('/customer-astrologer-chat-first', [UserController::class, 'customerAstrologerchatsFirst']);
    // Route::match(['get', 'post'],'/create-order-pooja-payment', [PaymentSuccessController::class, 'createOrderPooja']);
    // Route::match(['get', 'post'], '/create-order-product-payment', [PaymentSuccessController::class, 'createOrderProduct']);
    // Route::match(['get', 'post'], '/order-payment', [PaymentSuccessController::class, 'paymentOrderProduct']);
    // Route::match(['get', 'post'], '/payment-new', [PaymentSuccessController::class, 'createTransactionNew']);
    // Route::match(['get', 'post'], '/payment-log', [PaymentSuccessController::class, 'paymentHistoryList']);
});
// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

// Route::get('/chat/{friend}', function (User $friend) {
//     return view('chat', [
//         'friend' => $friend,
//     ]);
// })
//     ->middleware(['auth:sanctum'])
//     ->name('api.chat');
// Route::get('/messages/{friend}', function (User $friend) {
//     return ChatMessage::query()
//         ->where(function ($query) use ($friend) {
//             $query->where('sender_id', 2)->where('receiver_id', $friend->id);
//         })
//         ->orWhere(function ($query) use ($friend) {
//             $query->where('sender_id', $friend->id)->where('receiver_id', 2);
//         })
//         ->with(['sender', 'receiver'])
//         ->orderBy('id', 'asc')
//         ->get();
// });

Route::match(['get', 'post'], 'send-message-new', [UserController::class, 'createMessage1']);
Route::match(['get', 'post'], 'send-message-new-2', [UserController::class, 'createMessage2']);

// Route::post('/messages/{friend}', function (User $friend) {
//     $message = ChatMessage::create([
//         'sender_id' => auth()->id(),
//         'receiver_id' => $friend->id,
//         'text' => request()->input('message'),
//     ]);

//     broadcast(new MessageSent($message));

//     return $message;
// })->middleware(['auth:sanctum']);

// Route::post('/broadcasting/web-auth', function (Request $request) {
//     return Broadcast::auth($request);
// })->middleware(['auth:sanctum']);

// Route::post('web-login', function (Request $request) {
//     $request->validate([
//         'mobile' => 'required',
//     ]);

//     $data = User::where('mobile', $request->mobile)->first();

//     Auth::login($data);
//     $user = Auth::user();
//     $token = $user->createToken('auth_token')->plainTextToken;

//     $url = 'wss://jyotish.techsaga.live:8080/app/abqvak4gc8wme3xjjq0a';
//     $query = [
//         'protocol' => 7,
//         'client' => 'js',
//         'version' => '8.4.0-rc2',
//         'flash' => false,
//     ];

//     $response = Http::get($url, $query);

//     // You can then check the response status code, headers, and body
//     $statusCode = $response->status();
//     $headers = $response->headers();
//     $body = $response->body();

//     return response()->json([
//         'user' => $user,
//         'access_token' => $token,
//         'token_type' => 'Bearer',
//         'response' => $response,
//     ]);
// });
