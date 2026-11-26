<x-app-layout>
    <x-slot name="header">{{ __('Icons') }}</x-slot>
    <section class="card icon-catalog" x-data="iconCatalog(@js($icons))" aria-label="{{ __('Icon library') }}">
        <div class="card-header border-bottom py-3">
            <h2 class="h5 mb-1">{{ __('Bootstrap Icons') }}</h2>
            <p class="text-body-secondary mb-0">{{ __('Select an icon to copy its CSS class.') }}</p>
        </div>
        <div class="card-body">
            <div class="row g-3 align-items-end mb-4">
                <div class="col-md-8">
                    <label for="icon-search" class="form-label">{{ __('Search icons') }}</label>
                    <input id="icon-search" type="search" class="form-control" x-model.debounce.150ms="search"
                        @input="limit = 96" placeholder="{{ __('For example: router, person, receipt') }}" autocomplete="off">
                </div>
                <div class="col-md-4">
                    <label for="icon-category" class="form-label">{{ __('Category') }}</label>
                    <select id="icon-category" class="form-select" x-model="category" @change="limit = 96">
                        <option value="all">{{ __('All icons') }}</option>
                        <option value="network">{{ __('Network') }}</option>
                        <option value="people">{{ __('People') }}</option>
                        <option value="billing">{{ __('Billing') }}</option>
                        <option value="system">{{ __('System') }}</option>
                    </select>
                </div>
            </div>
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                <p class="text-body-secondary small mb-0"><span x-text="filtered.length">{{ count($icons) }}</span> {{ __('icons') }}</p>
                <p class="text-success small mb-0" role="status" aria-live="polite" x-text="message"></p>
            </div>
            <div class="icon-catalog-grid">
                <template x-for="name in filtered.slice(0, limit)" :key="name">
                    <button type="button" class="icon-catalog-item" @click="copy(name)" :aria-label="'{{ __('Copy') }} bi bi-' + name">
                        <i :class="'bi bi-' + name" aria-hidden="true"></i>
                        <span x-text="name"></span>
                    </button>
                </template>
            </div>
            <div class="py-5 text-center" x-show="filtered.length === 0" x-cloak>
                <p class="mb-3">{{ __('No icons match your search.') }}</p>
                <button type="button" class="btn btn-outline-primary" @click="search = ''; category = 'all'; limit = 96">{{ __('Reset search') }}</button>
            </div>
            <div class="text-center mt-4" x-show="filtered.length > limit" x-cloak>
                <button type="button" class="btn btn-outline-primary" @click="limit += 96">{{ __('Show more icons') }}</button>
            </div>
            <noscript><p>{{ __('Enable JavaScript to browse and search the icon library.') }}</p></noscript>
        </div>
    </section>
</x-app-layout>
