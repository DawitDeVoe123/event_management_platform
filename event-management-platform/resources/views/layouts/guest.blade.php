
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'EventFlow')</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    @include('layouts.partials.theme-init')

    <!-- Custom Styles -->
    @stack('styles')
</head>
<body class="bg-light">
    <div class="position-fixed top-0 end-0 p-3" style="z-index: 1060;">
        <button type="button" onclick="window.toggleTheme()" class="btn btn-sm btn-outline-secondary">
            Theme: <span class="js-theme-label">Dark</span>
        </button>
    </div>

    <!-- Simple guest layout without navigation -->
    @yield('content')

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery (if needed) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Custom Scripts -->
    @stack('scripts')
</body>
</html>
