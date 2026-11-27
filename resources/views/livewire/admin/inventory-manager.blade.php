<div class="container-fluid px-3 py-2">
    <!-- Top Stats Row -->
    <div class="row g-2 mb-3">
        <div class="col-6 col-md-3">
            <div class="info-box shadow-none border py-2 mb-0">
                <span class="info-box-icon text-bg-primary rounded"><i class="bi bi-box-seam"></i></span>
                <div class="info-box-content py-0">
                    <span class="info-box-text text-muted small">{{ __('Total Items') }}</span>
                    <span class="info-box-number fs-6">{{ number_format($stats['total_items']) }}</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="info-box shadow-none border py-2 mb-0">
                <span class="info-box-icon text-bg-success rounded"><i class="bi bi-layers"></i></span>
                <div class="info-box-content py-0">
                    <span class="info-box-text text-muted small">{{ __('Stock Units Available') }}</span>
                    <span class="info-box-number fs-6">{{ number_format($stats['total_stock_qty']) }}</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="info-box shadow-none border py-2 mb-0">
                <span class="info-box-icon text-bg-warning text-white rounded"><i class="bi bi-exclamation-triangle"></i></span>
                <div class="info-box-content py-0">
                    <span class="info-box-text text-muted small">{{ __('Low Stock Items') }}</span>
                    <span class="info-box-number fs-6 text-warning">{{ number_format($stats['low_stock_count']) }}</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="info-box shadow-none border py-2 mb-0">
                <span class="info-box-icon text-bg-info rounded"><i class="bi bi-hdd-network"></i></span>
                <div class="info-box-content py-0">
                    <span class="info-box-text text-muted small">{{ __('Deployed CPEs') }}</span>
                    <span class="info-box-number fs-6">{{ number_format($stats['deployed_cpe']) }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Card -->
    <div class="card card-outline card-primary shadow-sm mb-3">
        <div class="card-header py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h3 class="card-title text-primary fw-bold fs-6 mb-0 d-flex align-items-center">
                <i class="bi bi-boxes me-2"></i>{{ __('Hardware & Equipment Inventory') }}
            </h3>
            <div class="d-flex align-items-center gap-2">
                <button wire:click="openCreateModal" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-circle me-1"></i>{{ __('Add New Item') }}
                </button>
            </div>
        </div>

        <!-- Filter Toolbar -->
        <div class="card-body p-2 border-bottom bg-light">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="{{ __('Search item, brand, model, SKU...') }}">
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <select wire:model.live="categoryFilter" class="form-select form-select-sm">
                        <option value="">{{ __('All Categories') }}</option>
                        <option value="onu">ONU / ONT</option>
                        <option value="router">WiFi Router</option>
                        <option value="fiber_cable">Fiber Drop Cable</option>
                        <option value="patch_cord">Patch Cord</option>
                        <option value="tj_box">TJ Box / Rosette</option>
                        <option value="splitter">PLC Splitter</option>
                        <option value="media_converter">Media Converter (MC)</option>
                        <option value="tool">Splicer & Tools</option>
                        <option value="other">Other Accessories</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <select wire:model.live="stockFilter" class="form-select form-select-sm">
                        <option value="">{{ __('All Stock Levels') }}</option>
                        <option value="low">{{ __('Low Stock Alerts') }}</option>
                        <option value="out">{{ __('Out of Stock (0)') }}</option>
                    </select>
                </div>
                <div class="col-12 col-md-2 text-end">
                    <span class="text-muted small">{{ __('Total:') }} <strong>{{ $items->total() }}</strong></span>
                </div>
            </div>
        </div>

        <!-- Inventory Items Table -->
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 text-nowrap">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 50px;">#</th>
                        <th>{{ __('Item Name & Code') }}</th>
                        <th>{{ __('Category') }}</th>
                        <th>{{ __('Brand / Model') }}</th>
                        <th class="text-center">{{ __('Stock Available') }}</th>
                        <th class="text-center">{{ __('In-Field (Deployed)') }}</th>
                        <th class="text-end">{{ __('Purchase Rate') }}</th>
                        <th class="text-end">{{ __('Selling Price') }}</th>
                        <th class="text-center">{{ __('Warranty') }}</th>
                        <th class="text-center pe-3" style="width: 120px;">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $index => $item)
                        <tr>
                            <td class="ps-3 text-muted">{{ $items->firstItem() + $index }}</td>
                            <td>
                                <div class="fw-bold text-dark">{{ $item->name }}</div>
                                @if($item->item_code)
                                    <small class="text-muted"><i class="bi bi-upc me-1"></i>{{ $item->item_code }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-secondary-subtle text-secondary border text-uppercase" style="font-size: 0.72rem;">
                                    {{ str_replace('_', ' ', $item->category) }}
                                </span>
                            </td>
                            <td>
                                <div>{{ $item->brand ?: '-' }}</div>
                                <small class="text-muted">{{ $item->model }}</small>
                            </td>
                            <td class="text-center">
                                @if($item->stock_quantity <= 0)
                                    <span class="badge text-bg-danger">{{ __('Out of Stock') }} (0)</span>
                                @elseif($item->stock_quantity <= $item->alert_quantity)
                                    <span class="badge text-bg-warning text-white">{{ $item->stock_quantity }} {{ $item->unit }} (Low)</span>
                                @else
                                    <span class="badge text-bg-success">{{ $item->stock_quantity }} {{ $item->unit }}</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge text-bg-info">{{ $item->active_deployments }} {{ __('Active') }}</span>
                            </td>
                            <td class="text-end font-monospace">
                                ৳{{ number_format($item->purchase_price, 2) }}
                            </td>
                            <td class="text-end font-monospace text-success fw-bold">
                                ৳{{ number_format($item->selling_price, 2) }}
                            </td>
                            <td class="text-center">
                                <small class="text-muted">{{ $item->warranty_months }} {{ __('Mo') }}</small>
                            </td>
                            <td class="text-center pe-3">
                                <div class="btn-group btn-group-sm">
                                    <button wire:click="openStockModal({{ $item->id }})" class="btn btn-outline-success" title="{{ __('Adjust Stock') }}">
                                        <i class="bi bi-plus-slash-minus"></i>
                                    </button>
                                    <button wire:click="openEditModal({{ $item->id }})" class="btn btn-outline-primary" title="{{ __('Edit') }}">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <button wire:click="deleteItem({{ $item->id }})" wire:confirm="{{ __('Are you sure you want to delete this inventory item?') }}" class="btn btn-outline-danger" title="{{ __('Delete') }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-1 text-secondary"></i>
                                {{ __('No inventory items found. Click "Add New Item" to populate stock.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($items->hasPages())
            <div class="card-footer py-2 bg-light">
                {{ $items->links() }}
            </div>
        @endif
    </div>

    <!-- Modal: Add / Edit Item -->
    @if($showItemModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5);" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <div class="modal-header py-2 bg-primary text-white">
                        <h5 class="modal-title fs-6 fw-bold">
                            <i class="bi bi-box-seam me-2"></i>{{ $editingItemId ? __('Edit Inventory Item') : __('Add New Hardware / Item') }}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" wire:click="$set('showItemModal', false)"></button>
                    </div>
                    <form wire:submit.prevent="saveItem">
                        <div class="modal-body p-3">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold mb-1">{{ __('Item Name') }} <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="name" class="form-control form-control-sm @error('name') is-invalid @enderror" placeholder="e.g. VSOL 1-Port GPON ONU">
                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold mb-1">{{ __('Item Code / SKU') }}</label>
                                    <input type="text" wire:model="item_code" class="form-control form-control-sm" placeholder="e.g. ONU-V2801SG">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold mb-1">{{ __('Category') }} <span class="text-danger">*</span></label>
                                    <select wire:model="category" class="form-select form-select-sm">
                                        <option value="onu">ONU / ONT</option>
                                        <option value="router">WiFi Router</option>
                                        <option value="fiber_cable">Fiber Drop Cable</option>
                                        <option value="patch_cord">Patch Cord</option>
                                        <option value="tj_box">TJ Box / Rosette</option>
                                        <option value="splitter">PLC Splitter</option>
                                        <option value="media_converter">Media Converter (MC)</option>
                                        <option value="tool">Splicer & Tools</option>
                                        <option value="other">Other Accessories</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold mb-1">{{ __('Brand') }}</label>
                                    <input type="text" wire:model="brand" class="form-control form-control-sm" placeholder="e.g. VSOL / TP-Link / Huawei">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold mb-1">{{ __('Model No') }}</label>
                                    <input type="text" wire:model="model" class="form-control form-control-sm" placeholder="e.g. V2801SG / Archer C6">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold mb-1">{{ __('Unit') }}</label>
                                    <select wire:model="unit" class="form-select form-select-sm">
                                        <option value="pcs">Pieces (pcs)</option>
                                        <option value="meter">Meter (m)</option>
                                        <option value="roll">Roll</option>
                                        <option value="box">Box</option>
                                        <option value="set">Set</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold mb-1">{{ __('Purchase Rate (৳)') }}</label>
                                    <input type="number" step="0.01" wire:model="purchase_price" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold mb-1">{{ __('Selling Price (৳)') }}</label>
                                    <input type="number" step="0.01" wire:model="selling_price" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold mb-1">{{ __('Current Stock Qty') }}</label>
                                    <input type="number" wire:model="stock_quantity" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold mb-1">{{ __('Low Alert Qty') }}</label>
                                    <input type="number" wire:model="alert_quantity" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold mb-1">{{ __('Warranty (Months)') }}</label>
                                    <input type="number" wire:model="warranty_months" class="form-control form-control-sm" placeholder="12">
                                </div>
                                <div class="col-md-9">
                                    <label class="form-label small fw-bold mb-1">{{ __('Description / Notes') }}</label>
                                    <input type="text" wire:model="description" class="form-control form-control-sm" placeholder="Specification details or supplier info">
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer py-2 bg-light">
                            <button type="button" class="btn btn-sm btn-secondary" wire:click="$set('showItemModal', false)">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-sm btn-primary">
                                <i class="bi bi-check2-circle me-1"></i>{{ $editingItemId ? __('Save Changes') : __('Add Item') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal: Stock Adjustment -->
    @if($showStockModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5);" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered modal-sm">
                <div class="modal-content">
                    <div class="modal-header py-2 bg-dark text-white">
                        <h5 class="modal-title fs-6 fw-bold">
                            <i class="bi bi-plus-slash-minus me-2"></i>{{ __('Stock Adjustment') }}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" wire:click="$set('showStockModal', false)"></button>
                    </div>
                    <form wire:submit.prevent="updateStock">
                        <div class="modal-body p-3">
                            <div class="mb-2">
                                <label class="form-label small text-muted mb-0">{{ __('Item:') }}</label>
                                <div class="fw-bold text-dark">{{ $stockItemName }}</div>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold mb-1">{{ __('Action') }}</label>
                                <select wire:model="stockAdjustType" class="form-select form-select-sm">
                                    <option value="add">{{ __('Stock In (Add +)') }}</option>
                                    <option value="deduct">{{ __('Stock Out (Deduct -)') }}</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold mb-1">{{ __('Quantity') }}</label>
                                <input type="number" wire:model="stockAdjustment" min="1" class="form-control form-control-sm @error('stockAdjustment') is-invalid @enderror">
                                @error('stockAdjustment') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="modal-footer py-2 bg-light">
                            <button type="button" class="btn btn-sm btn-secondary" wire:click="$set('showStockModal', false)">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-sm btn-primary">{{ __('Update Stock') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
