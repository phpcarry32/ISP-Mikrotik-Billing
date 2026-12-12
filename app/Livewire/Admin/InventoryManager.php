<?php

namespace App\Livewire\Admin;

use App\Models\InventoryItem;
use App\Models\CustomerEquipment;
use Livewire\Component;
use Livewire\WithPagination;

class InventoryManager extends Component
{
    use WithPagination;

    // Filters & Pagination
    public string $search = '';
    public string $categoryFilter = '';
    public string $stockFilter = ''; // low, out, all
    public int $perPage = 15;

    // Modal state for Add/Edit Item
    public bool $showItemModal = false;
    public ?int $editingItemId = null;
    public string $name = '';
    public string $item_code = '';
    public string $category = 'onu';
    public string $brand = '';
    public string $model = '';
    public string $unit = 'pcs';
    public $purchase_price = 0;
    public $selling_price = 0;
    public $stock_quantity = 0;
    public $alert_quantity = 5;
    public $warranty_months = 12;
    public string $description = '';

    // Quick Stock Adjustment Modal
    public bool $showStockModal = false;
    public ?int $stockItemId = null;
    public string $stockItemName = '';
    public int $stockAdjustment = 0;
    public string $stockAdjustType = 'add'; // add, deduct

    protected $rules = [
        'name' => 'required|string|max:191',
        'category' => 'required|string|in:onu,router,fiber_cable,patch_cord,tj_box,splitter,media_converter,tool,other',
        'item_code' => 'nullable|string|max:100',
        'brand' => 'nullable|string|max:100',
        'model' => 'nullable|string|max:100',
        'unit' => 'required|string|max:20',
        'purchase_price' => 'required|numeric|min:0',
        'selling_price' => 'required|numeric|min:0',
        'stock_quantity' => 'required|integer|min:0',
        'alert_quantity' => 'required|integer|min:0',
        'warranty_months' => 'required|integer|min:0',
        'description' => 'nullable|string|max:500',
    ];

    public function mount()
    {
        // Every role the admin area admits may look at stock; changing it is narrower.
        if (! hasAccess(['Super Admin', 'Admin', 'Product Manager', 'Accountant', 'Tech'], ['manage-inventory', 'view-inventory'])) {
            abort(403);
        }
    }

