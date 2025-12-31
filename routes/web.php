<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Route::get('/debug-sentry', function () {
//     throw new Exception('My first Sentry error!');
// });
Route::get('/telescope', function () {
    return redirect(url('admin/login'));
});
Route::get('phpinfo', function () {
    return phpinfo();
});
Route::get('/', function () {
    return redirect(url('admin/login'));
})->middleware(['sessionOut', 'csp', 'xct', 'refp', 'hsts', 'disopt', 'xframe', 'permissionsPolicy']);

Route::get('/transaction-complete', function () {
    ini_set('max_execution_time', 0);
    Artisan::call('check:PaymentSuccess');
    session()->flash('success', 'All pending payments have been processed successfully!');
    return redirect()->route('admin.dashboard'); // Redirect to a Blade page
});
Route::get('/app/customer/{any}', function () {
    return redirect(url('https://play.google.com/store/apps/details?id=com.jyotishrahsayacustomer.jyotish_rahsaya'));
})->where('any', '.*');

Route::get('/app/astrologer/{any}', function () {
    return redirect(url('https://play.google.com/store/apps/details?id=com.jyotishastro.jytish_astro'));
})->where('any', '.*');
Route::get('/app', [App\Http\Controllers\Admin\CustomerController::class, 'redirect'])->name('redirect');

Route::post('doAdmlgn', [App\Http\Controllers\Auth\Admin\LoginController::class, 'login'])->name('admin.dologin');
Route::get('admin/logout', [App\Http\Controllers\Auth\Admin\LoginController::class, 'logout'])->name('admin.logout');
Auth::routes();
Route::get('admin/login', [App\Http\Controllers\Auth\Admin\LoginController::class, 'login_view'])
    ->middleware(['sessionOut', 'csp', 'xct', 'refp', 'hsts', 'disopt', 'xframe', 'permissionsPolicy'])
    ->name('admin.login');

Route::get('/invoice', [App\Http\Controllers\HomeController::class, 'invoice'])->name('invoice');
Route::group(['prefix' => 'admin', 'as' => 'admin.', 'middleware' => ['is_admin']], function () {
    Route::match(['get', 'post'], '/astrologer/video/{id}', [App\Http\Controllers\Admin\AstrologerController::class, 'videoCall'])->name('videoCall');

    Route::group(['middleware' => ['sessionOut', 'csp', 'xct', 'refp', 'hsts', 'disopt', 'xframe', 'permissionsPolicy']], function () {
        Route::get('/dashboard', [App\Http\Controllers\HomeController::class, 'index'])->name('dashboard');
        Route::get('/notification', [App\Http\Controllers\HomeController::class, 'allNotification'])->name('view-notification');
        Route::post('/update-seen-notification', [App\Http\Controllers\HomeController::class, 'updateSeenNotification'])->name('update-seen-notification');

        //astrologer

        Route::post('/wait-delete-action', [App\Http\Controllers\Admin\FreeChatPriceController::class, 'WaitDelete'])->name('wait-delete-action');
        Route::post('/wait-delete-action-all', [App\Http\Controllers\Admin\FreeChatPriceController::class, 'WaitSelectedDeleteAction'])->name('wait-bulkDelete');
        Route::match(['get', 'post'], '/wait-list-delete', [App\Http\Controllers\Admin\FreeChatPriceController::class, 'waitListDelete'])->name('wait-list-delete');
        Route::match(['get', 'post'], '/free-chat-price', [App\Http\Controllers\Admin\FreeChatPriceController::class, 'freeChatPrice'])->name('free-chat-price');
        Route::get('/astrologer', [App\Http\Controllers\Admin\AstrologerController::class, 'index'])->name('astrologer');
        Route::match(['get', 'post'], '/all-astrologer-offer-price-update', [App\Http\Controllers\Admin\AstrologerController::class, 'updateAllAstrologerPrice'])->name('update.all-astrologer-price');
        Route::match(['get', 'post'], '/astrologer-price-update', [App\Http\Controllers\Admin\AstrologerController::class, 'updatePrice'])->name('update.price');
        Route::match(['get', 'post'], '/astrologer-commision-update', [App\Http\Controllers\Admin\AstrologerController::class, 'updateCommission'])->name('update.commission');
        Route::match(['get', 'post'], '/astrologer-total-time', [App\Http\Controllers\Admin\AstrologerController::class, 'AstrolgoerTotalTime'])->name('astrologer-total-time');
        Route::get('/astrologer-suggested-list', [App\Http\Controllers\Admin\AstrologerController::class, 'AstrolgoerRemedyList'])->name('astrologer-remedy-list');
        Route::get('/astrologer-price-offer-list', [App\Http\Controllers\Admin\AstrologerController::class, 'AstrolgoerPriceOfferList'])->name('astrologer-price-offer-list');
        Route::get('/astrologer-commission-list', [App\Http\Controllers\Admin\AstrologerController::class, 'AstrolgoerCommisionList'])->name('astrologer-commision-list');
        Route::match(['get', 'post'], '/astrologer/create', [App\Http\Controllers\Admin\AstrologerController::class, 'create'])->name('astrologer.create');
        Route::match(['get', 'post'], '/astrologer/edit/{id}', [App\Http\Controllers\Admin\AstrologerController::class, 'edit'])->name('astrologer.edit');
        Route::get('/city-list', [App\Http\Controllers\Admin\AstrologerController::class, 'cityList'])->name('astrologer.city-list');
        Route::post('/status-approved', [App\Http\Controllers\Admin\AstrologerController::class, 'setStatusActionApproved'])->name('status-action-approved');
        Route::post('/status-interview', [App\Http\Controllers\Admin\AstrologerController::class, 'setStatusActionInterview'])->name('status-action-interview');
        Route::post('/token-remove', [App\Http\Controllers\Admin\AstrologerController::class, 'deleteToken'])->name('token-remove');
        Route::match(['get', 'post'], '/chats', [App\Http\Controllers\Admin\AstrologerController::class, 'chats'])->name('chat');
        Route::post('/delete-action1', [App\Http\Controllers\Admin\AstrologerController::class, 'setDeleteAction1'])->name('delete-action1');
        Route::post('/status-rank', [App\Http\Controllers\Admin\AstrologerController::class, 'setStatusActionRank'])->name('status-action-rank');
        Route::match(['get', 'post'], '/astrologer-gallery/edit/{id}', [App\Http\Controllers\Admin\AstrologerController::class, 'astrologerEdit'])->name('astrologer-gallery.edit');
        Route::match(['get', 'post'], '/astrologers/remove/gallery', [App\Http\Controllers\Admin\AstrologerController::class, 'astrologerRemove'])->name('astrologer-gallery.remove');
        Route::match(['get', 'post'], '/astrologers/bank-detail/{id}', [App\Http\Controllers\Admin\AstrologerController::class, 'bankDetail'])->name('bank-detail');
        Route::get('/call-chat-video/information/{id}', [App\Http\Controllers\Admin\AstrologerController::class, 'informationCalls'])->name('information-call');
        Route::get('/chat-message/customer', [App\Http\Controllers\Admin\AstrologerController::class, 'showMessage'])->name('showMessage');
        Route::get('/report', [App\Http\Controllers\Admin\AstrologerController::class, 'report'])->name('report');
        Route::get('/astrologer/details/{id}', [App\Http\Controllers\Admin\AstrologerController::class, 'astrologerDetails'])->name('astrologer-details');
        Route::get('/order-pooja-history', [App\Http\Controllers\Admin\AstrologerController::class, 'orderPoojaHistory'])->name('order-pooja-history');
        Route::get('/chat-show-pooja/{id}', [App\Http\Controllers\Admin\AstrologerController::class, 'chatShowPooja'])->name('chat-show-pooja');
        Route::get('/chat-show-remedy/{id}', [App\Http\Controllers\Admin\AstrologerController::class, 'chatShowRemedy'])->name('chat-show-remedy');

        Route::get('/order-remedy-history', [App\Http\Controllers\Admin\AstrologerController::class, 'orderRemedyHistory'])->name('order-remedy-history');

        Route::get('/wallet-history', [App\Http\Controllers\Admin\AstrologerController::class, 'WalletHistory'])->name('wallet-history');
        Route::get('/call-history', [App\Http\Controllers\Admin\AstrologerController::class, 'callHistory'])->name('call-history');
        Route::get('/chat-history', [App\Http\Controllers\Admin\AstrologerController::class, 'chatHistory'])->name('chat-history');
        Route::match(['get', 'post'], '/astrolgoer-payment', [App\Http\Controllers\Admin\AstrologerController::class, 'AstrolgoerPayment'])->name('astrolgoer-payment');
        Route::match(['get', 'post'], '/astrologer-withdrawal', [App\Http\Controllers\Admin\AstrologerController::class, 'AstrologerWithdrawalAmount']);
        Route::post('/order-status-change', [App\Http\Controllers\Admin\AstrologerController::class, 'orderStatusChange'])->name('order-status-change');
        Route::post('/astrologer-payment-by-admin', [App\Http\Controllers\Admin\AstrologerController::class, 'astrologerPaymentByAdmin'])->name('astrologer-payment-by-admin');
        Route::get('/penalty', [App\Http\Controllers\Admin\AstrologerController::class, 'indexPenalty'])->name('penalty');
        Route::match(['get', 'post'], '/penalty/create', [App\Http\Controllers\Admin\AstrologerController::class, 'createPenalty'])->name('penalty.create');
        Route::match(['get', 'post'], '/penalty/edit/{id}', [App\Http\Controllers\Admin\AstrologerController::class, 'editPenalty'])->name('penalty.edit');
        Route::post('/update-suggested-type', [App\Http\Controllers\Admin\AstrologerController::class, 'updateSuggestedType'])->name('update.suggested.type');
        Route::post('/payment-order-status', [App\Http\Controllers\Admin\AstrologerController::class, 'paymentRemedyOrderStatus'])->name('payment.order.status');
        Route::post('/payment-pooja-order-status', [App\Http\Controllers\Admin\AstrologerController::class, 'paymentPoojaOrderStatus'])->name('payment.pooja.order.status');

        Route::post('/status-action', [App\Http\Controllers\Admin\CityController::class, 'setStatusAction'])->name('status-action');
        Route::post('/delete-action', [App\Http\Controllers\Admin\CityController::class, 'setDeleteAction'])->name('delete-action');
        Route::post('/delete-action-all', [App\Http\Controllers\Admin\CityController::class, 'setSelectedDeleteAction'])->name('bulkDelete');
        Route::post('/status-primary', [App\Http\Controllers\Admin\CityController::class, 'setStatusActionPrimary'])->name('status-action-primary');

        //state
        Route::get('/state', [App\Http\Controllers\Admin\StateController::class, 'index'])->name('state');
        Route::match(['get', 'post'], '/state/create', [App\Http\Controllers\Admin\StateController::class, 'create'])->name('state.create');
        Route::match(['get', 'post'], '/state/edit/{id}', [App\Http\Controllers\Admin\StateController::class, 'edit'])->name('state.edit');

        //city
        Route::get('/city', [App\Http\Controllers\Admin\CityController::class, 'index'])->name('city');
        Route::match(['get', 'post'], '/city/create', [App\Http\Controllers\Admin\CityController::class, 'create'])->name('city.create');
        Route::match(['get', 'post'], '/city/edit/{id}', [App\Http\Controllers\Admin\CityController::class, 'edit'])->name('city.edit');
        //skill
        Route::get('/skill', [App\Http\Controllers\Admin\SkillController::class, 'index'])->name('skill');
        Route::match(['get', 'post'], '/skill/create', [App\Http\Controllers\Admin\SkillController::class, 'create'])->name('skill.create');
        Route::match(['get', 'post'], '/skill/edit/{id}', [App\Http\Controllers\Admin\SkillController::class, 'edit'])->name('skill.edit');

        //language
        Route::get('/language', [App\Http\Controllers\Admin\LanguageController::class, 'index'])->name('language');
        Route::match(['get', 'post'], '/language/create', [App\Http\Controllers\Admin\LanguageController::class, 'create'])->name('language.create');
        Route::match(['get', 'post'], '/language/edit/{id}', [App\Http\Controllers\Admin\LanguageController::class, 'edit'])->name('language.edit');

        //Source Income
        Route::get('/source-income', [App\Http\Controllers\Admin\IncomeController::class, 'index'])->name('source-income');
        Route::match(['get', 'post'], '/source-income/create', [App\Http\Controllers\Admin\IncomeController::class, 'create'])->name('source-income.create');
        Route::match(['get', 'post'], '/source-income/edit/{id}', [App\Http\Controllers\Admin\IncomeController::class, 'edit'])->name('source-income.edit');

        //highest qualification
        Route::get('/qualification', [App\Http\Controllers\Admin\QualificationController::class, 'index'])->name('qualification');
        Route::match(['get', 'post'], '/qualification/create', [App\Http\Controllers\Admin\QualificationController::class, 'create'])->name('qualification.create');
        Route::match(['get', 'post'], '/qualification/edit/{id}', [App\Http\Controllers\Admin\QualificationController::class, 'edit'])->name('qualification.edit');

        Route::get('/degree', [App\Http\Controllers\Admin\DegreeController::class, 'index'])->name('degree');
        Route::match(['get', 'post'], '/degree/create', [App\Http\Controllers\Admin\DegreeController::class, 'create'])->name('degree.create');
        Route::match(['get', 'post'], '/degree/edit/{id}', [App\Http\Controllers\Admin\DegreeController::class, 'edit'])->name('degree.edit');

        //interviewer create
        Route::get('/interviewer', [App\Http\Controllers\Admin\InterviewerController::class, 'index'])->name('interviewer');
        Route::match(['get', 'post'], '/interviewer/create', [App\Http\Controllers\Admin\InterviewerController::class, 'create'])->name('interviewer.create');
        Route::match(['get', 'post'], '/interviewer/edit/{id}', [App\Http\Controllers\Admin\InterviewerController::class, 'edit'])->name('interviewer.edit');

        //interviewer assign
        Route::post('/interviewer/assign', [App\Http\Controllers\Admin\InterviewerAssignController::class, 'assign'])->name('interviewer.assign');
        Route::match(['get', 'post'], '/interviewer/assign/edit', [App\Http\Controllers\Admin\InterviewerAssignController::class, 'assignEdit'])->name('interviewer.assign.edit');

        //customer
        Route::get('/customer', [App\Http\Controllers\Admin\CustomerController::class, 'index'])->name('customer');
        Route::match(['get', 'post'], '/customer/create', [App\Http\Controllers\Admin\CustomerController::class, 'create'])->name('customer.create');
        Route::match(['get', 'post'], '/customer/edit/{id}', [App\Http\Controllers\Admin\CustomerController::class, 'edit'])->name('customer.edit');
        Route::post('/delete-action2', [App\Http\Controllers\Admin\CustomerController::class, 'setDeleteAction2'])->name('delete-action2');
        Route::match(['get', 'post'], '/customer/details/{id}', [App\Http\Controllers\Admin\CustomerController::class, 'customerDetails'])->name('customer-details');
        //slider
        Route::get('/slider', [App\Http\Controllers\Admin\SliderController::class, 'index'])->name('slider');
        Route::get('/slider-category', [App\Http\Controllers\Admin\SliderController::class, 'index1'])->name('slider-category');
        Route::match(['get', 'post'], '/slider-category/create', [App\Http\Controllers\Admin\SliderController::class, 'create'])->name('slider-category.create');
        Route::match(['get', 'post'], '/slider-category/edit/{id}', [App\Http\Controllers\Admin\SliderController::class, 'edit'])->name('slider-category.edit');
        Route::get('/slider-remedy', [App\Http\Controllers\Admin\SliderController::class, 'index2'])->name('slider-remedy');
        Route::match(['get', 'post'], '/slider-remedy/create', [App\Http\Controllers\Admin\SliderController::class, 'create2'])->name('slider-remedy.create');
        Route::match(['get', 'post'], '/slider-remedy/edit/{id}', [App\Http\Controllers\Admin\SliderController::class, 'edit2'])->name('slider-remedy.edit');
        //celebrity

        Route::get('/celebrity', [App\Http\Controllers\Admin\CelebrityController::class, 'index'])->name('celebrity');
        Route::match(['get', 'post'], '/celebrity/create', [App\Http\Controllers\Admin\CelebrityController::class, 'create'])->name('celebrity.create');
        Route::match(['get', 'post'], '/celebrity/edit/{id}', [App\Http\Controllers\Admin\CelebrityController::class, 'edit'])->name('celebrity.edit');

        //permission
        Route::get('/permission', [App\Http\Controllers\Admin\PermissionController::class, 'index'])->name('permission');
        Route::match(['get', 'post'], '/permission/create', [App\Http\Controllers\Admin\PermissionController::class, 'create'])->name('permission.create');
        Route::match(['get', 'post'], '/permission/edit/{id}', [App\Http\Controllers\Admin\PermissionController::class, 'edit'])->name('permission.edit');

        //role
        Route::get('/role', [App\Http\Controllers\Admin\RoleController::class, 'index'])->name('role');
        Route::match(['get', 'post'], '/role/create', [App\Http\Controllers\Admin\RoleController::class, 'create'])->name('role.create');
        Route::match(['get', 'post'], '/role/edit/{id}', [App\Http\Controllers\Admin\RoleController::class, 'edit'])->name('role.edit');
        Route::match(['get', 'post'], '/give-permissions/{id}', [App\Http\Controllers\Admin\RoleController::class, 'addPermissionToRole'])->name('role.give-permission');

        //user
        Route::get('/user', [App\Http\Controllers\Admin\UserController::class, 'index'])->name('user');
        Route::match(['get', 'post'], '/user/create', [App\Http\Controllers\Admin\UserController::class, 'create'])->name('user.create');
        Route::match(['get', 'post'], '/user/edit/{id}', [App\Http\Controllers\Admin\UserController::class, 'edit'])->name('user.edit');

        Route::get('/banner', [App\Http\Controllers\Admin\BannerController::class, 'index'])->name('banner');
        Route::match(['get', 'post'], '/banner/create', [App\Http\Controllers\Admin\BannerController::class, 'create'])->name('banner.create');
        Route::match(['get', 'post'], '/banner/edit/{id}', [App\Http\Controllers\Admin\BannerController::class, 'edit'])->name('banner.edit');
        Route::post('/banner-label', [App\Http\Controllers\Admin\BannerController::class, 'bannerLabel'])->name('status-action-banner-label');
        //category
        Route::get('/category', [App\Http\Controllers\Admin\CategoryController::class, 'index'])->name('category');
        Route::match(['get', 'post'], '/category/create', [App\Http\Controllers\Admin\CategoryController::class, 'create'])->name('category.create');
        Route::match(['get', 'post'], '/category/edit/{id}', [App\Http\Controllers\Admin\CategoryController::class, 'edit'])->name('category.edit');
        Route::post('/category-label', [App\Http\Controllers\Admin\CategoryController::class, 'setStatusActionLabel'])->name('status-action-label');
        //product
        Route::get('/remedy', [App\Http\Controllers\Admin\RemedyController::class, 'index'])->name('remedy');
        Route::match(['get', 'post'], '/remedy/create', [App\Http\Controllers\Admin\RemedyController::class, 'create'])->name('remedy.create');
        Route::match(['get', 'post'], '/remedy/edit/{id}', [App\Http\Controllers\Admin\RemedyController::class, 'edit'])->name('remedy.edit');
        Route::post('/remedy-label', [App\Http\Controllers\Admin\RemedyController::class, 'productLabel'])->name('status-action-product-label');
        Route::match(['get', 'post'], '/remedy/add-astrologer-delete', [App\Http\Controllers\Admin\RemedyController::class, 'addDeleteAstrologer'])->name('add-astrologer-delete');
        Route::match(['get', 'post'], '/remedy/add-astrologer/{id}', [App\Http\Controllers\Admin\RemedyController::class, 'addAstrologer'])->name('add-astrologer');
        Route::match(['get', 'post'], '/remedy/add-astrologer-edit', [App\Http\Controllers\Admin\RemedyController::class, 'addEditAstrologer'])->name('add-astrologer-edit');
        Route::match(['get', 'post'], '/remedy/add-astrologer-update/{id}', [App\Http\Controllers\Admin\RemedyController::class, 'addUpdateAstrologer'])->name('add-astrologer-update');

        // astrologer category
        Route::get('/astrologer-category', [App\Http\Controllers\Admin\AstrologerCategoryController::class, 'index'])->name('astrologer-category');
        Route::match(['get', 'post'], '/astrologer-category/create', [App\Http\Controllers\Admin\AstrologerCategoryController::class, 'create'])->name('astrologer-category.create');
        Route::match(['get', 'post'], '/astrologer-category/edit/{id}', [App\Http\Controllers\Admin\AstrologerCategoryController::class, 'edit'])->name('astrologer-category.edit');

        //product-e-pooja
        Route::get('/product-e-pooja', [App\Http\Controllers\Admin\ProductPoojaController::class, 'index'])->name('product-e-pooja');
        Route::match(['get', 'post'], '/product-e-pooja/create', [App\Http\Controllers\Admin\ProductPoojaController::class, 'create'])->name('product-e-pooja.create');
        Route::match(['get', 'post'], '/product-e-pooja/edit/{id}', [App\Http\Controllers\Admin\ProductPoojaController::class, 'edit'])->name('product-e-pooja.edit');

        //blogs
        Route::get('/blog', [App\Http\Controllers\Admin\BlogController::class, 'index'])->name('blog');
        Route::match(['get', 'post'], '/blog/create', [App\Http\Controllers\Admin\BlogController::class, 'create'])->name('blog.create');
        Route::match(['get', 'post'], '/blog/edit/{id}', [App\Http\Controllers\Admin\BlogController::class, 'edit'])->name('blog.edit');

        //gift
        Route::get('/gift', [App\Http\Controllers\Admin\GiftController::class, 'index'])->name('gift');
        Route::match(['get', 'post'], '/gift/create', [App\Http\Controllers\Admin\GiftController::class, 'create'])->name('gift.create');
        Route::match(['get', 'post'], '/gift/edit/{id}', [App\Http\Controllers\Admin\GiftController::class, 'edit'])->name('gift.edit');

        //Recharge
        Route::get('/recharge', [App\Http\Controllers\Admin\RechargeController::class, 'index'])->name('recharge');
        Route::match(['get', 'post'], '/recharge/create', [App\Http\Controllers\Admin\RechargeController::class, 'create'])->name('recharge.create');
        Route::match(['get', 'post'], '/recharge/edit/{id}', [App\Http\Controllers\Admin\RechargeController::class, 'edit'])->name('recharge.edit');

        //coupon
        Route::get('/coupon', [App\Http\Controllers\Admin\CouponController::class, 'index'])->name('coupon');
        Route::match(['get', 'post'], '/coupon/create', [App\Http\Controllers\Admin\CouponController::class, 'create'])->name('coupon.create');
        Route::match(['get', 'post'], '/coupon/edit/{id}', [App\Http\Controllers\Admin\CouponController::class, 'edit'])->name('coupon.edit');

        //review
        Route::get('/review', [App\Http\Controllers\Admin\ReviewController::class, 'index'])->name('review');
        Route::get('/review-delete-request', [App\Http\Controllers\Admin\ReviewController::class, 'reviewDeleteRequest'])->name('review-delete-request');
        Route::match(['get', 'post'], '/review/create', [App\Http\Controllers\Admin\ReviewController::class, 'create'])->name('review.create');
        Route::match(['get', 'post'], '/review/edit/{id}', [App\Http\Controllers\Admin\ReviewController::class, 'edit'])->name('review.edit');
        Route::post('/review-status-action', [App\Http\Controllers\Admin\ReviewController::class, 'setReviewStatusAction'])->name('review-status-action');

        //notice
        Route::get('/notice', [App\Http\Controllers\Admin\NoticeController::class, 'index'])->name('notice');
        Route::match(['get', 'post'], '/notice/create', [App\Http\Controllers\Admin\NoticeController::class, 'create'])->name('notice.create');
        Route::match(['get', 'post'], '/notice/edit/{id}', [App\Http\Controllers\Admin\NoticeController::class, 'edit'])->name('notice.edit');

        //astrologer Notification
        Route::get('/send-notification', [App\Http\Controllers\Admin\SendNotificationController::class, 'index'])->name('send-notification');
        Route::match(['get', 'post'], '/send-notification/create', [App\Http\Controllers\Admin\SendNotificationController::class, 'create'])->name('send-notification.create');
        Route::match(['get', 'post'], '/send-notification/edit/{id}', [App\Http\Controllers\Admin\SendNotificationController::class, 'edit'])->name('send-notification.edit');

        //Customer Notification
        Route::get('/send-notification-customer', [App\Http\Controllers\Admin\SendNotificationCusotmerController::class, 'index'])->name('send-notification-customer');
        Route::match(['get', 'post'], '/send-notification-customer/create', [App\Http\Controllers\Admin\SendNotificationCusotmerController::class, 'create'])->name('send-notification-customer.create');
        Route::match(['get', 'post'], '/send-notification-customer/edit/{id}', [App\Http\Controllers\Admin\SendNotificationCusotmerController::class, 'edit'])->name('send-notification-customer.edit');

        Route::get('/training-category', [App\Http\Controllers\Admin\TrainigCategoryController::class, 'index'])->name('training-category');
        Route::match(['get', 'post'], '/training-category/create', [App\Http\Controllers\Admin\TrainigCategoryController::class, 'create'])->name('training-category.create');
        Route::match(['get', 'post'], '/training-category/edit/{id}', [App\Http\Controllers\Admin\TrainigCategoryController::class, 'edit'])->name('training-category.edit');

        Route::get('/training-reel', [App\Http\Controllers\Admin\TrainingReelController::class, 'index'])->name('training-reel');
        Route::match(['get', 'post'], '/training-reel/create', [App\Http\Controllers\Admin\TrainingReelController::class, 'create'])->name('training-reel.create');
        Route::match(['get', 'post'], '/training-reel/edit/{id}', [App\Http\Controllers\Admin\TrainingReelController::class, 'edit'])->name('training-reel.edit');
    });
});
