@extends('layouts.admin.app')

@section('title', translate('DM Deletion Requests'))

@section('content')
    <div class="content container-fluid">
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    <img src="{{ asset('public/assets/admin/img/outline/delivery-man.svg') }}" class="w--26" alt="">
                </span>
                <span>{{ translate('DM Deletion Requests') }}<span class="badge badge-soft-dark ml-2">{{ $requests->total() }}</span></span>
            </h1>
            <p class="page-header-desc">{{ translate('Delivery men who have requested account deletion from the app.') }}</p>
        </div>

        <div class="card">
            <div class="table-responsive datatable-custom">
                <table class="table table-borderless table-thead-bordered table-nowrap table-align-middle card-table">
                    <thead class="thead-light">
                        <tr>
                            <th>{{ translate('messages.sl') }}</th>
                            <th>{{ translate('messages.deliveryman') }}</th>
                            <th>{{ translate('Phone') }}</th>
                            <th>{{ translate('messages.email') }}</th>
                            <th>{{ translate('Requested at') }}</th>
                            <th>{{ translate('messages.status') }}</th>
                            <th class="text-center">{{ translate('messages.action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($requests as $key => $item)
                            <tr>
                                <td>{{ $key + $requests->firstItem() }}</td>
                                <td>
                                    @if ($item->deliveryMan)
                                        <a href="{{ route('admin.users.delivery-man.preview', [$item->delivery_man_id]) }}">
                                            {{ $item->deliveryMan->f_name }} {{ $item->deliveryMan->l_name }}
                                        </a>
                                    @else
                                        <span class="text-muted">{{ translate('Deleted') }}</span>
                                    @endif
                                </td>
                                <td>{{ $item->deliveryMan?->phone ?? '—' }}</td>
                                <td>{{ $item->deliveryMan?->email ?? '—' }}</td>
                                <td>{{ $item->created_at->format('d M Y, H:i') }}</td>
                                <td>
                                    @if ($item->status === 'pending')
                                        <span class="badge badge-soft-warning">{{ translate('Pending') }}</span>
                                    @elseif ($item->status === 'approved')
                                        <span class="badge badge-soft-success">{{ translate('Approved') }}</span>
                                    @else
                                        <span class="badge badge-soft-danger">{{ translate('Rejected') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn--container justify-content-center">
                                        @if ($item->status === 'pending')
                                            <form action="{{ route('admin.users.delivery-man.deletion-requests.approve', $item->id) }}" method="post" class="d-inline form-alert" id="approve-{{ $item->id }}" data-id="approve-{{ $item->id }}" data-message="{{ translate('Approve and permanently delete this DM account?') }}">
                                                @csrf
                                                <button type="submit" class="btn action-btn btn-sm btn-success" title="{{ translate('Approve') }}">
                                                    <i class="tio-checkmark-circle-outlined"></i>
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.users.delivery-man.deletion-requests.reject', $item->id) }}" method="post" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn action-btn btn-sm btn-danger" title="{{ translate('Reject') }}" onclick="return confirm('{{ translate('Reject this deletion request?') }}')">
                                                    <i class="tio-clear-circle-outlined"></i>
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-muted small">{{ translate('Processed') }}</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($requests->isEmpty())
                    <div class="empty--data">
                        <h5>{{ translate('No deletion requests') }}</h5>
                    </div>
                @endif
            </div>
            @if ($requests->hasPages())
                <div class="card-footer">{!! $requests->links() !!}</div>
            @endif
        </div>
    </div>
@endsection
