@extends('layouts.admin.master')
@section('content')
    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-12 col-6">
                <div class="bg-light rounded h-100 p-4">
                    <h6 class="mb-4">Astrologer Form</h6>
                    <div class="card-body">
                        <div class="example">
                            <form action="{{ route('admin.astrologer.edit', ['id' => base64_encode($user->id)]) }}"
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
                                                    value="{{ $user->astrologer != null ? $user->astrologer->dob : '' }}" />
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
                                                    {{ $user->astrologer != null && $user->astrologer->gender == 'Male' ? 'checked="true"' : '' }}>
                                                <label class="form-check-label" for="gender1">Male</label>
                                            </div>
                                            <div class="col-sm-4 form-check">
                                                <input class="form-check-input" type="radio" name="gender" id="gender2"
                                                    value="Female"
                                                    {{ $user->astrologer != null && $user->astrologer->gender == 'Female' ? 'checked="true"' : '' }}>
                                                <label class="form-check-label" for="gender2">Female</label>
                                            </div>
                                            <div class="col-sm-4 form-check">
                                                <input class="form-check-input" type="radio" name="gender" id="gender3"
                                                    value="Other"
                                                    {{ $user->astrologer != null && $user->astrologer->gender == 'Other' ? 'checked="true"' : '' }}>
                                                <label class="form-check-label" for="gender3">Other</label>
                                            </div>
                                        </div>
                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                            id="error-gender"></p>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="row">
                                            <label class=" col-form-label">Marital Status :</label>
                                            <div class="col-sm-4 form-check">
                                                <input class="form-check-input" type="radio" name="marital" id="marital1"
                                                    {{ $user->astrologer != null && $user->astrologer->marital == 'Single' ? 'checked="checked"' : '' }}
                                                    value="Single">
                                                <label class="form-check-label" for="inlineRadio1">Single</label>
                                            </div>
                                            <div class="col-sm-4 form-check">
                                                <input class="form-check-input" type="radio" name="marital"
                                                    id="marital2"
                                                    {{ $user->astrologer != null && $user->astrologer->marital == 'Married' ? 'checked="checked"' : '' }}
                                                    value="Married">
                                                <label class="form-check-label" for="inlineRadio2">Married</label>
                                            </div>
                                            <div class="col-sm-4 form-check">
                                                <input class="form-check-input" type="radio" name="marital"
                                                    {{ $user->astrologer != null && $user->astrologer->marital == 'Other' ? 'checked="checked"' : '' }}
                                                    id="marital3" value="Other">
                                                <label class="form-check-label" for="inlineRadio3">Other</label>
                                            </div>
                                        </div>
                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                            id="error-marital"></p>
                                    </div>



                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Country :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="country"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->country : '' }}"
                                                    name="country" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-country"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class="col-form-label">State :</label>
                                            <div class="col-sm-12">
                                                <select class="form-control state_id" id="state_id" name="state_id">
                                                    <option value="">Select state</option>
                                                    @if (isset($state1))
                                                        @foreach ($state1 as $state)
                                                            <option value="{{ $state->name }}"
                                                                data-id="{{ $state->id }}"
                                                                {{ $user->astrologer != null && $user->astrologer->state_id == $state->name ? 'selected' : '' }}>
                                                                {{ $state->name }}
                                                            </option>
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
                                                    @if (count($city1) > 0)
                                                        <option value="">Select City</option>
                                                        @foreach ($city1 as $ct)
                                                            <option value="{{ $ct->city_name }}"
                                                                {{ $user->astrologer && $user->astrologer->city_id == $ct->city_name ? 'selected' : '' }}>
                                                                {{ $ct->city_name }}
                                                            </option>
                                                        @endforeach
                                                    @endif
                                                </select>


                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-city_id"></p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Address :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="address"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->address : '' }}"
                                                    name="address" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-address"></p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Pincode :</label>
                                            <div class="col-sm-12">
                                                <input type="number" class="form-control" id="pincode"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->pincode : '' }}"
                                                    name="pincode" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-pincode"></p>
                                            </div>
                                        </div>
                                    </div>
                                    @php
                                        $values =
                                            $user->astrologer != null
                                                ? explode(',', $user->astrologer->primary_skill_id)
                                                : '';
                                    @endphp
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Primary Skill :</label>
                                            <div class="col-sm-12">
                                                <select class="form-control select2 primaryskill" id="primary_skill_id"
                                                    name="primary_skill_id[]" multiple>
                                                    <option value="">Select Primary Skill</option>
                                                    @if (count($primaryskill1) > 0)
                                                        @foreach ($primaryskill1 as $ps)
                                                            <option value="{{ $ps->id }}"
                                                                {{ in_array($ps->id, $values) ? 'selected' : '' }}>
                                                                {{ $ps->skill }}
                                                            </option>
                                                        @endforeach
                                                    @endif
                                                </select>
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-primary_skill_id"></p>
                                            </div>
                                        </div>
                                    </div>
                                    @php
                                        $value1 =
                                            $user->astrologer != null
                                                ? explode(',', $user->astrologer->all_skill_id)
                                                : '';
                                    @endphp
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">All Skill :</label>
                                            <div class="col-sm-12">
                                                <select class="form-control select2 allskill" id="all_skill_id"
                                                    name="all_skill_id[]" multiple>
                                                    <option value="">Select All Skill</option>
                                                    @if (count($skill1) > 0)
                                                        @foreach ($skill1 as $as)
                                                            <option value="{{ $as->id }}"
                                                                {{ in_array($as->id, $value1) ? 'selected' : '' }}>
                                                                {{ $as->skill }}
                                                            </option>
                                                        @endforeach
                                                    @endif
                                                </select>
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-all_skill_id"></p>
                                            </div>
                                        </div>
                                    </div>
                                    @php
                                        $value2 =
                                            $user->astrologer != null
                                                ? explode(',', $user->astrologer->language_id)
                                                : '';
                                    @endphp
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">language :</label>
                                            <div class="col-sm-12">
                                                <select class="form-control select2 language" id="language_id"
                                                    name="language_id[]" multiple>
                                                    <option value="">Select language</option>
                                                    @if (count($language1) > 0)
                                                        @foreach ($language1 as $lang)
                                                            <option value="{{ $lang->id }}"
                                                                {{ in_array($lang->id, $value2) ? 'selected' : '' }}>
                                                                {{ $lang->language }}
                                                            </option>
                                                        @endforeach
                                                    @endif
                                                </select>
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-language_id"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Experience in years :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="experience_year"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->experience_year : '' }}"
                                                    name="experience_year" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-experience_year"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">How many hours you can contribute daily?
                                                :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="hours"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->hours : '' }}"
                                                    name="hours" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-hours"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Where did you hear abouts Jyotish Rahsaya?
                                                :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="hear_astrotalk"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->hear_astrotalk : '' }}"
                                                    name="hear_astrotalk" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-hear_astrotalk"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="row">

                                            <label class=" col-form-label">Are you working on any other online platform?
                                                :</label>
                                            <div class="col-sm-4 form-check ">
                                                <input class="form-check-input" type="radio" name="working_platform"
                                                    {{ $user->astrologer != null && $user->astrologer->working_platform == '1' ? 'checked="checked"' : '' }}
                                                    id="working_platform1" value="1">
                                                <label class="form-check-label" for="inlineRadio1">Yes</label>
                                            </div>
                                            <div class="col-sm-4 form-check ">
                                                <input class="form-check-input" type="radio" name="working_platform"
                                                    {{ $user->astrologer != null && $user->astrologer->working_platform == '0' ? 'checked="checked"' : '' }}
                                                    id="working_platform2" value="0">
                                                <label class="form-check-label" for="inlineRadio2">No</label>
                                            </div>

                                        </div>
                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                            id="error-working_platform"></p>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Why do you think we Should onboard you?
                                                :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="onboard"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->onboard : '' }}"
                                                    name="onboard" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-onboard"></p>
                                            </div>
                                        </div>
                                    </div>
                                    @php
                                        $value3 =
                                            $user->astrologer != null
                                                ? explode(',', $user->astrologer->source_income_id)
                                                : '';
                                    @endphp
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Main Source of income (other than astrology)?
                                                :</label>
                                            <div class="col-sm-12">
                                                <select class="form-control select2 sourceincome" id="source_income_id"
                                                    name="source_income_id[]" multiple>
                                                    <option value="">Select Source of income</option>
                                                    @if (count($income1) > 0)
                                                        @foreach ($income1 as $sn)
                                                            <option value="{{ $sn->id }}"
                                                                {{ in_array($sn->id, $value3) ? 'selected' : '' }}>
                                                                {{ $sn->source_income }}
                                                            </option>
                                                        @endforeach
                                                    @endif
                                                </select>
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-source_income_id"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Select your Highest qualification :</label>
                                            <div class="col-sm-12">
                                                <select class="form-control qualification" id="qualification_id"
                                                    name="qualification_id">
                                                    <option value="">Select Qualification</option>
                                                    @if (count($qualification1) > 0)
                                                        @foreach ($qualification1 as $q)
                                                            <option value="{{ $q->id }}"
                                                                {{ $user->astrologer != null && $user->astrologer->qualification_id == $q->id ? 'selected' : '' }}>
                                                                {{ $q->qualification }}
                                                            </option>
                                                        @endforeach
                                                    @endif
                                                </select>
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-qualification_id"></p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">From Where did you learn Astrology? :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="learn_astrology"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->learn_astrology : '' }}"
                                                    name="learn_astrology" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-learn_astrology"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Instagram profile link :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="instagram_link"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->instagram_link : '' }}"
                                                    name="instagram_link" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-instagram_link"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Facebook profile link :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="facebook_link"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->facebook_link : '' }}"
                                                    name="facebook_link" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-facebook_link"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Linkedin profile link :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="linkedin_link"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->linkedin_link : '' }}"
                                                    name="linkedin_link" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-linkedin_link"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Youtube profile link :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="youtube_link"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->youtube_link : '' }}"
                                                    name="youtube_link" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-youtube_link"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Website profile link :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="website_link"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->website_link : '' }}"
                                                    name="website_link" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-website_link"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="row">
                                            <label class=" col-form-label">Did anybody refer you to you Jyotish Rahsaya
                                                :</label>
                                            <div class="col-sm-4  form-check ">
                                                <input class="form-check-input" type="radio" name="refer_jyotish"
                                                    {{ $user->astrologer != null && $user->astrologer->refer_jyotish == '1' ? 'checked="checked"' : '' }}
                                                    id="refer_jyotish1" value="1">
                                                <label class="form-check-label" for="inlineRadio1">Yes</label>
                                            </div>
                                            <div class="col-sm-4  form-check ">
                                                <input class="form-check-input" type="radio" name="refer_jyotish"
                                                    {{ $user->astrologer != null && $user->astrologer->refer_jyotish == '0' ? 'checked="checked"' : '' }}
                                                    id="refer_jyotish2" value="0">
                                                <label class="form-check-label" for="inlineRadio2">No</label>
                                            </div>
                                        </div>
                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                            id="error-refer_jyotish"></p>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Minimum earning expectation :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="minimum_earning"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->minimum_earning : '' }}"
                                                    name="minimum_earning" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-minimum_earning"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group">
                                            <label for="formFile" class="form-label"> Image</label>
                                            <input class="form-control" name="image" type="file" id="image"
                                                accept="image/*">
                                            @if ($user->astrologer != null ? $user->avatar : '')
                                                <img class="mt-2" src="{{ $user->avatar }}" width="100px"
                                                    height="70px" alt="img">
                                            @endif
                                            <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                id="error-image"></p>
                                        </div>
                                    </div>
                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Bio:</label>
                                            <div class="col-sm-12">
                                                <textarea type="text" class="form-control" id="bio" name="bio"> {{ $user->astrologer != null ? $user->astrologer->bio : '' }} </textarea>

                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-bio"></p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-6 mt-3">
                                        {{-- <div class="row"> --}}
                                        <label class="col-form-label">No of foregin countries you lived/travelled to?
                                            :</label>
                                        <div class=" form-check ">
                                            <input class="form-check-input" type="radio" name="travel_countries"
                                                {{ $user->astrologer != null && $user->astrologer->travel_countries == '0' ? 'checked="checked"' : '' }}
                                                id="travel_countries" value="0">
                                            <label class="form-check-label" for="inlineRadio1">0</label>
                                        </div>
                                        <div class=" form-check ">
                                            <input class="form-check-input" type="radio" name="travel_countries"
                                                {{ $user->astrologer != null && $user->astrologer->travel_countries == '1-2' ? 'checked="checked"' : '' }}
                                                id="travel_countries1" value="1-2">
                                            <label class="form-check-label" for="inlineRadio2">1-2</label>
                                        </div>
                                        <div class=" form-check ">
                                            <input class="form-check-input" type="radio" name="travel_countries"
                                                {{ $user->astrologer != null && $user->astrologer->travel_countries == '3-5' ? 'checked="checked"' : '' }}
                                                id="travel_countries2" value="3-5">
                                            <label class="form-check-label" for="inlineRadio2">3-5</label>
                                        </div>
                                        <div class=" form-check ">
                                            <input class="form-check-input" type="radio" name="travel_countries"
                                                {{ $user->astrologer != null && $user->astrologer->travel_countries == '6+' ? 'checked="checked"' : '' }}
                                                id="travel_countries3" value="6+">
                                            <label class="form-check-label" for="inlineRadio2">6+</label>
                                        </div>
                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                            id="error-travel_countries"></p>

                                        {{-- </div> --}}
                                    </div>

                                    <div class="col-6 mt-3">
                                        {{-- <div class="row"> --}}
                                        <label class=" col-form-label">Are you currently working a full time job? :</label>
                                        <div class=" form-check">
                                            <input class="form-check-input" type="radio"
                                                name="currently_working_stauts" id="currently_working_stauts1"
                                                {{ $user->astrologer != null && $user->astrologer->currently_working_stauts == 'Yes, I am working somewhere already as a full-timer' ? 'checked="checked"' : '' }}
                                                value="Yes, I am working somewhere already as a full-timer">
                                            <label class="form-check-label" for="inlineRadio1">Yes, I am working somewhere
                                                already as a full-timer</label>
                                        </div>
                                        <div class=" form-check ">
                                            <input class="form-check-input" type="radio"
                                                name="currently_working_stauts" id="currently_working_stauts2"
                                                {{ $user->astrologer != null && $user->astrologer->currently_working_stauts == 'No, I am not working anywhere else' ? 'checked="checked"' : '' }}
                                                value="No, I am not working anywhere else">
                                            <label class="form-check-label" for="inlineRadio2">No, I am not working
                                                anywhere else</label>
                                        </div>
                                        <div class=" form-check ">
                                            <input class="form-check-input" type="radio"
                                                name="currently_working_stauts" id="currently_working_stauts3"
                                                {{ $user->astrologer != null && $user->astrologer->currently_working_stauts == 'No, I am working as a part-time or freelancer' ? 'checked="checked"' : '' }}
                                                value="No, I am working as a part-time or freelancer">
                                            <label class="form-check-label" for="inlineRadio2">No, I am working as a
                                                part-time or freelancer</label>
                                        </div>
                                        <div class="form-check ">
                                            <input class="form-check-input" type="radio"
                                                name="currently_working_stauts" id="currently_working_stauts4"
                                                {{ $user->astrologer != null && $user->astrologer->currently_working_stauts == 'I own a business' ? 'checked="checked"' : '' }}
                                                value="I own a business">
                                            <label class="form-check-label" for="inlineRadio2">I own a business</label>
                                        </div>
                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                            id="error-currently_working_stauts"></p>
                                        {{-- </div> --}}
                                    </div>

                                    <div class="col-6 mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">What was the biggest challenge you faced
                                                :</label>
                                            <div class="col-sm-12">
                                                <textarea type="text" class="form-control" id="challenges" name="challenges">  {{ $user->astrologer != null ? $user->astrologer->challenges : '' }}</textarea>
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-challenges"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6  mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Display Name:</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="display_name"
                                                    name="display_name"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->display_name : '' }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-display_name"></p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- <div class="col-4  mt-3">
                                            <div class="form-group row">
                                                <label class=" col-form-label">Price:</label>
                                                <div class="col-sm-12">
                                                    <input type="text" class="form-control" id="price" name="price"  value="{{ $user->astrologer != null ? $user->astrologer->price : '' }}"/>
                                                    <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                        id="error-price"></p>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-4  mt-3">
                                            <div class="form-group row">
                                                <label class=" col-form-label">Discount Price :</label>
                                                <div class="col-sm-12">
                                                    <input type="text" class="form-control" id="discount_price" name="discount_price" value="{{ $user->astrologer != null ? $user->astrologer->discount_price : '' }}" />
                                                    <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                        id="error-discount_price"></p>
                                                </div>
                                            </div>
                                        </div> -->

                                    <div class="col-4 mt-3">
                                        <div class="row">
                                            <label class=" col-form-label">Free Chat:</label>
                                            <div class="col-sm-4 form-check">
                                                <input class="form-check-input" type="checkbox" name="free_chat"
                                                    id="free_chat" value="1"
                                                    @if ($user->astrologer->free_chat == 1) checked @endif>
                                                <label class="form-check-label" for="checkbox">Free</label>
                                            </div>

                                        </div>
                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                            id="error-free_chat"></p>
                                    </div>





                                    <div class="col-4  mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">Chat Price:</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="chat_price"
                                                    name="chat_price"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->chat_price : '' }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-chat_price"></p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-4  mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label"> Chat Discount Price :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="chat_discount_price"
                                                    name="chat_discount_price"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->chat_discount_price : '' }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-chat_discount_price"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-4 mt-3">
                                        <div class="row">
                                            <label class=" col-form-label">Status Chat:</label>
                                            <div class="col-sm-4 form-check">
                                                <input class="form-check-input" type="checkbox" name="status_chat"
                                                    id="status_chat" value="1"
                                                    @if ($user->astrologer->status_chat == 1) checked @endif>
                                                <label class="form-check-label" for="checkbox"></label>
                                            </div>

                                        </div>
                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                            id="error-status_chat"></p>
                                    </div>


                                    <div class="col-4  mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">call Price:</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="call_price"
                                                    name="call_price"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->call_price : '' }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-call_price"></p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-4  mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label"> call Discount Price :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="call_discount_price"
                                                    name="call_discount_price"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->call_discount_price : '' }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-call_discount_price"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-4 mt-3">
                                        <div class="row">
                                            <label class=" col-form-label">Status call:</label>
                                            <div class="col-sm-4 form-check">
                                                <input class="form-check-input" type="checkbox" name="status_call"
                                                    id="status_call" value="1"
                                                    @if ($user->astrologer->status_call == 1) checked @endif>
                                                <label class="form-check-label" for="checkbox"></label>
                                            </div>

                                        </div>
                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                            id="error-status_call"></p>
                                    </div>


                                    <div class="col-4  mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label">video Price:</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="video_price"
                                                    name="video_price"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->video_price : '' }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-video_price"></p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-4  mt-3">
                                        <div class="form-group row">
                                            <label class=" col-form-label"> video Discount Price :</label>
                                            <div class="col-sm-12">
                                                <input type="text" class="form-control" id="video_discount_price"
                                                    name="video_discount_price"
                                                    value="{{ $user->astrologer != null ? $user->astrologer->video_discount_price : '' }}" />
                                                <p style="margin-bottom: 2px;" class="text-danger error_container"
                                                    id="error-video_discount_price"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-4 mt-3">
                                        <div class="row">
                                            <label class=" col-form-label">Status video:</label>
                                            <div class="col-sm-4 form-check">
                                                <input class="form-check-input" type="checkbox" name="status_video"
                                                    id="status_video" value="1"
                                                    @if ($user->astrologer->status_video == 1) checked @endif>
                                                <label class="form-check-label" for="checkbox"></label>
                                            </div>

                                        </div>
                                        <p style="margin-bottom: 2px;" class="text-danger error_container"
                                            id="error-status_video"></p>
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

    <script>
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
                            toastr.success("Astrologer Updated Successfully");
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
                                    "/admin/astrologer";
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
