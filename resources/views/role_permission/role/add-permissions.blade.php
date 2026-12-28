@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body" id="card">

                    <a href="/roles" class="btn click-primary my-2">
                        <img src="{{ asset('icon/arrow-left.svg') }}"
                            class="img-responsive" width="20px">
                        Back
                    </a>

                    <h5 class="card-title text-center mb-3">
                        Role yang Diijinkan untuk {{ $data->name }}
                    </h5>

                    <form method="POST"
                        action="{{ route('givePermissionToRole', $data->id) }}">

                        @csrf
                        @method('PUT')

                        <div class="row mb-3 align-items-start">

                            @foreach ($groupedPermissions as $key => $permissions)

                                @if (!(auth()->user()->jabatan == 'Programmer' && $key == 'Duper'))

                                    <div class="col-12 col-md-6 col-lg-4">
                                        <div class="cardLive">

                                            <div class="toolsie">
                                                <div class="circles">
                                                    <span class="red box"></span>
                                                </div>

                                                <div class="circles">
                                                    <span class="yellow box"></span>
                                                </div>

                                                <div class="circles">
                                                    <span class="green box"></span>
                                                </div>
                                            </div>

                                            <div class="card__content">

                                                <h4>{{ $key }}</h4>

                                                @foreach ($permissions as $item)

                                                    <label
                                                        for="permission_{{ $item->id }}"
                                                        class="cl-checkbox">

                                                        <input
                                                            type="checkbox"
                                                            name="permissions[]"
                                                            id="permission_{{ $item->id }}"
                                                            value="{{ $item->name }}"
                                                            {{ in_array($item->id, $rolePermissions) ? 'checked' : '' }}
                                                        />

                                                        <span>{{ $item->name }}</span>

                                                    </label>

                                                @endforeach

                                            </div>

                                        </div>
                                    </div>

                                @endif

                            @endforeach

                        </div>

                        <div class="row mb-4">
                            <div class="col-12 text-center">
                                <button type="submit" class="btn click-primary">
                                    {{ __('Simpan') }}
                                </button>
                            </div>
                        </div>

                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Permission Card */
    .cardLive {
        width: 100%;
        height: auto;
        margin: 10px auto;
        background-color: #011522;
        border-radius: 8px;
        color: white;
        overflow: hidden;
    }

    .card__content {
        padding: 5px 15px 15px;
    }

    .card__content h4 {
        margin-bottom: 15px;
        text-transform: uppercase;
        overflow-wrap: anywhere;
    }

    /* Card Decoration */
    .toolsie {
        display: flex;
        align-items: center;
        padding: 9px;
    }

    .circles {
        display: flex;
        align-items: center;
        padding: 0 4px;
    }

    .box {
        display: inline-block;
        width: 10px;
        height: 10px;
        border-radius: 50%;
    }

    .red {
        background-color: #ff605c;
    }

    .yellow {
        background-color: #ffbd44;
    }

    .green {
        background-color: #00ca4e;
    }

    /* Permission Checkbox */
    .cl-checkbox {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-bottom: 8px;
        cursor: pointer;
    }

    .cl-checkbox input {
        width: 18px;
        height: 18px;
        margin-top: 3px;
        flex-shrink: 0;
        accent-color: #018786;
        cursor: pointer;
    }

    .cl-checkbox span {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .cl-checkbox input:disabled {
        cursor: not-allowed;
    }

    .cl-checkbox input:disabled + span {
        opacity: 0.5;
        cursor: not-allowed;
    }

    /* Responsive */
    @media (max-width: 768px) {
        #card .btn {
            width: 100%;
        }
    }
</style>
@endsection