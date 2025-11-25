@extends('layouts.app')

@section('title', 'Quản lý gói lưu trữ - Admin')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <h3 class="mb-0"><i class="las la-box mr-2"></i>Quản lý gói lưu trữ</h3>
                <a href="{{ route('cloody.storage.plans') }}" class="btn btn-outline-primary" target="_blank">
                    <i class="las la-eye mr-1"></i>Xem trang người dùng
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="las la-check-circle mr-2"></i>{{ session('success') }}
        <button type="button" class="close" data-dismiss="alert">
            <span>&times;</span>
        </button>
    </div>
    @endif

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h6 class="text-muted mb-2">Tổng gói đang hoạt động</h6>
                            <h3 class="mb-0">{{ $totalActiveSubscriptions }}</h3>
                        </div>
                        <div class="icon-small bg-primary-light rounded p-3">
                            <i class="las la-users text-primary" style="font-size: 28px;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h6 class="text-muted mb-2">Doanh thu tổng</h6>
                            <h3 class="mb-0">{{ number_format($totalRevenue) }}đ</h3>
                        </div>
                        <div class="icon-small bg-success-light rounded p-3">
                            <i class="las la-dollar-sign text-success" style="font-size: 28px;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h6 class="text-muted mb-2">Doanh thu tháng này</h6>
                            <h3 class="mb-0">{{ number_format($monthlyRevenue) }}đ</h3>
                        </div>
                        <div class="icon-small bg-info-light rounded p-3">
                            <i class="las la-calendar text-info" style="font-size: 28px;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Plan Statistics -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Thống kê theo gói</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Tên gói</th>
                                    <th>Dung lượng</th>
                                    <th>Giá tháng</th>
                                    <th>Giá năm</th>
                                    <th>Người dùng</th>
                                    <th>Doanh thu</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($planStats as $stat)
                                <tr>
                                    <td>
                                        <strong>{{ $stat['name'] }}</strong>
                                        @if($stat['id'] === 'basic')
                                        <span class="badge badge-secondary ml-2">Miễn phí</span>
                                        @endif
                                    </td>
                                    <td>{{ $stat['storage_gb'] }} GB</td>
                                    <td>{{ number_format($stat['price_monthly']) }}đ</td>
                                    <td>{{ number_format($stat['price_yearly']) }}đ</td>
                                    <td>
                                        <span class="badge badge-primary badge-pill">
                                            {{ $stat['active_users'] }} người
                                        </span>
                                    </td>
                                    <td><strong>{{ number_format($stat['total_revenue']) }}đ</strong></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Subscriptions -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Gói đăng ký gần đây</h5>
                    <span class="badge badge-primary badge-pill">{{ count($recentSubscriptions) }} gói</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Người dùng</th>
                                    <th>Gói</th>
                                    <th>Chu kỳ</th>
                                    <th>Dung lượng</th>
                                    <th>Giá</th>
                                    <th>Trạng thái</th>
                                    <th>Thanh toán</th>
                                    <th>Ngày tạo</th>
                                    <th>Hết hạn</th>
                                    <th>Hành động</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentSubscriptions as $sub)
                                <tr>
                                    <td>#{{ $sub['id'] }}</td>
                                    <td>
                                        <div>
                                            <strong>{{ $sub['user_name'] }}</strong>
                                            <br>
                                            <small class="text-muted">{{ $sub['user_email'] }}</small>
                                        </div>
                                    </td>
                                    <td><strong>{{ $sub['plan_name'] }}</strong></td>
                                    <td>
                                        <span class="badge badge-{{ $sub['billing_cycle'] === 'yearly' ? 'success' : 'info' }}">
                                            {{ $sub['billing_cycle'] === 'yearly' ? 'Năm' : 'Tháng' }}
                                        </span>
                                    </td>
                                    <td>{{ $sub['storage_gb'] }} GB</td>
                                    <td><strong>{{ number_format($sub['price']) }}đ</strong></td>
                                    <td>
                                        @if($sub['is_active'])
                                        <span class="badge badge-success">
                                            <i class="las la-check-circle"></i> Hoạt động
                                        </span>
                                        @else
                                        <span class="badge badge-secondary">
                                            <i class="las la-times-circle"></i> Đã hủy
                                        </span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($sub['payment_status'] === 'paid')
                                        <span class="badge badge-success">Đã thanh toán</span>
                                        @elseif($sub['payment_status'] === 'pending')
                                        <span class="badge badge-warning">Chờ xử lý</span>
                                        @else
                                        <span class="badge badge-danger">Thất bại</span>
                                        @endif
                                    </td>
                                    <td>
                                        <small>{{ \Carbon\Carbon::parse($sub['created_at'])->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</small>
                                    </td>
                                    <td>
                                        @if($sub['expires_at'])
                                        <small>{{ \Carbon\Carbon::parse($sub['expires_at'])->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y') }}</small>
                                        @else
                                        <small class="text-muted">Vô thời hạn</small>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            @if($sub['is_active'])
                                            <form action="{{ route('admin.storage-plans.deactivate', $sub['id']) }}" 
                                                  method="POST" class="d-inline"
                                                  onsubmit="return confirm('Bạn có chắc muốn hủy kích hoạt gói này?')">
                                                @csrf
                                                @method('POST')
                                                <button type="submit" class="btn btn-warning" title="Hủy kích hoạt">
                                                    <i class="las la-pause"></i>
                                                </button>
                                            </form>
                                            @else
                                            <form action="{{ route('admin.storage-plans.activate', $sub['id']) }}" 
                                                  method="POST" class="d-inline">
                                                @csrf
                                                @method('POST')
                                                <button type="submit" class="btn btn-success" title="Kích hoạt">
                                                    <i class="las la-play"></i>
                                                </button>
                                            </form>
                                            @endif
                                            <form action="{{ route('admin.storage-plans.delete', $sub['id']) }}" 
                                                  method="POST" class="d-inline"
                                                  onsubmit="return confirm('Bạn có chắc muốn xóa gói này?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger" title="Xóa">
                                                    <i class="las la-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="11" class="text-center py-5">
                                        <i class="las la-inbox text-muted" style="font-size: 48px;"></i>
                                        <p class="text-muted mb-0">Chưa có gói đăng ký nào</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .icon-small {
        width: 60px;
        height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
</style>
@endpush
