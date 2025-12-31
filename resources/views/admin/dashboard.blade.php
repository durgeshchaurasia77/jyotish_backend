@extends('layouts.admin.master')
@section('content')
    @if (session('success'))
        <div style="color: green;">
            {{ session('success') }}
        </div>
    @endif
    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-sm-6 col-xl-3">
                <div class="bg-light rounded d-flex align-items-center justify-content-between p-4">
                    <i class="fa fa-chart-line fa-3x text-primary"></i>
                    <div class="ms-3">
                        <p class="mb-2">Total User</p>
                        <h6 class="mb-0">{{ $users }}</h6>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="bg-light rounded d-flex align-items-center justify-content-between p-4">
                    <i class="fa fa-chart-bar fa-3x text-primary"></i>
                    <div class="ms-3">
                        <p class="mb-2">Total Skill</p>
                        <h6 class="mb-0">{{ $skills }}</h6>
                    </div>
                </div>
            </div>
            <!-- <div class="col-sm-6 col-xl-3">
                                <div class="bg-light rounded d-flex align-items-center justify-content-between p-4">
                                    <i class="fa fa-chart-area fa-3x text-primary"></i>
                                    <div class="ms-3">
                                        <p class="mb-2">Total Language</p>
                                        <h6 class="mb-0">{{ $languages }}</h6>
                                    </div>
                                </div>
                            </div> -->
            <!-- <div class="col-sm-6 col-xl-3">
                                <div class="bg-light rounded d-flex align-items-center justify-content-between p-4">
                                    <i class="fa fa-chart-pie fa-3x text-primary"></i>
                                    <div class="ms-3">
                                        <p class="mb-2">Total State</p>
                                        <h6 class="mb-0">{{ $states }}</h6>
                                    </div>
                                </div>
                            </div> -->
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('admin.call-history') }}" class="text-decoration-none">
                    <div class="bg-light rounded d-flex align-items-center justify-content-between p-4">
                        <i class="fa fa-phone fa-3x text-primary"></i>
                        <div class="ms-3">
                            <p class="mb-2">Total Call</p>
                            <h6 class="mb-0">{{ $call }}</h6>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('admin.chat-history') }}" class="text-decoration-none">
                    <div class="bg-light rounded d-flex align-items-center justify-content-between p-4">
                        <i class="fa fa-message fa-3x text-primary"></i>
                        <div class="ms-3">
                            <p class="mb-2">Total Chat</p>
                            <h6 class="mb-0">{{ $chat }}</h6>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('admin.wallet-history') }}" class="text-decoration-none">
                    <div class="bg-light rounded d-flex align-items-center justify-content-between p-4">
                        <i class="fa-solid fa-wallet fa-3x text-primary"></i>
                        <div class="ms-3">
                            <p class="mb-2">Total Earning</p>
                            <h6 class="mb-0">₹ {{ number_format($total, 2) }}</h6>
                            {{-- <h6 class="mb-0">₹ {{ number_format($total2, 2) }}</h6> --}}
                        </div>
                    </div>
                </a>
            </div>

        </div>
    </div>
@endsection
