@extends('layouts.admin.app')

@section('title', translate('Deliveryman shifts'))

@section('content')
    <div class="content container-fluid">
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    <img src="{{ asset('public/assets/admin/img/outline/delivery-man.svg') }}" class="w--26" alt="">
                </span>
                <span>{{ translate('Deliveryman shifts') }}<span class="badge badge-soft-dark ml-2">{{ $shifts->total() }}</span></span>
            </h1>
            <p class="page-header-desc">{{ translate('A deliveryman with a shift only receives new order requests while the shift is running. Deliverymen without a shift always receive them.') }}</p>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h5 class="card-title mb-0">{{ translate('Add shift') }}</h5></div>
            <div class="card-body">
                <form action="{{ route('admin.users.delivery-man.shift.store') }}" method="post">
                    @csrf
                    @include('admin-views.delivery-man.shift._form')
                    <div class="btn--container justify-content-end mt-3">
                        <button type="submit" class="btn btn--primary">{{ translate('messages.submit') }}</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="table-responsive datatable-custom">
                <table class="table table-borderless table-thead-bordered table-nowrap table-align-middle card-table">
                    <thead class="thead-light">
                        <tr>
                            <th>{{ translate('messages.sl') }}</th>
                            <th>{{ translate('Shift name') }}</th>
                            <th>{{ translate('Time') }}</th>
                            <th>{{ translate('Days') }}</th>
                            <th>{{ translate('Deliverymen') }}</th>
                            <th>{{ translate('Status') }}</th>
                            <th class="text-center">{{ translate('messages.action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php($dayNames = [0 => 'Sun', 1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat'])
                        @foreach ($shifts as $key => $shift)
                            <tr>
                                <td>{{ $key + $shifts->firstItem() }}</td>
                                <td>
                                    {{ $shift->name }}
                                    @if ($shift->isRunningNow())
                                        <span class="badge badge-soft-success ml-1">{{ translate('Running now') }}</span>
                                    @endif
                                </td>
                                <td>{{ substr($shift->start_time, 0, 5) }} - {{ substr($shift->end_time, 0, 5) }}</td>
                                <td>
                                    @if (empty($shift->days))
                                        {{ translate('Every day') }}
                                    @else
                                        {{ collect($shift->days)->map(fn ($d) => translate($dayNames[$d] ?? $d))->implode(', ') }}
                                    @endif
                                </td>
                                <td>{{ $shift->delivery_men_count }}</td>
                                <td>
                                    <a href="{{ route('admin.users.delivery-man.shift.status', [$shift->id, $shift->status ? 0 : 1]) }}"
                                        class="badge {{ $shift->status ? 'badge-soft-success' : 'badge-soft-secondary' }}">
                                        {{ $shift->status ? translate('messages.active') : translate('messages.inactive') }}
                                    </a>
                                </td>
                                <td>
                                    <div class="btn--container justify-content-center">
                                        <a class="btn action-btn action-btn--edit" href="{{ route('admin.users.delivery-man.shift.edit', [$shift->id]) }}" title="{{ translate('Edit') }}"><i class="tio-edit"></i></a>
                                        <a class="btn action-btn action-btn--delete form-alert" href="javascript:" data-id="dm-shift-{{ $shift->id }}" data-message="{{ translate('Want to remove this shift?') }}" title="{{ translate('messages.Delete') }}"><i class="tio-delete-outlined"></i></a>
                                        <form action="{{ route('admin.users.delivery-man.shift.delete', [$shift->id]) }}" method="post" id="dm-shift-{{ $shift->id }}">
                                            @csrf @method('delete')
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($shifts->isEmpty())
                    <div class="empty--data">
                        <h5>{{ translate('No shifts yet') }}</h5>
                    </div>
                @endif
            </div>
            @if ($shifts->hasPages())
                <div class="card-footer">{!! $shifts->links() !!}</div>
            @endif
        </div>
    </div>
@endsection