    private function cannotManage(): bool
    {
        return abortIfNoAccess(['Super Admin', 'Admin'], ['manage-inventory'], 'You do not have permission to change inventory.');
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter()
    {
        $this->resetPage();
    }

    public function updatingStockFilter()
    {
        $this->resetPage();
    }

    public function openCreateModal()
    {
        if ($this->cannotManage()) {
            return;
        }

        $this->resetValidation();
        $this->reset([
            'editingItemId', 'name', 'item_code', 'brand', 'model', 
            'description', 'purchase_price', 'selling_price', 'stock_quantity'
        ]);
        $this->category = 'onu';
        $this->unit = 'pcs';
        $this->alert_quantity = 5;
        $this->warranty_months = 12;
        $this->showItemModal = true;
    }

    public function openEditModal(int $id)
    {
        if ($this->cannotManage()) {
            return;
        }

        $this->resetValidation();
        $item = InventoryItem::findOrFail($id);
        $this->editingItemId = $item->id;
        $this->name = $item->name;
        $this->item_code = $item->item_code ?? '';
        $this->category = $item->category;
        $this->brand = $item->brand ?? '';
        $this->model = $item->model ?? '';
        $this->unit = $item->unit;
        $this->purchase_price = $item->purchase_price;
        $this->selling_price = $item->selling_price;
        $this->stock_quantity = $item->stock_quantity;
        $this->alert_quantity = $item->alert_quantity;
        $this->warranty_months = $item->warranty_months;
        $this->description = $item->description ?? '';
        $this->showItemModal = true;
    }

    public function saveItem()
    {
        if ($this->cannotManage()) {
            return;
        }

        $this->validate();

        if ($this->editingItemId) {
            $item = InventoryItem::findOrFail($this->editingItemId);
            $item->update([
                'name' => $this->name,
                'item_code' => $this->item_code ?: null,
                'category' => $this->category,
                'brand' => $this->brand,
                'model' => $this->model,
                'unit' => $this->unit,
                'purchase_price' => $this->purchase_price,
                'selling_price' => $this->selling_price,
                'stock_quantity' => $this->stock_quantity,
                'alert_quantity' => $this->alert_quantity,
                'warranty_months' => $this->warranty_months,
                'description' => $this->description,
            ]);
            $this->dispatch('alert', ['type' => 'success', 'message' => 'Inventory item updated successfully.']);
        } else {
            InventoryItem::create([
                'name' => $this->name,
                'item_code' => $this->item_code ?: null,
                'category' => $this->category,
                'brand' => $this->brand,
                'model' => $this->model,
                'unit' => $this->unit,
                'purchase_price' => $this->purchase_price,
                'selling_price' => $this->selling_price,
                'stock_quantity' => $this->stock_quantity,
                'alert_quantity' => $this->alert_quantity,
                'warranty_months' => $this->warranty_months,
                'description' => $this->description,
                'status' => 'active',
            ]);
            $this->dispatch('alert', ['type' => 'success', 'message' => 'New inventory item added successfully.']);
        }

        $this->showItemModal = false;
    }

    public function openStockModal(int $id)
    {
        if ($this->cannotManage()) {
            return;
        }

        $item = InventoryItem::findOrFail($id);
        $this->stockItemId = $item->id;
        $this->stockItemName = $item->name;
        $this->stockAdjustment = 1;
        $this->stockAdjustType = 'add';
        $this->showStockModal = true;
    }

    public function updateStock()
    {
        if ($this->cannotManage()) {
            return;
        }

        $this->validate([
            'stockAdjustment' => 'required|integer|min:1',
        ]);

        $item = InventoryItem::findOrFail($this->stockItemId);
        if ($this->stockAdjustType === 'add') {
            $item->increment('stock_quantity', $this->stockAdjustment);
        } else {
            if ($item->stock_quantity < $this->stockAdjustment) {
                $this->addError('stockAdjustment', 'Deduction cannot exceed available stock.');
                return;
            }
            $item->decrement('stock_quantity', $this->stockAdjustment);
        }

        $this->showStockModal = false;
        $this->dispatch('alert', ['type' => 'success', 'message' => "Stock adjusted for {$item->name}."]);
    }

    public function deleteItem(int $id)
    {
        if ($this->cannotManage()) {
            return;
        }

        $item = InventoryItem::withCount('assignedEquipments')->findOrFail($id);
        if ($item->assigned_equipments_count > 0) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Cannot delete item that has active or assigned customer equipments.']);
            return;
        }

        $item->delete();
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Inventory item deleted.']);
    }

    public function render()
    {
        $query = InventoryItem::query();

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                  ->orWhere('brand', 'like', "%{$this->search}%")
                  ->orWhere('model', 'like', "%{$this->search}%")
                  ->orWhere('item_code', 'like', "%{$this->search}%");
            });
        }

        if ($this->categoryFilter) {
            $query->where('category', $this->categoryFilter);
        }

        if ($this->stockFilter === 'low') {
            $query->whereColumn('stock_quantity', '<=', 'alert_quantity')->where('stock_quantity', '>', 0);
        } elseif ($this->stockFilter === 'out') {
            $query->where('stock_quantity', '<=', 0);
        }

        $items = $query->withCount(['assignedEquipments as active_deployments' => function ($q) {
            $q->where('status', 'active');
        }])->orderBy('id', 'desc')->paginate($this->perPage);

        // Overall stats
        $stats = [
            'total_items' => InventoryItem::count(),
            'total_stock_qty' => InventoryItem::sum('stock_quantity'),
            'low_stock_count' => InventoryItem::whereColumn('stock_quantity', '<=', 'alert_quantity')->count(),
            'deployed_cpe' => CustomerEquipment::where('status', 'active')->count(),
        ];

        return view('livewire.admin.inventory-manager', [
            'items' => $items,
            'stats' => $stats,
        ])->layout('layouts.app');
    }
}
