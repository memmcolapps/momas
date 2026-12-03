<?php

    use App\Models\ModFeature;

    if (! function_exists('statusValue')) {
        function statusValue ($status) {
            return ModFeature::HANDLED_STATUS[$status];
        }
    }
?>


@extends('layouts.main')
@section('content')

    @if(Auth::user()->role == 0)
        <div class="content">
            <div class="container-fluid">

                <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
                    <div class="flex-grow-1">
                        <h4 class="fs-18 fw-semibold m-0">Project Settings</h4>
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

                    <div class="card">

                        <div class="card-body">

                             <form action="feature-update" method="post">
                                @csrf

                                <div class="row">
                                    <div class="card-header">
                                        <div class="d-flex justify-content-between">
                                            <h6 class="d-flex justify-content-start my-4">Features Toggle</h6>
                                            <div class="d-flex justify-content-between">
                                                <div class="justify-content-end">
                                                </div>

                                            </div>
                                        </div>

                                    </div>


                                    @foreach ($features as $feature)
                                        <div class="col-2">
                                            <label class="my-2">{{ $feature->title }}</label>
                                            <select type="text" name="{{ $feature->slug }}" value="{{ $feature->status }}" class="form-control" required>
                                                @foreach (array_keys(ModFeature::HANDLED_STATUS) as $status)
                                                    <option value="{{ $status }}"
                                                        @selected($feature->status == $status)
                                                    >
                                                        {{ statusValue($status) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            {{-- <input hidden name="id" value="{{$org->id}}" class="form-control" required> --}}

                                        </div>
                                    @endforeach

                                </div>

                                <hr class="my-4">


                                <button type="submit" class="col-2 d-flex btn btn-primary my-4">
                                    Update Features
                                </button>


                            </form>

                        </div>


                    </div>


                </div>

                <div class="row">

                    <div class="card">

                        <div class="card-body">

                            <form action="payment-keys" method="post">
                                @csrf

                                <div class="row">

                                    <h6 class="d-flex justify-content-start my-4">Payment Keys</h6>

                                    <div class="col-6">
                                        <label class="my-2">Flutterwave Secret</label>
                                        <input type="text" name="flutterwave_secret" class="form-control"
                                               value="{{$set->flutterwave_secret}}">

                                    </div>

                                    <div class="col-6">
                                        <label class="my-2">Flutterwave Public</label>
                                        <input type="text" name="flutterwave_public" class="form-control"
                                               value="{{$set->flutterwave_public}}">

                                    </div>

                                    <div class="col-6">
                                        <label class="my-2">Paystack Secret</label>
                                        <input type="text" name="paystack_secret" class="form-control"
                                               value="{{$set->paystack_secret}}">

                                    </div>

                                    <div class="col-6">
                                        <label class="my-2">Paystack Public</label>
                                        <input type="text" name="paystack_public" class="form-control"
                                               value="{{$set->paystack_public}}">

                                    </div>


                                </div>


                                <hr class="my-4">

                                <button type="submit" class="col-2 d-flex btn btn-primary">
                                    Update Payment Keys
                                </button>


                            </form>


                        </div>


                    </div>


                </div>


                <div class="row">

                    <div class="card">

                        <div class="card-body">

                            <form action="support-set" method="post">
                                @csrf

                                <div class="row">

                                    <h6 class="d-flex justify-content-start my-4">Support Settings</h6>

                                    <div class="col-6">
                                        <label class="my-2">Payment Support</label>
                                        <input type="text" name="payment_support" class="form-control"
                                               value="{{$set->payment_support}}">

                                    </div>

                                    <div class="col-6">
                                        <label class="my-2">Meter Support</label>
                                        <input type="text" name="meter_support" class="form-control"
                                               value="{{$set->meter_support}}">

                                    </div>

                                    <div class="col-6">
                                        <label class="my-2">General Support</label>
                                        <input type="text" name="general_support" class="form-control"
                                               value="{{$set->general_support}}">

                                    </div>


                                </div>


                                <hr class="my-4">

                                <button type="submit" class="col-2 d-flex btn btn-primary">
                                    Update Support
                                </button>


                            </form>


                        </div>


                    </div>


                </div>


                <div class="row">

                    <div class="card">

                        <div class="card-body">

                            <form action="admin-fee-update" method="post">
                                @csrf

                                <div class="row">

                                    <h6 class="d-flex justify-content-start my-4">Administrative Charge</h6>

                                    <div class="col-3">
                                        <label class="my-2">Charge</label>
                                        <input type="number" name="admin_fee" class="form-control" value="{{$set->admin_fee}}">
                                    </div>

                                    <div class="col-3">
                                        <label class="my-2">KCT Fee</label>
                                        <input type="text" name="kct_fee" class="form-control" value="{{$set->kct_fee}}">
                                    </div>

                                    <div class="col-3">
                                        <label class="my-2">Clear Tamper Fee</label>
                                        <input type="text" name="clear_tamper_fee" class="form-control" value="{{$set->clear_tamper_fee}}">
                                    </div>

                                    <div class="col-3">
                                        <label class="my-2">Clear Credit Fee</label>
                                        <input type="text" name="clear_credit_fee" class="form-control" value="{{$set->clear_credit_fee}}">
                                    </div>




                                </div>


                                <hr class="my-4">

                                <button type="submit" class="col-2 d-flex btn btn-primary">
                                    Update Fee
                                </button>


                            </form>


                        </div>


                    </div>


                </div>

                <div class="row">
                    <div class="card" style="background: #f3ffff">
                        <div class="card-body">

                            <h6 class="d-flex justify-content-start my-2" style="font-weight: 600;">System Configuration</h6>

                            <form action="config-values-update" method="post">
                                @csrf
                                <h6 class="d-flex justify-content-start my-4">Transaction Fees</h6>

                                <div class="row">
                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">Max Vending Transaction Fee</label>
                                        <input type="number" step="0.01" name="MOMAS_MAX_VENDING_TRANSACTION_FEE" class="form-control"
                                               value="{{ $configValues['MOMAS_MAX_VENDING_TRANSACTION_FEE'] }}">
                                    </div>

                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">Max Utilities Transaction Fee</label>
                                        <input type="number" step="0.01" name="MOMAS_MAX_UTILITIES_TRANSACTION_FEE" class="form-control"
                                               value="{{ $configValues['MOMAS_MAX_UTILITIES_TRANSACTION_FEE'] }}">
                                    </div>

                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">Minimum Vend</label>
                                        <input type="number" step="0.01" name="MOMAS_MINIMUM_VEND" class="form-control"
                                               value="{{ $configValues['MOMAS_MINIMUM_VEND'] }}">
                                    </div>
                                </div>

                                <button type="submit" class="col-xl-2 col-sm-12 my-2 d-flex btn btn-primary">
                                    Update
                                </button>
                            </form>

                            <hr class="my-4">

                            <form action="config-values-update" method="post">
                                @csrf
                                <h6 class="d-flex justify-content-start my-4">Token Settings</h6>

                                <div class="row">
                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">Simulate Failed Token</label>
                                        <select name="SIMULATE_FAILED_TOKEN" class="form-control">
                                            <option value="0" {{ empty($configValues['SIMULATE_FAILED_TOKEN']) ? 'selected' : '' }}>Off</option>
                                            <option value="1" {{ !empty($configValues['SIMULATE_FAILED_TOKEN']) ? 'selected' : '' }}>On</option>
                                        </select>
                                    </div>

                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">Token Retry Deployment Date</label>
                                        <input type="date" name="TOKEN_RETRY_DEPLOYMENT_DATE" class="form-control"
                                               value="{{ $configValues['TOKEN_RETRY_DEPLOYMENT_DATE'] }}">
                                    </div>

                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">Max Emergency Token Amount</label>
                                        <input type="number" step="0.01" name="MOMAS_MAX_EMERGENCY_TOKEN" class="form-control"
                                               value="{{ $configValues['MOMAS_MAX_EMERGENCY_TOKEN'] }}">
                                    </div>
                                </div>

                                <button type="submit" class="col-xl-2 col-sm-12 my-2 d-flex btn btn-primary">
                                    Update
                                </button>

                                <a href="/admin/emergency-token" class="col-xl-2 col-sm-12 my-2 d-flex btn btn-warning">
                                    Manage Emergency Tokens
                                </a>
                            </form>

                            <hr class="my-4">

                            <form action="config-values-update" method="post">
                                @csrf
                                <h6 class="d-flex justify-content-start my-4">Remita Settings</h6>

                                <div class="row">
                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">Remita Merchant ID</label>
                                        <input type="text" name="REMITA_MERCHANT_ID" class="form-control"
                                               value="{{ $configValues['REMITA_MERCHANT_ID'] }}">
                                    </div>

                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">Remita API Key</label>
                                        <input type="text" name="REMITA_API_KEY" class="form-control"
                                               value="{{ $configValues['REMITA_API_KEY'] }}">
                                    </div>

                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">Remita Service Type ID</label>
                                        <input type="text" name="REMITA_SERVICE_TYPE_ID" class="form-control"
                                               value="{{ $configValues['REMITA_SERVICE_TYPE_ID'] }}">
                                    </div>
                                </div>

                                <button type="submit" class="col-xl-2 col-sm-12 my-2 d-flex btn btn-primary">
                                    Update
                                </button>
                            </form>

                            <hr class="my-4">

                            <form action="config-values-update" method="post">
                                @csrf
                                <h6 class="d-flex justify-content-start my-4">Remita Memcol Beneficiary</h6>

                                <div class="row">
                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">Line Items ID</label>
                                        <input type="text" name="REMITA_MEMCOL_LINE_ITEMS_ID" class="form-control"
                                               value="{{ $configValues['REMITA_MEMCOL_LINE_ITEMS_ID'] }}">
                                    </div>

                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">Beneficiary Name</label>
                                        <input type="text" name="REMITA_MEMCOL_BENEFICIARY_NAME" class="form-control"
                                               value="{{ $configValues['REMITA_MEMCOL_BENEFICIARY_NAME'] }}">
                                    </div>

                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">Beneficiary Account</label>
                                        <input type="text" name="REMITA_MEMCOL_BENEFICIARY_ACCOUNT" class="form-control"
                                               value="{{ $configValues['REMITA_MEMCOL_BENEFICIARY_ACCOUNT'] }}">
                                    </div>

                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">Bank Code</label>
                                        <input type="text" name="REMITA_MEMCOL_BANK_CODE" class="form-control"
                                               value="{{ $configValues['REMITA_MEMCOL_BANK_CODE'] }}">
                                    </div>

                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">Deduct Fee From Beneficiary</label>
                                        <select name="REMITA_MEMCOL_DEDUCT_FEE_FROM" class="form-control">
                                            <option value="0" {{ empty($configValues['REMITA_MEMCOL_DEDUCT_FEE_FROM']) ? 'selected' : '' }}>Off</option>
                                            <option value="1" {{ !empty($configValues['REMITA_MEMCOL_DEDUCT_FEE_FROM']) ? 'selected' : '' }}>On</option>
                                        </select>
                                    </div>
                                </div>

                                <button type="submit" class="col-xl-2 col-sm-12 my-2 d-flex btn btn-primary">
                                    Update
                                </button>
                            </form>

                            <hr class="my-4">

                            <form action="config-values-update" method="post">
                                @csrf
                                <h6 class="d-flex justify-content-start my-4">App Update</h6>

                                <div class="row">
                                    <div class="col-xl-3 col-sm-12">
                                        <label class="my-2">App Minimum Version</label>
                                        <input type="text" name="APP_MINIMUM_VERSION" class="form-control"
                                               value="{{ $configValues['APP_MINIMUM_VERSION'] }}">
                                    </div>

                                    <div class="col-xl-3 col-sm-12">
                                        <label class="my-2">App Latest Version</label>
                                        <input type="text" name="APP_LATEST_VERSION" class="form-control"
                                               value="{{ $configValues['APP_LATEST_VERSION'] }}">
                                    </div>

                                    <div class="col-xl-3 col-sm-12">
                                        <label class="my-2">Last Update Date</label>
                                        <input type="date" name="APP_LAST_UPDATE_DATE" class="form-control"
                                               value="{{ $configValues['APP_LAST_UPDATE_DATE'] }}">
                                    </div>

                                    <div class="col-xl-3 col-sm-12">
                                        <label class="my-2">App Size</label>
                                        <input type="text" name="APP_SIZE" class="form-control"
                                               value="{{ $configValues['APP_SIZE'] }}">
                                    </div>

                                    <div class="col-xl-6 col-sm-12">
                                        <label class="my-2">Play Store URL</label>
                                        <input type="url" name="APP_PLAYSTORE_URL" class="form-control"
                                               value="{{ $configValues['APP_PLAYSTORE_URL'] }}">
                                    </div>

                                    <div class="col-xl-6 col-sm-12">
                                        <label class="my-2">App Store URL</label>
                                        <input type="url" name="APP_APPSTORE_URL" class="form-control"
                                               value="{{ $configValues['APP_APPSTORE_URL'] }}">
                                    </div>

                                    <div class="col-xl-12 col-sm-12">
                                        <label class="my-2">Update Description</label>
                                        <textarea name="APP_UPDATE_DESCRIPTION" class="form-control" rows="3">{{ $configValues['APP_UPDATE_DESCRIPTION'] }}</textarea>
                                    </div>
                                </div>

                                <button type="submit" class="col-xl-2 col-sm-12 my-2 d-flex btn btn-primary">
                                    Update
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Utilities Payment Management Section -->
                <div class="row" id="utilities-section">
                    <div class="card" style="background: #d1fff1">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center my-4">
                                <h6 class="mb-0">Utilities Payment Management</h6>
                                <span class="badge text-bg-warning">{{$outstanding_utilities_count ?? 0}} Outstanding</span>
                            </div>

                            <!-- Estate Selector and Bulk Clear -->
                            <div class="row mb-4">
                                <div class="col-xl-6 col-sm-12">
                                    <form action="clear-utility-payment-by-estate" method="post" id="clearByEstateForm">
                                        @csrf
                                        <label class="my-2">Select Estate to Clear All Outstanding Payments</label>
                                        <div class="d-flex gap-2">
                                            <select name="estate_id" class="form-control" required>
                                                <option value="">-- Select Estate --</option>
                                                @foreach($estates as $estate)
                                                <option value="{{$estate->id}}">{{$estate->title}}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn btn-danger"
                                                    onclick="return confirmClearByEstate();">
                                                Clear All
                                            </button>
                                        </div>
                                        <small class="form-text text-muted">Only clears unpaid/outstanding payments</small>
                                    </form>
                                </div>
                            </div>

                            <hr class="my-4">

                            <!-- Filter Section -->
                            <div class="row mb-3">
                                <div class="col-xl-4 col-sm-12">
                                    <label class="my-2">Filter by Estate</label>
                                    <select id="estateFilter" class="form-control">
                                        <option value="">All Estates</option>
                                        @foreach($estates as $estate)
                                        <option value="{{$estate->title}}">{{$estate->title}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-xl-4 col-sm-12">
                                    <label class="my-2">Filter by Status</label>
                                    <select id="statusFilter" class="form-control">
                                        <option value="">All Statuses</option>
                                        <option value="Unpaid">Unpaid</option>
                                        <option value="Partial">Partial</option>
                                        <option value="Paid">Paid</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Utilities Payments Table -->
                            <div class="table-responsive">
                                <table class="table table-striped utilities-table">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>User</th>
                                            <th>Estate</th>
                                            <th>Type</th>
                                            <th>Amount</th>
                                            <th>Total Amount</th>
                                            <th>Duration</th>
                                            <th>Next Due Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($utilities_payments as $payment)
                                        <tr>
                                            <td>{{$payment->id}}</td>
                                            <td>
                                                @if($payment->user)
                                                <a href="view-user?id={{$payment->user_id}}">
                                                    {{$payment->user->first_name ?? 'N/A'}} {{$payment->user->last_name ?? ''}}
                                                </a>
                                                @else
                                                N/A
                                                @endif
                                            </td>
                                            <td>{{$payment->estate->title ?? 'N/A'}}</td>
                                            <td>{{$payment->type ?? 'N/A'}}</td>
                                            <td>
                                                <span class="badge text-bg-primary">
                                                    NGN {{number_format($payment->amount, 2)}}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge text-bg-info">
                                                    NGN {{number_format($payment->total_amount, 2)}}
                                                </span>
                                            </td>
                                            <td>{{$payment->duration ?? 'N/A'}}</td>
                                            <td>{{$payment->next_due_date ?? 'N/A'}}</td>
                                            <td>
                                                @if($payment->status == 0)
                                                    <span class="badge text-bg-danger">Unpaid</span>
                                                @elseif($payment->status == 1)
                                                    <span class="badge text-bg-warning">Partial</span>
                                                @elseif($payment->status == 2)
                                                    <span class="badge text-bg-success">Paid</span>
                                                @else
                                                    <span class="badge text-bg-secondary">Unknown</span>
                                                @endif
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-info btn-sm"
                                                        onclick="openEditModal({{ json_encode($payment->id) }},
                                                        {{ json_encode($payment->amount) }},
                                                        {{ json_encode($payment->total_amount) }},
                                                        {{ json_encode($payment->status) }},
                                                        {{ json_encode($payment->next_due_date) }},
                                                        {{ json_encode($payment->estate?->title ?? 'Unknown') }})">
                                                    Edit
                                                </button>
                                                @if($payment->status != 2)
                                                <form action="clear-single-utility-payment" method="post" style="display: inline;">
                                                    @csrf
                                                    <input type="hidden" name="payment_id" value="{{$payment->id}}">
                                                    <button type="submit" class="btn btn-warning btn-sm"
                                                            onclick="return confirmClearSingle(
                                                            {{ json_encode($payment->estate?->title ?? 'Unknown') }},
                                                            {{ json_encode(number_format($payment->amount, 2)) }});">
                                                        Clear
                                                    </button>
                                                </form>
                                                @else
                                                <span class="text-muted small">Paid</span>
                                                @endif
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <script>
                function confirmClearByEstate() {
                    var estateSelect = document.querySelector('#clearByEstateForm select[name="estate_id"]');
                    var selectedOption = estateSelect.options[estateSelect.selectedIndex];

                    if (!estateSelect.value) {
                        alert('Please select an estate first');
                        return false;
                    }

                    var estateName = selectedOption.text;
                    return confirm(
                        'Are you sure you want to clear ALL outstanding utilities payments for ' + estateName + '?\n\n' +
                        'This will set both amount and total_amount to zero for all unpaid/outstanding payments.\n\n' +
                        'This action cannot be undone.'
                    );
                }

                function confirmClearSingle(estateName, amount) {
                    return confirm(
                        'Are you sure you want to clear this utilities payment?\n\n' +
                        'Estate: ' + estateName + '\n' +
                        'Amount to zero: NGN ' + amount + '\n\n' +
                        'This action cannot be undone.'
                    );
                }

                // Initialize DataTables for utilities
                $(document).ready(function() {
                    var table = $('.utilities-table').DataTable({
                        pageLength: 20,
                        order: [[0, 'desc']], // Sort by ID descending
                        language: {
                            search: "Search utilities payments:"
                        }
                    });

                    // Estate filter
                    $('#estateFilter').on('change', function() {
                        var estateValue = this.value;
                        table.column(2).search(estateValue).draw(); // Column 2 is Estate
                    });

                    // Status filter
                    $('#statusFilter').on('change', function() {
                        var statusValue = this.value;
                        table.column(8).search(statusValue).draw(); // Column 8 is Status
                    });
                });
                </script>

                <!-- Edit Utilities Payment Modal -->
                <div class="modal fade" id="editUtilityModal" tabindex="-1" aria-labelledby="editUtilityModalLabel" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="editUtilityModalLabel">Edit Utilities Payment</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form action="edit-utility-payment" method="post" id="editUtilityForm">
                                @csrf
                                <div class="modal-body">
                                    <input type="hidden" name="payment_id" id="edit_payment_id">

                                    <div class="mb-3">
                                        <label class="form-label">Estate</label>
                                        <input type="text" class="form-control" id="edit_estate_name" readonly>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Amount (Current Period)</label>
                                        <input type="number" step="0.01" name="amount" class="form-control" id="edit_amount" required>
                                        <small class="form-text text-muted">The utility fee for the current billing period</small>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Total Amount (Accumulated)</label>
                                        <input type="number" step="0.01" name="total_amount" class="form-control" id="edit_total_amount" required>
                                        <small class="form-text text-muted">Total including current period + arrears</small>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Status</label>
                                        <select name="status" class="form-control" id="edit_status" required>
                                            <option value="0">Unpaid</option>
                                            <option value="1">Partial</option>
                                            <option value="2">Paid</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Next Due Date</label>
                                        <input type="date" name="next_due_date" class="form-control" id="edit_next_due_date" required>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <script>
                    function openEditModal(paymentId, amount, totalAmount, status, nextDueDate, estateName) {
                        // Populate the form fields
                        document.getElementById('edit_payment_id').value = paymentId;
                        document.getElementById('edit_amount').value = amount;
                        document.getElementById('edit_total_amount').value = totalAmount;
                        document.getElementById('edit_status').value = status;
                        document.getElementById('edit_next_due_date').value = nextDueDate;
                        document.getElementById('edit_estate_name').value = estateName;

                        // Show the modal
                        var modal = new bootstrap.Modal(document.getElementById('editUtilityModal'));
                        modal.show();
                    }
                </script>

                <div class="row">
                    <div class="card" style="background: #fff3cd">
                        <div class="card-body">
                            <form action="update-passsword-now" method="post">
                                @csrf

                                <h6 class="d-flex justify-content-start my-4">Change Password</h6>

                                <div class="row">
                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">Current Password</label>
                                        <input type="password" name="current_password" class="form-control" required>
                                    </div>

                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">New Password</label>
                                        <input type="password" name="new_password" class="form-control" required minlength="6">
                                        <small class="form-text text-muted">Minimum 6 characters</small>
                                    </div>

                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">Confirm New Password</label>
                                        <input type="password" name="confirm_password" class="form-control" required minlength="6">
                                    </div>
                                </div>

                                <button type="submit" class="col-xl-2 col-sm-12 my-2 d-flex btn btn-primary">
                                    Update Password
                                </button>

                            </form>
                        </div>
                    </div>
                </div>


            </div>


        </div>
    @elseif(Auth::user()->role == 1)
    @elseif(Auth::user()->role == 2)
    @elseif(Auth::user()->role == 3)
        <div class="content">

            <!-- Start Content-->
            <div class="container-fluid">

                <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
                    <div class="flex-grow-1">
                        <h4 class="fs-18 fw-semibold m-0">Estate Settings</h4>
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

                    <div class="card">

                        <div class="card-body">


                            <div class="row">

                                <div class="card">

                                    <div class="card-body">

                                        <form action="estate-update-info" method="post">
                                            @csrf

                                            <div class="row">

                                                <h6 class="d-flex justify-content-start my-4">Estate Information</h6>

                                                <div class="col-xl-4 col-sm-12">
                                                    <label class="my-2">Estate Name</label>
                                                    <input type="text" readonly name="title"
                                                           value="{{$org->title ?? "name"}}"
                                                           class="form-control"
                                                           required>
                                                    <input hidden name="id" value="{{$org->id ?? "id" }}"
                                                           class="form-control"
                                                           required>

                                                </div>

                                                <div class="col-xl-4 col-sm-12">
                                                    <label class="my-2">State</label>
                                                    <input type="text" name="state" value="{{$org->state ?? "state"}}"
                                                           class="form-control"
                                                           required>

                                                </div>

                                                <div class="col-xl-4 col-sm-12">
                                                    <label class="my-2">City</label>
                                                    <input type="text" name="city" value="{{$org->city ?? "city"}}"
                                                           class="form-control"
                                                           required>

                                                </div>

                                                <div class="col-xl-4 col-sm-12">
                                                    <label class="my-2">LGA</label>
                                                    <input type="text" name="lga" value="{{$org->lga ?? "lga"}}"
                                                           class="form-control"
                                                           required>

                                                </div>

                                                <div class="col-xl-3 col-sm-12">
                                                    <label class="my-2">Status</label>
                                                    @if($org->status == 2)
                                                        <input type="text" readonly value="Active" class="form-control"
                                                               required>
                                                    @else
                                                        <input type="text" readonly value="Inactive"
                                                               class="form-control" required>
                                                    @endif


                                                </div>


                                                <div class="col-xl-3 col-sm-12">
                                                    <label class="my-2">Payment Type</label>
                                                    <select type="text" disabled name="ptype" class="form-control"
                                                            required>
                                                        @if($org->ptype == null)
                                                            <option value="">--select type---</option>
                                                            {{--                                                            <option value="1">APP Only</option>--}}
                                                            {{--                                                            <option value="2">Web Only</option>--}}
                                                            {{--                                                            <option value="3">App & Web</option>--}}
                                                        @elseif($org->ptype == 1)
                                                            <option value="1">APP Only</option>
                                                            {{--                                                        <option value="2">Web Only</option>--}}
                                                            {{--                                                        <option value="3">App & Web</option>--}}
                                                        @elseif($org->ptype == 2)
                                                            <option value="2">Web Only</option>
                                                            {{--                                                        <option value="1">App Only</option>--}}
                                                            {{--                                                        <option value="3">App & Web</option>--}}
                                                        @elseif($org->ptype == 3)
                                                            <option value="3">App & Web</option>
                                                            {{--                                                        <option value="1">App Only</option>--}}
                                                            {{--                                                        <option value="2">Web Only</option>--}}
                                                        @endif

                                                    </select>

                                                </div>

                                                <div class="col-xl-3 col-sm-12">
                                                    <label class="my-2">Access Token TTL (Hours)</label>
                                                    <input type="number" step="1" min="1" name="access_token_ttl"
                                                           value="{{ $org->access_token_ttl ?? 24 }}"
                                                           class="form-control" required>
                                                </div>

                                            </div>

{{--                                            <hr class="col-xl-4 col-sm-12">--}}

                                            <button type="submit" class="d-flex btn btn-primary my-4">
                                                Update Info
                                            </button>


                                        </form>

                                    </div>


                                </div>


                            </div>


                            <div class="card " style="background: #f3ffff">
                                <div class="card-body">
                                    <form action="estate-update-vat" method="post">
                                        @csrf


                                        <h6 class="d-flex justify-content-start my-4">Vat Information</h6>


                                        <div class="col-xl-3 col-sm-12">
                                            <label class="my-2">VAT % </label>
                                            <input type="text" step="0.01" name="vat" value="{{$org->estate_vat }}"
                                                   class="form-control"
                                                   required>

                                            <input type="text"  name="estate_id"
                                                   value="{{$org->id}}"
                                                   hidden>


                                        </div>


                                        <button type="submit" class="col-xl-2 col-sm-12 my-2 d-flex btn btn-primary">
                                            Update
                                        </button>

                                    </form>

                                    <hr class="my-4">


                                    <form action="estate-update-minpur" method="post">
                                        @csrf


                                        <h6 class="d-flex justify-content-start my-4">MIN/MAX VEND Information</h6>

                                        <div class="row">
                                            <div class="col-xl-4 col-sm-12">
                                                <label class="my-2">MIN Vend</label>
                                                <input type="number" step="0.01" name="min_pur"
                                                       value="{{$org->min_pur ?? 1000}}"
                                                       class="form-control"
                                                       required>


                                            </div>


                                            <div class="col-xl-4 col-sm-12">
                                                <label class="my-2">MAX Vend</label>
                                                <input type="number" step="0.01" name="max_pur"
                                                       value="{{$org->max_pur ?? 1000000}}"
                                                       class="form-control"
                                                       required>


                                                <input type="text"  name="estate_id"
                                                       value="{{$org->id}}"
                                                       hidden>

                                            </div>

                                            <div class="col-xl-4 col-sm-12">
                                                <label class="my-2">Emergency Token Max</label>
                                                <input type="number" step="1" min="1" name="emergency_token_max"
                                                       value="{{ $org->emergency_token_max ?? 10000 }}"
                                                       class="form-control"
                                                       required>
                                            </div>



                                        </div>
                                        <button type="submit" class="col-xl-2 col-sm-12 my-2 d-flex btn btn-primary">
                                            Update
                                        </button>


                                    </form>
                                </div>
                            </div>


                            <div class="row">

                                <div class="card" style="background: #d1fff1">

                                    <div class="card-body">


                                        <div class="d-flex justify-content-between my-4">
                                            <h6 class="">Utilities Information</h6>
                                            <h6 class="mb-0">Total Utilities <span
                                                    class="badge text-bg-secondary">NGN {{number_format($total_utility, 2)}}</span>
                                            </h6>

                                            @if($utl != null)
                                                @if($org->duration != null)
                                                    <h6 class="mb-0">Duration <span
                                                            class="badge text-bg-danger">{{strtoupper($org->duration)}}</span>
                                                    </h6>
                                                @else
                                                    <h6 class="mb-0">Duration <span class="badge text-bg-secondary">Set Duration</span>
                                                    </h6>
                                                @endif

                                            @else


                                            @endif
                                        </div>


                                        <hr class="my-2">

                                        <form action="update-duration" method="POST" class="">
                                            @csrf

                                            <div class="col-xl-4 col-sm-12">
                                                <h6 class="my-3">Add New Utility</h6>

                                                <label class="my-2">Set Duration</label>
                                                <select name="duration" required class="form-control">
                                                    {{-- Placeholder, disabled so the user must pick a real one --}}
                                                    <option value="" disabled
                                                        {{ old('duration', $org->duration ?? '') === '' ? 'selected' : '' }}>
                                                        Choose Duration
                                                    </option>

                                                    <!-- <option value="per_transaction"
                                                        {{ old('duration', $org->duration ?? '') === 'per_transaction' ? 'selected' : '' }}>
                                                        Per Transaction
                                                    </option> -->

                                                    <option value="weekly"
                                                        {{ old('duration', $org->duration ?? '') === 'weekly' ? 'selected' : '' }}>
                                                        Weekly
                                                    </option>

                                                    <option value="monthly"
                                                        {{ old('duration', $org->duration ?? '') === 'monthly' ? 'selected' : '' }}>
                                                        Monthly
                                                    </option>

                                                    <option value="yearly"
                                                        {{ old('duration', $org->duration ?? '') === 'yearly' ? 'selected' : '' }}>
                                                        Yearly
                                                    </option>
                                                </select>

                                                <input type="hidden" name="id"
                                                       value="{{ $org->id ?? '' }}"
                                                       class="form-control"
                                                       required>
                                            </div>


                                            <button type="submit" class="btn btn-primary my-3">Update duration
                                            </button>


                                        </form>


                                        <hr class="my-4">


                                        <div class="row">
                                            <div class="col-xl-12">
                                                <div class="card overflow-hidden">
                                                    <div class="card-header">
                                                        <div class="d-flex justify-content-between">
                                                            <h5 class="card-title text-black mb-0">Service Charges</h5>
                                                            <span class="badge text-bg-info">{{ $service_charges->count() }} Total</span>
                                                        </div>
                                                    </div>
                                                    <div class="card-body">
                                                        <table class="table table-striped table-bordered dt-responsive nowrap">
                                                            <thead>
                                                            <tr>
                                                                <th scope="col" class="cursor-pointer">ID</th>
                                                                <th scope="col" class="cursor-pointer">Title</th>
                                                                <th scope="col" class="cursor-pointer">Amount</th>
                                                                <th scope="col" class="cursor-pointer">Mode of Payment</th>
                                                                <th scope="col" class="cursor-pointer">Start Date</th>
                                                                <th scope="col" class="cursor-pointer">Activated</th>
                                                                <th scope="col" class="cursor-pointer">Status</th>
                                                            </tr>
                                                            </thead>
                                                            <tbody>
                                                            @forelse($service_charges as $sc)
                                                                <tr>
                                                                    <td>{{ $sc->id }}</td>
                                                                    <td>{{ $sc->title }}</td>
                                                                    <td>NGN {{ number_format($sc->amount, 2) }}</td>
                                                                    <td>{{ str_replace('_', ' ', ucwords($sc->mode_of_payment ?? 'N/A')) }}</td>
                                                                    <td>{{ $sc->start_date ? \Carbon\Carbon::parse($sc->start_date)->format('Y-m-d') : '-' }}</td>
                                                                    <td>
                                                                        @if($sc->activated)
                                                                            <span class="badge text-bg-success">Yes</span>
                                                                        @else
                                                                            <span class="badge text-bg-secondary">No</span>
                                                                        @endif
                                                                    </td>
                                                                    <td>
                                                                        @if($sc->status == 2)
                                                                            <span class="badge text-bg-primary">Active</span>
                                                                        @elseif($sc->status == 0)
                                                                            <span class="badge text-bg-warning">Inactive</span>
                                                                        @else
                                                                            <span class="badge text-bg-secondary">N/A</span>
                                                                        @endif
                                                                    </td>
                                                                </tr>
                                                            @empty
                                                                <tr>
                                                                    <td colspan="7" class="text-center">No service charge utilities found.</td>
                                                                </tr>
                                                            @endforelse
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-xl-12">
                                                <div class="card overflow-hidden">
                                                    <div class="card-header">
                                                        <div class="d-flex justify-content-between">
                                                            <h5 class="card-title text-black mb-0">Debt Type Utilities</h5>
                                                            <span class="badge text-bg-warning">{{ $debt_utilities->count() }} Total</span>
                                                        </div>
                                                    </div>
                                                    <div class="card-body">
                                                        <table class="table table-striped table-bordered dt-responsive nowrap">
                                                            <thead>
                                                            <tr>
                                                                <th scope="col" class="cursor-pointer">ID</th>
                                                                <th scope="col" class="cursor-pointer">Title</th>
                                                                <th scope="col" class="cursor-pointer">Amount</th>
                                                                <th scope="col" class="cursor-pointer">Mode of Payment</th>
                                                                <th scope="col" class="cursor-pointer">Start Date</th>
                                                                <th scope="col" class="cursor-pointer">Activated</th>
                                                                <th scope="col" class="cursor-pointer">Status</th>
                                                            </tr>
                                                            </thead>
                                                            <tbody>
                                                            @forelse($debt_utilities as $debt)
                                                                <tr>
                                                                    <td>{{ $debt->id }}</td>
                                                                    <td>{{ $debt->title }}</td>
                                                                    <td>NGN {{ number_format($debt->amount, 2) }}</td>
                                                                    <td>{{ str_replace('_', ' ', ucwords($debt->mode_of_payment ?? 'N/A')) }}</td>
                                                                    <td>{{ $debt->start_date ? \Carbon\Carbon::parse($debt->start_date)->format('Y-m-d') : '-' }}</td>
                                                                    <td>
                                                                        @if($debt->activated)
                                                                            <span class="badge text-bg-success">Yes</span>
                                                                        @else
                                                                            <span class="badge text-bg-secondary">No</span>
                                                                        @endif
                                                                    </td>
                                                                    <td>
                                                                        @if($debt->status == 2)
                                                                            <span class="badge text-bg-primary">Active</span>
                                                                        @elseif($debt->status == 0)
                                                                            <span class="badge text-bg-warning">Inactive</span>
                                                                        @else
                                                                            <span class="badge text-bg-secondary">N/A</span>
                                                                        @endif
                                                                    </td>
                                                                </tr>
                                                            @empty
                                                                <tr>
                                                                    <td colspan="7" class="text-center">No debt type utilities found.</td>
                                                                </tr>
                                                            @endforelse
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <hr class="my-4">

                                        <h6 class="my-3">Edit Service Charges</h6>

                                        @forelse($service_charges as $index => $sc)
                                            <form action="update-utility" method="get" class="row">
                                                @csrf
                                                <input type="hidden" name="id" value="{{ $sc->id }}" required>
                                                <input type="hidden" name="type" value="service_charge">

                                                <div class="col-xl-3 col-sm-12 my-1">
                                                    <label class="my-1">Title</label>
                                                    <input type="text" name="title" id="title_sc_{{ $index }}"
                                                           class="form-control" value="{{ $sc->title ?? '' }}" required>
                                                </div>
                                                <div class="col-xl-3 col-sm-12 my-1">
                                                    <label class="my-1">Amount</label>
                                                    <input type="text" name="amount" id="amount_sc_{{ $index }}"
                                                           class="form-control" value="{{ $sc->amount }}" required>
                                                </div>
                                                <div class="col-xl-3 col-sm-12 my-1">
                                                    <label class="my-1">Duration</label>
                                                    <select name="duration" class="form-control">
                                                        <!-- <option value="per_transaction" @selected($sc->duration == 'per_transaction')>Per Transaction</option> -->
                                                        <option value="weekly" @selected($sc->duration == 'weekly')>Weekly</option>
                                                        <option value="monthly" @selected(($sc->duration ?? 'monthly') == 'monthly')>Monthly</option>
                                                        <option value="yearly" @selected($sc->duration == 'yearly')>Yearly</option>
                                                    </select>
                                                </div>

                                                <div class="col-12 my-3">
                                                    <button type="submit" class="btn btn-primary">Update</button>
                                                    <a href="delete-utility?id={{ $sc->id }}"
                                                       class="btn btn-danger"
                                                       onclick="return confirm('Are you sure you want to delete this item?');">Delete</a>
                                                </div>
                                            </form>
                                        @empty
                                            <p>No service charge utilities to edit.</p>
                                        @endforelse

                                        <hr class="my-4">

                                        <h6 class="my-3">Edit Debt Type Utilities</h6>

                                        @forelse($debt_utilities as $index => $data)
                                            <form action="update-utility" method="get" class="row">
                                                @csrf
                                                <input type="hidden" name="id" value="{{ $data->id }}" required>
                                                <input type="hidden" name="type" value="debt">

                                                <div class="col-xl-3 col-sm-12 my-1">
                                                    <label class="my-1">Title</label>
                                                    <input type="text" name="title" id="title_debt_{{ $index }}"
                                                           class="form-control" value="{{ $data->title ?? '' }}" required>
                                                </div>

                                                <div class="col-xl-3 col-sm-12 my-1">
                                                    <label class="my-1">Amount</label>
                                                    <input type="text" name="amount" id="amount_debt_{{ $index }}"
                                                           class="form-control" value="{{ $data->amount }}" required>
                                                </div>

                                                <div class="col-xl-3 col-sm-12 my-1">
                                                    <label class="my-1">Start Date</label>
                                                    <input type="date" name="start_date"
                                                           class="form-control" value="{{ $data->start_date ? \Carbon\Carbon::parse($data->start_date)->format('Y-m-d') : '' }}">
                                                </div>

                                                <div class="col-xl-3 col-sm-12 my-1">
                                                    <label class="my-1">Mode of Payment</label>
                                                    <select name="mode_of_payment" class="form-control mode-of-payment" onchange="togglePaymentFields(this)">
                                                        <option value="">Select</option>
                                                        <option value="monthly_payment" @selected($data->mode_of_payment == 'monthly_payment')>Monthly Payment</option>
                                                        <option value="one_off" @selected($data->mode_of_payment == 'one_off')>One-Off</option>
                                                    </select>
                                                </div>

                                                <div class="col-xl-3 col-sm-12 my-1">
                                                    <label class="my-1">Activated</label>
                                                    <select name="activated" class="form-control">
                                                        <option value="0" @selected(!$data->activated)>No</option>
                                                        <option value="1" @selected($data->activated)>Yes</option>
                                                    </select>
                                                </div>

                                                @if($data->user_id && $data->user)
                                                    <div class="col-xl-3 col-sm-12 my-1">
                                                        <label class="my-1">Customer</label>
                                                        <input type="text" class="form-control" value="{{ $data->user->first_name }} {{ $data->user->last_name }}" disabled>
                                                    </div>
                                                @endif

                                                <div class="col-xl-3 col-sm-12 my-1 months-field" style="display: {{ $data->mode_of_payment == 'monthly_payment' ? 'block' : 'none' }};">
                                                    <label class="my-1">Number of Months</label>
                                                    <input type="number" name="payment_months" min="1" max="60"
                                                           class="form-control" value="{{ $data->payment_months }}">
                                                </div>

                                                <div class="col-12 my-3">
                                                    <button type="submit" class="btn btn-primary">Update</button>
                                                    <a href="delete-utility?id={{ $data->id }}"
                                                       class="btn btn-danger"
                                                       onclick="return confirm('Are you sure you want to delete this item?');">Delete</a>
                                                </div>
                                            </form>
                                        @empty
                                            <p>No debt type utilities to edit.</p>
                                        @endforelse

                                        <hr class="my-2">


                                        <form id="utility-form" action="estate-update-utilities" method="post">
                                            @csrf

                                            <div class="row">


                                                <!-- Container to hold dynamic fields -->
                                                <div id="utility-fields"></div>

                                                <!-- Add more button -->
                                                <div class="col-12 my-4">
                                                    <button type="button" class="btn btn-success" id="add-more">
                                                        Add Utility
                                                    </button>
                                                </div>

                                                <!-- Hidden template for the new fields -->
                                                <div id="template" class="d-none">
                                                    <div class="row">
                                                        <div class="col-xl-3 col-sm-12 my-1">
                                                            <label class="my-2">Title</label>
                                                            <input type="text" name="title[]" class="form-control" required>
                                                        </div>
                                                        <div class="col-xl-3 col-sm-12 my-1 sc-field" style="display: none;">
                                                            <label class="my-2">Amount</label>
                                                            <input type="number" step="0.01" name="amount[]" class="form-control" required>
                                                        </div>
                                                        <div class="col-xl-3 col-sm-12 my-1 sc-field" style="display: none;">
                                                            <label class="my-2">Duration</label>
                                                            <select name="duration[]" class="form-control" required>
                                                                <!-- <option value="per_transaction">Per Transaction</option> -->
                                                                <option value="weekly">Weekly</option>
                                                                <option value="monthly" selected>Monthly</option>
                                                                <option value="yearly">Yearly</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-xl-3 col-sm-12 my-1 debt-field">
                                                            <label class="my-2">Amount</label>
                                                            <input type="number" step="0.01" name="amount[]" class="form-control" required>
                                                        </div>
                                                        <div class="col-xl-3 col-sm-12 my-1">
                                                            <label class="my-2">Type</label>
                                                            <select name="type[]" class="form-control utility-type" onchange="toggleUtilityTypeFields(this)" required>
                                                                <option value="service_charge" selected>Service Charge</option>
                                                                <option value="debt">Debt</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-xl-3 col-sm-12 my-1 debt-field">
                                                            <label class="my-2">Start Date</label>
                                                            <input type="date" name="start_date[]" class="form-control" required>
                                                        </div>
                                                        <div class="col-xl-3 col-sm-12 my-1 debt-field">
                                                            <label class="my-2">Mode of Payment</label>
                                                            <select name="mode_of_payment[]" class="form-control mode-of-payment" onchange="togglePaymentFields(this)" required>
                                                                <option value="">Select</option>
                                                                <option value="monthly_payment">Monthly Payment</option>
                                                                <option value="one_off">One-Off</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-xl-3 col-sm-12 my-1 months-field debt-field" style="display: none;">
                                                            <label class="my-2">Number of Months</label>
                                                            <input type="number" name="payment_months[]" min="1" max="60" class="form-control" required>
                                                        </div>
                                                        <input name="estate_id" value="{{$org->id}}" hidden>
                                                    </div>
                                                </div>

                                                <input type="hidden" id="utilities-data" name="utilities_data">

                                                <hr class="my-4">

                                                <button style="width: 200px" type="button"
                                                        class="btn btn-primary w-40" id="save">Save Utility
                                                </button>
                                            </div>
                                        </form>

                                        <script>
                                            function toggleUtilityTypeFields(select) {
                                                var container = select.closest('.row');
                                                if (!container) return;
                                                var scFields = container.querySelectorAll('.sc-field');
                                                var debtFields = container.querySelectorAll('.debt-field');

                                                if (select.value === 'service_charge') {
                                                    scFields.forEach(f => f.style.display = '');
                                                    debtFields.forEach(f => f.style.display = 'none');
                                                } else {
                                                    scFields.forEach(f => f.style.display = 'none');
                                                    debtFields.forEach(f => f.style.display = '');
                                                }
                                            }

                                            function togglePaymentFields(select) {
                                                var container = select.closest('.row');
                                                if (!container) return;
                                                var monthsField = container.querySelector('.months-field');

                                                if (monthsField) monthsField.style.display = 'none';

                                                if (select.value === 'monthly_payment' && monthsField) {
                                                    monthsField.style.display = 'block';
                                                }
                                            }

                                            function initTypeToggle(container) {
                                                var typeSelect = container.querySelector('.utility-type');
                                                if (typeSelect) toggleUtilityTypeFields(typeSelect);
                                            }

                                            let utilities = [];

                                            document.getElementById('add-more').addEventListener('click', function () {
                                                var template = document.getElementById('template').cloneNode(true);
                                                template.classList.remove('d-none');
                                                template.removeAttribute('id');

                                                document.getElementById('utility-fields').appendChild(template);
                                                initTypeToggle(template);
                                            });

                                            document.querySelectorAll('.utility-type').forEach(function(el) {
                                                initTypeToggle(el.closest('.row'));
                                            });

                                            document.getElementById('save').addEventListener('click', function () {
                                                let types = document.querySelectorAll('select[name="type[]"]');
                                                let utilities = [];

                                                for (let i = 0; i < types.length; i++) {
                                                    let container = types[i].closest('.row');
                                                    let type = types[i].value;

                                                    if (type === 'service_charge') {
                                                        let titles = container.querySelectorAll('input[name="title[]"]');
                                                        let amounts = container.querySelectorAll('input[name="amount[]"]');
                                                        let durations = container.querySelectorAll('select[name="duration[]"]');
                                                        utilities.push({
                                                            title: titles[0]?.value || '',
                                                            amount: amounts[amounts.length - 1]?.value || amounts[0]?.value || '',
                                                            type: 'service_charge',
                                                            duration: durations[0]?.value || 'monthly',
                                                            start_date: null,
                                                            mode_of_payment: null,
                                                            percent_payment: null,
                                                            payment_months: null,
                                                        });
                                                    } else {
                                                        let titles = container.querySelectorAll('input[name="title[]"]');
                                                        let amounts = container.querySelectorAll('input[name="amount[]"]');
                                                        let startDates = container.querySelectorAll('input[name="start_date[]"]');
                                                        let modeOfPayments = container.querySelectorAll('select[name="mode_of_payment[]"]');
                                                        let paymentMonthsList = container.querySelectorAll('input[name="payment_months[]"]');
                                                        utilities.push({
                                                            title: titles[0]?.value || '',
                                                            amount: amounts[amounts.length - 1]?.value || amounts[0]?.value || '',
                                                            type: 'debt',
                                                            duration: null,
                                                            start_date: startDates[0]?.value || null,
                                                            mode_of_payment: modeOfPayments[0]?.value || null,
                                                            payment_months: paymentMonthsList[0]?.value || null,
                                                        });
                                                    }
                                                }

                                                console.log("Utilities Data: ", utilities);
                                                document.getElementById('utilities-data').value = JSON.stringify(utilities);
                                                console.log("Hidden Input Value: ", document.getElementById('utilities-data').value);
                                                document.getElementById('utility-form').submit();
                                            });
                                        </script>


                                    </div>


                                </div>


                            </div>


                        </div>


                    </div>


                </div>

                <div class="row">
                    <div class="card" style="background: #fff3cd">
                        <div class="card-body">
                            <form action="update-passsword-now" method="post">
                                @csrf

                                <h6 class="d-flex justify-content-start my-4">Change Password</h6>

                                <div class="row">
                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">Current Password</label>
                                        <input type="password" name="current_password" class="form-control" required>
                                    </div>

                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">New Password</label>
                                        <input type="password" name="new_password" class="form-control" required minlength="6">
                                        <small class="form-text text-muted">Minimum 6 characters</small>
                                    </div>

                                    <div class="col-xl-4 col-sm-12">
                                        <label class="my-2">Confirm New Password</label>
                                        <input type="password" name="confirm_password" class="form-control" required minlength="6">
                                    </div>
                                </div>

                                <button type="submit" class="col-xl-2 col-sm-12 my-2 d-flex btn btn-primary">
                                    Update Password
                                </button>

                            </form>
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
