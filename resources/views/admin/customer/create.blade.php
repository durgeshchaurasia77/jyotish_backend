@extends('layouts.admin.master')
@section('content')
    <style>
        .form-check {
            padding-left: 50px !important;
        }

        .form-check .form-check-label {
            margin-left: 0.75rem !important;
        }

        span.select2.select2-container.select2-container--default {
            width: 100% !important;
        }

        .select2-container--default.select2-container--focus .select2-selection--multiple {
            overflow: auto;
        }

        .flex-design {
            display: flex;
            justify-content: space-between;
        }
    </style>
    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-12 col-6">
                <div class="bg-light rounded h-100 p-4">
                    <h6 class="mb-4">Customer Form</h6>
                    <div class="card-body">
                        <div class="example">
                            <form action="{{ route('admin.customer.create') }}" method="POST" id="createFrm"
                                enctype="multipart/form-data">
                                @csrf
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Name :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="name" name="name" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-name"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Email :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="email" name="email" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-email"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Mobile :</label>
                                            <div class="col-sm-12">
                                                <input type="number" class="form-control" id="mobile" name="mobile" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-mobile"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6  mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">DOB :</label>
                                            <div class="col-sm-12">
                                                <input type="date" class="form-control" id="dob" name="dob" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-dob"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="row">
                                            <label class="col-form-label">Gender :</label>
                                            <div class="col-sm-4 form-check ">
                                                <input class="form-check-input" type="radio" name="gender" id="gender1"
                                                    value="Male">
                                                <label class="form-check-label" for="inlineRadio1">Male</label>
                                            </div>
                                            <div class=" col-sm-4 form-check ">
                                                <input class="form-check-input" type="radio" name="gender" id="gender2"
                                                    value="Female">
                                                <label class="form-check-label" for="inlineRadio2">Female</label>
                                            </div>
                                            <div class="col-sm-4 form-check ">
                                                <input class="form-check-input" type="radio" name="gender" id="gender3"
                                                    value="Other">
                                                <label class="form-check-label" for="inlineRadio3">Other</label>
                                            </div>
                                        </div>
                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                            id="error-gender"></p>
                                    </div>

                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Time of Birth :</label>
                                            <div class="col-sm-12">
                                                <input type="time" class="form-control" id="dob_time" name="dob_time" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-dob_time"></p>
                                            </div>
                                        </div>
                                    </div>


                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Place of Birth :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="dob_place"
                                                    name="dob_place" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-dob_place"></p>
                                                <div id="autocomplete-container1"></div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group">
                                            <label for="formFile" class="form-label"> Image</label>
                                            <input class="form-control" name="image" type="file" id="image"
                                                accept="image/*">
                                            <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                id="error-image"></p>
                                        </div>
                                    </div>
                                    {{-- <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class="col-form-label">State :</label>
                                            <div class="col-sm-12">
                                                <select class="form-control state_id" id="state_id" name="state_id">
                                                    <option value="">Select state</option>
                                                    @if (count($state1) > 0)
                                                        @foreach ($state1 as $state)
                                                            <option value="{{ $state->name }}"
                                                                data-id="{{ $state->id }}">{{ $state->name }}</option>
                                                        @endforeach
                                                    @endif
                                                </select>
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-state_id"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3" id="s_n">
                                        <div class="form-group row">
                                            <label class="col-form-label">City :</label>
                                            <div class="col-sm-12">
                                                <select class="form-control city" id="city_id" name="city_id">
                                                    <option value="">Select City</option>
                                                </select>
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-city_id"></p>
                                            </div>
                                        </div>
                                    </div> --}}


                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label"> Current Address :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="current_address"
                                                    placeholder="Enter Flat, House no, Buliding, Apartment"
                                                    name="current_address" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-current_address"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">City, State, Country :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="address"
                                                    name="address" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-address"></p>
                                                <div id="autocomplete-container"></div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Pincode :</label>
                                            <div class="col-sm-12">
                                                <input type="number" class="form-control" id="pincode"
                                                    name="pincode" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-pincode"></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12 text-center mt-2">
                                    <button type="submit" class="btn btn-success submit mr-2">Submit</button>
                                </div>

                            </form>
                        </div>
                    </div>
                </div>
            </div>


        </div>
    </div>
