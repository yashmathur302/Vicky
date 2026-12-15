@extends('layouts.admin.app')

@section('title', 'Categories')

@section('content')
<div class="page-header">
<h3 class="fw-bold mb-3">Categories</h3>
<ul class="breadcrumbs mb-3">
    <li class="nav-home">
        <a href="{{ route('admin.categories.list') }}" aria-label="Categories">
            <i class="fas fa-home" aria-hidden="true"></i>
        </a>
    </li>
    <li class="separator"><i class="fas fa-angle-right" aria-hidden="true"></i></li>
     <li class="nav-item"><a href="#">Categories</a></li>
    <li class="separator"><i class="fas fa-angle-right" aria-hidden="true"></i></li>
     <li class="nav-item"><a href="#">Categories List</a></li>
</ul>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card card-round">

            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">All Categories</h4>
                    <button type="button" class="btn btn-primary btn-round ms-auto" data-bs-toggle="modal" data-bs-target="#createCategoryModal">
                             <i  class="fa fa-plus" aria-hidden="true"></i> Add New Category
                    </button> 
                </div>
            </div>

            <div class="card-body">
                <div class="row g-3 mb-4" id="categories-filters-container"  data-url="{{ route('admin.categories.list') }}">
                    <div class="col">
                        <input  type="text" id="search_name" class="form-control filter-input" placeholder="Search category by name..." aria-label="Search category by name">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead class="thead-light">
                            <tr>
                                 <th>S.no</th>
                                <th>Category Name</th>
                                <th>Status</th>
                                 <th class="text-center">Action</th>
                            </tr>
                        </thead>

                        <tbody  id="category-table-body">
                            @forelse ($categories as $key => $category)
                                <tr>
                                    <td>{{ $categories->firstItem() + $key }}</td>
                                    <td>
                                        <div  class="fw-bold">{{ $category->name }}</div>
                                    </td>
                                    <td>
                                     @if ($category->status == 'active')
                                         <span class="badge text-bg-success">Active</span>
                                     @else
                                         <span class="badge text-bg-danger">Inactive</span>
                                     @endif
                                    </td>

                                    <td class="text-center">
                                        <div class="form-button-action">
                                            <button type="button"class="btn btn-link edit-category-btn" data-id="{{ $category->id }}" data-name="{{ $category->name }}"
                                              data-status="{{ $category->status }}" data-action="{{ route('admin.categories.update', $category->id) }}"
                                             data-bs-toggle="tooltip" title="Edit Category" aria-label="Edit Category">
                                             <i class="fa fa-edit" aria-hidden="true"></i>
                                            </button>

                                            <button type="button"  class="btn btn-link delete-record-btn" data-delete-url="{{ route('admin.categories.delete', $category->id) }}"
                                                data-bs-toggle="tooltip" title="Delete Category" aria-label="Delete Category">
                                                 <i class="fa fa-trash text-danger" aria-hidden="true"></i>
                                            </button>
                                        </div>

                                    </td>
                                </tr>
                            @empty

                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">No categories found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4" id="pagination-container">
                    {{ $categories->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>
</div>

<div  class="modal fade" id="createCategoryModal" tabindex="-1" aria-labelledby="createCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog">

        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="createCategoryModalLabel">Add New Category</h5>
                <button type="button" class="btn-close"  data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form id="createCategoryForm" action="{{ route('admin.categories.create') }}" method="POST"  autocomplete="off">
                
                @csrf
                <div class="modal-body">

                    <div class="form-group mb-3">
                        <label  for="name">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" placeholder="E.g. Technology, Music, Sports" required>
                    </div>

                    <div class="form-group mb-3">

                        <label  for="status">Status <span class="text-danger">*</span></label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="active"  selected>Active</option>
                            <option value="inactive">Inactive</option>
                        </select>

                    </div>
                </div>


                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="saveCategoryBtn">Save</button>
                </div>


            </form>
        </div>
    </div>
</div>

<div class="modal fade"  id="updateCategoryModal" tabindex="-1" aria-labelledby="updateCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="updateCategoryModalLabel">Edit Category</h5>
                <button type="button" class="btn-close"   data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form id="updateCategoryForm" method="POST" autocomplete="off">

                @csrf
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="update_name">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="update_name" name="name" required>
                    </div>

                    <div class="form-group mb-3">
                        <label for="update_status">Status <span class="text-danger">*</span></label>
                        <select class="form-select" id="update_status" name="status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>


                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary"  id="updateCategoryBtn">Update</button>
                </div>

            </form>

        </div>
    </div>
</div>

@endsection


@push('script')
    <script src="{{ asset('admin/js/list.js') }}"></script>
@endpush