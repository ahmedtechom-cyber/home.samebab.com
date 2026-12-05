@extends('layouts.admin.app')

@section('title', translate('Edit shift'))

@section('content')
    <div class="content container-fluid">
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    <img src="{{ asset('public/assets/admin/img/outline/delivery-man.svg') }}" class="w--26" alt="">
                </span>
                <span>{{ translate('Edit shift') }}</span>
            </h1>
        </div>
        <div class="card">
            <div class="card-body">
                <form action="{{ route('admin.users.delivery-man.shift.update', [$shift->id]) }}" method="post">
                    @csrf
                    @include('admin-views.delivery-man.shift._form')
                    <div class="btn--container justify-content-end mt-3">
                        <a href="{{ route('admin.users.delivery-man.shift.index') }}" class="btn btn--reset">{{ translate('messages.cancel') }}</a>
                        <button type="submit" class="btn btn--primary">{{ translate('messages.update') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