@endsection
@push('script')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script
        src="https://maps.googleapis.com/maps/api/js?key=AIzaSyB4Bec1p6cCz6VvI3oRvWAyh0VBI9FOmw4&libraries=places&callback=initAutocomplete"
        async defer></script>

    <script>
        function initAutocomplete() {
            const locationInput = document.getElementById('address');
            const locationInput1 = document.getElementById('dob_place');

            const options = {
                types: ['(cities)'],
                componentRestrictions: {
                    country: 'in'
                } // Adjust 'in' to the appropriate country code if needed
            };

            const autocomplete = new google.maps.places.Autocomplete(locationInput, options);
            const autocomplete1 = new google.maps.places.Autocomplete(locationInput1, options);

            autocomplete.addListener('place_changed', function() {
                const place = autocomplete.getPlace();

                // Fetch city, state, and country
                let city = '';
                let state = '';
                let country = '';

                for (var i = 0; i < place.address_components.length; i++) {
                    if (place.address_components[i].types[0] == 'locality') {
                        city = place.address_components[i].long_name;
                    }

                    if (place.address_components[i].types[0] == 'administrative_area_level_1') {
                        state = place.address_components[i].long_name;
                    }

                    if (place.address_components[i].types[0] == 'country') {
                        country = place.address_components[i].long_name;
                    }
                }

                // Set city, state, and country values
                document.getElementById('city').value = city;
                document.getElementById('state').value = state;
                document.getElementById('country').value = country;
            });

            autocomplete1.addListener('place_changed', function() {
                const place = autocomplete1.getPlace();
                locationInput1.value = place.formatted_address;
            });
        }


        $(document).ready(function() {
            $(document).on('submit', 'form#createFrm', function(event) {
                event.preventDefault();
                $('p.error_container').html("");
                var form = $(this);
                var data = new FormData($(this)[0]);
                var url = form.attr("action");
                var loadingText = '<i class="fa fa-circle-o-notch fa-spin"></i> loading...';
                $('.submit').attr('disabled', true);
                $('.form-control').attr('readonly', true);
                $('.form-control').addClass('disabled-link');
                $('.error-control').addClass('disabled-link');
                if ($('.submit').html() !== loadingText) {
                    $('.submit').html(loadingText);
                }
                $.ajax({
                    type: form.attr('method'),
                    url: url,
                    data: data,
                    cache: false,
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        window.setTimeout(function() {
                            $('.submit').attr('disabled', false);
                            $('.form-control').attr('readonly', false);
                            $('.form-control').removeClass('disabled-link');
                            $('.error-control').removeClass('disabled-link');
                            $('.submit').html('Submit');
                        }, 2000);
                        //console.log(response);
                        if (response.success == true) {

                            //notify
                            toastr.success("Customer Created Successfully");
                            // redirect to google after 5 seconds
                            window.setTimeout(function() {
                                window.location = "{{ url('/') }}" +
                                    "/admin/customer";
                            }, 2000);

                        }
                        //show the form validates error
                        if (response.success == false) {
                            for (control in response.errors) {
                                var error_text = control.replace('.', "_");
                                $('#error-' + error_text).html(response.errors[control]);
                                // $('#error-'+error_text).html(response.errors[error_text][0]);
                                // console.log('#error-'+error_text);
                            }
                            // console.log(response.errors);
                        }
                    },
                    error: function(response) {
                        // alert("Error: " + errorThrown);
                        console.log(response);
                    }
                });
                event.stopImmediatePropagation();
                return false;
            });

            $(document).on('change', '.state_id', function() {
                var stateId = $('option:selected', this).attr('data-id');
                // alert(stateId);
                $.ajax({
                    type: "GET",
                    url: "{{ route('admin.astrologer.city-list') }}",
                    data: {
                        'state_id': stateId,
                        "_token": "{{ csrf_token() }}"
                    },
                    success: function(data) {
                        if (data.success == true) {
                            $("#city_id").html('<option value="">Select City</option>');
                            $.each(data.value, function(key, value) {
                                $("#city_id").append('<option data-id="' + value.id +
                                    '" value="' + value.city_name + '">' + value
                                    .city_name + '</option>');
                            });
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error(xhr.responseText);
                    }
                });
            });
            $(function() {
                $(".language").select2({
                    multiple: true,
                    placeholder: 'Select',

                });
            });
            $(function() {
                $(".allskill").select2({
                    multiple: true,
                    placeholder: 'Select',

                });
            });
            $(function() {
                $(".primaryskill").select2({
                    multiple: true,
                    placeholder: 'Select',

                });
            });
            $(function() {
                $(".sourceincome").select2({
                    multiple: true,
                    placeholder: 'Select',

                });
            });

        });
    </script>
@endpush
