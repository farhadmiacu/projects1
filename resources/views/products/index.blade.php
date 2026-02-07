@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 text-gray-800">Products</h1>
    <a href="{{ route('products.create') }}" class="btn btn-primary">
        Add Product
    </a>
</div>

<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
    @foreach($products as $product)
    <div class="col">
        <div class="card h-100 shadow-sm">
            <div class="card-body">
                <h5 class="card-title fw-bold">{{ $product->title }}</h5>
                <p class="card-text text-muted mb-3">{{ Str::limit($product->description, 100) }}</p>
                <h6 class="card-subtitle mb-3 text-success fw-bold">${{ number_format($product->price, 2) }}</h6>
                
                <div class="row g-2 mb-3">
                    @foreach($product->images->take(3) as $image)
                    <div class="col-4">
                        <img src="{{ Storage::url($image->image_path) }}" class="img-fluid rounded object-fit-cover w-100" style="height: 80px;" alt="Product Image">
                    </div>
                    @endforeach
                    @if($product->images->count() > 3)
                    <div class="col-4">
                        <div class="d-flex align-items-center justify-content-center bg-light rounded text-secondary h-100 fw-bold">
                            +{{ $product->images->count() - 3 }}
                        </div>
                    </div>
                    @endif
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-warning">Edit</a>
                    <form action="{{ route('products.destroy', $product) }}" method="POST" onsubmit="return confirm('Are you sure?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endsection
