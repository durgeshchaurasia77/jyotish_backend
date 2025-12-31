<style>
    .bg-light.rounded-top.p-4 {
        position: absolute;
        bottom: 0;
        width: calc(100% - 311px);
    }
</style>
<div class="sidebar pe-4 pb-3">
    <nav class="navbar bg-light navbar-light">
        <a href="index.html" class="navbar-brand mx-4 mb-3">
            <h3 class="text-primary"></i>Jyotish Rahsaya</h3>
        </a>
        <div class="d-flex align-items-center ms-4 mb-4">
            <div class="position-relative">
                <img class="rounded-circle" src="{{ asset('assets/img/user.jpg') }}" alt=""
                    style="width: 40px; height: 40px;">
                <div
                    class="bg-success rounded-circle border border-2 border-white position-absolute end-0 bottom-0 p-1">
                </div>
            </div>
            <div class="ms-3">
                <h6 class="mb-0">{{ Auth::user()->display_name ?? Auth::user()->name }}</h6>
            </div>
        </div>
        <div class="navbar-nav w-100">
            @canany(['view dashboard', 'view payment approved'])
                @can('view dashboard')
                    <a href="{{ route('admin.dashboard') }}"
                        class="nav-item nav-link {{ Request::segment(2) == 'dashboard' ? 'active' : '' }}">
                        <i class="fa-solid fa-table-columns me-2"></i>Dashboard
                    </a>
                @endcan
                @can('view payment approved')
                    <a href="{{ url('transaction-complete') }}" class="nav-item nav-link" style="padding: 7px 0px 0 20px;">
                        <i class="fa-solid fa-clipboard-question me-2"></i>Payment Approved
                    </a>
                @endcan
            @endcanany

            @canany(['view user', 'view role', 'view permission'])
                <div class="nav-item dropdown">
                    <a href="#"
                        class="nav-link dropdown-toggle {{ in_array(Request::segment(2), ['user', 'permission', 'role']) ? 'active' : '' }}"
                        data-bs-toggle="dropdown">
                        <i class="fa-solid fa-bullseye me-2"></i>Role
                    </a>
                    <div class="dropdown-menu bg-transparent border-0"
                        @if (in_array(Request::segment(2), ['user', 'permission', 'role'])) style="display: block;" @endif>

                        @can('view user')
                            <a href="{{ route('admin.user') }}"
                                class="dropdown-item {{ Request::segment(2) == 'user' ? 'text-primary' : '' }}">
                                <i class="far fa-folder me-2"></i>User
                            </a>
                        @endcan

                        @can('view role')
                            <a href="{{ route('admin.role') }}"
                                class="dropdown-item {{ Request::segment(2) == 'role' ? 'text-primary' : '' }}">
                                <i class="far fa-folder me-2"></i>Role
                            </a>
                        @endcan

                        @can('view permission')
                            <a href="{{ route('admin.permission') }}"
                                class="dropdown-item {{ Request::segment(2) == 'permission' ? 'text-primary' : '' }}">
                                <i class="far fa-folder me-2"></i>Permission
                            </a>
                        @endcan
                    </div>
                </div>
            @endcanany


            @canany([
                'view state',
                'view city',
                'view language',
                'view source income',
                'view qualification',
                'view degree',
                ])
                <div class="nav-item dropdown">
                    <a href="#"
                        class="nav-link dropdown-toggle {{ in_array(Request::segment(2), ['state', 'city', 'language', 'source-income', 'qualification', 'degree']) ? 'active' : '' }}"
                        data-bs-toggle="dropdown">
                        <i class="far fa-file-alt me-2"></i>Master
                    </a>
                    <div class="dropdown-menu bg-transparent border-0"
                        @if (in_array(Request::segment(2), ['state', 'city','language', 'source-income', 'qualification', 'degree'])) style="display: block;" @endif>

                        @can('view state')
                            <a href="{{ route('admin.state') }}"
                                class="dropdown-item {{ Request::segment(2) == 'state' ? 'text-primary' : '' }}">
                                <i class="fa-solid fa-chart-simple me-2"></i>State
                            </a>
                        @endcan

                        @can('view city')
                            <a href="{{ route('admin.city') }}"
                                class="dropdown-item {{ Request::segment(2) == 'city' ? 'text-primary' : '' }}">
                                <i class="fa-solid fa-city me-2"></i>City
                            </a>
                        @endcan

                        @can('view language')
                            <a href="{{ route('admin.language') }}"
                                class="dropdown-item {{ Request::segment(2) == 'language' ? 'text-primary' : '' }}">
                                <i class="fa-brands fa-stack-exchange me-2"></i>Language
                            </a>
                        @endcan

                        @can('view source income')
                            <a href="{{ route('admin.source-income') }}"
                                class="dropdown-item {{ Request::segment(2) == 'source-income' ? 'text-primary' : '' }}">
                                <i class="fa-brands fa-gg me-2"></i>Source Income
                            </a>
                        @endcan

                        @can('view qualification')
                            <a href="{{ route('admin.qualification') }}"
                                class="dropdown-item {{ Request::segment(2) == 'qualification' ? 'text-primary' : '' }}">
                                <i class="fa-brands fa-delicious me-2"></i>Qualification
                            </a>
                        @endcan

                        @can('view degree')
                            <a href="{{ route('admin.degree') }}"
                                class="dropdown-item {{ Request::segment(2) == 'degree' ? 'text-primary' : '' }}">
                                <i class="fa-brands fa-web-awesome me-2"></i>Degree
                            </a>
                        @endcan

                    </div>
                </div>
            @endcanany


            @canany([
                'view astrologer',
                'view gift',
                'view skill',
                'view astrologer category',
                'view review',
                
                ])
                <div class="nav-item dropdown">
                    <a href="#"
                        class="nav-link dropdown-toggle {{ in_array(Request::segment(2), ['astrologer', 'skill', 'gift', 'review', 'astrologer-category']) ? 'active' : '' }}"
                        data-bs-toggle="dropdown"><i class="fa-solid fa-bullseye me-2"></i>Astrologer</a>
                    <div class="dropdown-menu bg-transparent border-0"
                        @if (in_array(Request::segment(2), [
                                'astrologer',
                                'skill',
                                'gift',
                                'review',
                                'astrologer-category',
                                
                            ])) style="display: block;" @endif>

                        @can('view astrologer')
                            <a href="{{ route('admin.astrologer') }}"
                                class="dropdown-item {{ Request::segment(2) == 'astrologer' ? 'text-primary' : '' }}">
                                <i class="far fa-folder me-2"></i>Manage Astrologer
                            </a>
                        @endcan

                        @can('view gift')
                            <a href="{{ route('admin.gift') }}"
                                class="dropdown-item {{ Request::segment(2) == 'gift' ? 'text-primary' : '' }}">
                                <i class="fa fa-gift me-2"></i>Gifts
                            </a>
                        @endcan

                        @can('view skill')
                            <a href="{{ route('admin.skill') }}"
                                class="dropdown-item {{ Request::segment(2) == 'skill' ? 'text-primary' : '' }}">
                                <i class="fa-brands fa-codepen me-2"></i>Skill
                            </a>
                        @endcan

                        @can('view astrologer category')
                            <a href="{{ route('admin.astrologer-category') }}"
                                class="dropdown-item {{ Request::segment(2) == 'astrologer-category' ? 'text-primary' : '' }}">
                                <i class="far fa-folder me-2"></i>Category
                            </a>
                        @endcan

                        @can('view review')
                            <a href="{{ route('admin.review') }}"
                                class="dropdown-item {{ Request::segment(2) == 'review' ? 'text-primary' : '' }}">
                                <i class="fa fa-star me-2"></i>Review
                            </a>
                        @endcan

                       

                    </div>
                </div>
            @endcanany


            @canany([
                'view review request',
                'view total time',
                'view astrologer commission',
                'view suggested astrologer',
                'view astrologer price offer',
                ])
                <div class="nav-item dropdown">
                    <a href="#"
                        class="nav-link dropdown-toggle {{ in_array(Request::segment(2), ['astrologer-commission-list','free-chat-price','wait-list-delete','astrologer-suggested-list', 'astrologer-price-offer-list', 'review-delete-request','astrologer-total-time']) ? 'active' : '' }}"
                        data-bs-toggle="dropdown"><i class="fa-solid fa-bullseye me-2"></i>Common</a>
                    <div class="dropdown-menu bg-transparent border-0"
                        @if (in_array(Request::segment(2), [
                                'astrologer-commission-list',
                                'astrologer-suggested-list',
                                'astrologer-price-offer-list',
                                'review-delete-request',
                                'astrologer-total-time',
                                'free-chat-price',
                                'wait-list-delete',
                            ])) style="display: block;" @endif>

                        @can('view review request')
                            <a href="{{ route('admin.review-delete-request') }}"
                                class="dropdown-item {{ Request::segment(2) == 'review-delete-request' ? 'text-primary' : '' }}">
                                <i class="fa fa-star me-2"></i>Review Delete Request
                            </a>
                        @endcan

                        @can('view astrologer commission')
                            <a href="{{ route('admin.astrologer-commision-list') }}"
                                class="dropdown-item {{ Request::segment(2) == 'astrologer-commission-list' ? 'text-primary' : '' }}">
                                <i class="far fa-folder me-2"></i>Astrologer Commission List
                            </a>
                        @endcan
                        @can('view total time')
                        <a href="{{ route('admin.astrologer-total-time') }}"
                            class="dropdown-item {{ Request::segment(2) == 'astrologer-total-time' ? 'text-primary' : '' }}">
                            <i class="far fa-folder me-2"></i>Astrologer Work Time
                        </a>
                        @endcan

                        @can('view suggested astrologer')
                            <a href="{{ route('admin.astrologer-remedy-list') }}"
                                class="dropdown-item {{ Request::segment(2) == 'astrologer-suggested-list' ? 'text-primary' : '' }}">
                                <i class="far fa-folder me-2"></i>Astrologer Suggested List
                            </a>
                        @endcan

                        @can('view astrologer price offer')
                            <a href="{{ route('admin.astrologer-price-offer-list') }}"
                                class="dropdown-item {{ Request::segment(2) == 'astrologer-price-offer-list' ? 'text-primary' : '' }}">
                                <i class="far fa-folder me-2"></i>Astrologer Price Offer List
                            </a>
                        @endcan

                        {{-- @can('Free Chat Price') --}}
                            <a href="{{ route('admin.free-chat-price') }}"
                                class="dropdown-item {{ Request::segment(2) == 'free-chat-price' ? 'text-primary' : '' }}">
                                <i class="fa fa-star me-2"></i>Free Chat Price
                            </a>
                        {{-- @endcan --}}

                          {{-- @can('delete Wait List') --}}
                            <a href="{{ route('admin.wait-list-delete') }}"
                                class="dropdown-item {{ Request::segment(2) == 'wait-list-delete' ? 'text-primary' : '' }}">
                                <i class="fa fa-star me-2"></i>Wait List delete
                            </a>
                        {{-- @endcan --}}

                    </div>
                </div>
            @endcanany


            @canany(['view remedy', 'view pooja', 'view category', 'view order pooja', 'view order remedy'])
                <div class="nav-item dropdown">
                    <a href="#"
                        class="nav-link dropdown-toggle {{ in_array(Request::segment(2), ['remedy', 'product-e-pooja', 'category', 'order-pooja-history', 'order-remedy-history']) ? 'active' : '' }}"
                        data-bs-toggle="dropdown"><i class="fa-solid fa-bullseye me-2"></i>JyotishShop</a>
                    <div class="dropdown-menu bg-transparent border-0"
                        @if (in_array(Request::segment(2), [
                                'remedy',
                                'product-e-pooja',
                                'category',
                                'order-pooja-history',
                                'order-remedy-history',
                            ])) style="display: block;" @endif>

                        @can('view remedy')
                            <a href="{{ route('admin.remedy') }}"
                                class="dropdown-item {{ Request::segment(2) == 'remedy' ? 'text-primary' : '' }}">
                                <i class="fa-solid fa-bag-shopping me-2"></i>Remedy
                            </a>
                        @endcan

                        @can('view pooja')
                            <a href="{{ route('admin.product-e-pooja') }}"
                                class="dropdown-item {{ Request::segment(2) == 'product-e-pooja' ? 'text-primary' : '' }}">
                                <i class="fa-solid fa-store me-2"></i>Product-E-Pooja
                            </a>
                        @endcan

                        @can('view category')
                            <a href="{{ route('admin.category') }}"
                                class="dropdown-item {{ Request::segment(2) == 'category' ? 'text-primary' : '' }}">
                                <i class="far fa-folder me-2"></i>Product Category
                            </a>
                        @endcan

                        @can('view order pooja')
                            <a href="{{ route('admin.order-pooja-history') }}"
                                class="dropdown-item {{ Request::segment(2) == 'order-pooja-history' ? 'text-primary' : '' }}">
                                <i class="far fa-bag-shopping me-2"></i>Orders Pooja
                            </a>
                        @endcan

                        @can('view order remedy')
                            <a href="{{ route('admin.order-remedy-history') }}"
                                class="dropdown-item {{ Request::segment(2) == 'order-remedy-history' ? 'text-primary' : '' }}">
                                <i class="far fa-bag-shopping me-2"></i>Orders Remedy
                            </a>
                        @endcan

                    </div>
                </div>
            @endcanany


            @canany(['view reel category', 'view reel'])
                <div class="nav-item dropdown">
                    <a href="#"
                        class="nav-link dropdown-toggle {{ in_array(Request::segment(2), [ 'training-reel','training-category']) ? 'active' : '' }}"
                        data-bs-toggle="dropdown"><i class="fas fa-play-circle me-2"></i>Stories</a>
                    <div class="dropdown-menu bg-transparent border-0"
                        @if (in_array(Request::segment(2), ['training-reel','training-category'])) style="display: block;" @endif>

                        @can('view reel category')
                            <a href="{{ route('admin.training-category') }}"
                                class="dropdown-item {{ Request::segment(2) == 'training-category' ? 'text-primary' : '' }}">
                                <i class="fa-solid fa-heart me-2"></i>Reel Category
                            </a>
                        @endcan

                        @can('view reel')
                            <a href="{{ route('admin.training-reel') }}"
                                class="dropdown-item {{ Request::segment(2) == 'training-reel' ? 'text-primary' : '' }}">
                                <i class="fa-regular fa-heart me-2"></i>Reel
                            </a>
                        @endcan

                    </div>
                </div>
            @endcanany


            @canany([
                'view interviewer',
                'view banner',
                'view customer',
                'view blog',
                'view celebrity',
                'view recharge',
                'view coupon',
                'view notice',
                'view slider',
                ])
                @can('view customer')
                    <a href="{{ route('admin.customer') }}"
                        class="nav-item nav-link {{ Request::segment(2) == 'customer' ? 'active' : '' }}">
                        <i class="fa-regular fa-user me-2"></i>Customer
                    </a>
                @endcan
                @can('view interviewer')
                    <a href="{{ route('admin.interviewer') }}"
                        class="nav-item nav-link {{ Request::segment(2) == 'interviewer' ? 'active' : '' }}">
                        <i class="fa-solid fa-clipboard-question me-2"></i>Interview
                    </a>
                @endcan

                @can('view slider')
                    <a href="{{ route('admin.slider') }}"
                        class="nav-item nav-link {{ Request::segment(2) == 'slider' ? 'active' : '' }}">
                        <i class="fa-solid fa-sliders me-2"></i>Slider
                    </a>
                @endcan

                @can('view banner')
                    <a href="{{ route('admin.banner') }}"
                        class="nav-item nav-link {{ Request::segment(2) == 'banner' ? 'active' : '' }}">
                        <i class="fa-solid fa-image me-2"></i>Banner
                    </a>
                @endcan

                @can('view blog')
                    <a href="{{ route('admin.blog') }}"
                        class="nav-item nav-link {{ Request::segment(2) == 'blog' ? 'active' : '' }}">
                        <i class="fa-solid fa-pen me-2"></i>Blog
                    </a>
                @endcan

                @can('view celebrity')
                    <a href="{{ route('admin.celebrity') }}"
                        class="nav-item nav-link {{ Request::segment(2) == 'celebrity' ? 'active' : '' }}">
                        <i class="fa-solid fa-square-person-confined me-2"></i>Celebrity
                    </a>
                @endcan

                @can('view recharge')
                    <a href="{{ route('admin.recharge') }}"
                        class="nav-item nav-link {{ Request::segment(2) == 'recharge' ? 'active' : '' }}">
                        <i class="fa-solid fa-bolt me-2"></i>Recharge
                    </a>
                @endcan

                @can('view coupon')
                    <a href="{{ route('admin.coupon') }}"
                        class="nav-item nav-link {{ Request::segment(2) == 'coupon' ? 'active' : '' }}">
                        <i class="fa-solid fa-receipt me-2"></i>Coupon
                    </a>
                @endcan

                @can('view notice')
                    <a href="{{ route('admin.notice') }}"
                        class="nav-item nav-link {{ Request::segment(2) == 'notice' ? 'active' : '' }}">
                        <i class="fa-solid fa-note-sticky me-2"></i>Notice
                    </a>
                @endcan
            @endcanany

            @canany(['view call history', 'view chat history', 'view report request'])
                <div class="nav-item dropdown">
                    <a href="#"
                        class="nav-link dropdown-toggle {{ in_array(Request::segment(2), ['report', 'chat-history', 'call-history']) ? 'active' : '' }}"
                        data-bs-toggle="dropdown"><i class="fa-regular fa-clipboard me-2"></i>Report</a>
                    <div class="dropdown-menu bg-transparent border-0"
                        @if (in_array(Request::segment(2), ['report', 'chat-history', 'call-history'])) style="display: block;" @endif>

                        @can('view call history')
                            <a href="{{ route('admin.call-history') }}"
                                class="dropdown-item {{ Request::segment(2) == 'call-history' ? 'text-primary' : '' }}">
                                <i class="fa-solid fa-phone me-2"></i>Call History
                            </a>
                        @endcan

                        @can('view chat history')
                            <a href="{{ route('admin.chat-history') }}"
                                class="dropdown-item {{ Request::segment(2) == 'chat-history' ? 'text-primary' : '' }}">
                                <i class="fa-solid fa-comment me-2"></i>Chat History
                            </a>
                        @endcan

                        @can('view report request')
                            <a href="{{ route('admin.report') }}"
                                class="dropdown-item {{ Request::segment(2) == 'report' ? 'text-primary' : '' }}">
                                <i class="fa-solid fa-bell me-2"></i>Report Request
                            </a>
                        @endcan

                    </div>
                </div>
            @endcanany

            @canany(['view wallet history', 'view astrologer payment', 'view penalty'])
                <div class="nav-item dropdown">
                    <a href="#"
                        class="nav-link dropdown-toggle {{ in_array(Request::segment(2), ['wallet-history', 'astrolgoer-payment', 'penalty']) ? 'active' : '' }}"
                        data-bs-toggle="dropdown"><i class="fa-solid fa-indian-rupee-sign me-2"></i>Earning</a>
                    <div class="dropdown-menu bg-transparent border-0"
                        @if (in_array(Request::segment(2), ['penalty', 'astrolgoer-payment', 'wallet-history'])) style="display: block;" @endif>

                        @can('view wallet history')
                            <a href="{{ route('admin.wallet-history') }}"
                                class="dropdown-item {{ Request::segment(2) == 'wallet-history' ? 'text-primary' : '' }}">
                                <i class="fa-solid fa-heart me-2"></i>Wallet History
                            </a>
                        @endcan

                        @can('view astrologer payment')
                            <a href="{{ route('admin.astrolgoer-payment') }}"
                                class="dropdown-item {{ Request::segment(2) == 'astrolgoer-payment' ? 'text-primary' : '' }}">
                                <i class="fa-solid fa-shield-heart me-2"></i>Astrologer Payment
                            </a>
                        @endcan

                        @can('view penalty')
                            <a href="{{ route('admin.penalty') }}"
                                class="dropdown-item {{ Request::segment(2) == 'penalty' ? 'text-primary' : '' }}">
                                <i class="fa-regular fa-heart me-2"></i>Penalty
                            </a>
                        @endcan

                    </div>
                </div>
            @endcanany


            @canany(['view astrologer notification', 'view customer notification'])
                <div class="nav-item dropdown">
                    <a href="#"
                        class="nav-link dropdown-toggle {{ in_array(Request::segment(2), ['send-notification', 'send-notification-customer']) ? 'active' : '' }}"
                        data-bs-toggle="dropdown"><i class="fa-regular fa-clipboard me-2"></i>Notification</a>
                    <div class="dropdown-menu bg-transparent border-0"
                        @if (in_array(Request::segment(2), ['send-notification', 'send-notification-customer'])) style="display: block;" @endif>

                        @can('view astrologer notification')
                            <a href="{{ route('admin.send-notification') }}"
                                class="dropdown-item {{ Request::segment(2) == 'send-notification' ? 'text-primary' : '' }}">
                                <i class="fa-solid fa-bell me-2"></i>Astrologer Notification
                            </a>
                        @endcan

                        @can('view customer notification')
                            <a href="{{ route('admin.send-notification-customer') }}"
                                class="dropdown-item {{ Request::segment(2) == 'send-notification-customer' ? 'text-primary' : '' }}">
                                <i class="fa-solid fa-bell me-2"></i>Customer Notification
                            </a>
                        @endcan

                    </div>
                </div>
            @endcanany
        </div>
    </nav>
</div>
