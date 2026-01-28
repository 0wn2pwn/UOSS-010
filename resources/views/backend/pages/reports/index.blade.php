<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    <x-slot name="breadcrumbsData">
        <x-breadcrumbs :breadcrumbs="$breadcrumbs" />
    </x-slot>

    <div class="grid grid-cols-1 gap-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ __('Analytics Dashboard') }}</h3>
            </div>
            <div class="card-body">
                <form id="reportForm" class="flex gap-4 mb-6">
                    <div class="form-group">
                        <label for="date_from">{{ __('From Date') }}</label>
                        <input type="date" name="date_from" id="date_from" class="form-control" />
                    </div>
                    <div class="form-group">
                        <label for="date_to">{{ __('To Date') }}</label>
                        <input type="date" name="date_to" id="date_to" class="form-control" />
                    </div>
                    <div class="form-group">
                        <label for="group_by">{{ __('Group By') }}</label>
                        <select name="group_by" id="group_by" class="form-control">
                            <option value="day">{{ __('Day') }}</option>
                            <option value="week">{{ __('Week') }}</option>
                            <option value="month">{{ __('Month') }}</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">{{ __('Generate Report') }}</button>
                </form>

                <div id="reportResults"></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ __('Search Logs') }}</h3>
            </div>
            <div class="card-body">
                <form id="searchForm" class="flex gap-4 mb-6">
                    <div class="form-group flex-grow">
                        <input type="text" name="q" id="searchQuery" class="form-control" placeholder="{{ __('Enter search term...') }}" />
                    </div>
                    <button type="submit" class="btn btn-secondary">{{ __('Search') }}</button>
                </form>

                <div id="searchResults"></div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.getElementById('reportForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const response = await fetch('{{ route("admin.reports.analytics") }}?' + new URLSearchParams(formData));
            const data = await response.json();
            document.getElementById('reportResults').innerHTML = renderResults(data);
        });

        document.getElementById('searchForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const query = document.getElementById('searchQuery').value;
            const response = await fetch('{{ route("admin.reports.search") }}?q=' + encodeURIComponent(query));
            const data = await response.json();
            document.getElementById('searchResults').innerHTML = renderSearchResults(data.results);
        });

        function renderResults(data) {
            let html = '<table class="table"><thead><tr><th>Period</th><th>Total</th></tr></thead><tbody>';
            data.data.forEach(item => {
                html += `<tr><td>${item.period}</td><td>${item.total}</td></tr>`;
            });
            html += '</tbody></table>';
            return html;
        }

        function renderSearchResults(results) {
            let html = '<ul class="list-group">';
            results.forEach(item => {
                html += `<li class="list-group-item">${item.description}</li>`;
            });
            html += '</ul>';
            return html;
        }
    </script>
    @endpush
</x-layouts.backend-layout>
