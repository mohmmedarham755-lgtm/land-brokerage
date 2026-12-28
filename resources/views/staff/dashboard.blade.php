@extends('staff.layouts.app')

@section('content')

<div class="row mb-4">
    <div class="col-12">
        <h2 class="page-title">
            <i class="fas fa-user-tie text-warning me-2"></i> Staff Dashboard
        </h2>
    </div>
</div>

<div class="row">
    <!-- Staff Statistics -->
    <div class="col-xl-4 col-md-6 mb-3">
        <div class="card text-white bg-primary o-hidden h-100">
            <div class="card-body">
                <div class="card-icon">
                    <i class="fas fa-building"></i>
                </div>
                <div class="mr-2 h5">App\Models\Property::where('assigned_staff_id', auth()->id())->count()</div>
                <div class="small text-white opacity-50">My Properties</div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-4 col-md-6 mb-3">
        <div class="card text-white bg-success o-hidden h-100">
            <div class="card-body">
                <div class="card-icon">
                    <i class="fas fa-comment-dots"></i>
                </div>
                <div class="mr-2 h5">App\Models\Inquiry::where('staff_id', auth()->id())->count()</div>
                <div class="small text-white opacity-50">My Inquiries</div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-4 col-md-6 mb-3">
        <div class="card text-white bg-info o-hidden h-100">
            <div class="card-body">
                <div class="card-icon">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div class="mr-2 h5">Assigned properties and inquiries statistics</div>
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
                                <th>Assigned To</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $myProperties = App\Models\Property::whereNotNull('assigned_staff_id')
                                ->latest('created_at')
                                ->take(5)
                                ->get();
                            foreach ($myProperties as $index => $property): 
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
                                <td>
                                    <?php 
                                    // Check if this property is assigned to the current staff user
                                    echo $property->assigned_staff_id == auth()->id() ? 'Assigned' : 'Unassigned'; 
                                    ?>
                                </td>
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