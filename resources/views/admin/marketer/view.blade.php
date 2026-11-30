@extends('layouts.main')
@section('content')

    <div class="content">

        <!-- Start Content-->
        <div class="container-fluid">

            <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
                <div class="flex-grow-1">
                    <h4 class="fs-18 fw-semibold m-0">View Marketer</h4>
                </div>
                <div class="flex-shrink-0">
                    <a href="{{ url('admin/marketer') }}" class="btn btn-secondary">Back</a>
                </div>
            </div>

            @if (isset($errors) && $errors->any())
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

                        <form action="{{ url('admin/marketer-update') }}" method="post">
                            @csrf
                            <input type="hidden" name="id" value="{{$marketer->id}}">

                            <div class="row">

                                <h6 class="d-flex justify-content-start my-4">Marketer Information</h6>

                                <div class="col-4">
                                    <label class="my-2">First Name</label>
                                    <input type="text" name="first_name" class="form-control" value="{{$marketer->first_name}}" required>
                                </div>

                                <div class="col-4">
                                    <label class="my-2">Last Name</label>
                                    <input type="text" name="last_name" class="form-control" value="{{$marketer->last_name}}" required>
                                </div>

                                <div class="col-4">
                                    <label class="my-2">Email</label>
                                    <input type="email" name="email" class="form-control" value="{{$marketer->email}}" required>
                                </div>

                                <div class="col-4">
                                    <label class="my-2">Phone</label>
                                    <input type="text" name="phone" class="form-control" value="{{$marketer->phone}}">
                                </div>

                                <div class="col-4">
                                    <label class="my-2">No. of Estates</label>
                                    <input type="text" class="form-control" value="{{$marketer->no_of_estate}}" disabled>
                                </div>

                            </div>

                            <hr class="my-4">

                            <button type="submit" class="col-2 d-flex btn btn-primary">
                                Update
                            </button>

                        </form>

                    </div>

                </div>

            </div>

            <div class="row">

                <div class="card">

                    <div class="card-body">

                        <h6 class="d-flex justify-content-start my-4">Attach Estate</h6>

                        @if($available_estates->isEmpty())
                            <p class="text-muted mb-0">No unassigned estates are available to attach.</p>
                        @else
                            <form action="{{ url('admin/marketer-attach-estate') }}" method="post" class="row">
                                @csrf
                                <input type="hidden" name="marketer_id" value="{{$marketer->id}}">

                                <div class="col-4">
                                    <label class="my-2">Choose Estate</label>
                                    <select name="estate_id" class="form-control" required>
                                        <option value="">Select Estate</option>
                                        @foreach($available_estates as $estate)
                                            <option value="{{$estate->id}}">{{$estate->title}}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-4 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary">Attach</button>
                                </div>
                            </form>
                        @endif

                    </div>

                </div>

            </div>

            <div class="row">

                <div class="col-xl-12">
                    <div class="card overflow-hidden">

                        <div class="card-header">
                            <h5 class="card-title text-black mb-0">Attached Estates</h5>
                        </div>

                        <div class="card-body">
                            <table class="table table-striped table-bordered dt-responsive nowrap">
                                <thead>
                                <tr>
                                    <th scope="col">ID</th>
                                    <th scope="col">Estate</th>
                                    <th scope="col">Address</th>
                                    <th scope="col">Action</th>
                                </tr>
                                </thead>
                                <tbody>

                                @forelse($marketer->estates as $estate)

                                    <tr>
                                        <td>{{$estate->id}}</td>
                                        <td>{{$estate->title}}</td>
                                        <td>{{$estate->address ?: '-'}}</td>
                                        <td>
                                            <form action="{{ url('admin/marketer-detach-estate') }}" method="post" onsubmit="return confirm('Are you sure you want to detach this estate?');">
                                                @csrf
                                                <input type="hidden" name="marketer_id" value="{{$marketer->id}}">
                                                <input type="hidden" name="estate_id" value="{{$estate->id}}">
                                                <button type="submit" class="btn btn-danger btn-sm">Detach</button>
                                            </form>
                                        </td>
                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="4" class="text-center text-muted">No estates attached to this marketer.</td>
                                    </tr>

                                @endforelse

                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>

        </div>

    </div> <!-- container-fluid -->

@endsection
