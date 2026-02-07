@extends('layouts.app')

@section('content')
<div class="card shadow-sm mx-auto" style="max-width: 800px;">
    <div class="card-header bg-white">
        <h4 class="mb-0 fw-bold">Create Product</h4>
    </div>
    <div class="card-body">
        <form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="mb-3">
                <label for="title" class="form-label fw-bold">Title</label>
                <input type="text" name="title" id="title" class="form-control" required>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label fw-bold">Description</label>
                <textarea name="description" id="description" class="form-control" rows="3"></textarea>
            </div>

            <div class="mb-3">
                <label for="price" class="form-label fw-bold">Price</label>
                <input type="number" step="0.01" name="price" id="price" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Images</label>
                <input type="file" class="filepond" name="images[]" multiple data-allow-reorder="true" data-max-file-size="3MB" data-max-files="10">
            </div>

            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                <a href="{{ route('products.index') }}" class="btn btn-secondary me-md-2">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Product</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const inputElement = document.querySelector('input[type="file"]');
    const form = document.querySelector('form');
    
    const pond = FilePond.create(inputElement, {
        storeAsFile: true,
        allowMultiple: true,
        allowReorder: true,
        imagePreviewHeight: 150,
    });

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const dataTransfer = new DataTransfer();
        const files = pond.getFiles();
        
        // Remove any existing hidden inputs
        document.querySelectorAll('input[name="image_order[]"]').forEach(el => el.remove());
        
        // Build order array and file list
        files.forEach(fileItem => {
            // Add order input
            const orderInput = document.createElement('input');
            orderInput.type = 'hidden';
            orderInput.name = 'image_order[]';
            orderInput.value = 'new';
            form.appendChild(orderInput);
            
            // Add file to new list
            dataTransfer.items.add(fileItem.file);
        });

        // Create hidden file input
        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'file';
        hiddenInput.name = 'images[]';
        hiddenInput.multiple = true;
        hiddenInput.style.display = 'none';
        hiddenInput.files = dataTransfer.files;
        form.appendChild(hiddenInput);

        // Remove original input to avoid duplicates
        const existingInputs = form.querySelectorAll('input[name="images[]"]');
        existingInputs.forEach(input => {
            if (input !== hiddenInput) {
                input.removeAttribute('name');
            }
        });

        this.submit();
    });
</script>
@endpush
