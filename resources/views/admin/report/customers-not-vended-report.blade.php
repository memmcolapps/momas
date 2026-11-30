@extends('layouts.main')
@section('content')

    @if(Auth::user()->role == 0)
        <div class="content">
            <div class="container-fluid">
                <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
                    <div class="flex-grow-1">
                        <h4 class="fs-18 fw-semibold m-0">Customers Not Vended Report</h4>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if (session()->has('message'))
                    <div class="alert alert-success">
                        {{ session()->get('message') }}
                    </div>
                @endif
                @if (session()->has('error'))
                    <div class="alert alert-danger">
                        {{ session()->get('error') }}
                    </div>
                @endif

                <!-- Summary Cards -->
                <div class="row">
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <div class="widget-first">
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="bg-primary-subtle rounded-circle p-2 me-2 border border-dashed border-primary">
                                            <i class="fas fa-tachometer-alt text-primary"></i>
                                        </div>
                                        <p class="mb-0 text-dark fs-15">Unvended Meters</p>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <h3 class="mb-0 fs-24 text-black me-2">{{ number_format($total_meters ?? 0) }}</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <div class="widget-first">
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="bg-success-subtle rounded-circle p-2 me-2 border border-dashed border-success">
                                            <i class="fas fa-users text-success"></i>
                                        </div>
                                        <p class="mb-0 text-dark fs-15">Customers Affected</p>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <h3 class="mb-0 fs-24 text-black me-2">{{ number_format($total_customers ?? 0) }}</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <div class="widget-first">
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="bg-warning-subtle rounded-circle p-2 me-2 border border-dashed border-warning">
                                            <i class="fas fa-building text-warning"></i>
                                        </div>
                                        <p class="mb-0 text-dark fs-15">Estates</p>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <h3 class="mb-0 fs-24 text-black me-2">{{ number_format($total_estates ?? 0) }}</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Search -->
                <div class="col-md-12 col-xl-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="element-box">
                                    <h6 class="element-header">Search</h6>
                                    <form action="search-non-vended-customers-report" method="GET">
                                        <div class="row">
                                            <div class="col-6">
                                                <input type="text" name="search" placeholder="Enter meter no, customer name, email or phone" class="form-control" value="{{ request('search') }}">
                                            </div>
                                            <div class="col-2">
                                                <button type="submit" class="btn btn-primary w-100">Search</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filter Section -->
                <div class="col-md-12 col-xl-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="element-box">
                                    <h6 class="element-header">Filter Customers</h6>
                                    <form action="search-non-vended-customers" method="post">
                                        @csrf
                                        <div class="row">
                                            <div class="col-4">
                                                <label>Date From</label>
                                                <input type="date" class="form-control" name="from" value="{{ $from_date ?? null }}">
                                            </div>
                                            <div class="col-4">
                                                <label>Date To</label>
                                                <input type="date" class="form-control" name="to" value="{{ $to_date ?? null }}">
                                            </div>
                                            <div class="col-4">
                                                <label>Meter Number</label>
                                                <input type="text" class="form-control" name="meter_no" placeholder="Enter meter number" value="{{ $meterNo ?? null }}">
                                            </div>
                                        </div>
                                        <div class="row my-3">
                                            <div class="col-4">
                                                <label>Estate</label>
                                                <select name="estate_id" class="form-control">
                                                    <option value="">All Estates</option>
                                                    @foreach($estate ?? [] as $est)
                                                        <option value="{{ $est->id }}" {{ ($estate_id ?? null) == $est->id ? 'selected' : '' }}>{{ $est->title }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-8 d-flex align-items-end">
                                                <button type="submit" class="btn btn-primary w-100">Filter</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Customers Table -->
                <div class="row">
                    <div class="col-xl-12">
                        <div class="card overflow-hidden">
                            <div class="card-header">
                                <div class="d-flex justify-content-between">
                                    <h5 class="card-title text-black mb-0">Customers Not Vended</h5>
                                    <a href="export-non-vended-customers?from_date={{ $from_date ?? null }}&to_date={{ $to_date ?? null }}&meterNo={{ $meterNo ?? null }}&estate_id={{ $estate_id ?? null }}" class="btn btn-success btn-sm">
                                        <i class="fas fa-file-excel me-1"></i> Export to Excel
                                    </a>
                                </div>
                            </div>

                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table mb-0">
                                        <thead>
                                        <tr>
                                            <th scope="col" class="cursor-pointer">Meter No</th>
                                            <th scope="col" class="cursor-pointer">Customer</th>
                                            <th scope="col" class="cursor-pointer">Estate</th>
                                            <th scope="col" class="cursor-pointer">Customer Status</th>
                                            <th scope="col" class="cursor-pointer">Date Registered</th>
                                            <th scope="col" class="cursor-pointer">Vending Status</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @forelse($meters as $meter)
                                            <tr>
                                                <td>{{ $meter->meterNo }}</td>
                                                <td>
                                                    <div>{{ $meter->user->first_name ?? 'N/A' }} {{ $meter->user->last_name ?? '' }}</div>
                                                    <small class="text-muted">{{ $meter->user->email ?? '' }}</small>
                                                    @if($meter->user->phone ?? false)
                                                        <br><small class="text-muted">{{ $meter->user->phone }}</small>
                                                    @endif
                                                </td>
                                                <td>{{ $meter->estate->title ?? $meter->user->estate_name ?? 'N/A' }}</td>
                                                <td>
                                                    @if(($meter->user->status ?? null) == 2)
                                                        <span class="badge text-bg-success">Active</span>
                                                    @elseif(($meter->user->status ?? null) == 3)
                                                        <span class="badge text-bg-dark">Banned</span>
                                                    @elseif(($meter->user->status ?? null) == 0)
                                                        <span class="badge text-bg-warning">Pending</span>
                                                    @else
                                                        <span class="badge text-bg-secondary">Inactive</span>
                                                    @endif
                                                </td>
                                                <td>{{ $meter->user && $meter->user->created_at ? $meter->user->created_at->format('d/m/Y H:i') : 'N/A' }}</td>
                                                <td>
                                                    @if(($from_date ?? null) && ($to_date ?? null))
                                                        <span class="badge text-bg-danger">No vend {{ $from_date }} - {{ $to_date }}</span>
                                                    @else
                                                        <span class="badge text-bg-danger">Never vended</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center text-muted">No customers found</td>
                                            </tr>
                                        @endforelse
                                        </tbody>
                                        <tfoot>
                                        {{ $meters->links() }}
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    @elseif(Auth::user()->role == 1)
    @elseif(Auth::user()->role == 2)
    @elseif(Auth::user()->role == 3)
        <div class="content">
            <div class="container-fluid">
                <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
                    <div class="flex-grow-1">
                        <h4 class="fs-18 fw-semibold m-0">Customers Not Vended Report | {{Auth::user()->estate_name}}</h4>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if (session()->has('message'))
                    <div class="alert alert-success">
                        {{ session()->get('message') }}
                    </div>
                @endif
                @if (session()->has('error'))
                    <div class="alert alert-danger">
                        {{ session()->get('error') }}
                    </div>
                @endif

                <!-- Summary Cards -->
                <div class="row">
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <div class="widget-first">
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="bg-primary-subtle rounded-circle p-2 me-2 border border-dashed border-primary">
                                            <i class="fas fa-tachometer-alt text-primary"></i>
                                        </div>
                                        <p class="mb-0 text-dark fs-15">Unvended Meters</p>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <h3 class="mb-0 fs-24 text-black me-2">{{ number_format($total_meters ?? 0) }}</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <div class="widget-first">
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="bg-success-subtle rounded-circle p-2 me-2 border border-dashed border-success">
                                            <i class="fas fa-users text-success"></i>
                                        </div>
                                        <p class="mb-0 text-dark fs-15">Customers Affected</p>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <h3 class="mb-0 fs-24 text-black me-2">{{ number_format($total_customers ?? 0) }}</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <div class="widget-first">
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="bg-warning-subtle rounded-circle p-2 me-2 border border-dashed border-warning">
                                            <i class="fas fa-building text-warning"></i>
                                        </div>
                                        <p class="mb-0 text-dark fs-15">Estates</p>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <h3 class="mb-0 fs-24 text-black me-2">{{ number_format($total_estates ?? 0) }}</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Search -->
                <div class="col-md-12 col-xl-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="element-box">
                                    <h6 class="element-header">Search</h6>
                                    <form action="search-non-vended-customers-report" method="GET">
                                        <div class="row">
                                            <div class="col-6">
                                                <input type="text" name="search" placeholder="Enter meter no, customer name, email or phone" class="form-control" value="{{ request('search') }}">
                                            </div>
                                            <div class="col-2">
                                                <button type="submit" class="btn btn-primary w-100">Search</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filter Section -->
                <div class="col-md-12 col-xl-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="element-box">
                                    <h6 class="element-header">Filter Customers</h6>
                                    <form action="search-non-vended-customers" method="post">
                                        @csrf
                                        <div class="row">
                                            <div class="col-4">
                                                <label>Date From</label>
                                                <input type="date" class="form-control" name="from" value="{{ $from_date ?? null }}">
                                            </div>
                                            <div class="col-4">
                                                <label>Date To</label>
                                                <input type="date" class="form-control" name="to" value="{{ $to_date ?? null }}">
                                            </div>
                                            <div class="col-4">
                                                <label>Meter Number</label>
                                                <input type="text" class="form-control" name="meter_no" placeholder="Enter meter number" value="{{ $meterNo ?? null }}">
                                            </div>
                                        </div>
                                        <div class="row my-3">
                                            <div class="col-4">
                                                <button type="submit" class="btn btn-primary w-100">Filter</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Customers Table -->
                <div class="row">
                    <div class="col-xl-12">
                        <div class="card overflow-hidden">
                            <div class="card-header">
                                <div class="d-flex justify-content-between">
                                    <h5 class="card-title text-black mb-0">Customers Not Vended</h5>
                                    <a href="export-non-vended-customers?from_date={{ $from_date ?? null }}&to_date={{ $to_date ?? null }}&meterNo={{ $meterNo ?? null }}" class="btn btn-success btn-sm">
                                        <i class="fas fa-file-excel me-1"></i> Export to Excel
                                    </a>
                                </div>
                            </div>

                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table mb-0">
                                        <thead>
                                        <tr>
                                            <th scope="col" class="cursor-pointer">Meter No</th>
                                            <th scope="col" class="cursor-pointer">Customer</th>
                                            <th scope="col" class="cursor-pointer">Estate</th>
                                            <th scope="col" class="cursor-pointer">Customer Status</th>
                                            <th scope="col" class="cursor-pointer">Date Registered</th>
                                            <th scope="col" class="cursor-pointer">Vending Status</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @forelse($meters as $meter)
                                            <tr>
                                                <td>{{ $meter->meterNo }}</td>
                                                <td>
                                                    <div>{{ $meter->user->first_name ?? 'N/A' }} {{ $meter->user->last_name ?? '' }}</div>
                                                    <small class="text-muted">{{ $meter->user->email ?? '' }}</small>
                                                    @if($meter->user->phone ?? false)
                                                        <br><small class="text-muted">{{ $meter->user->phone }}</small>
                                                    @endif
                                                </td>
                                                <td>{{ $meter->estate->title ?? $meter->user->estate_name ?? 'N/A' }}</td>
                                                <td>
                                                    @if(($meter->user->status ?? null) == 2)
                                                        <span class="badge text-bg-success">Active</span>
                                                    @elseif(($meter->user->status ?? null) == 3)
                                                        <span class="badge text-bg-dark">Banned</span>
                                                    @elseif(($meter->user->status ?? null) == 0)
                                                        <span class="badge text-bg-warning">Pending</span>
                                                    @else
                                                        <span class="badge text-bg-secondary">Inactive</span>
                                                    @endif
                                                </td>
                                                <td>{{ $meter->user && $meter->user->created_at ? $meter->user->created_at->format('d/m/Y H:i') : 'N/A' }}</td>
                                                <td>
                                                    @if(($from_date ?? null) && ($to_date ?? null))
                                                        <span class="badge text-bg-danger">No vend {{ $from_date }} - {{ $to_date }}</span>
                                                    @else
                                                        <span class="badge text-bg-danger">Never vended</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center text-muted">No customers found</td>
                                            </tr>
                                        @endforelse
                                        </tbody>
                                        <tfoot>
                                        {{ $meters->links() }}
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @elseif(Auth::user()->role == 4)
    @elseif(Auth::user()->role == 5)
    @else
    @endif

@endsection
