@extends('layouts.main')
@section('content')

    <div class="content">

        <!-- Start Content-->
        <div class="container-fluid">

            <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
                <div class="flex-grow-1">
                    <h4 class="fs-18 fw-semibold m-0">Marketers List</h4>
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

                <div class="col-md-6 col-xl-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="widget-first">

                                <div class="d-flex align-items-center mb-2">
                                    <div
                                        class="bg-secondary-subtle rounded-circle p-2 me-2 border border-dashed border-secondary">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" fill="#D60574" fill-opacity="0.57"/>
                                            <circle cx="9" cy="7" r="4" fill="#D60574" fill-opacity="0.57"/>
                                            <path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" stroke="#D60574" stroke-width="2"/>
                                        </svg>
                                    </div>

                                    <p class="mb-0 text-dark fs-15">Total Marketers</p>
                                </div>

                                <div class="d-flex align-items-center">
                                    <h3 class="mb-0 fs-24 text-black me-2">{{$marketer_count}}</h3>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <div class="row">
                <div class="col-xl-12">
                    <div class="card overflow-hidden">

                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="card-title text-black mb-0">Marketers List</h5>
                                <div class="d-flex align-items-center gap-2">
                                    <form action="{{ url('admin/marketer') }}" method="get" class="d-flex">
                                        <input type="text" name="search" class="form-control me-2"
                                               value="{{ request('search') }}" placeholder="Search marketers">
                                        <button type="submit" class="btn btn-secondary">Search</button>
                                    </form>
                                    <a href="{{ url('admin/new-marketer') }}" class="btn btn-primary text-white">Add new</a>
                                </div>
                            </div>
                        </div>

                        <div class="card-body">
                            <table id="datatable-buttons"
                                   class="table table-striped table-bordered dt-responsive nowrap">
                                <thead>
                                <tr>
                                    <th scope="col">ID</th>
                                    <th scope="col">First Name</th>
                                    <th scope="col">Last Name</th>
                                    <th scope="col">Email</th>
                                    <th scope="col">Phone</th>
                                    <th scope="col">No. of Estates</th>
                                    <th scope="col">Action</th>
                                </tr>
                                </thead>
                                <tbody>

                                @foreach($marketer_list as $marketer)

                                    <tr>
                                        <td>{{$marketer->id}}</td>
                                        <td>
                                            <a href="{{ url('admin/view-marketer?id='.$marketer->id) }}">{{$marketer->first_name}}</a>
                                        </td>
                                        <td>{{$marketer->last_name}}</td>
                                        <td>{{$marketer->email}}</td>
                                        <td>{{$marketer->phone ?: '-'}}</td>
                                        <td>{{$marketer->estates_count}}</td>
                                        <td>
                                            <a href="{{ url('admin/view-marketer?id='.$marketer->id) }}" class="btn btn-primary btn-sm">View</a>
                                            <a href="{{ url('admin/marketer-delete?id='.$marketer->id) }}" onclick="return confirmDelete();" class="btn btn-danger btn-sm">Delete</a>
                                        </td>
                                    </tr>

                                @endforeach

                                </tbody>
                            </table>

                            {{ $marketer_list->links() }}
                        </div>
                    </div>

                </div>
            </div>

        </div>

    </div> <!-- container-fluid -->

    <script>
        function confirmDelete() {
            return confirm('Are you sure you want to delete this marketer?');
        }
    </script>

@endsection
