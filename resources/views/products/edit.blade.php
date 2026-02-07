@extends('layouts.app')

@section('content')
<div class="card shadow-sm mx-auto" style="max-width: 800px;">
    <div class="card-header bg-white">
        <h4 class="mb-0 fw-bold">Edit Product</h4>
    </div>
    <div class="card-body">
        <form action="{{ route('products.update', $product) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label for="title" class="form-label fw-bold">Title</label>
                <input type="text" name="title" id="title" value="{{ $product->title }}" class="form-control" required>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label fw-bold">Description</label>
                <textarea name="description" id="description" class="form-control" rows="3">{{ $product->description }}</textarea>
            </div>

            <div class="mb-3">
                <label for="price" class="form-label fw-bold">Price</label>
                <input type="number" step="0.01" name="price" id="price" value="{{ $product->price }}" class="form-control" required>
            </div>

            <div class="mb-4">
                <label class="form-label fw-bold">Current Images</label>
                <div class="row row-cols-2 row-cols-md-3 g-3" id="current-images-container">
                    @foreach($product->images as $image)
                    <div class="col position-relative group" id="image-{{ $image->id }}">
                        <div class="card h-100 border-0">
                            <img src="{{ Storage::url($image->image_path) }}" class="card-img-top rounded shadow-sm object-fit-cover" style="height: 150px;" alt="Product Image">
                            <button type="button" onclick="deleteImage({{ $image->id }})" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1 rounded-circle" style="width: 24px; height: 24px; padding: 0; display: flex; align-items: center; justify-content: center;">
                                &times;
                            </button>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Add New Images</label>
                <input type="file" class="filepond" name="images[]" multiple data-allow-reorder="true" data-max-file-size="3MB" data-max-files="10">
            </div>

            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                <a href="{{ route('products.index') }}" class="btn btn-secondary me-md-2">Cancel</a>
                <button type="submit" class="btn btn-primary">Update Product</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    // FilePond setup for new uploads
    const inputElement = document.querySelector('input[type="file"]');
    const pond = FilePond.create(inputElement, {
        storeAsFile: true,
    });

    // Delete existing image function
    function deleteImage(id) {
        if (!confirm('Are you sure you want to remove this image?')) return;

        fetch(`/product-images/${id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById(`image-${id}`).remove();
                
                const container = document.getElementById('current-images-container');
                if (container.children.length === 0) {
                    container.innerHTML = '<p class="text-muted fst-italic col-12">No images uploaded.</p>';
                }
            } else {
                alert('Failed to delete image.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while deleting the image.');
        });
    }
</script>
@endpush
