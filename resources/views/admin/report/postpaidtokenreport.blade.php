@extends('layouts.main')
@section('content')

    @if(in_array((int) Auth::user()->role, [0, 3], true))

        <div class="content">

            <!-- Start Content-->
            <div class="container-fluid">

                <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
                    <div class="flex-grow-1">
                        <h4 class="fs-18 fw-semibold m-0">Postpaid Token Report | {{Auth::user()->estate_name}}</h4>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('export.postpaid-tokens', request()->query()) }}"
                           class="btn btn-success btn-sm">
                            <i class="fas fa-file-excel me-1"></i> Export to Excel
                        </a>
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

                <div class="row">

                    <div class="col-md-6 col-xl-3">
                        <div class="card">
                            <div class="card-body">
                                <p class="mb-2 text-dark fs-15">Total Tokens</p>
                                <h3 class="mb-0 fs-24 text-black">{{ number_format($total_count) }}</h3>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 col-xl-3">
                        <div class="card">
                            <div class="card-body">
                                <p class="mb-2 text-dark fs-15">Total Amount</p>
                                <h3 class="mb-0 fs-24 text-black">NGN {{ number_format($total_amount, 2) }}</h3>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 col-xl-3">
                        <div class="card">
                            <div class="card-body">
                                <p class="mb-2 text-dark fs-15">Paid Fees</p>
                                <h3 class="mb-0 fs-24 text-black">NGN {{ number_format($paid_amount, 2) }}</h3>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 col-xl-3">
                        <div class="card">
                            <div class="card-body">
                                <p class="mb-2 text-dark fs-15">Unpaid Fees</p>
                                <h3 class="mb-0 fs-24 text-black">NGN {{ number_format($unpaid_amount, 2) }}</h3>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="col-md-12 col-xl-12">

                    <div class="card">
                        <div class="card-body">

                            <div class="row">

                                <div class="element-box">

                                    <h6 class="element-header">Filter</h6>

                                    <form action="{{ route('report.postpaid-tokens.search') }}" method="GET">
                                        <div class="row">
                                            <div class="col-3">
                                                <label>Date From</label>
                                                <input type="date" class="form-control" name="from"
                                                       value="{{ request('from') }}">
                                            </div>
                                            <div class="col-3">
                                                <label>Date To</label>
                                                <input type="date" class="form-control" name="to"
                                                       value="{{ request('to') }}">
                                            </div>
                                            <div class="col-3">
                                                <label>Token Type</label>
                                                <select class="form-control" name="token_type">
                                                    <option value="">Select type</option>
                                                    @foreach($token_types as $tokenTypeValue => $tokenTypeLabel)
                                                        <option value="{{ $tokenTypeValue }}"
                                                            {{ request('token_type') === $tokenTypeValue ? 'selected' : '' }}>
                                                            {{ $tokenTypeLabel }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-3">
                                                <label>Payment Status</label>
                                                <select class="form-control" name="payment_status">
                                                    <option value="">Select status</option>
                                                    <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>Paid</option>
                                                    <option value="unpaid" {{ request('payment_status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="row my-2">

                                            @if(Auth::user()->role == 0)
                                                <div class="col-3">
                                                    <label>Estate</label>
                                                    <select class="form-control" name="estate_id">
                                                        <option value="">Select Estate</option>
                                                        <option value="all" {{ request('estate_id') === 'all' ? 'selected' : '' }}>All Estate</option>
                                                        @foreach($estate as $estateData)
                                                            <option value="{{ $estateData->id }}"
                                                                {{ (string) request('estate_id') === (string) $estateData->id ? 'selected' : '' }}>
                                                                {{ $estateData->title }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            @endif

                                            <div class="col-3">
                                                <label>Meter Number</label>
                                                <input type="text" class="form-control" name="meterNo"
                                                       placeholder="Enter Meter Number" value="{{ request('meterNo') }}">
                                            </div>

                                            <div class="col-3">
                                                <label>Transaction Reference</label>
                                                <input type="text" class="form-control" name="rrn"
                                                       placeholder="Enter Transaction Reference" value="{{ request('rrn') }}">
                                            </div>

                                            <div class="col-3">
                                                <label>Customer</label>
                                                <input type="text" class="form-control" name="search"
                                                       placeholder="Customer name, trx id or meter" value="{{ request('search') }}">
                                            </div>

                                            <div class="col-3 mt-3 row">
                                                <div class="col-6">
                                                    <button type="submit" class="btn btn-primary w-100">Submit</button>
                                                </div>
                                                <div class="col-6">
                                                    <a href="{{ route('report.postpaid-tokens') }}"
                                                       class="btn btn-secondary w-100">Reset</a>
                                                </div>
                                            </div>

                                        </div>

                                    </form>

                                </div>

                            </div>

                        </div>
                    </div>

                </div>

                <div class="row">
                    <div class="col-xl-12">
                        <div class="card overflow-hidden">

                            <div class="card-header">
                                <div class="d-flex justify-content-between">
                                    <h5 class="card-title text-black mb-0">All Postpaid Tokens</h5>
                                </div>
                            </div>

                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table mb-0">
                                        <thead>
                                        <tr>
                                            <th scope="col" class="cursor-pointer">Trx ID</th>
                                            <th scope="col" class="cursor-pointer">Meter No</th>
                                            <th scope="col" class="cursor-pointer">Customer</th>
                                            <th scope="col" class="cursor-pointer">Estate</th>
                                            <th scope="col" class="cursor-pointer">Token Type</th>
                                            <th scope="col" class="cursor-pointer">Amount</th>
                                            <th scope="col" class="cursor-pointer">Expected Fee</th>
                                            <th scope="col" class="cursor-pointer">Payment Status</th>
                                            <th scope="col" class="cursor-pointer desc">Date</th>
                                            <th scope="col" class="cursor-pointer">Action</th>
                                        </tr>
                                        </thead>
                                        <tbody>

                                        @forelse($ledgers as $data)

                                            <tr>
                                                <td>{{ $data->trx_id }}</td>
                                                <td>{{ $data->meterNo }}</td>
                                                <td>
                                                    <a href="view-user?id={{ $data->user->id ?? '' }}">
                                                        {{ $data->user->last_name ?? 'name' }} {{ $data->user->first_name ?? '' }}
                                                    </a>
                                                </td>
                                                <td>{{ $data->estate->title ?? 'Estate' }}</td>
                                                <td>{{ $token_types[$data->token_type] ?? str_replace('_', ' ', ucfirst($data->token_type)) }}</td>
                                                <td>{{ number_format($data->trx_amount, 2) }}</td>
                                                <td>{{ number_format($data->expected_fee, 2) }}</td>
                                                <td>
                                                    @if($data->paid_at)
                                                        <span class="badge text-bg-primary">Paid</span>
                                                    @else
                                                        <span class="badge text-bg-warning">Unpaid</span>
                                                    @endif
                                                </td>
                                                <td>{{ $data->created_at }}</td>
                                                <td>
                                                    <a href="recepit?trx_id={{ $data->trx_id }}&type={{ $data->receipt_type }}"
                                                       onclick="return confirmreprint();"
                                                       class="btn btn-primary btn-sm">View Receipt</a>
                                                    <script>
                                                        function confirmreprint() {
                                                            return confirm('Are you sure you want to view receipt');
                                                        }
                                                    </script>
                                                </td>
                                            </tr>

                                        @empty

                                            <tr>
                                                <td colspan="10" class="text-center">No postpaid tokens found.</td>
                                            </tr>

                                        @endforelse

                                        </tbody><!-- end tbody -->

                                        <tfoot>

                                        {{ $ledgers->links() }}

                                        </tfoot>
                                    </table><!-- end table -->
                                </div>
                            </div>

                        </div>
                    </div>

                </div>

            </div> <!-- container-fluid -->

        </div>

    @endif

@endsection
