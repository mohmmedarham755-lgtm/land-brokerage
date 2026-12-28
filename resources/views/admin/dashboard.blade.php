@extends('admin.layouts.app')

@section('content')

<div class="row mb-4">
    <div class="col-12">
        <h2 class="page-title">
            <i class="fas fa-tachometer-alt text-warning me-2"></i> Dashboard
        </h2>
    </div>
</div>

<div class="row">
    <!-- Summary Cards -->
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="card text-white bg-primary o-hidden h-100">
            <div class="card-body">
                <div class="card-icon">
                    <i class="fas fa-building"></i>
                </div>
                <div class="mr-2 h5">{{ App\Models\Property::where('publication_status', 'published')->count() }}</div>
                <div class="small text-white opacity-50">Total Properties</div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="card text-white bg-success o-hidden h-100">
            <div class="card-body">
                <div class="card-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="mr-2 h5">{{ App\Models\Property::where('publication_status', 'published')->where('availability_status', 'available')->count() }}</div>
                <div class="small text-white opacity-50">Published Available</div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="card text-white bg-warning o-hidden h-100">
            <div class="card-body">
                <div class="card-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="mr-2 h5">{{ App\Models\Property::where('publication_status', 'published')->count() - App\Models\Property::where('publication_status', 'published')->where('availability_status', 'available')->count() }}</div>
                <div class="small text-white opacity-50">Pending Approvals</div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="card text-white bg-info o-hidden h-100">
            <div class="card-body">
                <div class="card-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="mr-2 h5">{{ App\Models\User::where('role', 'customer')->count() }}</div>
                <div class="small text-white opacity-50">Total Customers</div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- More Cards -->
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="card text-white bg-success o-hidden h-100">
            <div class="card-body">
                <div class="card-icon">
                    <i class="fas fa-comment-dots"></i>
                </div>
                <div class="mr-2 h5">{{ App\Models\Inquiry::count() }}</div>
                <div class="small text-white opacity-50">Total Inquiries</div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="card text-white bg-warning o-hidden h-100">
            <div class="card-body">
                <div class="card-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="mr-2 h5">{{ App\Models\Inquiry::where('created_at', '>=', now()->subDays(7))->count() }}</div>
                <div class="small text-white opacity-50">Recent Inquiries (7 days)</div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="card text-white bg-info o-hidden h-100">
            <div class="card-body">
                <div class="card-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="mr-2 h5">{{ App\Models\User::where('role', 'customer')->where('created_at', '>=', now()->subDays(7))->count() }}</div>
                <div class="small text-white opacity-50">New Customers (7 days)</div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="card text-white bg-warning o-hidden h-100">
            <div class="card-body">
                <div class="card-icon">
                    <i class="fas fa-history"></i>
                </div>
                <div class="mr-2 h5">{{ App\Models\Inquiry::latest('created_at')->take(5)->get()->count() }}</div>
                <div class="small text-white opacity-50">Recent Inquiries</div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-12">
        <div class="card o-hidden h-100">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Property</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $recentProperties = App\Models\Property::where('publication_status', 'published')
                                ->latest('published_at')
                                ->take(5)
                                ->get();
                            foreach ($recentProperties as $index => $property): 
                            ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <a href="{{ property_route($property) }}">{{ $property->translations->first()?->name ?? $property->name ?? 'Unnamed Property' }}</a>
                                </td>
                                <td>
                                    <?php 
                                    $cat = $property->category; 
                                    echo $cat ? $cat->name : 'Uncategorized'; 
                                    ?>
                                </td>
                                <td><?php echo number_format($property->price ?? 0, 2) . ' LKR'; ?></td>
                                <td>
                                    <span class="badge bg-success px-3 py-1">
                                        Published
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection