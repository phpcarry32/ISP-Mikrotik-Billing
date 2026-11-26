<div class="isp-page-search" x-data="adminNavigationSearch()" x-id="['page-search', 'page-results']" @click.outside="open = false">
    <label class="visually-hidden" :for="$id('page-search')">{{ __('Find a page') }}</label>
    <i class="bi bi-search isp-search-icon" aria-hidden="true"></i>
    <input :id="$id('page-search')" type="search" placeholder="{{ __('Find a page') }}" autocomplete="off"
        x-model.debounce.100ms="query" @input="selected = 0; open = true" @focus="refresh(); open = query.length > 0"
        @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="choose()" @keydown.escape.prevent.stop="open = false"
        role="combobox" aria-autocomplete="list" :aria-expanded="open && query.trim().length > 0" :aria-controls="$id('page-results')"
        :aria-activedescendant="open && matches.length ? $id('page-results') + '-' + selected : null">
    <div class="isp-search-results" x-show="open && query.trim().length > 0" x-cloak>
        <ul :id="$id('page-results')" role="listbox" aria-label="{{ __('Matching pages') }}">
            <template x-for="(item, index) in matches" :key="item.url">
                <li role="option" :id="$id('page-results') + '-' + index" :aria-selected="index === selected">
                    <a :href="item.url" @click.prevent="go(item.url)" :class="{ 'selected': index === selected }" tabindex="-1"><span x-text="item.label"></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                </li>
            </template>
            <li class="isp-search-empty" x-show="matches.length === 0">{{ __('No matching pages') }}</li>
        </ul>
    </div>
</div>
