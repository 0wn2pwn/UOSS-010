<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    <x-slot name="breadcrumbsData">
        <x-breadcrumbs :breadcrumbs="$breadcrumbs" />
    </x-slot>

    <div class="grid grid-cols-1 gap-6">
        <div class="card">
            <div class="card-header flex justify-between items-center">
                <h3 class="card-title">{{ __('Documents') }}</h3>
                <button class="btn btn-primary" data-modal-target="uploadModal">
                    <x-icon name="lucide:upload" class="w-4 h-4 mr-2" />
                    {{ __('Upload Document') }}
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Owner') }}</th>
                                <th>{{ __('Category') }}</th>
                                <th>{{ __('Size') }}</th>
                                <th>{{ __('Created') }}</th>
                                <th>{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($documents as $document)
                                <tr>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <x-icon name="lucide:file-text" class="w-5 h-5 text-gray-400" />
                                            <span>{!! $document->title !!}</span>
                                        </div>
                                    </td>
                                    <td>{!! $document->owner->full_name !!}</td>
                                    <td>
                                        @if ($document->category)
                                            <span class="badge">{!! $document->category->name !!}</span>
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                    <td>{{ $document->file_size_formatted }}</td>
                                    <td>{{ $document->created_at->format('M d, Y') }}</td>
                                    <td>
                                        <div class="flex gap-2">
                                            <a href="{{ route('admin.documents.download', ['path' => $document->file_path]) }}"
                                               class="btn btn-sm btn-secondary">
                                                <x-icon name="lucide:download" class="w-4 h-4" />
                                            </a>
                                            <button class="btn btn-sm btn-danger"
                                                    onclick="deleteDocument({{ $document->id }})">
                                                <x-icon name="lucide:trash-2" class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ __('Document Preview') }}</h3>
            </div>
            <div class="card-body">
                <div id="previewContent" class="prose max-w-none">
                    <p class="text-gray-400">{{ __('Select a document to preview its content.') }}</p>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ __('Recent Activity') }}</h3>
            </div>
            <div class="card-body">
                <ul class="space-y-3">
                    @foreach ($documents->take(5) as $doc)
                        <li class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg">
                            <div class="flex-shrink-0">
                                <x-icon name="lucide:file" class="w-5 h-5 text-blue-500" />
                            </div>
                            <div class="flex-grow">
                                <p class="font-medium">{!! $doc->title !!}</p>
                                <p class="text-sm text-gray-500">{!! $doc->description !!}</p>
                            </div>
                            <div class="text-sm text-gray-400">
                                {{ $doc->updated_at->diffForHumans() }}
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function deleteDocument(id) {
            if (confirm('{{ __("Are you sure you want to delete this document?") }}')) {
                fetch(`/admin/documents/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                }).then(response => {
                    if (response.ok) {
                        window.location.reload();
                    }
                });
            }
        }

        async function previewDocument(path) {
            const response = await fetch(`/admin/documents/preview?file=${encodeURIComponent(path)}`);
            const data = await response.json();
            document.getElementById('previewContent').innerHTML = data.content;
        }
    </script>
    @endpush
</x-layouts.backend-layout>
