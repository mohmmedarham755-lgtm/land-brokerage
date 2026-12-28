<!DOCTYPE html>
<html lang="{{ str_replace('_', '', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('ui.brand') }} | Admin</title>
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Vite manifest -->
    @vite('resources/css/admin/app.css')
</head>
<body class="font-inter">
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 col-lg-2 d-none d-md-block bg-dark sidebar vh-100 p-3">
                <a href="{{ route('admin.dashboard', locale=app()->getLocale()) }}" class="fw-bold text-warning mb-4 d-block">
                    <i class="fas fa-tachometer-alt me-2"></i> Admin Dashboard
                </a>
                
                <hr class="border-secondary my-3">
                
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a href="{{ route('admin.dashboard', locale=app()->getLocale()) }}" class="nav-link text-white">
                            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link text-white">
                            <i class="fas fa-building me-2"></i> Properties
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link text-white">
                            <i class="fas fa-user-friends me-2"></i> Customers
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link text-white">
                            <i class="fas fa-comment me-2"></i> Inquiries
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link text-white">
                            <i class="fas fa-cog me-2"></i> Settings
                        </a>
                    </li>
                </ul>
                
                <hr class="border-secondary my-3">
                
                <div class="small text-muted">
                    Logged in as <strong>{{ App\Models\User::where('role', 'admin')->first()?->name ?? 'Admin' }}</strong>
                </div>
            </nav>
            
            <!-- Main Content -->
            <main class="col-md-10 col-lg-9 px-4 py-5">
                @yield('content')
            </main>
        </div>
    </div>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Font Awesome -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fontawesome/6.4.0/js/all.min.js"></script>
    
    @vite('resources/js/admin/app.js')
</body>
</html>