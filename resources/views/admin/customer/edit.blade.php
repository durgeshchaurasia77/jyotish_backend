@extends('layouts.admin.master')
@section('content')
    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-12 col-6">
                <div class="bg-light rounded h-100 p-4">
                    <h6 class="mb-4">Customer</h6>
                    <div class="card-body">
                        <div class="example">
                            <form action="{{ route('admin.customer.edit', ['id' => base64_encode($user->id)]) }}"
                                method="POST" id="editFrm" enctype="multipart/form-data">
                                @csrf
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Name :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="name" name="name"
                                                    value="{{ $user->name }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-name"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Email :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="email" name="email"
                                                    value="{{ $user->email }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-email"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Mobile :</label>
                                            <div class="col-sm-12">
                                                <input type="number" class="form-control" id="mobile" name="mobile"
                                                    value="{{ $user->mobile }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-mobile"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6  mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">DOB :</label>
                                            <div class="col-sm-12">
                                                <input type="date" class="form-control" id="dob" name="dob"
                                                    value="{{ $user->customer != null ? $user->customer->dob : '' }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-dob"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="row">
                                            <label class="col-form-label">Gender :</label>
                                            <div class="col-sm-4 form-check">
                                                <input class="form-check-input" type="radio" name="gender" id="gender1"
                                                    value="Male"
                                                    {{ $user->customer != null && $user->customer->gender == 'Male' ? 'checked="true"' : '' }}>
                                                <label class="form-check-label" for="gender1">Male</label>
                                            </div>
                                            <div class="col-sm-4 form-check">
                                                <input class="form-check-input" type="radio" name="gender" id="gender2"
                                                    value="Female"
                                                    {{ $user->customer != null && $user->customer->gender == 'Female' ? 'checked="true"' : '' }}>
                                                <label class="form-check-label" for="gender2">Female</label>
                                            </div>
                                            <div class="col-sm-4 form-check">
                                                <input class="form-check-input" type="radio" name="gender" id="gender3"
                                                    value="Other"
                                                    {{ $user->customer != null && $user->customer->gender == 'Other' ? 'checked="true"' : '' }}>
                                                <label class="form-check-label" for="gender3">Other</label>
                                            </div>
                                        </div>
                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                            id="error-gender"></p>
                                    </div>
                                    <div class="col-6  mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Time of Birth :</label>
                                            <div class="col-sm-12">
                                                <input type="time" class="form-control" id="dob_time" name="dob_time"
                                                    value="{{ $user->customer != null ? $user->customer->dob_time : '' }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-dob_time"></p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-6  mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Place of Birth :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="dob_place"
                                                    name="dob_place"
                                                    value="{{ $user->customer != null ? $user->customer->dob_place : '' }}" />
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
                                            @if ($user != null ? $user->avatar : '')
                                                <img class="mt-2"
                                                    src="{{ asset('uploads/customer/' . $user->avatar) }}" width="100px"
                                                    height="70px" alt="img">
                                            @endif
                                            <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                id="error-image"></p>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label"> Current Address :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="current_address"
                                                    placeholder="Enter Flat, House no, Buliding, Apartment"
                                                    value="{{ $user->customer != null ? $user->customer->current_address : '' }}"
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
                                                    value="{{ $user->customer != null ? $user->customer->address : '' }}"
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
                                                    value="{{ $user->customer != null ? $user->customer->pincode : '' }}"
                                                    name="pincode" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-pincode"></p>
                                            </div>
                                        </div>
                                    </div>

                                </div>

                                <div class="col-lg-12 text-center mt-2">
                                    <button type="submit" class="btn btn-success submit mr-2">Update</button>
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
            $(document).on('submit', 'form#editFrm', function(event) {
                event.preventDefault();
                //clearing the error msg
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
                            $('.submit').html('Update');
                        }, 2000);
                        //console.log(response);
                        if (response.success == true) {

                            //notify
                            toastr.success("Customer Updated Successfully");
                            // Swal.fire({
                            // position: 'top-end',
                            // icon: 'success',
                            // title: 'User Updated Successfully',
                            // showConfirmButton: false,
                            // timer: 1500
                            // })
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


        });
    </script>
@endpush
