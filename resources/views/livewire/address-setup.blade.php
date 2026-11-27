<div class="container-fluid px-3 py-2">
    <div class="row g-3">
        <!-- Edit / Create Form Panel -->
        <div class="col-lg-4 col-md-12">
            <div class="card card-outline card-success">
                <div class="card-header py-2">
                    <h3 class="card-title text-success fw-bold fs-6 mb-0 d-flex align-items-center">
                        <i class="bi bi-pencil-square me-2"></i>{{ $addressFieldId ? __('Edit Field') : __('Create Field') }}
                    </h3>
                </div>
                <div class="card-body p-3">
                    @if(auth()->user()->can('address-setup-create') || $addressFieldId)
                        <form wire:submit.prevent="submit" x-data="{ input_type: @entangle('input_type') }">
                            <!-- Field Label & Required Flag -->
                            <div class="row g-2 mb-2">
                                <div class="col-8">
                                    <label for="label" class="form-label small fw-semibold text-dark mb-1">
                                        {{ __('Label Name') }} <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" id="label" name="label" wire:model="label"
                                           class="form-control form-control-sm @error('label') is-invalid @enderror"
                                           placeholder="{{ __('e.g. Area, Road') }}">
                                    <x-error name="label" />
                                </div>
                                <div class="col-4">
                                    <label class="form-label small fw-semibold text-dark mb-1 d-block">{{ __('Required') }}</label>
                                    <div class="form-check form-switch pt-1">
                                        <input type="checkbox" id="required" class="form-check-input" wire:model="required" style="cursor: pointer;">
                                        <label for="required" class="form-check-label small text-muted">{{ __('Yes') }}</label>
                                    </div>
                                </div>
                            </div>

                            <!-- Colorful Options Bar: Previews Toggle Pills -->
                            <div class="d-flex flex-wrap gap-2 mb-2 p-2 bg-body-tertiary rounded-2 border">
                                <div class="form-check mb-0">
                                    <input type="checkbox" id="print_preview" class="form-check-input" wire:model="print_preview">
                                    <label for="print_preview" class="form-check-label small text-dark d-flex align-items-center">
                                        <i class="bi bi-printer text-success me-1"></i>{{ __('Receipt') }}
                                    </label>
                                </div>
                                <div class="form-check mb-0 ms-2">
                                    <input type="checkbox" id="complain_preview" class="form-check-input" wire:model="complain_preview">
                                    <label for="complain_preview" class="form-check-label small text-dark d-flex align-items-center">
                                        <i class="bi bi-exclamation-triangle text-warning me-1"></i>{{ __('Complain') }}
                                    </label>
                                </div>
                            </div>

                            <!-- Input Type Selector -->
                            <div class="mb-2">
                                <label for="input_type" class="form-label small fw-semibold text-dark mb-1">
                                    {{ __('Field Type') }}
                                </label>
                                <select id="input_type" class="form-select form-select-sm" wire:model="input_type" x-model="input_type">
                                    <option value="">{{ __('Select Type') }}</option>
                                    <option value="dropdown">{{ __('Dropdown / List') }}</option>
                                    <option value="text">{{ __('Input Text (Single Line)') }}</option>
                                    <option value="textarea">{{ __('Input Box (Multi Line)') }}</option>
                                </select>
                                <x-error name="input_type" />
                            </div>

                            <!-- Dropdown options manager -->
                            <div class="mb-2 p-2 bg-light rounded-2 border" x-show="input_type === 'dropdown'" x-cloak>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label for="dropdown_input" class="form-label small fw-semibold text-dark mb-0">
                                        <i class="bi bi-list-check text-info me-1"></i>{{ __('List Options') }}
                                    </label>
                                    <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.65rem;">{{ __('Enter to add') }}</span>
                                </div>
                                <div class="input-group input-group-sm mb-2">
                                    <input type="text" wire:model.defer="dropdown_input" wire:keydown.enter.prevent="addTypeToList" id="dropdown_input" class="form-control" placeholder="{{ __('Add option (e.g. Dhanmondi)') }}">
                                    <button type="button" class="btn btn-sm btn-success" wire:click="addTypeToList">
                                        <i class="bi bi-plus-lg"></i>
                                    </button>
                                </div>
                                <x-input-error for="dropdown_input" />

                                <!-- Added options list -->
                                @if (!empty($dropdown_list))
                                    <div class="d-flex flex-column gap-1" style="max-height: 200px; overflow-y: auto;">
                                        @foreach ($dropdown_list as $index => $type)
                                            @php
                                                $origName = array_search($type, $renamedOptions);
                                                $isRenamed = ($origName !== false);
                                            @endphp

                                            @if ($editingOptionIndex === $index)
                                                <!-- Inline Option Edit Input -->
                                                <div class="d-flex align-items-center gap-1 p-1 bg-white border border-success rounded-2 shadow-sm w-100 my-1" wire:key="opt-edit-{{ $index }}">
                                                    <input type="text"
                                                           wire:model.defer="editingOptionValue"
                                                           wire:keydown.enter.prevent="saveEditOption"
                                                           wire:keydown.escape="cancelEditOption"
                                                           class="form-control form-control-sm border-0 py-0"
                                                           style="font-size: 0.8rem;"
                                                           placeholder="{{ __('Correct spelling...') }}"
                                                           autofocus>
                                                    <button type="button" class="btn btn-xs btn-success px-2 py-0" wire:click="saveEditOption" title="{{ __('Confirm') }}">
                                                        <i class="bi bi-check-lg"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-xs btn-outline-secondary px-2 py-0" wire:click="cancelEditOption" title="{{ __('Cancel') }}">
                                                        <i class="bi bi-x-lg"></i>
                                                    </button>
                                                </div>
                                            @else
                                                <!-- Option Item Card -->
                                                <div class="d-flex align-items-center justify-content-between p-1 px-2 rounded-2 border bg-white shadow-xs" wire:key="opt-item-{{ $index }}-{{ $type }}" style="font-size: 0.8rem;">
                                                    <div class="d-flex align-items-center gap-1 text-truncate me-2">
                                                        <i class="bi bi-geo-alt-fill text-success" style="font-size: 0.72rem;"></i>
                                                        <span class="fw-semibold text-dark text-truncate">{{ $type }}</span>

                                                        @if ($isRenamed)
                                                            <span class="badge bg-warning-subtle text-dark border rounded-pill px-1" style="font-size: 0.62rem;" title="{{ __('Previous:') }} {{ $origName }}">
                                                                <i class="bi bi-clock-history me-1"></i>{{ __('Renamed') }}
                                                            </span>
                                                        @elseif ($addressFieldId)
                                                            @php $countInUse = $this->countTypeInUse($type); @endphp
                                                            @if ($countInUse > 0)
                                                                <span class="badge bg-success-subtle text-success border rounded-pill px-1.5" style="font-size: 0.65rem;" title="{{ $countInUse }} {{ __('customers') }}">
                                                                    <i class="bi bi-people me-1"></i>{{ $countInUse }}
                                                                </span>
                                                            @endif
                                                        @endif
                                                    </div>
                                                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                        <button type="button" class="btn btn-xs btn-outline-primary p-0 px-1" style="font-size: 0.7rem; line-height: 1.2;" wire:click="startEditOption({{ $index }})" title="{{ __('Edit') }}">
                                                            <i class="bi bi-pencil-fill"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-xs btn-outline-danger p-0 px-1" style="font-size: 0.7rem; line-height: 1.2;" wire:click="removeTypeFromList({{ $index }})" title="{{ __('Delete') }}">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif

                                <!-- Staged Merges Notice -->
                                @if (!empty($mergedOptions))
                                    <div class="mt-2">
                                        @foreach ($mergedOptions as $fromOpt => $toOpt)
                                            <div class="alert alert-warning py-1 px-2 small mb-1 border-0 d-flex justify-content-between align-items-center rounded-2" style="font-size: 0.75rem;">
                                                <span>
                                                    <i class="bi bi-arrow-right-short me-1"></i><strong>"{{ $fromOpt }}"</strong> &rarr; <strong>"{{ $toOpt }}"</strong>
                                                </span>
                                                <span class="badge bg-warning text-dark">{{ __('Pending') }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                <x-input-error for='dropdown_list' />
                            </div>

                            <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                                @if($addressFieldId)
                                    <button type="button" class="btn btn-xs btn-outline-secondary px-3 py-1" wire:click="cancelEdit">
                                        {{ __('Cancel') }}
                                    </button>
                                @endif
                                <button type="submit" class="btn btn-xs btn-success px-3 py-1 fw-semibold">
                                    <i class="bi bi-check2-circle me-1"></i>{{ __('Save') }}
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-shield-lock fs-2 d-block mb-2"></i>
                            {{ __('You do not have permission to manage Address Setup.') }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Address Fields List & Sort Panel -->
        <div class="col-lg-5 col-md-12">
            <div class="card card-outline card-primary">
                <div class="card-header py-2">
                    <h3 class="card-title text-primary fw-bold fs-6 mb-0 d-flex align-items-center">
                        <i class="bi bi-list-stars me-2"></i>{{ __('Address Fields & Preview') }}
                    </h3>
                </div>
                <div class="card-body p-3">
                    @if (!empty($addressFields))
                        <ul wire:sortable="updateSortOrderAddress" id="sortable-list" class="list-group mb-2 gap-1.5">
                            @foreach ($addressFields as $field)
                                <li wire:sortable.item="{{ $field['id'] }}" wire:key="field-{{ $field['id'] }}" class="list-group-item border rounded-2 p-1.5 px-2 shadow-xs bg-body-tertiary">
                                    <div class="row align-items-center g-2">
                                        <!-- Field Drag Handle & Label -->
                                        <div class="col-md-5 d-flex align-items-center gap-1.5">
                                            <i wire:sortable.handle class="bi bi-grid-3x2-gap text-muted" style="cursor: move; font-size: 0.85rem;"></i>
                                            <span class="fw-semibold text-dark small">{{ $field['label'] }}</span>
                                            @if ($field['required'] == 1)
                                                <span class="text-danger small">*</span>
                                            @endif
                                        </div>
                                        <!-- Preview element -->
                                        <div class="col-md-4">
                                            @if ($field['input_type'] == 'dropdown')
                                                <select class="form-select form-select-sm py-0" disabled style="font-size: 0.78rem; background-color: var(--bs-body-bg);">
                                                    @foreach ((json_decode($field['dropdown_list'], true) ?: []) as $type)
                                                        <option value="{{ $type }}">{{ $type }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <input type="text" class="form-control form-control-sm py-0" placeholder="{{ __($field['input_type']) }}" disabled style="font-size: 0.78rem; background-color: var(--bs-body-bg);">
                                            @endif
                                        </div>
                                        <!-- Action controls -->
                                        <div class="col-md-3 text-end d-flex justify-content-end align-items-center gap-1">
                                            <button type="button" class="btn btn-xs btn-outline-info p-0 px-1" style="border-radius: 4px; font-size: 0.75rem;" wire:click="openBatchModal('{{ $field['label'] }}')" title="{{ __('Fix / Replace in Customers') }}">
                                                <i class="bi bi-tools"></i>
                                            </button>

                                            @can('address-setup-edit')
                                                <button type="button" class="btn btn-xs btn-outline-success p-0 px-1" style="border-radius: 4px; font-size: 0.75rem;" wire:click="edit({{ $field['id'] }})" title="{{ __('Edit') }}">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>
                                            @endcan

                                            @can('address-setup-delete')
                                                <button type="button" class="btn btn-xs btn-outline-danger p-0 px-1" style="border-radius: 4px; font-size: 0.75rem;" wire:click="delete({{ $field['id'] }})" title="{{ __('Delete') }}">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            @endcan

                                            @if ($field['print_preview'] == 1)
                                                <span class="badge bg-success-subtle text-success border px-1 py-0.5" style="font-size: 0.65rem;" title="{{ __('Prints in receipt') }}">
                                                    <i class="bi bi-printer"></i>
                                                </span>
                                            @endif
                                            @if ($field['complain_preview'] == 1)
                                                <span class="badge bg-warning-subtle text-warning border px-1 py-0.5" style="font-size: 0.65rem;" title="{{ __('Shows in complain') }}">
                                                    <i class="bi bi-exclamation-triangle"></i>
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        <!-- Save Button -->
                        <div class="text-end">
                            <button type="button" class="btn btn-xs btn-primary px-3 py-1 fw-semibold" wire:click="saveSortOrderAddress">
                                <i class="bi bi-save me-1"></i>{{ __('Save Order') }}
                            </button>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-geo fs-2 d-block mb-2"></i>
                            {{ __('No address fields available. Create one to begin.') }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Receipt Layout Sorting Panel -->
        <div class="col-lg-3 col-md-12">
            <div class="card card-outline card-info">
                <div class="card-header py-2">
                    <h3 class="card-title text-info fw-bold fs-6 mb-0 d-flex align-items-center">
                        <i class="bi bi-receipt me-2"></i>{{ __('Receipt Section') }}
                    </h3>
                </div>
                <div class="card-body p-3">
                    <div class="text-muted small mb-2" style="font-size: 0.78rem;"><i class="bi bi-info-circle me-1"></i>{{ __('Drag fields to order how they print on receipt:') }}</div>
                    @if (!empty($receiptOrders))
                        <div wire:sortable="updateSortOrderReceipt" class="d-flex flex-column gap-1.5 mb-3">
                            @foreach ($receiptOrders as $field)
                                <div wire:sortable.item="{{ $field['id'] }}" wire:key="field-{{ $field['id'] }}" class="d-flex align-items-center gap-2 border rounded-2 p-1.5 px-2 bg-light shadow-xs" style="cursor: move;">
                                    <i wire:sortable.handle class="bi bi-grid-3x2-gap text-muted" style="font-size: 0.85rem;"></i>
                                    <span class="small fw-semibold text-dark">{{ $field['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                        <!-- Save Button -->
                        <div class="text-end">
                            <button type="button" class="btn btn-xs btn-info text-white px-3 py-1 fw-semibold w-100" wire:click="saveSortOrderReceipt">
                                <i class="bi bi-save me-1"></i>{{ __('Save Receipt Order') }}
                            </button>
                        </div>
                    @else
                        <p class="text-muted text-center py-3 small">{{ __('No receipt address fields available.') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Merge & Delete Option Modal -->
    @if ($mergeModalOpen)
        <div class="modal fade show" tabindex="-1" style="display: block; background: rgba(0,0,0,0.5);" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-warning-subtle text-dark border-bottom">
                        <h5 class="modal-title h6 fw-bold mb-0">
                            <i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>{{ __('Option In Use: Migrate Customers') }}
                        </h5>
                        <button type="button" class="btn-close" wire:click="closeMergeModal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="alert alert-warning border-0 small mb-3">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            {{ __('The option') }} <strong>"{{ $mergeFromOption }}"</strong> {{ __('is currently assigned to') }} <strong class="badge bg-dark">{{ $mergeCustomerCount }}</strong> {{ __('customer(s).') }}
                        </div>
                        <p class="small text-muted mb-3">
                            {{ __('To delete this option without losing customer addresses, select an existing option to migrate these customers to (will apply when you click Save):') }}
                        </p>
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark small">{{ __('Reassign customers to:') }}</label>
                            <select wire:model.defer="mergeToOption" class="form-select form-select-sm">
                                <option value="">-- {{ __('Select Destination Option') }} --</option>
                                @foreach ($dropdown_list as $opt)
                                    @if ($opt !== $mergeFromOption)
                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="closeMergeModal">{{ __('Cancel') }}</button>
                        <button type="button" class="btn btn-sm btn-warning fw-semibold px-3" wire:click="confirmMergeAndDelete">
                            <i class="bi bi-arrow-repeat me-1"></i>{{ __('Confirm Migration') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Batch Replace / Spellcheck Customer Address Modal -->
    @if ($batchModalOpen)
        <div class="modal fade show" tabindex="-1" style="display: block; background: rgba(0,0,0,0.5);" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-success text-white border-bottom">
                        <h5 class="modal-title h6 fw-bold mb-0">
                            <i class="bi bi-tools me-2"></i>{{ __('Fix / Replace Customer Address') }}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" wire:click="closeBatchModal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <p class="small text-muted mb-3">
                            {{ __('Find any misspelled address and replace it with the correct spelling across all customers simultaneously.') }}
                        </p>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark small">{{ __('Select Address Field') }}</label>
                            <select wire:model.live="batchFieldLabel" class="form-select form-select-sm">
                                <option value="">-- {{ __('Select Field') }} --</option>
                                @foreach ($addressFields as $f)
                                    <option value="{{ $f['label'] }}">{{ $f['label'] }} ({{ ucfirst($f['input_type']) }})</option>
                                @endforeach
                            </select>
                            <x-input-error for="batchFieldLabel" />
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark small">{{ __('Current / Misspelled Value') }}</label>
                            <input type="text" wire:model.live.debounce.300ms="batchOldValue" class="form-control form-control-sm" placeholder="{{ __('e.g. Dahnmondi') }}">
                            <x-input-error for="batchOldValue" />

                            @if (!is_null($batchMatchCount))
                                <div class="mt-2 small">
                                    @if ($batchMatchCount > 0)
                                        <div class="alert alert-success py-1 px-2 mb-0 border-0">
                                            <i class="bi bi-check-circle-fill me-1"></i><strong>{{ $batchMatchCount }}</strong> {{ __('customer(s) found with this exact address.') }}
                                        </div>
                                    @else
                                        <div class="alert alert-secondary py-1 px-2 mb-0 border-0 text-muted">
                                            <i class="bi bi-info-circle me-1"></i>{{ __('No customers currently have this address.') }}
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark small">{{ __('New / Correct Spelling') }}</label>
                            <input type="text" wire:model.defer="batchNewValue" class="form-control form-control-sm" placeholder="{{ __('e.g. Dhanmondi') }}">
                            <x-input-error for="batchNewValue" />
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="closeBatchModal">{{ __('Cancel') }}</button>
                        <button type="button" class="btn btn-sm btn-success fw-semibold px-4" wire:click="executeBatchReplace">
                            <i class="bi bi-check2-circle me-1"></i>{{ __('Update All Customers') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
