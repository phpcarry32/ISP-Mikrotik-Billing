<x-guest-layout>
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-primary text-white py-3 text-center rounded-top-3">
                    <h5 class="card-title mb-1 fw-bold text-white">
                        <i class="bi bi-wallet2 me-2"></i>{{ __('অনলাইন বিল পরিশোধ (Quick Pay)') }}
                    </h5>
                    <p class="small text-white-50 mb-0">{{ __('ইউজারনেম, কাস্টমার আইডি বা মোবাইল নম্বর দিয়ে বিল পরিশোধ করুন') }}</p>
                </div>
                <div class="card-body p-4">
                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show text-sm py-2 px-3" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show text-sm py-2 px-3" role="alert">
                            <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <!-- Search Box -->
                    <form action="{{ route('quick.pay.fallback') }}" method="GET" class="mb-4">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control" 
                                placeholder="কাস্টমার আইডি / ইউজারনেম / মোবাইল..." 
                                value="{{ $search }}" required autofocus>
                            <button class="btn btn-primary" type="submit">
                                <i class="bi bi-search me-1"></i> {{ __('খুঁজুন') }}
                            </button>
                        </div>
                    </form>

                    @if($search && !$customer)
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-person-x fs-1 text-secondary mb-2 d-block"></i>
                            <p class="mb-0">{{ __('কোনো গ্রাহক খুঁজে পাওয়া যায়নি। অনুগ্রহ করে সঠিক তথ্য দিন।') }}</p>
                        </div>
                    @endif

                    @if($customer)
                        <!-- Customer Info Box -->
                        <div class="bg-light p-3 rounded-3 mb-3 border">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="fw-bold mb-0 text-dark">{{ $customer->customer_name }}</h6>
                                <span class="badge {{ $customer->status == 'active' ? 'bg-success' : 'bg-danger' }}">
                                    {{ strtoupper($customer->status) }}
                                </span>
                            </div>
                            <div class="text-sm text-secondary">
                                <div><i class="bi bi-person me-1"></i> <strong>{{ __('কাস্টমার আইডি:') }}</strong> {{ $customer->customer_unique_id }}</div>
                                <div><i class="bi bi-router me-1"></i> <strong>{{ __('পিপিপি ইউজার:') }}</strong> {{ $customer->pppUser?->username ?? 'N/A' }}</div>
                                <div><i class="bi bi-phone me-1"></i> <strong>{{ __('মোবাইল:') }}</strong> {{ \Illuminate\Support\Str::mask((string) $customer->mobile, '*', 5, -3) }}</div>
                                <div><i class="bi bi-box me-1"></i> <strong>{{ __('প্যাকেজ:') }}</strong> {{ $customer->package?->package ?? 'N/A' }}</div>
                                <div><i class="bi bi-calendar me-1"></i> <strong>{{ __('বিলিং সাইকেল:') }}</strong> {{ $customer->billing?->auto_disable_date ? \Carbon\Carbon::parse($customer->billing->auto_disable_date)->format('d M, Y') : 'N/A' }}</div>
                            </div>
                        </div>

                        <!-- Payment Form -->
                        <form action="{{ route('quick.pay.initiate.fallback') }}" method="POST">
                            @csrf
                            <input type="hidden" name="customer_unique_id" value="{{ $customer->customer_unique_id }}">

                            <div class="mb-3">
                                <label class="form-label fw-bold">{{ __('পরিশোধের পরিমাণ (টাকা):') }}</label>
                                <div class="input-group">
                                    <span class="input-group-text">৳</span>
                                    <input type="number" step="any" min="1" name="amount" class="form-control fw-bold fs-5 text-primary" 
                                        value="{{ max(1, (float) ((float) $customer->billing?->due_amount > 0 ? $customer->billing->due_amount : $customer->billing?->monthly_rent)) }}" required>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold d-block">{{ __('পেমেন্ট মাধ্যম বেছে নিন:') }}</label>
                                <div class="row g-2">
                                    @forelse($gateways as $gw)
                                        <div class="col-6 col-sm-4">
                                            <label class="border rounded-2 p-2 w-100 text-center cursor-pointer h-100 d-flex flex-column align-items-center justify-content-center gateway-select bg-white">
                                                <input type="radio" name="gateway" value="{{ $gw->code }}" class="form-check-input mb-1" {{ $loop->first ? 'checked' : '' }} required>
                                                <span class="fw-bold text-sm">{{ $gw->name }}</span>
                                            </label>
                                        </div>
                                    @empty
                                        <div class="col-12">
                                            <div class="alert alert-warning py-2 text-sm mb-0">
                                                {{ __('বর্তমানে কোনো অনলাইন গেটওয়ে সক্রিয় নেই। অনুগ্রহ করে অ্যাডমিনের সাথে যোগাযোগ করুন।') }}
                                            </div>
                                        </div>
                                    @endforelse
                                </div>
                            </div>

                            @if($gateways->isNotEmpty())
                                <button type="submit" class="btn btn-success w-100 py-2 fw-bold fs-6">
                                    <i class="bi bi-shield-check me-2"></i>{{ __('পেমেন্ট সম্পন্ন করুন') }}
                                </button>
                            @endif
                        </form>
                    @endif
                </div>
                <div class="card-footer bg-light py-2 text-center text-muted small rounded-bottom-3">
                    <i class="bi bi-lock-fill me-1"></i> {{ __('নিরাপদ ও স্বয়ংক্রিয় ইনস্ট্যান্ট পেমেন্ট গেটওয়ে') }}
                </div>
            </div>
        </div>
    </div>
</div>
</x-guest-layout>

