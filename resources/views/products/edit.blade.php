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

            <div class="mb-3">
                <label class="form-label fw-bold">Images</label>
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
    // Register plugins if not already registered globally
    // Assuming framework plugins are loaded in layout

    const inputElement = document.querySelector('input[type="file"]');
    const form = document.querySelector('form');

    const pond = FilePond.create(inputElement, {
        storeAsFile: true,
        allowMultiple: true,
        allowReorder: true,
        imagePreviewHeight: 150,
        
        // Load existing files
        files: [
            @foreach($product->images as $image)
            {
                source: "{{ Storage::url($image->image_path) }}",
                options: {
                    type: 'local',
                    metadata: {
                        id: {{ $image->id }},
                        poster: "{{ Storage::url($image->image_path) }}"
                    }
                }
            },
            @endforeach
        ],

        // Server configuration to fetch blobs for existing files
        server: {
            load: (source, load, error, progress, abort, headers) => {
                fetch(source)
                    .then(response => response.blob())
                    .then(load)
                    .catch(error);
            },
            // Disable other server actions as we handle them manually or via form submit
            process: null,
            revert: null,
            restore: null,
            fetch: null
        },

        // Hook to confirm deletion of existing images
        beforeRemoveFile: (item) => {
            const id = item.getMetadata('id');
            if (id) {
                return confirm('Are you sure you want to remove this existing image?');
            }
            return true;
        },

        // Check if removed file was existing -> call API
        onremovefile: (error, file) => {
            if (error) return;
            const id = file.getMetadata('id');
            if (id) {
                deleteImage(id);
            }
        }
    });

    // Handle form submission to exclude existing files from upload
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const dataTransfer = new DataTransfer();
        const files = pond.getFiles();
        
        // Remove any existing hidden inputs for image_order or images
        document.querySelectorAll('input[name="image_order[]"]').forEach(el => el.remove());
        
        // Create a new data transfer for new files only
        // AND build the order array
        files.forEach(fileItem => {
            const id = fileItem.getMetadata('id');
            const orderInput = document.createElement('input');
            orderInput.type = 'hidden';
            orderInput.name = 'image_order[]';
            
            if (id) {
                // Existing image
                orderInput.value = `existing_${id}`;
            } else {
                // New image
                orderInput.value = 'new';
                dataTransfer.items.add(fileItem.file);
            }
            form.appendChild(orderInput);
        });

        // Create a hidden file input specifically for the submission
        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'file';
        hiddenInput.name = 'images[]'; // This is what the controller expects
        hiddenInput.multiple = true;
        hiddenInput.style.display = 'none';
        hiddenInput.files = dataTransfer.files;

        // Append to form
        form.appendChild(hiddenInput);

        // Remove the name attribute from the FilePond input so it doesn't submit
        const existingInputs = form.querySelectorAll('input[name="images[]"]');
        existingInputs.forEach(input => {
            if (input !== hiddenInput) {
                input.removeAttribute('name');
            }
        });

        // Submit the form
        this.submit();
    });

    // API Call to delete image
    function deleteImage(id) {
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
            if (!data.success) {
                alert('Failed to delete image from server.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while deleting the image.');
        });
    }
</script>
@endpush
