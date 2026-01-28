<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    <x-slot name="breadcrumbsData">
        <x-breadcrumbs :breadcrumbs="$breadcrumbs" />
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="card">
            <div class="card-header flex justify-between items-center">
                <h3 class="card-title">{{ __('Active Integrations') }}</h3>
                <button class="btn btn-primary" data-modal-target="addIntegrationModal">
                    <x-icon name="lucide:plus" class="w-4 h-4 mr-2" />
                    {{ __('Add Integration') }}
                </button>
            </div>
            <div class="card-body">
                <div class="space-y-4">
                    @foreach ($integrations as $integration)
                        <div class="p-4 border rounded-lg dark:border-gray-700">
                            <div class="flex items-center justify-between mb-2">
                                <h4 class="font-semibold">{!! $integration->name !!}</h4>
                                <span class="badge {{ $integration->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                                    {{ $integration->status_label }}
                                </span>
                            </div>
                            <p class="text-sm text-gray-500 mb-3">{!! $integration->description !!}</p>
                            <div class="flex gap-2">
                                <button onclick="testIntegration({{ $integration->id }})"
                                        class="btn btn-sm btn-secondary">
                                    {{ __('Test Connection') }}
                                </button>
                                <button onclick="syncIntegration({{ $integration->id }})"
                                        class="btn btn-sm btn-primary">
                                    {{ __('Sync Now') }}
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ __('API Endpoint Tester') }}</h3>
            </div>
            <div class="card-body">
                <form id="endpointTestForm" class="space-y-4">
                    <div class="form-group">
                        <label for="testUrl">{{ __('Endpoint URL') }}</label>
                        <input type="url" name="url" id="testUrl" class="form-control"
                               placeholder="https://api.example.com/endpoint" />
                    </div>
                    <div class="form-group">
                        <label for="testMethod">{{ __('HTTP Method') }}</label>
                        <select name="method" id="testMethod" class="form-control">
                            <option value="GET">GET</option>
                            <option value="POST">POST</option>
                            <option value="PUT">PUT</option>
                            <option value="DELETE">DELETE</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="testPayload">{{ __('Request Body (JSON)') }}</label>
                        <textarea name="payload" id="testPayload" class="form-control" rows="4"
                                  placeholder='{"key": "value"}'></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-full">
                        {{ __('Send Request') }}
                    </button>
                </form>

                <div id="testResult" class="mt-4 hidden">
                    <h5 class="font-semibold mb-2">{{ __('Response') }}</h5>
                    <pre class="bg-gray-100 dark:bg-gray-800 p-4 rounded-lg overflow-auto max-h-64"></pre>
                </div>
            </div>
        </div>

        <div class="card lg:col-span-2">
            <div class="card-header">
                <h3 class="card-title">{{ __('Webhook Configuration') }}</h3>
            </div>
            <div class="card-body">
                <form id="webhookForm" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="form-group">
                        <label for="webhookUrl">{{ __('Webhook URL') }}</label>
                        <input type="url" name="webhook_url" id="webhookUrl" class="form-control"
                               placeholder="https://your-server.com/webhook" />
                    </div>
                    <div class="form-group">
                        <label for="webhookEvent">{{ __('Trigger Event') }}</label>
                        <select name="event" id="webhookEvent" class="form-control">
                            <option value="user.created">{{ __('User Created') }}</option>
                            <option value="user.updated">{{ __('User Updated') }}</option>
                            <option value="post.published">{{ __('Post Published') }}</option>
                            <option value="order.completed">{{ __('Order Completed') }}</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" class="btn btn-primary">
                            {{ __('Save Webhook') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card lg:col-span-2">
            <div class="card-header">
                <h3 class="card-title">{{ __('Integration Logs') }}</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>{{ __('Integration') }}</th>
                                <th>{{ __('Event') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Response') }}</th>
                                <th>{{ __('Timestamp') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($integrations as $integration)
                                <tr>
                                    <td>{!! $integration->name !!}</td>
                                    <td>sync</td>
                                    <td>
                                        <span class="badge bg-green-100 text-green-800">success</span>
                                    </td>
                                    <td class="max-w-xs truncate">{!! $integration->last_response !!}</td>
                                    <td>{{ $integration->last_sync_at?->format('M d, Y H:i') ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.getElementById('endpointTestForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);

            const response = await fetch('{{ route("admin.integrations.fetch") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    endpoint: formData.get('url'),
                    method: formData.get('method'),
                    data: JSON.parse(formData.get('payload') || '{}')
                })
            });

            const result = await response.json();
            const resultDiv = document.getElementById('testResult');
            resultDiv.classList.remove('hidden');
            resultDiv.querySelector('pre').textContent = JSON.stringify(result, null, 2);
        });

        async function testIntegration(id) {
            const response = await fetch(`/admin/integrations/${id}/test`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            });
            const result = await response.json();
            alert(result.reachable ? 'Connection successful!' : 'Connection failed!');
        }

        async function syncIntegration(id) {
            const response = await fetch(`/admin/integrations/${id}/sync`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            });
            const result = await response.json();
            alert('Sync completed!');
            window.location.reload();
        }
    </script>
    @endpush
</x-layouts.backend-layout>
