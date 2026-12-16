@extends('layouts.main')
@section('content')

    <div class="content">

        <!-- Start Content-->
        <div class="container-fluid">

            <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
                <div class="flex-grow-1">
                    <h4 class="fs-18 fw-semibold m-0">Add New Marketer</h4>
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

            <div class="row">

                <div class="card">

                    <div class="card-body">

                        <form action="{{ url('admin/marketer-store') }}" method="post">
                            @csrf

                            <div class="row">

                                <h6 class="d-flex justify-content-start my-4">Marketer Information</h6>

                                <div class="col-4">
                                    <label class="my-2">First Name</label>
                                    <input type="text" name="first_name" class="form-control" value="{{ old('first_name') }}" required>
                                </div>

                                <div class="col-4">
                                    <label class="my-2">Last Name</label>
                                    <input type="text" name="last_name" class="form-control" value="{{ old('last_name') }}" required>
                                </div>

                                <div class="col-4">
                                    <label class="my-2">Email</label>
                                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                                </div>

                                <div class="col-4">
                                    <label class="my-2">Phone</label>
                                    <input type="text" name="phone" class="form-control" value="{{ old('phone') }}">
                                </div>

                            </div>

                            <hr class="my-4">

                            <button type="submit" class="col-2 d-flex btn btn-primary">
                                Create
                            </button>

                        </form>

                    </div>

                </div>

            </div>

        </div>

    </div> <!-- container-fluid -->

@endsection
